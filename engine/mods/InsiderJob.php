<?php
declare(strict_types=1);

/**
 * LMCodes: the big job at one's own workplace, from the first loose screw to the last shift sat through. The rules and the numbers are at the
 * head of engine/mods/Insider.php; the words are in engine/insider/.
 *
 * It is kept as JSON in v4_insider.plan: 'job' and 'trade' it is about, 'step' (prep, night, after), 'pips' how ready each of the three things is, 'hours'
 * in hand, 'you' what the detective has on the player, 'men' the others ([number in folk.php, what is on them, taken]), 'ask' the one who is about to be
 * taken for it, 'owes' whether somebody was spoken up for, 'log' what has been written down,
 * 'inside' whether a piece from the locker has gone into it (one does, and no more), and what the night brought.
 */

/** Why they cannot begin, or null. */
function insider_unready(array $me): ?string
{
    return match (true) {
        !$me['employed'] => 'You have to work somewhere, to do this to it.',
        $me['rest'] > time() => 'Not again so soon. People are still telling each other about the last time. Leave it ' . time_left($me['rest'] - time()) . '.',
        $me['level'] < MCC_INSIDER_BIG['level'] => 'You would not know whom to sell it to. Come back at level ' . MCC_INSIDER_BIG['level'] . '.',
        $me['here'] < MCC_INSIDER_BIG['here'] => 'You are still being shown where things are. ' . MCC_INSIDER_BIG['here'] . ' shifts at your present rung, and nobody will look up when you walk past.',
        $me['standing'] < MCC_INSIDER_BIG['standing'] => 'You are not trusted enough to be left alone with anything. It takes a standing of ' . MCC_INSIDER_BIG['standing'] . ', and yours is ' . $me['standing'] . '.',
        default => null,
    };
}

/** What there is to learn from it: a twentieth of the money, and never more than half a level. */
function insider_exp(int $money, int $level): int
{
    return max(1, (int)min($money / 20, level_need($level) / 2));
}

/** What everything would come to, if it all went quietly. */
function insider_haul(int $level): int
{
    return days_share(100 * MCC_INSIDER_HAUL, $level);
}

function insider_energy(array $me): int
{
    return max(1, (int)ceil($me['maxenergy'] * MCC_INSIDER_ENERGY / 100));
}

function insider_brave(array $me): int
{
    return max(1, (int)ceil($me['maxbrave'] * MCC_INSIDER_BRAVE / 100));
}

/** The sort of trace that getting each of the three things ready leaves, at a place with this detective. */
function insider_leaves(string $method, int $i): string
{
    return $i === 1 && $method === 'paper' ? 'paper' : ['things', 'people', 'hours'][$i];
}

/** How much a trace weighs, once the detective has looked at it. */
function insider_weight(int $weight, string $sort, string $method): int
{
    return (int)round($weight * ($sort === $method ? MCC_INSIDER_METHOD : 1));
}

/** Percent that something is laid at the player's door. Somebody they spoke up for puts in a word. */
function insider_blame(array $plan, int $percent): int
{
    return max(5, $percent - ($plan['owes'] ? 5 : 0));
}

/** A line in the detective's book, the newest first. $n is what it added to the player, or took off; 0 is about somebody else. */
function insider_write(array &$plan, string $text, int $n): void
{
    array_unshift($plan['log'], [time(), $text, $n]);
    $plan['log'] = array_slice($plan['log'], 0, 9);
}

/** Something was noticed. It is laid at somebody's door, and written down. Returns what it was: ['you' => bool, 'n', 'text']. */
function insider_trace(array &$plan, int $weight, int $percent, string $sort): array
{
    $n = insider_weight($weight, $sort, insider_book()[$plan['trade']]['eye'][2]);
    $in = array_keys(array_filter($plan['men'], fn (array $m): bool => $m[2] === 0));
    if (!$in || random_int(1, 100) <= insider_blame($plan, $percent)) {
        $lines = insider_folk('marks')[$sort][$n >= 14 ? 1 : 0];
        $lines = array_values(array_diff($lines, array_column($plan['log'], 1))) ?: $lines;
        $text = $lines[random_int(0, count($lines) - 1)];
        $plan['you'] = min(100, $plan['you'] + $n);
        insider_write($plan, $text, $n);
        return ['you' => true, 'n' => $n, 'text' => $text];
    }
    $i = $in[random_int(0, count($in) - 1)];
    return ['you' => false, 'n' => $n, 'text' => insider_lay($plan, $i, $n)];
}

/** Put something on a colleague. Enough of it, and somebody has to say something. */
function insider_lay(array &$plan, int $i, int $n): string
{
    $said = insider_folk('theirs');
    $text = insider_folk('men')[$plan['men'][$i][0]][0] . ' ' . $said[random_int(0, count($said) - 1)];
    $plan['men'][$i][1] = min(100, $plan['men'][$i][1] + $n);
    insider_write($plan, $text, 0);
    if ($plan['men'][$i][1] >= MCC_INSIDER_TAKEN && $plan['ask'] === null) {
        $plan['ask'] = $i;
    }
    return $text;
}

/** Take it on. The detective remembers anybody who has worked there through one of these before. */
function insider_begin(int $userid, int $seq): array|string
{
    return insider_do($userid, $seq, function (array &$me) use ($userid): array|string {
        global $db;
        if ($me['plan']) {
            return 'One at a time.';
        }
        if (($why = insider_unready($me)) !== null) {
            return $why;
        }
        $before = (int)$db->value("SELECT COUNT(*) FROM `v4_insider_jobs` WHERE `userid` = ? AND `job` = ? AND `how` <> 'stop'", [$userid, $me['j']], 0);
        $men = (array)array_rand(insider_folk('men'), 4);
        shuffle($men);
        $me['plan'] = ['job' => $me['j'], 'trade' => $me['trade'], 'firm' => $me['firm'], 'step' => 'prep', 'pips' => [0, 0, 0], 'hours' => 1, 'you' => min(30, intdiv($me['talk'], 2) + 8 * $before), 'before' => $before,
            'men' => array_map(fn (int $m): array => [$m, random_int(0, 10), 0], $men), 'ask' => null, 'owes' => false, 'inside' => false, 'log' => [], 'moment' => 0, 'slips' => 0, 'took' => 0, 'night' => [], 'night_at' => 0, 'left' => 0];
        return ['eye' => insider_book()[$me['trade']]['eye'][0]];
    });
}

/** What the plan needs before anything can be done about it, or null. */
function insider_stuck(array $me, array $steps): ?string
{
    return match (true) {
        !$me['plan'] || !in_array($me['plan']['step'], $steps, true) => 'There is nothing like that to do now.',
        $me['jail'] > 0 || $me['hospital'] > 0 => 'You are not at work. You are in no state to be.',
        $me['plan']['ask'] !== null => 'Somebody is about to be taken for it. That comes first.',
        default => null,
    };
}

/** Spend a quiet hour: 'ready' ($i is which thing, $bold how), 'plant' ($i is which colleague) or 'low'. */
function insider_hour(int $userid, int $seq, string $do, int $i, bool $bold): array|string
{
    return insider_do($userid, $seq, function (array &$me, array &$later) use ($userid, $do, $i, $bold): array|string {
        $why = insider_stuck($me, ['prep', 'after']);
        if ($why !== null) {
            return $why;
        }
        $p = &$me['plan'];
        if ($p['hours'] < 1) {
            return 'There is no quiet hour left. The next one comes with your next shift.';
        }
        if ($do === 'ready' && ($p['step'] !== 'prep' || !isset($p['pips'][$i]) || $p['pips'][$i] >= MCC_INSIDER_TOP)) {
            return 'That is as ready as it will ever be.';
        }
        if ($do === 'plant' && (!isset($p['men'][$i]) || $p['men'][$i][2] === 1)) {
            return 'They do not work here any more.';
        }
        if ($do !== 'low' && !bar_spend($userid, 'energy', insider_energy($me))) {
            return 'You need ' . insider_energy($me) . ' energy for that.';
        }
        $p['hours']--;
        if ($do === 'low') {
            $off = min($p['you'], MCC_INSIDER_LOW);
            $p['you'] -= $off;
            insider_write($p, 'You did your work, and went home. There is nothing to write about that.', -$off);
            return ['do' => 'low', 'off' => $off];
        }
        if ($do === 'plant') {
            [$on, $off, $odds] = MCC_INSIDER_PLANT;
            $sort = insider_book()[$p['trade']]['eye'][2];
            $won = random_int(1, 100) <= insider_plant_odds($sort);
            if ($won) {
                $p['you'] = max(0, $p['you'] - $off);
                $out = ['do' => 'plant', 'won' => true, 'who' => insider_folk('men')[$p['men'][$i][0]][0], 'text' => insider_lay($p, $i, $on)];
            } else {
                $p['you'] = min(100, $p['you'] + $on);
                insider_write($p, 'Something about ' . insider_folk('men')[$p['men'][$i][0]][0] . ' was found where it could not have been. Whoever put it there can write.', $on);
                $out = ['do' => 'plant', 'won' => false, 'who' => insider_folk('men')[$p['men'][$i][0]][0]];
            }
        } else {
            [$w, $odds] = MCC_INSIDER_TRACE[(int)$bold];
            $p['pips'][$i] = min(MCC_INSIDER_TOP, $p['pips'][$i] + ($bold ? 2 : 1));
            $out = ['do' => 'ready', 'of' => insider_book()[$p['trade']]['job'][2][$i][$bold ? 2 : 1]] + insider_trace($p, $w, $odds, insider_leaves(insider_book()[$p['trade']]['eye'][2], $i));
        }
        if ($p['you'] >= 100) {
            return $out + ['end' => $p['step'] === 'prep' ? insider_end($me, 'sacked', 0, $later) : insider_end($me, 'court', 50, $later)];
        }
        return $out;
    });
}

/** Percent that something written about a colleague is believed. Not by somebody who reads everything. */
function insider_plant_odds(string $method): int
{
    return MCC_INSIDER_PLANT[2] - ($method === 'paper' ? 25 : 0);
}

/** A colleague is about to be taken for it. $speak, or let them. */
function insider_speak(int $userid, int $seq, bool $speak): array|string
{
    return insider_do($userid, $seq, function (array &$me, array &$later) use ($userid, $speak): array|string {
        global $db;
        $p = &$me['plan'];
        if (!$p || $p['ask'] === null) {
            return 'That has been settled.';
        }
        $i = $p['ask'];
        $name = insider_folk('men')[$p['men'][$i][0]][0];
        $p['ask'] = null;
        if ($speak) {
            $p['men'][$i][1] = 0;
            $p['you'] = min(100, $p['you'] + MCC_INSIDER_SPOKE);
            $p['owes'] = true;
            insider_write($p, "You said that {$name} was with you. So now there are two of you to ask about.", MCC_INSIDER_SPOKE);
            return ['name' => $name, 'spoke' => true] + ($p['you'] >= 100 ? ['end' => insider_end($me, $p['step'] === 'prep' ? 'sacked' : 'court', $p['step'] === 'prep' ? 0 : 50, $later)] : []);
        }
        $p['men'][$i][2] = 1;
        $off = min($p['you'], MCC_INSIDER_LET);
        $p['you'] -= $off;
        insider_write($p, "{$name} was walked across the floor with a coat over one arm. Nobody looked at anybody.", -$off);
        $at = time() + random_int(9 * 24, 20 * 24) * 3600;
        $db->insert('v4_insider_blamed', ['userid' => $userid, 'man' => $p['men'][$i][0], 'at' => $at]);
        $later[] = fn () => insider_due($at);
        return ['name' => $name, 'spoke' => false, 'off' => $off];
    });
}

/** Think better of it. What was got ready is lost; what people think is not. */
function insider_stop(int $userid, int $seq): array|string
{
    return insider_do($userid, $seq, function (array &$me, array &$later): array|string {
        return !$me['plan'] || $me['plan']['step'] !== 'prep' ? 'It is too late to stop.' : ['end' => insider_end($me, 'stop', 0, $later)];
    });
}

function insider_can_go(array $plan): bool
{
    return $plan['step'] === 'prep' && min($plan['pips']) > 0 && array_sum($plan['pips']) >= MCC_INSIDER_READY;
}

function insider_go(int $userid, int $seq): array|string
{
    return insider_do($userid, $seq, function (array &$me) use ($userid): array|string {
        $why = insider_stuck($me, ['prep']);
        if ($why !== null) {
            return $why;
        }
        if (!insider_can_go($me['plan'])) {
            return 'It is not ready. Every one of the three things needs a start, and all of them together at least ' . MCC_INSIDER_READY . ' steps.';
        }
        if (!bar_spend($userid, 'brave', insider_brave($me))) {
            return 'You need ' . insider_brave($me) . ' brave for the night, and you have ' . $me['brave'] . '.';
        }
        $me['plan'] = ['step' => 'night', 'night_at' => time()] + $me['plan'];
        return ['night' => true];
    });
}

/** The chance that is shown and rolled. $way 0 is the quiet one. */
function insider_chance(array $plan, int $moment, int $way): int
{
    [$base, $each, $per, $owes, $greedy] = MCC_INSIDER_NIGHT;
    return max(8, min(93, $base + $each * $plan['pips'][$moment] - intdiv($plan['you'], $per) + ($plan['owes'] ? $owes : 0) + ($way === 1 ? $greedy : 0)));
}

/** What a moment brings, in percent of the haul: when it works, and when it does not. */
function insider_part(int $moment, int $way): array
{
    return [(int)round(MCC_INSIDER_PARTS[$moment] * MCC_INSIDER_WAYS[$way] / 100), (int)round(MCC_INSIDER_PARTS[$moment] * MCC_INSIDER_WAYS[2] / 100)];
}

/** One moment of the night. */
function insider_moment(int $userid, int $seq, int $way): array|string
{
    return insider_do($userid, $seq, function (array &$me, array &$later) use ($userid, $way): array|string {
        $p = &$me['plan'];
        if (!$p || $p['step'] !== 'night' || !in_array($way, [0, 1], true)) {
            return 'That moment has gone.';
        }
        $i = $p['moment'];
        $w = insider_book()[$p['trade']]['job'][3][$i][$way + 1];
        $won = random_int(1, 100) <= insider_chance($p, $i, $way);
        $p['took'] += insider_part($i, $way)[$won ? 0 : 1];
        $p['night'][] = [$way, $won];
        $p['moment']++;
        $out = ['won' => $won, 'do' => $w[0], 'text' => $won ? $w[1] : $w[2]];
        if (!$won && ++$p['slips'] > 1) {
            return $out + ['end' => insider_end($me, 'court', 0, $later)];
        }
        if (!$won) {
            $p['you'] = min(95, $p['you'] + MCC_INSIDER_SLIP);
            insider_write($p, 'Something was heard on the night, and you were not where you said.', MCC_INSIDER_SLIP);
        }
        if ($p['moment'] > 2) {
            $p['step'] = 'after';
            $p['left'] = MCC_INSIDER_SIT;
            $p['hours'] = 0;
            $firm = $p['firm'];
            $later[] = fn () => heat_add($userid, 14, 'were up late, near ' . $firm);
            $later[] = fn () => living_deed($userid, 'heists');
            $later[] = fn () => wire_post('heist', 0, "Somebody has emptied the safe at {$firm}. The doors were locked, and still are. They are asking everybody who works there.", $me['location']);
            $out['home'] = $p['took'];
        }
        return $out;
    });
}

/** Percent that the detective says your name, at the end of it. */
function insider_named(array $plan): int
{
    return max(3, min(92, (int)round($plan['you'] * 0.85)));
}

/** Go now, with the money and without the job. */
function insider_leave(int $userid, int $seq): array|string
{
    return insider_do($userid, $seq, function (array &$me, array &$later): array|string {
        return !$me['plan'] || $me['plan']['step'] !== 'after' ? 'There is nothing to run from.' : ['end' => insider_end($me, 'gone', MCC_INSIDER_GONE, $later)];
    });
}

/** What shifts do to the plan, from insider_notice(). */
function insider_days(array &$me, int $shifts, array &$later): void
{
    $p = &$me['plan'];
    if (!$me['employed'] || $me['j'] !== $p['job']) {                    // they do not work there any more
        $me['news']['end'] = $p['step'] === 'after' ? insider_end($me, 'gone', MCC_INSIDER_GONE, $later) : insider_end($me, 'stop', 0, $later);
        return;
    }
    for ($i = 0; $i < $shifts && $p; $i++) {
        $p['hours'] = min(MCC_INSIDER_HOURS, $p['hours'] + 1);
        if ($p['step'] !== 'after' || $p['left'] < 1) {
            continue;
        }
        $p['left']--;
        insider_trace($p, 8, 40, insider_book()[$p['trade']]['eye'][2]);
    }
    // it is settled one look later than the last shift, so there is an hour to use first
    if ($p['step'] === 'after' && (insider_over($p) || ($p['left'] < 1 && ($p['last'] ?? false) && $shifts > 0) || $p['you'] >= 100)) {
        $me['news']['end'] = insider_verdict($me, $later);
    } elseif ($p['step'] === 'after' && $p['left'] < 1) {
        $p['last'] = true;
    }
}

/** It is over: does the detective say your name? */
function insider_verdict(array &$me, array &$later): array
{
    if (random_int(1, 100) > insider_named($me['plan'])) {
        return insider_end($me, 'stay', 100, $later);
    }
    return $me['plan']['you'] >= MCC_INSIDER_COURT ? insider_end($me, 'court', 50, $later) : insider_end($me, 'sacked', 50, $later);
}

/** Sit down in the detective's office, once the shifts are done. */
function insider_sit(int $userid, int $seq): array|string
{
    return insider_do($userid, $seq, function (array &$me, array &$later): array|string {
        $why = insider_stuck($me, ['after']);
        return $why ?? ($me['plan']['left'] > 0 ? 'They are not ready for you yet. Go to work.' : ['end' => insider_verdict($me, $later)]);
    });
}

/**
 * The end, whichever it is: the money, the job, the law and the news, once, inside the lock. $keep is the percent of what was taken that is
 * theirs in the end. Returns ['how', 'money', 'exp', 'jail', 'case', 'firm', 'eye'].
 */
function insider_end(array &$me, string $how, int $keep, array &$later): array
{
    global $db;
    $p = $me['plan'];
    $id = $me['userid'];
    $money = (int)round(insider_haul($me['level']) * $p['took'] / 100 * $keep / 100, -1);
    $out = ['how' => $how, 'money' => $money, 'exp' => 0, 'jail' => 0, 'case' => false, 'firm' => $p['firm'], 'eye' => insider_book()[$p['trade']]['eye'][0]];
    $me['plan'] = [];
    $me['rest'] = time() + MCC_INSIDER_REST[$how === 'stop' ? 1 : 0];
    $me['talk'] = max($me['talk'], intdiv($p['you'], 2));
    $db->insert('v4_insider_jobs', ['userid' => $id, 'job' => $p['job'], 'trade' => $p['trade'], 'how' => $how, 'took' => $money, 'at' => time()]);
    if ($how === 'stop') {
        return $out;
    }
    if ($money > 0) {
        heist_money($id, $money, 'the inside job at ' . $p['firm']);
        $out['exp'] = (int)bonus_apply(insider_exp($money, $me['level']), $id, 'exp_gain');
        $db->exec('UPDATE `users` SET `exp` = `exp` + ? WHERE `userid` = ?', [$out['exp'], $id]);
        if ($how === 'stay' || $how === 'gone') {
            $later[] = fn () => progress_add($id, 'inside_jobs');
        }
    }
    $firm = $p['firm'];
    $city = $me['location'];
    if ($how !== 'stay' && $me['j'] === $p['job']) {
        $at = career_of($id, true);
        if ($at !== null) {
            career_end($at, $how === 'gone' ? 'plain' : 'sacked');
        }
        $db->exec('UPDATE `users` SET `job` = 0, `jobrank` = 0 WHERE `userid` = ? AND `job` = ?', [$id, $p['job']]);
        $me['employed'] = false;
    }
    if ($how !== 'stay') {
        $db->run('UPDATE `v4_career` SET `barred` = ?, `barred_till` = ? WHERE `userid` = ?', [$p['job'], career_day() + ($how === 'gone' ? 30 : 14), $id]);
    }
    if ($how === 'gone') {
        $later[] = fn () => heat_add($id, 20, 'did not come back to work at ' . $firm . ', and neither did the money');
        $later[] = fn () => wire_post('crime', $id, "did not turn up for work at {$firm}. The safe was not surprised", $city);
    } elseif ($how === 'court') {
        $out['case'] = law_arrest($id, max(MCC_LAW_HEAT, heat_facts($id)['level']), 'were taken out of ' . $firm . ' by the front door') > 0;
        if (!$out['case']) {                                              // too new, or in front of a judge already: a cell, and that is all
            $out['jail'] = law_jail($id, 25, 'The inside job at ' . $firm);
        }
        $later[] = fn () => wire_post('crime', $id, "has been arrested at work, at {$firm}, by somebody they had tea with every day", $city);
    } elseif ($how === 'sacked') {
        $later[] = fn () => wire_post('crime', $id, "no longer works at {$firm}. Nobody there will say why", $city);
    }
    $later[] = fn () => heat_forget($id);
    return $out;
}

/** The last few of these, for the page. */
function insider_ends(int $userid): array
{
    global $db;
    return $db->all('SELECT `n`.`how`, `n`.`took`, `n`.`at`, `n`.`trade`, `j`.`jNAME` FROM `v4_insider_jobs` AS `n` LEFT JOIN `jobs` AS `j` ON `j`.`jID` = `n`.`job` WHERE `n`.`userid` = ? ORDER BY `n`.`at` DESC, `n`.`id` DESC LIMIT 5', [$userid]);
}
