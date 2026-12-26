<?php
/**
 * LMCodes: room for ten thousand residents. tests/v4/throng.py runs this against a fresh game:  php tests/v4/throng_engine.php
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
foreach (['version', 'helpers', 'Ui', 'Art', 'ItemArt', 'CityMap', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress'] as $f) {
    require_once "engine/{$f}.php";
}
foreach (glob('engine/mods/*.php') as $mod) {
    require_once $mod;
}
require 'global_func.php';
require 'class/class_db_mysqli.php';
require 'config.php';
$db = new database();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
schema_upgrade();
$set = array_column($db->all('SELECT `conf_name`, `conf_value` FROM `settings`'), 'conf_value', 'conf_name');
$failed = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $failed;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : "\n      " . substr((string)json_encode($detail, JSON_PARTIAL_OUTPUT_ON_ERROR), 0, 400)) . "\n";
    $failed += $ok ? 0 : 1;
}
$one = fn (string $sql, array $p = []): int => (int)$db->value($sql, $p, 0);
$now = time();
$here = fn (): int => $one('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1');

// ---- a throng, made in one go: as many as fit the tests' time. Copies of nobody, in the sixteen cities there are
$db->exec('UPDATE `users` SET `laston` = 0');
$many = 4200;
$cities = array_map('intval', array_column($db->all('SELECT `cityid` FROM `cities` ORDER BY `cityid`'), 'cityid'));
$ten = '(SELECT ' . implode(' AS `n` UNION ALL SELECT ', range(0, 9)) . ')';
$db->exec("INSERT INTO `users` (`username`, `login_name`, `userpass`, `level`, `user_level`, `money`, `energy`, `maxenergy`, `will`, `maxwill`, `brave`, `maxbrave`, `hp`, `maxhp`, `location`, `gender`, `signedup`, `bankmoney`, `display_pic`, `staffnotes`, `voted`, `user_notepad`)
    SELECT CONCAT('Number ', `seq`, ' " . MCC_RESIDENT_MARK . "'), CONCAT('npc_t', `seq`), 'x', 1 + MOD(`seq`, 60), 0, 100, 50, 50, 100, 100, 50, 50, 1000, 1000, ELT(1 + MOD(`seq`, " . count($cities) . '), ' . implode(', ', $cities) . "), 'Male', {$now}, -1, '', '', '', '' FROM (SELECT `a`.`n` + 10 * `b`.`n` + 100 * `c`.`n` + 1000 * `d`.`n` AS `seq` FROM {$ten} AS `a` CROSS JOIN {$ten} AS `b` CROSS JOIN {$ten} AS `c` CROSS JOIN {$ten} AS `d`) AS `s` WHERE `seq` < {$many}");
$db->exec("INSERT INTO `v4_residents` (`userid`, `state`, `due`, `trade`, `temper`, `ambition`, `goal`, `starts`, `home`, `rival`, `came`, `doing`, `did_at`) SELECT `userid`, 1, ?, 'boxer', 'patient', 'rich', 100, MOD(`userid`, 24), `location`, 0, ? - `userid`, 'work', ? - MOD(`userid`, 7200) FROM `users` WHERE `login_name` LIKE 'npc\\_t%'", [$now + 5000, $now, $now]);
$db->exec("INSERT INTO `userstats` (`userid`, `strength`, `agility`, `guard`, `labour`, `IQ`) SELECT `userid`, 100, 100, 100, 100, 100 FROM `users` WHERE `login_name` LIKE 'npc\\_t%'");
check($here() === $many, 'a throng to try it on', $here());
$ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` ORDER BY `userid`'), 'userid'));

// ---- what schema 421, 422 and 427 did
$keys = fn (string $t): array => array_unique(array_column($db->all("SHOW INDEX FROM `{$t}`"), 'Key_name'));
check(array_diff(['lately', 'busy', 'newest', 'hates'], $keys('v4_residents')) === [] && in_array('v8_town', $keys('users'), true) && in_array('v8_head', $keys('gangs'), true), 'the keys are there', [$keys('v4_residents'), $keys('gangs')]);
$sql = (require 'engine/schema/421-throng.php')[0];
$after = [];
foreach (['300', '999', '1000', '2000', '9999', '10000'] as $n) {
    resident_set('resident_target', $n);
    $db->run($sql);
    $after[$n] = $one("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'resident_target'");
}
check($after == ['300' => 300, '999' => 999, '1000' => 10000, '2000' => 10000, '9999' => 10000, '10000' => 10000], 'a game with a thousand residents or more gets the throng, and one whose staff chose fewer keeps them', $after);

// ---- who may come
$clock = fn (int $ago) => resident_set('engine_clock_at', (string)(time() - $ago));
$clock(100000);
check(resident_may_come(0) && resident_may_come(MCC_RESIDENT_MOST_ALONE - 1) && !resident_may_come(MCC_RESIDENT_MOST_ALONE), 'without the timer a thousand may come, and not one more');
$clock(10);
check(resident_may_come(MCC_RESIDENT_MOST_ALONE) && resident_may_come(MCC_RESIDENT_MOST - 1), 'with it, all of them may');
$late = intdiv($many, MCC_RESIDENT_LATE);
$db->exec('UPDATE `v4_residents` SET `due` = ? WHERE `userid` <= ?', [$now - 700, $ids[$late - 1]]);
check(resident_may_come($many), 'one in twenty of them late for a turn is ordinary');
$db->exec('UPDATE `v4_residents` SET `due` = ? WHERE `userid` = ?', [$now - 700, $ids[$late]]);
check(!resident_may_come($many) && resident_may_come(MCC_RESIDENT_MOST_ALONE - 1), 'one more, and the host has as many as it can carry');
$db->exec('UPDATE `v4_residents` SET `due` = ?', [$now + 5000]);

// ---- the timer's round
check(resident_timer($now - 60, $now, 2000) === MCC_ROUND_TIMER && resident_timer($now - 60, $now, 2001) === MCC_ROUND_THRONG && resident_timer($now - 300, $now, 10000) === [MCC_ROUND_THRONG[0] * 5, MCC_ROUND_THRONG[1] * 5], 'with more than two thousand the timer has more time');
check(resident_timer($now - 60, $now, 1500, 75) === MCC_ROUND_TIMER && resident_timer($now - 60, $now, 1500, 76) === [MCC_ROUND_THRONG[0], MCC_ROUND_TIMER[1]], 'and with fewer it has longer for as many turns, when a slow host leaves too many of them waiting');
$pace = function (int $here, bool $gang, int $ganged = 0): array {
    $GLOBALS['mcc_resident_crowd'] = $here;
    $GLOBALS['mcc_resident_ganged'] = $ganged;
    $all = array_map(fn (): int => resident_gap($gang), range(1, 400));
    unset($GLOBALS['mcc_resident_crowd'], $GLOBALS['mcc_resident_ganged']);
    return [min($all), max($all)];
};
$in = fn (array $got, int $from, int $to): bool => $got[0] >= $from && $got[1] <= $to && $got[1] - $got[0] > ($to - $from) / 2;
[$quick, $slow] = MCC_RESIDENT_CROWD[1];
check($in($pace(300, false), ...MCC_RESIDENT_TURN) && $in($pace(1000, false), $quick, $slow) && $in($pace(MCC_RESIDENT_THRONG, false), $quick, $slow) && $in($pace(10000, false), (int)($quick * 2.5), (int)($slow * 2.5)), 'the time between turns grows with their number, once there is a throng');
check($in($pace(10000, true), $quick, $slow) && $in($pace(10000, true, 3000), $quick, $slow) && $in($pace(10000, true, 8000), $quick * 2, $slow * 2), 'those whose gang is at war keep the pace of a crowd, until there are too many of them too');
$GLOBALS['mcc_resident_pace'] = 2.0;
check($in($pace(10000, false), (int)($quick * 1.25), (int)($slow * 1.25)) && $in($pace(3000, false), $quick, $slow) && $in($pace(10000, true, 8000), $quick, $slow), 'on a host with room to spare a throng lives faster, and nobody faster than in a crowd');
$GLOBALS['mcc_resident_crowd'] = 10000;
check(resident_quicker() === 2.0, 'and what a turn teaches is shared out over the more of them there are', resident_quicker());
$GLOBALS['mcc_resident_pace'] = 1.0;
check(resident_quicker() === 1.0, 'which at the ordinary pace is all of it');
$GLOBALS['mcc_resident_pace'] = 9.0;
check(resident_quicker() === 2.5, 'and no less than that, whatever the marks say', resident_quicker());
$GLOBALS['mcc_resident_ganged'] = 3000;
check(resident_quicker(true) === 1.0, 'nor shared out at all for those at war, who have no more turns than before');
$GLOBALS['mcc_resident_ganged'] = 8000;
check(resident_quicker(true) === 2.0, 'until so many are in gangs that they wait too', resident_quicker(true));
unset($GLOBALS['mcc_resident_ganged']);
$GLOBALS['mcc_resident_crowd'] = 1000;
check(resident_quicker() === 1.0, 'in a smaller city it is as it was');
unset($GLOBALS['mcc_resident_pace'], $GLOBALS['mcc_resident_crowd']);
// [since, rounds, ms, ms of turns, turns, rounds that left somebody waiting], ten minutes
$next = fn (float $from, float $each, int $spilt = 0, bool $late = false, int $here = 10000): float => resident_pace_next($from, [0, 10, (int)(3000 + 370 * $each), (int)(370 * $each), 370, $spilt], 10, $here, $late);
check($next(1.0, 10) === 1.1 && $next(2.45, 10) === 2.5 && $next(2.5, 10) === 2.5, 'a quick host goes up a step at a time, as far as a crowd', [$next(1.0, 10), $next(2.45, 10)]);
$fits = $next(1.4, 32);
check($fits > 1.3 && $fits < 1.5 && $next(2.5, 32) === 2.2 && $next(1.0, 80) === 1.0, 'a slower one stops at what it can carry, comes down to it, and never goes below the ordinary', [$fits, $next(2.5, 32), $next(1.0, 80)]);
check($next(2.0, 10, 4) === 1.7 && $next(2.0, 10, 0, true) === 1.7 && $next(2.0, 10, 3) === 2.1 && $next(1.1, 10, 9, true) === 1.0, 'when they wait for their turns it slows down, however quick each is');
check($next(2.0, 10, 0, false, 6000) === 1.5 && resident_pace_next(1.6, [0, 10, 900, 30, 3, 0], 10, 10000, false) === 1.6, 'a smaller throng has less to make up, and three turns say nothing');
$m = ['pace' => 2.0, 'pace_sum' => [time() - 300, 5, 3000, 2000, 200, 0]];
resident_pace_note($m, 400.0, 300.0, 40, false);
check($m['pace'] === 2.0 && array_slice($m['pace_sum'], 1) === [6, 3400, 2300, 240, 0], 'each round is written down', $m);
$m['pace_sum'][0] = time() - 600;
resident_pace_note($m, 400.0, 300.0, 40, false);
check($m['pace'] === $here() / MCC_RESIDENT_THRONG && array_slice($m['pace_sum'], 1) === [0, 0, 0, 0, 0], 'and every ten minutes the pace is thought about, and the counting begins again', $m);
$minute = fn (int $gang): float => 60 * MCC_RESIDENT_AWAKE / 24 * ($gang / (($quick + $slow) / 2 * max(1, $gang / MCC_RESIDENT_THRONG)) + (10000 - $gang) / (($quick + $slow) / 2 * 2.5));
check(max(array_map($minute, [0, 2000, 4000, 7000, 10000])) * MCC_RESIDENT_PACE[0] < MCC_ROUND_THRONG[1] * 1.0 && resident_pace_rate() * MCC_RESIDENT_PACE[0] < MCC_ROUND_THRONG[1] * 0.75 && abs(resident_pace_rate() - $minute(0)) < 0.01, 'however many are in gangs, a minute has room for every turn that falls due in it, at the fastest too', array_map($minute, [0, 4000, 10000]));

// ---- a rush, both ways, and where it stops
$quiet = fn () => resident_marks_keep(['filled' => 1, 'seen' => [0, 0, time()], 'prices' => time(), 'tidy' => date('Y-m-d'), 'news' => time(), 'move' => time(), 'step' => array_fill_keys(array_keys($GLOBALS['mcc_resident_steps']), time() + 600)]);
$go = function (int $target) use ($quiet, $here): int {
    resident_set('resident_target', (string)$target);
    $quiet();
    resident_run(60000.0, 0);
    return $here();
};
check($go($many + 100) === $many + MCC_RESIDENT_RUSH[2] && $go($many + 100) === $many + 80, 'the timer brings in forty a round', $here());
check($go($many + 105) === $many + 105, 'and no more than are wanted', $here());
check($go($many + 80) === $many + 80 && $go($many + 60) === $many + 80, 'as many go, to the very number; the last twenty take their time', $here());
$clock(100000);
check($go($many + 200) === $many + 80, 'nobody joins a throng when the timer has stopped', $here());
check($go($many + 40) === $many + 40, 'but they can still leave', $here());
$clock(10);
$new = array_map('intval', array_column($db->all("SELECT `userid` FROM `v4_residents` WHERE `state` = 1 AND `userid` > ?", [end($ids)]), 'userid'));
check(count($new) === 40 && $one('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 0 AND `userid` <= ?', [end($ids)]) === 0, 'the last to come were the first to go');

// ---- who goes
$three = array_reverse(array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `came` DESC, `userid` DESC LIMIT 5'), 'userid')));
[$free, $firm, $gang, $known, $wanted] = $three;
$db->insert('v4_resident_bonds', ['resident' => $known, 'userid' => 2, 'standing' => 5, 'at' => $now]);
$db->insert('gangs', ['gangNAME' => 'Heads', 'gangDESC' => '', 'gangAMENT' => '', 'gangCAPACITY' => 5, 'gangPRESIDENT' => $gang]);
$db->insert('v3_bounties', ['target' => $wanted, 'placer' => 2, 'amount' => 1000, 'status' => 'open']);
$db->insert('v4_firms', ['owner' => $firm, 'kind' => 'stand', 'class' => 'small', 'name' => 'Something']);
check(resident_depart() === $free, 'whoever no player has met and nobody depends on goes before a friend, a president, an owner or somebody with a price on them');
$db->exec("DELETE FROM `gangs` WHERE `gangNAME` = 'Heads'");
$db->exec("DELETE FROM `v4_firms` WHERE `name` = 'Something'");
$db->exec('DELETE FROM `v3_bounties` WHERE `target` = ?', [$wanted]);
$db->exec('UPDATE `v4_residents` SET `state` = 1 WHERE `userid` = ?', [$free]);
$plan = $db->all("EXPLAIN SELECT `r`.`userid` FROM `v4_residents` AS `r` WHERE `r`.`state` = 1 AND NOT EXISTS (SELECT 1 FROM `v4_resident_bonds` AS `b` WHERE `b`.`resident` = `r`.`userid`) ORDER BY `r`.`came` DESC, `r`.`userid` DESC LIMIT 1");
check(!str_contains(json_encode($plan), 'filesort'), 'and finding them does not mean putting ten thousand in order', $plan);

// ---- names
$w = resident_words();
$names = 0;
foreach (['men', 'women'] as $k) {
    check(count($w[$k]) === count(array_unique($w[$k])), "no name is twice among the {$k}'s", array_diff_assoc($w[$k], array_unique($w[$k])));
    $names += count($w[$k]) * count($w['last']);
}
check($names >= 4 * MCC_RESIDENT_MOST && count($w['last']) === count(array_unique($w['last'])), 'there are names enough for four times as many', $names);
check(max(array_map('strlen', [...$w['men'], ...$w['women']])) + max(array_map('strlen', $w['last'])) + strlen(' ' . MCC_RESIDENT_MARK) + 1 <= $one("SELECT `character_maximum_length` FROM `information_schema`.`columns` WHERE `table_schema` = DATABASE() AND `table_name` = 'users' AND `column_name` = 'username'"), 'and the longest of them fits');

// ---- picked blind
$seen = [];
for ($i = 0; $i < 60; $i++) {
    $got = resident_some(8);
    $ok = ($ok ?? true) && count($got) === 8 && count(array_unique($got)) === 8;
    array_push($seen, ...$got);
}
$half = count(array_filter($seen, fn (int $id): bool => $id > $ids[intdiv($many, 2)]));
check($ok && count(array_unique($seen)) > 400 && $half > 150 && $half < 330, 'eight at a time, different ones each time, from all of them', [count(array_unique($seen)), $half]);
$got = resident_some(5, '`u`.`location` = ? AND `r`.`userid` <> ?', [$cities[0], $ids[0]]);
check(count($got) === 5 && $one('SELECT COUNT(*) FROM `users` WHERE `location` = ? AND `userid` IN (' . implode(', ', $got) . ')', [$cities[0]]) === 5, 'from one city, when that is asked');
check(resident_some(3, '`r`.`userid` = ?', [$ids[7]]) === [$ids[7]] && resident_some(2, '1 = 0') === [] && resident_some(0) === [], 'one is found even when only one will do, and nobody when nobody will');
$local = array_column(resident_locals($cities[0], 'a', 6), 'userid');
check(count($local) === 6 && $local === array_column(resident_locals($cities[0], 'a', 6), 'userid') && $local !== array_column(resident_locals($cities[0], 'b', 6), 'userid'), 'a street has the same neighbours every time, and another street has others');

// ---- nearest first, without asking everybody
$asked = [];
$got = resident_nearest(30, 10, function (int $a, int $b) use (&$asked, $db): array {
    $asked[] = [$a, $b];
    return $db->all('SELECT `userid` FROM `users` WHERE `user_level` = 0 AND `level` BETWEEN ? AND ? LIMIT 10', [$a, $b]);
});
check(count($got) === 10 && $asked === [[26, 34]], 'when there are enough of about one level nobody looks further', $asked);
$asked = [];
resident_nearest(5000, 10, function (int $a, int $b) use (&$asked): array {
    $asked[] = [$a, $b];
    return [];
});
check(count($asked) === 3 && $asked[2][0] < 0 && $asked[2][1] > 1000000, 'and otherwise everybody is asked in the end');
$me = ['userid' => 2, 'level' => 31, 'location' => $cities[0]];
$db->exec('UPDATE `users` SET `level` = 31, `location` = ? WHERE `userid` = 2', [$cities[0]]);
foreach ([['folk' => 'residents'], ['folk' => 'residents', 'from' => 40], ['folk' => 'residents', 'to' => 3], ['folk' => 'residents', 'city' => $cities[0]], ['folk' => 'residents', 'from' => 31, 'to' => 31], ['folk' => 'residents', 'from' => 900]] as $q) {
    [$sql, $with] = seek_sql($q, 2, [], $now);
    $all = array_map('intval', array_column($db->all($sql, $with), 'userid'));
    check(seek_ids($q, 2, [], $now) === $all, 'the search finds the same people in the same order as before: ' . json_encode($q), count($all));
}
$hour = (int)date('G');
$db->exec('UPDATE `users` SET `hospital` = 5 WHERE `userid` IN (?, ?)', [$ids[1], $ids[2]]);
$db->exec('UPDATE `users` SET `jail` = 5 WHERE `userid` IN (?, ?)', [$ids[2], $ids[3]]);
$db->exec('UPDATE `v4_residents` SET `starts` = ? WHERE `userid` IN (?, ?, ?)', [$hour, $ids[1], $ids[2], $ids[3]]);
check(resident_up_count($hour) === $one('SELECT COUNT(*) FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE ' . resident_up_sql('r', 'u'), [$hour]), 'how many are up is counted right, without those locked up', resident_up_count($hour));

// ---- clout
$a = $ids[10];
$drives = array_map(resident_drive(...), $ids);
$keen = count(array_filter($drives, fn (int $d): bool => $d > 90));
check(min($drives) === 1 && max($drives) === 100 && $keen > $many * 0.07 && $keen < $many * 0.13 && resident_drive($a) === resident_drive($a), 'about one in ten wants power badly', $keen);
sway_give($a, 40);
sway_give($a, -15);
check(sway_of($a) === 25 && $one('SELECT `peak` FROM `v4_resident_sway` WHERE `userid` = ?', [$a]) === 40, 'clout goes up and down, and the most they had is remembered');
sway_give($a, -100);
sway_give($ids[11], -5);
sway_give($ids[12], 0);
sway_give(0, 10);
check(sway_of($a) === 0 && sway_of($ids[11]) === 0 && $one('SELECT COUNT(*) FROM `v4_resident_sway` WHERE `userid` IN (0, ?)', [$ids[12]]) === 0, 'never under nothing, and nothing for nobody');
sway_give($a, 105);
sway_give($ids[13], 1);
$m = ['sway_week' => 'an old one'];
$GLOBALS['mcc_resident_steps']['sway']['do']($m);
check(sway_of($a) === 94 && $one('SELECT COUNT(*) FROM `v4_resident_sway` WHERE `userid` = ?', [$ids[13]]) === 0 && $m['sway_week'] === turf_week(), 'a tenth wears off in a week', sway_of($a));
$GLOBALS['mcc_resident_steps']['sway']['do']($m);
check(sway_of($a) === 94, 'once');
power_note('hall', 'won', str_repeat('x', 300), ['weight' => 2, 'who' => $a, 'city' => 3, 'nonsense' => 7]);
power_note('gang', 'made', 'History.', ['weight' => 3]);
$r = $db->row("SELECT * FROM `v4_power_log` WHERE `kind` = 'won' ORDER BY `id` DESC LIMIT 1");
check(strlen($r['line']) === 255 && (int)$r['who'] === $a && (int)$r['city'] === 3 && (int)$r['weight'] === 2, 'the record takes a line as long as it has room for', $r);
$db->exec('UPDATE `v4_power_log` SET `at` = ?', [$now - MCC_POWER_KEEP - 10]);
$GLOBALS['mcc_resident_steps']['sway']['do']($m);
check($one("SELECT COUNT(*) FROM `v4_power_log` WHERE `line` = 'History.'") === 1 && $one("SELECT COUNT(*) FROM `v4_power_log` WHERE `kind` = 'won'") === 0, 'old news is forgotten and history is not');
resident_depart($a);
check($one('SELECT COUNT(*) FROM `v4_resident_sway` WHERE `userid` = ?', [$a]) === 0, 'whoever leaves takes their clout with them');

// ---- old hands
check(resident_feuds_most() === MCC_TIES_FEUDS * 4, 'a bigger city has room for more feuds', resident_feuds_most());
$db->exec('UPDATE `v4_residents` SET `came` = ? WHERE `userid` IN (?, ?)', [$now - (MCC_RETIRE_DAYS + 5) * 86400, $ids[20], $ids[21]]);
$gone = fn (): int => $one('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 2');
$m = ['retired' => $now - intdiv(MCC_RETIRE_EVERY * 2500, 4100)];                 // long enough here, and too soon for a thousand
$was = $gone();
$GLOBALS['mcc_resident_steps']['retire']['do']($m);
$first = $gone() - $was;
$GLOBALS['mcc_resident_steps']['retire']['do']($m);
check($first === 1 && $gone() - $was === 1, 'they retire one at a time, and more often in a bigger city', [$first, $gone() - $was]);

resident_set('resident_target', (string)$here());
echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
