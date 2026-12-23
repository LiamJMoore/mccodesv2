<?php
declare(strict_types=1);

/**
 * LMCodes: the examination, on the last day of a course or any day after it. One sitting a day, the best mark is kept, and there are five kinds:
 *   paper   eight questions, six from the blackboard and two sums
 *   lock    four settings of five heights each and seven tries; after each try you are told how many are right, and how many belong elsewhere
 *   bench   five loads to balance on a beam that has a lean of its own, which you have to work out; the beam is changed after the third
 *   bout    ten blows; each is given away by a sign, and what the signs mean has to be learned on the way and remembered
 *   stand   eight waves and not enough wind for all of them; the first look at each is right three times in four. A page of notes tells you
 *           what is really coming, and gives a breath back
 * Pages of notes (from lessons) can be looked at, one at a time: each tells you one true thing. Notes that were smuggled in tell you the same, and
 * each look at those may be seen. The chance is on the page. tools/dev/school_sim.php plays all five and prints the marks.
 *
 * What the player must work out stays in the row and is never on the page. No money and no experience is paid.
 */
const MCC_SCHOOL_CHEATS = [      // extra looks, chance in 100 that each is seen (the teacher's own eye is added), percent of a day's earnings it costs
    'sleeve' => ['Notes in your sleeve', 2, 16, 0, 'Written small, on the inside. You will have to look at them.'],
    'paper' => ['The caretaker&rsquo;s copy', 3, 10, 6, 'The caretaker has a key, a kettle and an understanding. It is the real paper.'],
    'neighbour' => ['Your neighbour&rsquo;s page', 2, 8, 0, 'They do not have to know. If you are seen, they will be blamed as well.'],
];
const MCC_SCHOOL_SEEN = 25;               // chance in 100 that a classmate noticed what a teacher did not
const MCC_SCHOOL_BLOWS = ['ring' => [['A straight left', 'Slip it'], ['A right over the top', 'Duck'], ['A hook to the body', 'Elbow down'], ['A rush', 'Step aside'], ['A grab for the collar', 'Break the grip']]];
const MCC_SCHOOL_TELLS = ['The shoulder drops', 'The heel comes up', 'A breath goes in', 'The eyes go to the floor', 'The chin tucks'];
const MCC_SCHOOL_WAVES = [['It looks like nothing much', 'Nothing much'], ['It looks fair', 'A fair one'], ['It looks big', 'A big one'], ['It looks like the end of the world', 'The big one']];
const MCC_SCHOOL_WIND = 9;                // what you have for eight waves
const MCC_SCHOOL_KNOCK = [0, 7, 22, 45];  // what a wave takes when you are short by 0, 1, 2 or 3: a little short, often, is cheaper than very short once
const MCC_SCHOOL_LOCK_MARKS = [1 => 100, 100, 94, 82, 68, 54, 42];

/** A fresh examination of one kind. */
function school_deal(string $kind, string $board): array
{
    return match ($kind) {
        'paper' => ['qs' => school_questions($board), 'right' => 0, 'struck' => []],
        'lock' => ['code' => array_map(fn (): int => random_int(1, 5), range(1, 4)), 'log' => [], 'open' => []],
        'bench' => ['leans' => array_map(fn (): int => [-6, -5, -4, -3, 3, 4, 5, 6][random_int(0, 7)], [0, 1]), 'loads' => [], 'log' => [], 'told' => false],
        'bout' => ['means' => school_dice([0, 1, 2, 3, 4]), 'signs' => [...school_dice([0, 1, 2, 3, 4]), ...school_dice([0, 1, 2, 3, 4])], 'log' => [], 'told' => false],
        'stand' => ['waves' => array_map(fn (): int => [0, 0, 1, 1, 1, 2, 2, 2, 3, 3][random_int(0, 9)], range(1, 8)), 'looks' => [], 'wind' => MCC_SCHOOL_WIND, 'feet' => 100, 'log' => [], 'told' => false],
    };
}

function school_dice(array $list): array
{
    return school_shuffle($list, fn (int $a, int $b): int => random_int($a, $b));
}

/** Six from the board and two sums: [question, answers in their order, which is right, what is said]. */
function school_questions(string $board): array
{
    $qs = array_map(fn (int $i): array => ['f' => "{$board}:{$i}"], array_slice(school_dice(array_keys(school_words('facts')[$board])), 0, 6));
    [$a, $b, $c] = [random_int(3, 9), random_int(12, 29), random_int(2, 5)];
    $qs[] = ['s' => ["You have {$a} at {$b} each, and lose {$c} of them. What are the rest worth?", ($a - $c) > 0 ? ($a - $c) * $b : $a * $b, $a * $b - $c, ($a - $c + 1) * $b, 'The ones you lose take their price with them.']];
    if ($a - $c <= 0) {
        $qs[6] = ['s' => ["You have {$a} at {$b} each. What are they worth?", $a * $b, $a * $b + $a, ($a - 1) * $b, 'One at a time, and carry.']];
    }
    [$p, $n] = [random_int(2, 9) * 5, random_int(2, 9) * 40];
    $qs[] = ['s' => ["{$p} percent of {$n} is how much?", intdiv($p * $n, 100), intdiv($p * $n, 100) + 8, intdiv($p * $n, 100) - 4, 'Ten percent first, and then as many of those as you need.']];
    return array_map(fn (array $q): array => $q + ['o' => school_dice([0, 1, 2])], school_dice($qs));
}

/** One question ready to be asked: [question, [three answers in their order], the place of the right one, what is said]. */
function school_ask(array $q): array
{
    $x = $q['s'] ?? school_fact($q['f']);
    return [$x[0], array_map(fn (int $i): string => (string)$x[1 + $i], $q['o']), (int)array_search(0, $q['o'], true), $x[4]];
}

/** The lean of the beam that is up in a round. */
function school_lean(array $x, int $n): int
{
    return $x['leans'][$n < 3 ? 0 : 1];
}

/** The load on the beam for this round, made when it is reached: 'left' [[place, weight], ...], and 'w', the weight in your hand. */
function school_load(array &$x): array
{
    $n = count($x['log']);
    if (!isset($x['loads'][$n])) {
        do {
            $w = random_int(3, 4 + intdiv($n + 1, 2));
            $total = $w * random_int(2, 8) - school_lean($x, $n);
            $left = [];
            foreach (array_slice(school_dice([2, 3, 4, 5, 6, 7, 8]), 0, $n < 2 ? 1 : 2) as $at) {
                $left[] = [$at, random_int(2, 6)];
            }
            $rest = $total - array_sum(array_map(fn (array $l): int => $l[0] * $l[1], $left));
        } while ($rest < 1 || $rest > 9);
        $left[] = [1, $rest];
        $x['loads'][$n] = ['left' => $left, 'w' => $w];
    }
    return $x['loads'][$n];
}

/** What the wave coming looks like: right three times in four, and one out otherwise. */
function school_look(array &$x): int
{
    $n = count($x['log']);
    if (!isset($x['looks'][$n])) {
        $real = $x['waves'][$n];
        $x['looks'][$n] = random_int(1, 4) < 4 ? $real : max(0, min(3, $real + (random_int(0, 1) === 1 ? 1 : -1)));
    }
    return $x['looks'][$n];
}

/** Rounds had and rounds there are. */
function school_rounds(string $kind, array $x): array
{
    return match ($kind) { 'paper' => [$x['at'] ?? 0, 8], 'lock' => [count($x['log']), 7], 'bench' => [count($x['log']), 5], 'bout' => [count($x['log']), 10], 'stand' => [count($x['log']), 8] };
}

/** One answer. Changes $x, and returns ['ok' => it was right, 'say' => what is said], with 'mark' when it is over. A string if it is no answer. */
function school_move(string $kind, array &$x, array $in): array|string
{
    $pick = (int)($in['pick'] ?? -1);
    switch ($kind) {
        case 'paper':
            $at = $x['at'] ?? 0;
            [, $answers, $right, $why] = school_ask($x['qs'][$at]);
            if (!isset($answers[$pick]) || in_array($pick, $x['struck'], true)) {
                return 'Pick one of the answers.';
            }
            $x['right'] += $pick === $right ? 1 : 0;
            $x['at'] = $at + 1;
            $x['struck'] = [];
            $out = ['ok' => $pick === $right, 'say' => ($pick === $right ? '' : "It was: {$answers[$right]}. ") . $why];
            return $out + ($x['at'] >= 8 ? ['mark' => (int)round($x['right'] * 100 / 8)] : []);
        case 'lock':
            $try = array_map('intval', array_slice(array_values((array)($in['set'] ?? [])), 0, 4));
            if (count($try) !== 4 || min($try) < 1 || max($try) > 5) {
                return 'Set all four.';
            }
            [$placed, $near] = school_feel($x['code'], $try);
            $x['log'][] = [$try, $placed, $near];
            $n = count($x['log']);
            return ['ok' => $placed === 4, 'say' => $placed === 4 ? 'All four. It gives.' : "{$placed} right, and {$near} that belong" . ($near === 1 ? 's' : '') . ' somewhere else.']
                + ($placed === 4 ? ['mark' => MCC_SCHOOL_LOCK_MARKS[$n]] : ($n >= 7 ? ['mark' => 9 * max(array_column($x['log'], 1))] : []));
        case 'bench':
            if ($pick < 1 || $pick > 9) {
                return 'Hang it somewhere from 1 to 9.';
            }
            $load = school_load($x);
            $tilt = $load['w'] * $pick - array_sum(array_map(fn (array $l): int => $l[0] * $l[1], $load['left'])) - school_lean($x, count($x['log']));
            $x['log'][] = [$pick, $tilt];
            $x['told'] = false;
            return ['ok' => $tilt === 0, 'say' => $tilt === 0 ? 'Level. You could stand a glass on it.' : 'Down on the ' . ($tilt > 0 ? 'right' : 'left') . ', by ' . abs($tilt) . '.']
                + (count($x['log']) >= 5 ? ['mark' => array_sum(array_map(fn (array $l): int => $l[1] === 0 ? 20 : (abs($l[1]) <= 3 ? 8 : 0), $x['log']))] : []);
        case 'bout':
            if ($pick < 0 || $pick > 4) {
                return 'Do something.';
            }
            $came = $x['means'][$x['signs'][count($x['log'])]];
            $x['log'][] = [$pick, $came];
            $x['told'] = false;
            return ['ok' => $pick === $came, 'say' => MCC_SCHOOL_BLOWS['ring'][$came][0] . ($pick === $came ? '. It goes by.' : '. It does not go by.')]
                + (count($x['log']) >= 10 ? ['mark' => 10 * count(array_filter($x['log'], fn (array $l): bool => $l[0] === $l[1]))] : []);
        default:
            if ($pick < 0 || $pick > 3 || $pick > $x['wind']) {
                return $pick > $x['wind'] ? 'You have not the wind for it.' : 'Hold on somehow.';
            }
            $real = $x['waves'][count($x['log'])];
            $lost = MCC_SCHOOL_KNOCK[max(0, $real - $pick)];
            $x['wind'] -= $pick;
            $x['feet'] = max(0, $x['feet'] - $lost);
            $x['log'][] = [$pick, $real, $lost];
            $x['told'] = false;
            return ['ok' => $lost === 0, 'say' => MCC_SCHOOL_WAVES[$real][1] . '. ' . ($lost === 0 ? 'You are still where you were.' : "It moves you, by {$lost}.")] + (count($x['log']) >= 8 || $x['feet'] === 0 ? ['mark' => $x['feet']] : []);
    }
}

/** How many are right, and how many of the others belong in another place. */
function school_feel(array $code, array $try): array
{
    $placed = count(array_filter($try, fn (int $v, int $i): bool => $v === $code[$i], ARRAY_FILTER_USE_BOTH));
    $same = 0;
    foreach (range(1, 5) as $v) {
        $same += min(count(array_keys($code, $v, true)), count(array_keys($try, $v, true)));
    }
    return [$placed, $same - $placed];
}

/** Look at a page of notes: one true thing about where you are. A string if there is nothing more to be had here. */
function school_hint(string $kind, array &$x): string|array
{
    if ($kind === 'paper') {
        [, , $right] = school_ask($x['qs'][$x['at'] ?? 0]);
        $wrong = array_values(array_diff([0, 1, 2], [$right], $x['struck']));
        if (count($wrong) < 2) {
            return 'There is no more about this one in there.';
        }
        $x['struck'][] = $wrong[random_int(0, 1)];
        return ['say' => 'It is not one of those. You can cross it out.'];
    }
    if ($kind === 'lock') {
        $shut = array_values(array_diff([0, 1, 2, 3], $x['open']));
        if (count($shut) < 2) {
            return 'You know all but one. Work it out.';
        }
        $i = $shut[random_int(0, count($shut) - 1)];
        $x['open'][] = $i;
        return ['say' => 'The ' . ['first', 'second', 'third', 'fourth'][$i] . " is set at {$x['code'][$i]}."];
    }
    if ($x['told'] !== false) {
        return 'You have looked. It says the same.';
    }
    $n = count($x['log']);
    if ($kind === 'bench') {
        $load = school_load($x);
        $x['told'] = 'The load, and the beam\'s own lean, come to ' . (array_sum(array_map(fn (array $l): int => $l[0] * $l[1], $load['left'])) + school_lean($x, $n)) . ' in all.';
    } elseif ($kind === 'bout') {
        $x['told'] = 'It will be ' . lcfirst(MCC_SCHOOL_BLOWS['ring'][$x['means'][$x['signs'][$n]]][0]) . '.';
    } else {
        $x['wind']++;
        $x['told'] = 'You get a breath back, and it is really this: ' . lcfirst(MCC_SCHOOL_WAVES[$x['waves'][$n]][1]) . '. It takes ' . $x['waves'][$n] . '.';
    }
    return ['say' => $x['told']];
}

function school_grade(int $mark): int
{
    $g = 0;
    foreach (MCC_SCHOOL_GRADES as $k => [, $need]) {
        $g = $mark >= $need ? $k : $g;
    }
    return $g;
}

/** What a grade is worth on a course: [column of userstats => whole points], the difference from a grade that has been paid. */
function school_extra(array $course, int $grade, int $paid = 0): array
{
    $out = [];
    $top = max(array_map(fn (string $k): int => (int)$course[$k], array_keys(MCC_COURSE_GAINS)));
    $worth = fn (int $gives, int $g): int => max(intdiv($gives * MCC_SCHOOL_EXTRA[$g], 100), $g === 3 && $gives === $top && $gives > 0 ? 1 : 0);
    foreach (['crSTR' => 'strength', 'crAGIL' => 'agility', 'crGUARD' => 'guard', 'crLABOUR' => 'labour', 'crIQ' => 'IQ'] as $k => $stat) {
        $n = $worth((int)$course[$k], $grade) - $worth((int)$course[$k], $paid);
        if ($n > 0) {
            $out[$stat] = $n;
        }
    }
    return $out;
}

/** The chance in 100 that one look at smuggled notes is seen. */
function school_risk(string $how, string $teacher): int
{
    return max(4, MCC_SCHOOL_CHEATS[$how][2] + school_words('people')['teachers'][$teacher]['catch']);
}

/** What it costs, or 0. */
function school_cheat_cost(string $how, int $level): int
{
    return MCC_SCHOOL_CHEATS[$how][3] > 0 ? days_share(MCC_SCHOOL_CHEATS[$how][3], $level) : 0;
}

/** Sit down. $how is '' or a key of MCC_SCHOOL_CHEATS. */
function school_sit(int $userid, int $seq, int $course, string $how = '', ?int $now = null): array|string|null
{
    $now ??= time();
    return school_act($userid, $seq, function (array &$me, array $u) use ($userid, $course, $how, $now): array|string {
        global $db;
        $day = living_day($now);
        if (($why = school_shut($me, $now)) !== '') {
            return $why;
        }
        if ($me['book']['x'] !== null) {
            return 'You have a paper in front of you already.';
        }
        $p = school_paper($u, $course);
        if ($p === null || ($p['on'] && !$p['last'])) {
            return $p === null ? 'You have not done that course.' : 'The examination is on the last day.';
        }
        if ((int)$db->value('SELECT COALESCE(MAX(`sat`), 0) FROM `v4_school_papers` WHERE `userid` = ?', [$userid], 0) >= $day) {
            return 'One examination a day. They have locked the hall.';
        }
        if ($how !== '' && !isset(MCC_SCHOOL_CHEATS[$how])) {
            return 'That is not a way of doing it.';
        }
        $cost = $how === '' ? 0 : school_cheat_cost($how, (int)$u['level']);
        if (!wallet_take($userid, 'money', $cost)) {
            return 'The caretaker does not give credit. He mentions it twice.';
        }
        [$teacher, $board, $kind] = school_room($p['c']);
        $db->exec('UPDATE `v4_school_papers` SET `sat` = ?, `tries` = `tries` + 1 WHERE `userid` = ? AND `course` = ?', [$day, $userid, $course]);
        $x = school_deal($kind, $board);
        if ($kind === 'bench') {
            school_load($x);
        } elseif ($kind === 'stand') {
            school_look($x);
        }
        $me['book']['x'] = ['course' => $course, 'kind' => $kind, 'board' => $board, 'teacher' => $teacher, 'day' => $day, 'notes' => $p['notes'], 'how' => $how, 'sly' => $how === '' ? 0 : MCC_SCHOOL_CHEATS[$how][1], 'looks' => 0,
            'mate' => school_mates($userid, $course)[random_int(0, 3)], 'x' => $x];
        return ['began' => true, 'cost' => $cost];
    });
}

/** One answer in the examination that is open. */
function school_play(int $userid, int $seq, array $in): array|string|null
{
    return school_act($userid, $seq, function (array &$me, array $u) use ($userid, $in): array|string {
        $e = $me['book']['x'];
        if ($e === null) {
            return 'You are not sitting anything.';
        }
        $got = school_move($e['kind'], $e['x'], $in);
        if (is_string($got)) {
            return $got;
        }
        if (isset($got['mark'])) {
            return $got + school_marked($me, $u, $e, $got['mark']);
        }
        if ($e['kind'] === 'bench') {
            school_load($e['x']);
        } elseif ($e['kind'] === 'stand') {
            school_look($e['x']);
        }
        $me['book']['x'] = $e;
        return $got;
    });
}

/** Look at your notes, or at the ones that you ought not to have. */
function school_peek(int $userid, int $seq, bool $sly, ?int $now = null): array|string|null
{
    $now ??= time();
    return school_act($userid, $seq, function (array &$me, array $u) use ($userid, $sly, $now): array|string {
        global $db;
        $e = $me['book']['x'];
        if ($e === null || $e[$sly ? 'sly' : 'notes'] < 1) {
            return 'There is nothing left to look at.';
        }
        $got = school_hint($e['kind'], $e['x']);
        if (is_string($got)) {
            return $got;
        }
        $e[$sly ? 'sly' : 'notes']--;
        if ($sly) {
            $e['looks']++;
            if (random_int(1, 100) <= school_risk($e['how'], $e['teacher'])) {
                $me['caught']++;
                $me['barred'] = $now + MCC_SCHOOL_BAR_DAYS * 86400;
                school_regard($me, 't', $e['teacher'], -4);
                if ($e['how'] === 'neighbour') {
                    school_regard($me, 'm', $e['mate'], -3);
                }
                $db->exec('UPDATE `v4_school_papers` SET `caught` = ? WHERE `userid` = ? AND `course` = ?', [$now, $userid, $e['course']]);
                $name = (string)$db->value('SELECT `crNAME` FROM `courses` WHERE `crID` = ?', [$e['course']], '');
                wire_post('event', $userid, "was caught cheating in the {$name} examination");
                $me['book']['x'] = null;
                return ['caught' => true, 'teacher' => $e['teacher'], 'how' => $e['how'], 'mate' => $e['mate']];
            }
        }
        $me['book']['x'] = $e;
        return $got + ['peek' => true];
    });
}

/** It is over: write the mark down, pay what a better grade is worth, and tell the city about a first. Inside school_act(). */
function school_marked(array &$me, array $u, array $e, int $mark): array
{
    global $db;
    $me['book']['x'] = null;
    $p = school_paper($u, $e['course']);
    if ($p === null) {
        return ['grade' => 0, 'extra' => []];
    }
    $userid = (int)$u['userid'];
    $grade = school_grade($mark);
    $extra = $grade > $p['paid'] ? school_extra($p['c'], $grade, $p['paid']) : [];
    if ($grade > $p['grade']) {
        $count = [1 => 'passes', 2 => 'merits', 3 => 'firsts'];
        $me[$count[$grade]]++;
        if ($p['grade'] > 0) {
            $me[$count[$p['grade']]] = max(0, $me[$count[$p['grade']]] - 1);
        }
        if ($grade === 3 && (int)$p['c']['crDAYS'] >= 5) {
            wire_post('event', $userid, "took a first in {$p['c']['crNAME']}");
        }
    }
    $db->exec('UPDATE `v4_school_papers` SET `mark` = GREATEST(`mark`, ?), `grade` = GREATEST(`grade`, ?), `paid` = GREATEST(`paid`, ?) WHERE `userid` = ? AND `course` = ?', [$mark, $grade, $grade, $userid, $e['course']]);
    if ($extra) {
        $db->exec('UPDATE `userstats` SET ' . implode(', ', array_map(fn (string $s): string => "`{$s}` = `{$s}` + ?", array_keys($extra))) . ' WHERE `userid` = ?', [...array_values($extra), $userid]);
    }
    school_regard($me, 't', $e['teacher'], $grade >= 2 ? 1 : 0);
    if ($e['looks'] > 0 && $me['book']['hush'] === null && random_int(1, 100) <= MCC_SCHOOL_SEEN) {
        $me['book']['hush'] = ['mate' => $e['mate'], 'teacher' => $e['teacher'], 'course' => $e['course'], 'ask' => days_share(MCC_SCHOOL_HUSH, (int)$u['level'])];
    }
    return ['grade' => $grade, 'extra' => $extra, 'better' => $mark > $p['mark'], 'best' => max($mark, $p['mark']), 'teacher' => $e['teacher'], 'name' => $p['c']['crNAME'], 'hush' => $me['book']['hush'] !== null];
}
