<?php
declare(strict_types=1);

/**
 * The subjects at the local school. A course belongs to the subject it teaches most of, so a course staff write tomorrow
 * finds its own place. Finishing everything in a subject is worth a small bonus for good, and most courses leave you able to do something (MCC_KNOW).
 *
 * Who has finished what is a line in v3_perks ('school:hands'), written when the last course ends or when somebody who
 * finished before there were subjects next opens the page. A course added later does not take it away.
 */
/** key => [name, the column of `courses` it follows, what is said of it, the bonus for finishing (kind, percent), the bonus in words]. */
const MCC_SUBJECTS = [
    'books' => ['Books and Law', 'crIQ', 'For people who would rather not be hit.', ['exp_gain', 3], '3% more experience'],
    'trades' => ['The Trades', 'crLABOUR', 'Honest hands. What you do with them is your affair.', ['job_pay', 4], '4% more in wages'],
    'ring' => ['The Ring', 'crSTR', 'Bring your own towel.', ['fight_damage', 2], '2% harder punches'],
    'hands' => ['Quick and Quiet', 'crAGIL', 'Nobody saw you enrol.', ['crime_success', 1], '1 point better at every crime'],
    'guard' => ['Standing Firm', 'crGUARD', 'How to be hit, and mind less.', ['fight_guard', 2], '2% better guard'],
];

/**
 * WHAT YOU KNOW DOES SOMETHING. A course that is about something leaves you knowing it, whoever wrote the course: it is found by the words in its name.
 * key => [what it is called, words in the name of a course that teach it, what it does, the page]. What is said here is done where school_knows() is
 * asked, in the page named. The last four are known and do nothing yet, so the school does not promise anything for them.
 */
const MCC_KNOW = [
    'locks' => ['Locks', '/\block(s|smith|picking)?\b/i', 'You can tell what locks a house has as soon as you stand across the street from it', 'breakin.php'],
    'law' => ['Contract law', '/\b(contract|criminal|common) law\b/i', 'A bargain in court costs you a tenth less, and a day less of probation', 'court.php'],
    'anatomy' => ['Anatomy', '/\banatomy\b|\brescue\b|first aid/i', 'Once a day in hospital you can set yourself right: a quarter off what is left, 20 minutes at most', 'hospital.php'],
    'engines' => ['Engines', '/\bengines?\b|\bmotor/i', 'You can hear what a parked car is worth to the fence, and in parts, before you touch it', 'motors.php'],
    'cards' => ['Cards', '/\bcards?\b/i', 'At blackjack you know what the book says about each hand', 'backroom.php'],
    'sea' => ['The sea', '/seamanship|\bnaval\b|\brigging\b|\bsailing\b/i', '4 points better at bringing a boat in, and at diving', 'port.php'],
    'chemistry' => ['Chemistry', '/chemistry|distilling/i', 'You can say to within a few hours when a barrel will be at its best', 'still.php'],
    'tunnels' => ['Old walls', '/bricklaying|structural|\bpit\b|\bmining\b|\blatin\b/i', 'Once a day you can listen in the tunnels without burning any oil', 'under.php'],
    'figures' => ['Figures', '/balance sheet|bookkeeping|accounting/i', 'Once in each loan you can check the shark&rsquo;s sums, and he takes a day&rsquo;s interest off', 'loanshark.php'],
    'ring' => ['The ring', '/\bboxing\b|heavyweight|\bjudo\b|\bfencing\b/i', 'Before a fight you can tell how many turns each of you would need', 'battletent.php'],
    'quiet' => ['Going unseen', '/overlooked|quillon/i', 'In a house you know which stair will creak, without having to hear it', 'prowl.php'],
    'letters' => ['Letters', '/shorthand|typing/i', 'You get half as much again on to a shirt cuff', 'con.php'],
    'politics' => ['Politics', '/politics|statecraft/i', '', ''],
    'wind' => ['Wind', '/lifting|altitude|ballroom/i', '', ''],
];

/**
 * Does a player know something? $what is a key of MCC_KNOW. On a player's own page this costs no query: it reads the list of perks,
 * which the page has loaded already (engine/mods/Perks.php). For somebody else it costs one, and none after perks_of(0, $ids).
 */
function school_knows(int $userid, string $what): bool
{
    return isset(perks_of($userid)["know:{$what}"]);
}

/** The degree somebody holds ('law', 'medicine', 'works', 'arms'), or ''. Costs what school_knows() costs. */
function school_degree(int $userid): string
{
    return (string)(perks_of($userid)['school:degree'] ?? '');
}

/** What a course of this name teaches: keys of MCC_KNOW. */
function school_teaches(string $name): array
{
    return array_keys(array_filter(MCC_KNOW, fn (array $k): bool => preg_match($k[1], $name) === 1));
}

/** The end of the letter somebody gets on finishing a course. HTML. */
function school_leaves(string $name): string
{
    $does = array_filter(array_map(fn (string $k): string => MCC_KNOW[$k][2], school_teaches($name)));
    return ($does ? ' From now on: ' . implode('. ', $does) . '.' : '') . " The examination can be sat on any day you like. <a href='education.php?v=exam'>The school</a>";
}

/** Write down what a player has learned from courses with these names. It is theirs for good. */
function school_learn(int $userid, array $names): void
{
    global $db;
    foreach (array_unique(array_merge([], ...array_map('school_teaches', array_values($names)))) as $k) {
        if (!isset(perks_of($userid)["know:{$k}"]) && $db->exec('INSERT IGNORE INTO `v3_perks` (`userid`, `perk`, `value`, `bought`) VALUES (?, ?, ?, ?)', [$userid, "know:{$k}", '1', time()]) === 1) {
            $GLOBALS['mcc_perks_stale'][$userid] = true;
        }
    }
}

/** Blackjack as the book has it, for this house: many packs, the dealer draws to a soft 17, no splitting. */
function school_card_book(int $total, bool $soft, int $dealer, bool $can_double): string
{
    $d = $dealer;                                      // 2 to 11, an ace being 11
    if ($soft) {
        $double = match ($total) { 13, 14 => $d === 5 || $d === 6, 15, 16 => $d >= 4 && $d <= 6, 17 => $d >= 3 && $d <= 6, 18 => $d >= 2 && $d <= 6, 19 => $d === 6, default => false };
        return $double && $can_double ? 'Double' : ($total >= 19 || ($total === 18 && $d <= 8) ? 'Stand' : 'Hit');
    }
    $double = match ($total) { 9 => $d >= 3 && $d <= 6, 10 => $d <= 9, 11 => true, default => false };
    return $double && $can_double ? 'Double' : ($total >= 17 || ($total >= 13 && $d <= 6) || ($total === 12 && $d >= 4 && $d <= 6) ? 'Stand' : 'Hit');
}

/** Set yourself right in hospital. What it took off in minutes, or why not. $now is for the tests. */
function school_mend(int $userid, ?int $now = null): int|string
{
    global $db;
    $out = 'You would not know where to begin.';
    if (school_mends($userid) < 1) {
        return $out;
    }
    $db->attempt(function () use ($db, $userid, $now, &$out): bool {
        $left = (int)$db->value('SELECT `hospital` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ($left < 4) {
            $out = $left === 0 ? 'There is nothing wrong with you.' : 'You will be out before you have found the scissors.';
            return false;
        }
        if (!perk_use($userid, 'school_mend', school_mends($userid), date('Y-m-d', $now ?? time()))) {
            $out = 'You have done what you can for today.';
            return false;
        }
        $out = max(1, min(MCC_SCHOOL_MEND_MOST, intdiv($left, 4)));
        $db->exec('UPDATE `users` SET `hospital` = `hospital` - ? WHERE `userid` = ?', [$out, $userid]);
        return true;
    });
    return $out;
}

/** How often a day somebody may set themselves right: twice with the degree, once with the course, or never. */
function school_mends(int $userid): int
{
    return school_degree($userid) === 'medicine' ? 2 : (school_knows($userid, 'anatomy') ? 1 : 0);
}

/** How often a day somebody may listen in the tunnels and burn no oil. */
function school_listens(int $userid): int
{
    return school_degree($userid) === 'works' ? 3 : (school_knows($userid, 'tunnels') ? 1 : 0);
}

/** Check the shark's sums: a day's interest off a loan that is three days old, once a loan. What came off, or why not. */
function school_sums(int $userid, ?int $now = null): int|string
{
    global $db;
    $out = 'You would not know where to look.';
    if (!school_knows($userid, 'figures')) {
        return $out;
    }
    $db->attempt(function () use ($db, $userid, $now, &$out): bool {
        $now ??= time();
        $db->value('SELECT `userid` FROM `v3_loans` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $l = loan_of($userid, $now);
        $off = $l === null ? 0 : min(intdiv($l['principal'] * loan_rate_permille($userid), 1000), $l['owed'] - 1);
        if ($off < 1 || $l['taken'] > $now - MCC_SCHOOL_SUMS_DAYS * 86400) {
            $out = $l === null ? 'You owe him nothing.' : 'He has hardly begun. Give him time to make a mistake.';
            return false;
        }
        if ($db->value("SELECT `value` FROM `v3_perks` WHERE `userid` = ? AND `perk` = 'school:sums' FOR UPDATE", [$userid], '') === (string)$l['taken']) {
            $out = 'You have been through this one with him already.';
            return false;
        }
        perk_set($userid, 'school:sums', (string)$l['taken']);
        $db->exec('UPDATE `v3_loans` SET `repaid` = `repaid` + ? WHERE `userid` = ?', [$off, $userid]);
        $out = $off;
        return true;
    });
    return $out;
}
/** Before a fight, for somebody who knows the ring: how many turns each would need, on the health they have. HTML, or nothing. */
function school_turns(int $userid, array $me, array $them, array $kit): string
{
    if (!school_knows($userid, 'ring')) {
        return '';
    }
    $n = fn (int $hp, array $a, array $d): string => number_format(max(1, (int)ceil($hp / max(0.0001, fight_worth($a, $d)))));
    return '<p>You have been taught to look. You would need about <b>' . $n((int)$them['hp'], $kit['a'], $kit['d']) . '</b> turns, and they would need about <b>' . $n((int)$me['hp'], $kit['d'], $kit['a']) . '</b>.</p>';
}

const MCC_SCHOOL_MEND_MOST = 20;          // minutes
const MCC_SCHOOL_SUMS_DAYS = 3;           // a loan has to be this old, so that borrowing and paying back at once is never free
const MCC_SCHOOL_SEA = 4;                 // points on a run or a dive
const MCC_SCHOOL_LAW = 10;                // percent off the fine of a bargain, and a day of probation

/** The subject a course belongs to: the stat it gives the most of. One that teaches nothing goes with the books. */
function course_subject(array $course): string
{
    $best = 'books';
    foreach (MCC_SUBJECTS as $key => $s) {
        $best = (int)$course[$s[1]] > (int)$course[MCC_SUBJECTS[$best][1]] ? $key : $best;
    }
    return $best;
}

/** Courses by subject, in the order of the list above: [subject => [course, ...]]. Subjects nobody teaches are left out. */
function school_subjects(array $courses): array
{
    $out = array_fill_keys(array_keys(MCC_SUBJECTS), []);
    foreach ($courses as $c) {
        $out[course_subject($c)][] = $c;
    }
    return array_filter($out);
}

/** Write down any subject a player has now finished, and tell them. $subjects is what school_subjects(course_list()) returns. */
function school_mark(int $userid, ?array $subjects = null): void
{
    global $db;
    $subjects ??= school_subjects(course_list($userid));
    school_learn($userid, array_column(array_filter(array_merge([], ...array_values($subjects)), fn (array $c): bool => (int)$c['done'] === 1), 'crNAME'));
    $own = perks_of($userid);
    foreach ($subjects as $key => $courses) {
        if (isset($own["school:{$key}"]) || array_filter($courses, fn (array $c): bool => (int)$c['done'] !== 1)) {
            continue;
        }
        if ($db->exec('INSERT IGNORE INTO `v3_perks` (`userid`, `perk`, `value`, `bought`) VALUES (?, ?, ?, ?)', [$userid, "school:{$key}", '1', time()]) === 1) {
            event_add($userid, 'You have finished everything the school teaches in <b>' . e(MCC_SUBJECTS[$key][0]) . '</b>. It leaves you with ' . MCC_SUBJECTS[$key][4] . ", for good. <a href='education.php'>Your school</a>");
            $GLOBALS['mcc_perks_stale'][$userid] = true;
        }
    }
}

/** The bonuses of finished subjects, for engine/Bonus.php. No query for the player whose page it is. */
function school_bonus(int $userid, string $kind): int
{
    $n = 0;
    foreach (MCC_SUBJECTS as $key => $s) {
        $n += $s[3][0] === $kind && isset(perks_of($userid)["school:{$key}"]) ? $s[3][1] : 0;
    }
    return $n;
}
bonus_provide('school_bonus', 'What school taught you', 'education.php');

/** A classroom for each subject, 320 by 150. */
function school_svg(string $subject): string
{
    [$wall, $floor] = ['books' => ['#2B3A3F', '#4A3524'], 'trades' => ['#3A342B', '#57503F'], 'ring' => ['#3A2224', '#C9C2B0'], 'hands' => ['#1E2438', '#2C2A3A'], 'guard' => ['#2C3A33', '#6A5A3C']][$subject];
    $in = match ($subject) {
        'books' => "<path d='M18 18h84v84H18z' fill='#3E2A1B'/>" . implode('', array_map(fn (int $i): string => "<path d='M" . (22 + $i % 11 * 7) . ' ' . (22 + intdiv($i, 11) * 27 + $i * 5 % 4) . "h5.5V" . (43 + intdiv($i, 11) * 27) . "h-5.5z' fill='" . ['#A3473B', '#C99A4B', '#4F7F78', '#D9D0B8', '#6B5A86'][$i * 7 % 5] . "'/>", range(0, 32)))
            . "<path d='M176 100V74h92v26M184 100v30M260 100v30' fill='#6B4A2E' stroke='#6B4A2E' stroke-width='6'/><path d='M206 74q8-9 18 0 10-9 18 0v-4q-8-9-18 0-10-9-18 0z' fill='#F0E8D3'/><path d='M258 74V56l10-8' stroke='#B8A36A' stroke-width='3' fill='none'/><path d='M260 42l18 8-6 9-16-9z' fill='#4F8F6B'/><path d='M262 58l-44 16h50z' fill='#F9DE9A' opacity='.28'/>",
        'trades' => "<path d='M24 22h150v52H24z' fill='#6E5A3E'/><path d='M44 30v26M38 30h12v9H38z' stroke='#8A5327' stroke-width='5' fill='#B9C0C6'/><path d='M74 30l22 30M92 28l4 4-24 28-4-4z' stroke='#C9382F' stroke-width='3' fill='#B9C0C6'/><path d='M116 30h44v8l-44 12z' fill='#C3C9CF'/><path d='M112 28h9v13h-9z' fill='#8A5327'/>"
            . "<path d='M20 100h190v9H20zM34 109h9v26h-9zM188 109h9v26h-9z' fill='#8A6A42'/><path d='M70 100V88h34v12z' fill='#4B5259'/><path d='M238 60h50v70h-50z' fill='#4B5259'/><path d='M246 70h34v26h-34z' fill='#23282D'/><circle cx='263' cy='83' r='8' fill='#F1B74A'/><path d='M252 60V20h22v40' fill='#5E666E'/>",
        'ring' => "<path d='M0 104h320v46H0z' fill='#C9C2B0'/><path d='M0 58h320M0 74h320M0 90h320' stroke='#E9E3D3' stroke-width='4'/><path d='M30 48h12v70H30zM278 48h12v70h-12z' fill='#C9382F'/><path d='M150 0v34' stroke='#8C8272' stroke-width='3'/><path d='M136 34h28q7 33 0 62h-28q-7-29 0-62z' fill='#8E3B2B'/><path d='M133 56h34' stroke='#6B2A1E' stroke-width='3'/><path d='M206 104l6-24h18l6 24z' fill='#6C6C74'/><path d='M202 78h32v5h-32z' fill='#8C939B'/>",
        'hands' => "<path d='M34 20h64v84H34z' fill='#0E1324'/><circle cx='78' cy='42' r='11' fill='#F2E9C9'/><path d='M66 20v84M34 62h64' stroke='#5A5F7E' stroke-width='4'/><path d='M168 26h72v108h-72z' fill='#4A3A2C'/><path d='M176 34h56v40h-56zM176 82h56v44h-56z' fill='#3A2C20'/><circle cx='228' cy='78' r='5' fill='#D4AF37'/><path d='M226 88h4v8h-4z' fill='#111'/><path d='M124 134v-26q0-14 14-14t14 14v26z' fill='#0B0D14'/><circle cx='140' cy='84' r='10' fill='#0B0D14'/><path d='M150 104l16-10' stroke='#0B0D14' stroke-width='7'/><path d='M34 104L10 150h110L98 104z' fill='#F2E9C9' opacity='.08'/>",
        default => "<path d='M0 108h320v42H0z' fill='#6A5A3C'/><path d='M40 24h54v66H40z' fill='#E9E3D3'/><path d='M67 34v46M52 46h30M56 80l11-20 11 20' stroke='#8E2F26' stroke-width='5' fill='none'/><path d='M158 36l38-12 38 12v30q0 30-38 46-38-16-38-46z' fill='#8C939B'/><path d='M168 43l28-9 28 9v24q0 23-28 35-28-12-28-35z' fill='#3E6E79'/><path d='M196 34v68M168 62h56' stroke='#D4AF37' stroke-width='5'/><path d='M264 118V52h8v66zM250 58h36v7h-36z' fill='#8A5327'/>",
    };
    return "<svg viewBox='0 0 320 150' preserveAspectRatio='xMidYMid slice' aria-hidden='true'><path d='M0 0h320v150H0z' fill='{$wall}'/><path d='M0 122h320v28H0z' fill='{$floor}'/>{$in}</svg>";
}
