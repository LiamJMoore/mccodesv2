<?php
declare(strict_types=1);

/**
 * LMCodes: the Night Mail. One train goes up and down the country for ever, from city to city, and carries something worth
 * having. Where it is at any moment is worked out from the clock alone (rail_times), so nothing has to run to make it move.
 *
 * One crew takes the contract to guard it: a gang, or whoever comes. With nobody to do it the company sends a captain of its
 * own. Up to four bands can plan to rob the same train, each at another place on the line; with no players among them, a gang
 * of residents sometimes does. What happens on board is in RailRun.php, the drawings in RailArt.php, the words in engine/rail/.
 *
 *   BEFORE IT LEAVES   The guards say where the men, the cargo, the armoured lock and the lie go. The robbers scout, which
 *                      is partly wrong and says how often, and choose the place, the way, and their orders.
 *   ON THE LINE        Each robbery is played a minute at a time, both sides choosing at once, MCC_RAIL_THINK seconds each.
 *                      Whoever does not choose is played by their standing orders, so nobody has to be there at all.
 *   AFTERWARDS         A band that was heard is chased (Chase.php). Gold and paintings are hot, and go to the fence and the
 *                      wall at home with everything else (Score.php). The guards are paid for what arrived.
 *
 * MONEY. Everything is a share of rail_haul(): MCC_RAIL_HAUL percent of an ordinary day at the player's own level. One train in
 * MCC_RAIL_REST, on either side, and it takes a good part of the brave or energy an evening of crime would have had. Measured by
 * tools/dev/rail_odds.php, which plays thousands: see the figures at its foot, and in tools/dev/income.php.
 *
 * TWO ACCOUNTS, ONE PERSON. Guarding a train so that a friend can rob it gains nothing, and that tool proves it:
 *   - the guards put down a bond, and lose as much of it as is taken, and as much of the fee;
 *   - robbers can never take more between them than those guards lose by it (rail_pool), nor more each than at the captain's level;
 *   - the same leader against the same captain within a week is paid half;
 *   - people of one gang, or who share a device or an address (accounts_shared), cannot be on opposite sides at all.
 *
 * Each change takes the train's row first, then its bands, then players by number. For other parts of the game:
 *     rail_now()                    the train on the line or at the platform: see rail_times()
 *     rail_story($band)             the public account of a robbery that is over, line by line
 */
const MCC_RAIL_EPOCH = 1767225600;                   // 1 January 2026
const MCC_RAIL_SLOT = 7200;                          // a train every two hours
const MCC_RAIL_LOADING = 2100;                       // at the platform first...
const MCC_RAIL_RUN = 4800;                           // ...and then on the way
const MCC_RAIL_WATER = 180;                          // of which it stands at the water stop for this long
const MCC_RAIL_FRACTIONS = [20, 40, 61, 82];         // percent of the way: where the four places are
const MCC_RAIL_AHEAD = 6;                            // trains on the board, this one counted
const MCC_RAIL_LEVEL = 5;
const MCC_RAIL_CREW = 4;
const MCC_RAIL_THINK = 45;                           // seconds for a minute aboard, and the first of them that belong to whoever leads
const MCC_RAIL_LEAD = 20;
const MCC_RAIL_PACE = 25;                            // when neither side has anybody there
const MCC_RAIL_SHUT = 60;                            // seconds before the train comes when a robbery can no longer be changed
const MCC_RAIL_REST = 72000;                         // twenty hours from one train to the next, on either side
const MCC_RAIL_HAUL = 15;                            // percent of an ordinary day: all of the cargo, for one robber alone
const MCC_RAIL_SPLIT = [1 => 100, 70, 55, 45];       // percent of that each, for more
const MCC_RAIL_WORTH = ['wages' => 90, 'bullion' => 115, 'painting' => 110, 'prisoner' => 95];        // hot goods are worth more, and wait for it
const MCC_RAIL_FEE = 40;                             // percent of the haul: the guards' fee...
const MCC_RAIL_BOND = 75;                            // ...what they put down...
const MCC_RAIL_BONUS = [15, 9];                      // ...and what comes on top for beating off residents, and players. The second is what the first is worth on average, so a friend who comes to be beaten off is worth nothing
const MCC_RAIL_LOSE = ['clean' => 0, 'scrape' => 20, 'caught' => 60, 'slow' => 15, 'half' => 50];      // percent of the bags lost on the way home
const MCC_RAIL_BRAVE = 30;                           // percent of the bar: planning a robbery
const MCC_RAIL_ENERGY = 20;                          // taking a contract
const MCC_RAIL_LOOK = 6;                             // each look round
const MCC_RAIL_PORTER = 2;                           // percent of the haul, for the porter
const MCC_RAIL_RESIDENTS = [65, 25];                 // percent of trains residents go for: guarded by players, and by the company
const MCC_RAIL_WALL = 432000;                        // five days on the wall of the station, once you have been named
const MCC_RAIL_KNOWN = 5;                            // trains brought in, or robbed, until the railway does you a favour

const MCC_RAIL_AGAIN = 300;                          // seconds until a train whose books would not close is tried again

/** What a scout can do: name, what it tells, right this often in a hundred, only before it leaves. */
const MCC_RAIL_LOOKS = [
    'yard' => ['Watch the loading', 'Which carriage the heavy thing went into', 60, true],
    'canteen' => ['Eat with the guards', 'The two places with most men, and how many', 80, true],
    'box' => ['Sit with the signalman', 'One thing the guards have brought, and whether there is a man on the footplate', 90, false],
    'porter' => ['Pay the porter', 'Two carriages it is not in', 85, false],
];

function rail_words(): array
{
    static $w = null;
    return $w ??= require dirname(__DIR__) . '/rail/words.php';
}

/** Numbers that stay the same for a label but cannot be worked out by a player who has read this file. */
function rail_random(string $label): Closure
{
    global $_CONFIG;
    return art_random((int)hexdec(substr(hash_hmac('sha256', 'rail|' . $label, (string)($_CONFIG['code'] ?? '')), 0, 7)));
}

// ---------------------------------------------------------------- the timetable

/** The cities in the order the line reaches them: id => name. */
function rail_cities(): array
{
    return once('rail_cities', function (): array {
        global $db;
        return array_column($db->all('SELECT `cityid`, `cityname` FROM `cities` ORDER BY `cityminlevel`, `cityid` LIMIT 100'), 'cityname', 'cityid');
    });
}

/** The number of the train that belongs to a moment: at the platform or on its way. */
function rail_slot(?int $now = null): int
{
    return max(1, intdiv(($now ?? time()) - MCC_RAIL_EPOCH, MCC_RAIL_SLOT));
}

/**
 * One train: ['n', 'from', 'to' => cities, 'loads', 'dep', 'arr' => moments, 'cargo', 'what' => in words, 'captain' => the company's,
 * 'spots' => place => ['at' => moment, 'part' => how much of the way, 0 to 1, 'name']], the places in the order it comes to them.
 */
function rail_times(int $n): array
{
    static $kept = [];
    if (isset($kept[$n])) {
        return $kept[$n];
    }
    $ids = array_keys(rail_cities());
    $last = count($ids) - 1;
    $leg = $last < 1 ? 0 : $n % (2 * $last);
    $back = $leg >= $last;
    $i = $back ? 2 * $last - 1 - $leg : $leg;                  // which stretch of line, counted from the first city
    $loads = MCC_RAIL_EPOCH + $n * MCC_RAIL_SLOT;
    $dep = $loads + MCC_RAIL_LOADING;
    $w = rail_words();
    $r = art_random($i * 131 + 17);                            // what is where on a stretch of line is no secret, and never moves
    $order = array_keys(MCC_RAIL_PLACES);
    for ($k = 3; $k > 0; $k--) {
        $j = $r(0, $k);
        [$order[$k], $order[$j]] = [$order[$j], $order[$k]];
    }
    $names = ['junction' => 'junctions', 'bridge' => 'bridges', 'tunnel' => 'tunnels', 'water' => 'waters'];
    $spots = [];
    $rolling = MCC_RAIL_RUN - MCC_RAIL_WATER;
    foreach ($back ? array_reverse($order) : $order as $k => $place) {
        $part = ($back ? 100 - MCC_RAIL_FRACTIONS[3 - $k] : MCC_RAIL_FRACTIONS[$k]) / 100;
        $spots[$place] = ['at' => $dep + (int)round($part * $rolling), 'part' => $part, 'name' => $w[$names[$place]][($i * 3 + strlen($place)) % count($w[$names[$place]])]];
    }
    foreach ($spots as $place => $s) {
        $spots[$place]['at'] += $s['part'] > $spots['water']['part'] ? MCC_RAIL_WATER : 0;
    }
    $r = rail_random("cargo|{$n}");
    $roll = $r(1, 100);
    $cargo = $roll <= 34 ? 'wages' : ($roll <= 58 ? 'bullion' : ($roll <= 80 ? 'painting' : 'prisoner'));
    $what = $w['cargo'][$cargo][1];
    return $kept[$n] = ['n' => $n, 'from' => $ids ? $ids[$back ? $i + 1 : $i] ?? $ids[0] : 0, 'to' => $ids ? $ids[$back ? $i : $i + 1] ?? $ids[0] : 0, 'loads' => $loads, 'dep' => $dep, 'arr' => $dep + MCC_RAIL_RUN,
        'cargo' => $cargo, 'what' => $what[$r(0, count($what) - 1)], 'captain' => $r(0, count($w['captains']) - 1), 'spots' => $spots];
}

function rail_now(?int $now = null): array
{
    return rail_times(rail_slot($now));
}

/** "the 22:35 to Vesper". */
function rail_name(array $t): string
{
    return 'the ' . date('H:i', $t['dep']) . ' to ' . (rail_cities()[$t['to']] ?? 'nowhere');
}

/** How much of the way a train has gone at a moment, 0 to 1, if nobody has stopped it. $late: seconds it has been held up so far. */
function rail_part(array $t, int $now, int $late = 0): float
{
    $gone = $now - $late - $t['dep'];
    $rolling = MCC_RAIL_RUN - MCC_RAIL_WATER;
    $water = $t['spots']['water']['part'] * $rolling;
    $gone = $gone <= $water ? $gone : max($water, $gone - MCC_RAIL_WATER);
    return max(0.0, min(1.0, $gone / $rolling));
}

// ---------------------------------------------------------------- the money

/** All of the cargo, to one robber of a level, before it is anything in particular. */
function rail_haul(int $level): int
{
    return (int)round(ordinary_day($level) * MCC_RAIL_HAUL / 1000) * 10;
}

function rail_fee(int $level): int
{
    return intdiv(rail_haul($level) * MCC_RAIL_FEE, 100);
}

function rail_bond(int $level): int
{
    return intdiv(rail_haul($level) * MCC_RAIL_BOND, 100);
}

/**
 * What one robber takes home. $bag: percent of the cargo they got off the train, $lose: percent of that lost on the road, $spoilt
 * by powder, $n robbers, $cap: the captain's level if players guarded it, else 0, $again: whether these two have met this week.
 */
function rail_take(int $level, string $cargo, int $bag, int $lose, int $spoilt, int $n, int $cap, bool $again): int
{
    $level = $cap > 0 ? min($level, $cap) : $level;
    return (int)floor(rail_haul($level) * MCC_RAIL_WORTH[$cargo] / 100 * MCC_RAIL_SPLIT[max(1, min(MCC_RAIL_CREW, $n))] / 100 * $bag / 100 * (100 - $lose) / 100 * (100 - $spoilt) / 100 * ($again ? 0.5 : 1));
}

/**
 * What robbers can take between them off a train that players guard: what those guards lose by it, and not a coin more.
 * That is why nobody gains by being on both sides. $guards: their levels.
 */
function rail_pool(array $guards, int $bag): int
{
    return intdiv(array_sum(array_map(fn (int $lv): int => rail_bond($lv) + rail_fee($lv), $guards)) * $bag, 100);
}

/** What one guard is paid when it comes in: ['fee', 'bond' => what comes back, 'bonus']. $kept: percent of the cargo that arrived. $rival: the level of the best robber who was beaten off, 0 for nobody, -1 for residents. */
function rail_wage(int $level, int $bond, int $kept, int $rival): array
{
    return ['fee' => intdiv(rail_fee($level) * $kept, 100), 'bond' => intdiv($bond * $kept, 100), 'bonus' => $rival === 0 || $kept < 80 ? 0 : intdiv(rail_haul($rival < 0 ? $level : min($level, $rival)) * MCC_RAIL_BONUS[$rival < 0 ? 0 : 1], 100)];
}

// ---------------------------------------------------------------- plans the computer makes

/** What the company's captain does with a train. The same every time it is asked. */
function rail_company_plan(int $n, ?int $captain = null): array
{
    [, , $c] = rail_words()['captains'][$captain ?? rail_times($n)['captain']];
    $r = rail_random("plan|{$n}");
    $strong = $r(1, 5);
    $other = function (int $not) use ($r): int {
        $x = $r(1, 4);
        return $x >= $not ? $x + 1 : $x;
    };
    $real = isset($c['back']) && $r(1, 100) <= $c['back'] ? 5 : ($r(1, 100) <= $c['strong'] ? $strong : $other($strong));
    $story = $r(1, 100) <= $c['story'] ? $strong : $r(1, 5);
    $kit = $c['kit'];
    if ($kit[0] === 'any') {
        $all = array_keys(MCC_RAIL_WARES);
        $a = $r(0, 4);
        $kit = [$all[$a], $all[($a + $r(1, 4)) % 5]];
    }
    $men = ['e' => 0, 'r' => 0, 1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
    $near = $real === 1 ? 2 : ($real === 5 ? 4 : $real + ($r(0, 1) ? 1 : -1));
    $first = match ($c['men']) {
        'sit' => [$real, $real, $real, $near, 'r'],
        'show' => [$strong, $strong, $strong, $real, 'e'],
        'high' => ['r', 'r', 'e', $real, $real],
        'back' => [5, 5, 5, 4, 4],
        'spread' => [$real, 1, 2, 3, 4, 5],
        default => [$real],
    };
    foreach ($first as $p) {
        $men[$p] = min(3, $men[$p] + 1);
    }
    for ($i = array_sum($men); $i < rail_men($kit);) {
        $p = array_keys($men)[$r(0, 6)];
        if ($men[$p] < 3) {
            $men[$p]++;
            $i++;
        }
    }
    return ['men' => $men, 'real' => $real, 'strong' => $strong, 'story' => $story, 'kit' => $kit, 'alarm' => $c['alarm'] === 'any' ? array_keys(MCC_RAIL_ALARMS)[$r(0, 3)] : $c['alarm'], 'look' => $r(1, 5)];
}

/** Where a player starts from when they take a contract: right, and dull. */
function rail_first_plan(): array
{
    return ['men' => ['e' => 1, 'r' => 1, 1 => 1, 2 => 1, 3 => 0, 4 => 2, 5 => 0], 'real' => 4, 'strong' => 4, 'story' => 4, 'kit' => ['tele', 'wire'], 'alarm' => 'gather', 'look' => 1];
}

/** Whether residents go for a train, if no player does: null, or ['crew' => who, 'place', 'how']. The same every time it is asked, and nobody can work it out. */
function rail_fate(int $n, bool $guarded): ?array
{
    $r = rail_random("fate|{$n}");
    if ($r(1, 100) > MCC_RAIL_RESIDENTS[$guarded ? 0 : 1]) {
        return null;
    }
    $crew = $r(0, count(rail_words()['crews']) - 1);
    $c = rail_words()['crews'][$crew][2];
    $how = $c['hows'][$r(0, count($c['hows']) - 1)];
    $places = MCC_RAIL_HOWS[$how][1];
    return ['crew' => $crew, 'place' => $places[$r(0, count($places) - 1)], 'how' => $how];
}

/** The plan of a residents' crew: they go and look first, like anybody else, and are told as much and as little. */
function rail_residents_plan(int $n, array $fate, array $guards): array
{
    $r = rail_random("crew|{$n}");
    $c = rail_words()['crews'][$fate['crew']][2];
    $cargo = rail_times($n)['cargo'];
    $first = rail_look('yard', $guards, $cargo, $r)['car'];
    $not = rail_look('porter', $guards, $cargo, $r)['not'];
    $aims = in_array($first, $not, true) ? array_values(array_diff([$guards['strong'], 1, 2, 3, 4, 5], $not)) : [$first, $guards['strong']];
    $aims = array_slice(array_values(array_unique($aims)), 0, 2);
    $ladder = in_array('ladder', $c['kit'], true);
    $door = $fate['place'] === 'bridge' && !$ladder ? ($aims[0] <= 3 ? 1 : 5) : max(1, min(5, $aims[0] + [0, 0, 1, -1][$r(0, 3)]));
    return ['place' => $fate['place'], 'how' => $fate['how'], 'door' => $door, 'kit' => $c['kit'], 'aims' => $aims, 'style' => $c['style'], 'spare' => $r(1, 2)];
}

/** One look round. $r: where its luck comes from. What it says, and nothing about whether it is right. */
function rail_look(string $what, array $guards, string $cargo, Closure $r): array
{
    $odds = MCC_RAIL_LOOKS[$what][2] + ($what === 'yard' && $cargo === 'bullion' ? 20 : 0);       // gold makes a floor creak
    $right = fn (): bool => $r(1, 100) <= $odds;
    if ($what === 'yard') {
        $wrong = $guards['story'] !== $guards['real'] ? $guards['story'] : ($guards['real'] + $r(0, 3)) % 5 + 1;
        return ['car' => $right() ? $guards['real'] : $wrong];
    }
    if ($what === 'canteen') {
        $men = $guards['men'];
        arsort($men);
        $posts = array_keys($men);
        $out = [];
        foreach ([0, 1] as $i) {
            $p = $right() ? $posts[$i] : $posts[$r(2, 6)];
            $out[(string)$p] = max(1, $men[$posts[$i]]);
        }
        return ['posts' => $out];
    }
    if ($what === 'box') {
        $kit = $guards['kit'] ?: ['none'];
        $all = array_keys(MCC_RAIL_WARES);
        return ['ware' => $right() ? $kit[$r(0, count($kit) - 1)] : $all[$r(0, 4)], 'engine' => ($guards['men']['e'] > 0) === $right()];
    }
    $cars = [1, 2, 3, 4, 5];
    $not = array_values(array_diff($cars, [$guards['real']]));
    $a = $r(0, 3);
    $b = ($a + $r(1, 3)) % 4;
    return ['not' => [$not[$a], $right() ? $not[$b] : $guards['real']]];
}

// ---------------------------------------------------------------- reading

/** @return array<string, int> what a player is to the railway */
function rail_me(int $userid, bool $lock = false): array
{
    global $db;
    return array_map('intval', $db->row('SELECT `train`, `free_at`, `safe`, `robbed`, `unseen`, `wall_until` FROM `v4_rail_players` WHERE `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$userid]) ?? ['train' => 0, 'free_at' => 0, 'safe' => 0, 'robbed' => 0, 'unseen' => 0, 'wall_until' => 0]);
}

/**
 * Trains with everything known about them, number => rail_times() and 'row' (null for a train nobody has touched), 'late', 'left',
 * 'plan' => what the guards do, 'guards' => userid => row, 'bands' => id => band. Three queries for any number of trains.
 */
function rail_trains(array $ns, bool $lock = false): array
{
    global $db;
    $out = [];
    if (!$ns) {
        return $out;
    }
    $in = implode(', ', array_fill(0, count($ns), '?'));
    $rows = array_column($db->all("SELECT * FROM `v4_rail_trains` WHERE `n` IN ({$in}) ORDER BY `n`" . ($lock ? ' FOR UPDATE' : ''), $ns), null, 'n');
    foreach ($ns as $n) {
        $r = $rows[$n] ?? null;
        $captain = (int)($r['captain'] ?? 0);
        $out[$n] = rail_times($n) + ['row' => $r, 'late' => (int)($r['late'] ?? 0), 'left' => (int)($r['left_aboard'] ?? 100), 'down' => (int)($r['down'] ?? 0), 'player' => $captain, 'gang' => (int)($r['gang'] ?? 0), 'share' => $r['share'] ?? 'none',
            'done' => ($r['state'] ?? 'open') === 'done', 'plan' => $captain > 0 ? rail_unpack($r['plan']) : rail_company_plan($n), 'word' => json_decode((string)($r['word'] ?? ''), true) ?: null, 'result' => rail_unpack($r['result'] ?? ''), 'guards' => [], 'bands' => []];
    }
    if (!$rows) {
        return $out;
    }
    foreach ($db->all("SELECT * FROM `v4_rail_bands` WHERE `train` IN ({$in}) AND `state` <> 'off' ORDER BY `starts`, `id`" . ($lock ? ' FOR UPDATE' : ''), $ns) as $b) {
        $out[(int)$b['train']]['bands'][(int)$b['id']] = rail_band_row($b);
    }
    foreach ($db->all("SELECT `c`.*, `u`.`username`, `u`.`gang` AS `gang_now`, `g`.`gangNAME` FROM `v4_rail_crew` AS `c` INNER JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang`
                       WHERE `c`.`train` IN ({$in}) ORDER BY `c`.`joined`, `c`.`userid`", $ns) as $c) {
        foreach (['train', 'userid', 'band', 'level', 'bond', 'there', 'gang_now', 'paid'] as $k) {
            $c[$k] = (int)$c[$k];
        }
        if ($c['side'] === 'g') {
            $out[$c['train']]['guards'][$c['userid']] = $c;
        } elseif (isset($out[$c['train']]['bands'][$c['band']])) {
            $out[$c['train']]['bands'][$c['band']]['crew'][$c['userid']] = $c;
        }
    }
    return array_map('rail_succeed', $out);
}

/**
 * A train as it stands when an account on it has been deleted: the next guard is captain, the next robber leads. With no guard left the
 * company has its train back, and with no robber left the band is nobody's (rail_nobody()). What is over stays as it was.
 */
function rail_succeed(array $t): array
{
    if (!$t['done'] && $t['player'] > 0 && !isset($t['guards'][$t['player']])) {
        $t['player'] = (int)array_key_first($t['guards']);
        if ($t['player'] === 0) {
            $t = ['gang' => 0, 'share' => 'none', 'word' => null, 'plan' => rail_company_plan($t['n'])] + $t;
        }
    }
    foreach ($t['bands'] as $id => $b) {
        if ($b['leader'] > 0 && !isset($b['crew'][$b['leader']]) && $b['crew'] && $b['state'] !== 'done') {
            $t['bands'][$id]['leader'] = (int)array_key_first(array_filter($b['crew'], fn (array $c): bool => $c['there'] === 1) ?: $b['crew']);
        }
    }
    return $t;
}

/** Whether a band of players has nobody left in it: every one of them has been deleted, or was not there when it came by. */
function rail_nobody(array $b): bool
{
    return $b['leader'] > 0 && !array_filter($b['crew'], fn (array $c): bool => $c['there'] === 1);
}

/** Write down what rail_succeed() found, with the train held, and give back the place of a band that is nobody's. */
function rail_settle(array $t): array
{
    global $db;
    if ($t['done']) {
        return $t;
    }
    if ($t['player'] !== (int)$t['row']['captain']) {
        $db->exec('UPDATE `v4_rail_trains` SET `captain` = ?, `gang` = ?, `share` = ?, `plan` = ?, `word` = IF(? = 0, \'\', `word`) WHERE `n` = ?', [$t['player'], $t['gang'], $t['share'], $t['player'] > 0 ? json_encode($t['plan']) : '', $t['player'], $t['n']]);
        $t['row']['captain'] = $t['player'];
        if ($t['player'] > 0) {
            event_add($t['player'], 'Your captain is gone. ' . e(ucfirst(rail_name($t))) . " is yours now. <a href='train.php?n={$t['n']}'>The orders</a>");
        }
    }
    foreach ($t['bands'] as $id => $b) {
        if ($b['leader'] > 0 && $b['state'] === 'plan' && !$b['crew']) {
            $db->exec("UPDATE `v4_rail_bands` SET `state` = 'off', `spot` = NULL, `ended` = ? WHERE `id` = ?", [time(), $id]);
            unset($t['bands'][$id]);
        } elseif ($b['leader'] > 0 && $b['state'] !== 'done' && $b['crew']) {
            $db->exec('UPDATE `v4_rail_bands` SET `leader` = ? WHERE `id` = ? AND `leader` <> ?', [$b['leader'], $id, $b['leader']]);
        }
    }
    return $t;
}

function rail_unpack(?string $json): array
{
    return json_decode((string)$json, true) ?: [];
}

function rail_band_row(array $b): array
{
    foreach (['id', 'train', 'leader', 'gang', 'starts', 'due', 'since', 'r_miss', 'g_miss', 'chase', 'lose', 'named', 'ended'] as $k) {
        $b[$k] = (int)$b[$k];
    }
    foreach (['plan', 'looks', 'run', 'result'] as $k) {
        $b[$k] = rail_unpack($b[$k]);
    }
    return $b + ['crew' => []];
}

/** What to call whoever guards a train, as HTML. */
function rail_guards_name(array $t): string
{
    if ($t['player'] === 0) {
        return e(rail_words()['captains'][$t['captain']][0]) . ', for the company';
    }
    $c = $t['guards'][$t['player']] ?? null;
    $n = count($t['guards']) - 1;
    return $c === null ? 'Somebody' : "<a href='viewuser.php?u={$t['player']}'>" . e($c['username']) . '</a>' . ($n > 0 ? " and {$n} other" . ($n === 1 ? '' : 's') : '') . ($t['gang'] > 0 && $t['gang'] === $c['gang_now'] && (string)$c['gangNAME'] !== '' ? ', ' . $c['gangNAME'] : '');
}

/** What to call a band in public, plain text: only those who were named, and residents, who always sign their work. */
function rail_band_name(array $b): string
{
    if ($b['leader'] === 0) {
        return $b['name'];
    }
    $n = count($b['crew']) - 1;
    return $b['named'] ? ($b['crew'][$b['leader']]['username'] ?? 'Somebody') . ($n > 0 ? " and {$n} other" . ($n === 1 ? '' : 's') : '') : 'Persons unknown';
}

/** The public account of a robbery that is over: lines of plain text, for a replay or a paper. */
function rail_story(int $band): array
{
    global $db;
    $b = $db->row("SELECT `run` FROM `v4_rail_bands` WHERE `id` = ? AND `state` = 'done'", [$band]);
    return $b === null ? [] : array_values(array_filter(array_column(rail_unpack($b['run'])['log'] ?? [], 'p')));
}

// ---------------------------------------------------------------- changing. Each of these returns null when it was done, or a plain sentence saying why not.

/** Do $work on a train with its row held, making the row if there is none. */
function rail_locked(int $n, callable $work): ?string
{
    global $db;
    $why = null;
    $db->attempt(function () use ($db, $n, $work, &$why): bool {
        $db->exec("INSERT INTO `v4_rail_trains` (`n`, `plan`, `result`) VALUES (?, '', '') ON DUPLICATE KEY UPDATE `n` = `n`", [$n]);
        $db->value('SELECT 1 FROM `v4_rail_trains` WHERE `n` = ? FOR UPDATE', [$n]);
        $why = $work(rail_settle(rail_trains([$n], true)[$n]));
        return $why === null;
    });
    return $why;
}

/** Tell the pages that are watching, and book the next thing that has to happen. */
function rail_touch(int $due = 0): void
{
    global $db, $set;
    $db->exec("UPDATE `settings` SET `conf_value` = `conf_value` + 1 WHERE `conf_name` = 'engine_rail_rev'");
    if ($due > 0) {
        $db->exec("UPDATE `settings` SET `conf_value` = LEAST(CAST(`conf_value` AS UNSIGNED), ?) WHERE `conf_name` = 'engine_rail_due'", [$due]);
        $set['engine_rail_due'] = min((int)($set['engine_rail_due'] ?? 0), $due);
    }
}

function rail_pay(int $userid, int $amount, string $note): bool
{
    $was = $GLOBALS['mcc_ledger_page'] ?? null;
    $GLOBALS['mcc_ledger_page'] = 'train.php';                 // whoever's page it was that found it due
    $ok = heist_money($userid, $amount, $note);
    $GLOBALS['mcc_ledger_page'] = $was;
    return $ok;
}

/** Whether a player can take on anything to do with a train, with their row held: their row, or a sentence saying why not. */
function rail_fit(int $userid, string $side): array|string
{
    global $db;
    $u = $db->row('SELECT `userid`, `username`, `level`, `jail`, `hospital`, `gang`, `maxbrave`, `maxenergy`, `money` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
    if ($u === null || (int)$u['jail'] > 0 || (int)$u['hospital'] > 0 || $db->value('SELECT 1 FROM `v3_travel` WHERE `userid` = ?', [$userid]) !== null) {
        return 'You are in no state to catch a train.';
    }
    if ((int)$u['level'] < MCC_RAIL_LEVEL) {
        return 'Nobody on the railway will talk business with you before level ' . MCC_RAIL_LEVEL . '. You can watch.';
    }
    $db->exec('INSERT IGNORE INTO `v4_rail_players` (`userid`) VALUES (?)', [$userid]);
    $me = rail_me($userid, true);                              // as it is now: the train was read first, and an ordinary look would still see what was true then
    return match (true) {
        $me['train'] > 0 => 'You have a train already. One at a time.',
        $me['free_at'] > time() => 'You have had your train for today. You are fit for another ' . (date('Y-m-d', $me['free_at']) === date('Y-m-d') ? 'at ' : 'tomorrow, at ') . date('H:i', $me['free_at']) . '.',
        $side === 'g' && $me['wall_until'] > time() => 'Your face is on the wall in the station office, under the word WANTED. They will have forgotten by ' . date('l', $me['wall_until']) . '.',
        default => $u,
    };
}

/** Whether somebody may be on one side of a train, given who is on the other. */
function rail_sides(array $them, array $others): ?string
{
    foreach ($others as $o) {
        if ((int)$o['userid'] === (int)$them['userid']) {
            return 'You are on that train already.';
        }
        if ((int)$them['gang'] > 0 && (int)$them['gang'] === (int)$o['gang_now']) {
            return 'Somebody of yours has an interest in that train already. Pick another.';
        }
    }
    foreach ($others ? array_keys(accounts_shared([(int)$them['userid'], ...array_map(fn (array $o): int => (int)$o['userid'], $others)])) : [] as $pair) {
        if (in_array((string)$them['userid'], explode('-', $pair), true)) {
            return 'They look at the names, and shake their heads. Not that train. Another one, perhaps.';
        }
    }
    return null;
}

/** Everybody on the other side: for 'g' the robbers of every band, for 'r' the guards. */
function rail_others(array $t, string $side): array
{
    return $side === 'r' ? array_values($t['guards']) : array_merge([], ...array_map(fn (array $b): array => array_values($b['crew']), array_values($t['bands'])));
}

function rail_sign(array $u, int $n, string $side, int $band, int $bond): void
{
    global $db;
    $db->insert('v4_rail_crew', ['train' => $n, 'userid' => (int)$u['userid'], 'side' => $side, 'band' => $band, 'level' => (int)$u['level'], 'bond' => $bond, 'joined' => time()]);
    $db->exec('UPDATE `v4_rail_players` SET `train` = ? WHERE `userid` = ?', [$n, (int)$u['userid']]);
}

/** Take the contract, or join the crew that has it. $share: who else may come. */
function rail_guard(int $userid, int $n, string $share): ?string
{
    if ($n < rail_slot() || $n >= rail_slot() + MCC_RAIL_AHEAD || !in_array($share, ['none', 'gang', 'open'], true)) {
        return 'That train is not on the board.';
    }
    return rail_locked($n, function (array $t) use ($userid, $n, $share): ?string {
        global $db;
        if (time() >= $t['dep'] - MCC_RAIL_SHUT) {
            return 'The whistle has gone. It leaves without you.';
        }
        $joins = $t['player'] > 0;
        if ($joins && count($t['guards']) >= MCC_RAIL_CREW) {
            return 'They have everybody they need.';
        }
        $u = rail_fit($userid, 'g');
        if (is_string($u)) {
            return $u;
        }
        if ($joins && !($t['share'] === 'open' || ($t['share'] === 'gang' && $t['gang'] > 0 && $t['gang'] === (int)$u['gang']))) {
            return 'Somebody has that contract already, and is not asking for help.';
        }
        if (!$joins && $share === 'gang' && (int)$u['gang'] === 0) {
            return 'You have no gang to share it with.';
        }
        if (($why = rail_sides($u, rail_others($t, 'g'))) !== null) {
            return $why;
        }
        $bond = rail_bond((int)$u['level']);
        if (!bar_spend($userid, 'energy', max(1, intdiv((int)$u['maxenergy'] * MCC_RAIL_ENERGY, 100)))) {
            return 'You are too tired to sit up all night with a rifle.';
        }
        if (!rail_pay($userid, -$bond, 'bond, ' . rail_name($t))) {
            return 'The company wants a bond of ' . money_formatter($bond) . ' in its hand first. You get it back when the train comes in whole.';
        }
        rail_sign($u, $n, 'g', 0, $bond);
        if (!$joins) {
            $db->exec("UPDATE `v4_rail_trains` SET `captain` = ?, `gang` = ?, `share` = ?, `plan` = ? WHERE `n` = ?", [$userid, (int)$u['gang'], $share, json_encode(rail_first_plan()), $n]);
        } else {
            $plan = $t['plan'];                                 // one more pair of hands, put with the cargo until the captain says otherwise
            foreach ([$plan['real'], 'e', 'r', 1, 2, 3, 4, 5] as $p) {
                if ($plan['men'][$p] < 3) {
                    $plan['men'][$p]++;
                    break;
                }
            }
            $db->exec('UPDATE `v4_rail_trains` SET `plan` = ? WHERE `n` = ?', [json_encode($plan), $n]);
            event_add($t['player'], e($u['username']) . ' has joined your guard on ' . e(rail_name($t)) . ". <a href='train.php?n={$n}'>There is one more man to place</a>");
        }
        rail_touch($t['dep']);
        return null;
    });
}

/** Give a contract back while the train is still at the platform. The bond comes back whole; the company sends its own captain, with a plan of its own. */
function rail_guard_leave(int $userid, int $n): ?string
{
    return rail_locked($n, function (array $t) use ($userid, $n): ?string {
        global $db;
        $me = $t['guards'][$userid] ?? null;
        if ($me === null || time() >= $t['dep'] - MCC_RAIL_SHUT) {
            return $me === null ? 'You are not on that train.' : 'It is about to leave. You are on it now.';
        }
        $out = $userid === $t['player'] ? $t['guards'] : [$userid => $me];         // without its captain the crew goes home
        ksort($out);
        foreach ($out as $uid => $c) {
            rail_out($n, $uid);
            rail_pay($uid, $c['bond'], 'bond returned, ' . rail_name($t));
            if ($uid !== $userid) {
                event_add($uid, 'The contract for ' . e(rail_name($t)) . ' has been handed back. So has your bond.');
            }
        }
        if ($userid === $t['player']) {
            $db->exec("UPDATE `v4_rail_trains` SET `captain` = 0, `gang` = 0, `share` = 'none', `plan` = '', `word` = '' WHERE `n` = ?", [$n]);
        } else {
            $plan = $t['plan'];
            arsort($plan['men']);
            $plan['men'][array_key_first($plan['men'])]--;
            $db->exec('UPDATE `v4_rail_trains` SET `plan` = ? WHERE `n` = ?', [json_encode($plan), $n]);
        }
        rail_touch();
        return null;
    });
}

function rail_out(int $n, int $userid): void
{
    global $db;
    $db->exec('DELETE FROM `v4_rail_crew` WHERE `train` = ? AND `userid` = ?', [$n, $userid]);
    $db->exec('UPDATE `v4_rail_players` SET `train` = 0 WHERE `userid` = ? AND `train` = ?', [$userid, $n]);
}

/** The captain says who sits where. */
function rail_guard_plan(int $userid, int $n, array $plan): ?string
{
    return rail_locked($n, function (array $t) use ($userid, $n, $plan): ?string {
        global $db;
        if ($t['player'] !== $userid || time() >= $t['dep'] - MCC_RAIL_SHUT) {
            return $t['player'] !== $userid ? 'Only the captain decides that.' : 'The doors are shut. It goes as it is.';
        }
        if (($why = rail_plan_wrong($plan, count($t['guards']), rail_me($userid)['safe'] >= MCC_RAIL_KNOWN ? 3 : 2)) !== null) {
            return $why;
        }
        $db->exec('UPDATE `v4_rail_trains` SET `plan` = ? WHERE `n` = ?', [json_encode($plan), $n]);
        return null;
    });
}

/** Ask, once, what they are saying in the signal boxes: the place somebody has been seen looking at. Right two times in three. */
function rail_word(int $userid, int $n): ?string
{
    return rail_locked($n, function (array $t) use ($userid, $n): ?string {
        global $db;
        if ($t['player'] !== $userid || $t['word'] !== null || time() >= $t['dep'] - MCC_RAIL_SHUT) {
            return 'They have told you all they are going to.';
        }
        $bands = array_values($t['bands']);
        $place = $bands ? $bands[random_int(0, count($bands) - 1)]['place'] : (rail_fate($n, true)['place'] ?? '');
        if (random_int(1, 100) > 66) {
            $all = ['', ...array_keys(MCC_RAIL_PLACES)];
            $place = $all[random_int(0, 4)];
        }
        $db->exec('UPDATE `v4_rail_trains` SET `word` = ? WHERE `n` = ?', [json_encode(['place' => $place, 'at' => time()]), $n]);
        return null;
    });
}

// ---------------------------------------------------------------- the robbers

/** Plan to rob a train at one place on the line. $got gets the band's number. */
function rail_band(int $userid, int $n, string $place, string $how, string $share, ?int &$got = null): ?string
{
    if ($n < rail_slot() || $n >= rail_slot() + MCC_RAIL_AHEAD || !in_array($share, ['none', 'gang', 'open'], true)) {
        return 'That train is not on the board.';
    }
    $plan = ['place' => $place, 'how' => $how, 'door' => $place === 'bridge' ? 1 : 3, 'kit' => ['uniforms', 'torch'], 'aims' => [], 'style' => 'quiet', 'spare' => 1];
    if (($why = rail_band_wrong($plan)) !== null) {
        return $why;
    }
    return rail_locked($n, function (array $t) use ($userid, $n, $place, $share, $plan, &$got): ?string {
        global $db;
        $starts = $t['spots'][$place]['at'] + $t['late'];
        if (time() >= $starts - MCC_RAIL_SHUT || $t['done']) {
            return 'You would only see the lamp on the back of it.';
        }
        if (in_array($place, array_column($t['bands'], 'place'), true)) {
            return 'There are fresh cigarette ends at ' . $t['spots'][$place]['name'] . '. Somebody else is going to be there. Pick another place.';
        }
        if (array_filter($t['bands'], fn (array $b): bool => $b['state'] === 'run')) {
            return 'Somebody has stopped it already. Wait and see what they leave.';
        }
        $u = rail_fit($userid, 'r');
        if (is_string($u)) {
            return $u;
        }
        if ($share === 'gang' && (int)$u['gang'] === 0) {
            return 'You have no gang to share it with.';
        }
        if (($why = rail_sides($u, [...rail_others($t, 'r'), ...rail_others($t, 'g')])) !== null) {        // and one gang, or one household, waits at one place, not at all four
            return $why;
        }
        if (!bar_spend($userid, 'brave', max(1, intdiv((int)$u['maxbrave'] * MCC_RAIL_BRAVE, 100)))) {
            return 'It takes ' . max(1, intdiv((int)$u['maxbrave'] * MCC_RAIL_BRAVE, 100)) . ' brave even to think about it.';
        }
        $got = $db->insert('v4_rail_bands', ['train' => $n, 'spot' => $place, 'place' => $place, 'leader' => $userid, 'gang' => (int)$u['gang'], 'share' => $share, 'plan' => json_encode($plan), 'looks' => '{}', 'run' => '', 'result' => '', 'starts' => $starts]);
        rail_sign($u, $n, 'r', $got, 0);
        rail_touch($starts);
        return null;
    });
}

/** Do $work on the band this player is in, with the train held. $leads: only for whoever leads it. */
function rail_mine(int $userid, bool $leads, callable $work): ?string
{
    $n = rail_me($userid)['train'];
    return $n === 0 ? 'You have nothing planned.' : rail_locked($n, function (array $t) use ($userid, $leads, $work): ?string {
        foreach ($t['bands'] as $b) {
            if (isset($b['crew'][$userid])) {
                return match (true) {
                    $leads && $b['leader'] !== $userid => 'Only whoever leads decides that.',
                    $b['state'] !== 'plan' || time() >= $b['starts'] - MCC_RAIL_SHUT => 'It is too late for that. You can hear it coming.',
                    default => $work($t, $b),
                };
            }
        }
        return 'You have nothing planned.';
    });
}

function rail_band_join(int $userid, int $n, int $band): ?string
{
    return rail_locked($n, function (array $t) use ($userid, $n, $band): ?string {
        $b = $t['bands'][$band] ?? null;
        if ($b === null || $b['state'] !== 'plan' || time() >= $b['starts'] - MCC_RAIL_SHUT || $b['share'] === 'none') {
            return 'They have gone, or never wanted company.';
        }
        if (count($b['crew']) >= MCC_RAIL_CREW) {
            return 'They have everybody they need.';
        }
        $u = rail_fit($userid, 'r');
        if (is_string($u)) {
            return $u;
        }
        if ($b['share'] === 'gang' && ($b['gang'] === 0 || $b['gang'] !== (int)$u['gang'])) {
            return 'They have gone, or never wanted company.';
        }
        if (($why = rail_sides($u, rail_others($t, 'r'))) !== null) {
            return $why;
        }
        if (!bar_spend($userid, 'brave', max(1, intdiv((int)$u['maxbrave'] * MCC_RAIL_BRAVE, 100)))) {
            return 'It takes ' . max(1, intdiv((int)$u['maxbrave'] * MCC_RAIL_BRAVE, 100)) . ' brave even to think about it.';
        }
        rail_sign($u, $n, 'r', $band, 0);
        event_add($b['leader'], e($u['username']) . ' is in on ' . e(rail_name($t)) . ". <a href='train.php'>The plan</a>");
        rail_touch();
        return null;
    });
}

/** Go home while there is still time. Without its leader a band is no band. */
function rail_band_leave(int $userid): ?string
{
    return rail_mine($userid, false, function (array $t, array $b) use ($userid): ?string {
        global $db;
        $all = $b['leader'] === $userid;
        foreach ($all ? $b['crew'] : [$userid => 1] as $uid => $_) {
            rail_out($t['n'], $uid);
            if ($uid !== $userid) {
                event_add($uid, 'The job on ' . e(rail_name($t)) . ' has been called off.');
            }
        }
        if ($all) {
            $db->exec("UPDATE `v4_rail_bands` SET `state` = 'off', `spot` = NULL, `ended` = ? WHERE `id` = ?", [time(), $b['id']]);
        }
        rail_touch();
        return null;
    });
}

function rail_band_plan(int $userid, array $plan): ?string
{
    return rail_mine($userid, true, function (array $t, array $b) use ($plan): ?string {
        global $db;
        $plan = ['place' => $b['place']] + $plan;              // they are behind that rock already
        if (($why = rail_band_wrong($plan)) !== null) {
            return $why;
        }
        $db->exec('UPDATE `v4_rail_bands` SET `plan` = ? WHERE `id` = ?', [json_encode($plan), $b['id']]);
        return null;
    });
}

/** Go and look. What is seen is kept as it was seen: the guards can still change their minds until the whistle. */
function rail_scout(int $userid, string $what): ?string
{
    return rail_mine($userid, false, function (array $t, array $b) use ($userid, $what): ?string {
        global $db;
        if (!isset(MCC_RAIL_LOOKS[$what]) || isset($b['looks'][$what])) {
            return 'You have been there. They would remember you.';
        }
        if (count($b['looks']) >= (rail_me($b['leader'])['robbed'] >= MCC_RAIL_KNOWN ? 3 : 2)) {
            return 'Any more questions and somebody will ask you one.';
        }
        if (MCC_RAIL_LOOKS[$what][3] && time() >= $t['dep']) {
            return 'It has left. There is nothing there now but a man with a broom.';
        }
        $u = $db->row('SELECT `level`, `maxenergy`, `jail`, `hospital` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ((int)$u['jail'] > 0 || (int)$u['hospital'] > 0) {
            return 'You are in no state to go anywhere.';
        }
        if (!bar_spend($userid, 'energy', max(1, intdiv((int)$u['maxenergy'] * MCC_RAIL_LOOK, 100)))) {
            return 'You are too tired to look like somebody waiting for a train.';
        }
        $price = intdiv(rail_haul((int)$u['level']) * MCC_RAIL_PORTER, 100);
        if ($what === 'porter' && !rail_pay($userid, -$price, 'a word with a porter')) {
            return 'He looks at your hand, and there is nothing in it. He wants ' . money_formatter($price) . '.';
        }
        $b['looks'][$what] = rail_look($what, $t['plan'], $t['cargo'], random_int(...));
        $db->exec('UPDATE `v4_rail_bands` SET `looks` = ? WHERE `id` = ?', [json_encode($b['looks']), $b['id']]);
        return null;
    });
}

// ---------------------------------------------------------------- on the line

/** Say what to do in this minute. $beat is the one the player was looking at, $side 'r' or 'g'. */
function rail_do(int $userid, int $n, int $band, int $beat, string $key): ?string
{
    return rail_locked($n, function (array $t) use ($userid, $band, $beat, $key): ?string {
        global $db;
        $b = $t['bands'][$band] ?? null;
        if ($b === null || $b['state'] !== 'run' || $b['run']['beat'] !== $beat) {
            return 'That minute has gone.';
        }
        $side = isset($b['crew'][$userid]) && $b['crew'][$userid]['there'] ? 'r' : (isset($t['guards'][$userid]) ? 'g' : '');
        if ($side === '') {
            return 'You can only watch this one.';
        }
        if ($b["{$side}_move"] !== '') {
            return 'The word has been given for this minute.';
        }
        $leads = $userid === ($side === 'r' ? $b['leader'] : $t['player']);
        if (!$leads && $b["{$side}_miss"] === 0 && time() < $b['since'] + MCC_RAIL_LEAD) {
            return 'Give the one who leads a moment to say it.';
        }
        if (!isset(($side === 'r' ? rail_choices($b['run']) : rail_orders($b['run']))[$key])) {
            return 'There is no doing that from where you are.';
        }
        $b["{$side}_move"] = $key;
        $b["{$side}_miss"] = 0;
        $db->exec("UPDATE `v4_rail_bands` SET `{$side}_move` = ?, `{$side}_miss` = 0 WHERE `id` = ?", [$key, $band]);
        $now = time();
        if (($b['r_move'] !== '' || rail_absent($t, $b, 'r')) && ($b['g_move'] !== '' || rail_absent($t, $b, 'g'))) {
            rail_play($t, $b, $now);
        }
        rail_touch($b['due']);
        return null;
    });
}

/** Whether there is nobody on a side to wait for: the computer has it, or nobody has said anything for two minutes running. */
function rail_absent(array $t, array $b, string $side): bool
{
    return $side === 'r' ? $b['leader'] === 0 || rail_nobody($b) || $b['r_miss'] >= 2 : $t['player'] === 0 || $b['g_miss'] >= 2;
}

/** A band's moment has come. $at is when that was, which may be some time ago if nobody was looking. */
function rail_begin(array &$t, array &$b, int $at): void
{
    global $db, $set;
    $n = 5;                                                // a residents' crew
    if ($b['leader'] > 0 && !$b['crew']) {
        $n = 0;
    } elseif ($b['leader'] > 0) {
        $ids = array_keys($b['crew']);
        sort($ids);
        $in = implode(', ', array_fill(0, count($ids), '?'));
        $well = array_column($db->all("SELECT `u`.`userid` FROM `users` AS `u` LEFT JOIN `v3_travel` AS `t` ON `t`.`userid` = `u`.`userid` WHERE `u`.`userid` IN ({$in}) AND `u`.`jail` = 0 AND `u`.`hospital` = 0 AND `t`.`userid` IS NULL", $ids), 'userid');
        $well = array_map('intval', $well);
        foreach ($ids as $uid) {
            if (!in_array($uid, $well, true)) {
                $b['crew'][$uid]['there'] = 0;
                $db->exec('UPDATE `v4_rail_crew` SET `there` = 0 WHERE `train` = ? AND `userid` = ?', [$t['n'], $uid]);
                $db->exec('UPDATE `v4_rail_players` SET `train` = 0 WHERE `userid` = ? AND `train` = ?', [$uid, $t['n']]);
                event_add($uid, e(ucfirst(rail_name($t))) . ' came by, and you were not there.');
            }
        }
        $n = count($well) ? 3 + count($well) : 0;
    }
    if ($n === 0 || $t['left'] < 10) {
        $db->exec("UPDATE `v4_rail_bands` SET `state` = 'off', `spot` = NULL, `ended` = ? WHERE `id` = ?", [$at, $b['id']]);
        foreach ($b['crew'] as $uid => $c) {
            if ($c['there']) {
                rail_out($t['n'], $uid);
                event_add($uid, e(ucfirst(rail_name($t))) . ' came by with its doors open and nothing in it. Somebody had been there before you. It has cost you nothing but the walk.');
            }
        }
        unset($t['bands'][$b['id']]);
        $b['state'] = 'off';
        return;
    }
    $sky = weather_at($t['from'])['as'] ?? '';
    $b['run'] = rail_run($t['plan'], $b['plan'], ['cargo' => $t['cargo'], 'left' => $t['left'], 'hands' => $n, 'down' => $t['down'], 'fog' => in_array($sky, ['fog', 'snow', 'storm'], true)]);
    $b['state'] = 'run';
    $b['since'] = $at;
    $b['due'] = $at + MCC_RAIL_THINK;
    $b['starts'] = $at;
    foreach ($b['crew'] as $uid => $c) {
        if ($c['there']) {
            $db->exec('UPDATE `v4_rail_players` SET `free_at` = ? WHERE `userid` = ?', [$at + MCC_RAIL_REST, $uid]);
        }
    }
    if ($at > time() - 600) {                              // news, not history
        foreach (array_merge(array_keys(array_filter($b['crew'], fn (array $c): bool => $c['there'] === 1)), array_keys($t['guards'])) as $uid) {
            event_add($uid, e(ucfirst(rail_name($t))) . ' has stopped at ' . e($t['spots'][$b['place']]['name']) . (isset($b['crew'][$uid]) ? ", and you are on it. <a href='train.php'>Say what to do</a>" : ", and it should not have. <a href='train.php'>Give the orders</a>"));
        }
    }
    $set['engine_rail_now'] = ($at + 600) . '|' . ucfirst(rail_name($t)) . ' has been stopped at ' . $t['spots'][$b['place']]['name'];
    $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_rail_now'", [substr($set['engine_rail_now'], 0, 200)]);
    if ($b['leader'] > 0 || $t['player'] > 0) {
        wire_post('heist', 0, ucfirst(rail_name($t)) . ' has been stopped at ' . $t['spots'][$b['place']]['name'] . ', and nobody at the company knows why.', $t['to']);
    }
    rail_store($t, $b, $at);
}

/** Play one minute with what each side has said, or its standing orders, and book the next. $at: the moment it happens. */
function rail_play(array &$t, array &$b, int $at): void
{
    $s = $b['run'];
    if (rail_nobody($b)) {                                 // the hired hands were theirs: they put it all back and go
        $s = ['left' => $s['left'] + $s['bag'], 'bag' => 0, 'over' => 'away'] + $s;
        $s['log'][] = ['b' => $s['beat'], 'w' => 'gone', 'c' => $s['at'], 'p' => 'Whoever stopped it is gone. What they had carried off is standing beside the track, and is carried back.'];
        $b['run'] = $s;
        $b['r_move'] = $b['g_move'] = '';
        rail_store($t, $b, $at);
        return;
    }
    foreach (['r', 'g'] as $side) {
        if ($b["{$side}_move"] === '') {
            $b["{$side}_miss"] = min(9, $b["{$side}_miss"] + 1);
            $b["{$side}_move"] = $side === 'r' ? rail_think_robber($s, $b['plan']) : rail_think_guard($s, $t['plan']);
        }
    }
    rail_minute($s, $b['r_move'], $b['g_move']);
    $b['r_move'] = $b['g_move'] = '';
    $b['run'] = $s;
    $b['since'] = $at;
    $b['due'] = $at + (rail_absent($t, $b, 'r') && rail_absent($t, $b, 'g') ? MCC_RAIL_PACE : MCC_RAIL_THINK);
    rail_store($t, $b, $at);
}

/** Keep a robbery as it stands, and see to its end if this was it. */
function rail_store(array &$t, array &$b, int $at): void
{
    global $db;
    $s = $b['run'];
    if ($s['over'] !== '') {
        rail_run_ends($t, $b, $at);
    }
    $db->exec('UPDATE `v4_rail_bands` SET `state` = ?, `run` = ?, `starts` = ?, `since` = ?, `due` = ?, `r_move` = \'\', `g_move` = \'\', `r_miss` = ?, `g_miss` = ?, `chase` = ?, `lose` = ?, `named` = ? WHERE `id` = ?',
        [$b['state'], json_encode($b['run']), $b['starts'], $b['since'], $b['due'], $b['r_miss'], $b['g_miss'], $b['chase'], $b['lose'], $b['named'], $b['id']]);
    if ($b['state'] === 'count') {
        throw new LogicException('A band was left between two states.');
    }
    if ($s['over'] !== '' && $b['state'] === 'away' && $b['chase'] === 0) {
        rail_count_out($t, $b, $at);
    }
}

/** Off the train. What is still on it goes on, late; what is in the bags may have to be driven home. */
function rail_run_ends(array &$t, array &$b, int $at): void
{
    global $db, $set;
    $s = $b['run'];
    $held = max(0, $at - $b['starts']);
    $t['late'] += $held;
    $t['left'] = $s['left'];
    $t['down'] = min(6, $t['down'] + intdiv($s['down'] + 1, 2));             // some of them get up again
    $plan = $t['plan'];
    $db->exec('UPDATE `v4_rail_trains` SET `late` = ?, `left_aboard` = ?, `down` = ? WHERE `n` = ?', [$t['late'], $t['left'], $t['down'], $t['n']]);
    if ($plan['real'] !== $s['real'] && $t['player'] > 0) {
        $plan['real'] = $s['real'];                                         // it stays where they carried it
        $t['plan'] = $plan;
        $db->exec('UPDATE `v4_rail_trains` SET `plan` = ? WHERE `n` = ?', [json_encode($plan), $t['n']]);
    }
    $db->exec("UPDATE `v4_rail_bands` SET `starts` = `starts` + ? WHERE `train` = ? AND `state` = 'plan'", [$held, $t['n']]);
    foreach ($t['bands'] as $id => $x) {
        if ($x['state'] === 'plan') {
            $t['bands'][$id]['starts'] += $held;
        }
    }
    $db->exec("UPDATE `settings` SET `conf_value` = '' WHERE `conf_name` = 'engine_rail_now'");
    $set['engine_rail_now'] = '';
    $b['state'] = 'away';
    $b['due'] = $at;
    $b['lose'] = match ($s['over']) {
        'late', 'driven' => MCC_RAIL_LOSE['half'],
        'caught' => 100,
        default => $s['alarm'] ? MCC_RAIL_LOSE['slow'] : 0,
    };
    for ($i = 0; $i < $s['lost'] && !$b['named']; $i++) {
        $b['named'] = random_int(1, 100) <= 30 ? 1 : 0;                      // each one left behind may talk
    }
    $b['named'] = $s['over'] === 'caught' ? 1 : $b['named'];
    $driver = $b['leader'];
    if ($driver > 0 && $s['over'] === 'away' && $s['alarm'] && $s['bag'] > 0 && $b['r_miss'] < 2 && ($b['crew'][$driver]['there'] ?? 0) === 1) {        // only somebody who is there can drive
        if (heat_boon($driver, 'dot')) {
            $b['lose'] = 0;
        } elseif (chase_get($driver) === null && chase_start($driver, MCC_CHASE_FROM + (in_array('blow', array_column($s['moves'], 2), true) ? 1 : 0), 'were seen leaving ' . rail_name($t))) {
            $b['chase'] = (int)chase_get($driver)['id'];
        }
    }
}

/** See whether the chase a band is in has ended. */
function rail_chased(array &$t, array &$b, int $now): void
{
    global $db;
    if (rail_nobody($b)) {                                 // a car by the road, and nobody in it: the company has it all back
        $t['left'] = min(100, $t['left'] + $b['run']['bag']);
        $b['run'] = ['left' => $t['left'], 'bag' => 0] + $b['run'];
        $db->exec('UPDATE `v4_rail_trains` SET `left_aboard` = ? WHERE `n` = ?', [$t['left'], $t['n']]);
        $db->exec('UPDATE `v4_rail_bands` SET `run` = ? WHERE `id` = ?', [json_encode($b['run']), $b['id']]);
        rail_count_out($t, $b, $now);
        return;
    }
    $c = $db->row('SELECT `state`, `touched` FROM `v4_chases` WHERE `id` = ?', [$b['chase']]);
    $state = $c === null ? 'scrape' : ($c['state'] === 'on' && (int)$c['touched'] <= $now - MCC_CHASE_WAIT - 300 ? 'scrape' : $c['state']);
    if ($state === 'on') {
        return;
    }
    $b['lose'] = max(0, (MCC_RAIL_LOSE[$state] ?? 20) - ($state !== 'clean' && in_array('truck', $b['plan']['kit'], true) ? 10 : 0));
    $db->exec('UPDATE `v4_rail_bands` SET `lose` = ? WHERE `id` = ?', [$b['lose'], $b['id']]);
    rail_count_out($t, $b, $now);
}

/** Share it out. The band's state says that this happens once. */
function rail_count_out(array &$t, array &$b, int $at): void
{
    global $db;
    $s = $b['run'];
    $crew = array_filter($b['crew'], fn (array $c): bool => $c['there'] === 1);
    ksort($crew);
    $cap = $t['player'] > 0 ? ($t['guards'][$t['player']]['level'] ?? 0) : 0;
    $again = $cap > 0 && $b['leader'] > 0 && $db->value("SELECT 1 FROM `v4_rail_bands` AS `b` INNER JOIN `v4_rail_trains` AS `t` ON `t`.`n` = `b`.`train` WHERE `b`.`leader` = ? AND `b`.`ended` > ? AND `b`.`state` = 'done' AND `t`.`captain` = ? AND `b`.`id` <> ? LIMIT 1",
        [$b['leader'], $at - 7 * 86400, $t['player'], $b['id']]) !== null;
    $hot = in_array($t['cargo'], ['bullion', 'painting'], true);
    $home = intdiv($s['bag'] * (100 - $b['lose']), 100);
    $loud = $s['alarm'] === 1;
    $result = ['players' => [], 'home' => $home, 'cap' => $cap, 'again' => $again];
    $name = rail_name($t);
    $takes = array_map(fn (array $c): int => $s['over'] === 'caught' ? 0 : rail_take($c['level'], $t['cargo'], $s['bag'], $b['lose'], $s['spoilt'], count($crew), $cap, $again), $crew);
    $pool = $cap > 0 ? rail_pool(array_column($t['guards'], 'level'), $s['bag']) : PHP_INT_MAX;
    if (array_sum($takes) > $pool) {
        $all = array_sum($takes);
        $takes = array_map(fn (int $p): int => (int)floor($p * $pool / $all), $takes);
    }
    foreach ($crew as $uid => $c) {
        $pay = $takes[$uid];
        $exp = (int)bonus_apply(max(2, intdiv($pay, 8)), $uid, 'exp_gain');
        $jail = $s['over'] === 'caught' ? arrest_minutes(10 + intdiv($c['level'], 3), $uid) : 0;
        $piece = '';
        if ($hot && $pay > 0) {
            $piece = $t['cargo'] === 'bullion' ? 'Bars off ' . $name . ', filed smooth' : ['A small panel: saint with dog', 'A small panel: a table, a lemon, a knife', 'A small panel: somebody\'s sister', 'A small panel: the sea, disapproving'][$uid % 4];
            $db->insert('v4_score_loot', ['userid' => $uid, 'once' => "rail:{$b['id']}", 'job' => 'rail', 'name' => substr($piece, 0, 90), 'sort' => $t['cargo'] === 'bullion' ? 'metal' : 'picture', 'worth' => $pay, 'got' => $at]);
        } else {
            rail_pay($uid, $pay, 'your share of ' . $name);
        }
        $db->exec('UPDATE `users` SET `exp` = `exp` + ?, `jail` = GREATEST(`jail`, ?), `jail_reason` = IF(? > 0, ?, `jail_reason`) WHERE `userid` = ?', [$exp, $jail, $jail, 'Caught on the Night Mail', $uid]);
        $good = $home >= 40;
        $db->exec('UPDATE `v4_rail_players` SET `train` = 0, `robbed` = `robbed` + ?, `unseen` = `unseen` + ?, `wall_until` = IF(? > 0, ?, `wall_until`) WHERE `userid` = ?', [$good ? 1 : 0, $good && !$loud ? 1 : 0, $b['named'], $at + MCC_RAIL_WALL, $uid]);
        $db->exec('UPDATE `v4_rail_crew` SET `paid` = ? WHERE `train` = ? AND `userid` = ?', [$pay, $t['n'], $uid]);
        if ($good) {
            progress_add($uid, 'heists');
            turf_add($t['to'], (int)$c['gang_now'], MCC_TURF_ALSO['train'], null, (int)$uid);
        }
        progress_add($uid, 'heist_money', $hot ? 0 : $pay);               // the rest is counted when the fence pays
        if ($jail > 0) {
            law_arrest($uid, heat_facts($uid)['level'], 'tried to rob ' . $name);
            heat_cool($uid, MCC_HEAT_JAIL);
        } else {
            heat_add($uid, $loud ? 20 + (in_array('blow', array_column($s['moves'], 2), true) ? 8 : 0) : 7, "were on {$name}, without a ticket");
        }
        $result['players'][$uid] = ['pay' => $pay, 'exp' => $exp, 'jail' => $jail, 'piece' => $piece];
        event_add($uid, e(ucfirst($name)) . ($home > 0 && $jail === 0 ? ": you came away with {$home}% of it." : ($jail > 0 ? ': they had you before you were off it.' : ': you came away with nothing.')) . " <a href='train.php?band={$b['id']}'>How it went</a>");
    }
    $db->exec("UPDATE `v4_rail_bands` SET `state` = 'done', `result` = ?, `ended` = ?, `due` = 0 WHERE `id` = ?", [json_encode($result), $at, $b['id']]);
    $b['state'] = 'done';
    $b['result'] = $result;
    $t['bands'][$b['id']] = $b;
    // the paper, and whoever let something slip to it
    $where = $t['spots'][$b['place']]['name'];
    $who = $b['leader'] === 0 ? ucfirst($b['name']) : ($b['named'] && isset($b['crew'][$b['leader']]) ? '' : 'Persons unknown');
    $what = ['wages' => 'the wages', 'bullion' => 'the gold', 'painting' => 'the painting', 'prisoner' => 'the prisoner'][$t['cargo']];
    $said = match (true) {
        $s['over'] === 'caught' => "tried to rob {$name} at {$where}, and did not get off it in time",
        $home >= 90 => "had {$what} off {$name} at {$where}" . ($loud ? '' : ', and nobody noticed until the next station'),
        $home > 0 => "stopped {$name} at {$where} and got away with some of {$what}",
        default => "stopped {$name} at {$where} and went home with nothing",
    };
    wire_post('heist', $who === '' && isset($b['crew'][$b['leader']]) ? $b['leader'] : 0, trim("{$who} {$said}"), $t['to']);
    if ($home > 0 && $t['cargo'] === 'prisoner' && isset($b['crew'][$b['leader']])) {
        phone_say($b['leader'], 'dot', ['Somebody rang and would not give a name. They said the night air agreed with them, and that you would know.', 'A postcard came for you, by way of me. It says: "Third class. Never again. Thank you."'][$b['id'] % 2], $at + 2 * 86400);
    }
}

/** The train is in. Pay the guards for what is still on it. */
function rail_arrived(array &$t, int $at): void
{
    global $db;
    $name = rail_name($t);
    $done = array_filter($t['bands'], fn (array $b): bool => $b['state'] !== 'plan');
    $rival = 0;
    foreach ($done as $b) {
        $rival = $b['leader'] === 0 ? -1 : ($rival < 0 ? $rival : max($rival, 1, ...array_column($b['crew'], 'level')));
    }
    $result = ['kept' => $t['left'], 'late' => $t['late'], 'tried' => count($done), 'players' => []];
    $guards = $t['guards'];
    ksort($guards);
    foreach ($guards as $uid => $c) {
        $w = rail_wage($c['level'], $c['bond'], $t['left'], $rival);
        $pay = $w['fee'] + $w['bonus'];
        $exp = (int)bonus_apply(max(2, intdiv($pay, 8)), $uid, 'exp_gain');
        rail_pay($uid, $w['bond'], 'bond returned, ' . $name);
        rail_pay($uid, $pay, 'guarding ' . $name);
        $good = $t['left'] >= 80;
        $db->exec('UPDATE `users` SET `exp` = `exp` + ? WHERE `userid` = ?', [$exp, $uid]);
        $db->exec('UPDATE `v4_rail_players` SET `train` = 0, `safe` = `safe` + ?, `free_at` = ? WHERE `userid` = ?', [$good ? 1 : 0, $t['dep'] + MCC_RAIL_REST, $uid]);
        $db->exec('UPDATE `v4_rail_crew` SET `paid` = ? WHERE `train` = ? AND `userid` = ?', [$pay + $w['bond'] - $c['bond'], $t['n'], $uid]);
        if ($good && $rival !== 0) {
            turf_add($t['to'], (int)$c['gang_now'], MCC_TURF_ALSO['train'], null, (int)$uid);
        }
        $result['players'][$uid] = $w + ['exp' => $exp, 'lost' => $c['bond'] - $w['bond']];
        event_add($uid, e(ucfirst($name)) . " is in, with {$t['left']}% of what it carried. You were paid " . money_formatter($pay) . ' and got ' . money_formatter($w['bond']) . " of your bond back. <a href='train.php?n={$t['n']}'>The company's account of it</a>");
    }
    $db->exec("UPDATE `v4_rail_trains` SET `state` = 'done', `result` = ? WHERE `n` = ?", [json_encode($result), $t['n']]);
    $t['done'] = true;
    if ($t['player'] > 0 && $rival !== 0 && $t['left'] >= 80) {
        wire_post('heist', $t['player'], "brought {$name} in, with what it carried still on it", $t['to']);
    }
}

// ---------------------------------------------------------------- what happens by itself

/** Called with the player's row on every page (it hangs on the skyline's list, and says nothing there). Costs nothing until something is due. */
function rail_watch(array $ir): string
{
    global $set;
    if ((int)($set['engine_rail_due'] ?? PHP_INT_MAX) <= time()) {
        rail_tick();
    }
    return '';
}

/** What the skyline says while a train is being robbed, and only then. */
function rail_scene(array $ir): string
{
    global $set;
    $now = explode('|', (string)($set['engine_rail_now'] ?? ''), 2);
    return isset($now[1]) && (int)$now[0] > time() && ui_here() !== 'train.php' && city_shut_page('train.php') === '' ? "<a href='train.php'>" . e($now[1]) . '</a>' : '';
}

/** Everything that has come due on the line, one train at a time. Each step can only be done once, whoever does it. */
function rail_tick(?int $now = null): bool
{
    global $db, $set;
    $now ??= time();
    $due = $set['engine_rail_due'] ?? null;
    if ($due === null || (int)$due > $now || $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_rail_due' AND `conf_value` = ?", [(string)($now + 20), (string)$due]) !== 1) {
        return false;
    }
    $asked = $db->num_queries;
    $n = rail_slot($now);
    $open = array_map('intval', array_column($db->all("SELECT `n` FROM `v4_rail_trains` WHERE `state` = 'open' AND `n` <= ? ORDER BY `n` LIMIT 12", [$n]), 'n'));
    $t = rail_times($n);
    if ($now >= $t['dep'] && $now < $t['spots'][array_key_last($t['spots'])]['at'] && !in_array($n, $open, true) && rail_fate($n, false) !== null && $db->value('SELECT 1 FROM `v4_rail_trains` WHERE `n` = ?', [$n]) === null) {
        $open[] = $n;                                      // a train nobody has touched, that somebody is about to
    }
    $later = [];
    foreach ($open as $k) {
        $wait = rail_quietly($k, fn (): ?string => rail_locked($k, function (array $t) use ($now): ?string {
            rail_catch_up($t, $now);
            return null;
        }));
        if ($wait > 0) {
            $later[$k] = $now + $wait;
        }
    }
    random_int(1, 20) > 1 || $db->exec("DELETE FROM `v4_rail_bands` WHERE `state` = 'off' AND `ended` < ? LIMIT 50", [$now - 7 * 86400]);
    $next = [$now + 3600, $now < $t['dep'] ? $t['dep'] : rail_times($n + 1)['dep']];
    foreach (rail_trains(array_map('intval', array_column($db->all("SELECT `n` FROM `v4_rail_trains` WHERE `state` = 'open' ORDER BY `n` LIMIT 20"), 'n'))) as $t) {
        if (isset($later[$t['n']])) {
            $next[] = $later[$t['n']];                     // it would not go: the others do not wait for it
            continue;
        }
        $next[] = $t['row']['fate'] ? max($t['arr'] + $t['late'], in_array('away', array_column($t['bands'], 'state'), true) ? $now + 60 : 0) : $t['dep'];
        foreach ($t['bands'] as $b) {
            $next[] = ['plan' => $b['starts'], 'run' => $b['due'], 'away' => $now + 60][$b['state']] ?? $now + 3600;
        }
    }
    $set['engine_rail_due'] = max($now + 1, min($next));
    $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_rail_due'", [(string)$set['engine_rail_due']]);
    rail_touch();
    $GLOBALS['MCC_CLOCK_QUERIES'] = (int)($GLOBALS['MCC_CLOCK_QUERIES'] ?? 0) + $db->num_queries - $asked;     // the railway's work, not the page's (header.php)
    return true;
}

/** Do the railway's work on one train without its trouble becoming the page's or another train's. Returns the seconds to leave it alone: 0 when all went well. */
function rail_quietly(int $n, callable $do): int
{
    $was = $GLOBALS['mcc_db_throw'] ?? false;
    $GLOBALS['mcc_db_throw'] = true;                       // a statement refused is thrown here, not made into an error page
    try {
        $do();
        return 0;
    } catch (Throwable $e) {
        if (str_starts_with($e->getMessage(), '1205') || str_starts_with($e->getMessage(), '1213')) {
            return 2;                                      // somebody else had hold of it. That is ordinary
        }
        error_note("The Night Mail, train {$n}: " . $e->getMessage(), 'Line executed: ' . $e->getFile() . ':' . $e->getLine(), error_trace($e->getTrace()));
        return MCC_RAIL_AGAIN;
    } finally {
        $GLOBALS['mcc_db_throw'] = $was;
    }
}

/** One train, brought up to $now: whoever goes for it, each band's moment, each minute of a robbery, the chase, and the end of the line. */
function rail_catch_up(array $t, int $now): void
{
    global $db;
    if ($t['done']) {
        return;
    }
    if (!(int)$t['row']['fate'] && $now >= $t['dep']) {
        $db->exec('UPDATE `v4_rail_trains` SET `fate` = 1 WHERE `n` = ?', [$t['n']]);
        $fate = $t['bands'] ? null : rail_fate($t['n'], $t['player'] > 0);
        if ($fate !== null) {
            $starts = $t['spots'][$fate['place']]['at'];
            $id = $db->insert('v4_rail_bands', ['train' => $t['n'], 'spot' => $fate['place'], 'place' => $fate['place'], 'leader' => 0, 'name' => rail_crew_name($t['n'], $fate['crew']), 'plan' => json_encode(rail_residents_plan($t['n'], $fate, $t['plan'])), 'looks' => '{}', 'run' => '', 'result' => '', 'starts' => $starts]);
            $t['bands'][$id] = rail_band_row($db->row('SELECT * FROM `v4_rail_bands` WHERE `id` = ?', [$id]));
        }
    }
    for ($i = 0; $i < 200; $i++) {
        $did = false;
        uasort($t['bands'], fn (array $a, array $b): int => $a['starts'] <=> $b['starts']);
        foreach (array_keys($t['bands']) as $id) {
            $b = $t['bands'][$id];
            if ($b['state'] === 'plan' && $b['starts'] <= $now) {
                rail_begin($t, $b, $b['starts']);
            } elseif ($b['state'] === 'run' && $b['due'] <= $now) {
                rail_play($t, $b, $b['due']);
            } elseif ($b['state'] === 'away') {
                $was = $b['state'];
                rail_chased($t, $b, $now);
                if ($b['state'] === $was) {
                    continue;                                // still running
                }
            } else {
                continue;
            }
            if ($b['state'] !== 'off') {
                $t['bands'][$id] = $b;
            }
            $did = true;
            break;                                          // in the order it happens: the next band waits until this one is off the train
        }
        if (!$did) {
            break;
        }
    }
    if ($now >= $t['arr'] + $t['late'] && !array_filter($t['bands'], fn (array $b): bool => in_array($b['state'], ['plan', 'run', 'away'], true))) {        // the books are closed when the last bag is accounted for
        rail_arrived($t, $t['arr'] + $t['late']);
    }
}

/** What a residents' crew calls itself: one of their gangs, if the city has any, or one of the old crews of the line. */
function rail_crew_name(int $n, int $crew): string
{
    global $db;
    $all = $db->all('SELECT `g`.`gangNAME` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` ORDER BY `x`.`gang` LIMIT 60');
    if ($all && $n % 2 === 0) {
        return substr(resident_plain(gang_plain($all[$n % count($all)]['gangNAME'])), 0, 78) . ' (residents)';
    }
    return rail_words()['crews'][$crew][0] . ' (residents)';
}

/** For chase.php: where the bags are, when a chase that came off a train is over. */
function rail_after_chase(int $userid): string
{
    global $db;
    return $db->value("SELECT 1 FROM `v4_rail_bands` WHERE `state` = 'away' AND `leader` = ? LIMIT 1", [$userid]) === null ? '' : "<p class='on'><a class='btn' href='train.php'>Count what is left in the car</a></p>";
}

$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'rail_watch');
$GLOBALS['mcc_scene_notes'][] = 'rail_scene';
