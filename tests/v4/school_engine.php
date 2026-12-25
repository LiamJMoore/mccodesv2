<?php
/** The school: what courses leave behind, lessons, the five examinations, cheating and degrees. Run by tests/v4/school.py. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
foreach (['version', 'helpers', 'Ui', 'StaffUi', 'Art', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress'] as $f) {
    require "engine/{$f}.php";
}
foreach (glob('engine/mods/*.php') as $f) {
    require_once $f;
}
require 'global_func.php';
$set = $_SESSION = [];
include 'config.php';
require "class/class_db_{$_CONFIG['driver']}.php";
$db = new database();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
$bad = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : ' ' . json_encode($detail)) . "\n";
    $bad += $ok ? 0 : 1;
}
$ir = ['location' => 2, 'username' => 'player1', 'lastip' => '', 'gang' => 0, 'level' => 20, 'user_level' => 1];
$ir = ['userid' => 2, 'location' => 1, 'username' => 'player1', 'lastip' => '', 'gang' => 0, 'level' => 20, 'user_level' => 1];
$_SERVER['SCRIPT_NAME'] ??= '/education.php';
$v = fn (string $q, array $with = []): mixed => $GLOBALS['db']->value($q, $with);
$now = strtotime('2027-03-01 12:00:00');
$day = 86400;
$course = fn (string $n): ?array => $GLOBALS['db']->row('SELECT * FROM `courses` WHERE `crNAME` LIKE ? LIMIT 1', [$n]);
$wipe = function () use ($db): void {
    foreach (['DELETE FROM `v4_scholars`', 'DELETE FROM `v4_school_papers`', 'DELETE FROM `v4_theses`', 'DELETE FROM `coursesdone`', "DELETE FROM `v3_perks` WHERE `perk` LIKE 'know:%' OR `perk` LIKE 'school:%'", "DELETE FROM `v3_perk_uses` WHERE `perk` LIKE 'school%'",
        'UPDATE `users` SET `course` = 0, `cdays` = 0, `jail` = 0, `hospital` = 0, `money` = 100000000, `level` = 20 WHERE `userid` IN (2, 3)'] as $q) {
        $db->exec($q);
    }
    $GLOBALS['mcc_perks_stale'] = [2 => true, 3 => true];
};
// a fresh game has no courses: these are the ones of the ready-made city
foreach (['engine/world/places.php', 'engine/world/more/cities.php'] as $f) {
    foreach ((require $f)['courses'] as [$name, $cost, $days, $strength, $guard, $labour, $agility, $iq, $desc]) {
        if ($course($name) === null) {
            $db->insert('courses', ['crNAME' => $name, 'crDESC' => $desc, 'crCOST' => $cost, 'crDAYS' => $days, 'crSTR' => $strength, 'crGUARD' => $guard, 'crLABOUR' => $labour, 'crAGIL' => $agility, 'crIQ' => $iq]);
        }
    }
}
$wipe();
$seq = fn (): int => (int)$db->value('SELECT `seq` FROM `v4_scholars` WHERE `userid` = 2', [], 0);
$book = function (callable $do) use ($db): void {         // change what is in the player's book
    $me = school_me(2);
    $do($me['book']);
    $db->exec('UPDATE `v4_scholars` SET `book` = ? WHERE `userid` = 2', [json_encode($me['book'])]);
};

/** Papers ready, and carried out. */
function retire(int $id): ?string
{
    global $db;
    $db->run('UPDATE `users` SET `level` = 85, `jail` = 0, `hospital` = 0 WHERE `userid` = ?', [$id]);
    $db->run('DELETE FROM `v4_families` WHERE `userid` = ?', [$id]);
    $db->run('DELETE FROM `v4_family_traits` WHERE `userid` = ?', [$id]);
    $db->run('DELETE FROM `v4_family_elders` WHERE `userid` = ?', [$id]);
    $papers = ['trait' => array_key_first(MCC_FAMILY_TRAITS), 'start' => [array_key_first(MCC_FAMILY_STARTS)], 'place' => 'x', 'wish' => array_key_first(MCC_FAMILY_WISHES), 'name' => '', 'words' => ''];
    $db->insert('v4_families', ['userid' => $id, 'name' => 'Test', 'crest' => 'x', 'founded' => 1, 'born' => 1, 'papers' => json_encode($papers), 'signed' => time() - MCC_FAMILY_COOL - 60]);
    family_forget($id);
    return family_retire($id, 1, html_entity_decode((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$id]), ENT_QUOTES, 'ISO-8859-1'));
}

// ---- the words
$people = school_words('people');
$off_by = 0;
foreach (['teachers', 'mates'] as $w) {
    foreach ($people[$w] as $k => $p) {
        $clean = person_clean($p['face']);
        foreach ($p['face'] as $trait => $x) {
            if ($clean[$trait] !== $x || ($trait === 'wear' && array_filter($x, fn (string $c): bool => clothes_piece($c) === null))) {
                echo "      {$k}: {$trait}\n";
                $off_by++;
            }
        }
    }
}
check($off_by === 0, 'every face is made of choices that exist');
$off_by = 0;
$ok = true;
foreach (school_words('scenes') as $from => $list) {
    foreach ($list as $s) {
        $ok = $ok && count($s[1]) === 3 && !str_contains(school_say($s[0] . $s[1][0][1], 'karr', 'quiet'), '{');
    }
}
foreach (school_words('facts') as $list) {
    foreach ($list as $f) {
        $ok = $ok && count(array_unique(array_slice($f, 1, 3))) === 3;
    }
}
check($ok, 'every scene has three ways out, and every question three different answers');
check(count(school_words('scenes')['any']) + 2 >= 28, 'and no scene comes round again inside a month');
$text = implode(' ', array_map(fn (string $f): string => file_get_contents("engine/school/{$f}.php"), ['people', 'scenes', 'facts', 'degrees']));
check(!preg_match('/[^\x00-\x7F]/', $text), 'the words are plain, with no long dashes in them');
$missing = [];
foreach (school_words('degrees') as $k => $d) {
    foreach ($d['thesis'] as $t) {
        if (!isset(MCC_PROGRESS[$t[1]]) || !is_file($t[3])) {
            $missing[] = $t;
        }
    }
}
check(!$missing && array_keys(MCC_SCHOOL_TITLES) === array_keys(school_words('degrees')), 'a thesis is something the game counts, on a page that exists', $missing);

// ---- what you know
$lock = $course('Locks and How%');
check(school_teaches('Engines') === ['engines'] && school_teaches('Structural Engineering') === ['tunnels'] && school_teaches('Needlework') === [], 'a course teaches what its name says, and one that says nothing teaches nothing');
check(!school_knows(2, 'locks'), 'nobody knows what they have not learned');
$db->exec('INSERT INTO `coursesdone` VALUES (2, ?), (3, ?)', [$lock['crID'], $course('Contract Law')['crID']]);
foreach (require 'engine/schema/243-school-knowledge.php' as $q) {
    $db->exec($q);
    $db->exec($q);
}
$GLOBALS['mcc_perks_stale'] = [2 => true, 3 => true];
check(school_knows(2, 'locks') && !school_knows(2, 'law') && school_knows(3, 'law'), 'whoever had finished a course when this came knows it from that day');
$wrong = [];
$db->exec('DELETE FROM `coursesdone`');
$db->exec("DELETE FROM `v3_perks` WHERE `perk` LIKE 'know:%'");
$db->exec('INSERT INTO `coursesdone` SELECT 2, `crID` FROM `courses`');
foreach (require 'engine/schema/243-school-knowledge.php' as $q) {
    $db->exec($q);
}
$had = array_column($db->all("SELECT `perk` FROM `v3_perks` WHERE `userid` = 2 AND `perk` LIKE 'know:%'"), 'perk');
$are = array_map(fn (string $k): string => "know:{$k}", array_unique(array_merge(...array_map('school_teaches', array_column($db->all('SELECT `crNAME` FROM `courses`'), 'crNAME')))));
check(!array_diff($had, $are) && !array_diff($are, $had) && count($are) === count(MCC_KNOW), 'the step and the rule agree about every course in the world', [array_diff($had, $are), array_diff($are, $had)]);
$wipe();
$db->exec('UPDATE `users` SET `course` = ?, `cdays` = 0 WHERE `userid` = 2', [$lock['crID']]);
$was = (int)$v('SELECT `agility` FROM `userstats` WHERE `userid` = 2');
course_finish_due();
check(school_knows(2, 'locks') && (int)$v('SELECT `agility` FROM `userstats` WHERE `userid` = 2') === $was + (int)$lock['crAGIL'], 'a course finishes as it always did, and leaves you knowing it, without a lesson');

// ---- where it is used
check([school_card_book(16, false, 10, true), school_card_book(16, false, 6, true), school_card_book(11, false, 10, true), school_card_book(11, false, 10, false), school_card_book(18, true, 9, true), school_card_book(12, false, 2, true)] === ['Hit', 'Stand', 'Double', 'Hit', 'Hit', 'Hit'], 'the book on blackjack');
$db->exec('UPDATE `users` SET `hospital` = 60 WHERE `userid` = 2');
check(is_string(school_mend(2, $now)), 'nobody sews who has not done anatomy');
perk_set(2, 'know:anatomy', '1');
check(school_mend(2, $now) === 15 && is_string(school_mend(2, $now)) && (int)$v('SELECT `hospital` FROM `users` WHERE `userid` = 2') === 45, 'a quarter off, once a day');
perk_set(2, 'school:degree', 'medicine');
$db->exec('UPDATE `users` SET `hospital` = 400 WHERE `userid` = 2');
check(school_mend(2, $now) === MCC_SCHOOL_MEND_MOST && is_string(school_mend(2, $now)), 'and twice with the degree, twenty minutes at most');
$db->exec('DELETE FROM `v3_loans` WHERE `userid` = 2');
perk_set(2, 'know:figures', '1');
$db->insert('v3_loans', ['userid' => 2, 'principal' => 10000, 'repaid' => 0, 'taken' => $now, 'due' => $now + 7 * $day, 'chased' => 0]);
$owed = loan_of(2, $now + 3 * $day)['owed'];
check(is_string(school_sums(2, $now + 2 * $day)), 'the shark has to have had time to make a mistake');
$off = school_sums(2, $now + 3 * $day);
check($off === intdiv(10000 * loan_rate_permille(2), 1000) && loan_of(2, $now + 3 * $day)['owed'] === $owed - $off && is_string(school_sums(2, $now + 4 * $day)) && loan_of(2, $now + 3 * $day)['owed'] > 10000, 'a day of interest, once in a loan, and never the loan itself', $off);
$db->exec('DELETE FROM `v3_loans` WHERE `userid` = 2');
$c = ['userid' => 2, 'prep' => ['day' => date('Y-m-d'), 'used' => 2]];
check(law_errands_left($c) === 1, 'three errands before a trial');
perk_set(2, 'school:degree', 'law');
check(law_errands_left($c) === 2 && law_errands_left(['userid' => 2, 'prep' => ['day' => '', 'used' => 0]]) === 4, 'and four with the degree');
$db->exec("UPDATE `users` SET `hospital` = 0 WHERE `userid` = 2");

// ---- a lesson
$wipe();
$ana = $course('Anatomy');
$id = (int)$ana['crID'];
check(school_attend(2, 0, $id, 0, $now) === 'You are not on that course.', 'you have to be on a course to go to class');
$db->exec('UPDATE `users` SET `course` = ?, `cdays` = 8 WHERE `userid` = 2', [$id]);
$l = school_lesson(2, school_me(2), $ana, living_day($now));
check($l === school_lesson(2, school_me(2), $ana, living_day($now)) && $l !== school_lesson(2, school_me(2), $ana, living_day($now) + 1), 'a day has one lesson, and the next has another');
$r = school_attend(2, $seq(), $id, 1, $now);
check(is_array($r) && $r['notes'] === 1 && (int)$v('SELECT `notes` FROM `v4_school_papers` WHERE `userid` = 2') === 1 && school_me(2)['book']['t']['karr'] >= -1, 'coming to class is worth a page of notes', $r);
check(school_attend(2, $seq() - 1, $id, 1, $now) === null && is_string(school_attend(2, $seq(), $id, 1, $now)), 'one lesson a day, and a press counts once');
$last = school_me(2)['book']['last'];
$r = school_answer(2, $seq(), (int)array_search(0, $last['answers'], true), $now);
check($r['right'] && $r['notes'] === 1 && is_string(school_answer(2, $seq(), 0, $now)), 'the right answer is worth another');
for ($i = 1; $i < 7; $i++) {
    school_attend(2, $seq(), $id, 0, $now + $i * $day);
}
check((int)$v('SELECT `notes` FROM `v4_school_papers` WHERE `userid` = 2') === MCC_SCHOOL_NOTES && count(array_unique(school_me(2)['book']['seen'])) === 7, 'five pages at most, and no scene twice');
$db->exec('UPDATE `v4_school_papers` SET `notes` = 1');
$db->insert('v4_school_papers', ['userid' => 3, 'course' => $id, 'notes' => 4, 'last_day' => living_day($now) + 6]);
check(count(school_others(2, $id, $now + 6 * $day)) === 1 && school_copy(2, $seq(), $id, 3, 0, $now + 6 * $day) === ['notes' => 1] && is_string(school_copy(2, $seq(), $id, 3, 0, $now + 6 * $day))
    && (int)$v('SELECT `notes` FROM `v4_school_papers` WHERE `userid` = 3') === 4, 'a page can be copied from another player, once a day, and costs them nothing');
$db->exec('UPDATE `users` SET `jail` = 5 WHERE `userid` = 2');
check(str_contains((string)school_attend(2, $seq(), $id, 0, $now + 9 * $day), 'cells'), 'there is no lesson in a cell');
$db->exec('UPDATE `users` SET `jail` = 0 WHERE `userid` = 2');

// ---- the examinations
check(is_string(school_sit(2, $seq(), $id, '', $now + 10 * $day)), 'the examination is on the last day, or later');
$sums = function (array $x): int {
    $load = $x['loads'][count($x['log'])];
    return intdiv(array_sum(array_map(fn (array $l): int => $l[0] * $l[1], $load['left'])) + school_lean($x, count($x['log'])), $load['w']);
};
$perfect = function (array $e) use ($sums): array {
    $x = $e['x'];
    return match ($e['kind']) {
        'paper' => ['pick' => school_ask($x['qs'][$x['at'] ?? 0])[2]], 'lock' => ['set' => $x['code']], 'bench' => ['pick' => $sums($x)],
        'bout' => ['pick' => $x['means'][$x['signs'][count($x['log'])]]], 'stand' => ['pick' => min($x['wind'], $x['waves'][count($x['log'])])]};
};
$sit = 20;
foreach (['paper' => 'Contract Law', 'lock' => 'Chemistry%', 'bench' => 'Engines', 'bout' => 'Judo', 'stand' => 'Mountain%'] as $kind => $name) {
    $c = $course($name);
    $cid = (int)$c['crID'];
    $db->exec('UPDATE `users` SET `course` = ?, `cdays` = 1 WHERE `userid` = 2', [$cid]);
    $before = $db->row('SELECT * FROM `userstats` WHERE `userid` = 2');
    $cash = (int)$v('SELECT `money` FROM `users` WHERE `userid` = 2');
    $r = school_sit(2, $seq(), $cid, '', $now + ++$sit * $day);
    $e = school_me(2)['book']['x'];
    if ($kind === 'stand') {
        $book(function (array &$b): void { $b['x']['x']['waves'] = [1, 1, 1, 1, 1, 1, 1, 2]; });
    }
    for ($i = 0; $i < 12 && ($e = school_me(2)['book']['x']) !== null; $i++) {
        $r = school_play(2, $seq(), $perfect($e));
    }
    $after = $db->row('SELECT * FROM `userstats` WHERE `userid` = 2');
    $gain = 0;
    foreach (['strength', 'agility', 'guard', 'labour', 'IQ'] as $s) {
        $gain += (int)round($after[$s] - $before[$s]);
    }
    $all = array_sum(array_intersect_key($c, MCC_COURSE_GAINS));
    check(($e === null) && ($r['grade'] ?? 0) === 3 && $gain === array_sum(school_extra($c, 3)) && $gain <= max(1, $all * 0.03) && $gain > 0, "{$kind}: played without a slip it is a first, and worth three percent of the course at most", [$r, $gain, $all]);
    check((int)$v('SELECT `money` FROM `users` WHERE `userid` = 2') === $cash && is_string(school_sit(2, $seq(), $cid, '', $now + $sit * $day)), "{$kind}: no money in it, and one a day");
    school_sit(2, $seq(), $cid, '', $now + ++$sit * $day);
    $was = $db->row('SELECT * FROM `userstats` WHERE `userid` = 2');
    for ($i = 0; $i < 12 && ($e = school_me(2)['book']['x']) !== null; $i++) {
        $p = $perfect($e);
        $r = school_play(2, $seq(), $kind === 'lock' ? ['set' => array_map(fn (int $n): int => $n % 5 + 1, $p['set'])] : ['pick' => match ($kind) { 'paper' => ($p['pick'] + 1) % 3, 'bench' => $p['pick'] > 5 ? 1 : 9, 'bout' => ($p['pick'] + 1) % 5, default => 0 }]);
    }
    $p = $db->row('SELECT * FROM `v4_school_papers` WHERE `userid` = 2 AND `course` = ?', [$cid]);
    check(($r['grade'] ?? 9) === 0 || $kind === 'stand', "{$kind}: played badly it is failed", $r);
    check((int)$p['grade'] === 3 && (int)$p['mark'] >= 80 && $was === $db->row('SELECT * FROM `userstats` WHERE `userid` = 2'), "{$kind}: the best mark is kept, and nothing is paid twice", $p);
}
$me = school_me(2);
check($me['firsts'] === 5 && $me['merits'] === 0 && school_card(['sch_firsts' => 5, 'sch_caught' => 1])[2] === '5 firsts, caught cheating once', 'the firsts are counted for the profile');
$off_by = 0;
for ($i = 0; $i < 300; $i++) {
    $x = school_deal('bench', 'trades');
    for ($k = 0; $k < 5; $k++) {
        $load = school_load($x);
        $at = $sums($x);
        $off_by += $at < 1 || $at > 9 || $at * $load['w'] !== array_sum(array_map(fn (array $l): int => $l[0] * $l[1], $load['left'])) + school_lean($x, $k) || count(array_unique(array_column($load['left'], 0))) !== count($load['left']) ? 1 : 0;
        school_move('bench', $x, ['pick' => 5]);
    }
    foreach (school_questions('law') as $q) {
        [, $a] = school_ask($q);
        $off_by += count(array_unique($a)) !== 3 ? 1 : 0;
    }
}
check($off_by === 0, 'every load can be balanced, and every sum has one right answer', $off_by);
check(school_feel([1, 1, 2, 3], [1, 2, 1, 1]) === [1, 2], 'right, and right elsewhere');

// ---- notes, honest and otherwise
$judo = (int)$course('Judo')['crID'];
$db->exec('UPDATE `users` SET `course` = ?, `cdays` = 1 WHERE `userid` = 2', [$judo]);
$db->exec('UPDATE `v4_school_papers` SET `notes` = 1 WHERE `course` = ?', [$judo]);
school_sit(2, $seq(), $judo, '', $now + ++$sit * $day);
check(!isset(school_peek(2, $seq(), false)['caught']) && is_string(school_peek(2, $seq(), true)) && school_me(2)['book']['x']['notes'] === 0, 'your own notes can be looked at once each');
$caught = 0;
for ($i = 0; $i < 600 && !$caught; $i++) {              // as little as 8 in 100 each time
    $book(function (array &$b): void { $b['x']['how'] = 'sleeve'; $b['x']['sly'] = 2; $b['x']['x']['told'] = false; });
    $r = school_peek(2, $seq(), true, $now + $sit * $day);
    $caught = isset($r['caught']) ? 1 : 0;
}
$me = school_me(2);
check($caught === 1 && $me['book']['x'] === null && $me['caught'] === 1 && $me['barred'] === $now + $sit * $day + MCC_SCHOOL_BAR_DAYS * $day && (int)$v('SELECT `caught` FROM `v4_school_papers` WHERE `userid` = 2 AND `course` = ?', [$judo]) > 0
    && $v('SELECT COUNT(*) FROM `v4_wire` WHERE `text` LIKE ?', ['%caught cheating in the Judo%']) > 0, 'whoever is seen has no mark, a week outside, and a line on their record');
check(str_contains((string)school_attend(2, $seq(), $judo, 0, $now + ($sit + 1) * $day), 'kept out') && str_contains((string)school_sit(2, $seq(), $judo, '', $now + ($sit + 1) * $day), 'kept out'), 'and neither lessons nor examinations until then');
$cash = (int)$v('SELECT `money` FROM `users` WHERE `userid` = 2');
$sit += 10;
school_sit(2, $seq(), $judo, 'paper', $now + $sit * $day);
check($cash - (int)$v('SELECT `money` FROM `users` WHERE `userid` = 2') === school_cheat_cost('paper', 20) && school_cheat_cost('paper', 20) > 0, 'the caretaker is paid once');
$book(function (array &$b): void { $b['x'] = null; $b['hush'] = ['mate' => 'dolly', 'teacher' => 'cass', 'course' => 1, 'ask' => 500]; });
$cash = (int)$v('SELECT `money` FROM `users` WHERE `userid` = 2');
check(school_hush(2, $seq(), true)['paid'] === 500 && (int)$v('SELECT `money` FROM `users` WHERE `userid` = 2') === $cash - 500 && is_string(school_hush(2, $seq(), true)), 'a classmate who saw it is paid once');

// ---- a degree
$db->exec('UPDATE `v4_scholars` SET `barred` = 0 WHERE `userid` = 2');
check(is_string(degree_begin(2, $seq(), 'arms', $now)), 'a degree needs two finished subjects');
perk_set(2, 'school:ring', '1');
perk_set(2, 'school:hands', '1');
$cash = (int)$v('SELECT `money` FROM `users` WHERE `userid` = 2');
$r = degree_begin(2, $seq(), 'arms', $now);
check(is_array($r) && $cash - (int)$v('SELECT `money` FROM `users` WHERE `userid` = 2') === days_share(MCC_SCHOOL_DEGREE_FEE, 20), 'the fee is a day\'s earnings');
check(is_array(degree_answer(2, $seq(), 0, $now)) && is_string(degree_answer(2, $seq(), 0, $now + 6 * $day)) && is_array(degree_answer(2, $seq(), 1, $now + 7 * $day)) && is_array(degree_answer(2, $seq(), 2, $now + 14 * $day)), 'three evenings, a week apart');
check(is_string(degree_thesis(2, $seq(), 0, $now + 15 * $day)) && is_array(degree_thesis(2, $seq(), 0, $now + 21 * $day)) && is_string(degree_hand_in(2, $seq())), 'then a thesis, which has to be done');
progress_add(2, 'fights_won', 8);
$r = degree_hand_in(2, $seq(), $now + 22 * $day);
$GLOBALS['mcc_perks_stale'][2] = true;
check($r['title'] === 'On fights that were over before they began, by somebody who walked out' && school_degree(2) === 'arms' && (int)$v('SELECT COUNT(*) FROM `v4_theses`') === 1 && school_card(school_facts_for(2))[1] === 'Master at Arms', 'and it is yours, with a title made of what you said', $r);
$db->exec('UPDATE `v4_school_papers` SET `notes` = 1 WHERE `userid` = 2 AND `course` = ?', [$judo]);
$db->exec('UPDATE `v4_theses` SET `userid` = 3');
check(school_copy(2, $seq(), $judo, 0, (int)$r['id'], $now + 40 * $day) === ['notes' => 1] && (int)$v('SELECT `readers` FROM `v4_theses`') === 1, 'somebody else\'s can be read in the library, for a page of notes');
degree_begin(2, $seq(), 'works', $now + 41 * $day);
$GLOBALS['mcc_perks_stale'][2] = true;
check(school_degree(2) === '' && school_me(2)['degree'] === '', 'another one costs the one you have');

// ---- an heir starts school again
$wipe();
$c = $course('Bricklaying');
$id = (int)$c['crID'];
$paper = fn (): ?array => $db->row('SELECT `notes`, `grade`, `paid` FROM `v4_school_papers` WHERE `userid` = 2 AND `course` = ?', [$id]);
$first = function () use ($db, $id): array {                 // sit it, and take a first
    $db->exec('UPDATE `v4_school_papers` SET `sat` = 0 WHERE `userid` = 2');
    $out = [];
    $db->attempt(function () use ($db, $id, &$out): bool {
        $me = school_me(2, true);
        $out = school_marked($me, $db->row('SELECT * FROM `users` WHERE `userid` = 2'), ['course' => $id, 'teacher' => 'stroud', 'looks' => 0], 95);
        return $db->exec('UPDATE `v4_scholars` SET `firsts` = ?, `merits` = ?, `passes` = ? WHERE `userid` = 2', [$me['firsts'], $me['merits'], $me['passes']]) === 1;
    });
    return $out;
};
$db->insert('coursesdone', ['userid' => 2, 'courseid' => $id]);
$db->exec("INSERT INTO `v4_scholars` (`userid`, `book`) VALUES (2, '')");
$old = $first();
$db->exec('UPDATE `v4_school_papers` SET `notes` = 5 WHERE `userid` = 2');
$why = retire(2);
check($why === null && $old['extra'] && $paper() === null && school_me(2)['firsts'] === 0, 'the certificates stay behind, and the marks on them', [$why, $old, $paper()]);
$db->insert('coursesdone', ['userid' => 2, 'courseid' => $id]);
check($first()['extra'] === $old['extra'] && school_me(2)['firsts'] === 1, 'an heir who takes the course again is paid for a first of their own');
$db->exec('DELETE FROM `v4_school_papers` WHERE `userid` = 2');
$why = family_undo((int)$v('SELECT MAX(`id`) FROM `v4_family_elders` WHERE `userid` = 2'));
check($why === null && array_map('intval', $paper() ?? []) === ['notes' => 5, 'grade' => 3, 'paid' => 3] && school_me(2)['firsts'] === 1 && !$first()['extra'], 'and when staff put it back, the old marks are there and are not paid again', [$why, $paper()]);
foreach (['v4_families', 'v4_family_traits', 'v4_family_elders'] as $t) {
    $db->exec("DELETE FROM `{$t}` WHERE `userid` = 2");
}
$wipe();
echo "school done\n";
exit($bad > 0 ? 1 : 0);

function school_facts_for(int $userid): array
{
    return showcase_facts($userid);
}
