<?php
declare(strict_types=1);

/**
 * The chase: three to six quick choices with the law behind you.
 *
 * It starts from heat_add(), so only ever out of something risky the player has just done, and never:
 *   - under heat MCC_CHASE_FROM, or under player level MCC_CHASE_LEVEL
 *   - within MCC_CHASE_REST of the last one, or while one is waiting, or while Dot is crossing the wires
 *   - from loading a page, or because of what somebody else did
 *
 * Between the player and the law there is a gap, 1 to MCC_CHASE_CLEAR. Each turning offers three ways; each has odds,
 * what it gains if it works and what it costs if it does not. Clear the gap and it is a clean escape. Lose it all and
 * it is a cell. Still running after six turnings, or not turning up at all for MCC_CHASE_WAIT: a scrape. The first
 * three turnings can end nothing, so every chase is at least that long.
 *
 * The turnings are drawn when it starts and stored. A choice is rolled once, under a lock on the row, and the page
 * sends the number of the turning it was looking at, so nothing is rolled again by loading it twice.
 *
 * engine/streets/chase.php holds the turnings:
 *     # id | Title | mode=car set=junction                (mode: car or foot; set: what is drawn, see StreetsArt.php)
 *     The scene.
 *     > Label | agility 58 | 2 -2 | foot cost:1 car:pull  (stat and odds | gained, lost | leaves the car; costs money; what it asks of the car)
 *     + what happens if it works
 *     - and if not
 *
 * Whoever has a getaway car picked out in the Lock-up drives that one (chase_wheels), and after a big job it is the car
 * that was brought. A way marked car: goes a few points better or worse for what the car is good at, and the car is dented
 * when it goes wrong. With no car picked out it is any old car, worth nothing either way and never dented, as it always was.
 * tools/dev/wheels_sim.php says what that does to the chance of getting away.
 */
const MCC_CHASE_FROM = 2;                            // the heat at which chases begin
const MCC_CHASE_LEVEL = 3;                           // new players are never chased
const MCC_CHASE_CHANCE = [2 => 6, 3 => 11, 4 => 17, 5 => 25];       // percent, for each risky thing done, by heat
const MCC_CHASE_REST = 7200;                         // seconds from the start of one to the earliest start of the next
const MCC_CHASE_WAIT = 1800;                         // left alone this long, it settles itself as a scrape
const MCC_CHASE_CLEAR = 8;                           // the gap that means you are away
const MCC_CHASE_START = [2 => 4, 3 => 4, 4 => 3, 5 => 3];
const MCC_CHASE_STEPS = [3, 6];                      // the fewest and the most turnings
const MCC_CHASE_HOT = 3;                             // points off every choice for each level of heat over two
const MCC_CHASE_RIDES = ['bike' => 4, 'car' => 0, 'sports' => 6];     // points added to agility at the wheel
const MCC_CHASE_KESTREL = 12;                        // points while Kestrel's chalk marks last
const MCC_CHASE_CAR = [6, 4, 70, 8];                 // a car's own points: this many at most either way; one for every so much over or under 50; and under this condition, one off for every so much
const MCC_CHASE_DENTS = ['won' => 0, 'lost' => 3, 'ram' => 1, 'rammed' => 5, 'left' => 3, 'caught' => 5];    // points of condition: a way that asks something of the car, one that asks for its strength, a car left in the road, and one that was caught
const MCC_CHASE_DENT_TOUGH = 8;                      // one less for every so much strength over 50
const MCC_CHASE_COOL = ['clean' => 40, 'scrape' => 20];               // heat taken off; an arrest takes it down to...
const MCC_CHASE_CELL_HEAT = 8;                       // ...this
const MCC_CHASE_JAIL = [5, 4];                       // minutes, plus this for each level of heat
const MCC_CHASE_FIND = 30;                           // percent of clean escapes that turn something up

function chase_turns(): array
{
    return once('chase_turns', function (): array {
        $out = [];
        foreach (streets_parse('chase') as $id => $t) {
            foreach ($t['ways'] as $k => $w) {
                [$gain, $loss] = array_map('intval', explode(' ', $w['f2']));
                $t['ways'][$k] += ['gain' => $gain, 'loss' => -$loss, 'foot' => str_contains($w['f3'], 'foot'), 'cost' => preg_match('/cost:([\d.]+)/', $w['f3'], $m) ? (float)$m[1] : 0.0, 'car' => chase_asks($w['f3'])];
            }
            $out[$id] = $t;
        }
        return $out;
    });
}

/** Which of a car's figures (a key of MCC_MOTORS_STATS) a way out leans on, or ''. $marks is the last bar of the line. */
function chase_asks(string $marks): string
{
    return preg_match('/car:(\w+)/', $marks, $m) ? $m[1] : '';
}

/** What the player gets away in: a key of MCC_CHASE_RIDES, or '' for their feet. Counts Hob's loan and, if the Lock-up is open, a car in it. */
function chase_ride(int $userid): string
{
    $v = vehicle_of($userid);
    if ($v !== null) {
        return isset(MCC_CHASE_RIDES[$v]) ? $v : 'car';                   // whoever owns a jet has something to get to it in
    }
    if (heat_boon($userid, 'hob')) {
        return 'car';
    }
    global $db;
    return function_exists('motors_garage') && $db->value('SELECT 1 FROM `v4_motor_cars` WHERE `userid` = ? LIMIT 1', [$userid]) !== null ? 'car' : '';
}

/** What a player is driving if it comes to it: ['ride' => as chase_ride(), 'car' => its number in the Lock-up or 0, 'of' => whose it is]. */
function chase_wheels(int $userid): array
{
    global $db;
    $id = function_exists('motors_garage') ? (int)$db->value('SELECT `c`.`id` FROM `v4_motor_garage` AS `g` INNER JOIN `v4_motor_cars` AS `c` ON `c`.`id` = `g`.`getaway` AND `c`.`userid` = `g`.`userid`
        WHERE `g`.`userid` = ? AND `c`.`duel` = 0 AND `c`.`cond` >= ?', [$userid, MCC_MOTORS_MIN_COND], 0) : 0;
    return $id > 0 ? ['ride' => 'car', 'car' => $id, 'of' => $userid] : ['ride' => chase_ride($userid), 'car' => 0, 'of' => 0];
}

/** The car itself, with the points it brings under 'points'; or null when there is none, or it has been sold or entered in a race since. */
function chase_car(int $id, int $of, bool $lock = false): ?array
{
    global $db;
    $car = $id > 0 && function_exists('motors_garage') ? $db->row('SELECT * FROM `v4_motor_cars` WHERE `id` = ? AND `userid` = ? AND `duel` = 0' . ($lock ? ' FOR UPDATE' : ''), [$id, $of]) : null;
    return $car === null || !isset(MCC_MOTORS_MODELS[$car['model']]) ? null : ['points' => chase_points($car)] + $car;
}

/** What each of a car's five figures is worth on a way that asks for it. An ordinary car in fair order comes to about nothing. */
function chase_points(array $car): array
{
    [$most, $per, $fair, $worn] = MCC_CHASE_CAR;
    $off = max(0, $fair - (int)$car['cond']) / $worn;
    return array_map(fn (int $n): int => max(-$most, min($most, (int)round(($n - 50) / $per - $off))), motors_stats($car)['stats']);
}

/** Knock a car about for a way that has just been tried, and say by how many points. Its row is locked by the caller. */
function chase_dent(array $car, array $way, bool $ok, bool $caught = false): int
{
    global $db;
    $n = $way['car'] === '' ? 0 : MCC_CHASE_DENTS[$way['car'] === 'tough' ? ($ok ? 'ram' : 'rammed') : ($ok ? 'won' : 'lost')];
    $n += ($way['foot'] ? MCC_CHASE_DENTS['left'] : 0) + ($caught ? MCC_CHASE_DENTS['caught'] : 0);
    $n = $n === 0 ? 0 : max(1, $n - intdiv(max(0, motors_stats($car)['stats']['tough'] - 50), MCC_CHASE_DENT_TOUGH));
    $n = min($n, max(0, (int)$car['cond'] - 5));
    if ($n > 0) {
        $db->exec('UPDATE `v4_motor_cars` SET `cond` = `cond` - ? WHERE `id` = ?', [$n, $car['id']]);
    }
    return $n;
}

/** Whether somebody is driving this car away from the police at this moment. */
function chase_has(int $car): bool
{
    global $db;
    return $db->value("SELECT 1 FROM `v4_chases` WHERE `car` = ? AND `state` = 'on' AND `touched` > ? LIMIT 1", [$car, time() - MCC_CHASE_WAIT]) !== null;
}

function chase_get(int $userid, bool $lock = false): ?array
{
    global $db;
    $c = $db->row("SELECT * FROM `v4_chases` WHERE `userid` = ? AND `state` = 'on' ORDER BY `id` DESC LIMIT 1" . ($lock ? ' FOR UPDATE' : ''), [$userid]);
    return $c === null ? null : chase_unpack($c);
}

function chase_unpack(array $c): array
{
    foreach (['id', 'userid', 'step', 'gap', 'heat', 'city', 'started', 'touched', 'told', 'car', 'car_of', 'dents'] as $k) {
        $c[$k] = (int)($c[$k] ?? 0);
    }
    foreach (['turns', 'log', 'result'] as $k) {
        $c[$k] = json_decode((string)$c[$k], true) ?: [];
    }
    return $c;
}

/** Called by heat_add() after everything that raises heat. */
function chase_maybe(int $userid, int $heat, string $why): void
{
    if ($heat < MCC_CHASE_FROM || (int)($GLOBALS['userid'] ?? 0) !== $userid || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || ($GLOBALS['MCC_TRIP'] ?? null) !== null) {
        return;                                      // only the player's own hand, on a button
    }
    if (random_int(1, 100) <= MCC_CHASE_CHANCE[$heat]) {
        chase_start($userid, $heat, $why);
    }
}

/** Start one, if the rules above allow it. True if they are now running. $wheels: what they are in, as chase_wheels() has it, when it is not their own usual. */
function chase_start(int $userid, int $heat, string $why = '', ?array $wheels = null): bool
{
    global $db;
    $now = time();
    return $db->transaction(function () use ($db, $userid, $heat, $why, $now, $wheels): bool {
        $me = $db->row('SELECT `level`, `jail`, `hospital`, `location` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ($me === null || (int)$me['level'] < MCC_CHASE_LEVEL || (int)$me['jail'] > 0 || (int)$me['hospital'] > 0 || $heat < MCC_CHASE_FROM) {
            return false;
        }
        $in = $wheels ?? chase_wheels($userid);
        return heat_change($userid, function (array $row) use ($db, $userid, $heat, $why, $now, $me, $in): array|string {
            $boons = json_decode((string)$row['boons'], true) ?: [];
            if ((int)$row['chase_at'] > $now - MCC_CHASE_REST || ($boons['dot'] ?? 0) > $now) {
                return 'not now';
            }
            $turns = ['car' => [], 'foot' => []];
            foreach (chase_turns() as $id => $t) {
                $turns[$t['mode']][] = $id;
            }
            foreach ($turns as $mode => $ids) {
                for ($i = count($ids) - 1; $i > 0; $i--) {
                    $j = random_int(0, $i);
                    [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
                }
                $turns[$mode] = array_slice($ids, 0, MCC_CHASE_STEPS[1]);
            }
            $db->insert('v4_chases', ['userid' => $userid, 'gap' => MCC_CHASE_START[min(5, $heat)], 'heat' => min(5, $heat), 'ride' => $in['ride'], 'car' => $in['car'], 'car_of' => $in['of'], 'city' => (int)$me['location'], 'why' => substr($why, 0, 120),
                'turns' => json_encode($turns), 'log' => '[]', 'result' => '[]', 'started' => $now, 'touched' => $now]);
            return ['chase_at' => $now];
        }) === null;
    });
}

/** The turning a chase has come to: the entry from chase_turns(), with its id. */
function chase_here(array $c): array
{
    $id = $c['turns'][$c['ride'] === '' ? 'foot' : 'car'][$c['step']] ?? '';
    return ['id' => $id] + (chase_turns()[$id] ?? array_values(chase_turns())[0]);
}

/** What a way out comes to for this player: ['chance', 'cost', 'why' => reason it is shut, or '', 'also' => what else there is to say]. $me: level, money and the battle stats. $c['wheels'] is chase_car(), if they are in it. */
function chase_odds(array $c, array $way, array $me): array
{
    $n = $way['odds'] - MCC_CHASE_HOT * ($c['heat'] - 2) + ($way['stat'] === '' ? 0 : streets_skill((float)$me[$way['stat']], (int)$me['level']));
    if ($c['ride'] !== '' && $way['stat'] === 'agility') {
        $n += MCC_CHASE_RIDES[$c['ride']] ?? 0;
    }
    $also = '';
    if ($c['ride'] !== '' && isset($c['wheels']) && ($way['car'] ?? '') !== '') {
        $by = $c['wheels']['points'][$way['car']];
        $n += $by;
        $also = "your car's " . strtolower(MCC_MOTORS_STATS[$way['car']]) . ' ' . ($by < 0 ? '&minus;' : '+') . abs($by);
    }
    if ($c['ride'] !== '' && $way['foot']) {
        $also .= ($also === '' ? '' : ', ') . 'you leave the car';
    }
    if (heat_boon($c['userid'], 'kestrel')) {
        $n += MCC_CHASE_KESTREL;
    }
    if ($way['odds'] < 100 && ($c['city'] ?? 0) > 0) {          // a fight in a room has no weather
        $n += weather_run($c['city'], $c['ride'] !== '');            // fog is no friend at the wheel, and a good one on foot
    }
    $cost = $way['cost'] > 0 ? chase_price((int)$me['level'], $c['heat'], $way['cost']) : 0;
    return ['chance' => max(8, min(94, $n)), 'cost' => $cost, 'why' => $cost > (int)$me['money'] ? 'You are short' : '', 'also' => $also];
}

function chase_price(int $level, int $heat, float $times): int
{
    return (int)round((60 + 25 * min($level, 100)) * $heat * $times / 10) * 10;
}

/** Take a way out. Null, or why nothing happened. $step is the turning the player was looking at. */
function chase_choose(int $userid, int $id, int $step, string $key): ?string
{
    global $db;
    $after = null;
    $why = $db->transaction(function () use ($db, $userid, $id, $step, $key, &$after): ?string {
        $me = streets_player($userid, true);
        $c = chase_get($userid, true);
        if ($c === null || $c['id'] !== $id || $c['step'] !== $step || $c['touched'] <= time() - MCC_CHASE_WAIT) {
            return 'That turning is behind you.';
        }
        if ($me['jail'] > 0 || $me['hospital'] > 0) {
            return 'You are going nowhere.';
        }
        $t = chase_here($c);
        $way = $t['ways'][$key] ?? null;
        if ($way === null) {
            return 'There is no such way out.';
        }
        $c['wheels'] = $c['ride'] === '' ? null : chase_car($c['car'], $c['car_of'], true);
        $odds = chase_odds($c, $way, $me);
        if ($odds['why'] !== '' || ($odds['cost'] > 0 && !wallet_take($userid, 'money', $odds['cost']))) {
            return $odds['why'] ?: 'You are short.';
        }
        $ok = random_int(1, 100) <= $odds['chance'];
        $c['step']++;
        $c['gap'] = max($c['step'] < MCC_CHASE_STEPS[0] ? 1 : 0, min(MCC_CHASE_CLEAR, $c['gap'] + ($ok ? $way['gain'] : -$way['loss'])));
        if ($way['foot']) {
            $c['ride'] = '';
        }
        $c['log'][] = [$t['id'], $key, $ok ? 1 : 0, $odds['chance'], $c['gap']];
        $state = 'on';
        if ($c['step'] >= MCC_CHASE_STEPS[0]) {
            $state = $c['gap'] >= MCC_CHASE_CLEAR ? 'clean' : ($c['gap'] === 0 ? 'caught' : ($c['step'] >= MCC_CHASE_STEPS[1] ? 'scrape' : 'on'));
        }
        if ($c['wheels'] !== null) {
            $c['dents'] = min(250, $c['dents'] + chase_dent($c['wheels'], $way, $ok, $state === 'caught' && !$way['foot']));
        }
        $db->exec('UPDATE `v4_chases` SET `step` = ?, `gap` = ?, `ride` = ?, `log` = ?, `dents` = ?, `touched` = ? WHERE `id` = ?', [$c['step'], $c['gap'], $c['ride'], json_encode($c['log']), $c['dents'], time(), $id]);
        if ($state !== 'on') {
            $after = chase_finish($c, $me, $state);
        }
        return null;
    });
    heat_forget($userid);
    if ($after !== null && $after['state'] === 'clean') {
        progress_add($userid, 'chases');
        living_deed($userid, 'outran');
        if ($after['heat'] >= 4) {
            wire_post('crime', $userid, 'was chased across the city, and is not there any more', $after['city']);
        }
    }
    return $why;
}

/** The end of it. The player and the chase are locked by the caller, and the chase is still 'on', so this happens once. */
function chase_finish(array $c, array $me, string $state, bool $away = false): array
{
    global $db;
    $userid = $c['userid'];
    $level = (int)$me['level'];
    $r = ['money' => 0, 'exp' => 0, 'hp' => 0, 'jail' => 0, 'item' => '', 'away' => $away];
    if ($state === 'clean') {
        $r['exp'] = (int)bonus_apply(max(2, (int)round(streets_unit($level) * (0.2 + 0.08 * $c['heat']))), $userid, 'exp_gain');
        if (random_int(1, 100) <= MCC_CHASE_FIND) {
            $item = random_int(1, 3) === 1 ? streets_item('any', $level) : null;
            if ($item !== null) {
                item_add($userid, $item['id'], 1);
                $r['item'] = $item['name'];
            } else {
                $r['money'] = (int)round(streets_unit($level) * random_int(120, 260) / 100);
                wallet_give($userid, 'money', $r['money']);
            }
        }
    } else {
        $share = $state === 'caught' ? [10, 300 + 150 * $level] : [5, 100 + 60 * $level];         // percent of what is in the pocket, up to this much
        $r['money'] = -min(intdiv((int)$me['money'] * $share[0], 100), $share[1]);
        wallet_take($userid, 'money', -$r['money']);
        if ($state === 'caught') {
            $r['jail'] = max(1, (int)bonus_apply(MCC_CHASE_JAIL[0] + MCC_CHASE_JAIL[1] * $c['heat'], $userid, 'jail_time'));
            $db->exec('UPDATE `users` SET `jail` = GREATEST(`jail`, ?), `jail_reason` = ? WHERE `userid` = ?', [$r['jail'], 'Caught after a chase', $userid]);
            $r['case'] = law_arrest($userid, $c['heat'], 'ran from the police, half way across the city');      // while the heat is still on them
        } elseif (!$away) {
            $r['hp'] = -min((int)$me['hp'] - 1, (int)ceil((int)$me['maxhp'] * 0.12));
        }
    }
    if ($r['exp'] > 0 || $r['hp'] < 0) {
        $db->exec('UPDATE `users` SET `exp` = `exp` + ?, `hp` = GREATEST(1, `hp` + ?) WHERE `userid` = ?', [$r['exp'], $r['hp'], $userid]);
    }
    heat_change($userid, fn (array $row): array => ['points' => $state === 'caught' ? min($row['points'], MCC_CHASE_CELL_HEAT) : $row['points'] - MCC_CHASE_COOL[$state],
        ['clean' => 'clean', 'scrape' => 'scrapes', 'caught' => 'caught'][$state] => (int)$row[['clean' => 'clean', 'scrape' => 'scrapes', 'caught' => 'caught'][$state]] + 1]);
    $db->exec('UPDATE `v4_chases` SET `state` = ?, `result` = ?, `touched` = ? WHERE `id` = ?', [$state, json_encode($r), time(), $c['id']]);
    return ['state' => $state, 'result' => $r] + $c;
}

/** A chase nobody came back for: it costs what a scrape costs, without the bruises. Called by the shell when it finds one overdue. */
function chase_lapse(int $userid): bool
{
    global $db;
    $done = $db->transaction(function () use ($db, $userid): bool {
        $me = streets_player($userid, true);
        $c = chase_get($userid, true);
        if ($c === null || $c['touched'] > time() - MCC_CHASE_WAIT) {
            return false;
        }
        $end = chase_finish($c, $me, 'scrape', true);
        event_add($userid, 'You kept your head down and the law went past. ' . ($end['result']['money'] < 0 ? money_formatter(-$end['result']['money']) . ' fell out of your pocket on the way.' : 'It cost you nothing but sleep.') . " <a href='chase.php'>The chase</a>");
        return true;
    });
    heat_forget($userid);
    return $done;
}

/** The player's last chase, for the page to show how it ended. */
function chase_last(int $userid): ?array
{
    global $db;
    $c = $db->row("SELECT * FROM `v4_chases` WHERE `userid` = ? AND `state` <> 'on' ORDER BY `id` DESC LIMIT 1", [$userid]);
    return $c === null ? null : chase_unpack($c);
}
