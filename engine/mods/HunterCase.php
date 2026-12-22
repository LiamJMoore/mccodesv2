<?php
declare(strict_types=1);

/**
 * LMCodes: a hunt, as a thing to be worked out. No database here: hunt_make() turns a seed and a moment into a person,
 * a journey and the leads they left behind, and the rest answers questions about it.
 *
 * WHERE THEY ARE. A fugitive goes from city to city by train. The trains are real: hunt_trains() works the timetable
 * out from the two cities and the hour, so it is the same for every player and every case, and can be learned. In each
 * city they have two places, one by day (06:00 to 18:00) and one after dark, never the same.
 *
 * WHAT CAN BE KNOWN. Two questions, one after the other:
 *   the leg   which of the trains on the board did they take, and so, to which city
 *   the den   which part of town by day, and which by night
 * A lead is a test on an answer (hunt_fits()). It is always true of what really happened. A witness who is wrong is
 * wrong in one way, printed on the card: a clock that is so many minutes out, a clock seen in a mirror, a drunk who
 * swaps day and night, a friend who lies. The lead keeps the fact, already put right; the card shows what was said.
 *
 * WHY IT CAN ALWAYS BE DONE. hunt_leads_for() deals leads until, by trying every answer against every lead: all of them
 * together leave one city (or one pair of places), no single one does, and none is useless. If a deal does not work it
 * is thrown away. The third question, which of six people in a room it is, is dealt and checked the same way.
 * tests/v4/hunter_cases.php makes thousands and solves each from its leads alone, with a second solver of its own.
 */
const MCC_HUNT_RING = ['docks', 'market', 'downtown', 'strip', 'back', 'yard'];         // the tram goes round in this order
const MCC_HUNT_DAY = [6, 18];                        // hours: they are at their day place from the first to the second
/**
 * The kinds of contract. 'legs' at most, 'cities' on the papers at most, 'hours' until the plan comes off, 'leads' on a leg and on a
 * den, 'stay' the hours spent in a city before the next train (from, to), 'noise' how often you may be wrong.
 */
const MCC_HUNT_KINDS = [
    'evening' => ['name' => 'An evening', 'legs' => 1, 'cities' => 5, 'hours' => 10, 'leads' => [5, 5], 'stay' => [0, 0], 'noise' => 4, 'need' => 3],
    'nights' => ['name' => 'Three nights', 'legs' => 3, 'cities' => 7, 'hours' => 72, 'leads' => [6, 5], 'stay' => [9, 17], 'noise' => 5, 'need' => 4],
    'legend' => ['name' => 'A legend', 'legs' => 5, 'cities' => 9, 'hours' => 168, 'leads' => [6, 6], 'stay' => [15, 23], 'noise' => 6, 'need' => 7],
];

// ---- the railway

/**
 * Every train from one city to the others that leaves between two moments, by time. Each line runs so many times a
 * day at the same minutes past, which come from the two cities, so the board is the same for everybody.
 * ['no', 'to', 'dep', 'arr', 'plat', 'kind', 'miles', 'mins', 'fare']
 */
function hunt_trains(int $from, array $cities, int $t0, int $t1): array
{
    $out = [];
    foreach ($cities as $to) {
        if ($to === $from) {
            continue;
        }
        $r = art_random($from * 97 + $to * 31 + 7);
        $every = [240, 300, 360, 480][$r(0, 3)];
        $first = $r(0, intdiv($every, 5) - 1) * 5;
        $plat = $r(1, 6);
        $miles = travel_miles(travel_place($from), travel_place($to));
        $mins = 5 * (int)round((25 + $miles * 0.35) / 5);
        for ($day = strtotime('today', $t0); $day <= $t1; $day = strtotime('+1 day', $day)) {
            for ($j = 0; $first + $j * $every < 1440; $j++) {
                $dep = $day + ($first + $j * $every) * 60;
                if ($dep < $t0 || $dep > $t1) {
                    continue;
                }
                $h = intdiv($first + $j * $every, 60);
                $slow = ($j + $to) % 3 === 0;
                $long = $slow ? $mins + 40 : $mins;
                $out[] = ['no' => 100 + (($to - 1) * 61 + $j * 7 + $from * 3) % 900, 'to' => $to, 'dep' => $dep, 'arr' => $dep + $long * 60, 'plat' => ($plat + ($j % 2) * 2 - 1) % 6 + 1,
                    'kind' => $h < 4 ? 'mail' : ($h < 8 ? 'milk' : ($h >= 21 ? 'sleeper' : (($j + $to + $from) % 5 === 0 ? 'goods' : ($slow ? 'slow' : 'express')))),
                    'miles' => $miles, 'mins' => $long, 'fare' => 2 + (int)round($miles * ($slow ? 0.04 : 0.06))];
            }
        }
    }
    usort($out, fn (array $a, array $b): int => $a['dep'] <=> $b['dep'] ?: $a['no'] <=> $b['no']);
    return $out;
}

/** What a leg's clues may turn on, about each city it could end in: which way it lies, its water, its sort and its telephone exchange. */
function hunt_city(int $from, int $to): array
{
    [$a, $b] = [travel_place($from), travel_place($to)];
    return ['ns' => $b[1] < $a[1] ? 'north' : 'south', 'ew' => $b[0] < $a[0] ? 'west' : 'east', 'water' => city_layout($to)['river'] ? 'river' : 'coast',
        'sort' => array_keys(MCC_HUNT_SORT)[max(0, $to - 1) % 5], 'exch' => MCC_HUNT_EXCH[($to * 3 + intdiv($to, 5)) % 4]];
}

// ---- the logic

/** Whether a lead about a journey fits a train on the board. $from is where the board hangs. */
function hunt_fits(array $c, array $t, int $from): bool
{
    $city = in_array($c['k'], ['dir', 'water', 'sort', 'exch'], true) ? hunt_city($from, $t['to']) : [];
    return match ($c['k']) {
        'after', 'rain' => $t['dep'] > $c['t'], 'before' => $t['dep'] < $c['t'],
        'plat' => in_array($t['plat'], $c['v'], true) !== !empty($c['not']),
        'digit' => $t['no'] % 10 === $c['v'], 'head' => intdiv($t['no'], 100) === $c['v'],
        'dir' => in_array($c['v'], [$city['ns'], $city['ew']], true), 'water' => $city['water'] === $c['v'], 'sort' => $city['sort'] === $c['v'], 'exch' => $city['exch'] === $c['v'],
        'kind' => $t['kind'] === $c['v'], 'short' => $t['mins'] < $c['v'], 'long' => $t['mins'] > $c['v'],
        'arrby' => $t['arr'] < $c['t'], 'arrat' => $t['arr'] > $c['t'],
        'not' => $t['to'] !== $c['v'], 'two' => in_array($t['to'], $c['v'], true),
        'half' => hunt_fits($c['a'], $t, $from) !== hunt_fits($c['b'], $t, $from),
        default => throw new InvalidArgumentException("Not a clue about a journey: {$c['k']}"),
    };
}

/** Stops between two parts of town by tram, the short way round. */
function hunt_stops(string $a, string $b): int
{
    $n = abs(array_search($a, MCC_HUNT_RING, true) - array_search($b, MCC_HUNT_RING, true));
    return min($n, 6 - $n);
}

/** Whether a lead about a den fits a pair of places. $p is ['day' => ..., 'night' => ...]. */
function hunt_den_fits(array $c, array $p): bool
{
    return match ($c['k']) {
        'yes' => in_array($p[$c['part']], MCC_HUNT_TRAITS[$c['v']][1], true), 'no' => !in_array($p[$c['part']], MCC_HUNT_TRAITS[$c['v']][1], true),
        'notin' => $p[$c['part']] !== $c['v'], 'two' => in_array($p[$c['part']], $c['v'], true), 'near' => in_array($c['v'], $p, true),
        'tram' => hunt_stops($p['day'], $p['night']) === $c['v'], 'friend' => hunt_stops($p[$c['part']], $c['v']) <= 1,
        'half' => hunt_den_fits($c['a'], $p) !== hunt_den_fits($c['b'], $p),
        default => throw new InvalidArgumentException("Not a clue about a den: {$c['k']}"),
    };
}

/** Every pair of places somebody with this vice could be keeping. */
function hunt_pairs(string $vice): array
{
    $out = [];
    foreach (MCC_HUNT_RING as $day) {
        foreach (MCC_HUNT_VICES[$vice][1] as $night) {
            if ($day !== $night) {
                $out[] = ['day' => $day, 'night' => $night];
            }
        }
    }
    return $out;
}

/** The trains, or the pairs, that all of these leads allow. $leads are facts. */
function hunt_left_trains(array $leads, array $board, int $from): array
{
    return array_values(array_filter($board, function (array $t) use ($leads, $from): bool {
        foreach ($leads as $c) {
            if (!hunt_fits($c, $t, $from)) {
                return false;
            }
        }
        return true;
    }));
}

function hunt_left_pairs(array $leads, string $vice): array
{
    return array_values(array_filter(hunt_pairs($vice), function (array $p) use ($leads): bool {
        foreach ($leads as $c) {
            if (!hunt_den_fits($c, $p)) {
                return false;
            }
        }
        return true;
    }));
}

/** Whether somebody in a room can be them: what cannot be changed must match the file, and what has been must match the leads. */
function hunt_is(array $look, array $file, array $leads): bool
{
    foreach (['tall', 'hand', 'mark'] as $k) {
        if ($look[$k] !== $file[$k]) {
            return false;
        }
    }
    foreach ($leads as $c) {
        if (!in_array($look[$c['attr']], $c['v'], true)) {
            return false;
        }
    }
    return true;
}

function hunt_part(int $now): string
{
    $h = (int)date('G', $now);
    return $h >= MCC_HUNT_DAY[0] && $h < MCC_HUNT_DAY[1] ? 'day' : 'night';
}

// ---- the maker

/** Chance, the same every time for the same seed. Takes from a list something not used lately, if there is any such thing. */
final class HuntDeck
{
    public Random\Randomizer $rng;
    /** what has been dealt, as short marks, so that the next case can keep off it */
    public array $used = [];

    public function __construct(string $seed, private array $avoid = [])
    {
        $this->rng = new Random\Randomizer(new Random\Engine\Xoshiro256StarStar(hash('sha256', $seed, true)));
        $this->avoid = array_flip(array_reverse($avoid));           // newest first as it comes; the higher, the more lately used
    }

    public function n(int $lo, int $hi): int
    {
        return $lo >= $hi ? $lo : $this->rng->getInt($lo, $hi);
    }

    public function one(array $list): mixed
    {
        $list = array_values($list);
        return $list[$this->n(0, count($list) - 1)];
    }

    public function some(array $list, int $n): array
    {
        return array_slice($this->rng->shuffleArray(array_values($list)), 0, $n);
    }

    /** One from a list of words, by its key; the mark keeps it from coming round again soon. */
    public function fresh(string $mark, array $list): mixed
    {
        $keys = array_keys($list);
        $new = array_filter($keys, fn ($k): bool => !isset($this->avoid["{$mark}{$k}"]) && !in_array("{$mark}{$k}", $this->used, true));
        if (!$new) {                                 // all of them have been: one of those that were longest ago
            $new = array_filter($keys, fn ($k): bool => !in_array("{$mark}{$k}", $this->used, true)) ?: $keys;
            usort($new, fn ($a, $b): int => ($this->avoid["{$mark}{$a}"] ?? -1) <=> ($this->avoid["{$mark}{$b}"] ?? -1));
            $new = array_slice($new, 0, max(1, intdiv(count($new), 3)));
        }
        $k = $this->one($new);
        $this->used[] = "{$mark}{$k}";
        return $list[$k];
    }
}

/** Who they are. Small enough to make for every folder on the desk. $old is somebody met before: their name, sex, face and looks. */
function hunt_person(HuntDeck $d, ?array $old = null): array
{
    $sex = $old['sex'] ?? $d->one(['f', 'm']);
    $look = [];
    foreach (MCC_HUNT_LOOKS as $k => $values) {
        $look[$k] = $d->one($values);
    }
    foreach (['tall', 'hand', 'mark'] as $k) {
        $look[$k] = $old['look'][$k] ?? $look[$k];
    }
    $crime = $d->fresh('c', MCC_HUNT_CRIMES);
    $plan = $d->fresh('p', MCC_HUNT_PLANS);
    $temper = $old['temper'] ?? $d->one(['runs', 'swings']);
    $vice = $old['vice'] ?? $d->fresh('v', array_combine(array_keys(MCC_HUNT_VICES), array_keys(MCC_HUNT_VICES)));
    return ['first' => $old['first'] ?? $d->fresh('f', MCC_HUNT_FIRST[$sex]), 'last' => $old['last'] ?? $d->fresh('l', MCC_HUNT_LAST), 'sex' => $sex, 'face' => $old['face'] ?? $d->n(1, 1000000),
        'look' => $look, 'crime' => $crime, 'plan' => $plan, 'temper' => $temper, 'temper_line' => $d->fresh('t' . $temper, MCC_HUNT_TEMPERS[$temper]), 'vice' => $vice,
        'why' => $d->fresh('w', array_combine(array_keys(MCC_HUNT_WHYS), array_keys(MCC_HUNT_WHYS))), 'before' => (int)($old['times'] ?? 0)];
}

/** The words with everybody's pronouns in. Only a capital token gets a capital. */
function hunt_say(string $text, array $who, array $more = []): string
{
    $p = $who['sex'] === 'f' ? ['she', 'her', 'her', 'herself'] : ['he', 'him', 'his', 'himself'];
    $s = [];
    foreach (['she', 'her', 'hers', 'self'] as $i => $k) {
        $s['{' . $k . '}'] = $p[$i];
        $s['{' . ucfirst($k) . '}'] = ucfirst($p[$i]);
    }
    return strtr($text, $more + $s + ['{name}' => $who['last'], '{Full}' => $who['first'] . ' ' . $who['last']]);
}

/** A time as a witness gives it: the real one, moved by what is wrong with the clock. */
function hunt_clock(int $t, string $flaw, int $by): array
{
    if ($flaw === 'mirror') {
        $m = ((int)date('G', $t) % 12) * 60 + (int)date('i', $t);
        $m = (720 - $m) % 720;
        return [sprintf('%d:%02d', intdiv($m, 60) ?: 12, $m % 60), (int)date('G', $t) < 12 ? 'before noon' : 'after noon'];
    }
    return [date('H:i', $t + ($flaw === 'fast' ? 60 : ($flaw === 'slow' ? -60 : 0)) * $by), ''];
}

/**
 * One lead of a kind about a journey, true of $true, or null if there is none here that says anything. A useful one
 * rules out some other city's train and leaves more than one city.
 */
function hunt_leg_clue(string $kind, HuntDeck $d, array $board, array $true, int $from, bool $easy = false): ?array
{
    [$k, $flaw] = explode(':', $kind) + ['', ''];
    $times = function (string $key, bool $under) use ($board, $true, $d): ?int {            // a moment between two trains, with room on both sides of it for the clock to be read
        $all = array_unique(array_column($board, $key));
        sort($all);
        $gaps = [];
        foreach (array_slice($all, 1) as $i => $b) {
            if ($b - $all[$i] >= 1200 && ($under ? $all[$i] >= $true[$key] : $b <= $true[$key])) {
                $gaps[] = 300 * intdiv($d->n($all[$i] + 540, $b - 540), 300);
            }
        }
        return $gaps ? $d->one($gaps) : null;
    };
    $cities = array_values(array_unique(array_column($board, 'to')));
    $others = array_values(array_diff($cities, [$true['to']]));
    $is = hunt_city($from, $true['to']);
    $c = ['k' => $k, 'flaw' => $flaw];
    switch ($k) {
        case 'after': case 'before':
            $c['t'] = $times('dep', $k === 'before');
            $c['by'] = 5 * $d->n(4, 11);
            break;
        case 'rain':
            $c['t'] = $times('dep', false);
            $c['when'] = $d->one(['began', 'over']);
            $c['last'] = 300 * $d->n(8, 30);         // how long it rained for
            break;
        case 'arrby': case 'arrat':
            $c['t'] = $times('arr', $k === 'arrby');
            break;
        case 'plat':
            $plats = array_values(array_unique(array_column($board, 'plat')));
            sort($plats);
            $not = array_values(array_diff($plats, [$true['plat']]));
            if ($flaw === 'liar') {
                $c += $not ? ['v' => [$d->one($not)], 'not' => true] : [];
                break;
            }
            if (count($not) > 1) {
                $c['v'] = array_merge([$true['plat']], $d->some($not, $d->n(1, max(1, count($not) - 2))));
                sort($c['v']);
            }
            break;
        case 'digit': $c['v'] = $true['no'] % 10; break;
        case 'head': $c['v'] = intdiv($true['no'], 100); break;
        case 'dir': $c['v'] = $is[$d->one(['ns', 'ew'])]; break;
        case 'water': case 'sort': case 'exch': $c['v'] = $is[$k]; break;
        case 'kind': $c['v'] = $true['kind']; break;
        case 'short': case 'long':
            $c['v'] = null;
            $marks = array_filter(range(60, 480, 30), fn (int $m): bool => $k === 'short' ? $m >= $true['mins'] + 5 : $m <= $true['mins'] - 5);
            if ($marks) {
                $c['v'] = $d->one($k === 'short' ? array_slice($marks, 0, 2) : array_slice($marks, -2));
            }
            break;
        case 'not': $c['v'] = $others ? $d->one($others) : null; break;
        case 'two': $c['v'] = count($others) > 1 ? $d->some([$true['to'], $d->one($others)], 2) : null; break;
        case 'half':
            $kinds = $d->some(['dir', 'water', 'plat', 'kind', 'digit'], 2);
            $bits = [];
            foreach ($kinds as $i => $b) {           // the first is true and the second is not; which comes first is dealt after
                $all = [];
                foreach ($board as $t) {
                    $city = hunt_city($from, $t['to']);
                    foreach (match ($b) { 'dir' => [$city['ns'], $city['ew']], 'water' => [$city['water']], 'plat' => [[$t['plat']]], 'kind' => [$t['kind']], default => [$t['no'] % 10] } as $v) {
                        $all[json_encode($v)] = ['k' => $b, 'v' => $v];
                    }
                }
                $all = array_filter($all, fn (array $x): bool => hunt_fits($x, $true, $from) === ($i === 0));
                if (!$all) {
                    return null;
                }
                $bits[] = $d->one($all);
            }
            [$c['a'], $c['b']] = $d->some($bits, 2);
            break;
    }
    if ($k !== 'half' && ($c['t'] ?? $c['v'] ?? null) === null) {
        return null;
    }
    $left = array_unique(array_column(hunt_left_trains([$c], $board, $from), 'to'));
    return hunt_fits($c, $true, $from) && ($easy || count($left) > 1) && count(hunt_left_trains([$c], $board, $from)) < count($board) ? $c : null;
}

/** The same for a den. */
function hunt_den_clue(string $kind, HuntDeck $d, array $true, string $vice): ?array
{
    [$k, $flaw] = explode(':', $kind) + ['', ''];
    $part = $d->one(['day', 'day', 'night']);        // the file already says something about the night
    $at = $true[$part];
    $c = ['k' => $k, 'flaw' => $flaw, 'part' => $part];
    $has = fn (string $p): array => array_keys(array_filter(MCC_HUNT_TRAITS, fn (array $t): bool => in_array($p, $t[1], true)));
    $traits = array_keys(MCC_HUNT_TRAITS);
    switch ($k) {
        case 'yes': $c['v'] = $d->one($has($at)); break;
        case 'no': $c['v'] = $d->one(array_diff($traits, $has($at))); break;
        case 'notin': $c['v'] = $d->one(array_diff($part === 'day' ? MCC_HUNT_RING : MCC_HUNT_VICES[$vice][1], [$at])); break;
        case 'two': $c['v'] = $d->some([$at, $d->one(array_diff($part === 'day' ? MCC_HUNT_RING : MCC_HUNT_VICES[$vice][1], [$at]))], 2); break;
        case 'near': $c['v'] = $d->one([$true['day'], $true['night']]); break;
        case 'tram': $c['v'] = hunt_stops($true['day'], $true['night']); break;
        case 'friend': $c['v'] = $d->one(array_filter(MCC_HUNT_RING, fn (string $p): bool => hunt_stops($p, $at) === 1 || $p === $at)); break;
        case 'half':
            $a = ['k' => 'yes', 'part' => 'day', 'v' => $d->one($has($true['day']))];
            $b = ['k' => 'yes', 'part' => 'night', 'v' => $d->one(array_diff($traits, $has($true['night'])))];
            if ($d->n(0, 1)) {
                $a['v'] = $d->one(array_diff($traits, $has($true['day'])));
                $b['v'] = $d->one($has($true['night']));
            }
            [$c['a'], $c['b']] = $d->some([$a, $b], 2);
            break;
    }
    $left = count(hunt_left_pairs([$c], $vice));
    return hunt_den_fits($c, $true) && $left > 1 && $left < count(hunt_pairs($vice)) ? $c : null;
}

/**
 * Deal $n leads that settle a question. $make makes one of a kind or null; $answers gives what a set of leads leaves,
 * as a list of answers (cities, or pairs). All together leave one; no one lead does; and none could be thrown away
 * unread as saying nothing. With only two cities to choose from ($easy) one lead may be enough: almost any fact is.
 */
function hunt_leads_for(HuntDeck $d, array $kinds, int $n, callable $make, callable $answers, bool $easy = false): ?array
{
    $out = $seen = [];
    foreach ($d->some($kinds, count($kinds)) as $kind) {
        $base = explode(':', $kind)[0];
        if (($seen[$base] ?? 0) >= (in_array($base, ['yes', 'after', 'no', 'notin'], true) ? 2 : 1)) {
            continue;
        }
        $c = $make($kind);
        if ($c === null || in_array($key = json_encode([$c['k'], $c['v'] ?? $c['t'] ?? $c['a'] ?? 0, $c['part'] ?? '']), array_column($out, 'key'), true)) {
            continue;
        }
        $rest = $answers(array_column($out, 'c'));
        if (count($out) < $n - 1 || count($rest) === 1 || count($answers([...array_column($out, 'c'), $c])) === 1) {
            $out[] = ['key' => $key, 'c' => $c];
            $seen[$base] = ($seen[$base] ?? 0) + 1;
        }
        if (count($out) === $n) {
            break;
        }
    }
    $facts = array_column($out, 'c');
    if (count($facts) < $n || count($answers($facts)) !== 1) {
        return null;
    }
    foreach ($facts as $c) {                         // two at the very least, whichever they are
        if (!$easy && count($answers([$c])) === 1) {
            return null;
        }
    }
    return $facts;
}

const MCC_HUNT_LEG_KINDS = ['after', 'after', 'after:fast', 'after:slow', 'after:mirror', 'rain', 'before', 'before', 'before:fast', 'before:slow', 'plat', 'plat:liar', 'digit', 'head', 'dir', 'dir:liar', 'water', 'sort', 'exch', 'exch',
    'kind', 'short', 'long', 'arrby', 'arrat', 'not', 'not:liar', 'not:liar', 'two', 'two', 'half', 'half'];
const MCC_HUNT_DEN_KINDS = ['yes', 'yes', 'yes:drunk', 'yes:drunk', 'no', 'no:drunk', 'notin', 'notin', 'notin:liar', 'notin:liar', 'tram', 'tram', 'friend', 'two', 'two', 'near', 'near', 'half', 'half'];

/** Names set into a sentence somebody else wrote: capitals where a sentence starts, and "on the Strip", not "in". */
function hunt_tidy(string $text): string
{
    $text = strtr($text, ['in the Strip' => 'on the Strip', 'in the Docks' => 'at the Docks', 'in Downtown' => 'Downtown', 'All over the Docks' => 'All round the Docks', 'And After' => 'And after', 'And By' => 'And by', 'And It' => 'And it', 'And The' => 'And the']);
    $text = preg_replace_callback('/(^"?|[.?!]"? "?)the (?=[A-Z])/', fn (array $m): string => $m[1] . 'The ', $text);
    return preg_replace('/(?<=[a-z,] )The (?=Major|Colonel|Deacon)/', 'the ', $text);
}

/** A witness, a public house and a street, for the words that want one. */
function hunt_props(HuntDeck $d, string $text): array
{
    $s = [];
    foreach (['W' => MCC_HUNT_FOLK, 'P' => MCC_HUNT_PUBS, 'S' => MCC_HUNT_STREETS] as $k => $list) {
        if (str_contains($text, '{' . $k . '}')) {
            $s['{' . $k . '}'] = $d->fresh($k, $list);
        }
    }
    return $s;
}

/** Put a lead about a journey or a den into words. The words come from what the lead says, and nothing else does. */
function hunt_word(array $c, HuntDeck $d, array $who, bool $den): array
{
    $sheet = $den ? MCC_HUNT_DEN_TEXT : MCC_HUNT_LEG_TEXT;
    $key = $c['k'] . (($c['flaw'] ?? '') !== '' ? ':' . $c['flaw'] : '');
    $list = $den && ($c['flaw'] ?? '') === 'drunk' ? $sheet['drunk'] : ($den && in_array($c['k'], ['yes', 'no'], true) ? $sheet[$c['k']][$c['v']] : $sheet[$key]);
    if ($c['k'] === 'rain') {
        $list = array_filter($list, fn (array $t): bool => $t[4] === $c['when']);
    }
    $t = $d->fresh(($den ? 'd' : 'j') . $key . ($den && in_array($c['k'], ['yes', 'no'], true) ? $c['v'] : ''), $list);
    $s = hunt_props($d, implode(' ', $t));
    $hours = fn (int $m): string => $m % 60 === 0 ? [60 => 'an hour', 120 => 'two hours', 180 => 'three hours', 240 => 'four hours', 300 => 'five hours', 360 => 'six hours', 420 => 'seven hours', 480 => 'eight hours'][$m]
        : ($m < 120 ? 'an hour and a half' : ['two', 'three', 'four', 'five', 'six', 'seven'][intdiv($m, 60) - 2] . ' and a half hours');
    $list_of = fn (array $v): string => count($v) === 1 ? (string)$v[0] : implode(', ', array_slice($v, 0, -1)) . ' and ' . end($v);
    $bit = fn (array $b): string => strtr(MCC_HUNT_BITS[$b['k']], ['{O}' => match ($b['k']) { 'water' => MCC_HUNT_WATER[$b['v']], 'plat' => (string)$b['v'][0], 'kind' => MCC_HUNT_TRAINS[$b['v']], default => (string)$b['v'] }]);
    $where = fn (string $p): string => MCC_HUNT_PLACES[$p];
    if ($den) {
        $said = $c['part'];
        if (($c['flaw'] ?? '') === 'drunk') {
            $said = $said === 'day' ? 'night' : 'day';
        }
        $s += ['{by}' => $said === 'day' ? 'by day' : 'after dark', '{By}' => $said === 'day' ? 'By day' : 'After dark'];
        $fact = fn (array $b): string => ($b['part'] === 'day' ? 'By day ' : 'After dark ') . '{she} is where ' . MCC_HUNT_TRAITS[$b['v']][2];
        $s += match ($c['k']) {
            'yes' => ['{Fact}' => '{She} is where ' . MCC_HUNT_TRAITS[$c['v']][2]], 'no' => ['{Fact}' => '{She} is nowhere that ' . MCC_HUNT_TRAITS[$c['v']][2]],
            'notin', 'near', 'friend' => ['{D}' => $where($c['v'])], 'two' => ['{D}' => $where($c['v'][0]), '{D2}' => $where($c['v'][1])],
            'tram' => ['{N}' => ['', 'one stop', 'two stops', 'three stops'][$c['v']]], 'half' => ['{S1}' => $fact($c['a']), '{S2}' => $fact($c['b'])], default => [] };
    } else {
        $opposite = ['north' => 'south', 'south' => 'north', 'east' => 'west', 'west' => 'east'];
        if (isset($c['t']) && $c['k'] !== 'rain') {
            [$s['{T}'], $s['{part}']] = hunt_clock($c['t'], $c['flaw'], $c['by'] ?? 0);
            $s['{N}'] = (string)($c['by'] ?? 0);
        }
        $s += match ($c['k']) {
            'rain' => $c['when'] === 'began' ? ['{R0}' => date('H:i', $c['t']), '{R1}' => date('H:i', $c['t'] + $c['last'])] : ['{R0}' => date('H:i', $c['t'] - $c['last']), '{R1}' => date('H:i', $c['t'])],
            'plat' => ['{A}' => $list_of($c['v']), '{O}' => !empty($c['not']) ? (string)$c['v'][0] : hunt_or($c['v'])],
            'digit', 'head' => ['{O}' => (string)$c['v']], 'dir' => ['{O}' => $c['flaw'] === 'liar' ? $opposite[$c['v']] : $c['v']], 'water' => ['{O}' => MCC_HUNT_WATER[$c['v']]], 'sort' => ['{O}' => MCC_HUNT_SORT[$c['v']][0]],
            'exch' => ['{X}' => $c['v']], 'kind' => ['{O}' => MCC_HUNT_TRAINS[$c['v']]], 'short', 'long' => ['{H}' => $hours($c['v'])],
            'not' => ['{C}' => city_name($c['v'])], 'two' => ['{C}' => city_name($c['v'][0]), '{C2}' => city_name($c['v'][1])], 'half' => ['{S1}' => $bit($c['a']), '{S2}' => $bit($c['b'])], default => [] };
    }
    $say = fn (string $text): string => hunt_tidy(hunt_say(strtr(strtr($text, $s), $s), $who));
    // some things have not happened yet when the train goes: nobody can say what they saw at three until it is three
    $from = $den ? 0 : ($c['k'] === 'before' ? $c['t'] : ($c['k'] === 'rain' && $c['when'] === 'began' ? $c['t'] + $c['last'] : 0));
    return ['title' => ucfirst($say($t[0])), 'how' => $t[1], 'text' => $say($t[2]), 'note' => $say($t[3] ?? ''), 'c' => $c, 'from' => $from];
}

/** A lead that has nothing to do with where: what they look like now, what would stop them, or who they trust. */
function hunt_fact(string $what, array $c, HuntDeck $d, array $who): array
{
    $t = match ($what) {
        'look' => $c['flaw'] === 'blind' ? $d->fresh('b', MCC_HUNT_BLIND) : $d->fresh('o' . $c['attr'], MCC_HUNT_LOOK_TEXT[$c['attr']]),
        'why' => [$d->fresh('q', ['The room {she} left', 'What {she} left behind', 'The people on {hers} landing', 'A word about {her}', 'The last place {she} slept']), 'ground', $d->fresh('y' . $who['why'], MCC_HUNT_WHYS[$who['why']][1])],
        default => [...array_slice($x = $d->fresh('F', MCC_HUNT_FRIENDS), 0, 1), 'paper', $x[1]],
    };
    $s = hunt_props($d, implode(' ', $t)) + ['{F}' => $c['friend'] ?? '', '{V}' => isset($c['said']) ? ($c['attr'] === 'coat' || $c['attr'] === 'specs' ? ucfirst($c['said']) : $c['said']) : ''];
    $text = $what === 'look' && in_array($c['attr'], ['coat', 'specs'], true) ? preg_replace('/(?<=[A-Za-z] )\{V\}|(?<=: )\{V\}/', $c['said'], $t[2]) : $t[2];
    return ['title' => hunt_say(strtr($t[0], $s), $who), 'how' => str_contains($t[2], '" says') || $t[2][0] === '"' && str_starts_with($t[0], 'The ') ? 'talk' : $t[1], 'text' => hunt_tidy(hunt_say(strtr($text, $s), $who)), 'note' => $t[3] ?? '', 'fact' => $what] + ($what === 'look' ? ['look' => ['attr' => $c['attr'], 'v' => $c['v']]] : []);
}

function hunt_or(array $v): string
{
    return count($v) < 2 ? (string)($v[0] ?? '') : implode(', ', array_slice($v, 0, -1)) . ' or ' . end($v);
}

/** What a player should take from a lead, in plain words: for the partner, and for the file when it is closed. */
function hunt_plain(array $lead): string
{
    if (isset($lead['fact'])) {
        return match ($lead['fact']) { 'look' => 'So: ' . ['hair' => 'hair ', 'hat' => 'a ', 'coat' => 'a coat that is ', 'specs' => ''][$lead['look']['attr']] . implode(' or ', $lead['look']['v']) . '.', 'why' => 'So that is what would stop them.', default => 'So that is whose name to use.' };
    }
    $c = $lead['c'];
    $part = fn (array $x): string => $x['part'] === 'day' ? 'by day' : 'after dark';
    $den = fn (array $x): string => match ($x['k']) { 'yes' => "{$part($x)} it is one of: " . implode(', ', array_map(fn (string $p): string => MCC_HUNT_PLACES[$p], MCC_HUNT_TRAITS[$x['v']][1])), default => "{$part($x)} it is none of: " . implode(', ', array_map(fn (string $p): string => MCC_HUNT_PLACES[$p], MCC_HUNT_TRAITS[$x['v']][1])) };
    if (isset($c['part'])) {
        return 'So ' . match ($c['k']) {
            'yes', 'no' => $den($c), 'notin' => "{$part($c)} it is not " . MCC_HUNT_PLACES[$c['v']], 'two' => "{$part($c)} it is " . MCC_HUNT_PLACES[$c['v'][0]] . ' or ' . MCC_HUNT_PLACES[$c['v'][1]],
            'near' => 'one of the two places is ' . MCC_HUNT_PLACES[$c['v']], 'tram' => 'the two places are ' . $c['v'] . ' apart on the ring', 'friend' => "{$part($c)} it is " . MCC_HUNT_PLACES[$c['v']] . ' or next to it on the ring',
            default => 'one half is true and the other is not' } . '.';
    }
    $at = isset($c['t']) ? date('H:i', $c['t']) : '';
    return 'So ' . match ($c['k']) {
        'after', 'rain' => "the train left after {$at}", 'before' => "the train left before {$at}", 'plat' => 'the platform was ' . (empty($c['not']) ? '' : 'not ') . hunt_or($c['v']),
        'digit' => "the number ends in {$c['v']}", 'head' => "the number begins with {$c['v']}", 'dir' => "it was {$c['v']} of there", 'water' => 'it was a city on ' . MCC_HUNT_WATER[$c['v']], 'sort' => 'it was a city ' . MCC_HUNT_SORT[$c['v']][0],
        'exch' => "it was a city on the {$c['v']} exchange", 'kind' => 'it was the ' . MCC_HUNT_TRAINS[$c['v']], 'short' => 'it took less than ' . intdiv($c['v'], 60) . 'h' . ($c['v'] % 60 ? '30' : ''), 'long' => 'it took more than ' . intdiv($c['v'], 60) . 'h' . ($c['v'] % 60 ? '30' : ''),
        'arrby' => "it got in before {$at}", 'arrat' => "it got in after {$at}", 'not' => 'it was not ' . city_name($c['v']), 'two' => 'it was ' . city_name($c['v'][0]) . ' or ' . city_name($c['v'][1]), default => 'one half is true and the other is not' } . '.';
}

/** Six people in a room, one of them the right one: ['who' => place, 'people' => [looks and a face]]. The looks alone settle it, with the leads. */
function hunt_room(HuntDeck $d, array $who, array $now, array $leads): array
{
    while (true) {
        $people = [$now + ['face' => $who['face'], 'sex' => $who['sex']]];
        // one who is the picture on the file, but for something that nobody can change
        $trap = $who['look'];
        $fixed = $d->one(['tall', 'hand', 'mark']);
        $trap[$fixed] = $d->one(array_diff(MCC_HUNT_LOOKS[$fixed], [$trap[$fixed]]));
        $people[] = $trap;
        foreach ($leads as $c) {                     // one who has everything right but this
            $p = $now;
            $p[$c['attr']] = $d->one(array_diff(MCC_HUNT_LOOKS[$c['attr']], $c['v']));
            foreach (array_diff(['hair', 'hat', 'coat', 'specs'], array_column($leads, 'attr')) as $k) {
                $p[$k] = $d->one(MCC_HUNT_LOOKS[$k]);
            }
            $people[] = $p;
        }
        while (count($people) < 6) {
            $p = $now;
            foreach ($d->some(array_keys(MCC_HUNT_LOOKS), 4) as $k) {
                $p[$k] = $d->one(MCC_HUNT_LOOKS[$k]);
            }
            $people[] = $p;
        }
        foreach ($people as $i => $p) {
            $people[$i] += ['face' => $d->n(1, 1000000), 'sex' => $i < 4 ? $who['sex'] : $d->one(['f', 'm'])];
        }
        $fit = fn (array $p): bool => hunt_is($p, $who['look'], $leads);
        $people = $d->some($people, 6);
        $right = array_keys(array_filter($people, $fit));
        $looks = array_map(fn (array $p): string => json_encode(array_diff_key($p, ['face' => 0, 'sex' => 0])), $people);
        $sure = count(array_filter($people, fn (array $p): bool => hunt_is($p, $who['look'], [])));
        if (count($right) === 1 && $people[$right[0]]['face'] === $who['face'] && count(array_unique($looks)) === 6 && $sure > 1) {
            return ['who' => $right[0], 'people' => $people];
        }
    }
}

/** The whole of it. $cities are those the hunter can go to, the first being where the trail starts. $avoid holds marks of words used lately. */
function hunt_make(string $kind, array $cities, int $now, string $seed, array $avoid = [], ?array $old = null): array
{
    $k = MCC_HUNT_KINDS[$kind];
    $d = new HuntDeck($seed, $avoid);
    $who = hunt_person($d, $old);
    $start = (int)$cities[0];
    // no more cities than the papers cover, and always two they could have gone to: nobody on the run goes back to where they have been
    $on = [$start, ...$d->some(array_diff(array_map('intval', $cities), [$start]), $k['cities'] - 1)];
    $legs = max(1, min($k['legs'], count($on) - 2));
    // what they look like now: two things changed, and a lead for each
    $look = $who['look'];
    $looks = [];
    foreach ($d->some(['hair', 'hat', 'coat', 'specs'], 2) as $attr) {
        $look[$attr] = $d->one(array_diff(MCC_HUNT_LOOKS[$attr], [$look[$attr]]));
        $blind = $attr === 'coat' && in_array($look[$attr], ['red', 'green'], true) && $d->n(0, 1) === 1;
        $looks[] = ['attr' => $attr, 'v' => $blind ? ['red', 'green'] : [$look[$attr]], 'said' => $blind ? $d->one(['red', 'green']) : $look[$attr], 'flaw' => $blind ? 'blind' : ''];
    }
    $friends = $d->some(MCC_HUNT_FOLK, 4);
    foreach ($friends as $f) {
        $d->used[] = 'W' . array_search($f, MCC_HUNT_FOLK, true);
    }

    $stops = [['city' => $start, 'arr' => 0, 'dep' => 0]];
    $been = [$start];
    $from = $start;
    $at = $now;
    for ($i = 1; $i <= $legs; $i++) {
        $facts = null;
        for ($try = 0; $facts === null; $try++) {
            if ($try > 400) {
                throw new RuntimeException('No case could be made of this.');       // never yet: tests/v4/hunter_cases.php makes thousands
            }
            // the first train went this morning, or last night; the others go when they have stayed long enough
            [$lo, $hi] = $i === 1 ? [$now - 12 * 3600, $now - 1800] : [$at + $k['stay'][0] * 3600, $at + $k['stay'][1] * 3600];
            $all = hunt_trains($from, $on, $lo, $hi);
            $able = array_values(array_filter($all, fn (array $t): bool => !in_array($t['to'], $been, true) && ($i > 1 || $t['arr'] <= $now - 600)));
            if (!$able) {
                continue;
            }
            $true = $d->one($able);
            // the board shows some hours either side, not the same on each, so that its middle says nothing
            $board = $i === 1 ? $all : hunt_trains($from, $on, max($at, $true['dep'] - $d->n(3, 9) * 3600), $true['dep'] + $d->n(2, 8) * 3600);
            $board = array_values(array_filter($board, fn (array $t): bool => !in_array($t['to'], $been, true)));
            $to = array_unique(array_column($board, 'to'));
            if (count($to) < 2) {
                continue;
            }
            $facts = hunt_leads_for($d, MCC_HUNT_LEG_KINDS, min($k['leads'][0], count($board) + 1), fn (string $x): ?array => hunt_leg_clue($x, $d, $board, $true, $from, count($to) < 3),
                fn (array $c): array => array_values(array_unique(array_column(hunt_left_trains($c, $board, $from), 'to'))), count($to) < 3);
        }
        $stops[$i - 1]['dep'] = $true['dep'];
        $night = $d->one(MCC_HUNT_VICES[$who['vice']][1]);
        $den = ['day' => $d->one(array_diff(MCC_HUNT_RING, [$night])), 'night' => $night];
        $inside = null;
        for ($try = 0; $inside === null; $try++) {
            if ($try > 400) {
                throw new RuntimeException('No den could be made of this.');
            }
            $inside = hunt_leads_for($d, MCC_HUNT_DEN_KINDS, $k['leads'][1], fn (string $x): ?array => hunt_den_clue($x, $d, $den, $who['vice']), fn (array $c): array => hunt_left_pairs($c, $who['vice']));
        }
        $leg = array_map(fn (array $c): array => hunt_word($c, $d, $who, false), $facts);
        $dens = array_map(fn (array $c): array => hunt_word($c, $d, $who, true), $inside);
        if ($i === 1) {                              // everything about the person can be had from the first two places, so an early catch is as fair as a late one
            foreach ($looks as $c) {
                $leg[] = hunt_fact('look', $c, $d, $who);
            }
            $dens[] = hunt_fact('why', [], $d, $who);
            $dens[] = hunt_fact('friend', ['friend' => $friends[0]], $d, $who);
        }
        $stops[$i] = ['city' => $true['to'], 'arr' => $true['arr'], 'dep' => 0, 'day' => $den['day'], 'night' => $den['night'], 'no' => $true['no'], 'board' => $board, 'leg' => $d->some($leg, 99), 'den' => $d->some($dens, 99),
            'scene' => ['day' => $d->fresh('r' . $den['day'], MCC_HUNT_ROOMS[$den['day']]), 'night' => $d->fresh('r' . $den['night'], MCC_HUNT_ROOMS[$den['night']])]];
        $been[] = $true['to'];
        $from = $true['to'];
        $at = $true['arr'];
    }
    $why = $d->some([$who['why'], ...$d->some(array_diff(array_keys(MCC_HUNT_WHYS), [$who['why']]), 3)], 4);
    return ['kind' => $kind, 'who' => $who, 'now' => $look, 'cities' => $on, 'stops' => $stops, 'until' => max($now + $k['hours'] * 3600, $at + 20 * 3600 * ($legs > 1 ? 1 : 0)), 'room' => hunt_room($d, $who, $look, $looks),
        'lines' => array_map(fn (string $w): array => [$w, $d->fresh('L' . $w, MCC_HUNT_WHYS[$w][2])], $why), 'friend' => $friends[0], 'friends' => $d->some($friends, 4), 'used' => $d->used];
}

/** The parts of town, as they sit in the middle of a sentence. */
const MCC_HUNT_PLACES = ['docks' => 'the Docks', 'market' => 'the Market', 'downtown' => 'Downtown', 'strip' => 'the Strip', 'back' => 'the Back Streets', 'yard' => 'the Yard'];
