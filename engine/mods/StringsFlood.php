<?php
declare(strict_types=1);

/**
 * LMCodes: a city under water, and what the others say to the people who come out of it (Strings.php).
 *
 * THE WATER rises for six hours, stands for a day and takes half a day to go. For a day after that people make up their minds about going home. All of it by the time, so a game that stood
 * still finds the water where it ought to be.
 *
 * WHO LEAVES is settled at the start, in one statement: a part of the residents who live there, sooner or later by temper, whole gangs more or less together. A Don does not leave, nor does
 * anybody a player is counting on: a lodger, somebody on a player's pay, somebody with a bid or a job open with one (MCC_FLOOD_FREE).
 *
 * WHAT A CITY SAYS is up to its Don: their party, their temper, their policy, whether they have broken a promise, the money in the Hall, how trade is, how full it is getting, what the gangs
 * there want and how many have been sent away (string_gate_score()). Out of it comes one of MCC_GATES. They look again every hour, and may change their mind twice; a new Don may once more.
 * A city without a Don does what a caretaker does: half as many as there is room for, with a form.
 *
 * A PLAYER WHO IS DON is asked nothing and pays for nothing: that city takes in a fair share, and nobody there says it was their doing. They may say something else (string_gate_player()).
 *
 * WHO COMES tries the city that looks best to them, and the next one if that one will not have them. Whoever is let in lives there: they have left their post, and look for another by the
 * ordinary rules. A gang that knows a way in takes money for it. A few with a temper climb: half of them meet somebody on the other side, and that is a fight like any other, and half
 * of them a cell. Whoever has tried enough sits on the embankment. Some hours after somebody is let in they look for work and for a gang there (string_flood_settle()). When the water is gone
 * most go home and some stay. If the game stands still meanwhile, the day they have for it begins where it left off.
 *
 * WHAT IT DOES TO THE DONS. Clout when it is over, votes while it is on and for a week after (string_votes()), and a grudge between a gang that stood on a wall and one that stood under it.
 */
const MCC_FLOOD_TIMES = [6 * 3600, 30 * 3600, 42 * 3600, 66 * 3600];      // from the start: high water, it begins to go, it is gone, it is over
const MCC_FLOOD_GO = [40, 1200];                 // how many in a hundred leave, and the most there can be
const MCC_FLOOD_BATCH = 8;                       // people at a time, in one transaction
const MCC_FLOOD_SHARE = 11;                      // of a hundred who have to leave, how many a city has room for: more than one or two of them are wanted whoever is under water
const MCC_FLOOD_SETTLE = [2 * 3600, 9 * 3600];   // seconds until somebody who was let in looks for work and for company
const MCC_FLOOD_LATE = 3600;                     // a look that comes later than this was the game standing still, and is not taken off the time to go home
const MCC_FLOOD_TRIES = 4;                       // gates before the embankment
const MCC_FLOOD_TOLL = [2, 5, 500, 25000];       // percent of what they have on them, the most for one of them, and the most a city can make
const MCC_FLOOD_WAY = [300, 1500];               // dollars for a way round a gate
const MCC_FLOOD_WAYS = ['shut' => 20, 'guard' => 10];                     // in a hundred, that somebody knows one
const MCC_FLOOD_HURT = 25;                       // people hurt or put in a cell at one gate, and after that nobody climbs
const MCC_FLOOD_TRADE = ['rising' => -35, 'high' => -70, 'falling' => -35];
const MCC_FLOOD_LINES = 18;                      // lines in the city's record from one flood
const MCC_GATES = [                              // answer => [what it is called, how warm it is, what it is worth to the Don when it is over]
    'open' => ['The gates are open', 4, 12],
    'quota' => ['So many and no more', 3, 5],
    'toll' => ['For a price', 2, 3],
    'shut' => ['Shut', 1, -4],
    'guard' => ['Shut, with guards on the wall', 0, -10],
];
/** What people make of an answer when they vote, by temper: only of a resident, and a point or three among many. */
const MCC_GATE_VOTES = [
    'open' => ['kind' => 3, 'nervy' => -2, 'hot' => -2, 'cold' => -1],
    'quota' => ['kind' => 1, 'cold' => 1],
    'toll' => ['sly' => 2, 'kind' => -1, 'proud' => -1],
    'shut' => ['kind' => -3, 'nervy' => 2, 'hot' => 2, 'cold' => 1, 'proud' => 1],
    'guard' => ['kind' => -4, 'hot' => 3, 'nervy' => 1],
];
/** Nobody a player is counting on, nobody with a lot or an office at stake. `r` is the resident. */
const MCC_FLOOD_FREE = MCC_STRING_FREE . ' AND ' . MCC_RESIDENT_FREE_SQL;

/** The same, and nobody who sits beside a player: in a gang with one in it, or at a post in a company with one at another. As SQL about `r` and `u`. Two small queries. */
function string_flood_free_sql(): string
{
    global $db;
    $gangs = array_column($db->all('SELECT DISTINCT `x`.`gang` FROM `v4_resident_gangs` AS `x` INNER JOIN `users` AS `p` ON `p`.`gang` = `x`.`gang` AND `p`.`user_level` <> 0'), 'gang');
    $crew = array_column($db->all('SELECT DISTINCT `s`.`userid` FROM `v4_firm_staff` AS `q` INNER JOIN `users` AS `p` ON `p`.`userid` = `q`.`userid` AND `p`.`user_level` <> 0 INNER JOIN `v4_firm_staff` AS `s` ON `s`.`firm` = `q`.`firm`'), 'userid');
    return MCC_FLOOD_FREE . ($gangs ? ' AND `u`.`gang` NOT IN (' . implode(', ', array_map('intval', $gangs)) . ')' : '') . ($crew ? ' AND `u`.`userid` NOT IN (' . implode(', ', array_map('intval', $crew)) . ')' : '');
}

/** Which of these may be on the road now: id => anything. */
function string_flood_free(array $ids): array
{
    global $db;
    return $ids ? array_flip(array_map('intval', array_column($db->all('SELECT `r`.`userid` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`userid` IN (' . implode(', ', array_map('intval', $ids)) . ') AND ' . string_flood_free_sql()), 'userid'))) : [];
}

/* ---- the water ---- */

function string_flood_bar(array $args, bool $lock = false): ?string
{
    $homes = string_homes();
    if (($homes[$args['city']] ?? 0) < 12) {
        return 'Hardly anybody lives there.';
    }
    return count(hall_state()) < 2 ? 'There is nowhere else to go.' : null;
}

function string_flood_title(array $args): string
{
    return city_name($args['city']) . ' under water';
}

function string_flood_plan(array $args): array
{
    $n = string_homes()[$args['city']] ?? 0;
    $dons = array_count_values(array_map(fn (array $c): string => $c['don'] === 0 ? 'none' : (resident_named($c['don_name']) ? 'theirs' : 'player'), array_diff_key(hall_state(), [$args['city'] => 1])));
    return [number_format($n) . ' residents live there, and up to ' . number_format(min(MCC_FLOOD_GO[1], intdiv($n * MCC_FLOOD_GO[0], 100) + 1)) . ' of them will have to go somewhere.',
        number_format($dons['theirs'] ?? 0) . ' Dons who are residents will be asked, and ' . number_format($dons['none'] ?? 0) . ' cities have a caretaker.' . (($dons['player'] ?? 0) > 0 ? ' ' . number_format($dons['player']) . ' have a player for a Don: those take in a fair share, and it costs the player nothing.' : ''),
        'Some will be hurt at a gate or see the inside of a cell. Nobody is lost. Players in ' . city_name($args['city']) . ' keep their feet dry.'];
}

/** rising, high, falling or gone, by the time. */
function string_flood_water(array $s, int $now): string
{
    [$high, $falls, $gone] = $s['st']['at'];
    return $now < $high ? 'rising' : ($now < $falls ? 'high' : ($now < $gone ? 'falling' : 'gone'));
}

function string_flood_go(int $id, array $args, int $now): array
{
    global $db;
    $city = $args['city'];
    // the first are out within half an hour, and nearly everybody in the first twenty hours: whoever scares easily first, and a gang by the clock of the gang
    $roll = "CRC32(CONCAT('{$id}/', IF(`u`.`gang` > 0, CONCAT('g', `u`.`gang`), `r`.`userid`)))";
    $first = hall_case_sql('`r`.`temper`', ['nervy' => 1, 'kind' => 2, 'sly' => 3, 'cold' => 6, 'hot' => 8, 'proud' => 10]);
    $goes = hall_case_sql('`r`.`temper`', ['nervy' => 20, 'kind' => 8, 'sly' => 4, 'hot' => -8, 'proud' => -14]);
    $n = $db->exec("INSERT INTO `v4_string_people` (`string`, `userid`, `from_city`, `gang`, `next`) SELECT {$id}, `r`.`userid`, {$city}, `u`.`gang`, {$now} + 1200 + {$first} * 1800 + {$roll} % 36000 + CRC32(CONCAT(`r`.`userid`, '/{$id}')) % 7200
        FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 AND `r`.`home` = {$city} AND `u`.`location` = {$city} AND `u`.`user_level` = 0 AND `u`.`hospital` = 0 AND `u`.`jail` = 0
        AND CRC32(CONCAT('goes/{$id}/', `r`.`userid`)) % 100 < " . MCC_FLOOD_GO[0] . " + {$goes} AND NOT EXISTS (SELECT 1 FROM `v3_travel` AS `tr` WHERE `tr`.`userid` = `r`.`userid`) AND " . string_flood_free_sql() . ' AND ' . nation_war_free() . ' AND ' . act_unmoved_sql() . ' ORDER BY CRC32(CONCAT(`r`.`userid`, \'/goes\')) LIMIT ' . MCC_FLOOD_GO[1]);
    if ($n < 1) {
        string_no('Everybody who lives there is out of town or has a reason to stay.');
    }
    $homes = string_homes();
    $i = 0;
    foreach (hall_state() as $c => $x) {
        if ($c === $city) {
            continue;
        }
        $db->insert('v4_string_gates', ['string' => $id, 'city' => $c, 'don' => $x['don'], 'player' => $x['don'] > 0 && !resident_named($x['don_name']) ? 1 : 0, 'cap' => string_gate_room($homes[$c] ?? 0, $n), 'next' => $now + 90 + 80 * $i++]);
    }
    string_tell('flood', string_line('flood', (string)$id, ['city' => city_name($city)]), $city, $n);
    string_pulse_again($city);
    return ['phase' => 'rising', 'next' => $now + 90, 'ends' => $now + MCC_FLOOD_TIMES[3], 'st' => ['at' => array_map(fn (int $t): int => $now + $t, array_slice(MCC_FLOOD_TIMES, 0, 3)), 'left' => $n, 'said' => 1, 'ans' => []]];
}

/**
 * How many strangers a city has room for: by how many live in it, the last bench of a small one being soon taken, and by how many are on the road. No city has made up beds for more than its
 * share of them, so there are people at the gates whether it is a big city or a small one that is under water.
 */
function string_gate_room(int $folk, int $left): int
{
    $beds = $folk < 40 ? max(5, min(20, intdiv($folk, 2))) : max(20, min(400, intdiv($folk, 5)));
    return max(2, min($beds, (int)ceil($left * MCC_FLOOD_SHARE / 100)));
}

/** How many may come in under an answer, all told. */
function string_gate_most(array $g): int
{
    return match ($g['answer']) { 'open' => (int)$g['player'] > 0 ? (int)$g['cap'] : 2 * (int)$g['cap'], 'quota', 'toll' => (int)$g['quota'], default => 0 };
}

function string_gates(int $string): array
{
    global $db;
    return array_map(function (array $g): array {
        foreach ($g as $k => $v) {
            $g[$k] = is_numeric($v) ? (int)$v : $v;
        }
        return $g;
    }, array_column($db->all('SELECT * FROM `v4_string_gates` WHERE `string` = ? ORDER BY `city`', [$string]), null, 'city'));
}

/* ---- what a city says ---- */

/** What speaks for letting them in and what against: [points, [[words, points], ...]]. $g: its gate. Two or three small queries. */
function string_gate_score(array $s, array $g): array
{
    global $db;
    $c = hall_state()[$g['city']];
    $t = $c['term'];
    $why = [];
    $don = $c['don'] > 0 && $g['player'] === 0 ? $db->row('SELECT `r`.`temper`, `u`.`gang` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`userid` = ?', [$c['don']]) : null;
    if ($don !== null) {
        $why[] = match ((string)$t['party']) {
            'lamp' => ['Their party has said for years that nobody should be left outside', 30], 'rate' => ['Their party likes more hands, and hands need beds', 10],
            'bell' => ['Their party would like everybody indoors, and these are not', -10], 'gate' => ['Their party is called what it is called', -35], default => ['', 0],
        };
        $why[] = match ((string)$don['temper']) {
            'kind' => ['The Don holds doors', 25], 'nervy' => ['The Don has counted them twice', -20], 'hot' => ['The Don was shouted at by the first of them', -15],
            'proud' => ['The Don will not be told by a river', -10], 'cold' => ['The Don can wait', -10], default => ['', 0],
        };
        $t['promise'] !== null && $t['promise'] !== $t['policy'] && $why[] = ['The Don has broken a promise already, and the second is easier', -5];
        array_push($why, ...nation_gate_reasons($g['city'], $s['city']));      // a pact, a shut border, and how the two cities get on (NationTies.php)
    } else {
        $why[] = ['Nobody in particular is in charge, and there is a form for this', 4];
    }
    $why[] = match ($c['policy']) {
        'amnesty' => ['There is an amnesty on, and it would look odd', 15], 'port' => ['It is a free port, and people are goods', 10], 'wage' => ['Fair wages, and work that wants doing', 5], 'school' => ['There are desks', 5],
        'curfew' => ['There is a curfew, and it has a gate', -20], default => ['', 0],
    };
    $mood = big_pulse($g['city'])['state'];
    $mood !== 'even' && $why[] = $mood === 'boom' ? ['Trade is good and there is work', 15] : ['Trade is bad enough as it is', -20];
    $why[] = $c['fund'] >= 1000 * $g['cap'] ? ['The Hall has the money for blankets', 10] : ($c['fund'] < 50 * $g['cap'] ? ['The Hall has no money for blankets', -8] : ['', 0]);
    // the gangs there: some want people, and some have a war with, or a grudge against, a gang from the city that is under water
    $x = $db->row('SELECT COALESCE(SUM(`x`.`members` < 12), 0) AS `want`, COALESCE(SUM(`x`.`foe` > 0 AND `y`.`gang` IS NOT NULL), 0) AS `hate` FROM `v4_resident_gangs` AS `x` LEFT JOIN `v4_resident_gangs` AS `y` ON `y`.`gang` = `x`.`foe` AND `y`.`city` = ? WHERE `x`.`city` = ?', [$s['city'], $g['city']]);
    (int)$x['want'] > 0 && $why[] = ['A gang there could do with new faces', 8];
    (int)$x['hate'] > 0 && $why[] = ['A gang there has not forgiven one from ' . city_name($s['city']), -10];
    $in = $g['let'] + $g['smuggled'];
    $in > 0 && $why[] = [number_format($in) . ' of them are in already', -min(40, (int)round(40 * $in / max(1, $g['cap'])))];
    if ($don !== null && $g['turned'] >= 10) {
        $why[] = in_array($don['temper'], ['kind', 'proud'], true) ? ['It is in the paper who is sitting on the embankment', min(15, intdiv($g['turned'], 5))] : ['There are people outside, and they are making a noise', -min(20, intdiv($g['turned'], 4))];
    }
    $why[] = ['How the Don slept', crc32("{$s['id']}/{$g['city']}/{$c['don']}") % 11 - 5];
    $why = array_values(array_filter($why, fn (array $w): bool => $w[1] !== 0));
    usort($why, fn (array $a, array $b): int => abs($b[1]) <=> abs($a[1]));
    return [array_sum(array_column($why, 1)), $why, (string)($don['temper'] ?? ''), (string)$t['party']];
}

/** What comes of so many points. */
function string_gate_answer(int $score, string $temper, string $party, bool $don): string
{
    if (!$don) {
        return $score < -30 ? 'shut' : 'quota';
    }
    $price = $temper === 'sly' || $party === 'door';
    return match (true) { $score >= 30 => 'open', $price && $score >= -25 => 'toll', $score >= -4 => 'quota', $score >= -38 => 'shut', default => 'guard' };
}

/** One city looks at it: for the first time, or again. */
function string_gate_look(array &$s, array $g, int $now): void
{
    $c = hall_state()[$g['city']];
    $name = $c['name'];
    $new = $c['don'] !== $g['don'];                      // the office has changed hands since
    $player = $c['don'] > 0 && !resident_named($c['don_name']);
    $set = ['next' => $now + 3600 + crc32("{$g['string']}/{$g['city']}") % 600];
    if ($new) {
        $set += ['don' => $c['don'], 'player' => $player ? 1 : 0, 'changes' => max(0, $g['changes'] - 1)];
        $g = $set + $g;
    }
    if ($g['player'] < 2) {
        $set['asked'] = $now;                            // of a player who has said something it is when they said it, and they may say something else an hour after that
    } elseif (($s['st']['ans'][$g['city']] ?? '') !== $g['answer']) {
        $s['st']['ans'][$g['city']] = $g['answer'];      // and the shops there have heard it by now
        string_pulse_again($g['city']);
    }
    if ($player) {                                       // nobody asks them, and the clerks let in a fair share
        if ($g['player'] < 2) {
            $set += ['answer' => 'quota', 'quota' => intdiv($g['cap'], 2), 'score' => 0, 'why' => json_encode([['The clerks found beds for a fair share without troubling the Don', 0]])];
        }
    } else {
        [$score, $why, $temper, $party] = string_gate_score($s, $g);
        $answer = string_gate_answer($score, $temper, $party, $c['don'] > 0);
        $full = in_array($g['answer'], ['quota', 'toll'], true) && $g['let'] >= $g['quota'];
        if ($g['answer'] === '' || $new || ($answer !== $g['answer'] && $g['changes'] < 2 && (abs($score - $g['score']) >= 6 || $full))) {
            $set += ['answer' => $answer, 'score' => $score, 'why' => string_pack($why), 'quota' => $c['don'] > 0 ? $g['cap'] : intdiv($g['cap'], 2), 'said' => string_line("gate_{$answer}" . ($c['don'] > 0 ? '' : '_none'), "{$g['string']}/{$g['city']}/{$g['changes']}", ['city' => $name, 'don' => $c['don_name'], 'from' => city_name($s['city'])])];
            if ($g['answer'] !== '' && $answer !== $g['answer']) {
                $set['changes'] = $g['changes'] + 1;
            }
        } else {
            $set += ['score' => $g['changes'] < 2 ? $g['score'] : $score, 'why' => string_pack($why)];
        }
    }
    $say = [];
    if (isset($set['answer']) && $set['answer'] !== $g['answer']) {
        string_gate_heard($s, $g, $set, $c, $player, $now, $say);
    }
    $say[] = fn () => string_gate_keep($g, $set);
    string_told($s, fn () => array_map(fn (callable $do) => $do(), $say));
}

/** The answer in $set is not what this gate said before: it is written down, trade is told, and so is the city, unless a player is Don there. What is said goes into $say, to be said in one step with what the string remembers. */
function string_gate_heard(array &$s, array $g, array &$set, array $c, bool $player, int $now, array &$say): void
{
    $name = $c['name'];
    $past = json_decode($g['past'], true) ?: [];
    $past[] = [$now, $set['answer'], $player ? '' : $c['don_name']];
    $set['past'] = json_encode(array_slice($past, -8)) ?: '[]';
    if (strlen($set['past']) > 590) {
        $set['past'] = json_encode(array_slice($past, -3)) ?: '[]';
    }
    $s['st']['ans'][$g['city']] = $set['answer'];
    $weight = $g['answer'] === '' ? ($set['answer'] === 'guard' ? 3 : 2) : 2;
    // a player is not said to have done what the clerks did
    // and a dozen caretakers with a dozen forms are one line
    if (!$player && ($s['st']['said'] ?? 0) < MCC_FLOOD_LINES && ($c['don'] > 0 || empty($s['st']['form']))) {
        $c['don'] > 0 || $s['st']['form'] = 1;
        $s['st']['said'] = ($s['st']['said'] ?? 0) + 1;
        $say[] = fn () => power_note('hall', 'gate', $g['answer'] === '' ? $set['said'] : string_line('gate_turn', "{$g['string']}/{$g['city']}/{$g['changes']}", ['city' => $name, 'don' => $c['don_name'] ?: 'The caretaker', 'was' => lcfirst(MCC_GATES[$g['answer']][0]), 'now' => lcfirst(MCC_GATES[$set['answer']][0])]),
            ['weight' => $weight, 'city' => $g['city'], 'who' => $c['don']]);
        if ($c['don'] > 0 && in_array($set['answer'], ['open', 'guard'], true)) {
            $say[] = fn () => resident_news('hall', $c['don'], $set['answer'] === 'open' ? 'has opened the gates of ' . $name . ' to people from ' . city_name($s['city']) : 'has put guards on the wall of ' . $name . ', facing out', $g['city'], 2);
        }
    }
    string_pulse_again($g['city']);
}

/**
 * Somebody whom the Don listens to has told them what to say (HarrowOrders.php). They stand by it for $hours, or until the place is full; then they look at it again as at any other time. A gate of a
 * player's is not touched. In a transaction, while the residents stand still. Why not, or null.
 */
function string_gate_told(int $city, string $answer, int $hours, int $now): ?string
{
    global $db;
    $s = array_values(array_filter(strings_on(true), fn (array $s): bool => $s['kind'] === 'flood'))[0] ?? null;
    $s = $s === null ? null : string_get($s['id'], true);
    if ($s === null || $s['ended'] > 0 || $s['phase'] === 'home' || string_flood_water($s, $now) === 'gone') {
        return 'The water has gone.';
    }
    $db->value('SELECT 1 FROM `v4_string_gates` WHERE `string` = ? AND `city` = ? FOR UPDATE', [$s['id'], $city]);
    $g = string_gates($s['id'])[$city] ?? null;
    $c = hall_state()[$city];
    if ($g === null || $g['player'] > 0 || $c['don'] === 0 || !resident_named($c['don_name'])) {
        return 'Nobody there answers for the gate.';
    }
    if ($g['answer'] === $answer || ($answer === 'shut' && $g['answer'] === 'guard')) {
        return 'That is what they say already.';
    }
    [$score, $why] = string_gate_score($s, $g);
    $word = $answer === 'open' ? max(10, 30 - $score) : min(-10, -20 - $score);
    $set = ['don' => $c['don'], 'answer' => $answer, 'score' => $score + $word, 'why' => string_pack([['Somebody had a word with the Don', $word], ...$why]), 'quota' => $g['cap'], 'said' => string_line("gate_{$answer}", "{$g['string']}/{$city}/{$g['changes']}", ['city' => $c['name'], 'don' => $c['don_name'], 'from' => city_name($s['city'])]),
        'changes' => min(1, $g['changes']), 'asked' => $now, 'next' => $now + $hours * 3600];
    $say = [];
    string_gate_heard($s, $g, $set, $c, false, $now, $say);
    foreach ($say as $do) {
        $do();
    }
    string_gate_keep($g, $set);
    string_keep($s);
    strings_on(true);
    return null;
}

function string_gate_keep(array $g, array $set): void
{
    global $db;
    $db->exec('UPDATE `v4_string_gates` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", array_keys($set))) . ' WHERE `string` = ? AND `city` = ?', [...array_values($set), $g['string'], $g['city']]);
}

/** The flood a player who is Don of this city could say something about: ['string', 'gate' => row, 'from' => city], or null. For the City Hall page: two queries, and only while there is one. */
function string_gate_for(int $userid, int $city): ?array
{
    foreach (strings_on() as $s) {
        if ($s['kind'] === 'flood' && $s['phase'] !== 'home' && $s['city'] !== $city && (hall_state()[$city]['don'] ?? 0) === $userid && !resident_named((string)hall_state()[$city]['don_name'])) {
            $g = string_gates($s['id'])[$city] ?? null;
            return $g === null ? null : ['string' => $s['id'], 'gate' => $g, 'from' => $s['city']];
        }
    }
    return null;
}

/** What a player who is Don says: 'in' as many as there is room for, 'half' a fair share, 'shut'. Free, and it costs and earns them nothing. Once an hour. Why not, or null. */
function string_gate_player(int $userid, int $city, string $says): ?string
{
    global $db;
    $to = ['in' => ['open', 1], 'half' => ['quota', 2], 'shut' => ['shut', 1]][$says] ?? null;
    if ($to === null) {
        return 'Say it so that the gatekeeper understands.';
    }
    try {
        return $db->transaction(function () use ($db, $userid, $city, $to): ?string {
            if (hall_office($userid, $city) === null) {
                string_no('You are not Don there.');
            }
            $string = (int)$db->value("SELECT `id` FROM `v4_strings` WHERE `kind` = 'flood' AND `ended` = 0 AND `phase` <> 'home' AND `city` <> ? LIMIT 1", [$city], 0);
            $g = $db->row('SELECT * FROM `v4_string_gates` WHERE `string` = ? AND `city` = ? FOR UPDATE', [$string, $city]);
            if ($g === null) {
                string_no('There is nobody at the gate.');
            }
            if ((int)$g['player'] === 2 && (int)$g['don'] === $userid && $g['answer'] === $to[0]) {
                return null;                             // they know
            }
            if ((int)$g['player'] === 2 && (int)$g['asked'] > time() - 3600) {
                string_no('You told them something else a moment ago. The gatekeeper wants an hour to get used to it.');
            }
            $past = [...(json_decode((string)$g['past'], true) ?: []), [time(), $to[0], '']];
            $db->exec("UPDATE `v4_string_gates` SET `don` = ?, `player` = 2, `answer` = ?, `quota` = ?, `said` = '', `why` = '[]', `past` = ?, `asked` = ?, `next` = ? WHERE `string` = ? AND `city` = ?",
                [$userid, $to[0], intdiv((int)$g['cap'], $to[1]), json_encode(array_slice($past, -8)), time(), time(), $string, $city]);
            return null;
        });
    } catch (DomainException $no) {
        return $no->getMessage();
    }
}

/* ---- the clock ---- */

function string_flood_step(array &$s, int $now): int
{
    global $db;
    $water = string_flood_water($s, $now);
    if ($water === 'gone' && $s['phase'] !== 'home') {
        string_flood_home($s, $now);
        return $now;
    }
    if ($s['phase'] === 'home') {
        return string_flood_back($s, $now);
    }
    if ($s['phase'] !== $water) {
        $s['phase'] = $water;
        string_pulse_again($s['city']);
        $water !== 'rising' && string_told($s, fn () => power_note('city', 'flood', string_line("flood_{$water}", (string)$s['id'], ['city' => city_name($s['city'])]), ['weight' => 2, 'city' => $s['city']]));
        return $now;
    }
    // one city that has not looked at it for an hour, or has let in as many as it said
    $gates = string_gates($s['id']);
    foreach ($gates as $g) {
        if ($g['next'] <= $now || ($g['answer'] !== '' && $g['player'] === 0 && $g['asked'] < $now - 600 && string_gate_most($g) > 0 && $g['let'] >= string_gate_most($g) && $g['changes'] < 2)) {
            string_gate_look($s, $g, $now);
            return $now;
        }
    }
    // whoever has had enough of a ditch or a bed tries again
    $db->exec('UPDATE `v4_string_people` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` SET `p`.`state` = 3, `p`.`next` = ?, `u`.`location` = IF(`u`.`location` = `p`.`to_city`, `p`.`from_city`, `u`.`location`)
        WHERE `p`.`string` = ? AND `p`.`state` = 4 AND `p`.`next` <= ? AND `u`.`user_level` = 0 AND `u`.`hospital` = 0 AND `u`.`jail` = 0', [$now + 3600, $s['id'], $now]);
    if (array_filter($gates, fn (array $g): bool => $g['answer'] !== '')) {
        $due = $db->all('SELECT `userid` FROM `v4_string_people` WHERE `string` = ? AND `state` IN (0, 3) AND `next` <= ? ORDER BY `next`, `userid` LIMIT ' . MCC_FLOOD_BATCH, [$s['id'], $now]);
        if ($due) {
            string_flood_leave($s, array_map('intval', array_column($due, 'userid')), $gates, $now);
            return $now;
        }
    }
    // whoever has been let in looks round, one at a time
    $new = $db->row('SELECT `userid`, `to_city` FROM `v4_string_people` WHERE `string` = ? AND `state` IN (1, 2) AND `next` BETWEEN 1 AND ? ORDER BY `next`, `userid` LIMIT 1', [$s['id'], $now]);
    if ($new !== null) {
        string_flood_settle($s['id'], (int)$new['userid'], (int)$new['to_city']);
        return $now;
    }
    if (string_feed($s, $s['city'], MCC_FLOOD_TRADE[$water], $now)) {
        return $now;
    }
    foreach ($gates as $c => $g) {
        if (in_array($g['answer'], ['open', 'quota'], true) && $g['let'] >= 5 && string_feed($s, $c, 6, $now)) {
            return $now;
        }
    }
    return $now + MCC_STRING_EVERY;
}

/** Points for a city in the eyes of one of them, or null where they cannot or will not go. */
function string_flood_wants(array $p, array $g, array $city, array $here, array $mates, int $rival): ?int
{
    if ((int)$p['level'] < $city['min_level'] || $g['answer'] === '' || act_trouble((int)$g['city'])) {        // nobody runs from the water into a fire or a sickness
        return null;
    }
    $room = $g['let'] < string_gate_most($g);
    if (in_array((string)$g['city'], explode(',', $p['tried']), true) && !$room) {
        return null;                                     // they have been there, and nothing has changed
    }
    // what they have heard about it, which is not much: half of those at a gate only learn there what it says
    $n = ['open' => 24, 'quota' => 18, 'toll' => 10, 'shut' => 0, 'guard' => -10][$g['answer']] - ($room || in_array($g['answer'], ['shut', 'guard'], true) ? 0 : 30);
    $n += isset($mates[(int)$p['gang']][$g['city']]) ? 25 : 0;
    $n -= $rival === $g['city'] ? 15 : 0;
    $n += $g['answer'] === 'shut' && $p['temper'] === 'sly' ? 15 : 0;
    $n += in_array($g['answer'], ['shut', 'guard'], true) && in_array($p['temper'], ['hot', 'proud'], true) ? 16 : 0;
    $n -= nation_border_weighs((int)$p['from_city'], (int)$g['city']);         // a rope across the road, or a man with a tin (NationTies.php)
    return $n - intdiv(abs($city['min_level'] - $here['min_level']), 4) + random_int(0, 40);         // word on the road is not always right
}

/** A few of them try somewhere. One transaction: companies, people, gangs, gates, in that order. */
function string_flood_leave(array &$s, array $ids, array $gates, int $now): void
{
    global $db;
    sort($ids);
    $in = implode(', ', $ids);
    $state = hall_state();
    $jobs = array_column($db->all("SELECT `s`.`userid`, `s`.`firm` FROM `v4_firm_staff` AS `s` INNER JOIN `v4_firms` AS `f` ON `f`.`id` = `s`.`firm` WHERE `s`.`userid` IN ({$in}) AND `f`.`npc` = 1 AND `f`.`city` = ? ORDER BY `s`.`firm`", [$s['city']]), 'firm', 'userid');
    $rivals = array_column($db->all("SELECT `r`.`userid`, `q`.`home` FROM `v4_residents` AS `r` INNER JOIN `v4_residents` AS `q` ON `q`.`userid` = `r`.`rival` WHERE `r`.`userid` IN ({$in})"), 'home', 'userid');
    $mates = [];
    foreach ($db->all("SELECT `gang`, `to_city` FROM `v4_string_people` WHERE `string` = ? AND `state` IN (1, 2) AND `gang` > 0 AND `gang` IN (SELECT `gang` FROM `users` WHERE `userid` IN ({$in})) GROUP BY `gang`, `to_city`", [$s['id']]) as $m) {
        $mates[(int)$m['gang']][(int)$m['to_city']] = true;
    }
    foreach ($db->all("SELECT `gang`, `city` FROM `v4_resident_gangs` WHERE `gang` IN (SELECT `gang` FROM `users` WHERE `userid` IN ({$in}))") as $m) {
        $mates[(int)$m['gang']][(int)$m['city']] = true;
    }
    // the gangs with nobody but themselves in them that know a way in, one for each city
    $ways = array_column($db->all('SELECT `x`.`city`, MIN(`x`.`gang`) AS `gang` FROM `v4_resident_gangs` AS `x` WHERE NOT EXISTS (SELECT 1 FROM `users` AS `u` WHERE `u`.`gang` = `x`.`gang` AND `u`.`user_level` <> 0) GROUP BY `x`.`city`'), 'gang', 'city');
    $busy = string_busy($ids);
    $climbs = [];
    $lines = [];
    $db->transaction(function () use ($db, $s, $ids, $in, $now, $gates, $state, $jobs, $rivals, $mates, $ways, $busy, &$climbs, &$lines): void {
        $firms = [];
        foreach (array_unique(array_map('intval', $jobs)) as $f) {
            $firms[$f] = big_firm($f);
        }
        $users = array_column($db->all("SELECT `userid`, `level`, `location`, `money`, `hospital`, `jail`, `gang` FROM `users` WHERE `userid` IN ({$in}) AND `user_level` = 0 ORDER BY `userid` FOR UPDATE"), null, 'userid');
        $people = $db->all("SELECT `p`.*, `r`.`temper`, `r`.`home` FROM `v4_string_people` AS `p` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `p`.`userid` AND `r`.`state` = 1 WHERE `p`.`string` = ? AND `p`.`userid` IN ({$in}) AND `p`.`state` IN (0, 3) AND `p`.`next` <= ? ORDER BY `p`.`userid`", [$s['id'], $now]);
        $free = string_flood_free($ids);                 // asked again now that they are held: it may be a day since they packed
        $add = $paid = [];
        $count = function (int $c, string $what, int $n = 1) use (&$add): void {
            $add[$c][$what] = ($add[$c][$what] ?? 0) + $n;
        };
        $later = fn (int $id, int $at): int => $db->exec('UPDATE `v4_string_people` SET `next` = ? WHERE `string` = ? AND `userid` = ?', [$at, $s['id'], $id]);
        foreach ($people as $p) {
            $id = (int)$p['userid'];
            $u = $users[$id] ?? null;
            if ($u === null || (int)$p['home'] !== $s['city']) {
                $db->exec('UPDATE `v4_string_people` SET `state` = 5 WHERE `string` = ? AND `userid` = ?', [$s['id'], $id]);       // they have moved of their own accord
                continue;
            }
            if (!isset($free[$id])) {                    // somebody a player is counting on by now, a Don, or with a player beside them: they stay
                $db->exec('UPDATE `v4_string_people` SET `state` = ? WHERE `string` = ? AND `userid` = ?', [$p['tried'] === '' ? 5 : 7, $s['id'], $id]);
                continue;
            }
            if (isset($busy[$id]) || (int)$u['hospital'] > 0 || (int)$u['jail'] > 0 || (int)$u['location'] !== $s['city']) {
                $later($id, $now + 3600);
                continue;
            }
            $p = ['level' => (int)$u['level'], 'gang' => (int)$u['gang']] + $p;
            $best = null;
            $most = -28;                                 // worse than this, and the embankment has a view
            foreach ($gates as $c => $g) {
                $n = string_flood_wants($p, $g, $state[$c], $state[$s['city']], $mates, (int)($rivals[$id] ?? 0));
                if ($n !== null && $n > $most) {
                    [$most, $best] = [$n, $c];
                }
            }
            if ($best === null || (int)$p['tries'] >= MCC_FLOOD_TRIES) {
                $db->exec('UPDATE `v4_string_people` SET `state` = 3, `tries` = 0, `to_city` = 0, `next` = ? WHERE `string` = ? AND `userid` = ?', [$now + 4 * 3600 + random_int(0, 1800), $s['id'], $id]);
                continue;
            }
            $g = &$gates[$best];
            $money = (int)$u['money'];
            $come = 0;
            if ($g['let'] < string_gate_most($g)) {
                $toll = 0;
                if ($g['answer'] === 'toll') {
                    $toll = min(MCC_FLOOD_TOLL[2], max(20, intdiv($money * random_int(MCC_FLOOD_TOLL[0], MCC_FLOOD_TOLL[1]), 100)));
                    if ($money < $toll) {
                        $toll = -1;                      // not a coin on them
                    }
                }
                if ($toll >= 0) {
                    $come = 1;
                    if ($toll > 0 && resident_pay($id, -$toll, 'toll')) {
                        $count($best, 'fees', $toll);
                        $g['fees'] += $toll;
                    }
                    $g['let']++;
                    $count($best, 'let');
                }
            } elseif (isset(MCC_FLOOD_WAYS[$g['answer']], $ways[$best]) && random_int(1, 100) <= MCC_FLOOD_WAYS[$g['answer']] + ($p['temper'] === 'sly' ? 15 : 0) && $g['smuggled'] < $g['cap']) {
                $fee = min(MCC_FLOOD_WAY[1], max(MCC_FLOOD_WAY[0], intdiv($money, 10)));
                if ($money >= $fee && resident_pay($id, -$fee, 'toll')) {
                    $come = 2;
                    $g['smuggled']++;
                    $count($best, 'smuggled');
                    $count($best, 'money', $fee);
                    $paid[(int)$ways[$best]] = [($paid[(int)$ways[$best]][0] ?? 0) + $fee, $best, ($paid[(int)$ways[$best]][2] ?? 0) + 1];
                }
            }
            if ($come === 0 && $g['answer'] === 'guard' && in_array($p['temper'], ['hot', 'proud'], true) && !$climbs && $g['hurt'] + $g['jailed'] < MCC_FLOOD_HURT && random_int(1, 100) <= 60) {
                $climbs[] = [$id, $best];                // by itself, when this is done: it is a fight
                $later($id, $now + 900);
                unset($g);
                continue;
            }
            if ($come === 0) {
                $g['turned']++;
                $count($best, 'turned');
                $tried = implode(',', array_unique([...array_filter(explode(',', $p['tried'])), (string)$best]));
                $db->exec('UPDATE `v4_string_people` SET `state` = 0, `tries` = `tries` + 1, `tried` = ?, `next` = ? WHERE `string` = ? AND `userid` = ?', [substr($tried, 0, 80), $now + random_int(2400, 7200), $s['id'], $id]);
            } else {
                $f = (int)($jobs[$id] ?? 0);
                if ($f > 0 && $firms[$f] !== null && ($post = $db->row('SELECT * FROM `v4_firm_staff` WHERE `userid` = ? AND `firm` = ?', [$id, $f])) !== null) {
                    firm_part($firms[$f], $post);
                    firm_save($firms[$f]);
                }
                $db->exec('UPDATE `users` SET `location` = ? WHERE `userid` = ? AND `user_level` = 0', [$best, $id]);
                $db->exec('UPDATE `v4_residents` SET `home` = ? WHERE `userid` = ?', [$best, $id]);
                resident_hands_moved($id);
                $db->exec('UPDATE `v4_string_people` SET `state` = ?, `to_city` = ?, `next` = ? WHERE `string` = ? AND `userid` = ?', [$come, $best, $now + random_int(...MCC_FLOOD_SETTLE), $s['id'], $id]);
            }
            unset($g);
        }
        foreach (big_gangs(...array_keys($paid)) as $gang => $row) {
            [$fee, $c, $n] = $paid[$gang];
            big_vault_in($row, $fee, 'cover');
            big_flow($c, 'smuggle', ['gang', 0, 'People from ' . city_name($s['city'])], ['gang', (int)$gang, big_name($row['gangNAME'])], $fee, 20, big_name($row['gangNAME']) . ' knew of a door that was not in the plans, and charged ' . money_formatter($fee) . ' for it.');
            if (count($lines) < 1) {
                $lines[] = [(int)$gang, $c, big_name($row['gangNAME'])];
            }
        }
        ksort($add);
        foreach ($add as $c => $n) {
            $db->exec('UPDATE `v4_string_gates` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = `{$k}` + " . (int)$n[$k], array_keys($n))) . ' WHERE `string` = ? AND `city` = ?', [$s['id'], $c]);
            // what a Don of theirs asks goes to the Hall, up to a point. Where a player is Don nobody asks for any
            $fund = max(0, min($n['fees'] ?? 0, MCC_FLOOD_TOLL[3] - ($gates[$c]['fees'] - ($n['fees'] ?? 0))));
            $fund > 0 && $db->exec('UPDATE `v4_hall_fund` SET `balance` = `balance` + ? WHERE `city` = ?', [$fund, $c]);
        }
    });
    foreach ($climbs as [$id, $c]) {
        string_flood_climb($s, $id, $c, $now);
    }
    foreach ($lines as [$gang, $c, $name]) {
        if (empty($s['st']['way'][$c]) && count($s['st']['way'] ?? []) < 2) {
            $s['st']['way'][$c] = $gang;
            $s['st']['said'] = ($s['st']['said'] ?? 0) + 1;
            string_told($s, fn () => power_note('gang', 'gate', string_line('gate_way', "{$s['id']}/{$c}", ['gang' => $name, 'city' => city_name($c)]), ['weight' => 2, 'city' => $c, 'gang' => $gang]));
        }
    }
}

/** Somebody who has been let in asks for work at the companies of residents there and has a word with a gang, by the rules any of them go by. One who lives somewhere else by now has settled already. */
function string_flood_settle(int $string, int $id, int $city): void
{
    global $db;
    $db->exec('UPDATE `v4_string_people` SET `next` = 0 WHERE `string` = ? AND `userid` = ?', [$string, $id]);
    $r = $db->row('SELECT * FROM `v4_residents` WHERE `userid` = ? AND `state` = 1 AND `home` = ?', [$id, $city]);
    $u = $db->row('SELECT * FROM `users` WHERE `userid` = ? AND `user_level` = 0 AND `hospital` = 0 AND `jail` = 0', [$id]);
    if ($r === null || $u === null) {
        return;
    }
    $did = fn (string $what): int => $db->exec("UPDATE `v4_string_gates` SET `{$what}` = `{$what}` + 1 WHERE `string` = ? AND `city` = ?", [$string, $city]);
    big_try(fn () => resident_firm_ask($id, (int)$u['level'], $city) > 0 && $did('worked'), fn () => null);
    if ((int)$u['gang'] === 0 && resident_club_wants($id) !== '') {
        big_try(fn () => resident_club_join($r, $u, resident_club($id), $city) && $did('joined'), fn () => null);
    }
}

/** One of them goes over a wall with guards on it: a cell, or somebody on the other side, by the rules of any fight between two of them. Whoever wins it is in. */
function string_flood_climb(array &$s, int $id, int $city, int $now): void
{
    global $db;
    $job = (int)$db->value('SELECT `s`.`firm` FROM `v4_firm_staff` AS `s` INNER JOIN `v4_firms` AS `f` ON `f`.`id` = `s`.`firm` WHERE `s`.`userid` = ? AND `f`.`npc` = 1', [$id], 0);
    $me = $db->row('SELECT `level`, `gang` FROM `users` WHERE `userid` = ?', [$id]);
    $guards = random_int(1, 2) === 1 || $me === null ? [] : $db->all('SELECT `u`.`userid` FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` WHERE `u`.`location` = ? AND `u`.`user_level` = 0 AND `u`.`level` BETWEEN ? AND ? AND `r`.`state` = 1 AND `r`.`home` = ? AND `r`.`temper` IN (\'hot\', \'proud\', \'cold\') AND ' . string_flood_free_sql() . '
        AND `u`.`hospital` = 0 AND `u`.`jail` = 0 AND `u`.`energy` >= `u`.`maxenergy` / 2 AND `u`.`hp` >= `u`.`maxhp` / 2 AND (`u`.`gang` = 0 OR (`u`.`gang` <> ? AND NOT EXISTS (SELECT 1 FROM `gangwars` AS `w` WHERE (`w`.`warDECLARER` = `u`.`gang` AND `w`.`warDECLARED` = ?) OR (`w`.`warDECLARED` = `u`.`gang` AND `w`.`warDECLARER` = ?)))) ORDER BY `u`.`level` LIMIT 20',
        [$city, (int)$me['level'], (int)$me['level'] + 25, $city, (int)$me['gang'], (int)$me['gang'], (int)$me['gang']]);
    $guard = $guards ? (int)$guards[array_rand($guards)]['userid'] : 0;
    big_try(function () use ($db, $s, $id, $city, $guard, $job, $now): void {
        $f = $job > 0 ? big_firm($job) : null;
        $both = array_filter([$id, $guard]);
        sort($both);
        $users = array_column($db->all('SELECT * FROM `users` WHERE `userid` IN (' . implode(', ', $both) . ') ORDER BY `userid` FOR UPDATE'), null, 'userid');
        $me = $users[$id] ?? null;
        if ($me === null || (int)$me['user_level'] !== 0 || (int)$me['hospital'] > 0 || (int)$me['jail'] > 0 || (int)$me['location'] !== $s['city'] || resident_held($id) || !isset(string_flood_free([$id])[$id])
            || $db->value('SELECT 1 FROM `v4_string_people` WHERE `string` = ? AND `userid` = ? AND `state` IN (0, 3)', [$s['id'], $id]) === null) {
            return;
        }
        $out = '';
        if ($guard > 0 && isset($users[$guard]) && (int)$users[$guard]['user_level'] === 0) {
            $db->exec('UPDATE `users` SET `location` = ? WHERE `userid` = ? AND `user_level` = 0', [$city, $id]);
            $out = resident_as($users[$guard], fn (): string => resident_fight($guard, $id, 'hospitalise'));
            unset($GLOBALS['mcc_resident_fighting']);
        }
        $to = function (int $state, int $next, string $what) use ($db, $s, $id, $city): void {
            $db->exec('UPDATE `v4_string_people` SET `state` = ?, `to_city` = ?, `next` = ? WHERE `string` = ? AND `userid` = ?', [$state, $city, $next, $s['id'], $id]);
            $db->exec("UPDATE `v4_string_gates` SET `{$what}` = `{$what}` + 1 WHERE `string` = ? AND `city` = ?", [$s['id'], $city]);
        };
        if ($out === 'won') {                            // the guard did
            $to(4, $now + 3 * 3600, 'hurt');
        } elseif ($out === 'lost') {
            if ($f !== null && ($post = $db->row('SELECT * FROM `v4_firm_staff` WHERE `userid` = ? AND `firm` = ?', [$id, $job])) !== null) {
                firm_part($f, $post);
                firm_save($f);
            }
            $db->exec('UPDATE `v4_residents` SET `home` = ? WHERE `userid` = ?', [$city, $id]);
            resident_hands_moved($id);
            $to(1, $now + random_int(...MCC_FLOOD_SETTLE), 'climbed');
        } else {
            $db->exec('UPDATE `users` SET `location` = ? WHERE `userid` = ? AND `user_level` = 0', [$s['city'], $id]);
            resident_jailed($id, random_int(60, 180), string_line('climbed', "{$s['id']}/{$id}"));
            $to(4, $now + 3 * 3600, 'jailed');
        }
    }, fn () => $db->exec('UPDATE `v4_string_people` SET `next` = ? WHERE `string` = ? AND `userid` = ?', [$now + 1800, $s['id'], $id]));
    if (empty($s['st']['hurt'][$city]) && count($s['st']['hurt'] ?? []) < 3 && ($g = string_gates($s['id'])[$city])['hurt'] + $g['jailed'] >= 3) {
        $s['st']['hurt'][$city] = 1;
        $s['st']['said'] = ($s['st']['said'] ?? 0) + 1;
        string_told($s, fn () => power_note('hall', 'gate', string_line('gate_hurt', "{$s['id']}/{$city}", ['city' => city_name($city), 'n' => $g['hurt'] + $g['jailed']]), ['weight' => 3, 'city' => $city, 'who' => $g['don'], 'amount' => $g['hurt'] + $g['jailed']]));
    }
}

/* ---- the water is gone ---- */

/** Once: the Dons get what they have coming, the gangs remember who stood where, and everybody begins to think of home. */
function string_flood_home(array &$s, int $now): void
{
    global $db;
    $gates = string_gates($s['id']);
    $asked = array_filter($gates, fn (array $g): bool => $g['answer'] !== '');
    $feuds = [];
    $biggest = fn (int $c): int => (int)$db->value('SELECT `gang` FROM `v4_resident_gangs` WHERE `city` = ? ORDER BY `members` DESC, `gang` LIMIT 1', [$c], 0);
    // the gang that stood on the wall, and the one that most of those under it were in
    $theirs = $db->all('SELECT `gang`, `tried` FROM `v4_string_people` WHERE `string` = ? AND `gang` > 0 AND `tried` <> \'\'', [$s['id']]);
    foreach ($asked as $c => $g) {
        if (in_array($g['answer'], ['shut', 'guard'], true) && $g['player'] === 0 && $g['turned'] >= 5) {
            $under = array_count_values(array_column(array_filter($theirs, fn (array $t): bool => in_array((string)$c, explode(',', $t['tried']), true)), 'gang'));
            arsort($under);
            $wall = $biggest($c);
            foreach (array_keys($under) as $u) {
                if ($wall > 0 && $u !== $wall && count($feuds) < 3 && !isset($feuds[$u])) {
                    $feuds[$u] = [$wall, $c];
                    break;
                }
            }
        }
    }
    // (a war lost some time ago is an old story beside this. Whoever walked out on them is not.)
    // hardly anybody in ten thousand is in a gang, so none of them may have been under a wall. Their neighbours were: the gangs of the wet city take it up with one from the city that sent most of them away
    uasort($asked, fn (array $a, array $b): int => [$b['turned'], $a['city']] <=> [$a['turned'], $b['city']]);
    foreach ($asked as $c => $g) {
        if ($g['player'] === 0 && $g['turned'] >= 5 && $g['answer'] !== 'open' && ($wall = $biggest($c)) > 0) {
            foreach ($db->all('SELECT `gang` FROM `v4_resident_gangs` WHERE `city` = ? AND `foe_why` <> \'split\' AND `gang` <> ? ORDER BY `members` DESC, `gang` LIMIT 3', [$s['city'], $wall]) as $x) {
                if (count($feuds) < 3 && !isset($feuds[(int)$x['gang']])) {
                    $feuds[(int)$x['gang']] = [$wall, $c];
                }
            }
            break;
        }
    }
    ksort($asked);
    $home = ['phase' => 'home', 'ends' => $now + MCC_FLOOD_TIMES[3] - MCC_FLOOD_TIMES[2]] + $s;
    $db->transaction(function () use ($db, $s, $home, $now, $asked, $feuds): void {
        foreach ($asked as $c => $g) {
            $n = MCC_GATES[$g['answer']][2];
            if ($g['answer'] === 'shut' && (string)(hall_state()[$c]['term']['party'] ?? '') === 'gate') {
                $n = 4;                                  // it is what they were voted in for
            }
            $n = $g['answer'] === 'guard' && $g['hurt'] === 0 ? -4 : $n;
            if ($g['don'] > 0 && $g['player'] === 0 && $g['let'] + $g['smuggled'] + $g['turned'] > 0 && resident_is($g['don'])) {
                sway_give($g['don'], $n);
                $db->exec('UPDATE `v4_string_gates` SET `clout` = ? WHERE `string` = ? AND `city` = ?', [$n, $s['id'], $c]);
            }
        }
        foreach ($feuds as $under => [$wall, $c]) {
            if (!string_players_in([$under, $wall], true) && $db->exec("UPDATE `v4_resident_gangs` SET `foe` = ?, `foe_why` = 'gate' WHERE `gang` = ? AND `foe_why` <> 'split'", [$wall, $under]) === 1) {
                power_note('gang', 'gate', string_line('gate_feud', "{$s['id']}/{$under}", ['gang' => string_gang_name($under), 'wall' => string_gang_name($wall), 'city' => city_name($c)]), ['weight' => 2, 'city' => $c, 'gang' => $under]);
            }
        }
        // whoever never got in has not gone anywhere, and the rest come to a decision in the next sixteen hours
        $db->exec('UPDATE `v4_string_people` SET `state` = 7 WHERE `string` = ? AND `state` IN (0, 3)', [$s['id']]);
        $db->exec("UPDATE `v4_string_people` SET `next` = ? + CRC32(CONCAT(`userid`, '/home')) % 57600 WHERE `string` = ? AND `state` IN (1, 2, 4)", [$now, $s['id']]);
        $in = array_sum(array_column($asked, 'let')) + array_sum(array_column($asked, 'smuggled')) + array_sum(array_column($asked, 'climbed'));
        string_tell('flood', string_line($in > 0 ? 'flood_gone' : 'flood_gone_none', (string)$s['id'], ['city' => city_name($s['city']), 'n' => number_format($in)]), $s['city'], $in);
        string_pulse_again($s['city'], ...array_keys($asked));
        string_keep($home, $now);                        // with the rest of it: one that is not kept would do it all again
    });
    $s = $home;
}

/** Home or not, a few at a time, and at the end whoever is left. */
function string_flood_back(array &$s, int $now): int
{
    global $db;
    if ($now - $s['next'] > MCC_FLOOD_LATE) {
        $s['ends'] += $now - $s['next'];                 // the game stood still, and nobody made up their mind meanwhile
    }
    if ($now >= $s['ends']) {
        return 0;
    }
    $ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_string_people` WHERE `string` = ? AND `state` IN (1, 2, 4) AND `next` <= ? ORDER BY `next`, `userid` LIMIT ' . MCC_FLOOD_BATCH, [$s['id'], $now]), 'userid'));
    if (!$ids) {
        $next = (int)$db->value('SELECT MIN(`next`) FROM `v4_string_people` WHERE `string` = ? AND `state` IN (1, 2, 4)', [$s['id']], 0);
        return $next === 0 ? 0 : min($s['ends'], max($now + MCC_STRING_EVERY, $next));
    }
    sort($ids);
    $in = implode(', ', $ids);
    $jobs = array_column($db->all("SELECT `s`.`userid`, `s`.`firm`, `f`.`city` FROM `v4_firm_staff` AS `s` INNER JOIN `v4_firms` AS `f` ON `f`.`id` = `s`.`firm` WHERE `s`.`userid` IN ({$in}) AND `f`.`npc` = 1 ORDER BY `s`.`firm`"), null, 'userid');
    $pull = array_flip(array_map('intval', [...array_column($db->all("SELECT `owner` FROM `v4_firms` WHERE `owner` IN ({$in}) AND `state` <> 'closed'"), 'owner'), ...array_column($db->all("SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangPRESIDENT` IN ({$in})"), 'gangPRESIDENT')]));
    $busy = string_busy($ids);
    $gates = string_gates($s['id']);
    $quit = [];
    $db->transaction(function () use ($db, $s, $ids, $in, $jobs, $pull, $busy, $gates, $now, &$quit): void {
        $firms = [];
        foreach (array_unique(array_map('intval', array_column($jobs, 'firm'))) as $f) {
            $firms[$f] = big_firm($f);
        }
        $users = array_column($db->all("SELECT `userid`, `username`, `location`, `hospital`, `jail`, `gang` FROM `users` WHERE `userid` IN ({$in}) AND `user_level` = 0 ORDER BY `userid` FOR UPDATE"), null, 'userid');
        $free = string_flood_free($ids);
        $add = [];
        foreach ($db->all("SELECT `p`.*, `r`.`home` FROM `v4_string_people` AS `p` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `p`.`userid` WHERE `p`.`string` = ? AND `p`.`userid` IN ({$in}) AND `p`.`state` IN (1, 2, 4) ORDER BY `p`.`userid`", [$s['id']]) as $p) {
            [$id, $c] = [(int)$p['userid'], (int)$p['to_city']];
            $u = $users[$id] ?? null;
            $laid = $u === null || (int)$u['hospital'] > 0 || (int)$u['jail'] > 0 || isset($busy[$id]);
            if ($laid && $now < $s['ends'] - 7200) {
                $db->exec('UPDATE `v4_string_people` SET `next` = ? WHERE `string` = ? AND `userid` = ?', [$now + 3600, $s['id'], $id]);
                continue;
            }
            $over = fn (int $state): int => $db->exec('UPDATE `v4_string_people` SET `state` = ? WHERE `string` = ? AND `userid` = ?', [$state, $s['id'], $id]);
            $back = fn (): int => $db->exec('UPDATE `users` SET `location` = ? WHERE `userid` = ? AND `user_level` = 0 AND `location` = ? AND `hospital` = 0 AND `jail` = 0 AND NOT EXISTS (SELECT 1 FROM `v3_travel` AS `t` WHERE `t`.`userid` = `users`.`userid`)', [$s['city'], $id, $c]);
            if ((int)$p['state'] === 4) {                // they were never let in: out of the bed and home
                $back();
                $over(7);
                continue;
            }
            $job = $jobs[$id] ?? null;
            $new = $job !== null && (int)$job['city'] === $c;
            $chance = isset($pull[$id]) ? 100 : 65 + (($gates[$c]['answer'] ?? '') === 'toll' || $p['tried'] !== '' ? 15 : 0) - ($new ? 20 : 0) - ((int)$u['gang'] > 0 && (int)$u['gang'] !== (int)$p['gang'] ? 20 : 0);
            if ((int)$p['home'] === $c && isset($free[$id]) && random_int(1, 100) <= $chance) {
                if ($new && ($firms[(int)$job['firm']] ?? null) !== null && ($post = $db->row('SELECT * FROM `v4_firm_staff` WHERE `userid` = ? AND `firm` = ?', [$id, (int)$job['firm']])) !== null) {
                    firm_part($firms[(int)$job['firm']], $post);
                    firm_save($firms[(int)$job['firm']]);
                }
                $db->exec('UPDATE `v4_residents` SET `home` = ? WHERE `userid` = ? AND `home` = ?', [$s['city'], $id, $c]);
                resident_hands_moved($id);
                $back();
                $over(5);
                $add[$c]['back'] = ($add[$c]['back'] ?? 0) + 1;
                continue;
            }
            $over((int)$p['home'] === $c ? 6 : 5);       // or they have moved on of their own accord
            if ((int)$p['home'] === $c) {
                $add[$c]['stayed'] = ($add[$c]['stayed'] ?? 0) + 1;
                if ((int)$u['gang'] > 0 && (int)$u['gang'] === (int)$p['gang'] && !isset($pull[$id]) && random_int(1, 2) === 1) {
                    $quit[] = [$id, (string)$u['username'], (int)$u['gang']];
                }
            }
        }
        ksort($add);
        foreach ($add as $c => $n) {
            $db->exec('UPDATE `v4_string_gates` SET `back` = `back` + ?, `stayed` = `stayed` + ? WHERE `string` = ? AND `city` = ?', [$n['back'] ?? 0, $n['stayed'] ?? 0, $s['id'], $c]);
        }
    });
    foreach ($quit as [$id, $name, $gang]) {             // a gang two trains away is a card at New Year: half of those who stay look for another by the ordinary rules
        if (!string_players_in([$gang]) && $db->value('SELECT 1 FROM `v4_resident_gangs` WHERE `gang` = ? AND `city` = ? AND `members` > 4', [$gang, $s['city']]) !== null && !gang_close_gangs($gang)) {
            big_try(fn () => resident_club_leave(['userid' => $id, 'username' => $name], ['gang' => $gang]), fn () => null);
        }
    }
    return $now;
}

/** Let it out: what is left of the water goes now. */
function string_flood_stop(array $s, int $now): ?string
{
    $s['st']['at'] = array_map(fn (int $t): int => min($t, $now), $s['st']['at']);
    $s['ends'] = min($s['ends'], $now + MCC_FLOOD_TIMES[3] - MCC_FLOOD_TIMES[2]);
    string_keep($s, $now);
    return null;
}

/** How many of them are where: by state, 0 to 7. */
function string_flood_people(int $string): array
{
    global $db;
    $n = array_fill(0, 8, 0);
    foreach ($db->all('SELECT `state`, COUNT(*) AS `n` FROM `v4_string_people` WHERE `string` = ? GROUP BY `state`', [$string]) as $r) {
        $n[(int)$r['state']] = (int)$r['n'];
    }
    return $n;
}

/** Whoever has not made up their mind has, by not doing so. */
function string_flood_over(array $s): void
{
    global $db;
    $db->exec('UPDATE `v4_string_gates` AS `g` SET `g`.`stayed` = `g`.`stayed` + (SELECT COUNT(*) FROM `v4_string_people` AS `p` WHERE `p`.`string` = `g`.`string` AND `p`.`to_city` = `g`.`city` AND `p`.`state` IN (1, 2)) WHERE `g`.`string` = ?', [$s['id']]);
    $db->exec('UPDATE `v4_string_people` SET `state` = IF(`state` IN (1, 2), 6, 7) WHERE `string` = ? AND `state` < 5', [$s['id']]);
    $s['st']['people'] = string_flood_people($s['id']);   // the rows go after a month, and this stays with the string
    string_keep($s);
    $gates = string_gates($s['id']);
    string_pulse_again($s['city'], ...array_keys($gates));
    $stayed = array_column($gates, 'stayed', 'city');
    arsort($stayed);
    if ($stayed && reset($stayed) > 0) {
        power_note('city', 'flood', string_line('flood_over', (string)$s['id'], ['city' => city_name($s['city']), 'n' => number_format(array_sum($stayed)), 'most' => city_name((int)key($stayed))]), ['weight' => 2, 'city' => $s['city'], 'amount' => array_sum($stayed)]);
    }
}

/* ---- what the rest of the game asks ---- */

/** What a flood is to trade in a city. */
function string_flood_reasons(array $s, int $city): array
{
    if ($city === $s['city']) {
        return match ($s['phase']) {
            'rising' => [['The water is at the third step', -30]], 'high' => [['The shops are open and nobody can reach them', -45]], 'falling' => [['The water is going, and has taken things with it', -25]],
            default => [['Everybody is buying carpets', 12]],
        };
    }
    return $s['phase'] === 'home' ? [] : match ($s['st']['ans'][$city] ?? '') {
        'open' => [['New people, and they all need a kettle', 10]], 'quota' => [['A few new people, with a list of what they need', 5]], 'shut' => [['Goods are held up at a gate that is shut to people', -6]],
        'guard' => [['Nobody shops under a wall with guards on it', -10]], default => [],
    };
}

/** What voters of each temper make of what this resident said at the gate as Don: temper => points, for hall_poll_city(). While it is on and for a week after. */
function string_votes(int $don, ?int $now = null): array
{
    global $db;
    static $said = null;
    static $at = 0;
    $now ??= time();
    if ($said === null || abs($now - $at) > 300) {
        $at = $now;
        $said = array_column($db->all("SELECT `g`.`don`, `g`.`answer` FROM `v4_strings` AS `s` INNER JOIN `v4_string_gates` AS `g` ON `g`.`string` = `s`.`id` WHERE `s`.`kind` = 'flood' AND (`s`.`ended` = 0 OR `s`.`ended` > ?) AND `g`.`player` = 0 AND `g`.`don` > 0 AND `g`.`answer` <> '' ORDER BY `s`.`id`", [$now - 7 * 86400]), 'answer', 'don');
    }
    return MCC_GATE_VOTES[$said[$don] ?? ''] ?? [];
}
