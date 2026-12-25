<?php
/** The city's book, the founders and the friends: the rules. Run by tests/v4/founders.py. */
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
$_SERVER['SCRIPT_NAME'] ??= '/history.php';
$_SERVER['REMOTE_ADDR'] = '10.9.0.1';
$ir = ['location' => 1, 'username' => 'player1', 'lastip' => ''];
$load = function () use ($db): void {
    $GLOBALS['set'] = array_column($db->all('SELECT `conf_name`, `conf_value` FROM `settings`'), 'conf_value', 'conf_name');
};
$load();
$one = fn (string $sql, array $with = []): int => (int)$db->value($sql, $with);
$line = function (string $once) use ($db): string {
    $r = $db->all('SELECT * FROM `v4_chronicle` WHERE `once` = ?', [$once]);
    return $r === [] ? '' : chronicle_lines($r)[0]['html'];
};
$n = 0;
$person = function (string $name, int $level = 1, ?int $signed = null) use ($db, &$n): int {
    $n++;
    $id = account_create($name, 'secret99', "t{$n}@example.test", 'Male', 100);
    $db->exec('UPDATE `users` SET `level` = ?, `signedup` = ?, `lastip` = ?, `lastip_login` = ?, `lastip_signup` = ? WHERE `userid` = ?', [$level, $signed ?? time(), "10.1.0.{$n}", "10.1.0.{$n}", "10.1.0.{$n}", $id]);
    return $id;
};
$now = time();
foreach (['v4_chronicle', 'v4_chronicle_best', 'v4_chronicle_read', 'v4_founders', 'v4_invites', 'v4_invite_steps', 'v4_invite_codes'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}
$db->exec("DELETE FROM `users` WHERE `email` LIKE 't%@example.test'");
$db->exec('DELETE FROM `v4_household_members`');
setting_put('engine_founders', '');
setting_put('engine_founders_worn', '');

// ---- the book
$words = chronicle_words();
foreach ($words['kinds'] as $kind => $k) {
    check(isset(MCC_HISTORY_SORTS[$k['sort']]) && strlen($kind) <= 12 && $k['words'] !== [], "a kind of line is whole: {$kind}");
}
foreach ($words['firsts'] as $key => $f) {
    check(strlen("first:{$key}") <= 60 && is_file(strtok($f[2], '?')) && (!isset($f[3]) || isset(MCC_PROGRESS[$f[3]])), "a first can be done somewhere: {$key}");
}
check(preg_match('/[\x80-\xff]/', file_get_contents('engine/history/words.php')) === 0, 'the words are plain letters');
$a = $person('Ada Quill', 3);
check(chronicle_add('contest', $a, ['id' => 9, 'name' => 'The <b>Big</b> One']) && !chronicle_add('contest', $a, ['id' => 9, 'name' => 'The Big One']), 'a line is written once');
check(str_contains($line('contest:9'), "viewuser.php?u={$a}'>Ada Quill") && str_contains($line('contest:9'), '&lt;b&gt;Big'), 'with a link to who it was, and nothing in it is HTML', $line('contest:9'));
$db->exec('UPDATE `users` SET `username` = ? WHERE `userid` = ?', ['Ada Penn', $a]);
check(str_contains($line('contest:9'), 'Ada Penn'), 'under the name they have now');
$db->exec('UPDATE `users` SET `fedjail` = 1 WHERE `userid` = ?', [$a]);
check(!str_contains($line('contest:9'), 'Ada') && stripos($line('contest:9'), 'somebody') !== false, 'somebody in federal jail is somebody', $line('contest:9'));
$db->exec('UPDATE `users` SET `fedjail` = 0 WHERE `userid` = ?', [$a]);
$db->exec("INSERT INTO `v3_perks` (`userid`, `perk`, `value`) VALUES (?, 'unnamed', '1')", [$a]);
check(!str_contains($line('contest:9'), 'Ada'), 'and so is somebody who asked not to be named');
$db->exec("DELETE FROM `v3_perks` WHERE `userid` = ? AND `perk` = 'unnamed'", [$a]);
chronicle_add('contest', 999999, ['id' => 10, 'name' => 'x']);
check($one("SELECT COUNT(*) FROM `v4_chronicle` WHERE `once` = 'contest:10'") === 0, 'nobody is not written about');
$res = $person('Old Tom', 5);
$db->exec('UPDATE `users` SET `user_level` = 0 WHERE `userid` = ?', [$res]);
check($res > 0 && !chronicle_add('contest', $res, ['id' => 11, 'name' => 'x']), 'nor a resident');
for ($i = 0; $i < 8; $i++) {
    chronicle_add('score', $a, ['id' => 100 + $i, 'place' => 'the bank', 'total' => 5000, 'with' => '']);
}
check($one("SELECT COUNT(*) FROM `v4_chronicle` WHERE `kind` = 'score'") === 5, 'five of a kind that comes often, in a day');
check(chronicle_add('deed', $a, ['key' => 'x:1', 'line' => '{who} stopped {g:gang}, {m:sum}, the {o:n} time.', 'gang' => 987654, 'gangn' => 'Old <i>Crew</i>', 'sum' => 1200, 'n' => 22, 'sort' => 'wars', 'big' => 2]) && str_contains($line('deed:x:1'), 'stopped Old Crew, $1,200, the 22nd time.'), 'any part of the game can add a line', $line('deed:x:1'));
check($one("SELECT COUNT(*) FROM `v4_chronicle` WHERE `once` = 'deed:x:1' AND `sort` = 'wars' AND `big` = 2 AND `yr` = ? AND `md` = ?", [(int)date('Y'), (int)date('nd')]) === 1, 'in the chapter it asked for, on the right day');
$name = "Caf\xe9 \x93Noir\x94";
chronicle_add('retired', $a, ['id' => 5, 'name' => $name, 'level' => 40]);
check(str_contains(html_entity_decode($line('retired:5'), ENT_QUOTES, 'ISO-8859-1'), "Caf\xe9"), 'letters with accents come back as they went in');
chronicle_add('first', $a, ['what' => 'family', 'id' => 5, 'name' => 'Grandmother Quill', 'level' => 40]);
check(str_contains($line('first:family'), 'Grandmother Quill'), 'an old name is an old name');
$db->exec("INSERT INTO `v3_perks` (`userid`, `perk`, `value`) VALUES (?, 'unnamed', '1')", [$a]);
check(!str_contains($line('first:family'), 'Quill') && str_starts_with($line('first:family'), 'Somebody') && !str_contains($line('retired:5'), 'Noir'), 'but not of somebody who asked not to be named', [$line('first:family'), $line('retired:5')]);
$db->exec("DELETE FROM `v3_perks` WHERE `userid` = ? AND `perk` = 'unnamed'", [$a]);
$db->exec('DELETE FROM `v4_chronicle`');

// ---- the marks to beat
$b = $person('Bo Tarn', 4);
check(chronicle_best('job', 5000, $a, ['place' => 'the bank'], $now - 90 * 86400) && !chronicle_best('job', 5000, $b, ['place' => 'the mint']) && chronicle_best('job', 5001, $b, ['place' => 'the mint']), 'a mark falls to something larger, not to the same again');
$said = $line('record:job:5001');
check(str_contains($said, 'Bo Tarn') && str_contains($said, 'Ada Penn') && str_contains($said, '$5,000') && str_contains($said, 'two months') || str_contains($said, 'three months'), 'and the line says whose it was and how long it stood', $said);
chronicle_best('level', 30, $a);
chronicle_best('level', 31, $a);
check($one("SELECT COUNT(*) FROM `v4_chronicle` WHERE `once` LIKE 'record:level:%'") === 1 && $one("SELECT `value` FROM `v4_chronicle_best` WHERE `board` = 'level'") === 31, 'somebody walking on at the front is not news twice');
$db->exec("INSERT IGNORE INTO `users_roles` (`userid`, `staff_role`) VALUES (?, 1)", [$b]);
staff_people(true);
check(staff_opt('staff_boards') ? !chronicle_best('level', 99, $b) : chronicle_best('level', 99, $b), 'staff set no marks where the owner keeps them off the boards');
$db->exec('DELETE FROM `users_roles` WHERE `userid` = ?', [$b]);
staff_people(true);

// ---- a first, by a counter
progress_max($a, 'level', 10);
chronicle_flush();
check(str_contains($line('first:level10'), 'Ada Penn'), 'the first to reach a level is written as it happens');
progress_max($b, 'level', 12);
chronicle_flush();
check(str_contains($line('first:level10'), 'Ada Penn') && $one("SELECT COUNT(*) FROM `v4_chronicle` WHERE `once` = 'first:level10'") === 1, 'and nobody after them');
$db->attempt(function () use ($b): bool {
    progress_max($b, 'level', 25);
    return false;
});
chronicle_flush();
check($line('first:level25') === '', 'nothing is written for work that was taken back');
check(!in_array('level10', array_keys(chronicle_open_firsts(chronicle_firsts_taken(true))), true) && isset(chronicle_open_firsts(chronicle_firsts_taken())['level25']), 'a line that is taken is not left blank');

// ---- going round
$week = turf_week($now - 7 * 86400);
$db->exec('DELETE FROM `v4_chronicle`');
$db->exec('DELETE FROM `v4_chronicle_best`');
$db->exec('DELETE FROM `v4_hall_terms`');
$db->exec("INSERT INTO `v4_hall_terms` (`city`, `week`, `userid`, `votes`, `turnout`, `closed`) VALUES (3, ?, ?, 9, 12, 1)", [$week, $a]);
$db->exec("INSERT INTO `v4_hall_terms` (`city`, `week`, `userid`, `votes`, `turnout`, `closed`, `ousted`) VALUES (3, ?, ?, 4, 12, 1, ?)", [turf_week($now), $a, $now]);
$db->exec('DELETE FROM `v4_wars` WHERE `id` = 77001');
$db->exec("INSERT INTO `v4_wars` (`id`, `a`, `b`, `a_name`, `b_name`, `started`, `ends`, `a_score`, `b_score`, `state`, `how`, `ended`) VALUES (77001, 91, 92, 'The Quay', 'Red Hand', ?, ?, 12, 40, 'b', 'score', ?)", [$now - 5 * 86400, $now, $now - 86400]);
$war = 77001;
$villain = array_key_first(MCC_WANTED);
$db->exec("INSERT INTO `v4_wanted` (`villain`, `city`, `health`, `maxhealth`, `players`, `pot`, `status`, `began`, `ends`, `ended`, `last_hit`) VALUES (?, 2, 0, 10, 2, 5, 'fallen', ?, ?, ?, ?)", [$villain, $now - 9000, $now, $now - 100, $a]);
$boss = $one('SELECT MAX(`id`) FROM `v4_wanted`');
$db->exec('INSERT INTO `v4_wanted_hits` (`boss`, `userid`, `damage`, `day`, `last_at`) VALUES (?, ?, 5, ?, ?)', [$boss, $a, date('Y-m-d'), $now]);
$what = array_key_first(crisis_book());
$end = array_key_first(crisis_book()[$what]['ends']);
$db->exec("INSERT INTO `v4_crises` (`what`, `status`, `ending`, `began`, `phase_began`, `phase_ends`, `beat_at`, `closed_at`, `players`) VALUES (?, 'over', ?, ?, ?, ?, ?, ?, 2)", [$what, $end, $now - 9000, $now, $now, $now, $now - 200]);
$crisis = $one('SELECT MAX(`id`) FROM `v4_crises`');
$db->exec('INSERT INTO `v4_crisis_help` (`crisis`, `userid`, `effort`, `last_at`) VALUES (?, ?, 5, ?), (?, ?, 50, ?)', [$crisis, $a, $now, $crisis, $b, $now]);
$firm = array_key_last(MCC_FIRMS);
$db->exec("INSERT INTO `v4_firms` (`owner`, `class`, `kind`, `name`, `city`, `opened`) VALUES (?, 3, ?, 'Penn & Co', 1, ?)", [$a, $firm, $now - 50]);
setting_put('engine_history_due', '0');
check(chronicle_round($now) && !chronicle_round($now), 'the round is made once each half hour');
check(str_contains($line("don:3:{$week}"), 'Ada Penn') && str_contains($line('donagain:3:' . turf_week($now)), 'second') && $line('ousted:3:' . turf_week($now)) !== '' && str_contains($line('first:don'), 'first Don'), 'a Don, the same Don again, and out', $line('donagain:3:' . turf_week($now)));
check(str_contains($line("warwon:{$war}"), 'Red Hand') && str_contains($line("warwon:{$war}"), '40 to 12') && str_starts_with($line('first:warwon'), 'Red Hand'), 'a war, and who won it', $line("warwon:{$war}"));
check(str_contains($line("fallen:{$boss}"), 'Ada Penn'), 'one of the Most Wanted', $line("fallen:{$boss}"));
check(str_contains($line("crisisled:{$crisis}"), 'Bo Tarn') && str_contains($line('first:crisis'), 'Bo Tarn'), 'a crisis, and who did most', $line("crisisled:{$crisis}"));
check(str_contains($line('first:firm'), 'Penn &amp; Co') && $line("first:firm-{$firm}") !== '', 'the first company, and the first of a large kind', $line('first:firm'));
check($line('opened') !== '', 'and the day it all began');
$had = $one('SELECT COUNT(*) FROM `v4_chronicle`');
$db->exec('UPDATE `v4_chronicle_read` SET `upto` = 0');
chronicle_gather($now);
check($one('SELECT COUNT(*) FROM `v4_chronicle`') === $had, 'going round again from the start writes nothing twice');
chronicle_gather((int)strtotime((date('Y') + 1) . '-01-02 12:00'));
check(str_contains($line('year:' . date('Y')), date('Y')), 'a year that is over is closed', $line('year:' . date('Y')));
// the first gang, begun by one of the staff, by somebody who has gone, and by somebody the book counts
$db->exec("INSERT IGNORE INTO `users_roles` (`userid`, `staff_role`) VALUES (?, 1)", [$b]);
staff_people(true);
setting_put('staff_boards', '1');
$db->exec("DELETE FROM `v4_wire` WHERE `kind` = 'gang'");
$db->exec('DELETE FROM `gangs`');
foreach ([['Staff Room', $b], ['Tom & Jerry\'s', 990001], ['Late Comers', $a]] as [$name, $who]) {
    $db->insert('gangs', ['gangNAME' => htmlentities($name, ENT_QUOTES, 'ISO-8859-1'), 'gangDESC' => '', 'gangRESPECT' => 100, 'gangPRESIDENT' => $a, 'gangVICEPRES' => $a, 'gangCAPACITY' => 5, 'gangAMENT' => '']);
    $db->exec("INSERT INTO `v4_wire` (`kind`, `userid`, `text`, `at`) VALUES ('gang', ?, ?, ?)", [$who, "founded a gang: {$name}", $now - 99]);
}
$db->exec("DELETE FROM `v4_chronicle` WHERE `once` = 'first:gang'");
chronicle_gather($now);
setting_put('staff_boards', '0');
check(str_starts_with($line('first:gang'), 'Somebody founded') && str_contains($line('first:gang'), 'Jerry'), 'the first gang is in the book though its founder has gone', $line('first:gang'));
$db->exec("INSERT INTO `v4_works` (`city`, `site`, `kind`, `name`, `founder`, `builder`, `diary`, `founded`, `opened`) VALUES (1, 'test', ?, 'Long Lost', 990001, '', '', ?, ?)", [array_key_first(MCC_WORKS), $now - 900, $now - 50]);
$work = $one('SELECT MAX(`id`) FROM `v4_works`');
$db->exec("DELETE FROM `v4_chronicle` WHERE `once` = 'first:work'");
$db->exec("DELETE FROM `v4_chronicle_read` WHERE `source` = 'works'");
chronicle_gather($now);
check(str_contains($line("work:{$work}"), 'Long Lost') && stripos($line('first:work'), 'somebody') !== false, 'and so is the first great work', [$line("work:{$work}"), $line('first:work')]);
$db->exec('DELETE FROM `v4_works` WHERE `id` = ?', [$work]);
$db->exec('DELETE FROM `gangs`');
$db->exec('DELETE FROM `users_roles` WHERE `userid` = ?', [$b]);
staff_people(true);
$errors = $one("SELECT COUNT(*) FROM `v4_faults` WHERE `what` LIKE 'Behind the page%'");
check($errors === 0, 'and nothing broke behind the page', $db->all("SELECT * FROM `v4_faults` LIMIT 2"));
check(chronicle_span(0) === 'less than a day' && chronicle_span(86400) === 'one day' && chronicle_span(400 * 86400) === '13 months' && chronicle_span(3 * 365 * 86400) === 'three years', 'lengths of time in words');
check(chronicle_nth(1) === 'first' && chronicle_nth(11) === '11th' && chronicle_nth(22) === '22nd' && chronicle_nth(113) === '113th' && chronicle_nth(12) === '12th', 'and which time it is');

// ---- the founders
$db->exec('DELETE FROM `v4_founders`');
$db->exec('DELETE FROM `v4_marks`');
$db->exec('UPDATE `users` SET `level` = 1 WHERE `user_level` > 0');
$from = $one('SELECT MIN(`signedup`) FROM `users` WHERE `user_level` = 1');
setting_put('engine_founders', '');
founders_round($now);
check(founders_state()['from'] === $from && founders_state()['given'] === 0 && founders_state()['open'], 'the city opened when the first player signed up, and nobody has a number for that');
check(founder_give($a) === 0, 'level 1 is not enough');
$db->exec('UPDATE `users` SET `signedup` = `signedup` - ? WHERE `user_level` > 0', [(MCC_FOUNDER_DAYS + 1) * 86400]);
setting_put('engine_founders', '');
$db->exec('UPDATE `users` SET `level` = 5 WHERE `userid` = ?', [$a]);
founders_round($now);
founders_round($now + 1800);
check(founders_state($now)['from'] === $now && founders_state($now)['open'] && $one('SELECT `n` FROM `v4_founders` WHERE `userid` = ?', [$a]) === 1, 'in a city that was older than that when the wall went up, the days begin with the wall, and whoever is there has a stone', founders_state($now));
$db->exec('UPDATE `users` SET `signedup` = `signedup` + ? WHERE `user_level` > 0', [(MCC_FOUNDER_DAYS + 1) * 86400]);
$db->exec('DELETE FROM `v4_founders`');
setting_put('engine_founders', "{$from}:0");
founders_note();
$db->exec('UPDATE `users` SET `level` = 5 WHERE `userid` IN (?, ?, ?)', [$a, $b, $res]);
check(founder_give($a) === 1 && founder_give($a) === 0 && founder_give($b) === 2 && founder_give($res) === 0, 'the next number each, once, and none for a resident');
check(str_contains(people_name($a, 'Ada Penn'), 'Founder, number 1') && str_contains(perk_name($b, 'Bo Tarn'), 'Founder, number 2') && !str_contains(people_name(2, 'player1'), 'Founder'), 'it stands beside the name');
check(founder_wear($a, false) && !str_contains(people_name($a, 'Ada Penn'), 'Founder') && !founder_wear($a, false) && founder_wear($a, true), 'and can be taken off, and put back');
$c = $person('Cato', 7);
$db->exec('INSERT INTO `v4_marks` (`mark`, `userid`, `first_at`, `last_at`) VALUES (?, ?, ?, ?), (?, ?, ?, ?)', [str_repeat('a', 32), $a, $now, $now, str_repeat('a', 32), $c, $now, $now]);
check(founder_give($c) === 0, 'one person, one number');
$db->exec("INSERT INTO `v4_households` (`why`, `made_by`, `at`) VALUES ('test', 1, ?)", [$now]);
$house = $one('SELECT MAX(`id`) FROM `v4_households`');
$db->exec('INSERT INTO `v4_household_members` (`house`, `userid`) VALUES (?, ?), (?, ?)', [$house, $a, $house, $c]);
founders_round($now);
check($one('SELECT `n` FROM `v4_founders` WHERE `userid` = ?', [$c]) === 3, 'but two people in one home are two');
$d = $person('Staffer', 9);
$db->exec('UPDATE `users` SET `user_level` = 2 WHERE `userid` = ?', [$d]);
check(founder_give($d) === 0, 'staff have none');
$db->exec('DELETE FROM `users` WHERE `userid` = ?', [$b]);
$e = $person('Ede', 5);
check(founder_give($e) === 4, 'the number of somebody who has gone is not given again');
$db->exec('INSERT INTO `v4_founders` (`n`, `userid`, `at`) VALUES (99, 990099, ?)', [$now]);
founders_note();
$f = $person('Fern', 5);
$g = $person('Gorse', 5);
check(founder_give($f) === 100 && founder_give($g) === 0, 'after a hundred there are no more');
$db->exec('DELETE FROM `v4_founders` WHERE `n` > 90');
founders_note();
check(founder_give($g, $from + MCC_FOUNDER_DAYS * 86400) === 0 && !founders_state($from + MCC_FOUNDER_DAYS * 86400)['open'] && founder_give($g, $from + MCC_FOUNDER_DAYS * 86400 - 1) > 0, 'nor after the last day');
founders_round($from + (MCC_FOUNDER_DAYS + 1) * 86400);
check($line('wall') !== '', 'and the book says that the wall was closed');
$who = implode('', array_map(fn (string $x): string => (string)file_get_contents($x), array_diff(glob('*.php') ?: [], ['founders.php', 'history.php'])));
check(preg_match('/founders?_(worn|state|all|give)\(/', $who) === 0, 'no page asks who is a founder in order to give them something');

// ---- friends
$db->exec('DELETE FROM `v4_marks`');
$me = $person('Host', 20);
$code = invite_code($me);
check(preg_match('/^[' . MCC_INVITE_CHARS . ']{6}$/', $code['code']) === 1 && invite_code($me) === $code && (int)invite_by_code(strtolower(' ' . substr($code['code'], 0, 3) . '-' . substr($code['code'], 3)))['userid'] === $me, 'a code of your own, however it is typed');
check(invite_by_code('%%%%%%') === null && invite_by_code('') === null, 'and nothing else is one');
$bring = function (string $name, int $level, int $days) use ($db, $me, &$n, $now): int {
    $n++;
    $_SERVER['REMOTE_ADDR'] = "10.2.0.{$n}";
    $id = account_create($name, 'secret99', "t{$n}@example.test", 'Male', 100, $me);
    $db->exec('UPDATE `users` SET `level` = ?, `lastip_login` = `lastip` WHERE `userid` = ?', [$level, $id]);
    $db->exec('UPDATE `v4_invites` SET `days` = ? WHERE `friend` = ?', [$days, $id]);
    return $id;
};
$cash = fn (int $id): array => array_map('intval', $db->row('SELECT `money`, `crystals` FROM `users` WHERE `userid` = ?', [$id]));
$was = $cash($me);
$f1 = $bring('Friend One', 1, 0);
check($cash($me) === $was && $one('SELECT COUNT(*) FROM `referals` WHERE `refREFER` = ? AND `refREFED` = ?', [$me, $f1]) === 1 && $one('SELECT `by` FROM `v4_invites` WHERE `friend` = ?', [$f1]) === $me, 'signing up pays nothing, and is remembered');
$db->exec('UPDATE `users` SET `level` = 30 WHERE `userid` = ?', [$f1]);
check(invite_check($f1) === 0, 'a level without the days of play is nothing');
$db->exec('UPDATE `v4_invites` SET `days` = 40 WHERE `friend` = ?', [$f1]);
$his = $cash($f1);
$S = MCC_INVITE_STEPS;
check(invite_check($f1) === 5 && invite_check($f1) === 0, 'one step a day, however far along they are');
check($cash($f1)['money'] === $his['money'] + $S[5][1][0] && (int)(tokens_of($f1)['refill'] ?? 0) === $S[5][1][1] && $cash($me) === ['money' => $was['money'] + $S[5][2][0], 'crystals' => $was['crystals'] + $S[5][2][1]], 'both sides are paid what the page says', [$cash($f1), $cash($me)]);
check(str_contains($line('first:friend'), 'Host'), 'and the book has the first friend who stayed');
check(invite_check($f1, $now + 86400) === 10 && invite_check($f1, $now + 2 * 86400) === 25 && invite_check($f1, $now + 3 * 86400) === 0, 'the next step on another day, and three in all');
$sum = array_sum(array_map(fn (array $x): int => $x[2][0], $S));
$db->exec("UPDATE `v4_invite_steps` SET `paid` = 1, `week` = ? WHERE `by` = ?", [turf_week($now), $me]);
$was = $cash($me);
$f2 = $bring('Friend Two', 5, 3);
check(invite_check($f2, $now) === 5 && $cash($me) === $was && $one('SELECT `paid` FROM `v4_invite_steps` WHERE `friend` = ? AND `step` = 5', [$f2]) === 0, 'the fourth in a week waits');
invite_settle($me, $now + 7 * 86400);
invite_settle($me, $now + 7 * 86400);
check($cash($me)['money'] === $was['money'] + $S[5][2][0], 'for Monday, and is paid then, once');
$f3 = $bring('Same Phone', 5, 3);
$db->exec('INSERT INTO `v4_marks` (`mark`, `userid`, `first_at`, `last_at`) VALUES (?, ?, ?, ?), (?, ?, ?, ?)', [str_repeat('b', 32), $me, $now, $now, str_repeat('b', 32), $f3, $now, $now]);
$his = $cash($f3);
check(!invite_clean($f3, $me) && invite_check($f3) === 0 && $cash($f3) === $his && $one('SELECT COUNT(*) FROM `v4_invite_steps` WHERE `friend` = ?', [$f3]) === 0, 'a phone in common pays neither side');
$db->exec('INSERT INTO `v4_household_members` (`house`, `userid`) VALUES (?, ?)', [$house, $f3]);
$db->exec('INSERT INTO `v4_household_members` (`house`, `userid`) VALUES (?, ?)', [$house, $me]);
check(invite_check($f3) === 5, 'until staff say it is a household, and then nothing is lost');
$f4 = $bring('Twin A', 5, 3);
$f5 = $bring('Twin B', 5, 3);
$db->exec("UPDATE `users` SET `lastip` = '10.77.0.1' WHERE `userid` IN (?, ?)", [$f4, $f5]);
check(!invite_clean($f4, $me) && !invite_clean($f5, $me), 'nor do two friends at one address');
$db->exec("UPDATE `users` SET `lastip` = '127.0.0.1', `lastip_login` = '127.0.0.1', `lastip_signup` = '127.0.0.1' WHERE `userid` IN (?, ?)", [$f4, $f5]);
check(invite_clean($f4, $me), 'an address that is nobody\'s says nothing');
$crowd = function (int $n, int $by) use ($db, &$person): array {
    $ids = [];
    for ($i = 0; $i < $n; $i++) {
        $ids[] = $x = $person('Crowd ' . chr(65 + $i) . ($by > 0 ? ' Own' : ' Other'), 5);
        $db->exec("UPDATE `users` SET `lastip` = '10.78.0.1', `lasthome` = '10.78.0.1', `laston` = UNIX_TIMESTAMP() WHERE `userid` = ?", [$x]);
        $by > 0 && invite_begin($x, $by, time());
    }
    return $ids;
};
$own = $crowd(MCC_ACCT_CROWD + 2, $me);
check(!invite_clean($own[0], $me), 'and a crowd of your own making is not a crowd');
$crowd(MCC_ACCT_CROWD, 0);
check(!invite_clean($own[0], $me), 'nor one that is not large enough without it');
$db->exec("UPDATE `users` SET `lastip` = '10.78.0.1', `lasthome` = '10.78.0.1', `laston` = UNIX_TIMESTAMP() WHERE `userid` = ?", [$person('One More', 5)]);
check(invite_clean($own[0], $me), 'an address that really is a crowd\'s says nothing');
$db->exec('UPDATE `users` SET `fedjail` = 1 WHERE `userid` = ?', [$f4]);
check(!invite_clean($f4, $me), 'nothing for anybody in federal jail');
$db->exec('UPDATE `v4_invites` SET `closed` = 1 WHERE `friend` = ?', [$f5]);
check(invite_check($f5) === 0 && !invite_day($f5, 20990101), 'nor once the friend has ended it');
// what was still to come when the friend ended it, or when their account went
$host = $person('Second Host', 20);
$ended = $person('Ended It', 6);
$gone = $person('Went Away', 6);
foreach ([$ended, $gone] as $x) {
    invite_begin($x, $host, $now);
    $db->exec('INSERT INTO `v4_invite_steps` (`friend`, `step`, `by`, `day`, `at`) VALUES (?, 5, ?, 20200101, ?)', [$x, $host, $now]);
}
$db->exec('DELETE FROM `users` WHERE `userid` = ?', [$gone]);
$was = $cash($host);
check(invite_end($ended) && !invite_end($ended) && invite_settle($host, $now) === 0 && $cash($host) === $was && $one('SELECT COUNT(*) FROM `events` WHERE `evUSER` = ?', [$host]) === 0, 'whoever invited is neither paid for somebody who has ended it nor told of them', $cash($host));
check($one('SELECT COUNT(*) FROM `v4_invite_steps` WHERE `by` = ? AND `paid` = 0', [$host]) === 0, 'and a step nobody can be asked about any more is not looked at for ever');
check(invite_day($f2, 20990101) && !invite_day($f2, 20990101) && invite_day($f2, 20990102), 'a day of play is counted once');
$f6 = $bring('Player', 1, 0);
$ir = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$f6]);
$_SESSION = [];
for ($i = 1; $i < MCC_INVITE_DEEDS; $i++) {
    progress_add($f6, 'crimes');
    progress_add($f6, 'crime_money', 500);
}
$early = $_SESSION['mcc_invite']['n'];
progress_add($f2, 'crimes');
check($early === MCC_INVITE_DEEDS - 1 && $_SESSION['mcc_invite']['n'] === $early, 'money is not a deed, and neither is what somebody else did', $_SESSION['mcc_invite']);
$_SESSION = [];
$ir = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$me]);
$q = $db->num_queries;
progress_add($me, 'crimes');
$first = $db->num_queries - $q;
$q = $db->num_queries;
progress_add($me, 'crimes');
check($_SESSION['mcc_invite']['n'] === -1 && $db->num_queries - $q < $first, 'and for somebody nobody invited it asks once');

// ---- what was there before today: the steps of the schema that count old referrals, on their own
$old = $person('Old Friend', 12);
$db->exec("INSERT INTO `referals` (`refREFER`, `refREFED`, `refTIME`) VALUES (?, ?, ?)", [$me, $old, $now - 99]);
for ($i = 0; $i < 2; $i++) {
    foreach (array_filter(require 'engine/schema/246-invites.php', fn (string $x): bool => str_starts_with($x, 'INSERT')) as $x) {
        $db->exec($x);
    }
}
check($one('SELECT GROUP_CONCAT(`step` ORDER BY `step`) FROM `v4_invite_steps` WHERE `friend` = ? AND `paid` = 2', [$old]) === 5 && $one('SELECT COUNT(*) FROM `v4_invite_steps` WHERE `friend` = ?', [$old]) === 2, 'a friend from before counts from where they are now, paid or not');
check($one('SELECT COUNT(*) FROM `v4_invite_steps` WHERE `friend` = ? AND `paid` = 2', [$f1]) === 0, 'and the steps taken twice change nobody else');
check($one("SELECT COUNT(*) FROM `v4_faults` WHERE `what` LIKE 'Behind the page%'") === 0, 'still nothing broke behind the page', $db->all("SELECT * FROM `v4_faults` LIMIT 2"));
echo $bad === 0 ? "founders done\n" : "{$bad} FAIL\n";
exit($bad === 0 ? 0 : 1);
