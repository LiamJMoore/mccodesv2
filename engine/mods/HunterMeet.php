<?php
declare(strict_types=1);

/**
 * LMCodes: found. What happens between the right door and the end of a contract.
 *
 *   room     six people, one of them yours. What cannot be changed is in the file; what has been is in the leads.
 *   near     you are at their table, and may talk, send in a name they trust, close every way out, or take hold of them.
 *            The right thing to say and the right name are in the leads. Knowing them all but settles it; not knowing
 *            is a poor bet. The other two are for people who have not done the reading, and rest on stats.
 *   run      they are off, and you are behind: the chase from engine/mods/Chase.php turned round. Same odds, same car, same dents,
 *   brawl    or they stand and swing. The turnings for both are in engine/streets/pursuit.php.
 *   theirs   it is over, and it is up to you what becomes of them.
 *
 * The state is in the contract's `play`, under 'met', and changes only inside hunt_do(). Each choice names the step it
 * was looking at, so none is taken twice.
 */
const MCC_MEET_WAIT = 1800;                          // seconds: leave them at the table longer than this and they are not at the table
const MCC_MEET_SURE = ['talk' => [95, 12], 'trick' => [92, 8]];                      // percent: with the right one, and with a wrong one
const MCC_MEET_CORNER = [50, 88];                    // percent to begin with for closing the ways out, and at most
const MCC_MEET_MEN = 0.5;                            // percent of an ordinary day for two hired men, if you have none of your own to send
const MCC_MEET_CLOSE = 8;                            // how close is a hand on the collar
const MCC_MEET_START = ['near' => 4, 'face' => 2];   // how close you begin: from their table, or having walked up to the wrong one
const MCC_MEET_STEPS = [3, 6];
const MCC_MEET_HELD = 6;                             // still going after the last turning: this close is close enough
const MCC_MEET_PARTNER = 10;                         // points from Wren on a run and from Bram in a fight
const MCC_MEET_HARD = 18;                            // points off the odds written down for a turning: somebody with nothing to lose is quicker than you
const MCC_MEET_HURT = 7;                             // percent of full health, each time a fight goes against you
const MCC_MEET_FLOOR = [6, 14];                      // minutes in hospital for losing one
const MCC_MEET_HEAT = ['let' => 10, 'hid' => 14];

function meet_start(array &$h, string $scene, string $place, int $now): void
{
    $h['play']['met'] = ['step' => $h['play']['face'] ? 'near' : 'room', 'scene' => $scene, 'place' => $place, 'touched' => $now, 'n' => 0];
}

/** Choices on a meeting go through here: $work gets the contract with a meeting that has not gone cold. */
function meet_do(int $userid, int $id, string $step, int $n, callable $work): array|string
{
    return hunt_do($userid, $id, function (array &$h, array $me, array $hr, int $now) use ($step, $n, $work): array|string {
        $m = $h['play']['met'];
        if ($m === null || $m['step'] !== $step || $m['n'] !== $n) {
            return 'That moment has passed.';
        }
        if ($step !== 'theirs' && $m['touched'] <= $now - MCC_MEET_WAIT) {
            return 'They finished their drink some time ago, and left.';
        }
        $h['play']['met']['touched'] = $now;
        $h['play']['met']['n']++;
        return $work($h, $me, $hr, $now);
    });
}

/** Walk up to one of the six. */
function meet_face(int $userid, int $id, int $n, int $who): array|string
{
    return meet_do($userid, $id, 'room', $n, function (array &$h, array $me, array $hr, int $now) use ($userid, $who): array|string {
        $room = $h['data']['room'];
        if (!isset($room['people'][$who])) {
            return 'There is nobody sitting there.';
        }
        $h['play']['face'] = 1;
        if ($room['who'] === $who) {
            $h['play']['met']['step'] = 'near';
            return ['right' => true];
        }
        meet_off($h, $userid, 'run', MCC_MEET_START['face']);
        return ['right' => false, 'who' => $who];
    });
}

/** They are off, or they have put their fists up. */
function meet_off(array &$h, int $userid, string $how, int $gap): void
{
    $in = $how === 'run' ? chase_wheels($userid) : ['ride' => '', 'car' => 0];
    $turns = ['car' => [], 'foot' => [], 'brawl' => []];
    foreach (meet_turns() as $id => $t) {
        $turns[$t['mode']][] = $id;
    }
    foreach ($turns as $mode => $ids) {
        for ($i = count($ids) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
        }
        $turns[$mode] = $ids;
    }
    $h['play']['met'] = ['step' => $how, 'gap' => $gap, 'ride' => $in['ride'], 'car' => $in['car'], 'dents' => 0, 'turns' => $turns, 'turn' => 0, 'last' => null] + $h['play']['met'];
}

/** The turnings, as chase_turns() reads its own: 'gain' closer if it works, 'loss' further if not. */
function meet_turns(): array
{
    return once('meet_turns', function (): array {
        $out = streets_parse('pursuit');
        foreach ($out as $id => $t) {
            foreach ($t['ways'] as $k => $w) {
                [$gain, $loss] = array_map('intval', explode(' ', $w['f2']));
                $out[$id]['ways'][$k] += ['gain' => $gain, 'loss' => -$loss, 'foot' => str_contains($w['f3'], 'foot'), 'car' => chase_asks($w['f3'])];
            }
        }
        return $out;
    });
}

function meet_here(array $m): array
{
    $id = $m['turns'][$m['step'] === 'brawl' ? 'brawl' : ($m['ride'] === '' ? 'foot' : 'car')][$m['turn']] ?? '';
    return ['id' => $id] + (meet_turns()[$id] ?? array_values(meet_turns())[0]);
}

/** The car this one is being run down in, as chase_car() has it, or null. */
function meet_car(array $m, int $userid, bool $lock = false): ?array
{
    return $m['step'] !== 'run' || $m['ride'] === '' ? null : chase_car((int)($m['car'] ?? 0), $userid, $lock);
}

/** Odds on a way, for street_ways(). A legend is as hard to hold as three levels of heat are to lose. $car: meet_car(). */
function meet_odds(array $h, array $way, array $me, string $partner, ?array $car = null): array
{
    $m = $h['play']['met'];
    $o = chase_odds(['heat' => 2 + ['evening' => 0, 'nights' => 1, 'legend' => 3][$h['kind']], 'ride' => $m['ride'], 'city' => $m['step'] === 'brawl' ? 0 : (int)$h['data']['stops'][$h['play']['known']]['city'], 'userid' => $h['userid'], 'wheels' => $car], $way, $me);
    $o['chance'] = min(94, max(8, $o['chance'] - MCC_MEET_HARD) + ($partner === ($m['step'] === 'brawl' ? 'bram' : 'wren') ? MCC_MEET_PARTNER : 0));
    return $o;
}

/** What it takes to close the ways out: ['chance', 'cost' => 0 if your own people do it, 'own']. */
function meet_corner(array $h, array $me, string $partner, int $free): array
{
    $n = MCC_MEET_CORNER[0] + 2 * streets_skill((float)$me['guard'], (int)$me['level']) + ($partner === 'bram' ? MCC_MEET_PARTNER : 0) - ['evening' => 0, 'nights' => 5, 'legend' => 12][$h['kind']];
    return ['chance' => max(15, min(MCC_MEET_CORNER[1], $n)), 'own' => $free >= 2, 'cost' => $free >= 2 ? 0 : max(20, (int)round(phone_day((int)$me['level']) * MCC_MEET_MEN / 100 / 10) * 10)];
}

/** How many of the player's own outfit are standing about. */
function meet_men(int $userid): int
{
    return count(array_filter(outfit_members($userid), fn (array $m): bool => in_array(outfit_state($m, time()), ['free', 'right'], true)));
}

/** At their table: talk, trick, corner or grab. $pick is which line, or which name. */
function meet_try(int $userid, int $id, int $n, string $how, int $pick): array|string
{
    return meet_do($userid, $id, 'near', $n, function (array &$h, array $me, array $hr, int $now) use ($userid, $how, $pick): array|string {
        $d = $h['data'];
        $r = ['how' => $how, 'ok' => false, 'money' => 0];
        if ($how === 'talk' || $how === 'trick') {
            $right = $how === 'talk' ? ($d['lines'][$pick][0] ?? null) : ($d['friends'][$pick] ?? null);
            if ($right === null) {
                return 'You open your mouth, and nothing comes out.';
            }
            $r['ok'] = random_int(1, 100) <= MCC_MEET_SURE[$how][$right === ($how === 'talk' ? $d['who']['why'] : $d['friend']) ? 0 : 1];
        } elseif ($how === 'corner') {
            $c = meet_corner($h, $me, $hr['partner'], meet_men($userid));
            if ($c['cost'] > 0 && !wallet_take($userid, 'money', $c['cost'])) {
                return 'Two men by the back door are ' . money_formatter($c['cost']) . ', in advance.';
            }
            $r['money'] = -$c['cost'];
            $r['ok'] = random_int(1, 100) <= $c['chance'];
        } elseif ($how !== 'grab') {
            return 'You will have to do something else.';
        }
        if ($r['ok']) {
            $h['play']['met']['step'] = 'theirs';
        } else {
            meet_off($h, $userid, $d['who']['temper'] === 'runs' ? 'run' : 'brawl', MCC_MEET_START['near']);
        }
        $r['then'] = $h['play']['met']['step'];
        return $r;
    });
}

/** A turning, or a blow. */
function meet_way(int $userid, int $id, int $n, string $step, string $key): array|string
{
    if ($step !== 'run' && $step !== 'brawl') {
        return 'That moment has passed.';
    }
    return meet_do($userid, $id, $step, $n, function (array &$h, array $me, array $hr, int $now) use ($userid, $key): array|string {
        global $db;
        $m = &$h['play']['met'];
        $t = meet_here($m);
        $way = $t['ways'][$key] ?? null;
        if ($way === null) {
            return 'There is no such way.';
        }
        $car = meet_car($m, $userid, true);
        $ok = random_int(1, 100) <= meet_odds($h, $way, $me, $hr['partner'], $car)['chance'];
        if ($car !== null) {
            $m['dents'] = ($m['dents'] ?? 0) + chase_dent($car, $way, $ok);
        }
        $m['turn']++;
        $m['gap'] = max($m['turn'] < MCC_MEET_STEPS[0] ? 1 : 0, min(MCC_MEET_CLOSE, $m['gap'] + ($ok ? $way['gain'] : -$way['loss'])));
        $m['last'] = [$t['id'], $key, $ok ? 1 : 0];
        if ($way['foot']) {
            $m['ride'] = '';
        }
        $brawl = $m['step'] === 'brawl';
        $r = ['ok' => $ok, 'hp' => 0, 'hospital' => 0, 'end' => ''];
        if ($brawl && !$ok) {
            $r['hp'] = -min((int)$me['hp'] - 1, (int)ceil((int)$me['maxhp'] * MCC_MEET_HURT / 100));
            $db->exec('UPDATE `users` SET `hp` = GREATEST(1, `hp` + ?) WHERE `userid` = ?', [$r['hp'], $userid]);
        }
        if ($m['turn'] >= MCC_MEET_STEPS[0]) {
            $r['end'] = $m['gap'] >= MCC_MEET_CLOSE ? 'held' : ($m['gap'] === 0 ? 'gone' : ($m['turn'] >= MCC_MEET_STEPS[1] ? ($m['gap'] >= MCC_MEET_HELD ? 'held' : 'gone') : ''));
        }
        if ($r['end'] === 'held') {
            $r['end'] = $brawl ? 'beaten' : 'held';
            $m['step'] = 'theirs';
        } elseif ($r['end'] === 'gone') {
            unset($m);
            if ($brawl) {
                $r['end'] = 'floor';
                $r['hospital'] = max(1, (int)bonus_apply(random_int(...MCC_MEET_FLOOR), $userid, 'hospital_time'));
                $db->exec('UPDATE `users` SET `hospital` = GREATEST(`hospital`, ?), `hospreason` = ? WHERE `userid` = ?', [$r['hospital'], 'Found somebody who did not want to be', $userid]);
            }
            $r['over'] = meet_slip($h, $hr, $now);
        }
        return $r;
    });
}

/** They have got away from you. If they still have somewhere to go, the trail goes on; if this was where they were waiting, it is over. True if it is over. */
function meet_slip(array &$h, array $hr, int $now): bool
{
    $h['play']['met'] = null;
    $h['play']['burned'] = $h['play']['known'];
    if (!isset($h['data']['stops'][$h['play']['known'] + 1])) {
        hunt_close($h, $hr, 'lost', $now);
        return true;
    }
    return false;
}

/** Left sitting there too long. The page calls this; true if they have gone. */
function meet_lapse(int $userid, array $h): bool
{
    $m = $h['play']['met'];
    if ($m === null || $m['step'] === 'theirs' || $m['touched'] > time() - MCC_MEET_WAIT) {
        return false;
    }
    return is_array(hunt_do($userid, $h['id'], function (array &$h, array $me, array $hr, int $now): array|string {
        $m = $h['play']['met'];
        if ($m === null || $m['step'] === 'theirs' || $m['touched'] > $now - MCC_MEET_WAIT) {
            return 'Still there.';
        }
        meet_slip($h, $hr, $now);
        return [];
    }));
}

/** What a room to hide them in costs this player: 0 with a couch in the office, or a home with a spare room. */
function meet_room(int $userid, int $pay, array $works): int
{
    global $db;
    return in_array('couch', $works, true) || (int)$db->value('SELECT `maxwill` FROM `users` WHERE `userid` = ?', [$userid], 0) >= MCC_HUNT_SPARE ? 0 : (int)round($pay * MCC_HUNT_ROOM / 1000) * 10;
}

/** Bring them in, look the other way, or hide them. */
function meet_decide(int $userid, int $id, int $n, string $how): array|string
{
    $out = meet_do($userid, $id, 'theirs', $n, function (array &$h, array $me, array $hr, int $now) use ($userid, $how): array|string {
        if (!in_array($how, ['brought', 'let', 'hid'], true)) {
            return 'They are waiting for you to say.';
        }
        $room = 0;
        if ($how === 'hid') {
            $room = meet_room($userid, $h['pay'], $hr['works']);
            if ($room > 0 && !wallet_take($userid, 'money', $room)) {
                return 'A room where nobody asks is ' . money_formatter($room) . ', and you have not got it on you.';
            }
        }
        return ['how' => $how, 'room' => $room] + hunt_close($h, $hr, $how, $now);
    });
    if (is_array($out)) {
        if ($how !== 'brought') {
            heat_add($userid, MCC_MEET_HEAT[$how], $how === 'let' ? 'were paid to look the wrong way' : 'gave a key to somebody who was wanted');
            living_deed($userid, 'hid');
        }
    }
    return $out;
}
