<?php
declare(strict_types=1);

/**
 * LMCodes: the Big Blackout, one night that everybody plays at once (blackout.php). Not to be confused with the happening of the same
 * first name in Happenings.php, which is three hours of easier crimes and has nothing to do with this.
 *
 * WHEN. About every two weeks, told a day ahead. Two nights running, at the two hours that between them suit the most of the players
 * there really are (blackout_hours(), from the ledger), so that nobody is always asleep for it. Each night is a story of its own.
 *
 * HOW A NIGHT GOES. Nine districts, each lit from 0 to 100. Two sides: the Lamps want them lit, the Dark wants them stripped. The night
 * is cut into bells of three minutes. In a bell a player takes one turn: a district, a job there, and how much to risk. At the bell
 * everything done in it is added up, once, by blackout_ring(), and the map moves. A turn's weight is measured against how many hands
 * were out in that bell, so one person alone and two hundred both see the map move at about the same speed.
 *
 *   act one      fifteen bells. Who is ahead at the end of it, and whether they got there by care or by nerve, decides
 *   act two      eighteen bells under one of four rules: the Procession, the Surge, the Auction or the Fire
 *   act three    fifteen bells. The district nearest to half and half when it begins counts for three
 *
 * WHO ELSE IS OUT. Each side always has a captain, one of the people in engine/souls/, who says out loud where they are going next. Some
 * of them mean it. Residents make up the numbers: at least three hands a side, and more for whichever side is short of players.
 *
 * WHAT IT PAYS. For turns taken, never for how strong anybody is or who won: sixteen turns are a whole share, which is what an evening
 * of ordinary play would give at that level, once for the two nights together. Turns cost the energy and brave that such an evening would.
 * tools/dev/blackout_sim.php prints it beside crime and missions, and plays the map with all sorts of people.
 *
 * HOW IT IS KEPT. Nothing here needs a cron. What is due is worked out by the next page that anybody opens, however late: every bell since the
 * last one is added up in order, once, under a lock, and written down as it then stands.
 * A player's turn touches their own rows and one of sixteen counters for the place they are in. No row is everybody's.
 *
 * With engine_happening on 'off' none of this exists: nothing is planned, told, played or paid, and no bonus is given.
 * Shut on the switchboard (blackout_shut()) it stands still: no page speaks of it, and nothing is planned, begun or added up until it is opened.
 * Only what is owed for a night that is over is still paid.
 *
 * Settings: engine_blackout "id:state:starts:ends:part" of the night that is on or next, engine_blackout_due the next moment there is anything
 * to do, engine_blackout_next "first:second" when the next two are planned but not told, engine_blackout_left "ending:until:id:lights" what the last one
 * left behind, engine_blackout_auto 1 when they come by themselves.
 */
const MCC_BO_BELL = 180;
const MCC_BO_ACTS = [1 => 15, 2 => 18, 3 => 15];             // bells in each act
const MCC_BO_BELLS = 48;
const MCC_BO_GRACE = 1;                    // seconds after a bell before it is added up
const MCC_BO_TOLD = 86400;                 // how long ahead a night is told...
const MCC_BO_TOLD_LEAST = 20 * 3600;       // ...and the least that will do. A game nobody opened in time puts it off a day
const MCC_BO_EVERY = [12, 16];             // days from the end of one to the next
const MCC_BO_LEFT = 7 * 86400;             // how long what it leaves behind is felt
const MCC_BO_KEEP = 40 * 86400;            // how long the single turns are kept. The nights themselves are kept for good

const MCC_BO_POWER = ['careful' => 8, 'bold' => 20, 'water' => 12];
const MCC_BO_GUARD = [12, 18];             // taken off what the other side does there; the second in the Procession
const MCC_BO_COST = ['careful' => ['energy', 4], 'guard' => ['energy', 4], 'water' => ['energy', 4], 'bold' => ['brave', 8], 'look' => ['', 0]];    // percent of a full bar
const MCC_BO_CHANCE = 45;                  // percent for a bold turn, before anything speaks for it or against it
const MCC_BO_CHANCE_ENDS = [20, 85];
const MCC_BO_OIL = [1, 6];                 // cans everybody starts with, and the most anybody can carry. A battery at home is worth one more (engine/mods/Meter.php)
const MCC_BO_OILED = [1.5, 2.0];           // what a can does for a turn; the second in the Auction
const MCC_BO_MOVE = 60;                    // points a district would move if every hand in the city were there on one side
const MCC_BO_MOVE_MOST = 30;
const MCC_BO_HANDS = 3;                    // the fewest hands a side ever has out
const MCC_BO_RESIDENT = [[7, 10], [9, 12]];  // what one of them is worth, against the 8 of a player who takes no chances; the second for those who come out because a side is short
const MCC_BO_LEAN = 0.9;                   // of the difference between the sides that residents make up
const MCC_BO_LEANS = [0.03, 0.06];         // of the way a district slides each bell, towards the ones next to it and towards half and half
const MCC_BO_FUSE = [90, 55];              // in the Surge: a district past the first falls back to the second
const MCC_BO_CROWN = 3;                    // what the last district counts for
const MCC_BO_POSTS = 8;                    // points of light at most that the people waiting at a district are worth when it begins

const MCC_BO_FULL = 16;                    // turns that make a whole share: a third of one night, or any mix of the two
const MCC_BO_REAL = 3;                     // turns that count as having been there: a keepsake
const MCC_BO_PAY = 22;                     // percent of an ordinary day (engine/mods/Payday.php) for a whole share...
const MCC_BO_GOLD = 2;                     // ...and gold...
const MCC_BO_LEARN = 22;                   // ...and percent of what a day can teach at full (MCC_PACE_FULL), in even parts, turn by turn
const MCC_BO_CRATE = 1.5;                  // percent of a day's work for a can of oil bought the day before

/**
 * The nine districts in reading order of the map: [key, name, as it is said in a sentence, what it gives the side that holds it, in words].
 * To hold one is to have it at least 60 lit, or at most 40.
 */
const MCC_BO_PLACES = [
    ['docks', 'The Docks', 'the Docks', 'Held: +6 on chances taken anywhere'],
    ['downtown', 'Downtown', 'downtown', 'Held: nobody loses a bell to a chance that went wrong'],
    ['strip', 'The Strip', 'the Strip', ''],
    ['yard', 'The Yard', 'the Yard', 'Held: careful work anywhere is worth 9'],
    ['market', 'The Market', 'the Market', 'Held: looking for oil finds one can more'],
    ['back', 'Back Streets', 'the Back Streets', ''],
    ['old', 'Old Town', 'Old Town', ''],
    ['square', 'Courthouse Square', 'Courthouse Square', 'Held: guards anywhere stop 3 more'],
    ['fields', 'The Fields', 'the Fields', ''],
];
const MCC_BO_NEXT_TO = [[1, 3], [0, 2, 4], [1, 5], [0, 4, 6], [1, 3, 5, 7], [2, 4, 8], [3, 7], [4, 6, 8], [5, 7]];

// ---------------------------------------------------------------- the words

function blackout_words(): array
{
    static $words = null;
    return $words ??= require dirname(__DIR__) . '/blackout/words.php';
}

/** What can be going on, by district number: [[when, edge, words, [lamps: do, well, badly], [dark: do, well, badly]], ...]. */
function blackout_book(): array
{
    static $book = null;
    if ($book !== null) {
        return $book;
    }
    $book = [];
    $keys = array_flip(array_column(MCC_BO_PLACES, 0));
    $at = $n = 0;
    foreach (explode("\n", require dirname(__DIR__) . '/blackout/places.php') as $line) {
        $f = array_map('trim', explode(' | ', substr($line, 2)));
        if ($line[0] === '@') {
            $at = $keys[$f[0]];
            $n = -1;
        } elseif ($line[0] === '=') {
            $book[$at][++$n] = [$f[0], (int)$f[1], $f[2]];
        } else {
            $book[$at][$n][$line[0] === 'L' ? 3 : 4] = $f;
        }
    }
    return $book;
}

/** What is going on in a district in one bell, by how lit it is: [its number in the book, the entry]. The same for everybody. */
function blackout_there(int $night, int $bell, int $place, float $light): array
{
    $is = $light >= 60 ? 'lit' : ($light <= 40 ? 'dark' : 'dim');
    $fit = array_keys(array_filter(blackout_book()[$place], fn (array $s): bool => $s[0] === $is || $s[0] === 'any'));
    $r = art_random($night * 131 + $place * 17 + 5);
    $n = $fit[($r(0, 99) + $bell) % count($fit)];
    return [$n, blackout_book()[$place][$n]];
}

/** Somebody from engine/souls/ as a captain: [their name, how often they keep their word, what is said of it, who is with them]. */
function blackout_captain(int $side, string $who): array
{
    return [souls_person($who)['name'] ?? ucfirst($who), ...blackout_words()['captains'][$side][$who]];
}

// ---------------------------------------------------------------- when

/** Whether there is such a thing at all: staff can stop everything that comes over the city with one word. */
function blackout_off(): bool
{
    global $set;
    return ($set['engine_happening'] ?? '') === 'off' || !isset($set['engine_blackout_due']);
}

/** Whether the owner has closed it to players (city_shut(), engine/mods/StaffDesk.php). */
function blackout_shut(): bool
{
    return isset(city_shut()['blackout']);
}

/** The night that is on or has been told: ['id', 'state' => told or on, 'starts', 'ends', 'part'], or null. No query. */
function blackout_next(): ?array
{
    global $set;
    $v = explode(':', (string)($set['engine_blackout'] ?? ''));
    return blackout_off() || count($v) !== 5 ? null : ['id' => (int)$v[0], 'state' => $v[1], 'starts' => (int)$v[2], 'ends' => (int)$v[3], 'part' => (int)$v[4]];
}

/** The bell that $now falls in, from 1; 0 before it starts, and one more than there are when it is over. */
function blackout_bell(int $starts, int $now): int
{
    return $now < $starts ? 0 : min(MCC_BO_BELLS + 1, intdiv($now - $starts, MCC_BO_BELL) + 1);
}

function blackout_act(int $bell): int
{
    return $bell <= MCC_BO_ACTS[1] ? 1 : ($bell <= MCC_BO_ACTS[1] + MCC_BO_ACTS[2] ? 2 : 3);
}

/** The last bell of an act. */
function blackout_act_ends(int $act): int
{
    return array_sum(array_slice(MCC_BO_ACTS, 0, $act));
}

/**
 * The two hours to hold it at, from when people play. $seen is player => the hours of the day they have been about in (0 to 23, any clock).
 * The first catches the most of them; the second the most of those the first would miss, and is never next door to it.
 */
function blackout_hours(array $seen): array
{
    $far = fn (int $a, int $b): int => min(($a - $b + 24) % 24, ($b - $a + 24) % 24);
    $best = function (array $people, int $like, ?int $not) use ($far): int {
        $top = [-1, 0, 0];
        for ($h = 0; $h < 24; $h++) {
            if ($not !== null && $far($h, $not) < 5) {
                continue;
            }
            $n = count(array_filter($people, fn (array $hours): bool => array_intersect($hours, [$h, ($h + 1) % 24, ($h + 2) % 24]) !== []));
            if ($n > $top[0] || ($n === $top[0] && $far($h, $like) < $top[2])) {
                $top = [$n, $h, $far($h, $like)];
            }
        }
        return $top[1];
    };
    $first = $best($seen, 20, null);
    $missed = array_filter($seen, fn (array $hours): bool => array_intersect($hours, [$first, ($first + 1) % 24, ($first + 2) % 24]) === []);
    return [$first, $best($missed, ($first + 12) % 24, $first)];
}

/** The hours each player has been about in lately, by the city's clock. The ledger knows: nearly everything that anybody does moves money. */
function blackout_seen(int $now): array
{
    global $db;
    $out = [];
    $shift = intdiv((int)date('Z', $now), 3600);
    foreach ($db->all("SELECT `l`.`userid`, (`l`.`at` DIV 3600) % 24 AS `h` FROM `v3_ledger` AS `l` INNER JOIN `users` AS `u` ON `u`.`userid` = `l`.`userid` AND `u`.`user_level` > 0
                       WHERE `l`.`at` > ? AND `l`.`at` <= ? AND `l`.`page` NOT IN ('residents', 'cli', '') GROUP BY `l`.`userid`, `h` LIMIT 60000", [$now - 14 * 86400, $now]) as $r) {
        $out[(int)$r['userid']][] = ((int)$r['h'] + $shift + 24) % 24;
    }
    return $out;
}

/** Two nights running, the first on the first day after $after that is not in the middle of a great event. Returns [first, second]. */
function blackout_days(int $after, array $hours): array
{
    $busy = [];
    if (($c = crisis_on()) !== null) {
        $busy = [0, $c['ends'] + (3 - $c['phase']) * 42 * 3600];
    } elseif (($c = crisis_coming()) !== null) {
        $busy = [$c['at'], $c['at'] + crisis_length()];
    }
    $at = fn (int $day, int $hour): int => (int)strtotime(date('Y-m-d', $after) . " +{$day} days {$hour}:00");
    for ($d = 0; $d < 5; $d++) {
        $one = $at($d, $hours[0]);
        if ($one >= $after && ($busy === [] || $one + 2 * 86400 < $busy[0] || $one > $busy[1])) {
            break;
        }
    }
    return [$one, (int)strtotime(date('Y-m-d', $one) . " +1 day {$hours[1]}:00")];
}

// ---------------------------------------------------------------- the map, as plain sums: no database from here to blackout_ending()

/** How the night begins. $posts is [place => [lamps waiting, dark waiting]]; $residents [[number, side], ...] who are out by name. */
function blackout_open(int $night, array $posts = [], array $residents = []): array
{
    $r = art_random($night * 7919 + 3);
    $light = [68, 60, 56, 50, 50, 50, 44, 40, 32];
    for ($i = 8; $i > 0; $i--) {
        $j = $r(0, $i);
        [$light[$i], $light[$j]] = [$light[$j], $light[$i]];
    }
    $all = max(1, array_sum(array_map('array_sum', $posts)));
    foreach ($posts as $p => [$l, $d]) {
        $light[$p] += (int)round(max(-1, min(1, 3 * ($l - $d) / $all)) * MCC_BO_POSTS);
    }
    $s = ['l' => $light, 'd' => array_fill(0, 9, 0), 'h' => array_fill(0, 9, [0, 0]), 'm' => '', 'f' => null, 'b' => -1, 'x' => -1, 'c' => [], 'w' => [-1, -1], 'st' => [[0, 0], [0, 0]], 'pop' => 0, 'z' => '',
        'r' => array_map(fn (array $p): array => [$p[0], $p[1], 0, array_fill(0, 9, 0)], $residents), 'a' => []];
    $s['c'] = blackout_calls($s, $night, 1);
    return $s;
}

/** Which captain a side has in an act. */
function blackout_led(int $night, int $side, int $act): string
{
    $all = array_keys(blackout_words()['captains'][$side]);
    $r = art_random($night * 37 + $side * 5 + 11);
    $from = $r(0, count($all) - 1);
    return $all[($from + ($act - 1) * 2) % count($all)];
}

/** Where a sensible person of this side would go: somewhere that hangs in the balance, and most of all the district that counts for three. */
function blackout_pick(array $s, int $side, Closure $r): int
{
    $sum = 0;
    $want = [];
    foreach ($s['l'] as $p => $light) {
        $done = $side === 0 ? $light >= 92 : $light <= 8;
        $want[$p] = $done || $p === $s['b'] || $p === ($s['f'][0] ?? -1) ? 0 : (int)((60 - abs(50 - $light)) * ($p === $s['x'] ? MCC_BO_CROWN : 1));
        $sum += $want[$p];
    }
    if ($sum === 0) {
        return $s['x'] >= 0 ? $s['x'] : 4;
    }
    $n = $r(1, $sum);
    foreach ($want as $p => $w) {
        $n -= $w;
        if ($n <= 0) {
            return $p;
        }
    }
    return 4;
}

/** What each captain says about the coming bell: [[who, place], [who, place]]. */
function blackout_calls(array $s, int $night, int $bell): array
{
    $out = [];
    foreach ([0, 1] as $side) {
        $out[$side] = [blackout_led($night, $side, blackout_act($bell)), blackout_pick($s, $side, random_int(...))];
    }
    return $out;
}

/** Whether a side holds a district, for what it gives. */
function blackout_holds(array $s, int $side, int $place): bool
{
    return $place !== $s['b'] && $place !== ($s['f'][0] ?? -1) && ($side === 0 ? $s['l'][$place] >= 60 : $s['l'][$place] <= 40);
}

/**
 * One bell. $hands is [place => [side => ['n', 'power', 'bold', 'guard', 'water']]], what the players did in it. Returns how things stand
 * afterwards, with what is worth telling about it under 'a': ['c', side, who, place, line], ['r', number, place, line, side], ['t', what, place].
 */
function blackout_ring(array $s, int $night, int $bell, array $hands): array
{
    $r = random_int(...);
    $act = blackout_act($bell);
    $s['a'] = [];
    $s['d'] = array_fill(0, 9, 0);
    $s['h'] = array_fill(0, 9, [0, 0]);
    $sum = array_fill(0, 9, [[0, 0, 0], [0, 0, 0]]);                 // power, guard, water
    $out = [0, 0];
    foreach ($hands as $p => $sides) {
        foreach ($sides as $side => $h) {
            $sum[$p][$side] = [$h['power'], $h['guard'], $h['water']];
            $s['h'][$p][$side] += $h['n'];
            $out[$side] += $h['n'];
            if ($act === 1) {
                $s['st'][$side][0] += $h['power'] - $h['bold'] + $h['guard'];
                $s['st'][$side][1] += $h['bold'];
            }
        }
    }
    $s['pop'] = round($s['pop'] * 0.8 + array_sum($out) * 0.2, 2);
    // the captains and the residents
    $guard = MCC_BO_GUARD[$s['m'] === 'march' ? 1 : 0];
    $players = $out;
    foreach ([0, 1] as $side) {
        $few = max(1, MCC_BO_HANDS - $players[$side]);
        $more = $few + max(0, (int)round(MCC_BO_LEAN * (max(MCC_BO_HANDS, $players[1 - $side]) - max(MCC_BO_HANDS, $players[$side]))));
        $band = (int)ceil($more * 0.6);
        [$who, $says] = $s['c'][$side];
        $to = $r(1, 100) <= blackout_words()['captains'][$side][$who][0] ? $says : blackout_pick($s, $side, $r);
        $s['w'][$side] = $to;
        $named = array_keys(array_filter($s['r'], fn (array $p): bool => $p[1] === $side));
        for ($i = 0; $i < $more; $i++) {
            $p = $i < $band ? $to : blackout_pick($s, $side, $r);
            $fire = $s['f'] !== null && $i === $more - 1 && $r(0, 1) === 1;                 // now and then the last of them goes to help
            if ($fire) {
                $p = $s['f'][0];
                $sum[$p][$side][2] += MCC_BO_POWER['water'];
            } elseif (blackout_holds($s, $side, $p) && $r(1, 3) === 1) {
                $sum[$p][$side][1] += $guard;
            } else {
                $sum[$p][$side][0] += $r(...MCC_BO_RESIDENT[$i < $few ? 0 : 1]);
            }
            $s['h'][$p][$side]++;
            $out[$side]++;
            $me = $named === [] || ($i < $band && $more > 1) ? -1 : $named[($bell + $i) % count($named)];
            if ($me >= 0) {
                $s['r'][$me][2]++;
                $s['r'][$me][3][$p]++;
                if ($i === $more - 1) {
                    $s['a'][] = ['r', $s['r'][$me][0], $p, $fire ? 'water' : 'careful', $side, $r(0, 7)];
                }
            }
        }
        $s['a'][] = ['c', $side, $who, $to, ($bell + 2 * $side) % 4];
    }
    // the map moves, by how much was done against how many were out
    $unit = max(24, MCC_BO_POWER['careful'] * array_sum($out));
    $was = $s['l'];
    foreach ($s['l'] as $p => $light) {
        if ($p === $s['b'] || $p === ($s['f'][0] ?? -1)) {
            continue;
        }
        [[$lp, $lg], [$dp, $dg]] = $sum[$p];
        $by = MCC_BO_MOVE * (max(0, $lp - $dg) - max(0, $dp - $lg)) / $unit;
        $s['l'][$p] = max(0, min(100, $light + max(-MCC_BO_MOVE_MOST, min(MCC_BO_MOVE_MOST, $by))));
    }
    // and leans a little towards what is next to it, and back to the middle: lamps burn down, and locks are put back
    $now = $s['l'];
    foreach ($now as $p => $light) {
        $near = array_filter(MCC_BO_NEXT_TO[$p], fn (int $q): bool => $q !== $s['b'] && $q !== ($s['f'][0] ?? -1));
        if ($near && $p !== $s['b'] && $p !== ($s['f'][0] ?? -1)) {
            $s['l'][$p] = round($light + MCC_BO_LEANS[0] * (array_sum(array_map(fn (int $q): float => $now[$q], $near)) / count($near) - $light) + MCC_BO_LEANS[1] * (50 - $light), 1);
        }
        if ($s['m'] === 'surge' && $s['l'][$p] > MCC_BO_FUSE[0]) {
            $s['l'][$p] = MCC_BO_FUSE[1];
            $s['a'][] = ['t', 'fuse', $p];
        }
    }
    if ($s['f'] !== null) {
        [$p, $left] = $s['f'];
        $left = min(100, $left + 3) - MCC_BO_MOVE * ($sum[$p][0][2] + $sum[$p][1][2]) / $unit;
        $s['f'][1] = round($left, 1);
        if ($left <= 0) {
            $s['f'] = null;
            $s['fo'] = $p;                                       // it was here, and it is out
            $s['l'][$p] = 50;
            $s['a'][] = ['t', 'out', $p];
        }
    }
    foreach ($s['l'] as $p => $light) {
        $s['d'][$p] = (int)round($light - $was[$p]);
        if (($was[$p] < 50) !== ($light < 50) && $p !== ($s['fo'] ?? -1)) {
            $s['a'][] = ['t', $light < 50 ? 'dark' : 'lit', $p];
        }
    }
    $s['z'] .= count(array_filter($s['l'], fn (float|int $l): bool => $l >= 50));
    if ($bell === blackout_act_ends(1)) {
        $s = blackout_middle($s, $r);
    } elseif ($bell === blackout_act_ends(2)) {
        if ($s['f'] !== null) {
            $s['b'] = $s['f'][0];
            $s['f'] = null;
            $s['a'][] = ['t', 'lost', $s['b']];
        }
        $s['x'] = blackout_crown($s);
        $s['a'][] = ['t', 'crown', $s['x']];
    }
    $s['c'] = $bell < MCC_BO_BELLS ? blackout_calls($s, $night, $bell + 1) : [];
    return $s;
}

/** What the first act turns into: who is ahead, and how the players of that side got there. */
function blackout_middle(array $s, Closure $r): array
{
    $lit = count(array_filter($s['l'], fn (float|int $l): bool => $l >= 50));
    $side = $lit >= 5 ? 0 : 1;
    [$care, $nerve] = $s['st'][$side];
    $bold = $care + $nerve === 0 ? $r(0, 1) === 1 : $nerve > 0.3 * ($care + $nerve);
    $s['m'] = $side === 0 ? ($bold ? 'surge' : 'march') : ($bold ? 'fire' : 'sale');
    if ($s['m'] === 'fire') {
        $p = (int)array_search(min($s['l']), $s['l'], true);
        $s['f'] = [$p, 100];
    }
    $s['a'][] = ['t', $s['m'], $s['f'][0] ?? -1];
    return $s;
}

/** The district that hangs most in the balance when the last act begins. */
function blackout_crown(array $s): int
{
    $best = -1;
    foreach ($s['l'] as $p => $light) {
        if ($p !== $s['b'] && ($best < 0 || abs($light - 50) < abs($s['l'][$best] - 50))) {
            $best = $p;
        }
    }
    return $best;
}

/** What each side has as it stands: [lamps, dark], the last district counted three times, a burnt one not at all. */
function blackout_count(array $s): array
{
    $n = [0, 0];
    foreach ($s['l'] as $p => $light) {
        if ($p !== $s['b'] && $p !== ($s['f'][0] ?? -1)) {
            $n[$light >= 50 ? 0 : 1] += $p === $s['x'] ? MCC_BO_CROWN : 1;
        }
    }
    return $n;
}

function blackout_ending(array $s): string
{
    [$l, $d] = blackout_count($s);
    return $l >= 9 ? 'dawn' : ($d >= 9 ? 'dark' : ($l > $d ? 'held' : ($l === $d ? 'even' : 'thin')));
}

/**
 * What speaks for a bold turn in a district and against it: ['chance', 'why' => [[words, points], ...]]. $me is ['side', 'gang' => they are where
 * their gang said, 'post' => they walked this ground the day before], $sky the weather in the city.
 */
function blackout_chance(array $s, int $night, int $bell, int $place, array $me, string $sky = ''): array
{
    $side = $me['side'];
    $light = $s['l'][$place];
    [, $there] = blackout_there($night, $bell, $place, $light);
    [$ours, $theirs] = [$s['h'][$place][$side], $s['h'][$place][1 - $side]];
    $why = [
        ['what is going on there', $side === 0 ? $there[1] : -$there[1]],
        ['it is yours already', blackout_holds($s, $side, $place) ? 8 : 0],
        ['it is theirs already', blackout_holds($s, 1 - $side, $place) ? -8 : 0],
        ['your captain says so too', ($s['c'][$side][1] ?? -1) === $place ? 10 : 0],
        ['their captain is expected', ($s['c'][1 - $side][1] ?? -1) === $place ? -10 : 0],
        ['you were many there last bell', $ours >= 2 && $ours >= 2 * $theirs ? 8 : 0],
        ['they were many there last bell', $theirs >= 2 && $theirs >= 2 * $ours ? -8 : 0],
        ['your side has the Docks', blackout_holds($s, $side, 0) ? 6 : 0],
        ['your gang is there', $me['gang'] ? 8 : 0],
        ['you walked it yesterday', $me['post'] ? 5 : 0],
        ['the weather', in_array($sky, ['fog', 'storm', 'rain'], true) ? ($side === 1 ? 4 : -4) : ($sky === 'clear' ? ($side === 0 ? 4 : -4) : 0)],
    ];
    $why = array_values(array_filter($why, fn (array $w): bool => $w[1] !== 0));
    return ['chance' => max(MCC_BO_CHANCE_ENDS[0], min(MCC_BO_CHANCE_ENDS[1], MCC_BO_CHANCE + array_sum(array_column($why, 1)))), 'why' => $why];
}

/** What a turn puts on the map, from how things stand: points of power, of guarding, or of water. */
function blackout_worth(array $s, int $side, string $how, bool $oil): int
{
    $n = match ($how) {
        'careful' => MCC_BO_POWER['careful'] + (blackout_holds($s, $side, 3) ? 1 : 0),
        'guard' => MCC_BO_GUARD[$s['m'] === 'march' ? 1 : 0] + (blackout_holds($s, $side, 7) ? 3 : 0),
        'look' => 0,
        default => MCC_BO_POWER[$how],
    };
    return $oil ? (int)round($n * MCC_BO_OILED[$s['m'] === 'sale' ? 1 : 0]) : $n;
}

// ---------------------------------------------------------------- what a turn gives

/** Experience for one turn, before the pace of the day has its say: an even part of what an evening can teach. */
function blackout_exp(int $level): int
{
    return max(1, (int)round(level_need($level) * pace_at(MCC_PACE_FULL, $level) / 100 * MCC_BO_LEARN / 100 / MCC_BO_FULL));
}

/** The share for so many turns: money and gold. */
function blackout_share(int $turns, int $level): array
{
    $turns = min(MCC_BO_FULL, max(0, $turns));
    return ['money' => (int)round(ordinary_day($level) * MCC_BO_PAY / 100 * $turns / MCC_BO_FULL / 10) * 10, 'gold' => (int)floor(MCC_BO_GOLD * $turns / MCC_BO_FULL)];
}

function blackout_cost(string $how, int $max): int
{
    return MCC_BO_COST[$how][1] === 0 ? 0 : max(1, (int)round($max * MCC_BO_COST[$how][1] / 100));
}

// ---------------------------------------------------------------- the database's half

function blackout_put(string $name, string|int $value): void
{
    global $db, $set;
    $db->exec('UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = ?', [(string)$value, $name]);
    $set[$name] = (string)$value;
}

/** Whatever tells, starts, adds up or ends a night does it alone. Null if somebody else is at it and was not done within $wait seconds. */
function blackout_alone(callable $work, int $wait = 0): mixed
{
    global $db;
    if ((int)$db->value("SELECT GET_LOCK(CONCAT('mcc_blackout_', LEFT(MD5(DATABASE()), 16)), ?)", [$wait]) !== 1) {
        return null;
    }
    try {
        return $work();
    } finally {
        $db->run("DO RELEASE_LOCK(CONCAT('mcc_blackout_', LEFT(MD5(DATABASE()), 16)))");
    }
}

/** Write the setting that every page reads, from the first night that is on or told. Returns that night. */
function blackout_mark(): ?array
{
    global $db;
    $n = $db->row("SELECT * FROM `v4_blackouts` WHERE `state` IN ('told', 'on') ORDER BY `starts`, `id` LIMIT 1");
    blackout_put('engine_blackout', $n === null ? '' : "{$n['id']}:{$n['state']}:{$n['starts']}:{$n['ends']}:{$n['part']}");
    return $n;
}

/** Tell the city: one night, or two running. Returns the number of the first. */
function blackout_tell(array $starts, int $by = 0): int
{
    global $db;
    $first = $db->transaction(function () use ($db, $starts, $by): int {
        $first = 0;
        foreach (array_values($starts) as $i => $at) {
            $id = $db->insert('v4_blackouts', ['pair' => $first, 'part' => $i + 1, 'starts' => $at, 'ends' => $at + MCC_BO_BELLS * MCC_BO_BELL, 'made_by' => $by]);
            $first = $first ?: $id;
        }
        $db->exec('UPDATE `v4_blackouts` SET `pair` = ? WHERE `id` = ?', [$first, $first]);
        return $first;
    });
    $when = fn (int $at): string => (date('Ymd', $at) === date('Ymd') ? 'tonight' : date('l', $at)) . ' at ' . date('H:i', $at);
    wire_post('event', 0, 'The power will go, all of it: ' . $when($starts[0]) . (isset($starts[1]) ? ', and again ' . $when($starts[1]) : '') . '. Lamps or no lamps, everybody is wanted');
    blackout_mark();
    return $first;
}

/** How things stood after a bell. */
function blackout_after(int $night, int $bell): ?array
{
    global $db;
    $d = $db->value('SELECT `data` FROM `v4_blackout_bells` WHERE `night` = ? AND `bell` = ?', [$night, $bell]);
    return $d === null ? null : json_decode((string)$d, true);
}

/**
 * Bring a night up to $now: begin it if it is time, add up every bell that is over, and end it. Any page may call this at any time, and
 * however many call at once it is done once. Returns the night's row as it then is.
 */
function blackout_settle(int $night, int $now, int $wait = 0): ?array
{
    global $db;
    $done = '';
    blackout_alone(function () use ($db, $night, $now, &$done): void {
        $n = $db->row("SELECT `state`, `starts`, `bell` FROM `v4_blackouts` WHERE `id` = ?", [$night]);          // two hundred pages at the same bell: the first does it, and the others only look
        if ($n === null || ($n['state'] === 'on' ? $now < (int)$n['starts'] + ((int)$n['bell'] + 1) * MCC_BO_BELL + MCC_BO_GRACE : $n['state'] !== 'told' || $now < (int)$n['starts'])) {
            return;
        }
        $done = $db->transaction(function () use ($db, $night, $now): string {
            $n = $db->row("SELECT * FROM `v4_blackouts` WHERE `id` = ? AND `state` IN ('told', 'on') FOR UPDATE", [$night]);
            if ($n === null || (int)$n['starts'] > $now) {
                return '';
            }
            $said = [];
            if ($n['state'] === 'told') {
                $s = blackout_open($night, blackout_posts($night), blackout_residents());
                $db->insert('v4_blackout_bells', ['night' => $night, 'bell' => 0, 'data' => json_encode($s)]);
                $n['bell'] = 0;
                $said[] = 'It has gone dark, from the river to the hill. ' . ($n['part'] > 1 ? 'The second night' : 'The Big Blackout') . ' has begun, and it ends at ' . date('H:i', (int)$n['ends']);
            } else {
                $s = blackout_after($night, (int)$n['bell']);
            }
            $from = (int)$n['bell'];
            $to = min(MCC_BO_BELLS, intdiv(max(0, $now - MCC_BO_GRACE - (int)$n['starts']), MCC_BO_BELL));
            if ($to > $from) {
                $hands = [];
                foreach ($db->all('SELECT `bell`, `place`, `side`, SUM(`n`) AS `n`, SUM(`power`) AS `power`, SUM(`bold`) AS `bold`, SUM(`guard`) AS `guard`, SUM(`water`) AS `water` FROM `v4_blackout_tally`
                                   WHERE `night` = ? AND `bell` > ? AND `bell` <= ? GROUP BY `bell`, `place`, `side`', [$night, $from, $to]) as $r) {
                    $hands[(int)$r['bell']][(int)$r['place']][(int)$r['side']] = array_map(intval(...), $r);
                }
                $rows = [];
                for ($b = $from + 1; $b <= $to; $b++) {
                    $s = blackout_ring($s, $night, $b, $hands[$b] ?? []);
                    $s['a'] = array_merge(isset($hands[$b]) ? blackout_best($night, $b) : [], $s['a']);
                    array_push($rows, $night, $b, json_encode($s));
                    if ($b === blackout_act_ends(1)) {
                        [$name, $text] = blackout_words()['middle'][$s['m']];
                        $said[] = "{$name}. " . sprintf($text, MCC_BO_PLACES[$s['f'][0] ?? 0][2]);
                    }
                }
                $db->run('INSERT INTO `v4_blackout_bells` (`night`, `bell`, `data`) VALUES ' . implode(', ', array_fill(0, $to - $from, '(?, ?, ?)')), $rows);
            }
            $db->exec("UPDATE `v4_blackouts` SET `state` = 'on', `bell` = ? WHERE `id` = ?", [max($from, $to), $night]);
            foreach ($to - $from > 20 ? [] : $said as $line) {                        // a night that nobody saw is not news a day later
                wire_post('event', 0, substr($line, 0, 200));
            }
            if ($to >= MCC_BO_BELLS) {
                blackout_close($n, $s, $now);
                return 'over';
            }
            return 'on';
        });
        if ($done !== '') {
            blackout_mark();
            blackout_put('engine_blackout_due', $done === 'over' ? $now : blackout_bell_due($night));
        }
    }, $wait);
    return $db->row('SELECT * FROM `v4_blackouts` WHERE `id` = ?', [$night]);
}

/** When the bell after the last one added up can be. */
function blackout_bell_due(int $night): int
{
    global $db;
    return (int)$db->value('SELECT `starts` + (`bell` + 1) * ? + ? FROM `v4_blackouts` WHERE `id` = ?', [MCC_BO_BELL, MCC_BO_GRACE, $night], 0);
}

/** How many of each side said they would be waiting where: [place => [lamps, dark]]. */
function blackout_posts(int $night): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `post`, SUM(`side` = 0) AS `l`, SUM(`side` = 1) AS `d` FROM `v4_blackout_people` WHERE `night` = ? AND `post` >= 0 GROUP BY `post`', [$night]) as $r) {
        $out[(int)$r['post']] = [(int)$r['l'], (int)$r['d']];
    }
    return $out;
}

/** Eight residents who are up for it, four a side: [[number, side], ...]. */
function blackout_residents(): array
{
    global $db;
    $ids = array_column($db->all('SELECT `r`.`userid` FROM `v4_residents` AS `r` WHERE `r`.`state` = 1 ORDER BY RAND() LIMIT 8'), 'userid');
    return array_map(fn (int $i, string|int $id): array => [(int)$id, $i % 2], array_keys($ids), $ids);
}

/**
 * The two turns of a bell that are told by name. What came off, the bold ones first, and always somebody who has not been in it yet before
 * somebody who has: with two hundred out, everybody who stays is named sooner or later.
 */
function blackout_best(int $night, int $bell): array
{
    global $db;
    $out = [];
    $seen = [];
    foreach ($db->all("SELECT `m`.`userid`, `m`.`side`, `m`.`place`, `m`.`how`, `m`.`says`, `m`.`ok` FROM `v4_blackout_moves` AS `m` INNER JOIN `v4_blackout_people` AS `p` ON `p`.`night` = `m`.`night` AND `p`.`userid` = `m`.`userid`
                       WHERE `m`.`night` = ? AND `m`.`bell` = ? AND `m`.`how` <> 'look' ORDER BY `p`.`named`, `m`.`how` = 'bold' DESC, `m`.`ok` DESC, `m`.`power` DESC, `m`.`at` LIMIT 40", [$night, $bell]) as $m) {
        if (count($out) < 2 && !isset($seen[$m['side']])) {
            $seen[$m['side']] = true;
            $out[] = ['p', (int)$m['userid'], (int)$m['place'], $m['how'], (int)$m['side'], (int)$m['says'], (int)$m['ok']];
            $db->exec('UPDATE `v4_blackout_people` SET `named` = `named` + 1 WHERE `night` = ? AND `userid` = ?', [$night, $m['userid']]);
        }
    }
    return $out;
}

// ---------------------------------------------------------------- the end

/** The night is over. $n is its row, locked, $s how it stands. The shares are handed out afterwards by blackout_pay(). */
function blackout_close(array $n, array $s, int $now): void
{
    global $db;
    $id = (int)$n['id'];
    $ending = blackout_ending($s);
    $people = (int)$db->value('SELECT COUNT(*) FROM `v4_blackout_people` WHERE `night` = ? AND `turns` > 0', [$id]);
    $story = blackout_story($n, $s, $ending);
    $db->exec("UPDATE `v4_blackouts` SET `state` = 'over', `ending` = ?, `people` = ?, `story` = ? WHERE `id` = ?", [$ending, $people, json_encode($story), $id]);
    $until = (int)$n['ends'] + MCC_BO_LEFT;
    blackout_put('engine_blackout_left', "{$ending}:{$until}:{$id}:" . implode('.', array_map(fn (float|int $l): int => (int)round($l), $s['l'])) . ":{$s['b']}");
    if ($now - (int)$n['ends'] < 43200) {
        [$l, $d] = blackout_count($s);
        wire_post('event', 0, substr("The lights are back. {$story['name']}: " . blackout_words()['ending'][$ending][0] . ". Lamps {$l}, Dark {$d}" . ($people > 1 ? ', and ' . number_format($people) . ' people were out in it' : ''), 0, 200));
    }
    foreach ($db->all('SELECT `g`.*, (SELECT COUNT(*) FROM `v4_blackout_people` AS `p` WHERE `p`.`night` = `g`.`night` AND `p`.`gang` = `g`.`gang` AND `p`.`side` = `g`.`side` AND `p`.`turns` > 0) AS `out`,
                       (SELECT COALESCE(SUM(`turns`), 0) FROM `v4_blackout_people` AS `p` WHERE `p`.`night` = `g`.`night` AND `p`.`gang` = `g`.`gang` AND `p`.`side` = `g`.`side`) AS `turns` FROM `v4_blackout_gangs` AS `g` WHERE `g`.`night` = ?', [$id]) as $g) {
        $p = (int)$g['place'];
        gang_log((int)$g['gang'], "<a href='blackout.php?night={$id}'>" . e($story['name']) . '</a>. The plan was ' . MCC_BO_PLACES[$p][2] . ', for ' . lcfirst(blackout_words()['sides'][(int)$g['side']]['name'])
            . '. ' . ((int)$g['out'] > 0 ? "{$g['out']} of you came, {$g['turns']} turns between you, and " . (($s['l'][$p] >= 50) === ((int)$g['side'] === 0) && $p !== $s['b'] ? 'you had it at the end.' : 'you did not have it at the end.') : 'Nobody came.'));
    }
    $old = (int)$db->value('SELECT MAX(`id`) FROM `v4_blackouts` WHERE `ends` < ?', [$now - MCC_BO_KEEP], 0);
    if ($old > 0) {
        $db->exec('DELETE FROM `v4_blackout_moves` WHERE `night` <= ?', [$old]);
        $db->exec('DELETE FROM `v4_blackout_tally` WHERE `night` <= ?', [$old]);
        $db->exec('DELETE FROM `v4_blackout_bells` WHERE `night` <= ? AND `bell` NOT IN (0, 15, 33, 48)', [$old]);
    }
}

/**
 * What happened, in words, from what is on record: ['name', 'say' => [paragraph, ...], 'l' => lights, 'b', 'x', 'm', 'n' => [lamps, dark]].
 * People are kept as [[p:12]] and gangs as [[g:3]], so a name that changes, or asks not to be printed, does so here too.
 */
function blackout_story(array $n, array $s, string $ending): array
{
    global $db;
    $id = (int)$n['id'];
    $w = blackout_words();
    $r = art_random($id * 577 + 13);
    $r(0, 1);
    $one = fn (string $k): string => $w['story'][$k][$r(0, count($w['story'][$k]) - 1)];
    $p = fn (int $who): string => "[[p:{$who}]]";
    $place = fn (int $at): string => MCC_BO_PLACES[max(0, $at)][2];
    $clock = fn (int $bell): string => date('H:i', (int)$n['starts'] + $bell * MCC_BO_BELL);
    $say = fn (string $k, array $f = []): string => ucfirst(strtr($one($k), array_combine(array_map(fn (string $x): string => '{' . $x . '}', array_keys($f)), array_map(strval(...), array_values($f)))));
    $used = [];
    $use = function (?array $row) use (&$used): bool {                       // nobody is the whole story, unless they were
        if ($row === null || ($used[$row['userid']] ?? 0) >= 3) {
            return false;
        }
        $used[$row['userid']] = ($used[$row['userid']] ?? 0) + 1;
        return true;
    };
    $most = fn (array $row): int => (int)array_search(max($c = array_map(intval(...), explode(',', $row['places']))), $c, true);

    // act one
    $first = $db->row('SELECT `userid`, `place` FROM `v4_blackout_moves` WHERE `night` = ? ORDER BY `bell`, `at`, `userid` LIMIT 1', [$id]);
    $one1 = $use($first) ? $say('open', ['time' => $clock(0), 'a' => $p((int)$first['userid']), 'place' => $place((int)$first['place'])]) : $say('open0', ['time' => $clock(0)]);
    [$x, $y] = [blackout_led($id, 0, 1), blackout_led($id, 1, 1)];
    $one1 .= ' ' . $say('captains', ['x' => blackout_captain(0, $x)[0], 'xs' => blackout_captain(0, $x)[3], 'y' => blackout_captain(1, $y)[0], 'ys' => blackout_captain(1, $y)[3]]);
    $half = blackout_after($id, blackout_act_ends(1));
    if ($half !== null) {
        $lit = count(array_filter($half['l'], fn (float|int $l): bool => $l >= 50));
        $one1 .= ' ' . $say('first', ['l' => $lit, 'd' => 9 - $lit]);
    }
    // act two
    $two = '';
    if ($s['m'] === 'fire') {
        $at = $s['b'] >= 0 ? $s['b'] : (int)($s['fo'] ?? $half['f'][0] ?? 0);
        $wet = $db->all("SELECT `userid`, `water` FROM `v4_blackout_people` WHERE `night` = ? AND `water` > 0 ORDER BY `water` DESC, `userid` LIMIT 2", [$id]);
        $out = $clock(blackout_act_ends(2));
        foreach ($s['b'] >= 0 ? [] : $db->all('SELECT `bell`, `data` FROM `v4_blackout_bells` WHERE `night` = ? AND `bell` BETWEEN ? AND ? ORDER BY `bell`', [$id, blackout_act_ends(1) + 1, blackout_act_ends(2)]) as $b) {
            if (json_decode((string)$b['data'], true)['f'] === null) {
                $out = $clock((int)$b['bell']);
                break;
            }
        }
        $f = ['place' => $place($at), 'time' => $out, 'a' => $wet ? $p((int)$wet[0]['userid']) : '', 'b' => isset($wet[1]) ? $p((int)$wet[1]['userid']) : ''];
        $key = $s['b'] >= 0 ? 'firelost' : 'fireout';
        $two = $wet === [] ? $say("{$key}0", $f) : ucfirst(strtr($w['story'][$key][$key === 'fireout' && !isset($wet[1]) ? 1 : 0], ['{place}' => $f['place'], '{time}' => $f['time'], '{a}' => $f['a'], '{b}' => $f['b']]));
        array_map($use, $wet);
    } elseif ($s['m'] === 'surge') {
        $bangs = 0;
        foreach ($db->all('SELECT `data` FROM `v4_blackout_bells` WHERE `night` = ? AND `bell` > ?', [$id, blackout_act_ends(1)]) as $b) {
            $bangs += count(array_filter(json_decode((string)$b['data'], true)['a'], fn (array $a): bool => $a[0] === 't' && $a[1] === 'fuse'));
        }
        $two = $bangs > 1 ? $say('surge', ['n' => $bangs]) : $say('surge0');
    } else {
        $two = $say($s['m']);
    }
    // who was in it
    $them = [];
    foreach (['lamps', 'dark'] as $side => $key) {
        $done = false;
        foreach ($db->all('SELECT * FROM `v4_blackout_people` WHERE `night` = ? AND `side` = ? AND `turns` >= ? ORDER BY `turns` DESC, `userid` LIMIT 5', [$id, $side, MCC_BO_REAL]) as $row) {
            if (($used[$row['userid']] ?? 0) < 2 && $use($row)) {
                $them[] = $say($key, ['a' => $p((int)$row['userid']), 'n' => $row['turns'], 'of' => MCC_BO_BELLS, 'place' => $place($most($row))]);
                $done = true;
                break;
            }
        }
        $here = array_filter($s['r'], fn (array $x): bool => $x[1] === $side && $x[2] > 2);
        if (!$done && $here) {
            usort($here, fn (array $a, array $b): int => $b[2] <=> $a[2]);
            $them[] = $say($key, ['a' => $p($here[0][0]), 'n' => $here[0][2], 'of' => MCC_BO_BELLS, 'place' => $place((int)array_search(max($here[0][3]), $here[0][3], true))]);
        }
    }
    $new = fn (string $sql, array $v): ?array => $db->row($sql, $v);
    $bold = $new('SELECT * FROM `v4_blackout_people` WHERE `night` = ? AND `bold` >= 4 ORDER BY `bold` DESC, `userid` LIMIT 1', [$id]);
    if ($bold !== null && !isset($used[$bold['userid']]) && $use($bold)) {
        $them[] = $say('bold', ['a' => $p((int)$bold['userid']), 'n' => $bold['bold']]);
    }
    $young = $new('SELECT `p`.* FROM `v4_blackout_people` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` WHERE `p`.`night` = ? AND `p`.`turns` >= 5 AND `u`.`level` <= 6 ORDER BY `p`.`turns` DESC, `p`.`userid` LIMIT 1', [$id]);
    if ($young !== null && !isset($used[$young['userid']]) && $use($young)) {
        $them[] = $say('young', ['a' => $p((int)$young['userid']), 'n' => $young['turns']]);
    }
    $coat = $new('SELECT * FROM `v4_blackout_people` WHERE `night` = ? AND `crossed` > 0 AND `turns` >= 4 ORDER BY `turns` DESC, `userid` LIMIT 1', [$id]);
    if ($coat !== null && $use($coat)) {
        $them[] = $say('coat', ['a' => $p((int)$coat['userid'])]);
    }
    $gang = $db->row('SELECT `gang`, COUNT(*) AS `n` FROM `v4_blackout_people` WHERE `night` = ? AND `gang` > 0 AND `turns` >= ? GROUP BY `gang` HAVING `n` >= 2 ORDER BY `n` DESC, SUM(`turns`) DESC, `gang` LIMIT 1', [$id, MCC_BO_REAL]);
    if ($gang !== null) {
        $them[] = $say('gang', ['gang' => "[[g:{$gang['gang']}]]", 'n' => $gang['n']]);
    }
    // act three
    $won = $s['l'][$s['x']] >= 50 ? 0 : 1;
    $last = $db->row("SELECT * FROM `v4_blackout_moves` WHERE `night` = ? AND `bell` > ? AND `place` = ? AND `side` = ? AND `ok` = 1 AND `how` <> 'look' ORDER BY `bell` DESC, `power` DESC, `userid` LIMIT 1", [$id, blackout_act_ends(2), $s['x'], $won]);
    [$l, $d] = blackout_count($s);
    $three = ($last !== null ? $say('crown', ['place' => $place($s['x']), 'a' => $p((int)$last['userid']), 'did' => rtrim(blackout_did($last['how'], (int)$last['side'], (int)$last['place'], (int)$last['says'], true), '.')]) : $say('crown0', ['place' => $place($s['x'])]))
        . ' ' . $say('end', ['time' => $clock(MCC_BO_BELLS), 'l' => $l, 'd' => $d, 'place' => $place($s['x'])]) . ' ' . $w['ending'][$ending][1];
    if ($first === null) {
        $them[] = $say('nobody');
    }
    $kind = $s['m'] === 'fire' ? ($s['b'] >= 0 ? 'firelost' : 'fireout') : (in_array($ending, ['dawn', 'dark', 'even'], true) && $r(0, 1) === 1 ? $ending : $s['m']);
    $names = $w['names'][$kind];
    return ['name' => strtr($names[$r(0, count($names) - 1)], ['{place}' => $place($s['b'] >= 0 ? $s['b'] : (int)($s['fo'] ?? 0))]),
        'say' => array_values(array_filter([$one1, $two, implode(' ', $them), $three])), 'l' => array_map(fn (float|int $v): int => (int)round($v), $s['l']), 'b' => $s['b'], 'x' => $s['x'], 'm' => $s['m'], 'n' => [$l, $d]];
}

/** What somebody did, to come after "You" or a name. */
function blackout_did(string $how, int $side, int $place, int $says, bool $ok): string
{
    if ($how === 'bold') {
        return (blackout_book()[$place][$says][3 + $side] ?? ['', 'did well', 'did badly'])[$ok ? 1 : 2] . '.';
    }
    $w = blackout_words()['did'][$how];
    $w = $w[$how === 'water' ? 0 : $side];
    return $w[$says % count($w)] . '.';
}

/** The keepsake's name in the table of the year's (engine/mods/Year.php): the date, the side and how it ended, in twelve letters. */
function blackout_kind(int $at, int $side, string $ending): string
{
    return 'bo' . date('Ymd', $at) . $side . (array_search($ending, array_keys(blackout_words()['ending']), true) ?: 0);
}

/**
 * Hand out the shares of a night that is over, fifty players to a transaction, each marked in the same transaction as the money moves.
 * True when everybody has been.
 */
function blackout_pay(int $id, int $rounds = 4): bool
{
    global $db;
    $n = $db->row("SELECT * FROM `v4_blackouts` WHERE `id` = ? AND `state` = 'over'", [$id]);
    if ($n === null || (int)$n['paid'] === 1) {
        return true;
    }
    $name = json_decode((string)$n['story'], true)['name'];
    do {
        $done = $db->transaction(function () use ($db, $id, $n, $name): int {
            $rows = $db->all('SELECT `p`.*, `u`.`level` FROM `v4_blackout_people` AS `p` LEFT JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` WHERE `p`.`night` = ? AND `p`.`paid` = 0 ORDER BY `p`.`userid` LIMIT 50 FOR UPDATE', [$id]);
            foreach ($rows as $r) {
                $who = (int)$r['userid'];
                $before = min(MCC_BO_FULL, (int)$r['before']);
                $turns = min(MCC_BO_FULL, $before + (int)$r['turns']);
                $level = (int)($r['level'] ?? 0);
                $share = $level < 1 ? ['money' => 0, 'gold' => 0] : blackout_share($turns, $level);
                $had = $level < 1 ? $share : blackout_share($before, $level);
                [$money, $gold] = [max(0, $share['money'] - $had['money']), max(0, $share['gold'] - $had['gold'])];
                $db->exec('UPDATE `v4_blackout_people` SET `paid` = 1, `money` = ?, `gold` = ? WHERE `night` = ? AND `userid` = ?', [$money, $gold, $id, $who]);
                if ($level < 1 || (int)$r['turns'] < 1) {
                    continue;
                }
                ledger_as('blackout.php', function () use ($who, $money, $gold): void {
                    wallet_give($who, 'money', $money);
                    wallet_give($who, 'crystals', $gold);
                });
                $kept = (int)$r['turns'] >= MCC_BO_REAL;
                if ($kept) {
                    $db->exec('INSERT IGNORE INTO `v4_keepsakes` (`userid`, `kind`, `year`, `at`) VALUES (?, ?, ?, ?)', [$who, blackout_kind((int)$n['starts'], (int)$r['side'], $n['ending']), (int)date('Y', (int)$n['starts']), time()]);
                }
                event_add($who, '<b>' . e($name) . '.</b> You were out for ' . ((int)$r['turns'] === 1 ? 'one bell' : (int)$r['turns'] . ' bells') . ' of it.' . ($money > 0 ? ' Your share: ' . money_formatter($money) . ($gold > 0 ? " and {$gold} gold" : '') . '.' : '')
                    . ($kept ? ' And something with the date on it.' : '') . " <a href='blackout.php?night={$id}'>How it ended</a>");
            }
            return count($rows);
        });
    } while ($done === 50 && --$rounds > 0);
    if ($done < 50) {
        $db->exec('UPDATE `v4_blackouts` SET `paid` = 1 WHERE `id` = ?', [$id]);
        return true;
    }
    return false;
}

// ---------------------------------------------------------------- the clock

/** Whatever is due: a night to plan, to tell, to begin, a bell to add up, shares to hand out. One request takes it, and books another try in a minute first. */
function blackout_tick(?int $now = null): bool
{
    global $db, $set;
    $now ??= time();
    if (blackout_off()) {
        return false;
    }
    $due = (string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_blackout_due'", [], '0');
    if ((int)$due > $now || $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_blackout_due' AND `conf_value` = ?", [(string)($now + 60), $due]) !== 1) {
        return false;
    }
    foreach ($db->all("SELECT `id` FROM `v4_blackouts` WHERE `state` = 'over' AND `paid` = 0 ORDER BY `id` LIMIT 2") as $r) {
        if (!blackout_pay((int)$r['id'])) {
            return true;                                   // a big crowd: the next page in a minute carries on
        }
    }
    if (blackout_shut()) {
        if ($db->exec("UPDATE `v4_blackouts` SET `state` = 'off' WHERE `state` = 'told' AND `ends` <= ?", [$now]) > 0) {
            blackout_mark();                               // it came and went behind a closed door: nobody could play it, so it has no ending
        }
        return true;
    }
    $n = blackout_mark();
    if ($n !== null) {
        if ((int)$n['starts'] <= $now) {
            blackout_settle((int)$n['id'], $now);
        } else {
            blackout_put('engine_blackout_due', (int)$n['starts']);
        }
        return true;
    }
    if ((string)($set['engine_blackout_auto'] ?? '1') !== '1') {
        blackout_put('engine_blackout_due', $now + 86400);
        return true;
    }
    $next = array_map(intval(...), explode(':', (string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_blackout_next'", [], '')));
    if (count($next) !== 2) {
        $last = (int)$db->value("SELECT MAX(`ends`) FROM `v4_blackouts` WHERE `state` = 'over'", [], 0);
        $next = blackout_days($last === 0 ? $now + 2 * 86400 : max($now + MCC_BO_TOLD + 3600, $last + random_int(...MCC_BO_EVERY) * 86400), blackout_hours(blackout_seen($now)));
        blackout_put('engine_blackout_next', implode(':', $next));
    }
    if ($next[0] - MCC_BO_TOLD <= $now) {
        while ($next[0] - $now < MCC_BO_TOLD_LEAST) {
            $next = array_map(fn (int $t): int => (int)strtotime('+1 day', $t), $next);         // nobody was here to be told: another day, at the same hour
        }
        blackout_put('engine_blackout_next', '');
        blackout_alone(fn () => $db->value("SELECT 1 FROM `v4_blackouts` WHERE `state` IN ('told', 'on') LIMIT 1") === null ? blackout_tell($next) : 0, 5);
        blackout_put('engine_blackout_due', $next[0]);
    } else {
        blackout_put('engine_blackout_due', min($now + 86400, $next[0] - MCC_BO_TOLD));
    }
    return true;
}

// ---------------------------------------------------------------- what a player does

function blackout_mine(int $night, int $userid, bool $lock = false): ?array
{
    global $db;
    $r = $db->row('SELECT * FROM `v4_blackout_people` WHERE `night` = ? AND `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$night, $userid]);
    if ($r !== null) {
        foreach ($r as $k => $v) {
            $r[$k] = $k === 'places' ? (string)$v : (int)$v;
        }
    }
    return $r;
}

/** What a gang has settled on for a night: ['side', 'place', 'made_by'], or null. */
function blackout_plan(int $night, int $gang): ?array
{
    global $db;
    return $gang < 1 ? null : $db->row('SELECT `side`, `place`, `made_by` FROM `v4_blackout_gangs` WHERE `night` = ? AND `gang` = ?', [$night, $gang]);
}

/**
 * One turn, for somebody who has chosen a side (blackout_join()). Returns ['error' => why not],
 * or what came of it: 'ok', 'how', 'place', 'side', 'power', 'did', 'cost' => [bar, n], 'exp', 'chance', 'oil', 'found', 'hurt', 'heat',
 * 'miss', 'turns', 'crossed'. The player's own rows are locked, one of sixteen counters is added to, and the row of the night is only shared.
 */
function blackout_turn(int $userid, int $night, int $bell, int $place, string $how, bool $oil, ?int $now = null): array
{
    global $db;
    $now ??= time();
    if (!isset(MCC_BO_PLACES[$place], MCC_BO_COST[$how])) {
        return ['error' => 'Pick a district, and something to do there.'];
    }
    $s = blackout_after($night, $bell - 1);
    if ($s === null) {
        return ['error' => 'The bell has gone, and it is all somewhere else now. Look again.'];
    }
    $out = $db->transaction(function () use ($db, $userid, $night, $bell, $place, $how, $oil, $now, $s): array {
        $n = $db->row('SELECT * FROM `v4_blackouts` WHERE `id` = ? LOCK IN SHARE MODE', [$night]);
        if ($n === null || $n['state'] !== 'on' || (int)$n['bell'] !== $bell - 1 || blackout_bell((int)$n['starts'], $now) !== $bell) {
            return ['error' => 'The bell has gone, and it is all somewhere else now. Look again.'];
        }
        $who = $db->row('SELECT `userid`, `level`, `energy`, `maxenergy`, `brave`, `maxbrave`, `hp`, `maxhp`, `hospital`, `jail`, `gang`, `location` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ($who === null) {
            return ['error' => 'Nobody by that name is out tonight.'];
        }
        $held = $who['hospital'] > 0 ? 1 : ($who['jail'] > 0 ? 7 : -1);
        if ($held >= 0 && ($place !== $held || $how !== 'guard')) {
            return ['error' => $held === 1 ? 'From a hospital bed you can stand guard over downtown, by the window. That is all.' : 'From a cell you can stand guard over Courthouse Square, through the bars. That is all.'];
        }
        $fire = $s['f'][0] ?? -1;
        if ($how !== 'look' && ($place === $s['b'] || ($place === $fire) !== ($how === 'water'))) {         // oil is looked for anywhere
            return ['error' => $place === $s['b'] ? 'There is nothing left there to light, or to take.' : ($how === 'water' ? 'There is no fire there.' : 'It is burning. There is only one thing to do there now.')];
        }
        $me = blackout_mine($night, $userid, true);
        if ($me === null) {
            return ['error' => 'Choose a side first. It is that sort of night.'];
        }
        if ($me['out_to'] >= $bell) {
            return ['error' => 'You are still picking yourself up. One more bell.'];
        }
        if ($me['last'] >= $bell) {
            return ['error' => 'You have had your turn in this bell. The next one is not long.'];
        }
        if ($how === 'look' && $me['oil'] >= MCC_BO_OIL[1]) {
            return ['error' => 'You cannot carry any more oil.'];
        }
        if ($how === 'look' && $db->value('SELECT `how` FROM `v4_blackout_moves` WHERE `night` = ? AND `bell` = ? AND `userid` = ?', [$night, $bell - 1, $userid]) === 'look') {
            return ['error' => 'You looked for oil a moment ago. There is none left where you know to look.'];
        }
        $oil = $oil && in_array($how, ['careful', 'bold', 'water'], true);
        if ($oil && $me['oil'] < 1) {
            return ['error' => 'You have no oil left.'];
        }
        $bar = MCC_BO_COST[$how][0];
        $cost = $bar === '' ? 0 : blackout_cost($how, (int)$who["max{$bar}"]);
        if ($cost > 0 && !bar_spend($userid, $bar, $cost)) {
            return ['error' => "That takes {$cost} {$bar}, and you have {$who[$bar]}. Looking for oil takes nothing."];
        }
        $side = $me['side'];
        $odds = 100;
        [$says] = blackout_there($night, $bell, $place, $s['l'][$place]);
        if ($how === 'bold') {
            $plan = blackout_plan($night, (int)$who['gang']);
            $odds = blackout_chance($s, $night, $bell, $place, ['side' => $side, 'gang' => $plan !== null && (int)$plan['side'] === $side && (int)$plan['place'] === $place, 'post' => $me['post'] === $place], weather_at((int)$who['location'])['as'])['chance'];
        } else {
            $says = random_int(0, 99);
        }
        $ok = $odds === 100 || random_int(1, 100) <= $odds;
        $points = $ok ? blackout_worth($s, $side, $how, $oil) : 0;
        $db->insert('v4_blackout_moves', ['night' => $night, 'bell' => $bell, 'userid' => $userid, 'side' => $side, 'place' => $place, 'how' => $how, 'ok' => $ok ? 1 : 0, 'says' => $says, 'power' => $points, 'at' => $now]);
        $found = $how !== 'look' ? 0 : min(MCC_BO_OIL[1] - $me['oil'], 1 + ($s['m'] === 'sale' ? 1 : 0) + (blackout_holds($s, $side, 4) ? 1 : 0));
        if ($me['turns'] === 0) {                             // the first of the night: what the other half of the pair was already good for
            $me['before'] = (int)$db->value('SELECT SUM(`p`.`turns`) FROM `v4_blackout_people` AS `p` INNER JOIN `v4_blackouts` AS `b` ON `b`.`id` = `p`.`night` WHERE `b`.`pair` = ? AND `b`.`id` <> ? AND `p`.`userid` = ?', [(int)$n['pair'], $night, $userid], 0);
        }
        $exp = $me['before'] + $me['turns'] < MCC_BO_FULL ? (int)bonus_apply(blackout_exp((int)$who['level']), $userid, 'exp_gain') : 0;
        // what a chance that went wrong costs besides
        $miss = !$ok && !blackout_holds($s, $side, 1);
        $hurt = !$ok && $side === 0 && (int)$who['level'] >= 5 ? min(max(0, (int)$who['hp'] - 1), (int)ceil($who['maxhp'] * 0.15)) : 0;
        $db->exec('UPDATE `users` SET `exp` = `exp` + ?, `hp` = GREATEST(1, `hp` - ?) WHERE `userid` = ?', [$exp, $hurt, $userid]);
        $places = $me['places'] === '' ? array_fill(0, 9, 0) : array_map(intval(...), explode(',', $me['places']));
        $places[$place]++;
        $db->exec('UPDATE `v4_blackout_people` SET `gang` = ?, `oil` = `oil` + ?, `turns` = `turns` + 1, `before` = ?, `last` = ?, `out_to` = ?, `bold` = `bold` + ?, `miss` = `miss` + ?, `guard` = `guard` + ?, `water` = `water` + ?, `places` = ?, `exp` = `exp` + ?
                   WHERE `night` = ? AND `userid` = ?', [(int)$who['gang'], $found - ($oil ? 1 : 0), $me['before'], $bell, $miss ? $bell + 1 : 0, $how === 'bold' ? 1 : 0, $ok ? 0 : 1, $how === 'guard' ? 1 : 0, $how === 'water' ? 1 : 0, implode(',', $places), $exp, $night, $userid]);
        $met = ($s['c'][$side][1] ?? -1) === $place && ($me['ready'] & 4) === 0;
        if ($met) {
            $db->exec('UPDATE `v4_blackout_people` SET `ready` = `ready` | 4 WHERE `night` = ? AND `userid` = ?', [$night, $userid]);
        }
        // last, so that it is held for the shortest time: one of sixteen counters
        $add = ['power' => in_array($how, ['careful', 'bold'], true) ? $points : 0, 'bold' => $how === 'bold' ? $points : 0, 'guard' => $how === 'guard' ? $points : 0, 'water' => $how === 'water' ? $points : 0];
        $db->run('INSERT INTO `v4_blackout_tally` (`night`, `bell`, `place`, `side`, `shard`, `n`, `power`, `bold`, `guard`, `water`) VALUES (?, ?, ?, ?, ?, 1, ?, ?, ?, ?)
                  ON DUPLICATE KEY UPDATE `n` = `n` + 1, `power` = `power` + VALUES(`power`), `bold` = `bold` + VALUES(`bold`), `guard` = `guard` + VALUES(`guard`), `water` = `water` + VALUES(`water`)', [$night, $bell, $place, $side, $userid % 16, ...array_values($add)]);
        return ['error' => '', 'ok' => $ok, 'how' => $how, 'place' => $place, 'side' => $side, 'power' => $points, 'did' => blackout_did($how, $side, $place, $says, $ok), 'cost' => [$bar, $cost], 'exp' => $exp, 'chance' => $odds, 'oil' => $oil,
            'found' => $found, 'hurt' => $hurt, 'heat' => !$ok && $side === 1 && (int)$who['level'] >= 5 ? 6 : 0, 'miss' => $miss, 'turns' => $me['turns'] + 1, 'met' => $met ? $s['c'][$side][0] : ''];
    });
    if ($out['error'] !== '') {
        return $out;
    }
    if ($out['heat'] > 0) {
        heat_add($userid, $out['heat'], 'were seen in ' . MCC_BO_PLACES[$place][2] . ' with a sack, by candlelight');
    }
    if ($out['met'] !== '') {
        souls_nudge($userid, $out['met'], 3, 1, 0, ['blackout', 'You came to ' . MCC_BO_PLACES[$place][2] . ' the night the lights went out']);
    }
    living_deed($userid, $out['side'] === 0 ? 'lamps' : 'dark', 1, MCC_BO_PLACES[$place][2]);
    return $out;
}

/** Come out for a side, once the lamps are out. Null when done, or why not. */
function blackout_join(int $userid, int $night, int $side): ?string
{
    global $db;
    if ($side !== 0 && $side !== 1) {
        return 'One side or the other.';
    }
    return $db->transaction(function () use ($db, $userid, $night, $side): ?string {
        if ($db->value('SELECT `state` FROM `v4_blackouts` WHERE `id` = ? LOCK IN SHARE MODE', [$night]) !== 'on') {
            return 'The lights are on. There are no sides.';
        }
        $gang = (int)$db->value('SELECT `gang` FROM `users` WHERE `userid` = ?', [$userid], 0);
        return $db->exec('INSERT IGNORE INTO `v4_blackout_people` (`night`, `userid`, `side`, `gang`, `oil`) VALUES (?, ?, ?, ?, ?)', [$night, $userid, $side, $gang, MCC_BO_OIL[0] + (meter_lit($userid) ? 1 : 0)]) === 1 ? null : 'You have chosen already.';
    });
}

/** Change sides, once a night and not in the last act. Everybody can see it. Null when done, or why not. */
function blackout_cross(int $userid, int $night, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    return $db->transaction(function () use ($db, $userid, $night, $now): ?string {
        $n = $db->row('SELECT * FROM `v4_blackouts` WHERE `id` = ? LOCK IN SHARE MODE', [$night]);
        if ($n === null || $n['state'] !== 'on') {
            return 'There is nothing to change sides in.';
        }
        $bell = blackout_bell((int)$n['starts'], $now);
        $me = blackout_mine($night, $userid, true);
        return match (true) {
            $me === null || $me['turns'] < 1 => 'Do something for one side first.',
            $me['crossed'] > 0 => 'You have done that once tonight. Neither side would believe it twice.',
            blackout_act($bell) === 3 => 'It is too late in the night for that.',
            default => $db->exec('UPDATE `v4_blackout_people` SET `side` = 1 - `side`, `crossed` = ? WHERE `night` = ? AND `userid` = ? AND `crossed` = 0', [$bell, $night, $userid]) === 1 ? null : 'You have done that already.',
        };
    });
}

/** What a can of oil costs the day before. */
function blackout_oil_price(int $level): int
{
    return max(10, days_share(MCC_BO_CRATE, $level));
}

/**
 * Get ready for a night that has been told: 'name' puts a player down for a side and walks the ground at one district, 'oil' buys a can. Each
 * can be done once, and the name may be put down again somewhere else at the same cost. Returns ['error' => why not] or ['error' => '', 'cost' => n].
 */
function blackout_ready(int $userid, int $night, string $what, int $side = -1, int $place = -1, ?int $now = null): array
{
    global $db;
    $now ??= time();
    return $db->transaction(function () use ($db, $userid, $night, $what, $side, $place, $now): array {
        $n = $db->row('SELECT * FROM `v4_blackouts` WHERE `id` = ? LOCK IN SHARE MODE', [$night]);
        if ($n === null || $n['state'] !== 'told' || (int)$n['starts'] <= $now) {
            return ['error' => 'It is too late to get ready. It has started.'];
        }
        $who = $db->row('SELECT `level`, `maxenergy`, `gang` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $me = blackout_mine($night, $userid, true);
        if ($what === 'name') {
            if (($side !== 0 && $side !== 1) || !isset(MCC_BO_PLACES[$place])) {
                return ['error' => 'Say which side, and where you will be.'];
            }
            if ($me !== null && $me['side'] === $side && $me['post'] === $place) {
                return ['error' => 'You are down for exactly that already.'];
            }
            $cost = blackout_cost('careful', (int)$who['maxenergy']);
            if (!bar_spend($userid, 'energy', $cost)) {
                return ['error' => "Walking the ground takes {$cost} energy."];
            }
            $db->exec('INSERT INTO `v4_blackout_people` (`night`, `userid`, `side`, `post`, `gang`, `oil`) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `side` = VALUES(`side`), `post` = VALUES(`post`), `gang` = VALUES(`gang`)', [$night, $userid, $side, $place, (int)$who['gang'], MCC_BO_OIL[0] + (meter_lit($userid) ? 1 : 0)]);
            return ['error' => '', 'cost' => $cost];
        }
        if ($what !== 'oil' || $me === null) {
            return ['error' => 'Put your name down first.'];
        }
        if (($me['ready'] & 1) === 1) {
            return ['error' => 'You have laid in your can. One each: the whole city is asking.'];
        }
        $cost = blackout_oil_price((int)$who['level']);
        if (!wallet_take($userid, 'money', $cost)) {
            return ['error' => 'You need ' . money_formatter($cost) . ' on you.'];
        }
        $db->exec('UPDATE `v4_blackout_people` SET `ready` = `ready` | 1, `oil` = `oil` + 1, `spent` = ? WHERE `night` = ? AND `userid` = ?', [$cost, $night, $userid]);
        return ['error' => '', 'cost' => $cost];
    });
}

/** Whoever may run a gang's operations says where it will be. It can be changed until the night begins. Null when done, or why not. */
function blackout_gang_plan(int $userid, int $night, int $side, int $place, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    if (($side !== 0 && $side !== 1) || !isset(MCC_BO_PLACES[$place])) {
        return 'Say which side, and where.';
    }
    return $db->transaction(function () use ($db, $userid, $night, $side, $place, $now): ?string {
        $n = $db->row('SELECT * FROM `v4_blackouts` WHERE `id` = ? LOCK IN SHARE MODE', [$night]);
        if ($n === null || $n['state'] !== 'told' || (int)$n['starts'] <= $now) {
            return 'It has started. Whoever is out is out.';
        }
        $me = $db->row('SELECT `userid`, `username`, `gang` FROM `users` WHERE `userid` = ?', [$userid]);
        $g = $me === null || (int)$me['gang'] < 1 ? null : $db->row('SELECT * FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$me['gang']]);
        if ($g === null || !gang_can(gang_powers($g, $userid), 'jobs')) {
            return 'That is for somebody who runs the operations of a gang.';
        }
        $had = blackout_plan($night, (int)$me['gang']);
        if ($had !== null && (int)$had['side'] === $side && (int)$had['place'] === $place) {
            return 'That is the plan already.';
        }
        $db->exec('INSERT INTO `v4_blackout_gangs` (`night`, `gang`, `side`, `place`, `made_by`, `at`) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `side` = VALUES(`side`), `place` = VALUES(`place`), `made_by` = VALUES(`made_by`), `at` = VALUES(`at`)', [$night, (int)$me['gang'], $side, $place, $userid, $now]);
        gang_log((int)$me['gang'], people_name($userid, $me['username']) . ' says where the gang will be when <a href="blackout.php">the power goes</a>, ' . date('l \a\t H:i', (int)$n['starts']) . ': ' . MCC_BO_PLACES[$place][2] . ', for ' . lcfirst(blackout_words()['sides'][$side]['name']) . '. Chances taken there with the plan come off more often.');
        return null;
    });
}

// ---------------------------------------------------------------- staff

/** One night on its own, beginning in so many seconds, with no regard to when anybody is awake. The number of it, or why not. */
function blackout_call(int $in, int $by = 0, ?int $now = null): int|string
{
    global $db;
    $now ??= time();
    if (blackout_off()) {
        return 'The happenings are switched off, and this goes with them.';
    }
    $r = blackout_alone(function () use ($db, $in, $by, $now): int|string {
        if ($db->value("SELECT 1 FROM `v4_blackouts` WHERE `state` IN ('told', 'on') LIMIT 1") !== null) {
            return 'There is one on, or on its way. Move that one, or stop it.';
        }
        blackout_put('engine_blackout_next', '');
        $id = blackout_tell([$now + max(0, $in)], $by);
        blackout_put('engine_blackout_due', $now + max(0, $in));
        return $id;
    }, 5);
    return $r ?? 'Somebody else is at it. Try again.';
}

/** Move the next night that has been told. The one after it keeps its hour unless that would put them on top of each other. Null when done, or why not. */
function blackout_move(int $at, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    $r = blackout_alone(fn (): string => $db->transaction(function () use ($db, $at, $now): string {
        $all = $db->all("SELECT * FROM `v4_blackouts` WHERE `state` IN ('told', 'on') ORDER BY `starts`, `id` FOR UPDATE");
        if ($all === [] || $all[0]['state'] !== 'told') {
            return $all === [] ? 'There is none on its way.' : 'It has begun. It can be stopped, but not moved.';
        }
        if ($at < $now) {
            return 'That is in the past.';
        }
        $long = MCC_BO_BELLS * MCC_BO_BELL;
        foreach ($all as $i => $n) {
            $to = $i === 0 ? $at : max((int)$n['starts'], $at + $long + 6 * 3600);
            $db->exec('UPDATE `v4_blackouts` SET `starts` = ?, `ends` = ? WHERE `id` = ?', [$to, $to + $long, $n['id']]);
        }
        wire_post('event', 0, 'The power company has changed its mind. It goes ' . (date('Ymd', $at) === date('Ymd', $now) ? 'today' : 'on ' . date('l', $at)) . ' at ' . date('H:i', $at) . ' instead');
        return '';
    }), 5);
    if ($r === '') {
        blackout_mark();
        blackout_put('engine_blackout_due', $at);
    }
    return $r === '' ? null : ($r ?? 'Somebody else is at it. Try again.');
}

/** Nights that were told and will not be: whoever bought oil for one has their money back. Inside the work that calls them off. */
function blackout_refund(int $pair): void
{
    global $db;
    foreach ($db->all("SELECT `p`.`night`, `p`.`userid`, `p`.`spent` FROM `v4_blackout_people` AS `p` INNER JOIN `v4_blackouts` AS `b` ON `b`.`id` = `p`.`night` WHERE `b`.`pair` = ? AND `b`.`state` = 'off' AND `p`.`spent` > 0 ORDER BY `p`.`userid`, `p`.`night` FOR UPDATE", [$pair]) as $r) {
        $db->exec('UPDATE `v4_blackout_people` SET `spent` = 0 WHERE `night` = ? AND `userid` = ?', [$r['night'], $r['userid']]);
        if (ledger_as('blackout.php', fn (): bool => wallet_give((int)$r['userid'], 'money', (int)$r['spent']))) {
            event_add((int)$r['userid'], 'The power stays on after all. You have ' . money_formatter((int)$r['spent']) . " back for your can of oil. <a href='blackout.php'>The Big Blackout</a>");
        }
    }
}

/** Stop it: what has only been told is called off, both nights of it, and oil bought for it is paid back. One that is on ends as it stands, and everybody is paid for the turns they took. */
function blackout_stop(?int $now = null): ?string
{
    global $db;
    $now ??= time();
    $n = blackout_mark();
    if ($n === null) {
        return 'There is none on, and none on its way.';
    }
    if ((int)$n['starts'] <= $now) {
        blackout_settle((int)$n['id'], $now, 5);
    }
    $r = blackout_alone(fn (): string => $db->transaction(function () use ($db, $n, $now): string {
        $row = $db->row('SELECT * FROM `v4_blackouts` WHERE `id` = ? FOR UPDATE', [$n['id']]);
        if ($row['state'] === 'on') {
            $s = blackout_after((int)$row['id'], (int)$row['bell']);
            $s['x'] = $s['x'] >= 0 ? $s['x'] : blackout_crown($s);
            $s['m'] = $s['m'] !== '' ? $s['m'] : blackout_middle($s, art_random((int)$row['id']))['m'];
            $row['ends'] = $now;
            $db->exec('UPDATE `v4_blackouts` SET `ends` = ? WHERE `id` = ?', [$now, $row['id']]);
            blackout_close($row, $s, $now);
        }
        $db->exec("UPDATE `v4_blackouts` SET `state` = 'off' WHERE `pair` = ? AND `state` = 'told'", [$row['pair']]);
        blackout_refund((int)$row['pair']);
        if ($row['state'] === 'told') {
            wire_post('event', 0, 'The power stays on after all. The power company has no comment');
        }
        return '';
    }), 5);
    blackout_mark();
    blackout_put('engine_blackout_due', $now);
    return $r === '' ? null : 'Somebody else is at it. Try again.';
}

/** The levers on the switchboard (engine/mods/StaffDesk.php): one to call it or stop it, one to move it, one for whether it comes by itself. */
function blackout_levers(): array
{
    global $set;
    if (blackout_off()) {
        return [];
    }
    $n = blackout_next();
    $when = $n === null ? '' : ($n['state'] === 'on' ? 'On until ' . date('H:i', $n['ends']) : 'Told for ' . date('l j F, H:i', $n['starts']));
    $auto = (string)($set['engine_blackout_auto'] ?? '1') === '1';
    $next = array_map(intval(...), explode(':', (string)($set['engine_blackout_next'] ?? '')));
    $row = fn (string $key, string $name, string $text, bool $on, string $sure = '', bool $hours = false): array => ['key' => "night:{$key}", 'name' => $name, 'text' => $text, 'on' => $on, 'left' => 0, 'sure' => $sure, 'hours' => $hours, 'top' => $key === 'call' || ($key === 'move' && $n !== null && $n['state'] === 'told')];
    return array_values(array_filter([
        $row('call', 'The Big Blackout', $n !== null ? $when . '. Off ' . ($n['state'] === 'on' ? 'ends it as it stands' : 'calls it off') : 'One night for the whole city, two hours and a half. It starts as far ahead as you choose below', $n !== null, $n === null ? '' : 'Stop the Big Blackout?', $n === null),
        $n !== null && $n['state'] === 'told' ? $row('move', 'Move the Big Blackout', $when . '. On moves it to as far ahead as you choose below', false, '', true) : null,
        $row('auto', 'Big Blackouts by themselves', $auto ? 'Every two weeks or so' . (count($next) === 2 ? ', next about ' . date('l j F, H:i', $next[0]) : '') : 'Only when staff call one', $auto),
    ]));
}

/** One of them was pulled. Returns what to say: [whether it was done, words]. */
function blackout_lever(string $what, bool $on, int $hours, int $by): array
{
    $n = blackout_next();
    if ($on && $what !== 'auto' && blackout_shut()) {
        return [false, 'The Big Blackout is closed to players. Open it first.'];
    }
    if ($what === 'call' && $on) {
        $r = blackout_call($hours * 3600, $by);
        return is_int($r) ? [true, 'The Big Blackout is told for ' . date('l, H:i', time() + $hours * 3600) . '.'] : [false, $r];
    }
    if ($what === 'call') {
        $r = blackout_stop();
        return $r === null ? [true, $n !== null && $n['state'] === 'on' ? 'The Big Blackout is over, as it stood. Everybody is paid for the turns they took.' : 'The Big Blackout is called off.'] : [false, $r];
    }
    if ($what === 'move' && $on) {
        $r = blackout_move(time() + $hours * 3600);
        return $r === null ? [true, 'The Big Blackout is moved to ' . date('l, H:i', time() + $hours * 3600) . '.'] : [false, $r];
    }
    if ($what === 'auto') {
        blackout_put('engine_blackout_auto', $on ? 1 : 0);
        blackout_put('engine_blackout_next', '');
        if ($n === null) {
            blackout_put('engine_blackout_due', $on ? 0 : time() + 86400);
        }
        return [true, $on ? 'Big Blackouts come by themselves again.' : 'Big Blackouts only come when staff call one.'];
    }
    return [false, 'There is no such lever.'];
}

// ---------------------------------------------------------------- the rest of the game

/** What the last night left behind, while it lasts: ['ending', 'until', 'id', 'lights', 'burnt']. No query. */
function blackout_left(?int $now = null): ?array
{
    global $set;
    $v = explode(':', (string)($set['engine_blackout_left'] ?? ''));
    return blackout_off() || count($v) !== 5 || (int)$v[1] <= ($now ?? time()) || !isset(blackout_words()['ending'][$v[0]]) ? null
        : ['ending' => $v[0], 'until' => (int)$v[1], 'id' => (int)$v[2], 'lights' => array_map(intval(...), explode('.', $v[3])), 'burnt' => (int)$v[4]];
}

function blackout_bonus(int $userid, string $kind): int
{
    $left = blackout_left();
    return $left === null ? 0 : (blackout_words()['ending'][$left['ending']][2][$kind] ?? 0);
}

/** First in the queue for the skyline's line, only to look at the clock. Whatever is due is done after the page has gone out. */
function blackout_clock(array $ir): string
{
    global $set;
    if (!blackout_off() && time() >= (int)$set['engine_blackout_due']) {
        register_shutdown_function(blackout_tick(...), null);
    }
    return '';
}

/** The line under the skyline, from the moment it is told. */
function blackout_scene(array $ir): string
{
    $n = blackout_next();
    if ($n === null || blackout_shut()) {
        return '';
    }
    $now = time();
    if ($n['starts'] > $now) {
        return "<a href='blackout.php'>The power goes " . (date('Ymd', $n['starts']) === date('Ymd', $now) ? 'today' : date('l', $n['starts'])) . ' at ' . date('H:i', $n['starts']) . '</a>. Bring a lamp, or a sack';
    }
    return $n['ends'] <= $now ? '' : "<a href='blackout.php'>The power is out</a>. " . e(blackout_words()['act'][blackout_act(min(MCC_BO_BELLS, blackout_bell($n['starts'], $now)))][0]) . ', until ' . date('H:i', $n['ends']);
}

/** Something to wait for, for whoever has put their name down. Asked only in the last hour before. */
function blackout_waits(int $userid, int $now): array
{
    $n = blackout_next();
    if ($n === null || blackout_shut() || $n['state'] !== 'told' || $n['starts'] <= $now || $n['starts'] - $now > 3600 || blackout_mine($n['id'], $userid) === null) {
        return [];
    }
    return [['key' => 'blackout', 'kind' => 'done', 'at' => $n['starts'], 'text' => 'The power has gone. They are waiting for you.', 'url' => 'blackout.php']];
}

bonus_provide('blackout_bonus', 'The night the lights went out', 'blackout.php');
$GLOBALS['mcc_swift_clocks'][] = 'blackout_waits';           // as swift_clock()
$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'blackout_clock');
$GLOBALS['mcc_scene_notes'][] = 'blackout_scene';
