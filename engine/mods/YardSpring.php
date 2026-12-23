<?php
declare(strict_types=1);

/**
 * LMCodes: getting somebody out of Blackmoor. Not yourself (that is the hole under the bunk, in Inside.php): one of the eight who live there.
 *
 * THE PLAN takes the better part of a day. Whoever starts it must be on good terms with the prisoner (MCC_SPRING_LIKES), and chooses one of
 * three ways out, a four-hour watch some night in the next three days with a named guard on it, and which of four parts to take. Others are
 * asked by name, from outside or inside; a part nobody takes is done by a hired hand, at a price. Each way out leaves five turns for the
 * night, and those are the five things to get ready. Everybody in on it can run one errand every MCC_SPRING_AGAIN: outside for energy, inside
 * for nerve. Doing it carefully costs more; doing it quickly may be talked about, and talk is against you all night.
 *
 * THE NIGHT. Any of the crew can say "now" during the watch. The five turns are played in order, each by whoever has that part, who has
 * MCC_SPRING_TURN to choose; after that anybody in the crew may do it for them. A turn has a steady way, a bold way that is worse when it
 * fails and clears up trouble when it does not, and a sure way that takes a minute, of which there are only a few. Failed turns are trouble.
 * With little of it you are away. With more, whoever planned it has to choose: hold the door, leave them behind, or run for it.
 *
 * SEVEN ENDS (engine/yard/night.php). Whoever was in on it and in jail on a night that comes off walks out with the rest: the only thing here
 * that shortens a sentence. The price when it does not is on the page before anybody says yes: MCC_SPRING_PRICE minutes in a cell for those
 * who were free, and as many more as the second figure for those who were in already, under the same cap as everything in Inside.php. Nobody
 * pays it who did not join.
 *
 * WHAT IT IS WORTH. It costs whoever starts it MCC_SPRING_COST of a day's work and a hired hand's share for each part that is not taken. Two
 * days later a letter comes with MCC_SPRING_THANKS of a day's work in it, for each of the crew, once in MCC_SPRING_REST at most: about one
 * percent of a day, a day, for a full crew, and a loss for somebody who does it alone. No experience.
 *
 * Every step holds the players in it, by number, then the plan's row, then their rows in v4_yard. What falls due by itself is done by
 * yard_clock() from the first page after it, which is one comparison with a setting until then.
 */
const MCC_SPRING_LEVEL = 6;
const MCC_SPRING_LIKES = 20;               // what the prisoner must think of whoever starts it
const MCC_SPRING_SOON = 18 * 3600;         // the first watch that can be chosen
const MCC_SPRING_WATCH = 4 * 3600;
const MCC_SPRING_NIGHTS = 14;              // how many watches there are to choose from
const MCC_SPRING_AGAIN = 3 * 3600;         // between one player's errands
const MCC_SPRING_READY = 3;                // as ready as a thing can be
const MCC_SPRING_ERRAND = ['careful' => [15, 2], 'quick' => [8, 1], 'heard' => 40];       // percent of an energy bar, nerve; how often quick work is talked about
const MCC_SPRING_TURN = 480;               // seconds that a turn belongs to one person
const MCC_SPRING_STALE = 2400;             // after which a night nobody is minding plays itself out
const MCC_SPRING_ODDS = ['steady' => 44, 'bold' => 38, 'ready' => 10, 'who' => 10, 'way' => -14, 'in' => 8, 'talk' => -4, 'least' => 8, 'most' => 92];
const MCC_SPRING_MINUTES = 2;              // sure ways there is time for, and one more if the first thing was as ready as it can be
const MCC_SPRING_AWAY = 1;                 // no more trouble than this, and nobody has to choose anything
const MCC_SPRING_RUN = [74, 12, 8];        // odds of running for it: to begin with, less for each trouble, more for each minute in hand
const MCC_SPRING_PRICE = [40, 30];         // minutes, for being caught: free, and inside already
const MCC_SPRING_COST = 4;                 // percent of a day's work, to start
const MCC_SPRING_HAND = 2;                 // the same, for each part that is hired out
const MCC_SPRING_THANKS = 6;
const MCC_SPRING_LETTER = 2 * 86400;
const MCC_SPRING_OUT = 7 * 86400;          // how long somebody stays out before they are back
const MCC_SPRING_REST = 5 * 86400;
const MCC_SPRING_GOOD = ['clean', 'loud', 'door'];

/** The guard on the wall in a watch, and how much harder he makes everything that night. */
function spring_guard(int $watch): string
{
    return ['ferrule', 'colley', 'oddy', 'prewett'][art_random(intdiv($watch, MCC_SPRING_WATCH) * 29 + 3)(0, 3)];
}

function spring_hard(string $guard): int
{
    return ['ferrule' => -12, 'colley' => -7, 'oddy' => -5, 'prewett' => 0][$guard];
}

/** The watches that can be chosen now. */
function spring_watches(?int $now = null): array
{
    $first = (int)ceil((($now ?? time()) + MCC_SPRING_SOON) / MCC_SPRING_WATCH) * MCC_SPRING_WATCH;
    return array_map(fn (int $i): int => $first + $i * MCC_SPRING_WATCH, range(0, MCC_SPRING_NIGHTS - 1));
}

/** The turns of the night for a way out, in order: the six, without the one it does not need. */
function spring_turns(string $way): array
{
    $n = yard_words('night');
    return array_values(array_diff(array_keys($n['turns']), [$n['ways'][$way][2]]));
}

/** Fill in {who} and what goes with them, and {holder}. Plain text in, plain text out. */
function spring_say(string $text, string $who, string $holder = 'Somebody'): string
{
    $p = yard_person($who);
    [$he, $him, $his] = $p['he'];
    return strtr($text, ['{who}' => $p['name'], '{name}' => $p['name'], '{they}' => $he, '{They}' => ucfirst($he), '{them}' => $him, '{their}' => $his, '{holder}' => $holder]);
}

function spring_row(int $id, bool $lock = false): ?array
{
    global $db;
    $r = $db->row('SELECT * FROM `v4_springs` WHERE `id` = ?' . ($lock ? ' FOR UPDATE' : ''), [$id]);
    if ($r === null) {
        return null;
    }
    foreach ($r as $k => $v) {
        $r[$k] = in_array($k, ['who', 'way', 'state', 'ending'], true) ? (string)$v : (in_array($k, ['ready', 'log'], true) ? (json_decode((string)$v, true) ?: []) : (int)$v);
    }
    return $r;
}

/** $lock reads them as they are now, not as they were when the transaction began to wait for its turn.
 * Everybody in on it, and asked: userid => ['part', 'next_at', 'errands', 'username', 'level', 'jail', 'hospital']. */
function spring_crew(int $id, bool $lock = false): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `c`.*, `u`.`username`, `u`.`level`, `u`.`jail`, `u`.`hospital` FROM `v4_spring_crew` AS `c` INNER JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid` WHERE `c`.`spring` = ? ORDER BY `c`.`userid`' . ($lock ? ' FOR UPDATE' : ''), [$id]) as $r) {
        $out[(int)$r['userid']] = ['part' => (string)$r['part'], 'username' => (string)$r['username']] + array_map('intval', $r);
    }
    return $out;
}

/** Those of them who said yes. */
function spring_in(array $crew): array
{
    return array_filter($crew, fn (array $c): bool => $c['part'] !== '');
}

function spring_keep(array $s, array $was): void
{
    global $db;
    $set = [];
    foreach ($was as $k => $v) {
        if ($s[$k] !== $v) {
            $set[$k] = is_array($s[$k]) ? json_encode($s[$k]) : $s[$k];
        }
    }
    if ($set) {
        $db->run('UPDATE `v4_springs` SET `' . implode('` = ?, `', array_keys($set)) . '` = ? WHERE `id` = ?', [...array_values($set), $s['id']]);
    }
}

/** Something will have to be done at $at. */
function yard_due(int $at): void
{
    global $db;
    $db->run("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_yard_due' AND (`conf_value` = '0' OR CAST(`conf_value` AS UNSIGNED) > ?)", [(string)$at, $at]);
}

/** What is true of a player's place in all this: the plan they are in, and the ones they have been asked to join. */
function spring_mine(int $userid): array
{
    global $db;
    $out = ['in' => null, 'asked' => []];
    foreach ($db->all("SELECT `c`.`spring`, `c`.`part`, `s`.`who`, `s`.`way`, `s`.`night`, `u`.`username` FROM `v4_spring_crew` AS `c` INNER JOIN `v4_springs` AS `s` ON `s`.`id` = `c`.`spring` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`by_id` WHERE `c`.`userid` = ? AND `s`.`state` IN ('plan', 'night', 'end')", [$userid]) as $r) {
        $r['part'] !== '' ? $out['in'] = (int)$r['spring'] : $out['asked'][] = $r;
    }
    return $out;
}

/**
 * One step in a plan: the crew are held by number, then the plan. $work gets the plan by reference, the crew, and a list to put things
 * into that are to happen once it is all written down; it returns a card, or a plain sentence when it cannot be done.
 */
function spring_do(int $userid, int $id, callable $work): string
{
    global $db;
    $no = '';
    $out = '';
    $after = [];
    $db->attempt(function () use ($db, $userid, $id, $work, &$no, &$out, &$after): bool {
        $no = $out = '';
        $after = [];
        players_lock($userid, ...array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_spring_crew` WHERE `spring` = ?', [$id]), 'userid')));
        $s = $was = spring_row($id, true);
        if ($s === null) {
            $no = 'There is no such plan.';
            return false;
        }
        $said = $work($s, spring_crew($id, true), $after);
        if (!str_starts_with($said, '<section')) {
            $no = $said;
            return false;
        }
        spring_keep($s, $was);
        $out = $said;
        return true;
    });
    if ($no !== '') {
        return play_outcome('info', 'Not now', e($no));
    }
    foreach ($after as $do) {
        $do();
    }
    return $out;
}

/** Why this player cannot start one, or null. */
function spring_bar(array $ir, array $y): ?string
{
    $on = crisis_on();
    return match (true) {
        (int)$ir['level'] < MCC_SPRING_LEVEL => 'Nobody at Blackmoor would trust their neck to somebody under level ' . MCC_SPRING_LEVEL . '.',
        $on !== null && $on['what'] === 'breakout' => 'Two hundred and fourteen of them have just walked out of the gate by themselves. Let it settle.',
        $y['springing'] > 0 => 'You are in on one already.',
        $y['rest_until'] > time() => 'They are looking hard at everybody who was near it last time. Try again ' . date('l', $y['rest_until']) . '.',
        !array_filter(array_keys(yard_words('folk')), fn (string $w): bool => spring_may($y, $w)) => 'It has to be somebody who trusts you, and that is made inside. When one of the eight is on good terms with you, you will be able to ask.',
        default => null,
    };
}

/** Would they come if this player asked? */
function spring_may(array $y, string $who): bool
{
    return (yard_person($who)['crowd'] ?? '') !== '' && ($y['folk'][$who]['s'] ?? 0) >= MCC_SPRING_LIKES && !yard_out($y, $who);
}

function spring_cost(int $level): int
{
    return days_share(MCC_SPRING_COST, $level);
}

/** Start one. Returns the card. */
function spring_open(array $ir, string $who, string $way, int $night, string $part): string
{
    global $db;
    $me = (int)$ir['userid'];
    $n = yard_words('night');
    $no = '';
    $cost = spring_cost((int)$ir['level']);
    $done = $db->attempt(function () use ($db, $ir, $me, $who, $way, $night, $part, $n, $cost, &$no): bool {
        $no = '';
        players_lock($me);
        $y = $was = yard_row($me, true);
        $no = (string)spring_bar($ir, $y);
        if ($no === '') {
            $no = match (true) {
                !spring_may($y, $who) => 'They would not come, if you asked.',
                !isset($n['ways'][$way], $n['parts'][$part]) => 'Choose a way out, and a part.',
                !in_array($night, spring_watches(), true) => 'That watch cannot be had. Choose another.',
                !wallet_take($me, 'money', $cost) => 'You need ' . money_formatter($cost) . ' on you.',
                default => '',
            };
        }
        if ($no !== '') {
            return false;
        }
        $id = $db->insert('v4_springs', ['by_id' => $me, 'who' => $who, 'way' => $way, 'made' => time(), 'night' => $night, 'ready' => json_encode((object)array_fill_keys(spring_turns($way), 0))]);
        $db->insert('v4_spring_crew', ['spring' => $id, 'userid' => $me, 'part' => $part]);
        $y['springing'] = $id;
        yard_save($y, $was);
        yard_due($night);
        return true;
    });
    return !$done ? play_outcome('info', 'Not now', e($no)) : play_outcome('win', spring_say('{who} has been told', $who), spring_say('It went in under a stamp. The answer came back the same way: "Bring a coat." Now there are five things to get ready, and somebody to get ready with.', $who), ['money' => -$cost]);
}

/** Ask somebody in, by name or number. */
function spring_ask(int $userid, int $id, string $name): string
{
    global $db;
    $them = player_find($name);
    return spring_do($userid, $id, function (array &$s, array $crew, array &$after) use ($db, $userid, $name, $them): string {
        if ($s['by_id'] !== $userid || $s['state'] !== 'plan') {
            return 'It is not yours to ask people into, or it is too late to.';
        }
        $to = (int)($them['userid'] ?? 0);
        if ($to === 0 || $to === $userid || isset($crew[$to])) {
            return $to === 0 ? 'Nobody knows that name.' : 'They know about it.';
        }
        if (count($crew) >= 8) {
            return 'Eight people know. That is five too many as it is.';
        }
        if ($db->value('SELECT 1 FROM `v4_residents` WHERE `userid` = ?', [$to]) !== null) {
            return 'Residents have their own troubles. Ask a player, or hire a hand.';
        }
        if (kin_same_hand($userid, $to) || $db->value('SELECT 1 FROM `blacklist` WHERE `bl_ADDER` = ? AND `bl_ADDED` = ? LIMIT 1', [$to, $userid]) !== null) {
            return 'They would not do it with you.';
        }
        if (!perk_use($userid, 'spring_ask', 8)) {
            return 'You have asked enough people for one day.';
        }
        $db->insert('v4_spring_crew', ['spring' => $s['id'], 'userid' => $to]);
        $after[] = fn () => event_add($to, "<a href='viewuser.php?u={$userid}'>" . e($crew[$userid]['username']) . '</a> wants you in on something at Blackmoor. <a href="breakout.php">Hear about it</a>');
        return play_outcome('info', 'Asked', 'They will find a note about it. It has gone no further than that.');
    });
}

/** Say yes to a part, or no to all of it. */
function spring_answer(int $userid, int $id, string $part): string
{
    global $db;
    $n = yard_words('night');
    return spring_do($userid, $id, function (array &$s, array $crew, array &$after) use ($db, $userid, $part, $n): string {
        if (!isset($crew[$userid]) || $crew[$userid]['part'] !== '') {
            return 'Nobody has asked you.';
        }
        if ($part === 'no') {
            $db->run('DELETE FROM `v4_spring_crew` WHERE `spring` = ? AND `userid` = ?', [$s['id'], $userid]);
            return play_outcome('info', 'You never heard about it', 'That is all that anybody can ask.');
        }
        if ($s['state'] !== 'plan' || !isset($n['parts'][$part])) {
            return 'It is too late to come in on that.';
        }
        if (in_array($part, array_column($crew, 'part'), true)) {
            return 'That part has gone. Choose another.';
        }
        $y = $was = yard_row($userid, true);
        if ($y['springing'] > 0 || $y['rest_until'] > time()) {
            return $y['springing'] > 0 ? 'You are in on one already.' : 'You were near the last one. Give it a few days.';
        }
        $db->run('UPDATE `v4_spring_crew` SET `part` = ? WHERE `spring` = ? AND `userid` = ?', [$part, $s['id'], $userid]);
        $y['springing'] = $s['id'];
        yard_save($y, $was);
        $by = $s['by_id'];
        $name = $crew[$userid]['username'];
        $after[] = fn () => event_add($by, "<a href='viewuser.php?u={$userid}'>" . e($name) . '</a> is in: ' . $n['parts'][$part][3] . '. <a href="breakout.php">The plan</a>');
        return play_outcome('win', 'You are in', 'You are ' . $n['parts'][$part][3] . '. Nobody shakes hands. Somebody gives you a cup of tea.');
    });
}

/** Walk away from it while it is still a plan. If whoever started it goes, it is off. */
function spring_leave(int $userid, int $id): string
{
    global $db;
    return spring_do($userid, $id, function (array &$s, array $crew, array &$after) use ($db, $userid): string {
        if ($s['state'] !== 'plan' || ($crew[$userid]['part'] ?? '') === '') {
            return 'It is too late to walk away from.';
        }
        if ($s['by_id'] === $userid) {
            spring_off($s, $crew, $after, 'has called it off');
            return play_outcome('info', 'It is off', 'Everybody has been told. The rope will do for washing.');
        }
        $db->run('DELETE FROM `v4_spring_crew` WHERE `spring` = ? AND `userid` = ?', [$s['id'], $userid]);
        $db->run('UPDATE `v4_yard` SET `springing` = 0 WHERE `userid` = ?', [$userid]);
        $by = $s['by_id'];
        $name = $crew[$userid]['username'];
        $after[] = fn () => event_add($by, e($name) . ' is out of the business at Blackmoor. <a href="breakout.php">The plan</a>');
        return play_outcome('info', 'You are out of it', 'You were never there. You have been told so.');
    });
}

/** It is over without a night: nobody is hurt, and nothing comes back. */
function spring_off(array &$s, array $crew, array &$after, string $why): void
{
    global $db;
    $s['state'] = 'off';
    $s['closed'] = time();
    $who = yard_person($s['who'])['name'];
    foreach (spring_in($crew) as $id => $c) {
        $db->run('UPDATE `v4_yard` SET `springing` = 0 WHERE `userid` = ? AND `springing` = ?', [$id, $s['id']]);
        $after[] = fn () => event_add($id, e($crew[$s['by_id']]['username'] ?? 'Somebody') . " {$why}: getting " . e($who) . ' out of Blackmoor. Nobody was hurt.');
    }
}

// ---- getting ready

/** Run one errand: 'careful' or 'quick'. */
function spring_errand(int $userid, int $id, string $turn, string $how): string
{
    global $db;
    return spring_do($userid, $id, function (array &$s, array $crew, array &$after) use ($db, $userid, $turn, $how): string {
        $me = $crew[$userid] ?? null;
        if ($me === null || $me['part'] === '' || $s['state'] !== 'plan') {
            return 'There is nothing for you to get ready.';
        }
        if (!isset($s['ready'][$turn]) || !in_array($how, ['careful', 'quick'], true)) {
            return 'Say what you are getting ready, and how.';
        }
        if ($s['ready'][$turn] >= MCC_SPRING_READY) {
            return 'That is as ready as it can be. Leave it alone.';
        }
        if ($me['next_at'] > time()) {
            return 'You have only just been about it. Be seen doing something else for a while.';
        }
        if ($me['hospital'] > 0) {
            return 'Not from a hospital bed.';
        }
        [$energy, $nerve] = MCC_SPRING_ERRAND[$how];
        $in = $me['jail'] > 0;
        if ($in) {
            $p = $was = inside_open($userid);
            if ((int)$p['nerve'] < $nerve) {
                return "That takes {$nerve} nerve. You have {$p['nerve']}.";
            }
            $p['nerve'] -= $nerve;
            inside_save($p, $was);
        } else {
            $cost = (int)max(1, round((int)$db->value('SELECT `maxenergy` FROM `users` WHERE `userid` = ?', [$userid], 100) * $energy / 100));
            if (!bar_spend($userid, 'energy', $cost)) {
                return "That takes {$cost} energy.";
            }
        }
        $s['ready'][$turn]++;
        $db->run('UPDATE `v4_spring_crew` SET `next_at` = ?, `errands` = `errands` + 1 WHERE `spring` = ? AND `userid` = ?', [time() + MCC_SPRING_AGAIN, $s['id'], $userid]);
        $t = yard_words('night')['turns'][$turn];
        $heard = $how === 'quick' && random_int(1, 100) <= MCC_SPRING_ERRAND['heard'];
        $s['talk'] = min(6, $s['talk'] + ($heard ? 1 : 0));
        return play_outcome($heard ? 'info' : 'win', e($t[$in ? 'in' : 'out'][0]), e(spring_say($t[$in ? 'in' : 'out'][1], $s['who'])) . ($heard ? ' <b>But it has been noticed.</b> ' . e($t['heard']) : ''), $in ? [] : ['energy' => -$cost]);
    });
}

// ---- the night

/** What a turn's odds are made of, in points: ['The steady way' => 44, ...]; 'sure' is not asked about. */
function spring_parts(array $s, array $crew, string $turn, string $how): array
{
    $c = MCC_SPRING_ODDS;
    $n = yard_words('night');
    $him = yard_person($s['who']);
    $holder = array_filter(spring_in($crew), fn (array $m): bool => $m['part'] === $n['turns'][$turn]['part']);
    $parts = [$how === 'bold' ? 'The bold way' : 'The steady way' => $c[$how], 'How ready it is' => $c['ready'] * (int)($s['ready'][$turn] ?? 0)];
    $parts[$him['name']] = $him['night'][0] === $turn ? $c['who'] : ($him['night'][1] === $turn ? -$c['who'] : 0);
    $parts[$n['ways'][$s['way']][0]] = $n['ways'][$s['way']][3] === $turn ? $c['way'] : 0;
    $parts['Somebody who is in there'] = $n['turns'][$turn]['part'] === 'inside' && $holder && reset($holder)['jail'] > 0 ? $c['in'] : 0;
    $guard = spring_guard($s['night']);
    $parts[yard_person($guard)['name'] . ' is on'] = spring_hard($guard);
    $parts['Talk'] = $c['talk'] * $s['talk'];
    return array_filter($parts);
}

function spring_odds(array $parts): int
{
    return max(MCC_SPRING_ODDS['least'], min(MCC_SPRING_ODDS['most'], array_sum($parts)));
}

/** What is happening at a turn of this night: always the same for the same night. */
function spring_scene(array $s, int $i): array
{
    $turn = spring_turns($s['way'])[$i];
    $all = yard_words('night')['turns'][$turn]['turns'];
    return $all[art_random($s['id'] * 101 + $i * 17 + $s['made'] % 997)(0, count($all) - 1)];
}

/** Who has a turn: a player's number, or 0 for a hired hand. */
function spring_whose(array $crew, string $turn): int
{
    $part = yard_words('night')['turns'][$turn]['part'];
    foreach (spring_in($crew) as $id => $c) {
        if ($c['part'] === $part) {
            return $id;
        }
    }
    return 0;
}

/** The parts nobody in the crew has, and what hiring them out comes to for whoever says "now". */
function spring_hired(array $s, array $crew): array
{
    $need = array_unique(array_map(fn (string $t): string => yard_words('night')['turns'][$t]['part'], spring_turns($s['way'])));
    return array_values(array_diff($need, array_column($crew, 'part')));
}

/** "Now." */
function spring_go(int $userid, int $id): string
{
    return spring_do($userid, $id, function (array &$s, array $crew, array &$after) use ($userid): string {
        $now = time();
        if (($crew[$userid]['part'] ?? '') === '' || $s['state'] !== 'plan') {
            return 'It has started, or it is not yours to start.';
        }
        if ($now < $s['night'] || $now >= $s['night'] + MCC_SPRING_WATCH) {
            return 'It is not the night yet.';
        }
        if ($crew[$userid]['hospital'] > 0) {
            return 'Not from a hospital bed.';
        }
        $cost = count(spring_hired($s, $crew)) * days_share(MCC_SPRING_HAND, $crew[$userid]['level']);
        if ($cost > 0 && !wallet_take($userid, 'money', $cost)) {
            return 'The hired hands want ' . money_formatter($cost) . ' first.';
        }
        $s['state'] = 'night';
        $s['turn'] = 0;
        $s['due'] = $now + MCC_SPRING_TURN;
        $s['spare'] = MCC_SPRING_MINUTES + (($s['ready'][spring_turns($s['way'])[0]] ?? 0) >= MCC_SPRING_READY ? 1 : 0);
        yard_due($s['due'] + MCC_SPRING_STALE);
        foreach (array_keys(spring_in($crew)) as $c) {
            if ($c !== $userid) {
                $after[] = fn () => event_add($c, 'It is tonight. It is now. <a href="breakout.php">Blackmoor</a>');
            }
        }
        return play_outcome('info', 'Now', 'Nobody says anything else.', ['money' => -$cost]);
    });
}

/** One turn, in one of its ways. $i is the turn that the page was drawn with. */
function spring_act(int $userid, int $id, int $i, string $how): string
{
    return spring_do($userid, $id, function (array &$s, array $crew, array &$after) use ($userid, $i, $how): string {
        if (($crew[$userid]['part'] ?? '') === '') {
            return 'You are not in on this.';
        }
        if ($s['state'] !== 'night' || $s['turn'] !== $i) {
            return 'That moment has gone by.';
        }
        $whose = spring_whose($crew, spring_turns($s['way'])[$i]);
        if ($whose !== 0 && $whose !== $userid && $s['due'] > time()) {
            return 'That is for ' . $crew[$whose]['username'] . ' to choose. If they are not here by ' . date('H:i', $s['due']) . ', somebody else may.';
        }
        if (!in_array($how, ['steady', 'bold', 'sure'], true)) {
            return 'Say how.';
        }
        if ($how === 'sure' && $s['spare'] < 1) {
            return 'There is no time left for that.';
        }
        [$tone, $title, $text] = spring_play($s, $crew, $how, $userid, $after);
        return play_outcome($tone, e($title), e($text));
    });
}

/** Play a turn, and move the night on. Returns [tone, title, text]. */
function spring_play(array &$s, array $crew, string $how, int $by, array &$after): array
{
    $turn = spring_turns($s['way'])[$s['turn']];
    $scene = spring_scene($s, $s['turn']);
    $way = $scene[['steady' => 1, 'bold' => 2, 'sure' => 3][$how]];
    $won = $how === 'sure' || random_int(1, 100) <= spring_odds(spring_parts($s, $crew, $turn, $how));
    if ($how === 'sure') {
        $s['spare']--;
    } elseif (!$won) {
        $s['trouble'] += $how === 'bold' ? 2 : 1;
    } elseif ($how === 'bold') {
        $s['trouble'] = max(0, $s['trouble'] - 1);
    }
    $s['log'][] = [$s['turn'], $how, $won ? 1 : 0, $by];
    $s['turn']++;
    $s['due'] = time() + MCC_SPRING_TURN;
    if ($s['turn'] >= count(spring_turns($s['way']))) {
        if ($s['trouble'] <= MCC_SPRING_AWAY) {
            spring_end($s, $crew, spring_quiet_end($s), 0, $after);
        } else {
            $s['state'] = 'end';
        }
    }
    yard_due(time() + MCC_SPRING_STALE);
    return [$won ? 'win' : 'lose', spring_say($way[0], $s['who']), spring_say($won ? $way[1] : $way[2], $s['who'])];
}

/** A quiet night is not always the end that was planned: they may not want to go, and in the dark one head is much like another. */
function spring_quiet_end(array $s): string
{
    $first = spring_turns($s['way'])[0];
    return match (true) {
        ($s['ready'][$first] ?? 0) === 0 && random_int(1, 100) <= 30 => 'wrong',
        random_int(1, 100) <= 8 => 'stayed',
        default => 'clean',
    };
}

function spring_run_odds(array $s): int
{
    [$from, $each, $minute] = MCC_SPRING_RUN;
    return max(10, min(90, $from - $each * $s['trouble'] + $minute * $s['spare']));
}

/** The last choice, by whoever planned it: 'hold' the door, 'leave' them, or 'run'. After a while anybody may choose, but nobody can choose to be the one left behind except for themselves. */
function spring_choose(int $userid, int $id, string $what): string
{
    return spring_do($userid, $id, function (array &$s, array $crew, array &$after) use ($userid, $what): string {
        if (($crew[$userid]['part'] ?? '') === '' || $s['state'] !== 'end') {
            return 'That moment has gone by.';
        }
        if ($s['by_id'] !== $userid && $s['due'] > time() && $what !== 'hold') {
            return 'That is for ' . $crew[$s['by_id']]['username'] . ' to choose. All that you can choose is to hold the door.';
        }
        if (!in_array($what, ['hold', 'leave', 'run'], true)) {
            return 'There is no other way.';
        }
        $ending = $what === 'hold' ? 'door' : ($what === 'leave' ? 'left' : (random_int(1, 100) <= spring_run_odds($s) ? 'loud' : 'caught'));
        spring_end($s, $crew, $ending, $what === 'hold' ? $userid : 0, $after);
        $told = spring_told($s, $crew);
        return play_outcome(match ($ending) { 'loud' => 'jackpot', 'door' => 'win', 'left' => 'info', default => 'lose' }, e($told[0]), 'It is over.');
    });
}

/** How it finished, told: [headline, words]. Always told the same way for the same night. */
function spring_told(array $s, array $crew): array
{
    $holder = 'Somebody';
    foreach ($s['log'] as $l) {
        $holder = $l[0] === 'door' ? ($crew[$l[1]]['username'] ?? 'Somebody') : $holder;
    }
    $e = yard_words('night')['ends'][$s['ending']];
    return [spring_say($e[0], $s['who'], $holder), spring_say($e[1][$s['id'] % count($e[1])], $s['who'], $holder)];
}

/** The end of it, for everybody at once. Their rows in users are held already. */
function spring_end(array &$s, array $crew, string $ending, int $holder, array &$after): void
{
    global $db;
    $now = time();
    $s['state'] = 'done';
    $s['ending'] = $ending;
    $s['closed'] = $now;
    if ($holder > 0) {
        $s['log'][] = ['door', $holder];
    }
    $good = in_array($ending, MCC_SPRING_GOOD, true);
    $him = yard_person($s['who']);
    [$title] = spring_told($s, $crew);
    foreach (spring_in($crew) as $id => $c) {
        [$p, $y] = $was = yard_open($id);
        $jail = 0;
        if ($ending === 'caught' || $id === $holder) {
            if ($c['jail'] > 0) {
                $jail = inside_time($p, MCC_SPRING_PRICE[1]);
            } else {
                $jail = law_jail($id, MCC_SPRING_PRICE[0], $ending === 'caught' ? 'Found at Blackmoor, coming in' : 'Held a door at Blackmoor');
            }
        } elseif ($good && $c['jail'] > 0) {
            $db->exec("UPDATE `users` SET `jail` = 0, `jail_reason` = '' WHERE `userid` = ? AND `jail` > 0", [$id]);
            $p['jail'] = $p['seen_jail'] = 0;
        }
        yard_feel($y, $s['who'], ['clean' => 20, 'loud' => 22, 'door' => 24, 'left' => -45, 'stayed' => 8, 'wrong' => -4, 'caught' => 6][$ending], "b.{$ending}");
        if ($good) {
            $y['folk'][$s['who']]['o'] = $now + MCC_SPRING_OUT;
            $y['cell']["o_{$s['who']}"] = $y['sentence'];
            $y['sprung']++;
            $db->insert('v4_yard_post', ['userid' => $id, 'who' => $s['who'], 'due' => $now + MCC_SPRING_LETTER]);
            yard_due($now + MCC_SPRING_LETTER);
        }
        $y['springing'] = 0;
        $y['rest_until'] = $now + MCC_SPRING_REST;
        inside_save($p, $was[0]);
        yard_save($y, $was[1]);
        $after[] = function () use ($id, $good, $ending, $him, $title, $jail, $s): void {
            event_add($id, e($title) . '. ' . ($jail > 0 ? "It is {$jail} minutes in a cell for you. " : '') . "<a href='breakout.php?n={$s['id']}'>How it went</a>");
            if ($good) {
                progress_add($id, 'sprung');
                living_deed($id, 'sprung', 1, $him['name'], 'yard:' . $s['who']);
                $jail === 0 ? heat_add($id, $ending === 'clean' ? 8 : 26, 'got ' . $him['name'] . ' out of Blackmoor') : null;
            }
        };
    }
    $line = yard_words('night')['ends'][$ending][2];
    $by = $s['by_id'];
    $line !== '' ? $after[] = fn () => wire_post('crime', $by, spring_say($line, $s['who'])) : null;
}

// ---- what happens by itself

/** Runs as each page draws its skyline, and is almost always one comparison with a setting. */
function yard_clock(array $ir): string
{
    global $db, $set;
    $due = (string)($set['engine_yard_due'] ?? '0');
    if ($due !== '0' && (int)$due <= time() && $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_yard_due' AND `conf_value` = ?", [(string)(time() + 60), $due]) === 1) {
        yard_overdue(time());
    }
    return '';
}

/** Letters whose day has come, watches that have begun or gone by, and nights nobody is minding. */
function yard_overdue(int $now): void
{
    global $db;
    foreach ($db->all('SELECT * FROM `v4_yard_post` WHERE `due` <= ? ORDER BY `due` LIMIT 20', [$now]) as $l) {
        $db->transaction(function () use ($db, $l): void {
            if ($db->exec('DELETE FROM `v4_yard_post` WHERE `id` = ?', [$l['id']]) === 1 && ($level = $db->value('SELECT `level` FROM `users` WHERE `userid` = ?', [$l['userid']])) !== null) {
                $sum = days_share(MCC_SPRING_THANKS, (int)$level);
                wallet_give((int)$l['userid'], 'money', $sum);
                event_add((int)$l['userid'], 'A letter, from ' . e(yard_person($l['who'])['name']) . ', with no address: &quot;' . e(yard_person($l['who'])['letter']) . '&quot; There is ' . money_formatter($sum) . ' folded up in it.');
            }
        });
    }
    foreach ($db->all("SELECT `id`, `by_id` FROM `v4_springs` WHERE `state` IN ('plan', 'night', 'end') AND ((`state` = 'plan' AND `night` <= ?) OR (`state` <> 'plan' AND `due` <= ?)) ORDER BY `night` LIMIT 12", [$now, $now - MCC_SPRING_STALE]) as $r) {
        spring_do((int)$r['by_id'], (int)$r['id'], function (array &$s, array $crew, array &$after) use ($now): string {
            if ($s['state'] === 'plan' && $s['night'] + MCC_SPRING_WATCH <= $now) {
                if ($s['put_off'] >= 1) {
                    spring_off($s, $crew, $after, 'did not turn up, twice');
                } else {                                               // the same watch tomorrow, and people have begun to wonder
                    $s['put_off']++;
                    $s['talk'] = min(6, $s['talk'] + 2);
                    $s['told'] = 0;
                    while ($s['night'] + MCC_SPRING_WATCH <= $now) {
                        $s['night'] += 86400;
                    }
                    foreach (array_keys(spring_in($crew)) as $c) {
                        $after[] = fn () => event_add($c, 'Nobody said "now", and the watch has gone by. It is put off to ' . date('l, H:i', $s['night']) . ', and there is talk. <a href="breakout.php">The plan</a>');
                    }
                }
            } elseif ($s['state'] === 'plan' && $s['night'] <= $now && $s['told'] === 0) {
                $s['told'] = 1;
                foreach (array_keys(spring_in($crew)) as $c) {
                    $after[] = fn () => event_add($c, 'It is the night. The watch at Blackmoor changes at ' . date('H:i', $s['night'] + MCC_SPRING_WATCH) . '. <a href="breakout.php">Somebody has to say "now"</a>');
                }
            } elseif ($s['state'] === 'night' && $s['due'] <= $now - MCC_SPRING_STALE) {
                while ($s['state'] === 'night') {
                    spring_play($s, $crew, 'steady', 0, $after);
                }
                $s['state'] === 'end' ? spring_end($s, $crew, random_int(1, 100) <= spring_run_odds($s) ? 'loud' : 'caught', 0, $after) : null;
            } elseif ($s['state'] === 'end' && $s['due'] <= $now - MCC_SPRING_STALE) {
                spring_end($s, $crew, random_int(1, 100) <= spring_run_odds($s) ? 'loud' : 'caught', 0, $after);
            } else {
                return 'Not yet.';
            }
            return '<section></section>';
        });
    }
    $next = $db->row("SELECT (SELECT MIN(`due`) FROM `v4_yard_post`) AS `a`, (SELECT MIN(IF(`told` = 0, `night`, `night` + " . MCC_SPRING_WATCH . ")) FROM `v4_springs` WHERE `state` = 'plan') AS `b`, (SELECT MIN(`due`) + " . MCC_SPRING_STALE . " FROM `v4_springs` WHERE `state` IN ('night', 'end')) AS `c`") ?? [];
    $next = array_map('intval', array_filter($next, fn ($v): bool => $v !== null));
    $db->run("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_yard_due'", [(string)($next ? max(time() + 1, min($next)) : 0)]);
}

$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'yard_clock');
