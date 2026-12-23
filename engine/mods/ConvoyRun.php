<?php
declare(strict_types=1);

/**
 * LMCodes: the rules of a run by road that are not about a hold-up (those are in ConvoyFight.php; the map is in ConvoyRoads.php):
 * the money, the plan, who is out tonight, and what happens on the way. Nothing here touches the database, so that
 * tools/dev/convoy_sim.php can play a year of nights in a second. Convoy.php does the rest.
 *
 * MONEY. Each person aboard puts in a share of an ordinary day at their own level (MCC_CONVOY_PUT) and gets back what their part of the
 * load fetches at the other end. That is all they can lose, ever. Whoever robs players is paid out of what those players lost by it and gets
 * MCC_CONVOY_POOL percent of that at the very most, whatever the load was worth; the insurance gives back MCC_CONVOY_COVER more. The
 * two together are well under a hundred, so a robbery staged between two accounts always leaves the two of them poorer.
 */
const MCC_CONVOY_PUT = ['full' => 25, 'half' => 12];     // percent of an ordinary day, for a share of the load
const MCC_CONVOY_MARGIN = [1 => 31, 2 => 39, 3 => 45, 4 => 48];      // percent on top, by how many stretches the quickest way has
const MCC_CONVOY_SWING = 60;                              // how much of the difference in price between two towns counts, in percent...
const MCC_CONVOY_SWUNG = 10;                              // ...and the most it can come to, in points
const MCC_CONVOY_COSTS = ['ahead' => 2, 'man' => 3, 'stones' => 3, 'decoy' => 5, 'insured' => 4];     // percent of what is put in, for each
const MCC_CONVOY_COVER = 25;                              // percent of what was lost that the insurance pays
const MCC_CONVOY_POOL = 50;                               // percent of what players lost that whoever robbed them can have between them
const MCC_CONVOY_HAUL = 18;                               // percent of an ordinary day: a whole load, to one robber alone
const MCC_CONVOY_SPLIT = [1 => 100, 70, 55];              // percent of that each, for more
const MCC_CONVOY_CREW = 4;
const MCC_CONVOY_PARTY = 3;
const MCC_CONVOY_LATE = 20;                               // minutes late for each point off the price
const MCC_CONVOY_VAULT = 10;                              // percent of the profit for the gang whose lorries they are
const MCC_CONVOY_SORTS = [        // name, how much it holds, price, percent slower, what it is like
    'van' => ['Van', 1, 9000, 0, 'Holds enough for one. Quick, and nobody looks at it.'],
    'lorry' => ['Lorry', 2, 28000, 0, 'Holds enough for two.'],
    'heavy' => ['Heavy lorry', 3, 70000, 8, 'Holds enough for three. Slow, boils on hills, and hard to stop.'],
];
const MCC_CONVOY_ORDERS = [
    'law' => ['A policeman', ['pay' => 'Pay', 'papers' => 'Show papers', 'run' => 'Drive on']],
    'strangers' => ['Somebody by the road', ['help' => 'Stop for them', 'pass' => 'Drive by']],
    'trouble' => ['Trouble with the lorry, or the road', ['careful' => 'Take care, and time', 'press' => 'Press on']],
];
const MCC_CONVOY_OUT = 45;                                // percent of six-hour watches that one who waits is out at all
const MCC_CONVOY_MEET = 80;                               // and, if a run comes by, that it is stopped
const MCC_CONVOY_SPIED = 40;                            // percent of those characters that somebody who rides ahead sees in time to wait until they have gone home...
const MCC_CONVOY_HEDGE = 15;                              // ...which takes so many minutes
const MCC_CONVOY_HAPPENS = 60;                            // percent of stretches on which something happens
const MCC_CONVOY_REPAIR = 200;                            // a point of wear costs the price of the lorry divided by this
const MCC_CONVOY_WORN = 25;                               // below this it will not start

function convoy_words(): array
{
    static $w = null;
    return $w ??= require dirname(__DIR__) . '/convoy/words.php';
}

function convoy_happenings(): array
{
    static $w = null;
    return $w ??= require dirname(__DIR__) . '/convoy/road.php';
}

// ---------------------------------------------------------------- the money

function convoy_put(int $level, string $size): int
{
    return (int)round(ordinary_day($level) * MCC_CONVOY_PUT[$size] / 1000) * 10;
}

function convoy_haul(int $level): int
{
    return (int)round(ordinary_day($level) * MCC_CONVOY_HAUL / 1000) * 10;
}

/** Percent on top of what was paid for it. $here and $there: what the good stands at in either town (market_index). */
function convoy_margin(int $from, int $to, float $here, float $there): int
{
    $way = convoy_ways($from, $to)[0] ?? [];
    return MCC_CONVOY_MARGIN[max(1, min(4, count($way)))] + (int)max(-MCC_CONVOY_SWUNG, min(MCC_CONVOY_SWUNG, round(($there / max(0.1, $here) - 1) * MCC_CONVOY_SWING)));
}

/** What the extras of a plan cost, in percent of what each puts in. */
function convoy_costs(array $plan): int
{
    $stones = count(array_filter($plan['cars'], fn (array $c): bool => $c['load'] < 1));
    return ($plan['ahead'] ? MCC_CONVOY_COSTS['ahead'] : 0) + (array_filter(array_column($plan['cars'], 'man')) ? MCC_CONVOY_COSTS['man'] : 0) + $stones * MCC_CONVOY_COSTS['stones']
        + ($plan['decoy'] ? MCC_CONVOY_COSTS['decoy'] : 0) + ($plan['insured'] ? MCC_CONVOY_COSTS['insured'] : 0);
}

/** What one of the crew gets at the end: ['sale', 'cover', 'extra' => what was paid or earned on the way, 'vault', 'home' => all of it, 'won' => over what they put in and paid]. */
function convoy_wage(int $put, int $costs, int $margin, int $kept, int $late, float $cash, bool $insured, bool $gang): array
{
    $sale = intdiv($put * max(80, 100 + $margin - intdiv($late, MCC_CONVOY_LATE)) * $kept, 10000);
    $cover = $insured ? intdiv($put * (100 - $kept) * MCC_CONVOY_COVER, 10000) : 0;
    $extra = (int)round($put * max(-12.0, min(5.0, $cash)) / 100);
    $home = max(0, $sale + $cover + $extra);
    $won = $home - $put - $costs;
    $vault = $gang && $won > 0 ? intdiv($won * MCC_CONVOY_VAULT, 100) : 0;
    return ['sale' => $sale, 'cover' => $cover, 'extra' => $extra, 'vault' => $vault, 'home' => $home - $vault, 'won' => $won - $vault];
}

/** What each of a party gets for so many percent of a load. $levels: theirs. $puts: what players had put in it, or [] for a haulier's. $cap: the highest level among those players. */
function convoy_loot(array $levels, int $pct, array $puts, int $cap, bool $again): array
{
    $split = MCC_CONVOY_SPLIT[max(1, min(MCC_CONVOY_PARTY, count($levels)))];
    $out = array_map(fn (int $lv): int => (int)floor(convoy_haul($cap > 0 ? min($lv, $cap) : $lv) * $split / 100 * $pct / 100 * ($again ? 0.5 : 1)), $levels);
    if ($puts) {
        $pool = intdiv(array_sum($puts) * $pct * MCC_CONVOY_POOL, 10000);
        $all = array_sum($out);
        if ($all > $pool) {
            $out = array_map(fn (int $n): int => (int)floor($n * $pool / $all), $out);
        }
    }
    return $out;
}

// ---------------------------------------------------------------- the plan

/** Put the load in the lorries that are to carry it, by what they hold: percent, a hundred in all. */
function convoy_stow(array $cars): array
{
    $full = array_keys(array_filter($cars, fn (array $c): bool => $c['load'] > 0));
    $room = array_sum(array_map(fn (int $i): int => MCC_CONVOY_SORTS[$cars[$i]['sort']][1], $full));
    $left = 100;
    foreach ($full as $k => $i) {
        $cars[$i]['load'] = $k === count($full) - 1 ? $left : intdiv(100 * MCC_CONVOY_SORTS[$cars[$i]['sort']][1], $room);
        $left -= $cars[$i]['load'];
    }
    return $cars;
}

/** How many people's shares those lorries hold. */
function convoy_room_for(array $cars): int
{
    return min(MCC_CONVOY_CREW, array_sum(array_map(fn (array $c): int => $c['load'] > 0 ? MCC_CONVOY_SORTS[$c['sort']][1] : 0, $cars)));
}

/** Whether a plan can be driven: null, or why not. */
function convoy_plan_wrong(int $from, int $to, array $plan): ?string
{
    $o = $plan['orders'];
    return match (true) {
        !isset(MCC_CONVOY_TOWNS[$from], MCC_CONVOY_TOWNS[$to]) || $from === $to => 'Say where it is going.',
        !in_array($plan['way'], convoy_ways($from, $to), true) => 'No road goes that way.',
        $plan['decoy'] && (!in_array($plan['decoy'], convoy_ways($from, $to), true) || $plan['decoy'] === $plan['way']) => 'The empty one has to take another road, or it is only company.',
        count($plan['cars']) < 1 || count($plan['cars']) > 3 => 'One lorry at least, and three at most.',
        count(array_unique(array_column($plan['cars'], 'lorry'))) < count($plan['cars']) => 'The same lorry cannot be in two places in the line.',
        count(array_unique(array_column($plan['cars'], 'driver'))) < count($plan['cars']) => 'Nobody can drive two lorries.',
        !array_filter($plan['cars'], fn (array $c): bool => $c['load'] > 0) => 'Stones in every lorry. Very safe, and nobody will pay for them.',
        !isset(MCC_CONVOY_STOPS[$o['stop'] ?? ''], MCC_CONVOY_LOOKS[$o['look'] ?? ''], MCC_CONVOY_TAKES[$o['take'] ?? ''], MCC_CONVOY_ORDERS['law'][1][$o['law'] ?? ''], MCC_CONVOY_ORDERS['strangers'][1][$o['strangers'] ?? ''], MCC_CONVOY_ORDERS['trouble'][1][$o['trouble'] ?? ''])
            || !in_array($o['lie'] ?? 0, [1, 2, 3], true) => 'Those orders do not make sense.',
        default => null,
    };
}

/** Seconds a column needs for a stretch. It goes as fast as the slowest of them. */
function convoy_seconds(string $road, array $cars): int
{
    $slow = max(array_map(fn (array $c): int => convoy_words()['tempers'][$c['temper']][5] + MCC_CONVOY_SORTS[$c['sort']][3], $cars));
    return (int)round(MCC_CONVOY_ROADS[$road]['min'] * 60 * (100 + $slow) / 100);
}

/** The lorries as a hold-up needs them. */
function convoy_line_up(array $cars): array
{
    return array_map(fn (array $c): array => ['load' => $c['load'], 'man' => $c['man'], 'road' => $c['road'] + intdiv(convoy_words()['tempers'][$c['temper']][6], 5), 'nerve' => $c['nerve'], 'heavy' => $c['sort'] === 'heavy' ? 1 : 0], $cars);
}

// ---------------------------------------------------------------- the way

/** Nothing has happened yet. */
function convoy_fresh(): array
{
    return ['warn' => 0, 'nerve' => 0, 'leak' => 0, 'cash' => 0.0, 'late' => 0, 'used' => []];
}

/** Whether something happens on a stretch, and what: null, or ['key', 'v' => which of the two it is, 'tell', 'part' => where, per thousand of the stretch, 'car']. $train: whether the Night Mail is about. */
function convoy_happens(string $road, array $luck, array $cars, bool $train): ?array
{
    if (random_int(1, 100) > MCC_CONVOY_HAPPENS) {
        return null;
    }
    $can = [];
    foreach (convoy_happenings() as $key => $h) {
        if (in_array($key, $luck['used'], true) || ($h['on'] && !in_array($road, $h['on'], true)) || ($key === 'boil' && $road === 'moor' && !in_array('heavy', array_column($cars, 'sort'), true))) {
            continue;
        }
        array_push($can, ...array_fill(0, in_array($key, ['tide', 'gates', 'bette'], true) ? 5 : ($h['on'] ? 2 : 1), $key));
    }
    if (!$can) {
        return null;
    }
    $key = $can[random_int(0, count($can) - 1)];
    $car = array_rand($cars);
    $bad = $cars[$car]['temper'] === 'lucky' ? 35 : 50;
    $v = $key === 'gates' ? ($train ? 'a' : 'b') : (random_int(1, 100) <= $bad ? 'b' : 'a');
    return ['key' => $key, 'v' => $v, 'tell' => random_int(0, count(convoy_happenings()[$key][$v]['tell']) - 1), 'part' => random_int(0, 1) ? random_int(180, 340) : random_int(660, 840), 'car' => $car];
}

/** What comes of it. Changes the lorries and the luck, and gives back [words, minutes, percent of the load that went]. */
function convoy_choose(array &$cars, array &$luck, array $ev, string $way): array
{
    $h = convoy_happenings()[$ev['key']];
    $way = isset($h['ways'][$way]) ? $way : (string)array_key_first($h['ways']);
    [$words, $does] = $h[$ev['v']][$way];
    $before = array_sum(array_column($cars, 'load'));
    foreach ($cars as $i => $c) {
        $cars[$i]['load'] -= (int)round($c['load'] * ($does['loss'] ?? 0) / 100);
    }
    $cars[$ev['car']]['wear'] = ($cars[$ev['car']]['wear'] ?? 0) + ($does['wear'] ?? 0);
    $luck['warn'] = max($luck['warn'], $does['warn'] ?? 0);
    $luck['leak'] = max($luck['leak'], $does['leak'] ?? 0);
    $luck['nerve'] = max(-2, min(2, $luck['nerve'] + ($does['nerve'] ?? 0)));
    $luck['cash'] += (float)($does['cash'] ?? 0);
    $luck['late'] += $does['late'] ?? 0;
    $luck['used'][] = $ev['key'];
    return [$words, (int)($does['late'] ?? 0), $before - array_sum(array_column($cars, 'load'))];
}

/** After a hold-up: what each lorry still has, and what it did to it. What a party had to drop is put back. */
function convoy_after(array &$cars, array $s): int
{
    $haul = convoy_haul_of($s);
    $back = $s['bag'] - $haul;
    foreach ($cars as $i => $c) {
        $cars[$i] = ['load' => $s['cars'][$i]['load'] + $back, 'man' => $s['cars'][$i]['man'], 'wear' => ($c['wear'] ?? 0) + ($s['broke'] === $i ? 20 : 0) + ($s['cars'][$i]['st'] === 'taken' ? 25 : 0) + ($s['flat'] === $i ? 6 : 0)] + $c;
        $back = 0;
    }
    return $haul;
}

// ---------------------------------------------------------------- the characters who wait

/** Which watch a moment is in. They change at midnight, six, noon and six. */
function convoy_watch_of(int $now): int
{
    return intdiv($now + (int)date('Z', $now), 21600);
}

/** Who is out in a watch, and where: waiter => ['road', 'says' => two stretches of which it is one, 'heard' => whether people are talking about it]. $r: where the luck comes from. */
function convoy_out(int $watch, Closure $r): array
{
    $out = [];
    foreach (convoy_words()['waiters'] as $k => $w) {
        $roads = $w[1];
        $a = $r(0, count($roads) - 1);
        $b = ($a + $r(1, count($roads) - 1)) % count($roads);
        [$is, $heard, $turn] = [$r(1, 100) <= MCC_CONVOY_OUT, $r(1, 100) <= 65, $r(0, 1)];
        if ($is && ($w[2] === 'any' || in_array($watch % 4, [0, 3], true))) {
            $out[$k] = ['road' => $roads[$a], 'says' => $turn ? [$roads[$a], $roads[$b]] : [$roads[$b], $roads[$a]], 'heard' => $heard];
        }
    }
    return $out;
}

/** A character's plan for somebody. Whoever beat them last time finds them standing on the other side. $known: [met, beaten by, had something off] */
function convoy_waiter_plan(string $waiter, array $known): array
{
    $w = convoy_words()['waiters'][$waiter];
    $turn = ($known[1] ?? 0) % 2 === 1;
    return ['trick' => $w[3], 'post' => $turn ? ($w[4] === 'ahead' ? 'behind' : 'ahead') : $w[4], 'cut' => $w[5], 'read' => $w[6], 'end' => $w[7], 'nerve' => $w[8]];
}

/** How a haulier sends something out: ['way', 'cars', 'orders', ...] as a player's plan has it. $r: where the luck comes from. $wary: times this week it has been robbed by whoever is asking. */
function convoy_haulier_plan(string $haulier, int $from, int $to, Closure $r): array
{
    [, , $n, $never, $where, $man, $orders, $nerve, $road] = convoy_words()['hauliers'][$haulier];
    $ways = array_values(array_filter(convoy_ways($from, $to), fn (array $w): bool => !array_intersect($w, $never))) ?: convoy_ways($from, $to);
    $way = $ways[$haulier === 'holloway' ? 0 : ($haulier === 'perrin' ? $r(0, count($ways) - 1) : min(count($ways) - 1, [0, 0, 1][$r(0, 2)]))];
    $cars = [];
    $names = convoy_words()['lorries'];
    foreach (range(1, $n) as $i) {
        $full = match ($where) { 'even' => true, 'first' => $i === 1, 'last' => $i === $n, default => $i === intdiv($n + 1, 2) };
        $cars[$i] = ['lorry' => $i, 'driver' => $i, 'name' => $names[$r(0, count($names) - 1)], 'who' => convoy_words()['first'][$r(0, 29)] . ' ' . convoy_words()['last'][$r(0, 29)], 'sort' => $n === 1 ? 'heavy' : 'lorry', 'temper' => ['stone', 'proud', 'careful', 'talker'][$r(0, 3)],
            'load' => $full ? 1 : 0, 'man' => $man === $i ? 1 : 0, 'road' => $road, 'nerve' => $nerve, 'wear' => 0];
    }
    return ['way' => $way, 'decoy' => [], 'cars' => convoy_stow($cars), 'ahead' => $haulier === 'sedge' ? 1 : 0, 'insured' => 1, 'orders' => ['stop' => $orders[0], 'look' => $orders[1], 'take' => $orders[2], 'lie' => $n > 1 ? ($where === 'first' ? 2 : 1) : 1, 'law' => 'papers', 'strangers' => 'pass', 'trouble' => 'careful']];
}
