<?php
declare(strict_types=1);

/**
 * LMCodes: rackets, and the blocks they are run on.
 *
 * Every city is ten blocks round a precinct and one other landmark. Each block has its own kind of trade, three people
 * who live off it, and somebody who holds it: to begin with one of the city's two mobs, and after that whoever took it.
 * A player takes a block, sets up one racket on it, and looks after it: how much to ask, the owners, the constable on
 * the beat, somebody on the corner. All of it is in one row of v4_blocks, brought up to the present by racket_advance(),
 * which touches nothing else, so tools/dev/rackets_money.php can play a month of it in a second.
 *
 * TAKING A BLOCK is three moves against its grip (v4_leans). Each move, muscle, money or a word to the law, goes well
 * against one kind of standing order and badly against another. Against a mob the moves are minutes or hours apart.
 * Against a player each is MCC_LEAN_GAP hours after the last and the first is that long after they have been told, so
 * the whole thing takes a day; and what defends a block (its people, who is posted there, the beat, its neighbours and
 * the standing orders) does so whether or not its holder is awake. What was in the till stays with whoever loses it.
 *
 * MONEY. A block makes MCC_RACKET_UNIT for the lower of its holder's level and what the city can bear. By
 * tools/dev/rackets_money.php a careful player who looks in three times a day clears, after every cost, about:
 *   level 5, two blocks: $900 a day.   Level 20, three: $7,700.   Level 50, three: $36,000.
 * That is 5 to 9 percent of what tools/dev/economy.php says they make in a day, before the wages of whoever they post.
 * One more block in a gang adds a third. Somebody who squeezes, or only ever collects, clears a third to a half of it.
 *
 * For other parts of the game: racket_holds($userid) lists what somebody holds, racket_waiting($userid) counts what
 * wants them, racket_eyes($block, $by) and racket_good($block, $by) change what the law and the street think of it.
 */
const MCC_RACKET_LEVEL = 2;                // to take a block
const MCC_RACKET_PLACES = [2 => 1, 5 => 2, 15 => 3];   // player level => blocks at once...
const MCC_RACKET_GANG = 1;                 // ...and this many more in a gang
const MCC_RACKET_UNIT = [122, 42, 3.5];    // an ordinary day's takings: this, plus this for each level, plus this for its square
const MCC_RACKET_TOP = 50;                 // takings stop growing with level here
const MCC_RACKET_REACH = 12;               // a city can bear this many levels over the level it opens at
/**
 * hours: how long until the till is full. pay: percent of a day's takings, if it never fills. good: what a day of it does
 * to the block's opinion. eyes: what a day of it does to police attention. best and poor: the kinds of block.
 */
const MCC_RACKETS = [
    'protection' => ['name' => 'Protection', 'icon' => 'shield', 'hours' => 24, 'pay' => 100, 'good' => -5, 'eyes' => 5, 'best' => ['parade', 'market'], 'poor' => ['offices'],
        'line' => 'They pay so that nothing happens. See that nothing does.', 'rule' => 'Steady. Wears the street out faster than anything else.'],
    'numbers' => ['name' => 'The numbers', 'icon' => 'list', 'hours' => 24, 'pay' => 118, 'good' => 0, 'eyes' => 7, 'best' => ['tenement', 'works'], 'poor' => ['hotel'],
        'line' => 'A penny on three figures, and a dream to choose them by.', 'rule' => 'Collect once a day. Leave it 36 hours and the runners start helping themselves.'],
    'book' => ['name' => 'Bookmaking', 'icon' => 'ticket', 'hours' => 12, 'pay' => 125, 'good' => -1, 'eyes' => 8, 'best' => ['offices', 'yard'], 'poor' => ['lanes'],
        'line' => 'Horses, dogs, boxers and who will be the next Don.', 'rule' => 'Pays anything from under half to half as much again. Nobody knows until the last race.'],
    'cards' => ['name' => 'Card room', 'icon' => 'cards', 'hours' => 6, 'pay' => 155, 'good' => -3, 'eyes' => 10, 'best' => ['lights', 'hotel'], 'poor' => ['tenement', 'market'],
        'line' => 'A green lamp, a locked door and somebody else\'s money.', 'rule' => 'Pays best if you are never far away. Now and then a table goes over.'],
    'bar' => ['name' => 'Unlicensed bar', 'icon' => 'barrel', 'hours' => 8, 'pay' => 135, 'good' => 0, 'eyes' => 13, 'best' => ['lights', 'works', 'lanes'], 'poor' => ['offices'],
        'line' => 'Knock twice. If anyone asks, it is a choir.', 'rule' => 'Noisy: watch the law. A bottled barrel from your cellar brings in a quarter more for three days.'],
    'laundry' => ['name' => 'Laundry', 'icon' => 'cart', 'hours' => 24, 'pay' => 78, 'good' => 2, 'eyes' => -3, 'best' => ['tenement', 'offices', 'hotel'], 'poor' => ['wharf', 'yard'],
        'line' => 'Shirts in the front. In the back, the other kind of washing.', 'rule' => 'Slow and safe. A good load through it takes some of your own heat with it.'],
    'pawn' => ['name' => 'Pawn counter', 'icon' => 'key', 'hours' => 72, 'pay' => 80, 'good' => -2, 'eyes' => 3, 'best' => ['lanes', 'parade'], 'poor' => ['lights'],
        'line' => 'Three brass balls and no questions, two of which are a lie.', 'rule' => 'Holds three days of takings. Sometimes there is something on the shelf nobody came back for.'],
    'crates' => ['name' => 'Off the lorry', 'icon' => 'crate', 'hours' => 5, 'pay' => 150, 'good' => 3, 'eyes' => 15, 'best' => ['wharf', 'market', 'yard'], 'poor' => ['parade'],
        'line' => 'It fell. Then it was sold at a very fair price.', 'rule' => 'Everyone likes a bargain, and so does the law. Needs you often.'],
];
const MCC_RACKET_SUIT = ['best' => 112, 'fine' => 100, 'poor' => 75];
const MCC_BLOCK_KINDS = ['parade' => 'Shopping parade', 'wharf' => 'Warehouses', 'works' => 'Workshops', 'lights' => 'Theatres and late cafes', 'tenement' => 'Tenements', 'market' => 'Market halls', 'offices' => 'Offices', 'hotel' => 'Hotels',
    'lanes' => 'Old lanes', 'yard' => 'Yards and stables'];
const MCC_RACKET_RATES = [                 // [name, percent of takings, what a day of it does to opinion, percent of the law's interest, what it is like]
    ['Easy', 78, 7, 80, 'They will tell their friends about you'], ['Fair', 100, 0, 100, 'What they expect to pay'],
    ['Steep', 126, -8, 120, 'They will pay it, and remember'], ['All of it', 165, -22, 160, 'A few good days, and then an empty street']];
const MCC_RACKET_REST = [45, 6, 4];        // left alone, opinion comes back to this: by a sixth of the way each day from above, a quarter from below
const MCC_RACKET_SHOPS = [28, 18, 10];     // under each of these opinions one more of the three shops stays shut
const MCC_RACKET_WARNED = 55;              // from this opinion up, the street tells you about a raid before it comes
const MCC_RACKET_FADE = 5;                 // attention a block loses in a day by itself...
const MCC_RACKET_BEAT = [10, 3, 0.3];      // ...and this much more while the constable is paid; the days one payment lasts; its price in days' takings
const MCC_RACKET_RAID = [50, 0.12, 40];    // no raid under this attention; percent an hour for each point over it; attention gone afterwards
const MCC_RACKET_RAID_SHUT = 8;            // hours shut after a raid
const MCC_RACKET_BLINDS = 10;              // hours the blinds stay down when you pull them yourself
const MCC_RACKET_SETUP = 1.0;              // days' takings to set up a racket
const MCC_RACKET_WALK = [12, 6];           // once a day: percent of a full bar of energy, and what it does for you
const MCC_RACKET_TREAT = [0.25, 10, 2];    // days' takings, what it does for you, and the days before it does it again
const MCC_RACKET_RUNNER = 20;              // percent kept by whoever collects for you while you are in another city
const MCC_RACKET_AWAY = 14;                // days without a visit before a block drifts back to the mob, with its till sent on to you
const MCC_RACKET_INCIDENT = [14, 40];      // hours between things happening on a block
const MCC_RACKET_BESIDE = 4;               // percent more for each block next door under the same flag, and the points of grip it adds
const MCC_RACKET_STATION = 8;              // percent more next to the landmark that brings people in
const MCC_RACKET_HEART = 10;               // percent more on the block a mob calls home: it did not choose it for the view
const MCC_RACKET_INFLUENCE = 2;            // turf influence a collection of four hours or more earns the holder's gang

const MCC_LEAN_MOVES = ['muscle' => ['name' => 'Muscle', 'icon' => 'fist', 'line' => 'Broken glass and a quiet word'], 'money' => ['name' => 'Money', 'icon' => 'bank', 'line' => 'A better offer to every door'],
    'whisper' => ['name' => 'A word to the law', 'icon' => 'phone', 'line' => 'Let the police do the pushing']];
/** Standing orders: what each one stops, and what gets past it. */
const MCC_LEAN_ORDERS = ['men' => ['name' => 'Men on the doors', 'stops' => 'muscle', 'weak' => 'whisper', 'line' => 'Stops muscle. The police find it very interesting.'],
    'terms' => ['name' => 'Good terms', 'stops' => 'money', 'weak' => 'muscle', 'line' => 'Nobody can outbid you. Kindness does not stop a brick.'],
    'quiet' => ['name' => 'Keep it quiet', 'stops' => 'whisper', 'weak' => 'money', 'line' => 'The law sees nothing. Neither do you, when somebody comes round with an envelope.']];
const MCC_LEAN_HIT = [22, 5];              // what a move takes off the grip, and the give or take
const MCC_LEAN_HITS = [50, 100, 150];      // percent of that against orders that stop it, others, and orders it gets past
const MCC_LEAN_GRIP = ['loose' => 45, 'firm' => 68, 'heart' => 92];         // how hard a mob holds on
const MCC_LEAN_WAIT = ['loose' => 1200, 'firm' => 5400, 'heart' => 14400];  // seconds between moves against a mob
const MCC_LEAN_FIRST = 300;                // the same, for somebody taking their first block
const MCC_LEAN_GAP = 8 * 3600;             // between moves against a player, and before the first
const MCC_LEAN_LAPSE = 24 * 3600;          // a move not made for this long: they have lost interest
const MCC_LEAN_COST = ['muscle' => 15, 'whisper' => 25, 'money' => 0.4];    // percent of energy, percent of brave, days' takings
const MCC_LEAN_HEAT = 6;                   // heat for a move with muscle
const MCC_LEAN_SAFE = 36 * 3600;           // a block that has just changed hands, or been held, is left alone this long
const MCC_LEAN_AGAIN = 4 * 3600;           // before the same player tries the same mob on the same block again
const MCC_LEAN_GRUDGE = 7 * 86400;         // before the same player leans on the same holder again, on any block
const MCC_LEAN_REACH = [1.5, 5];           // a player can only be leaned on by somebody up to this many times their level, plus this
const MCC_LEAN_STAND = [10, 8];            // percent of energy to stand on your own corner, and what it wins back; once between moves
const MCC_LEAN_HAND = [10, 6, 3];          // the same for somebody from your gang, and how many of them it can be
const MCC_MOB_HIT = 20;                    // as MCC_LEAN_HIT, when a mob comes back; one more for every block you hold in their city, up to six
const MCC_MOB_DAYS = [[6, 9], [4, 7], [3, 5], [2, 4]];                      // days between their visits, by the blocks your flag has in the city
const MCC_MOB_TEMPER = ['hot' => 'muscle', 'rich' => 'money', 'sly' => 'whisper'];
const MCC_GRIP = ['base' => 24, 'good' => 0.3, 'post' => [8, 2], 'bruiser' => 5, 'mind' => 7, 'minds' => 2, 'beat' => 5];

const MCC_MAP_SPOTS = ['station' => 'The station', 'harbour' => 'The harbour', 'market' => 'The great market', 'gasworks' => 'The gasworks', 'park' => 'The park', 'cathedral' => 'The cathedral', 'track' => 'The racecourse'];

function racket_words(): array
{
    static $w = null;
    return $w ??= require dirname(__DIR__) . '/rackets/people.php';
}

function racket_incidents(): array
{
    static $w = null;
    return $w ??= require dirname(__DIR__) . '/rackets/incidents.php';
}

/** An ordinary day's takings for one block: by the holder's level, up to what the city can bear. */
function racket_unit(int $level, int $city_level): int
{
    $n = max(1, min(MCC_RACKET_TOP, $level, $city_level + MCC_RACKET_REACH));
    return (int)round(MCC_RACKET_UNIT[0] + MCC_RACKET_UNIT[1] * $n + MCC_RACKET_UNIT[2] * $n * $n);
}

/** How many blocks a player can hold. */
function racket_places(int $level, bool $gang): int
{
    $n = 0;
    foreach (MCC_RACKET_PLACES as $from => $places) {
        $n = $level >= $from ? $places : $n;
    }
    return $n > 0 && $gang ? $n + MCC_RACKET_GANG : $n;
}

/**
 * A city's streets, worked out from its number: ['spots' => [cell => 'precinct' or a landmark], 'mobs' => [two of them],
 * 'blocks' => [cell => ['id', 'cell', 'name', 'kind', 'mob' => 0 or 1, 'grade', 'near' => [cells], 'beside' => [landmarks],
 * 'people' => [three]]]]. Cells are numbered from 1, three across and four down.
 */
function racket_city(int $city): array
{
    static $kept = [];
    if (isset($kept[$city])) {
        return $kept[$city];
    }
    $w = racket_words();
    $r = art_random($city * 613 + 41);
    $r(0, 1);
    $which = ($city - 1) % count($w['blocks']);
    $landmark = array_keys(MCC_MAP_SPOTS)[($city - 1) % count(MCC_MAP_SPOTS)];
    $a = $r(4, 9);                                   // the precinct is somewhere in the middle, the landmark on the edge of town
    $edge = [1, 2, 3, 10, 11, 12];
    $spots = [$a => 'precinct', $edge[$r(0, 5)] => $landmark];
    $shuffle = function (array $x) use ($r): array {
        for ($i = count($x) - 1; $i > 0; $i--) {
            $j = $r(0, $i);
            [$x[$i], $x[$j]] = [$x[$j], $x[$i]];
        }
        return $x;
    };
    $kinds = $shuffle(array_keys(MCC_BLOCK_KINDS));
    $cells = array_values(array_diff(range(1, 12), array_keys($spots)));
    $near = fn (int $c): array => array_values(array_filter([$c - 3, $c + 3, $c % 3 !== 1 ? $c - 1 : 0, $c % 3 !== 0 ? $c + 1 : 0], fn (int $n): bool => $n > 0 && $n < 13));
    // the mobs split the town across the diagonal, whichever way it runs; the heart of each is the corner furthest from the other
    $flip = $r(0, 1) === 1;
    $far = fn (int $c): float => intdiv($c - 1, 3) * 1.0 + ($flip ? 2 - ($c - 1) % 3 : ($c - 1) % 3) * 0.9;
    usort($cells, fn (int $x, int $y): int => $far($x) <=> $far($y));
    $grades = $city === 1 ? ['heart', 'firm', 'loose', 'loose', 'loose'] : ['heart', 'firm', 'firm', 'loose', 'loose'];
    $out = ['spots' => $spots, 'mobs' => array_map(fn (array $m): array => ['name' => $m[0], 'boss' => $m[1], 'temper' => $m[2], 'line' => $m[3]], $w['mobs'][$which]), 'blocks' => []];
    foreach ($cells as $i => $c) {
        $people = [];
        $trades = $shuffle($w['trades'][$kinds[$i]]);
        for ($p = 0; $p < 3; $p++) {
            $people[] = ['first' => $first = $w['first'][($r(0, 9) + $p * 10) % count($w['first'])], 'last' => $last = $w['last'][($r(0, 9) + $p * 10 + $i) % count($w['last'])], 'name' => "{$first} {$last}",
                'trade' => ltrim($trades[$p], '@'), 'who' => "{$first} {$last}" . ($trades[$p][0] === '@' ? ' of the ' . substr($trades[$p], 1) : ' the ' . $trades[$p]), 'face' => MCC_OUTFIT_FACES + 100000000 + $city * 1000 + $c * 10 + $p];
        }
        $out['blocks'][$c] = ['id' => $city * 100 + $c, 'cell' => $c, 'name' => $w['blocks'][$which][$i], 'kind' => $kinds[$i], 'mob' => $i < 5 ? 0 : 1, 'grade' => $grades[$i < 5 ? $i : 9 - $i], 'near' => array_values(array_intersect($near($c), $cells)),
            'beside' => array_values(array_intersect_key($spots, array_flip($near($c)))), 'people' => $people];
    }
    ksort($out['blocks']);
    return $kept[$city] = $out;
}

/** What is fixed about a block: its entry in racket_city(), with 'city' and its 'mob' as a name. Null for a number that is not a block. */
function racket_block(int $id): ?array
{
    $city = intdiv($id, 100);
    $c = $city > 0 ? racket_city($city) : null;
    $b = $c['blocks'][$id % 100] ?? null;
    return $b === null ? null : $b + ['city' => $city, 'gangsters' => $c['mobs'][$b['mob']]];
}

/** "the Lantern Boys", for the middle of a sentence. */
function racket_mob(array $about): string
{
    return 'the ' . preg_replace('/^The /', '', $about['gangsters']['name']);
}

function racket_suit(string $racket, string $kind): string
{
    return in_array($kind, MCC_RACKETS[$racket]['best'], true) ? 'best' : (in_array($kind, MCC_RACKETS[$racket]['poor'], true) ? 'poor' : 'fine');
}

/** How many of a block's three shops are shut, for what it thinks of its holder (0 to 100). */
function racket_shut_shops(float $good): int
{
    return count(array_filter(MCC_RACKET_SHOPS, fn (int $under): bool => $good < $under));
}

/** Hours of takings the till holds. */
function racket_hours(array $b, array $x): int
{
    return $b['racket'] === '' ? 0 : intdiv(MCC_RACKETS[$b['racket']]['hours'] * (($x['guard']['trade'] ?? '') === 'driver' ? 150 : 100), 100);
}

/** What a block brings in for an hour, as things are: money, not rounded. $x is what racket_context() says of it. */
function racket_hourly(array $b, array $x, int $at): float
{
    if ($b['racket'] === '') {
        return 0.0;
    }
    $about = racket_block((int)$b['id']);
    $good = $b['good'] / 100;
    return racket_unit($x['level'], $x['city_level']) / 24 * MCC_RACKETS[$b['racket']]['pay'] / 100 * MCC_RACKET_RATES[$b['rate']][1] / 100 * MCC_RACKET_SUIT[racket_suit($b['racket'], $about['kind'])] / 100
        * (0.7 + 0.005 * $good) * (1 - 0.25 * racket_shut_shops($good))
        * (100 + MCC_RACKET_BESIDE * min(2, $x['near']) + (array_diff($about['beside'], ['precinct']) ? MCC_RACKET_STATION : 0) + ($about['grade'] === 'heart' ? MCC_RACKET_HEART : 0) + (($x['guard']['trade'] ?? '') === 'bookkeeper' ? 10 : 0) + ($b['racket'] === 'bar' && $b['stock_until'] > $at ? 25 : 0)) / 100;
}

/** What a day does to a block: ['good' => points, 'eyes' => points]. */
function racket_drift(array $b, array $x, int $at): array
{
    $open = $b['racket'] !== '' && $b['shut_until'] <= $at;
    $rate = MCC_RACKET_RATES[$b['rate']];
    $trade = $x['guard']['trade'] ?? '';
    $eyes = $open ? MCC_RACKETS[$b['racket']]['eyes'] * ($b['racket'] === 'laundry' ? 1 : $rate[3] / 100) : 0;
    $eyes += racket_shut_shops($b['good'] / 100) > 0 ? 6 : 0;                          // somebody is talking
    $eyes *= $eyes > 0 && in_array('precinct', racket_block((int)$b['id'])['beside'], true) ? 1.33 : 1;
    $off = MCC_RACKET_REST[0] - $b['good'] / 100;
    $good = $off / MCC_RACKET_REST[$off > 0 ? 2 : 1] + ($open ? MCC_RACKETS[$b['racket']]['good'] + $rate[2] : 0);
    return ['good' => $good + ($trade === 'fixer' ? 2 : 0), 'eyes' => $eyes - MCC_RACKET_FADE - ($b['beat_until'] > $at ? MCC_RACKET_BEAT[0] : 0) - ($trade === 'lookout' ? 6 : 0)];
}

/**
 * Bring a block up to $now, an hour at a time, and say what happened: [the row, [[what, more], ...]]. It writes nothing.
 * Warnings are always given from $now, however long nobody was looking, so there is time to do something about them.
 */
function racket_advance(array $b, int $now, array $x): array
{
    $said = [];
    if ((int)$b['userid'] === 0) {
        return [['at' => $now] + $b, $said];
    }
    if ($now - $b['tended'] > MCC_RACKET_AWAY * 86400) {
        return [$b, [['drift', 0]]];
    }
    $hours = min(24 * MCC_RACKET_AWAY, intdiv(max(0, $now - $b['at']), 3600));
    $b['at'] = max($b['at'], $now - $hours * 3600 - ($now - $b['at']) % 3600);
    $holds = racket_hours($b, $x);
    for ($i = 0; $i < $hours; $i++) {
        $t = $b['at'] += 3600;
        if ($b['raid_at'] > 0 && $b['raid_at'] <= $t) {
            [$b, $said[]] = racket_raid($b);
        }
        $d = racket_drift($b, $x, $t);
        $shut = racket_shut_shops($b['good'] / 100);
        $b['good'] = (int)max(0, min(10000, $b['good'] + round($d['good'] * 100 / 24)));
        $b['eyes'] = (int)max(0, min(10000, $b['eyes'] + round($d['eyes'] * 100 / 24)));
        if (racket_shut_shops($b['good'] / 100) > $shut) {
            $said[] = ['shop', $shut];
        }
        if ($b['racket'] !== '' && $b['shut_until'] <= $t) {
            if ($b['filled'] < $holds) {
                $b['till'] += (int)round(racket_hourly($b, $x, $t) * 100);
            } elseif ($b['racket'] === 'numbers' && $b['filled'] >= $holds + 12) {
                $b['till'] = (int)round($b['till'] * 0.97);
            }
            $b['filled'] = min(500, $b['filled'] + 1);
        }
        if ($b['raid_at'] === 0 && $b['racket'] !== '' && $b['eyes'] > MCC_RACKET_RAID[0] * 100 && random_int(1, 100000) <= ($b['eyes'] / 100 - MCC_RACKET_RAID[0]) * MCC_RACKET_RAID[1] * 1000) {
            $b['raid_at'] = $now + random_int(5 * 3600, 12 * 3600);
            $b['raid_told'] = $b['good'] >= MCC_RACKET_WARNED * 100 ? 1 : ($x['quill'] ? 2 : ($b['beat_until'] > $t && random_int(0, 1) === 1 ? 3 : 0));
            $said[] = ['warn', $b['raid_told']];
        }
    }
    if ($b['raid_at'] > 0 && $b['raid_at'] <= $now) {
        [$b, $said[]] = racket_raid($b);
    }
    if ($b['inc'] === '' && $b['inc_at'] <= $now) {
        $b = racket_happens($b, $now);
        if ($b['inc'] !== '') {
            $said[] = ['inc', $b['inc']];
        }
    }
    return [$b, $said];
}

/** The police arrive. Behind the blinds there is nothing to find; otherwise the till goes with them. */
function racket_raid(array $b): array
{
    $at = $b['raid_at'];
    $b['raid_at'] = $b['raid_told'] = 0;
    if ($b['shut_until'] > $at || rock_safe($b['userid'])) {
        $b['eyes'] = max(0, $b['eyes'] - MCC_RACKET_RAID[2] * 100);
        return [$b, ['dry', 0]];
    }
    $lost = intdiv($b['till'], 100);
    $b['till'] = $b['filled'] = 0;
    $b['shut_until'] = $at + MCC_RACKET_RAID_SHUT * 3600;
    $b['eyes'] = max(0, $b['eyes'] - MCC_RACKET_RAID[2] * 100);
    return [$b, ['raid', $lost]];
}

/** Choose what happens next on a block: first anything an earlier choice led to, then something new, never one of the last few. */
function racket_happens(array $b, int $now): array
{
    $m = json_decode($b['memory'], true) ?: ['later' => [], 'seen' => []];
    $all = racket_incidents();
    $pick = null;
    foreach ($m['later'] as $i => [$id, $at]) {
        if ($at <= $now && isset($all[$id])) {
            $pick = $id;
            unset($m['later'][$i]);
            break;
        }
    }
    if ($pick === null) {
        $good = $b['good'] / 100;
        $can = [];
        foreach ($all as $id => $e) {
            $ok = match ($e['when']) { '' => true, 'later' => false, 'low' => $good < 40, 'high' => $good >= 65, default => $e['when'] === $b['racket'] };
            if ($ok && !in_array($id, $m['seen'], true)) {
                array_push($can, ...array_fill(0, $e['when'] === '' ? 1 : 3, $id));
            }
        }
        $pick = $can ? $can[random_int(0, count($can) - 1)] : null;
    }
    if ($pick === null) {
        $b['inc_at'] = $now + 86400;
        return $b;
    }
    $m['later'] = array_values($m['later']);
    $m['seen'] = array_slice([$pick, ...$m['seen']], 0, 14);
    $b['memory'] = (string)json_encode($m);
    $b['inc'] = $pick;
    $b['inc_seq']++;
    return $b;
}

/** An incident as the page shows it: 'title', 'text' and 'ways' in plain text, with the block's people in it. */
function racket_incident(array $b): ?array
{
    $e = racket_incidents()[$b['inc']] ?? null;
    if ($e === null) {
        return null;
    }
    $about = racket_block((int)$b['id']);
    $say = [];
    foreach (['a', 'b', 'c'] as $i => $k) {
        $say['{' . $k . '}'] = $about['people'][$i]['who'];
        $say['{' . strtoupper($k) . '}'] = $about['people'][$i]['first'];
    }
    $say += ['{b2}' => $about['people'][1]['last'], '{block}' => $about['name'], '{mob}' => preg_replace('/^The /', '', $about['gangsters']['name'])];
    $e['title'] = strtr($e['title'], $say);
    $e['text'] = strtr($e['text'], $say);
    foreach ($e['ways'] as &$w) {
        [$w[0], $w[3]] = [strtr($w[0], $say), strtr($w[3], $say)];
    }
    return $e;
}

/** How firmly a player holds a block: ['total', 'from' => [words => points]]. */
function racket_grip(array $b, array $x, int $now): array
{
    $g = MCC_GRIP;
    $post = $x['guard'] === null ? 0 : $g['post'][0] + $g['post'][1] * (int)$x['guard']['level'] + ($x['guard']['trade'] === 'bruiser' ? $g['bruiser'] : 0);
    $from = array_filter(['Your name' => $g['base'], 'The street' => (int)round($b['good'] / 100 * $g['good']), $x['guard'] === null ? '' : strtok((string)$x['guard']['name'], ' ') . ' on the corner' => $post, 'Your gang watching' => $g['mind'] * min($g['minds'], $x['minds']),
        'Blocks next door' => MCC_RACKET_BESIDE * min(2, $x['near']), 'The constable' => $b['beat_until'] > $now ? $g['beat'] : 0]);
    return ['total' => min(100, array_sum($from)), 'from' => $from];
}

/** What one move takes off a grip. $lean is anything the mover adds. */
function racket_hit(string $move, string $orders, int $lean, int $base = MCC_LEAN_HIT[0]): int
{
    $o = MCC_LEAN_ORDERS[$orders];
    return (int)round(($base + $lean + random_int(-MCC_LEAN_HIT[1], MCC_LEAN_HIT[1])) * MCC_LEAN_HITS[$o['stops'] === $move ? 0 : ($o['weak'] === $move ? 2 : 1)] / 100);
}

function racket_random_orders(): string
{
    return array_keys(MCC_LEAN_ORDERS)[random_int(0, 2)];
}

// ---- the database

const MCC_BLOCK_NUMBERS = ['id', 'city', 'userid', 'since', 'at', 'rate', 'good', 'eyes', 'till', 'filled', 'beat_until', 'shut_until', 'stock_until', 'walked', 'treated', 'safe_until', 'raid_at', 'raid_told', 'mob_at', 'inc_seq', 'inc_at', 'tended', 'taken', 'next_at'];

/** A row of v4_blocks with its numbers as numbers. */
function racket_row(array $r): array
{
    foreach (MCC_BLOCK_NUMBERS as $k) {
        $r[$k] = (int)$r[$k];
    }
    return $r;
}

/** The ten rows of a city, made the first time anybody looks at it. With 'username', 'gang' and 'gname' for those a player holds. */
function racket_rows(int $city): array
{
    global $db;
    $get = fn (): array => $db->all('SELECT `b`.*, `u`.`username`, `u`.`gang`, `u`.`level` AS `ulevel`, `g`.`gangNAME` AS `gname` FROM `v4_blocks` AS `b` LEFT JOIN `users` AS `u` ON `u`.`userid` = `b`.`userid` AND `b`.`userid` > 0
        LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` AND `u`.`gang` > 0 WHERE `b`.`city` = ? ORDER BY `b`.`id`', [$city]);
    $rows = $get();
    if (!$rows) {
        $values = [];
        foreach (racket_city($city)['blocks'] as $b) {
            array_push($values, $b['id'], $city, racket_random_orders());
        }
        $db->exec("INSERT IGNORE INTO `v4_blocks` (`id`, `city`, `orders`, `memory`) VALUES " . implode(', ', array_fill(0, count($values) / 3, "(?, ?, ?, '')")), $values);
        $rows = $get();
    }
    return array_column(array_map('racket_row', $rows), null, 'id');
}

/** What a player holds, oldest first. One query. For anybody who asks. */
function racket_holds(int $userid): array
{
    global $db;
    return array_column(array_map('racket_row', $db->all('SELECT * FROM `v4_blocks` WHERE `userid` = ? ORDER BY `since`, `id`', [$userid])), null, 'id');
}

/** How many of a player's blocks want them: a full till, something to answer, a raid they know of. One query. */
function racket_waiting(int $userid): int
{
    global $db;
    $n = 0;
    foreach ($db->all('SELECT `racket`, `filled`, `inc`, `raid_told` FROM `v4_blocks` WHERE `userid` = ?', [$userid]) as $b) {
        $n += $b['inc'] !== '' || (int)$b['raid_told'] > 0 || ($b['racket'] !== '' && (int)$b['filled'] >= MCC_RACKETS[$b['racket']]['hours']) ? 1 : 0;
    }
    return $n;
}

/** Change what the law thinks of a block (in points), for other parts of the game. */
function racket_eyes(int $block, int $by): void
{
    global $db;
    $db->exec('UPDATE `v4_blocks` SET `eyes` = GREATEST(0, LEAST(10000, CAST(`eyes` AS SIGNED) + ?)) WHERE `id` = ? AND `userid` > 0', [$by * 100, $block]);
}

/** Change what a block thinks of whoever holds it (in points). */
function racket_good(int $block, int $by): void
{
    global $db;
    $db->exec('UPDATE `v4_blocks` SET `good` = GREATEST(0, LEAST(10000, CAST(`good` AS SIGNED) + ?)) WHERE `id` = ? AND `userid` > 0', [$by * 100, $block]);
}

/**
 * Everything about some blocks that is not in their rows: [id => ['level', 'gang', 'name' => of the holder, 'city_level', 'quill' => would the sergeant ring,
 * 'guard' => who is posted, or null, 'minds' => gang members watching, 'near' => blocks next door under the same flag, 'here' => blocks under it in the city,
 * 'lean' => who is leaning on it, or null]]. Five queries, however many blocks; four for a page that already knows the
 * cities' levels ([city id => level]). With $of, $busy becomes the block that player is leaning on, wherever it is, or null.
 */
function racket_context(array $blocks, ?array $levels = null, int $of = 0, ?array &$busy = null): array
{
    $busy = null;
    global $db;
    if (!$blocks) {
        return [];
    }
    $marks = fn (array $a): string => implode(', ', array_fill(0, count($a), '?'));
    $ids = array_column($blocks, 'id');
    $cities = array_values(array_unique(array_column($blocks, 'city')));
    $held = $db->all("SELECT `b`.`id`, `b`.`userid`, `b`.`city`, `u`.`gang`, `u`.`level`, `u`.`username`, `u`.`laston`, EXISTS (SELECT 1 FROM `v4_phone_contacts` WHERE `userid` = `b`.`userid` AND `who` = 'quill') AS `quill`
        FROM `v4_blocks` AS `b` INNER JOIN `users` AS `u` ON `u`.`userid` = `b`.`userid` WHERE `b`.`userid` > 0 AND `b`.`city` IN ({$marks($cities)})", $cities);
    $held = array_column($held, null, 'id');
    $levels ??= array_column($db->all("SELECT `cityid`, `cityminlevel` FROM `cities` WHERE `cityid` IN ({$marks($cities)})", $cities), 'cityminlevel', 'cityid');
    $guards = array_column($db->all("SELECT `id`, `userid`, `name`, `face`, `trade`, `level`, `posted`, `paid_until`, `cells_until` FROM `v4_outfit` WHERE `posted` IN ({$marks($ids)}) AND `posted` > 0", $ids), null, 'posted');
    $minds = [];
    foreach ($db->all("SELECT `m`.`block`, `m`.`userid`, `u`.`username`, `u`.`gang` FROM `v4_block_minders` AS `m` INNER JOIN `users` AS `u` ON `u`.`userid` = `m`.`userid` WHERE `m`.`block` IN ({$marks($ids)})", $ids) as $m) {
        $minds[(int)$m['block']][] = $m;
    }
    $leans = array_column($db->all("SELECT * FROM `v4_leans` WHERE `live` = 1 AND (`block` IN ({$marks($ids)})" . ($of > 0 ? ' OR `by_user` = ?)' : ')'), $of > 0 ? array_merge($ids, [$of]) : $ids), null, 'block');
    foreach ($of > 0 ? $leans : [] as $l) {
        $busy = (int)$l['by_user'] === $of ? $l : $busy;
    }
    $flag = fn (array $h): string => (int)$h['gang'] > 0 ? "g{$h['gang']}" : "u{$h['userid']}";
    $out = [];
    foreach ($blocks as $b) {
        $id = (int)$b['id'];
        $h = $held[$id] ?? null;
        $mine = $h === null ? [] : array_filter($held, fn (array $o): bool => (int)$o['city'] === (int)$b['city'] && $flag($o) === $flag($h));
        $guard = $guards[$id] ?? null;
        if ($guard !== null && ($h === null || (int)$guard['userid'] !== (int)$h['userid'] || (int)$guard['paid_until'] <= time() || (int)$guard['cells_until'] > time())) {
            $guard = null;                           // nobody stands on a corner for nothing, or from a cell
        }
        $watch = $h === null || (int)$h['gang'] === 0 ? [] : array_values(array_filter($minds[$id] ?? [], fn (array $m): bool => (int)$m['gang'] === (int)$h['gang'] && (int)$m['userid'] !== (int)$h['userid']));
        $out[$id] = ['level' => (int)($h['level'] ?? 1), 'gang' => (int)($h['gang'] ?? 0), 'name' => (string)($h['username'] ?? ''), 'gone' => $h === null && (int)$b['userid'] > 0, 'city_level' => max(1, (int)($levels[$b['city']] ?? 1)), 'quill' => (int)($h['quill'] ?? 0) === 1,
            'guard' => $guard, 'minds' => count($watch), 'watch' => $watch, 'near' => count(array_intersect(racket_block($id)['near'], array_map(fn (array $o): int => (int)$o['id'] % 100, $mine))), 'here' => count($mine),
            'lean' => isset($leans[$id]) ? ['moves' => (int)$leans[$id]['moves'], 'dmg' => (int)$leans[$id]['dmg'], 'opens' => (int)$leans[$id]['opens'], 'log' => json_decode((string)$leans[$id]['log'], true) ?: []] + $leans[$id] : null];
    }
    return $out;
}

function racket_news(int $userid, int $block, string $text, string $tone = ''): void
{
    global $db;
    $db->insert('v4_block_news', ['userid' => $userid, 'block' => $block, 'at' => time(), 'tone' => $tone, 'text' => substr($text, 0, 255)]);
}

/** Tell a player something that cannot wait for them to look at the map. $text is plain. */
function racket_tell(int $userid, int $block, string $text, string $tone = 'bad'): void
{
    racket_news($userid, $block, $text, $tone);
    event_add($userid, e($text) . " <a href='turf.php?block={$block}'>Go and see</a>");
}

/** Turn a block back over to the mob it came from. What is in the till goes to whoever had it. */
function racket_release(array $b, int $now): array
{
    global $db;
    if ($b['userid'] > 0 && $b['till'] >= 100) {
        wallet_give($b['userid'], 'money', intdiv($b['till'], 100));
    }
    $db->exec('UPDATE `v4_outfit` SET `posted` = 0 WHERE `posted` = ?', [$b['id']]);
    $db->exec('DELETE FROM `v4_block_minders` WHERE `block` = ?', [$b['id']]);
    return racket_fresh($b, 0, $now);
}

/** A block in new hands: nothing running, nothing owed. */
function racket_fresh(array $b, int $userid, int $now): array
{
    return ['userid' => $userid, 'since' => $now, 'at' => $now, 'racket' => '', 'rate' => 1, 'good' => 4500, 'eyes' => 1000, 'till' => 0, 'filled' => 0, 'orders' => $userid > 0 ? 'men' : racket_random_orders(), 'beat_until' => 0, 'shut_until' => 0, 'stock_until' => 0,
        'walked' => 0, 'treated' => 0, 'safe_until' => $userid > 0 ? $now + MCC_LEAN_SAFE : 0, 'raid_at' => 0, 'raid_told' => 0, 'mob_at' => 0, 'inc' => '', 'inc_at' => $now + random_int(6, 20) * 3600, 'memory' => '', 'tended' => $now, 'taken' => 0, 'next_at' => 0] + $b;
}

/** When a mob will next come for a block, by how many the same flag has in its city. */
function racket_mob_due(int $here, int $now): int
{
    [$lo, $hi] = MCC_MOB_DAYS[max(0, min(count(MCC_MOB_DAYS), $here) - 1)];
    return $now + random_int($lo * 24, $hi * 24) * 3600;
}

/** Do to the rest of the game what has just happened to a block. Returns the row, which may have gone back to the mob. */
function racket_happened(array $b, array $said, array $x, int $now): array
{
    global $db;
    $about = racket_block($b['id']);
    [$me, $id, $name] = [$b['userid'], $b['id'], $about['name']];
    foreach ($said as [$what, $n]) {
        $who = $about['people'][random_int(0, 2)];
        if ($what === 'warn' && $n > 0) {
            $when = 'around ' . date('H:i', $b['raid_at']);
            racket_tell($me, $id, [1 => "{$who['who']} says two police vans are asking the way to {$name}. They will be there {$when}.", 2 => "Sergeant Quill hears that {$name} is getting a visit {$when}.", 3 => "The constable on {$name} is walking his beat backwards tonight. Expect company {$when}."][$n]);
            if ($n === 2) {
                phone_say($me, 'quill', "You did not get this from me. {$name}, {$when}, and they are bringing the big van. Were I you I would have the blinds down.");
            }
        } elseif ($what === 'raid') {
            racket_tell($me, $id, "They raided {$name}" . ($n > 0 ? ' and took ' . money_formatter($n) . ' out of the till.' : ' and found an empty till.') . ' It is shut for ' . MCC_RACKET_RAID_SHUT . ' hours.');
            if ($x['guard'] !== null) {
                $db->exec('UPDATE `v4_outfit` SET `cells_until` = ? WHERE `id` = ?', [$now + random_int(3, 6) * 3600, (int)$x['guard']['id']]);
                racket_news($me, $id, "{$x['guard']['name']} was on the corner when they came, and is in a cell.", 'bad');
            }
            heat_add($me, 8, "had a racket raided on {$name}");
        } elseif ($what === 'dry') {
            racket_tell($me, $id, "The police broke down a door on {$name} and found a man asleep and a cat. They have gone away to be embarrassed.", 'good');
        } elseif ($what === 'shop') {
            racket_news($me, $id, "{$about['people'][$n]['who']} has put the shutters up. {$name} has had enough of you.", 'bad');
        } elseif ($what === 'inc') {
            racket_news($me, $id, "{$name} wants a word with you: " . lcfirst(racket_incident($b)['title']) . '.');
        } elseif ($what === 'drift') {
            racket_tell($me, $id, "Nobody has seen you on {$name} for two weeks, so " . racket_mob($about) . ' moved back in. Your share of the till was sent on.');
            $b = racket_release($b, $now);
        }
    }
    return $b;
}

/** The end of an attempt on a block, one way or the other. */
function racket_lean_over(array $lean, string $state, int $now): void
{
    global $db;
    $db->exec('UPDATE `v4_leans` SET `live` = NULL, `state` = ?, `moves` = ?, `dmg` = ?, `log` = ?, `ended` = ? WHERE `id` = ?', [$state, $lean['moves'], $lean['dmg'], json_encode($lean['log']), $now, (int)$lean['id']]);
}

/**
 * Whatever is due on a block that is not the block's own doing: a mob's next move, a mob setting out, somebody who has
 * lost interest. A mob that is late moves once and waits again, so nobody comes back to find a day's moves already made.
 */
function racket_visitors(array $b, array &$x, int $now): array
{
    global $db;
    $lean = $x['lean'];
    $about = racket_block($b['id']);
    $me = $b['userid'];
    if ($lean !== null && rock_safe($me)) {                 // nobody leans on what belongs to Blackfin Rock (Rock.php)
        racket_lean_over($lean, 'dropped', $now);
        $x['lean'] = null;
    } elseif ($lean !== null && (int)$lean['by_user'] > 0 && $lean['opens'] + MCC_LEAN_LAPSE <= $now) {
        racket_lean_over($lean, 'dropped', $now);
        $x['lean'] = null;
        if ($me > 0) {
            $b['safe_until'] = $lean['moves'] > 0 ? $now + MCC_LEAN_SAFE : $b['safe_until'];
            racket_tell($me, $b['id'], "{$lean['by_name']} has stopped coming round {$about['name']}.", 'good');
        }
    } elseif ($lean !== null && (int)$lean['by_user'] === 0 && $me > 0 && $lean['opens'] <= $now) {
        $likes = MCC_MOB_TEMPER[$about['gangsters']['temper']];
        $others = array_values(array_diff(array_keys(MCC_LEAN_MOVES), [$likes]));
        $move = random_int(1, 100) <= 60 ? $likes : $others[random_int(0, 1)];
        $hit = racket_hit($move, $b['orders'], min(6, $x['here']), MCC_MOB_HIT);
        $grip = racket_grip($b, $x, $now)['total'];
        $lean['moves']++;
        $lean['dmg'] += $hit;
        $lean['log'][] = ['move' => $move, 'orders' => $b['orders'], 'hit' => $hit, 'at' => $now];
        if ($lean['dmg'] >= $grip) {
            racket_lean_over($lean, 'won', $now);
            $x['lean'] = null;
            racket_tell($me, $b['id'], "{$about['gangsters']['name']} have taken {$about['name']} back. You got out with what was in the till.");
            wire_post('gang', $me, "has lost {$about['name']} to " . racket_mob($about), $b['city']);
            $b = racket_release($b, $now);
        } elseif ($lean['moves'] >= 3) {
            racket_lean_over($lean, 'lost', $now);
            $x['lean'] = null;
            $b['safe_until'] = max($b['safe_until'], $now + MCC_LEAN_SAFE);
            $b['good'] = min(10000, $b['good'] + 600);
            $b['mob_at'] = racket_mob_due($x['here'], $now);
            racket_tell($me, $b['id'], "{$about['name']} held. {$about['gangsters']['boss']} has called the boys home, and the street has seen it.", 'good');
        } else {
            $lean['opens'] = $now + MCC_LEAN_GAP;
            $db->exec('UPDATE `v4_leans` SET `moves` = ?, `dmg` = ?, `opens` = ?, `log` = ? WHERE `id` = ?', [$lean['moves'], $lean['dmg'], $lean['opens'], json_encode($lean['log']), (int)$lean['id']]);
            $x['lean'] = $lean;
            $left = $grip - $lean['dmg'];
            $text = racket_move_text($move, $about['gangsters']['name'], $about) . ($left <= 25 ? ' One more like that will do it.' : '');
            $left <= 25 ? racket_tell($me, $b['id'], $text) : racket_news($me, $b['id'], $text, 'bad');
        }
    } elseif ($lean === null && $me > 0 && $b['mob_at'] > 0 && $b['mob_at'] <= $now) {
        if (rock_safe($me) || (int)$db->value('SELECT COUNT(*) FROM `v4_leans` WHERE `against` = ? AND `live` = 1', [$me], 0) > 0) {
            $b['mob_at'] = $now + 86400;             // one trouble at a time
        } else {
            $db->insert('v4_leans', ['block' => $b['id'], 'by_user' => 0, 'by_name' => $about['gangsters']['name'], 'against' => $me, 'opens' => $now + MCC_LEAN_GAP, 'log' => '[]', 'started' => $now]);
            $x['lean'] = racket_context([$b])[$b['id']]['lean'];
            $b['mob_at'] = 0;
            racket_tell($me, $b['id'], "{$about['gangsters']['boss']} wants {$about['name']} back. " . ['hot' => 'There will be broken glass by', 'rich' => 'There will be envelopes going round by', 'sly' => 'Somebody will be talking to the police by'][$about['gangsters']['temper']] . ' ' . date('H:i', $now + MCC_LEAN_GAP) . ', and it will be over in a day.');
        }
    }
    return $b;
}

/** What a move looked like from the pavement, in plain text. */
function racket_move_text(string $move, string $who, array $about): string
{
    $p = $about['people'][random_int(0, 2)];
    $all = ['muscle' => ["{$who} came down {$about['name']} with crowbars. {$p['who']} is short of a window.", "Somebody from {$who} put a car through the front of {$p['who']}. Slowly, to make the point.", "{$who} stood outside every door on {$about['name']} from two until four. That was all. It was enough."],
        'money' => ["{$who} left an envelope at every door on {$about['name']}.", "{$p['who']} has a new coat, and it came from {$who}.", "{$who} have offered to charge {$about['name']} nothing at all until the spring."],
        'whisper' => ["Somebody has told the precinct a great deal about {$about['name']}, and spelled it correctly.", "There were two detectives at {$about['name']} today, asking for you by name. {$who} sent them.", "A letter about {$about['name']} was read out at the morning parade. {$who} have nice handwriting."]][$move];
    return $all[random_int(0, count($all) - 1)];
}

/** When somebody next has to look at a block. */
function racket_next(array $b, ?array $lean, int $now): int
{
    $when = [];
    if ($b['userid'] > 0) {
        $when = [$now + 3 * 3600, $b['raid_at'], $b['mob_at']];
    }
    if ($lean !== null) {
        $when[] = (int)$lean['by_user'] > 0 ? (int)$lean['opens'] + MCC_LEAN_LAPSE : (int)$lean['opens'];
    }
    $when = array_filter($when);
    return $when ? max($now + 60, min($when)) : 0;
}

function racket_save(array $b): void
{
    global $db;
    static $cols = ['userid', 'since', 'at', 'racket', 'rate', 'good', 'eyes', 'till', 'filled', 'orders', 'beat_until', 'shut_until', 'stock_until', 'walked', 'treated', 'safe_until', 'raid_at', 'raid_told', 'mob_at', 'inc', 'inc_seq', 'inc_at', 'memory', 'tended', 'taken', 'next_at'];
    $db->exec('UPDATE `v4_blocks` SET ' . implode(', ', array_map(fn (string $c): string => "`{$c}` = ?", $cols)) . ' WHERE `id` = ?', [...array_map(fn (string $c): mixed => $b[$c], $cols), $b['id']]);
}

/**
 * One piece of business on some blocks. Everybody it could touch is locked first, in order of their number, then the
 * blocks; each is brought up to date; and then $work, if there is any, is given the blocks, what surrounds them and the
 * player, all by reference where it may change them. It returns what happened, or a sentence saying why not.
 */
function racket_open(array $ids, int $userid, ?callable $work = null, ?int $now = null): array|string
{
    global $db;
    $now ??= time();
    $ids = array_values(array_unique(array_map('intval', $ids)));
    sort($ids);
    if (!$ids) {
        return 'There is nothing there.';
    }
    $marks = implode(', ', array_fill(0, count($ids), '?'));
    // read before the transaction starts: a plain read inside it would fix what every later read sees, from before the locks
    $before = array_column($db->all("SELECT `id`, `userid` FROM `v4_blocks` WHERE `id` IN ({$marks})", $ids), 'userid', 'id');
    return $db->transaction(function () use ($db, $ids, $marks, $before, $userid, $work, $now): array|string {
        $people = array_values(array_unique(array_filter(array_map('intval', [$userid, ...array_values($before)]))));
        sort($people);
        $me = null;
        if ($people) {
            $rows = array_column($db->all('SELECT `userid`, `username`, `level`, `location`, `gang`, `jail`, `hospital`, `energy`, `maxenergy`, `brave`, `maxbrave`, `money` FROM `users` WHERE `userid` IN (' . implode(', ', array_fill(0, count($people), '?')) . ') ORDER BY `userid` FOR UPDATE', $people), null, 'userid');
            $me = $rows[$userid] ?? null;
        }
        $blocks = array_column(array_map('racket_row', $db->all("SELECT * FROM `v4_blocks` WHERE `id` IN ({$marks}) ORDER BY `id` FOR UPDATE", $ids)), null, 'id');
        foreach ($blocks as $id => $b) {
            if ($b['userid'] !== (int)($before[$id] ?? 0)) {
                return 'That has just changed hands. Look again.';
            }
        }
        $x = racket_context($blocks);
        foreach ($blocks as $id => $b) {
            if ($x[$id]['gone']) {                   // the holder's account, or their city, is no more
                $b = racket_release($b, $now);
            }
            [$b, $said] = racket_advance($b, $now, $x[$id]);
            $b = racket_happened($b, $said, $x[$id], $now);
            if ($b['userid'] === 0 && (int)($before[$id] ?? 0) > 0 && $x[$id]['lean'] !== null) {
                racket_lean_over($x[$id]['lean'], 'dropped', $now);              // nobody left to lean on
                $x[$id]['lean'] = null;
            }
            $blocks[$id] = racket_visitors($b, $x[$id], $now);
        }
        $out = $work === null ? [] : $work($blocks, $x, $me, $now);
        foreach ($blocks as $id => $b) {
            $b['next_at'] = racket_next($b, $x[$id]['lean'], $now);
            racket_save($b);
        }
        return $out;
    });
}

/** As racket_open(), for one block the player holds. $work gets the block by reference, what surrounds it, and the player. */
function racket_mine(int $userid, int $id, callable $work): array|string
{
    return racket_open([$id], $userid, function (array &$blocks, array &$x, ?array $me, int $now) use ($userid, $id, $work): array|string {
        if ($me === null || !isset($blocks[$id]) || $blocks[$id]['userid'] !== $userid) {
            return 'You do not hold that block.';
        }
        $out = $work($blocks[$id], $x[$id], $me, $now);
        if (is_array($out)) {
            $blocks[$id]['tended'] = $now;
        }
        return $out;
    });
}

/** Why a player cannot do something on the spot, or null. */
function racket_absent(array $me, int $city): ?string
{
    return match (true) {
        (int)$me['jail'] > 0 => 'Not from a cell.',
        (int)$me['hospital'] > 0 => 'Not from a hospital bed.',
        (int)$me['location'] !== $city => 'You would have to be there.',
        default => null,
    };
}

/** Bring a player's own blocks up to date if an hour or more has gone by. Called when the map is opened. */
function racket_look(array $mine, int $userid): bool
{
    $now = time();
    $old = array_filter($mine, fn (array $b): bool => $b['at'] <= $now - 3600 || ($b['next_at'] > 0 && $b['next_at'] <= $now));
    if ($old) {
        racket_open(array_keys($old), $userid);
    }
    return (bool)$old;
}

/**
 * The jobs due on blocks whose holders may be asleep. Asked on every page from the skyline (see the foot of this file),
 * where it costs nothing until the moment in the 'engine_rackets_due' setting; then one request does up to three blocks.
 */
function racket_tick(?int $now = null): int
{
    global $db, $set;
    $now ??= time();
    $due = (string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_rackets_due'", [], '');
    if ($due === '' || (int)$due > $now || $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_rackets_due' AND `conf_value` = ?", [(string)($now + 60), $due]) !== 1) {
        return 0;
    }
    $ids = array_column($db->all('SELECT `id` FROM `v4_blocks` WHERE `next_at` > 0 AND `next_at` <= ? ORDER BY `next_at` LIMIT 3', [$now]), 'id');
    foreach ($ids as $id) {
        racket_open([(int)$id], 0, null, $now);
    }
    if (random_int(1, 50) === 1) {
        $db->exec('DELETE FROM `v4_block_news` WHERE `at` < ?', [$now - 21 * 86400]);
    }
    $next = count($ids) === 3 ? $now + 15 : min($now + 600, max($now + 60, (int)$db->value('SELECT MIN(`next_at`) FROM `v4_blocks` WHERE `next_at` > 0', [], $now + 600)));
    $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_rackets_due'", [(string)$next]);
    $set['engine_rackets_due'] = $next;
    return count($ids);
}

// ---- running a block. Each returns what happened, or a sentence saying why not

function racket_set_up(int $userid, int $id, string $racket): array|string
{
    return racket_mine($userid, $id, function (array &$b, array $x, array $me, int $now) use ($userid, $racket): array|string {
        if (!isset(MCC_RACKETS[$racket])) {
            return 'Choose what to run.';
        }
        if ($b['racket'] === $racket) {
            return 'You are running that here already.';
        }
        $cost = (int)round(racket_unit($x['level'], $x['city_level']) * MCC_RACKET_SETUP);
        if (!wallet_take($userid, 'money', $cost)) {
            return 'Setting up costs ' . money_formatter($cost) . ', and you do not have it on you.';
        }
        $was = intdiv($b['till'], 100);
        if ($was > 0) {
            wallet_give($userid, 'money', $was);
        }
        [$b['racket'], $b['till'], $b['filled'], $b['stock_until']] = [$racket, 0, 0, 0];
        if ($b['mob_at'] === 0 && $x['lean'] === null) {
            $b['mob_at'] = racket_mob_due($x['here'], $now);
        }
        return ['money' => $was - $cost];
    });
}

function racket_rate(int $userid, int $id, int $rate): array|string
{
    return racket_mine($userid, $id, function (array &$b) use ($rate): array|string {
        if (!isset(MCC_RACKET_RATES[$rate]) || $b['racket'] === '') {
            return 'There is nothing to set a price on.';
        }
        if ($b['rate'] === $rate) {
            return 'That is what they pay now.';
        }
        $b['rate'] = $rate;
        return [];
    });
}

function racket_orders(int $userid, int $id, string $orders): array|string
{
    return racket_mine($userid, $id, function (array &$b) use ($orders): array|string {
        if (!isset(MCC_LEAN_ORDERS[$orders])) {
            return 'Say how it should be held.';
        }
        if ($b['orders'] === $orders) {
            return 'Those are the orders now.';
        }
        $b['orders'] = $orders;
        return [];
    });
}

/**
 * Empty the tills of some blocks. In person all of it is yours; from another city whoever carries it keeps a share.
 * Returns ['money', 'kept', 'item', 'cool', 'influence', 'lines' => [plain text]].
 */
function racket_collect(int $userid, array $ids): array|string
{
    global $db;
    $out = racket_open($ids, $userid, function (array &$blocks, array $x, ?array $me, int $now) use ($db, $userid): array|string {
        $out = ['money' => 0, 'kept' => 0, 'item' => '', 'cool' => 0, 'influence' => [], 'lines' => []];
        $any = false;
        foreach ($blocks as $id => &$b) {
            if ($me === null || $b['userid'] !== $userid) {
                return 'You do not hold that block.';
            }
            if ($b['racket'] === '' || $b['filled'] < 1 || $b['till'] < 100) {
                continue;
            }
            $any = true;
            $about = racket_block($id);
            $pay = $b['till'] / 100;
            $hours = min($b['filled'], racket_hours($b, $x[$id]));
            $line = ['protection' => ['Nobody was late.', 'Seventeen envelopes, one of them perfumed.', 'They had it ready. They usually do.'], 'numbers' => ['Three hundred slips and one winner.', 'The draw was honest, more or less.', 'Somebody\'s aunt won. It is good for trade.'], 'book' => ['The last race is in.'],
                'cards' => ['The table was full until four.', 'A dentist lost his boat.', 'Green lamp, blue smoke, good night.'], 'bar' => ['Standing room only.', 'The choir was in good voice.', 'They drank it as fast as you could carry it.'], 'laundry' => ['It all came out clean.', 'Forty shirts and a great deal of soap.', 'Pressed, folded, and with no history at all.'],
                'pawn' => ['Two watches, a trumpet and a wooden leg.', 'Nobody came back for the cello.', 'Tickets on everything, tears on some of it.'], 'crates' => ['Gone in an hour.', 'All the boxes said FRAGILE. All of them were wrong.', 'The lorry will be missed.']][$b['racket']];
            $line = $line[random_int(0, count($line) - 1)];
            if ($b['racket'] === 'book') {
                $luck = random_int(40, 160);
                $pay *= $luck / 100;
                $line = $luck < 75 ? 'The favourite won. The favourite always wins on the wrong day.' : ($luck > 125 ? 'A horse at forty to one, and nobody had it but the book.' : $line);
            } elseif ($b['racket'] === 'cards' && $hours >= 3 && random_int(1, 100) <= 10) {
                $b['good'] = max(0, $b['good'] - 500);
                $line = 'A table went over and two men went out of the window. The street did not enjoy it.';
            } elseif ($b['racket'] === 'pawn' && $out['item'] === '' && random_int(1, 1000) <= intdiv($hours * 1000, 600)) {
                $item = outfit_find(min((int)$me['level'], $x[$id]['city_level'] + MCC_RACKET_REACH));
                if ($item !== null) {
                    item_add($userid, (int)$item['itmid'], 1);
                    $out['item'] = $item['itmname'];
                    $line = "Nobody came back for the {$item['itmname']}.";
                }
            } elseif ($b['racket'] === 'laundry' && $hours >= 12) {
                $out['cool'] += 6;
            }
            $away = racket_absent($me, $b['city']) !== null;
            $keep = $away ? (int)floor($pay * MCC_RACKET_RUNNER / 100) : 0;
            $pay = (int)floor($pay) - $keep;
            $out['kept'] += $keep;
            $out['money'] += $pay;
            $out['lines'][] = "{$about['name']}: " . $line;
            if ($hours >= 4 && (int)$me['gang'] > 0) {
                $out['influence'][$b['city']] = ($out['influence'][$b['city']] ?? 0) + MCC_RACKET_INFLUENCE;
            }
            $b['taken'] += $pay;
            $b['till'] = $b['filled'] = 0;
            $b['tended'] = $now;
        }
        unset($b);
        if (!$any) {
            return 'Nothing in the till yet. Give it an hour.';
        }
        wallet_give($userid, 'money', $out['money']);
        foreach ($out['influence'] as $city => $points) {
            turf_add($city, (int)$me['gang'], $points, null, $userid);
        }
        return $out;
    });
    if (is_array($out) && $out['cool'] > 0) {
        heat_cool($userid, $out['cool']);
    }
    return $out;
}

/** Pay the constable for another three days. */
function racket_beat(int $userid, int $id): array|string
{
    return racket_mine($userid, $id, function (array &$b, array $x, array $me, int $now) use ($userid): array|string {
        if ($b['beat_until'] > $now + 86400) {
            return 'He has been paid until ' . date('l', $b['beat_until']) . '. Any more and he will buy a car.';
        }
        $cost = racket_beat_price($x);
        if (!wallet_take($userid, 'money', $cost)) {
            return 'He wants ' . money_formatter($cost) . ', and you do not have it on you.';
        }
        $b['beat_until'] = max($now, $b['beat_until']) + MCC_RACKET_BEAT[1] * 86400;
        return ['money' => -$cost, 'until' => $b['beat_until']];
    });
}

function racket_beat_price(array $x): int
{
    return (int)round(racket_unit($x['level'], $x['city_level']) * MCC_RACKET_BEAT[2]);
}

/** Pull the blinds down for the night: nothing comes in, and there is nothing to find. Or put them up again. */
function racket_blinds(int $userid, int $id, bool $down): array|string
{
    return racket_mine($userid, $id, function (array &$b, array $x, array $me, int $now) use ($down): array|string {
        if ($b['racket'] === '') {
            return 'There is nothing to hide yet.';
        }
        if (!$down) {
            if ($b['shut_until'] <= $now) {
                return 'It is open.';
            }
            return 'It opens by itself at ' . date('H:i', $b['shut_until']) . '.';
        }
        if ($b['shut_until'] > $now) {
            return 'It is shut already.';
        }
        $b['shut_until'] = $now + MCC_RACKET_BLINDS * 3600;
        if ($b['raid_at'] > 0 && $b['raid_told'] > 0) {
            $b['shut_until'] = max($b['shut_until'], $b['raid_at'] + 3600);      // you know when they are coming
        }
        return ['until' => $b['shut_until']];
    });
}

/** Walk down the street and say hello. Once a day. */
function racket_walk(int $userid, int $id): array|string
{
    return racket_mine($userid, $id, function (array &$b, array $x, array $me, int $now) use ($userid): array|string {
        $why = racket_absent($me, $b['city']);
        if ($why !== null) {
            return $why;
        }
        if ($b['walked'] > $now - 20 * 3600) {
            return 'They have seen you today.';
        }
        $cost = racket_energy($me, MCC_RACKET_WALK[0]);
        if (!bar_spend($userid, 'energy', $cost)) {
            return "It takes {$cost} energy, and you do not have it.";
        }
        $b['walked'] = $now;
        $b['good'] = min(10000, $b['good'] + MCC_RACKET_WALK[1] * 100);
        return ['energy' => -$cost];
    });
}

function racket_energy(array $me, int $percent): int
{
    return max(1, (int)round((int)$me['maxenergy'] * $percent / 100));
}

function racket_treat_price(array $x): int
{
    return (int)round(racket_unit($x['level'], $x['city_level']) * MCC_RACKET_TREAT[0]);
}

/** Do something for the street: it costs, and it is worth it every other day. */
function racket_treat(int $userid, int $id): array|string
{
    return racket_mine($userid, $id, function (array &$b, array $x, array $me, int $now) use ($userid): array|string {
        if ($b['treated'] > $now - MCC_RACKET_TREAT[2] * 86400) {
            return 'They are still talking about the last time. Leave it until ' . date('l', $b['treated'] + MCC_RACKET_TREAT[2] * 86400) . '.';
        }
        $cost = racket_treat_price($x);
        if (!wallet_take($userid, 'money', $cost)) {
            return 'That is ' . money_formatter($cost) . ', and you do not have it on you.';
        }
        $b['treated'] = $now;
        $b['good'] = min(10000, $b['good'] + MCC_RACKET_TREAT[1] * 100);
        return ['money' => -$cost];
    });
}

/** Bring a bottled barrel up from the cellar to the bar. */
function racket_stock(int $userid, int $id): array|string
{
    global $db;
    return racket_mine($userid, $id, function (array &$b, array $x, array $me, int $now) use ($db, $userid): array|string {
        if ($b['racket'] !== 'bar') {
            return 'There is no bar here.';
        }
        if ($b['stock_until'] > $now + 86400) {
            return 'There is plenty behind the bar.';
        }
        $row = $db->row("SELECT * FROM `v4_barrels` WHERE `userid` = ? AND `state` = 'bottled' ORDER BY `top`, `id` LIMIT 1 FOR UPDATE", [$userid]);
        if ($row === null || $db->exec("UPDATE `v4_barrels` SET `state` = 'sold', `done_at` = ?, `city` = 0, `got` = 0 WHERE `id` = ? AND `state` = 'bottled'", [$now, (int)$row['id']]) !== 1) {
            return 'You have nothing bottled. The cellar is where that starts.';
        }
        $b['stock_until'] = max($now, $b['stock_until']) + 3 * 86400;
        return ['label' => still_label($row)];
    });
}

/** Answer what is happening on a block. $seq says which happening, so an old page cannot answer a new one. */
function racket_answer(int $userid, int $id, int $seq, int $way): array|string
{
    return racket_mine($userid, $id, function (array &$b, array $x, array $me, int $now) use ($userid, $seq, $way): array|string {
        $e = racket_incident($b);
        if ($e === null || $b['inc_seq'] !== $seq) {
            return 'That has blown over.';
        }
        if (!isset($e['ways'][$way])) {
            return 'Say what you will do.';
        }
        if ((int)$me['jail'] > 0 || (int)$me['hospital'] > 0) {
            return 'Not from in here. It will wait.';
        }
        [, $cost, $fx, $text] = $e['ways'][$way];
        $unit = racket_unit($x['level'], $x['city_level']);
        $money = (int)round($unit * ($cost['money'] ?? 0) / 10);
        $energy = isset($cost['energy']) ? racket_energy($me, $cost['energy']) : 0;
        if ((int)$me['money'] < $money || (int)$me['energy'] < $energy) {
            return (int)$me['money'] < $money ? 'That takes ' . money_formatter($money) . ', and you do not have it on you.' : "That takes {$energy} energy, and you do not have it.";
        }
        wallet_take($userid, 'money', $money);       // the player's row is locked: what was there a moment ago still is
        bar_spend($userid, 'energy', $energy);
        $b['good'] = max(0, min(10000, $b['good'] + ($fx['good'] ?? 0) * 100));
        $b['eyes'] = max(0, min(10000, $b['eyes'] + ($fx['eyes'] ?? 0) * 100));
        $b['till'] = max(0, $b['till'] + (int)round($unit * ($fx['till'] ?? 0) * 10));
        $b['filled'] = max(1, $b['filled']);
        $m = json_decode($b['memory'], true) ?: ['later' => [], 'seen' => []];
        if (isset($fx['then'])) {
            $m['later'][] = [$fx['then'][0], $now + $fx['then'][1] * 86400];
        }
        $b['memory'] = (string)json_encode($m);
        $b['inc'] = '';
        $b['inc_at'] = $now + random_int(...MCC_RACKET_INCIDENT) * 3600;
        return ['title' => $e['title'], 'text' => $text, 'gains' => ['money' => -$money, 'energy' => -$energy], 'good' => $fx['good'] ?? 0, 'eyes' => $fx['eyes'] ?? 0, 'till' => $fx['till'] ?? 0];
    });
}

/** Post somebody from the outfit on a block ($who > 0), or bring back whoever is there. */
function racket_post(int $userid, int $id, int $who): array|string
{
    global $db;
    return racket_mine($userid, $id, function (array &$b, array $x, array $me, int $now) use ($db, $userid, $id, $who): array|string {
        $m = $who > 0 ? $db->row('SELECT * FROM `v4_outfit` WHERE `id` = ? AND `userid` = ? FOR UPDATE', [$who, $userid]) : null;
        if ($who > 0 && $m === null) {
            return 'They do not work for you.';
        }
        if ($who > 0 && outfit_state($m, $now) !== 'free') {
            return "{$m['name']} is busy.";
        }
        if ($who > 0 && (int)$m['paid_until'] <= $now) {
            return "{$m['name']} wants paying first.";
        }
        $back = $db->exec('UPDATE `v4_outfit` SET `posted` = 0 WHERE `posted` = ?', [$id]);
        if ($who > 0) {
            $db->exec('UPDATE `v4_outfit` SET `posted` = ? WHERE `id` = ?', [$id, $who]);
        } elseif ($back === 0) {
            return 'There is nobody there to bring back.';
        }
        return ['name' => $m['name'] ?? ''];
    });
}

/** Keep an eye on a block somebody else in the gang holds, or stop. */
function racket_mind(int $userid, int $id, bool $on): array|string
{
    global $db;
    return racket_open([$id], $userid, function (array $blocks, array $x, ?array $me, int $now) use ($db, $userid, $id, $on): array|string {
        if (!$on) {
            return $db->exec('DELETE FROM `v4_block_minders` WHERE `userid` = ? AND `block` = ?', [$userid, $id]) === 1 ? ['on' => false] : 'You are not watching it.';
        }
        $b = $blocks[$id] ?? null;
        if ($b === null || $me === null || (int)$me['gang'] === 0 || $b['userid'] === 0 || $b['userid'] === $userid || $x[$id]['gang'] !== (int)$me['gang']) {
            return 'You can only watch a block for somebody in your gang.';
        }
        if (in_array($userid, array_map(fn (array $m): int => (int)$m['userid'], $x[$id]['watch']), true)) {
            return 'You are watching it already.';
        }
        if ($x[$id]['minds'] >= MCC_GRIP['minds']) {
            return 'There are enough of you on that corner.';
        }
        $db->run('REPLACE INTO `v4_block_minders` (`userid`, `block`, `since`) VALUES (?, ?, ?)', [$userid, $id, $now]);
        racket_news($b['userid'], $id, "{$me['username']} is keeping an eye on " . racket_block($id)['name'] . ' for you.', 'good');
        return ['on' => true];
    });
}

/** Give a block up. */
function racket_leave(int $userid, int $id): array|string
{
    return racket_mine($userid, $id, function (array &$b, array &$x, array $me, int $now): array|string {
        if ($x['lean'] !== null) {
            racket_lean_over($x['lean'], 'won', $now);
            $x['lean'] = null;
        }
        $was = intdiv($b['till'], 100);
        $b = racket_release($b, $now);
        return ['money' => $was];
    });
}

// ---- taking a block

/** Why a player cannot start leaning on a block, or null. $mine is how many they hold. */
function racket_refusal(array $b, array $x, array $me, int $mine, int $now): ?string
{
    $places = racket_places((int)$me['level'], (int)$me['gang'] > 0);
    return match (true) {
        (int)$me['level'] < MCC_RACKET_LEVEL => 'Nobody on a corner listens to you before level ' . MCC_RACKET_LEVEL . '.',
        $b['userid'] === (int)$me['userid'] => 'It is yours already.',
        $mine >= $places => "You have {$mine} " . ($mine === 1 ? 'block' : 'blocks') . ', and that is all you can look after' . ' at your level' . '. Give one up first.',
        $x['lean'] !== null => ((int)$x['lean']['by_user'] === (int)$me['userid'] ? 'You are' : 'Somebody else is') . ' leaning on it already.',
        $b['userid'] > 0 && (int)$me['gang'] > 0 && $x['gang'] === (int)$me['gang'] => 'It belongs to one of your own.',
        rock_safe($b['userid']) => rock_no((int)$me['userid']),
        $b['userid'] > 0 && $b['safe_until'] > $now => 'The street is still sweeping up from the last time. Nobody will move on it before ' . date('l H:i', $b['safe_until']) . '.',
        $b['userid'] > 0 && (int)$me['level'] > (int)floor($x['level'] * MCC_LEAN_REACH[0] + MCC_LEAN_REACH[1]) => "{$x['name']} is a long way below you. People would talk.",
        default => $b['userid'] > 0 ? pact_forbids((int)$me['gang'], (int)$x['gang'], (int)$me['userid']) : null,          // a treaty (Pacts.php)
    };
}

/**
 * Make a move on a block: the first one starts it. Against a mob a move is made there and then. Against a player the
 * first call only sends word, and each move after it is made when its time comes.
 */
function racket_lean(int $userid, int $id, string $move): array|string
{
    global $db;
    $out = racket_open([$id], $userid, function (array &$blocks, array &$x, ?array $me, int $now) use ($db, $userid, $id, $move): array|string {
        $b = $blocks[$id] ?? null;
        if ($b === null || $me === null) {
            return 'There is no such block.';
        }
        [$x1, $about] = [$x[$id], racket_block($id)];
        $why = racket_absent($me, $b['city']);
        if ($why !== null) {
            return $why;
        }
        if ($b['userid'] === 0 && !isset(MCC_LEAN_MOVES[$move])) {
            return 'Say how.';
        }
        $lean = $x1['lean'];
        $first = $lean === null || (int)$lean['by_user'] !== $userid;
        if ($first) {
            $mine = (int)$db->value('SELECT COUNT(*) FROM `v4_blocks` WHERE `userid` = ?', [$userid], 0);
            $why = racket_refusal($b, $x1, $me, $mine, $now);
            if ($why === null && $db->value('SELECT 1 FROM `v4_leans` WHERE `by_user` = ? AND `live` = 1 LIMIT 1', [$userid]) !== null) {
                $why = 'You are leaning on somebody already. One at a time.';
            }
            if ($why === null && $b['userid'] > 0 && $db->value('SELECT 1 FROM `v4_leans` WHERE `against` = ? AND `live` = 1 LIMIT 1', [$b['userid']]) !== null) {
                $why = "{$x1['name']} has somebody else to deal with. Wait your turn.";
            }
            if ($why === null && $b['userid'] > 0 && $db->value('SELECT 1 FROM `v4_leans` WHERE `by_user` = ? AND `against` = ? AND `started` > ? LIMIT 1', [$userid, $b['userid'], $now - MCC_LEAN_GRUDGE]) !== null) {
                $why = "You have had your go at {$x1['name']} this week.";          // no hounding, and no friend holding the door shut
            }
            if ($why === null && $b['userid'] === 0 && $db->value("SELECT 1 FROM `v4_leans` WHERE `block` = ? AND `by_user` = ? AND `state` = 'lost' AND `ended` > ? LIMIT 1", [$id, $userid, $now - MCC_LEAN_AGAIN]) !== null) {
                $why = 'They are expecting you. Let it cool for a few hours.';
            }
            if ($why !== null) {
                return $why;
            }
            $lean = ['block' => $id, 'by_user' => $userid, 'by_name' => $me['username'], 'against' => $b['userid'], 'opens' => $b['userid'] > 0 ? $now + MCC_LEAN_GAP : $now, 'log' => '[]', 'started' => $now];
            $lean = ['id' => $db->insert('v4_leans', $lean), 'moves' => 0, 'dmg' => 0, 'log' => []] + $lean;
            $x[$id]['lean'] = $lean;
            if ($b['userid'] > 0) {
                fair_broke($userid);             // they can be started on again: engine/mods/Fair.php
                racket_tell($b['userid'], $id, "{$me['username']} has sent word that they are taking {$about['name']}. The first move comes after " . date('H:i', $lean['opens']) . ', and it will be over in a day.');
                return ['sent' => true, 'opens' => $lean['opens']];
            }
        }
        if ($lean['opens'] > $now) {
            return 'Let the last one sink in first.';
        }
        if (!isset(MCC_LEAN_MOVES[$move])) {
            return 'Say how.';
        }
        $unit = racket_unit((int)$me['level'], $x1['city_level']);
        $cost = racket_move_cost($me, $unit);
        $gains = ['muscle' => ['energy' => -$cost['muscle']], 'whisper' => ['brave' => -$cost['whisper']], 'money' => ['money' => -$cost['money']]][$move];
        $paid = match ($move) { 'muscle' => bar_spend($userid, 'energy', $cost['muscle']), 'whisper' => bar_spend($userid, 'brave', $cost['whisper']), 'money' => wallet_take($userid, 'money', $cost['money']) };
        if (!$paid) {
            if ($first) {
                $db->exec('DELETE FROM `v4_leans` WHERE `id` = ?', [(int)$lean['id']]);
                $x[$id]['lean'] = null;
            }
            return ['muscle' => "That takes {$cost['muscle']} energy, and you do not have it.", 'whisper' => "That takes {$cost['whisper']} brave, and you do not have it.", 'money' => 'That takes ' . money_formatter($cost['money']) . ', and you do not have it on you.'][$move];
        }
        $hands = min(MCC_LEAN_HAND[2], (int)$db->value("SELECT COUNT(*) FROM `v4_lean_hands` WHERE `lean` = ? AND `side` = 'by'", [(int)$lean['id']], 0));
        $grip = $b['userid'] > 0 ? racket_grip($b, $x1, $now)['total'] : MCC_LEAN_GRIP[$about['grade']];
        $orders = $b['orders'];
        $edge = 2 * $hands + ($b['userid'] === 0 ? max(0, min(6, intdiv((int)$me['level'] - $x1['city_level'], 2))) : 0);
        $hit = racket_hit($move, $orders, $edge);
        if ($b['userid'] === 0 && $lean['moves'] === 0) {
            $hit = min($hit, $grip - 1);             // nobody hands a street over at the first knock
        }
        $lean['moves']++;
        $lean['dmg'] += $hit;
        $lean['log'][] = ['move' => $move, 'orders' => $orders, 'hit' => $hit, 'at' => $now];
        $o = MCC_LEAN_ORDERS[$orders];
        $out = ['move' => $move, 'orders' => $orders, 'hit' => $hit, 'how' => $o['stops'] === $move ? 'stopped' : ($o['weak'] === $move ? 'past' : 'even'), 'gains' => $gains, 'left' => max(0, $grip - $lean['dmg']), 'grip' => $grip, 'won' => false, 'over' => false, 'from' => $b['userid'], 'line' => racket_move_text($move, $me['username'], $about)];
        if ($lean['dmg'] >= $grip) {
            racket_lean_over($lean, 'won', $now);
            $x[$id]['lean'] = null;
            $used = array_count_values(array_column($lean['log'], 'move'));
            $was = $b['userid'];
            if ($was > 0) {
                racket_tell($was, $id, "{$me['username']} has taken {$about['name']} from you. You got out with what was in the till.");
                wire_post('gang', $userid, "has taken {$about['name']} from {$x1['name']}", $b['city']);
            } elseif ($about['grade'] === 'heart') {
                wire_post('gang', $userid, "has taken {$about['name']} out of the hands of " . racket_mob($about), $b['city']);
            }
            $b = racket_fresh(racket_release($b, $now), $userid, $now);
            $b['good'] = 4500 - 500 * ($used['muscle'] ?? 0) + 400 * ($used['money'] ?? 0);      // how you came is how they see you
            $b['eyes'] = 1000 + 600 * ($used['whisper'] ?? 0);
            $blocks[$id] = $b;
            $war = $was > 0 ? gang_war_side('block', (int)$me['gang'], $x1['gang'], $userid, $was, $b['city']) : 0;      // in a war between their gangs it scores (GangWar.php)
            return ['won' => true, 'over' => true, 'war' => $war] + $out;
        }
        if ($lean['moves'] >= 3) {
            racket_lean_over($lean, 'lost', $now);
            $x[$id]['lean'] = null;
            if ($b['userid'] > 0) {
                $blocks[$id]['safe_until'] = $now + MCC_LEAN_SAFE;
                $blocks[$id]['good'] = min(10000, $b['good'] + 600);
                racket_tell($b['userid'], $id, "{$about['name']} held. {$me['username']} has gone home, and the street has seen it.", 'good');
            } else {
                $blocks[$id]['orders'] = racket_random_orders();
            }
            return ['over' => true] + $out;
        }
        $never = $b['userid'] === 0 && $db->value("SELECT 1 FROM `v4_leans` WHERE `by_user` = ? AND `state` IN ('won', 'lost') LIMIT 1", [$userid]) === null;
        $lean['opens'] = $now + ($b['userid'] > 0 ? MCC_LEAN_GAP : ($never && $about['grade'] === 'loose' ? MCC_LEAN_FIRST : MCC_LEAN_WAIT[$about['grade']]));
        $db->exec('UPDATE `v4_leans` SET `moves` = ?, `dmg` = ?, `opens` = ?, `log` = ? WHERE `id` = ?', [$lean['moves'], $lean['dmg'], $lean['opens'], json_encode($lean['log']), (int)$lean['id']]);
        $x[$id]['lean'] = $lean;
        if ($b['userid'] > 0) {
            racket_tell($b['userid'], $id, $out['line'] . " {$me['username']} has made " . ($lean['moves'] === 1 ? 'one move' : 'two moves') . ' of three.' . ($out['left'] <= 25 ? ' One more like that will do it.' : ''));
        } else {
            $blocks[$id]['orders'] = racket_random_orders();             // they learn too
        }
        return $out + ['opens' => $lean['opens']];
    });
    if (is_array($out) && ($out['move'] ?? '') === 'muscle') {
        heat_add($userid, MCC_LEAN_HEAT, 'leaned on ' . racket_block($id)['name']);
    }
    if (is_array($out) && isset($out['sent'])) {
        pact_leaned($userid, $id);                                    // was there a treaty about that? (Pacts.php)
    }
    return $out;
}

/** What each move costs a player: energy, brave, money. */
function racket_move_cost(array $me, int $unit): array
{
    return ['muscle' => racket_energy($me, MCC_LEAN_COST['muscle']), 'whisper' => max(1, (int)round((int)$me['maxbrave'] * MCC_LEAN_COST['whisper'] / 100)), 'money' => (int)round($unit * MCC_LEAN_COST['money'])];
}

/** Stop leaning on a block. */
function racket_drop(int $userid, int $id): array|string
{
    return racket_open([$id], $userid, function (array &$blocks, array &$x, ?array $me, int $now) use ($userid, $id): array|string {
        $lean = $x[$id]['lean'] ?? null;
        if ($lean === null || (int)$lean['by_user'] !== $userid) {
            return 'You are not leaning on it.';
        }
        racket_lean_over($lean, 'dropped', $now);
        $x[$id]['lean'] = null;
        if ($blocks[$id]['userid'] > 0) {
            $blocks[$id]['safe_until'] = $lean['moves'] > 0 ? $now + MCC_LEAN_SAFE : $blocks[$id]['safe_until'];
            racket_tell($blocks[$id]['userid'], $id, "{$me['username']} has thought better of " . racket_block($id)['name'] . '.', 'good');
        }
        return [];
    });
}

/**
 * Stand on a corner while somebody is leaning on it: the holder, once between moves; somebody from the gang of either
 * side, once in all. For the holder's side it wins back some grip; for the other it makes the moves tell more.
 */
function racket_stand(int $userid, int $id): array|string
{
    global $db;
    return racket_open([$id], $userid, function (array $blocks, array &$x, ?array $me, int $now) use ($db, $userid, $id): array|string {
        $b = $blocks[$id] ?? null;
        $lean = $x[$id]['lean'] ?? null;
        if ($b === null || $me === null || $lean === null) {
            return 'Nobody is leaning on it.';
        }
        $why = racket_absent($me, $b['city']);
        if ($why !== null) {
            return $why;
        }
        $gang = (int)$me['gang'];
        $by = (int)$lean['by_user'];
        $side = match (true) {
            $b['userid'] === $userid => 'me',
            $gang > 0 && $b['userid'] > 0 && $x[$id]['gang'] === $gang => 'for',
            $gang > 0 && $by > 0 && $by !== $userid && (int)$db->value('SELECT `gang` FROM `users` WHERE `userid` = ?', [$by], 0) === $gang => 'by',
            default => '',
        };
        if ($side === '') {
            return 'This is not your fight.';
        }
        [$percent, $worth] = $side === 'me' ? MCC_LEAN_STAND : MCC_LEAN_HAND;
        if ($side === 'me' ? (int)$lean['stood'] === $lean['moves'] : $db->value('SELECT 1 FROM `v4_lean_hands` WHERE `lean` = ? AND `userid` = ?', [(int)$lean['id'], $userid]) !== null) {
            return $side === 'me' ? 'You have been seen. Wait for their next move.' : 'You have done your bit.';
        }
        if ($side !== 'me' && (int)$db->value('SELECT COUNT(*) FROM `v4_lean_hands` WHERE `lean` = ? AND `side` = ?', [(int)$lean['id'], $side], 0) >= MCC_LEAN_HAND[2]) {
            return 'There are enough of you there.';
        }
        $cost = racket_energy($me, $percent);
        if (!bar_spend($userid, 'energy', $cost)) {
            return "It takes {$cost} energy, and you do not have it.";
        }
        if ($side !== 'me') {
            $db->insert('v4_lean_hands', ['lean' => (int)$lean['id'], 'userid' => $userid, 'side' => $side]);
        }
        if ($side !== 'by') {
            $x[$id]['lean']['dmg'] = max(0, $lean['dmg'] - $worth);
            $db->exec('UPDATE `v4_leans` SET `dmg` = ?, `stood` = ? WHERE `id` = ?', [$x[$id]['lean']['dmg'], $side === 'me' ? $lean['moves'] : (int)$lean['stood'], (int)$lean['id']]);
            if ($side === 'for') {
                racket_news($b['userid'], $id, "{$me['username']} came and stood on " . racket_block($id)['name'] . ' with you.', 'good');
            }
        }
        return ['side' => $side, 'energy' => -$cost, 'worth' => $worth];
    });
}

/** Beat somebody who is leaning on your block and it goes worse for them: twice at most for each attempt. */
fight_listen(function (array $winner, array $loser): ?string {
    global $db;
    $n = $db->exec('UPDATE `v4_leans` SET `dmg` = IF(`dmg` > 8, `dmg` - 8, 0), `beaten` = `beaten` + 1 WHERE `by_user` = ? AND `against` = ? AND `live` = 1 AND `beaten` < 2', [(int)$loser['userid'], (int)$winner['userid']]);
    return $n > 0 ? 'They were leaning on a block of yours. They are leaning on it less now.' : null;
});

/** The skyline asks this on every page; the jobs run when they are due. It never has a line of its own to add. */
function racket_clock(array $ir): string
{
    global $set;
    if (isset($set['engine_rackets_due']) && time() >= (int)$set['engine_rackets_due']) {
        racket_tick();
    }
    return '';
}
$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'racket_clock');
