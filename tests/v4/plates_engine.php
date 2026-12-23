<?php
/** Nameplates, subjects at school, where bonuses come from, and the page a level opens. Run by tests/v4/plates.py. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
foreach (['version', 'helpers', 'Ui', 'Art', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress'] as $f) {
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
$news = fn (int $u): string => implode("\n", array_column($db->all('SELECT `evTEXT` FROM `events` WHERE `evUSER` = ? ORDER BY `evID` DESC LIMIT 5', [$u]), 'evTEXT'));

// ---- nameplates
$wrong = [];
foreach (MCC_PLATES as $key => [$name, $how, $line]) {
    [$kind, $what, $n] = explode(':', $how) + [2 => ''];
    if (!is_file("images/plates/{$key}.svg") || !in_array($kind, ['honour', 'count', 'level', 'patron', 'gold'], true) || ($kind === 'count' && (!isset(MCC_PROGRESS[$what]) || (int)$n < 1)) || ($kind === 'honour' && (!isset(MCC_HONOURS[$what]) || (int)$n < 1)) || (!in_array($kind, ['honour', 'count'], true) && (int)$what < 1)) {
        $wrong[] = $key;
    }
}
check(!$wrong && count(glob('images/plates/*.svg')) === count(MCC_PLATES), 'every plate is drawn, and can be come by', $wrong);
$db->exec("DELETE FROM `v3_perks` WHERE `userid` IN (2, 3)");
$db->exec("DELETE FROM `v3_progress` WHERE `userid` IN (2, 3)");
$db->exec('UPDATE `users` SET `level` = 1, `crystals` = 100 WHERE `userid` IN (2, 3)');
$need = honour_needs('fights_won', 8);
progress_add(2, 'fights_won', $need - 1);
check(plate_wear(2, 1, 'ring') !== null && plate_worn(2) === '' && !str_contains($news(2), 'Ringside'), 'one short of it, a plate is not yours');
progress_add(2, 'fights_won');
$said = substr_count($news(2), 'Ringside');
progress_add(2, 'fights_won');
check($said === 1 && substr_count($news(2), 'Ringside') === 1, 'you hear of it the once, when it is earned', $news(2));
check(plate_wear(2, 1, 'ring') === null && preg_match("~^<span class='plate' style='background-image:url\(images/plates/ring\.svg\?\d+\)'><span>player1</span></span>$~", plate_name(2, 'player1')) === 1, 'then it stands behind your name', plate_name(2, 'player1'));
check(plate_name(3, 'player2') === 'player2' && str_contains(plate_name(2, '<b>'), '<span>&lt;b&gt;</span>') && plate_name(9, null) === 'Someone who left', 'nobody else is changed, and a name is always printed safely');
check(plate_wear(2, 14, 'rooftops') !== null && plate_wear(2, 15, 'rooftops') === null && plate_worn(2) === 'rooftops', 'one that comes with a level waits for the level');
check(plate_wear(2, 99, 'lamp') !== null && plate_wear(2, 99, 'nonsense') !== null && plate_buy(2, 99, 'ring') !== null && plate_worn(2) === 'rooftops', 'what is not yours cannot be worn, and what is earned cannot be bought');
$gold = fn (int $u): int => (int)$db->value('SELECT `crystals` FROM `users` WHERE `userid` = ?', [$u]);
check(plate_buy(3, 1, 'aurora') !== null && $gold(3) === 100 && plate_buy(3, 1, 'neon') === null && $gold(3) === 10 && plate_worn(3) === 'neon', 'bought with gold, if there is enough of it', $gold(3));
check(plate_buy(3, 1, 'neon') !== null && $gold(3) === 10 && plate_wear(3, 1, '') === null && plate_worn(3) === '' && plate_wear(3, 1, 'neon') === null, 'once is enough, and it can be taken down and put up again');

// ---- school
$c = fn (int $s, int $a, int $g, int $l, int $i): array => ['crSTR' => $s, 'crAGIL' => $a, 'crGUARD' => $g, 'crLABOUR' => $l, 'crIQ' => $i];
check([course_subject($c(5, 1, 0, 0, 2)), course_subject($c(0, 9, 3, 0, 0)), course_subject($c(0, 0, 4, 1, 0)), course_subject($c(0, 0, 0, 7, 6)), course_subject($c(0, 0, 0, 0, 0))] === ['ring', 'hands', 'guard', 'trades', 'books'], 'a course finds its own subject');
$db->exec('DELETE FROM `courses`');
$db->exec('DELETE FROM `coursesdone`');
foreach ([['A', 0, 10], ['B', 0, 20], ['C', 10, 0]] as [$name, $guard, $iq]) {
    $db->insert('courses', ['crNAME' => $name, 'crDESC' => '', 'crCOST' => 10, 'crDAYS' => 1, 'crSTR' => 0, 'crGUARD' => $guard, 'crLABOUR' => 0, 'crAGIL' => 0, 'crIQ' => $iq]);
}
$id = array_column($db->all('SELECT `crID`, `crNAME` FROM `courses`'), 'crID', 'crNAME');
check(array_map('count', school_subjects(course_list(2))) === ['books' => 2, 'guard' => 1], 'subjects nobody teaches are left out');
$finish = function (string $name) use ($db, $id): void {
    $db->exec('UPDATE `users` SET `course` = ?, `cdays` = 0 WHERE `userid` = 2', [$id[$name]]);
    course_finish_due();
};
$finish('A');
check(school_bonus(2, 'exp_gain') === 0, 'half of a subject gives nothing');
$finish('B');
check(school_bonus(2, 'exp_gain') === 3 && school_bonus(2, 'fight_guard') === 0 && school_bonus(3, 'exp_gain') === 0 && str_contains($news(2), 'Books and Law'), 'the whole of it stays with you, and you are told', $news(2));
$db->insert('courses', ['crNAME' => 'D', 'crDESC' => '', 'crCOST' => 10, 'crDAYS' => 1, 'crSTR' => 0, 'crGUARD' => 0, 'crLABOUR' => 0, 'crAGIL' => 0, 'crIQ' => 5]);
$told = (int)$db->value('SELECT COUNT(*) FROM `events` WHERE `evUSER` = 2');
school_mark(2);
check(school_bonus(2, 'exp_gain') === 3 && (int)$db->value('SELECT COUNT(*) FROM `events` WHERE `evUSER` = 2') === $told, 'a course added later takes nothing away, and it is said once');

// ---- where a bonus comes from
$nameless = array_filter($GLOBALS['mcc_bonus_from'], fn (array $f): bool => $f[0] === 'Something else' || ($f[1] !== '' && !is_file(strtok($f[1], '?'))));
check(count($GLOBALS['mcc_bonus_from']) === count($GLOBALS['mcc_bonus_providers']) && !$nameless, 'everything that gives a bonus has a name, and its page is there', $nameless);
check(!str_contains((string)file_get_contents('edge.php'), 'is_file($page)'), 'a door to a tab of a page is still a door on the page of bonuses');
$GLOBALS['mcc_bonus_providers'] = $GLOBALS['mcc_bonus_from'] = [];
bonus_provide(fn (int $u, string $k): int => 2, 'Small', 'gym.php');
bonus_provide(fn (int $u, string $k): int => 0, 'None');
bonus_provide(fn (int $u, string $k): int => 9);
check(bonus_parts(2, 'exp_gain') === [['Something else', '', 9], ['Small', 'gym.php', 2]] && bonus_percent(2, 'exp_gain') === 11, 'the largest first, those that give nothing left out, and they add up to the bonus', bonus_parts(2, 'exp_gain'));

// ---- a level
levelup_note(14, 5);
levelup_note(15, 7);
$html = levelup_show(['level' => 16, 'maxbrave' => 9]);
check(str_contains($html, 'Level 16') && str_contains($html, '<b>+4</b><span>energy') && str_contains($html, '<b>+100</b><span>health') && str_contains($html, '<b>+2</b><span>skill points') && str_contains($html, 'Enforcer') && str_contains($html, 'Rooftops'), 'two levels at once are shown as one, with all that came with them', $html);
check(levelup_show(['level' => 16, 'maxbrave' => 9]) === '', 'and only once');
levelup_note(16, 9);
$_SERVER['HTTP_X_MCC_AHEAD'] = '1';
$ahead = levelup_show(['level' => 17, 'maxbrave' => 11]);
unset($_SERVER['HTTP_X_MCC_AHEAD']);
check($ahead === '' && str_contains(levelup_show(['level' => 17, 'maxbrave' => 11]), 'Level 17'), 'a page fetched ahead of time does not use it up');
echo "plates done\n";
exit($bad ? 1 : 0);
