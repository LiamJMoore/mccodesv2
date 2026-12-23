<?php
declare(strict_types=1);

/**
 * LMCodes: the classroom. While a course runs there is one lesson a day: something happens, and then there is a question on the board. Whoever never
 * comes finishes on the same day with the same stats. Coming gives notes (up to MCC_SCHOOL_NOTES for a course), and notes are what help in the
 * examination (engine/mods/SchoolExam.php). A course that is finished can be sat in on, for the same notes.
 *
 * MONEY. Lessons and examinations pay nothing, and give no experience. A grade is worth MCC_SCHOOL_EXTRA percent of what the course itself gave, once.
 *
 * STATE. One row a player in v4_scholars, locked for every press; `seq` moves by one each time, so the same press from several browsers counts once.
 * `book`: 't' => [teacher => regard], 'm' => [classmate => regard], 'seen' => scenes had, 'facts' => what the board has said, 'last' => today's lesson,
 * 'x' => the examination that is open, 'hush' => a classmate who saw something, 'study' => a degree under way (engine/mods/SchoolDegree.php).
 * A day's lesson is worked out from the player, the day and a secret, so looking at the page writes nothing.
 */
const MCC_SCHOOL_NOTES = 5;               // pages of notes at most, for one course
const MCC_SCHOOL_GRADES = [1 => ['Pass', 40], 2 => ['Merit', 60], 3 => ['First', 80]];
const MCC_SCHOOL_EXTRA = [0, 1, 2, 3];    // percent of the course's own stats, by grade; a better grade later pays the difference
const MCC_SCHOOL_PAST = [3, 7, 12];       // regard at which a teacher tells you the next thing
const MCC_SCHOOL_LIKES = 4;               // regard at which a classmate has something to say to you
const MCC_SCHOOL_BAR_DAYS = 7;            // kept out of lessons and examinations for being caught
const MCC_SCHOOL_TOLD_DAYS = 3;           // and for being told on
const MCC_SCHOOL_HUSH = 4;                // percent of a day's earnings that a classmate asks to have seen nothing

/** [teacher, blackboard, examination, words in the name of a course]. The first that fits is the one; otherwise it goes by subject. */
const MCC_SCHOOL_ROOMS = [
    ['master', 'quiet', 'bout', '/no name/i'], ['karr', 'body', 'stand', '/rescue|lifting|altitude|endurance/i'], ['karr', 'body', 'paper', '/anatomy|first aid/i'],
    ['thrale', 'law', 'paper', '/\blaw\b/i'], ['tull', 'figures', 'paper', '/balance sheet|bookkeeping|accounting/i'], ['vane', 'power', 'paper', '/politics|statecraft/i'],
    ['thrale', 'words', 'paper', '/shorthand|typing|latin/i'], ['fogg', 'mixing', 'lock', '/chemistry|distilling/i'], ['lusk', 'sea', 'lock', '/gunnery/i'], ['lusk', 'sea', 'bench', '/rigging|knots/i'],
    ['lusk', 'sea', 'stand', '/seamanship|sailing|naval/i'], ['pym', 'quiet', 'paper', '/\bcards?\b|overlooked/i'], ['pym', 'quiet', 'lock', '/\block/i'],
    ['cass', 'ring', 'bout', '/boxing|heavyweight|judo|fencing|ballroom|quillon/i'], ['stroud', 'trades', 'bench', '/brick|structural|\bpit\b|engine|motor|mining/i'],
];
const MCC_SCHOOL_ROOM_OF = ['books' => ['thrale', 'words', 'paper'], 'trades' => ['stroud', 'trades', 'bench'], 'ring' => ['cass', 'ring', 'bout'], 'hands' => ['pym', 'quiet', 'lock'], 'guard' => ['karr', 'body', 'stand']];

/** Who takes a course, what is on the board, and how it is examined: [teacher, blackboard, examination]. */
function school_room(array $course): array
{
    foreach (MCC_SCHOOL_ROOMS as [$teacher, $board, $exam, $words]) {
        if (preg_match($words, (string)$course['crNAME'])) {
            return [$teacher, $board, $exam];
        }
    }
    return MCC_SCHOOL_ROOM_OF[course_subject($course)];
}

/** One of the lists in engine/school/, read once. */
function school_words(string $which): array
{
    return once("school_{$which}", fn (): array => require dirname(__DIR__) . "/school/{$which}.php");
}

/** Numbers that stay the same for a label, and that nobody who has read this file can work out. */
function school_random(string $label): Closure
{
    global $_CONFIG;
    return art_random((int)hexdec(substr(hash_hmac('sha256', 'school|' . $label, (string)($_CONFIG['code'] ?? '')), 0, 7)));
}

/** A list in an order of its own. */
function school_shuffle(array $list, Closure $r): array
{
    for ($i = count($list) - 1; $i > 0; $i--) {
        $j = $r(0, $i);
        [$list[$i], $list[$j]] = [$list[$j], $list[$i]];
    }
    return $list;
}

function school_me(int $userid, bool $lock = false): array
{
    global $db;
    $r = $db->row('SELECT * FROM `v4_scholars` WHERE `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$userid]) ?? ['userid' => $userid, 'seq' => 0, 'book' => '', 'degree' => '', 'taken' => 0, 'firsts' => 0, 'merits' => 0, 'passes' => 0, 'caught' => 0, 'barred' => 0];
    $book = json_decode((string)$r['book'], true);
    $r['book'] = (is_array($book) ? $book : []) + ['t' => [], 'm' => [], 'seen' => [], 'facts' => [], 'last' => null, 'x' => null, 'hush' => null, 'study' => null];
    foreach (['userid', 'seq', 'taken', 'firsts', 'merits', 'passes', 'caught', 'barred'] as $k) {
        $r[$k] = (int)$r[$k];
    }
    return $r;
}

/**
 * One press of a button. The player's own row is locked, then their row at the school. $do gets the school's row to change and the player's, and
 * returns what happened, or a string saying why nothing did. Null is a press that has been counted already.
 */
function school_act(int $userid, int $seq, callable $do): array|string|null
{
    global $db;
    $out = null;
    $db->attempt(function () use ($db, $userid, $seq, $do, &$out): bool {
        $out = null;
        $u = $db->row('SELECT `userid`, `username`, `level`, `course`, `cdays`, `jail`, `hospital` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $db->run("INSERT INTO `v4_scholars` (`userid`, `book`) VALUES (?, '') ON DUPLICATE KEY UPDATE `seq` = `seq`", [$userid]);
        $me = school_me($userid, true);
        if ($me['seq'] !== $seq) {
            return false;
        }
        if ((int)$u['jail'] > 0 || (int)$u['hospital'] > 0) {
            $out = (int)$u['jail'] > 0 ? 'The school is not going to come to the cells. You are out in ' . $u['jail'] . ' minutes.' : 'You are in a hospital bed, for ' . $u['hospital'] . ' more minutes. The lesson will wait.';
            return false;
        }
        $out = $do($me, $u);
        if (!is_array($out)) {
            return false;
        }
        $db->exec('UPDATE `v4_scholars` SET `seq` = `seq` + 1, `book` = ?, `degree` = ?, `taken` = ?, `firsts` = ?, `merits` = ?, `passes` = ?, `caught` = ?, `barred` = ? WHERE `userid` = ?',
            [json_encode($me['book']), $me['degree'], $me['taken'], $me['firsts'], $me['merits'], $me['passes'], $me['caught'], $me['barred'], $userid]);
        return true;
    });
    return $out;
}

/** Everything a player has on paper: [course => row]. */
function school_papers(int $userid): array
{
    global $db;
    return array_map(fn (array $r): array => array_map('intval', $r), array_column($db->all('SELECT * FROM `v4_school_papers` WHERE `userid` = ?', [$userid]), null, 'course'));
}

/** Count their grades again from their papers, when papers have gone or come back all at once (engine/mods/Family.php). Inside a transaction. */
function school_count(int $userid): void
{
    global $db;
    $db->run('UPDATE `v4_scholars` AS `s` LEFT JOIN (SELECT `userid`, SUM(`grade` = 3) AS `a`, SUM(`grade` = 2) AS `b`, SUM(`grade` = 1) AS `c` FROM `v4_school_papers` WHERE `userid` = ? GROUP BY `userid`) AS `p` ON `p`.`userid` = `s`.`userid`
        SET `s`.`firsts` = COALESCE(`p`.`a`, 0), `s`.`merits` = COALESCE(`p`.`b`, 0), `s`.`passes` = COALESCE(`p`.`c`, 0) WHERE `s`.`userid` = ?', [$userid, $userid]);
}

/** One course's paper, and the course, for a player who is on it or has finished it. Null if neither. Inside school_act(). */
function school_paper(array $u, int $course): ?array
{
    global $db;
    $c = $db->row('SELECT * FROM `courses` WHERE `crID` = ?', [$course]);
    $on = (int)$u['course'] === $course;
    if ($c === null || (!$on && $db->value('SELECT 1 FROM `coursesdone` WHERE `userid` = ? AND `courseid` = ? LIMIT 1', [$u['userid'], $course]) === null)) {
        return null;
    }
    $db->run('INSERT INTO `v4_school_papers` (`userid`, `course`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `tries` = `tries`', [$u['userid'], $course]);
    return ['c' => $c, 'on' => $on, 'last' => $on && (int)$u['cdays'] <= 1] + array_map('intval', $db->row('SELECT * FROM `v4_school_papers` WHERE `userid` = ? AND `course` = ? FOR UPDATE', [$u['userid'], $course]));
}

/** Add to what somebody thinks of the player, 't' for a teacher and 'm' for a classmate. */
function school_regard(array &$me, string $who, string $key, int $by): int
{
    return $me['book'][$who][$key] = max(-9, min(20, (int)($me['book'][$who][$key] ?? 0) + $by));
}

/** How many pages of notes one lesson is worth: a short course has short notes, but all of them can be had by coming to all of it. */
function school_page_worth(array $course): int
{
    return (int)ceil(MCC_SCHOOL_NOTES / max(1, min(MCC_SCHOOL_NOTES, (int)$course['crDAYS'])));
}

/** The four people a player sits with on a course. */
function school_mates(int $userid, int $course): array
{
    return array_slice(school_shuffle(array_keys(school_words('people')['mates']), school_random("mates|{$userid}|{$course}")), 0, 4);
}

/** Today's lesson: the scene, who is next to you, the order of the answers, and what is on the board. The same all day, until it has been had. */
function school_lesson(int $userid, array $me, array $course, int $day): array
{
    $r = school_random("lesson|{$userid}|{$course['crID']}|{$day}");
    [$teacher, $board] = school_room($course);
    $all = [];
    foreach (['any', $board] as $from) {
        foreach (array_keys(school_words('scenes')[$from]) as $i) {
            $all[] = "{$from}:{$i}";
        }
    }
    $left = array_values(array_diff($all, $me['book']['seen'])) ?: $all;
    $facts = array_map(fn (int $i): string => "{$board}:{$i}", array_keys(school_words('facts')[$board]));
    $new = array_values(array_diff($facts, $me['book']['facts'])) ?: $facts;
    $mates = school_mates($userid, (int)$course['crID']);
    return ['day' => $day, 'course' => (int)$course['crID'], 'teacher' => $teacher, 'scene' => $left[$r(0, count($left) - 1)], 'mate' => $mates[$r(0, 3)], 'fact' => $new[$r(0, count($new) - 1)],
        'ways' => school_shuffle([0, 1, 2], $r), 'answers' => school_shuffle([0, 1, 2], $r), 'did' => null, 'said' => null];
}

function school_scene(string $id): array
{
    [$from, $i] = explode(':', $id);
    return school_words('scenes')[$from][(int)$i] ?? school_words('scenes')['any'][0];
}

function school_fact(string $id): array
{
    [$from, $i] = explode(':', $id);
    return school_words('facts')[$from][(int)$i] ?? school_words('facts')['law'][0];
}

/** Put the names into a line. Plain text. */
function school_say(string $line, string $teacher, string $mate): string
{
    $people = school_words('people');
    $name = $people['teachers'][$teacher]['name'];
    $short = match ($teacher) { 'master' => 'the Master', 'karr' => 'the Matron', 'cass' => 'Cass', default => substr($name, (int)strrpos($name, ' ') + 1) };
    $m = $people['mates'][$mate]['name'];
    $line = strtr($line, ['{T}' => $short, '{M}' => $mate === 'quiet' ? 'the one at the back' : $m]);
    return (string)preg_replace_callback('/(^|[.!?]"? )(the )/', fn (array $x): string => $x[1] . 'The ', $line);
}

/** What stops a player from being in class today, or ''. */
function school_shut(array $me, int $now): string
{
    return $me['barred'] > $now ? 'You are kept out of the building for another ' . time_left($me['barred'] - $now) . '. Your course goes on without you, and still finishes on its day.' : '';
}

/** Answer what happened in class. $way is the place of the answer on the page. */
function school_attend(int $userid, int $seq, int $course, int $way, ?int $now = null): array|string|null
{
    $now ??= time();
    $out = school_act($userid, $seq, function (array &$me, array $u) use ($userid, $course, $way, $now): array|string {
        global $db;
        $day = living_day($now);
        if (($why = school_shut($me, $now)) !== '') {
            return $why;
        }
        if (($me['book']['last']['day'] ?? 0) === $day) {
            return 'One lesson a day. Come back tomorrow.';
        }
        $p = school_paper($u, $course);
        if ($p === null) {
            return 'You are not on that course.';
        }
        $l = school_lesson($userid, $me, $p['c'], $day);
        if (!isset($l['ways'][$way])) {
            return 'Pick one of the three.';
        }
        [, $ways] = school_scene($l['scene']);
        [$did, $came, $t, $m] = $ways[$l['ways'][$way]];
        $l['did'] = $l['ways'][$way];
        $before = $me['book']['t'][$l['teacher']] ?? 0;
        $after = school_regard($me, 't', $l['teacher'], $t + 1);                      // turning up counts for something by itself
        school_regard($me, 'm', $l['mate'], $m);
        $worth = min(school_page_worth($p['c']), MCC_SCHOOL_NOTES - $p['notes']);
        $db->exec('UPDATE `v4_school_papers` SET `lessons` = `lessons` + 1, `notes` = `notes` + ?, `last_day` = ? WHERE `userid` = ? AND `course` = ?', [$worth, $day, $userid, $course]);
        $me['book']['seen'] = array_slice(array_values(array_diff([...$me['book']['seen'], $l['scene']], [''])), -28);
        $me['book']['last'] = $l;
        return ['did' => $did, 'came' => school_say($came, $l['teacher'], $l['mate']), 'notes' => $worth, 'told' => school_told($before, $after), 'teacher' => $l['teacher']];
    });
    is_array($out) && progress_add($userid, 'lessons');
    return $out;
}

/** Which piece of a teacher's past has just come out: 0 to 2, or null. */
function school_told(int $before, int $after): ?int
{
    foreach (array_reverse(MCC_SCHOOL_PAST, true) as $i => $at) {
        if ($before < $at && $after >= $at) {
            return $i;
        }
    }
    return null;
}

/** Answer the board. */
function school_answer(int $userid, int $seq, int $pick, ?int $now = null): array|string|null
{
    $now ??= time();
    return school_act($userid, $seq, function (array &$me, array $u) use ($userid, $pick, $now): array|string {
        global $db;
        $l = $me['book']['last'];
        if ($l === null || $l['day'] !== living_day($now) || $l['did'] === null || $l['said'] !== null || !isset($l['answers'][$pick])) {
            return 'There is nothing on the board for you.';
        }
        $right = $l['answers'][$pick] === 0;
        $me['book']['last']['said'] = $l['answers'][$pick];
        $me['book']['facts'] = array_values(array_unique([...$me['book']['facts'], $l['fact']]));
        $worth = $right ? $db->exec('UPDATE `v4_school_papers` SET `notes` = `notes` + 1 WHERE `userid` = ? AND `course` = ? AND `notes` < ?', [$userid, $l['course'], MCC_SCHOOL_NOTES]) : 0;
        return ['right' => $right, 'answer' => school_fact($l['fact'])[1], 'why' => school_fact($l['fact'])[4], 'notes' => $worth];
    });
}

/** Players who have been to class on this course in the last few days, newest first. They lose nothing by it, and are not told. */
function school_others(int $userid, int $course, int $now): array
{
    global $db;
    return $db->all('SELECT `p`.`userid`, `p`.`notes`, `p`.`last_day`, `u`.`username` FROM `v4_school_papers` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid`
        WHERE `p`.`course` = ? AND `p`.`last_day` >= ? AND `p`.`userid` <> ? ORDER BY `p`.`last_day` DESC, `p`.`userid` LIMIT 6', [$course, living_day($now) - 3, $userid]);
}

/** Copy a page of somebody's notes (another player on the course who has more), or read a thesis in the library: one page, one of the two a day. */
function school_copy(int $userid, int $seq, int $course, int $from, int $thesis = 0, ?int $now = null): array|string|null
{
    $now ??= time();
    return school_act($userid, $seq, function (array &$me, array $u) use ($userid, $course, $from, $thesis, $now): array|string {
        global $db;
        if (($why = school_shut($me, $now)) !== '') {
            return $why;
        }
        $p = school_paper($u, $course);
        if ($p === null) {
            return 'You are not on that course.';
        }
        if ($p['notes'] >= MCC_SCHOOL_NOTES) {
            return 'Your notes for this course are full.';
        }
        if ($thesis > 0) {
            $by = $db->row('SELECT `userid` FROM `v4_theses` WHERE `id` = ?', [$thesis]);
        } else {
            $by = $db->row('SELECT `userid` FROM `v4_school_papers` WHERE `userid` = ? AND `course` = ? AND `notes` > ? AND `last_day` >= ?', [$from, $course, $p['notes'], living_day($now) - 3]);
        }
        if ($by === null || (int)$by['userid'] === $userid) {
            return $thesis > 0 ? 'You know that one rather well.' : 'They have nothing that you have not.';
        }
        if (!perk_use($userid, 'school_copy', 1, date('Y-m-d', $now))) {
            return 'You have read enough for one day.';
        }
        if ($thesis > 0) {
            $db->exec('UPDATE `v4_theses` SET `readers` = `readers` + 1 WHERE `id` = ?', [$thesis]);
        }
        $db->exec('UPDATE `v4_school_papers` SET `notes` = `notes` + 1 WHERE `userid` = ? AND `course` = ?', [$userid, $course]);
        return ['notes' => 1];
    });
}

/** Somebody saw you cheat. Pay them, or do not. */
function school_hush(int $userid, int $seq, bool $pay, ?int $now = null): array|string|null
{
    $now ??= time();
    return school_act($userid, $seq, function (array &$me, array $u) use ($userid, $pay, $now): array|string {
        $x = $me['book']['hush'];
        if ($x === null) {
            return 'Nobody is waiting for you.';
        }
        if ($pay) {
            if (!wallet_take($userid, 'money', $x['ask'])) {
                return 'You do not have it on you.';
            }
            $me['book']['hush'] = null;
            return ['paid' => $x['ask'], 'mate' => $x['mate']];
        }
        $me['book']['hush'] = null;
        school_regard($me, 'm', $x['mate'], -1);
        $told = random_int(1, 100) <= max(10, min(90, 50 - 8 * (int)($me['book']['m'][$x['mate']] ?? 0)));
        if ($told) {
            $me['barred'] = max($me['barred'], $now + MCC_SCHOOL_TOLD_DAYS * 86400);
            school_regard($me, 't', $x['teacher'], -2);
        }
        return ['told' => $told, 'mate' => $x['mate'], 'teacher' => $x['teacher']];
    });
}
