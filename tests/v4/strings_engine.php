<?php
/**
 * LMCodes: the strings an administrator can pull, below the page: each of them from the pull to its end, what the residents make of it, and that no player ever pays for one.
 * tests/v4/strings.py runs this against a fresh game:  php tests/v4/strings_engine.php
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
foreach (['version', 'helpers', 'Ui', 'StaffUi', 'Art', 'ItemArt', 'CityMap', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress'] as $f) {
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
$ir = $db->row('SELECT * FROM `users` WHERE `userid` = 1');
$userid = 1;
if (($argv[1] ?? '') === 'pull') {                       // one of two hands on the same string
    echo json_encode(string_pull($argv[2], ['city' => $argv[3], 'strength' => $argv[4]], 1));
    exit(0);
}
$failed = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $failed;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : "\n      " . substr((string)json_encode($detail, JSON_PARTIAL_OUTPUT_ON_ERROR), 0, 700)) . "\n";
    $failed += $ok ? 0 : 1;
}
$one = fn (string $sql, array $p = []): int => (int)$db->value($sql, $p, 0);
$t = fn (): int => $one('SELECT COUNT(*) FROM `v4_strings`');
/** The step, as often as it wants to at one moment. */
$turn = function (int $now, int $most = 400): int {
    $m = ['strings_tidy' => PHP_INT_MAX];
    for ($i = 0; $i < $most && string_step($m, $now, 1000.0) > 0; $i++);
    return $i;
};
$forget = function (string $kind) use ($db): void {      // as if it had been long ago
    $db->exec('UPDATE `v4_strings` SET `ended` = 1 WHERE `kind` = ? AND `ended` > 0', [$kind]);
};
$errors = tempnam(sys_get_temp_dir(), 'str');
ini_set('error_log', $errors);

echo "# a city of our own\n";
$db->exec("UPDATE `settings` SET `conf_value` = '320' WHERE `conf_name` = 'resident_target'");
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
resident_move_in(320);
$ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
$theirs = '`userid` IN (SELECT `userid` FROM `v4_residents`)';
$db->exec("UPDATE `users` SET `level` = 45, `money` = 40000, `jail` = 0, `hospital` = 0, `gang` = 0, `location` = 1, `maxhp` = 1000, `hp` = 1000, `energy` = `maxenergy` WHERE `user_level` = 0 AND {$theirs}");
$db->exec('UPDATE `v4_residents` SET `home` = 1, `rival` = 0');
$db->exec('UPDATE `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` SET `r`.`home` = 2, `u`.`location` = 2 WHERE `r`.`userid` IN (' . implode(',', array_slice($ids, 160, 80)) . ')');
$db->exec('UPDATE `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` SET `r`.`home` = 3, `u`.`location` = 3 WHERE `r`.`userid` IN (' . implode(',', array_slice($ids, 240, 60)) . ')');
$db->exec('UPDATE `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` SET `r`.`home` = 4, `u`.`location` = 4 WHERE `r`.`userid` IN (' . implode(',', array_slice($ids, 300, 20)) . ')');
$db->exec('UPDATE `users` SET `level` = 2 WHERE `userid` IN (' . implode(',', array_slice($ids, 100, 10)) . ')');
$club = function (string $n, int $city, int $from, int $size, int $i) use ($db, $ids): int {
    $who = array_slice($ids, $from, $size);
    $g = $db->insert('gangs', ['gangNAME' => "The {$n} Boys (residents)", 'gangPREF' => $n[0], 'gangDESC' => '', 'gangRESPECT' => 200, 'gangPRESIDENT' => $who[0], 'gangVICEPRES' => $who[1], 'gangCAPACITY' => 20, 'gangAMENT' => '', 'gangMONEY' => 60000]);
    $db->insert('v4_gang', ['gang' => $g, 'week' => turf_week()]);
    $db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` IN (' . implode(',', $who) . ')', [$g]);
    $db->insert('v4_resident_gangs', ['gang' => $g, 'charter' => 'test' . $i, 'city' => $city, 'made' => time() - 30 * 86400, 'feud' => time() + 9 * 86400, 'size' => 6, 'members' => $size, 'near' => 45, 'due' => time() + 9 * 86400]);
    return $g;
};
$A = $club('Alder', 1, 0, 8, 0);
$B = $club('Birch', 1, 8, 8, 1);
$C = $club('Cedar', 2, 160, 8, 2);
$D = $club('Damson', 3, 240, 8, 3);
$E = $club('Elm', 1, 16, 8, 4);
$F = $club('Fir', 1, 24, 8, 5);
firm_world();
$shops = [];
foreach (['garage', 'laundry', 'press', 'garage'] as $i => $kind) {
    $owner = $i === 3 ? $ids[190] : $ids[40 + $i];
    $db->exec('UPDATE `users` SET `money` = 5000000 WHERE `userid` = ?', [$owner]);
    $f = firm_open($owner, $kind, ['Finch', 'Wren', 'Robin', 'Owl'][$i] . ' ' . ucfirst($kind));
    $db->exec("UPDATE `v4_firms` SET `npc` = 1, `city` = ?, `till` = 900000, `opened` = ?, `name` = CONCAT(`name`, ' (resident)') WHERE `id` = ?", [$i === 3 ? 2 : 1, time() - 20 * 86400, $f['id']]);
    $shops[] = (int)$f['id'];
}
[$F1, $F2, $F3, $F4] = $shops;
foreach ([44, 45, 46, 47] as $i) {
    $db->insert('v4_firm_staff', ['firm' => $F1, 'userid' => $ids[$i], 'post' => array_key_first(MCC_FIRMS['garage']['posts']), 'wage' => 500, 'since' => time() - 90000]);
}
// players: one in the wet city with a company and a resident on its books, one with a gang, one who is Don of the third city, one in a gang of residents
$db->exec('UPDATE `users` SET `level` = 40, `money` = 9000000, `location` = 1, `energy` = `maxenergy`, `jail` = 0, `hospital` = 0, `gang` = 0 WHERE `userid` IN (1, 2, 3, 4)');
$mine = firm_open(2, 'garage', 'Honest Motors');
$db->exec('UPDATE `v4_firms` SET `till` = 900000, `city` = 1, `opened` = ? WHERE `id` = ?', [time() - 20 * 86400, $mine['id']]);
$db->insert('v4_firm_staff', ['firm' => $mine['id'], 'userid' => $ids[48], 'post' => array_key_first(MCC_FIRMS['garage']['posts']), 'wage' => 500, 'since' => time() - 90000]);
$ours = $db->insert('gangs', ['gangNAME' => 'The Real Ones', 'gangPREF' => 'R', 'gangDESC' => '', 'gangRESPECT' => 200, 'gangPRESIDENT' => 3, 'gangVICEPRES' => 3, 'gangCAPACITY' => 15, 'gangAMENT' => '', 'gangMONEY' => 777777]);
$db->insert('v4_gang', ['gang' => $ours, 'week' => turf_week()]);
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 3', [$ours]);
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 1', [$F]);                   // the Fir Boys have a player among them
$don = function (int $city, int $who, string $party, string $policy = 'blind') use ($db): void {
    $db->run("INSERT INTO `v4_hall_terms` (`city`, `week`, `userid`, `promise`, `policy`, `soul`, `party`, `score`, `outof`) VALUES (?, ?, ?, ?, ?, '', ?, 50, 100) ON DUPLICATE KEY UPDATE `userid` = VALUES(`userid`), `policy` = VALUES(`policy`), `promise` = VALUES(`promise`), `party` = VALUES(`party`), `ousted` = 0, `soul` = ''",
        [$city, turf_week(), $who, $policy, $policy, $party]);
    hall_state(true);
};
$temper = fn (int $id, string $t): int => $db->exec('UPDATE `v4_residents` SET `temper` = ? WHERE `userid` = ?', [$t, $id]);
[$kindDon, $hardDon, $wetDon, $fourth] = [$ids[170], $ids[310], $ids[60], $ids[311]];
$temper($kindDon, 'kind');
$temper($hardDon, 'hot');
$temper($wetDon, 'cold');
$don(1, $wetDon, 'rate');
$don(2, $kindDon, 'lamp', 'amnesty');
$don(3, 4, '');
$don(4, $hardDon, 'gate', 'curfew');
$players = function () use ($db, $mine, $ours): array {
    return ['users' => $db->all('SELECT * FROM `users` WHERE `user_level` <> 0 ORDER BY `userid`'), 'bags' => $db->all('SELECT * FROM `inventory` WHERE `inv_userid` IN (SELECT `userid` FROM `users` WHERE `user_level` <> 0) ORDER BY `inv_id`'),
        'firm' => $db->all('SELECT * FROM `v4_firms` WHERE `npc` = 0 ORDER BY `id`'), 'crew' => $db->all('SELECT * FROM `v4_firm_staff` WHERE `firm` = ?', [$mine['id']]), 'gang' => $db->row('SELECT * FROM `gangs` WHERE `gangID` = ?', [$ours]),
        'don' => $db->row('SELECT `userid`, `policy`, `ousted`, `closed` FROM `v4_hall_terms` WHERE `city` = 3 AND `week` = ?', [turf_week()]), 'word' => $db->all('SELECT * FROM `v4_king_patrons` ORDER BY `userid`'), 'ledger' => $db->value('SELECT COUNT(*) FROM `v3_ledger` WHERE `userid` IN (SELECT `userid` FROM `users` WHERE `user_level` <> 0)')];
};
$before = $players();
$same = function (string $when) use ($players, &$before): void {
    $now = $players();
    check($now === $before, "{$when}: no player has lost or gained a thing", array_keys(array_filter($now, fn (mixed $v, string $k): bool => $v !== $before[$k], ARRAY_FILTER_USE_BOTH)));
};
check(count($ids) >= 300 && string_players_in([$F]) && !string_players_in([$A, $B]), 'residents, gangs, companies, and players among them', count($ids));

echo "\n# asking for what cannot be\n";
$no = fn (string $kind, array $a): bool => !string_pull($kind, $a, 1)['ok'];
check($no('nothing', []) && $no('flood', ['city' => 999]) && $no('flood', ['city' => 'x']) && $no('sick', ['city' => 1, 'strength' => 9]) && $no('war', ['a' => $A, 'b' => $A]) && $no('war', ['a' => $A, 'b' => 99999]) && $no('gang', ['a' => -4, 'strength' => 1]) && $no('robbery', ['a' => $A, 'b' => 0]), 'ids that are nothing are refused');
check($no('war', ['a' => $A, 'b' => $ours]) && $no('war', ['a' => $A, 'b' => $F]) && $no('gang', ['a' => $F, 'strength' => 3]) && $no('gang', ['a' => $F, 'strength' => 1]) && $no('gang', ['a' => $ours, 'strength' => 1]) && $no('robbery', ['a' => $F, 'b' => $F1]) && $no('robbery', ['a' => $A, 'b' => $mine['id']]), 'a gang or a company with a player in it cannot be chosen');
check($no('scandal', ['city' => 3]), 'nor a Don who is a player');
$db->exec("UPDATE `settings` SET `conf_value` = '1' WHERE `conf_name` = 'resident_paused'");
$set['resident_paused'] = '1';
$paused = string_pull('trade', ['city' => 1, 'strength' => 1], 1);
check(!$paused['ok'] && str_contains($paused['why'], 'standing still'), 'and nothing is set going while they stand still', $paused);
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
$set['resident_paused'] = '0';
check($t() === 0 && $one('SELECT COUNT(*) FROM `stafflog`') === 0, 'none of that left a row, or a line in the staff log');
$menu = strings_menu();
check($menu['gangs'][$F]['not']['war'] === 'A player is in it' && !isset($menu['gangs'][$A]['not']['war']) && $menu['cities'][3]['not']['scandal'] === 'The Don is a player' && isset($menu['firms'][$F1]) && !isset($menu['firms'][$mine['id']]) && !isset($menu['gangs'][$ours]), 'the form says so before anybody asks', $menu['gangs']);

echo "\n# a player one step away\n";
$why = fn (string $kind, array $a): string => (string)(($r = string_pull($kind, $a, 1))['why'] ?? ($r['ok'] ? 'it was done' : ''));
$pact = fn (int $a, int $b): int => $db->insert('v4_pacts', ['a' => $a, 'b' => $b, 'a_name' => 'a', 'b_name' => 'b', 'by_a' => 1, 'state' => 'on', 'terms' => '{"war":1,"arms":"any"}', 'length' => 7, 'offered' => time(), 'signed' => time(), 'ends' => time() + 7 * 86400]);
$pact($A, $C);
$pact($D, $C);
check(string_bar('war', ['a' => $A, 'b' => $B]) === null, 'two friends of theirs and a friend\'s friend keep nobody from a war');
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 1', [$D]);
check(str_contains($why('war', ['a' => $A, 'b' => $B]), 'by treaty'), 'but one with a player in it does, two treaties away', $why('war', ['a' => $A, 'b' => $B]));
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 1', [$F]);
$db->exec("INSERT INTO `applications` (`appUSER`, `appGANG`, `appTEXT`) VALUES (2, ?, '')", [$D]);
check(str_contains($why('war', ['a' => $A, 'b' => $B]), 'by treaty'), 'and one that a player has asked to join');
$db->exec('DELETE FROM `v4_pacts`');
$db->exec('UPDATE `applications` SET `appGANG` = ?', [$B]);
check(str_contains($why('war', ['a' => $A, 'b' => $B]), 'asked to join') && strings_menu()['gangs'][$B]['not']['war'] === 'A player has asked to join' && $no('gang', ['a' => $B, 'strength' => 1]), 'a gang with a player on its doorstep has no war and loses nobody');
$db->exec('DELETE FROM `applications`');
$behind = function (int $who) use ($db): void {
    $db->exec('DELETE FROM `v4_king_patrons`');
    $who > 0 && $db->run('INSERT INTO `v4_king_patrons` (`userid`, `climber`, `since`, `done`, `word`) VALUES (2, ?, 1, 9, 40)', [$who]);
};
$behind($ids[0]);
check(str_contains($why('war', ['a' => $B, 'b' => $A]), 'stands behind') && str_contains($why('gang', ['a' => $A, 'strength' => 1]), 'stands behind') && str_contains($why('gang', ['a' => $A, 'strength' => 3]), 'stands behind') && isset(strings_menu()['gangs'][$A]['not']['gang']), 'nor one whose president a player has carried there');
$behind($kindDon);
check(str_contains($why('scandal', ['city' => 2]), 'stands behind') && strings_menu()['cities'][2]['not']['scandal'] === 'A player stands behind the Don', 'and a Don with a player behind them has no scandal');
$behind(0);
check($t() === 0 && $one('SELECT COUNT(*) FROM `gangwars`') === 0, 'and none of that was done after all');

echo "\n# two hands on one string\n";
$go = fn (): mixed => proc_open([PHP_BINARY, __FILE__, 'pull', 'trade', '1', '1'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $GLOBALS['pipes' . ($GLOBALS['np'] = ($GLOBALS['np'] ?? 0) + 1)]);
$h = [$go(), $go(), $go()];
$said = [];
foreach ([1, 2, 3] as $i) {
    $said[] = json_decode((string)stream_get_contents($GLOBALS["pipes{$i}"][1]), true);
    proc_close($h[$i - 1]);
}
check(count(array_filter($said, fn (?array $r): bool => $r !== null && $r['ok'])) === 1 && $t() === 1, 'three clicks at once are one string', $said);
check($one("SELECT COUNT(*) FROM `stafflog` WHERE `action` LIKE 'Pulled a string:%'") === 1, 'and one line in the staff log');

echo "\n# a boom\n";
strings_on(true);
$why = array_column(string_reasons(1), 1);
check($why === [60] && string_reasons(2) === [], 'it is one reason among the others, in that city and no other', $why);
big_pulse_take(1);
check(big_pulses(true)[1]['state'] === 'boom', 'and trade there is booming', big_pulses(true)[1]);
$s = array_values(strings_on(true))[0];
$turn($s['ends'] + 5);
check(strings_on(true) === [] && string_reasons(1) === [] && $one('SELECT COUNT(*) FROM `v4_strings` WHERE `slot` IS NOT NULL') === 0, 'two days later it is over, and the reason with it');
check(!string_pull('trade', ['city' => 1, 'strength' => 2], 1)['ok'], 'a city is left alone for some days after');
$forget('trade');
$db->insert('v4_firm_staff', ['firm' => $F2, 'userid' => 1, 'post' => array_key_first(MCC_FIRMS['laundry']['posts']), 'wage' => 500, 'since' => time()]);
$r = string_pull('trade', ['city' => 1, 'strength' => 2], 1);
$db->exec("UPDATE `v4_big_pulse` SET `at` = 0, `state` = 'even', `mood` = 0 WHERE `city` = 1");
big_pulse_take(1);
$db->exec('UPDATE `v4_big_pulse` SET `fed` = 0, `upto` = 0 WHERE `city` = 1');
$had = count(firm_get($F2)['st']['boost'] ?? []);
$db->transaction(fn () => big_feed(1));
check(big_pulses(true)[1]['state'] === 'slump' && count(firm_get($F2)['st']['boost'] ?? []) === $had && count(firm_get($F1)['st']['boost'] ?? []) > 0, 'a slump that was asked for passes over the company where a player works, and no other', [big_pulses(true)[1]['mood'], firm_get($F2)['st']['boost'] ?? null, firm_get($F1)['st']['boost'] ?? null]);
check($no('robbery', ['a' => $A, 'b' => $F2]), 'and nobody can be sent to rob it');
$db->exec('DELETE FROM `v4_firm_staff` WHERE `userid` = 1');
check(string_stop($r['id']) === null && string_stop($r['id']) !== null && $one("SELECT COUNT(*) FROM `stafflog` WHERE `action` LIKE 'Ended a string:%'") === 1, 'it can be ended early, once');
$same('after good times and bad');

echo "\n# a war\n";
$r = string_pull('war', ['a' => $A, 'b' => $B], 1);
$war = $one('SELECT `warID` FROM `gangwars` WHERE `warDECLARER` = ? AND `warDECLARED` = ?', [$A, $B]);
check($r['ok'] && $war > 0 && $one("SELECT COUNT(*) FROM `v4_wars` WHERE `state` = 'on'") === 1, 'two gangs of theirs are at war, by the rules of any war', $r);
check($no('war', ['a' => $C, 'b' => $D]), 'one at a time');
check($no('gang', ['a' => $A, 'strength' => 3]), 'a whole gang is not closed in the middle of a war, for the other to be paid for it');
$turn(time() + 700);
check(count(strings_on(true)) === 1, 'it goes on while the war does');
check(string_stop($r['id']) === null && $one('SELECT COUNT(*) FROM `gangwars`') === 0 && strings_on(true) === [], 'and is called off by a button, and nobody won');
$forget('war');
$r = string_pull('war', ['a' => $C, 'b' => $D], 1);
$war = $one('SELECT `warID` FROM `gangwars` LIMIT 1');
check($r['ok'] && isset(string_wars_theirs()[$war]), 'another', $r);
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 1', [$D]);
check(string_stop($r['id']) !== null && string_get($r['id'])['ended'] === 0 && string_war_end($war) !== null && $one('SELECT COUNT(*) FROM `gangwars`') === 1, 'one that a player has joined since is a player\'s war, and is not called off by its button or from a list');
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 1', [$F]);
check(string_war_end($war) === null, 'without them it can be');
$turn(time() + 700);
check(strings_on(true) === [], 'and the string sees that it is over');
$same('after two wars');

echo "\n# the top of a gang\n";
$boss = $one('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$A]);
$bar = string_bar('gang', ['a' => $A, 'strength' => 1]);
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 1', [$A]);                    // between the form and the button
check($bar === null && $no('gang', ['a' => $A, 'strength' => 1]) && $one('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$A]) === $boss, 'a gang that a player has gone into since the form was drawn is refused');
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 1', [$F]);
$r = string_pull('gang', ['a' => $A, 'strength' => 1], 1);
$new = $one('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$A]);
check($r['ok'] && $new > 0 && $new !== $boss && $one('SELECT `gang` FROM `users` WHERE `userid` = ?', [$new]) === $A, 'the president is gone and one of the others has the chair', [$r, $boss, $new]);
check($one('SELECT `jail` FROM `users` WHERE `userid` = ?', [$boss]) >= 180 && $one('SELECT `gang` FROM `users` WHERE `userid` = ?', [$boss]) === 0 && $one('SELECT `members` FROM `v4_resident_gangs` WHERE `gang` = ?', [$A]) === 7, 'they are in a cell and out of the gang, and it counts seven');
$turn(time() + 86500);
sway_give($ids[12], 70);                                 // the one with the most to say after the president, and a player is why
$behind($ids[12]);
$r = string_pull('gang', ['a' => $B, 'strength' => 2], 1);
check($one('SELECT `gang` FROM `users` WHERE `userid` = ?', [$ids[12]]) === $B && $one('SELECT `clout` FROM `v4_resident_sway` WHERE `userid` = ?', [$ids[12]]) === 70, 'one a player stands behind is left where they are');
$behind(0);
check($r['ok'] && $one('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$B]) === 5 && $one('SELECT COUNT(*) FROM `users` WHERE `gang` = ? AND `userid` = (SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?)', [$B, $B]) === 1, 'the president and two of the top three: five are left, and one of them leads', $r);
$turn(time() + 86500);
$r = string_pull('gang', ['a' => $E, 'strength' => 3], 1);
check($r['ok'] && $one('SELECT COUNT(*) FROM `gangs` WHERE `gangID` = ?', [$E]) === 0 && $one('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$E]) === 0 && $one('SELECT COUNT(*) FROM `v4_resident_gangs` WHERE `gang` = ?', [$E]) === 0, 'a whole gang: closed, and nobody is left in it', $r);
$turn(time() + 4 * 86400);
$story = string_story($r['id']);
check((bool)array_filter($story['moves'], fn (array $m): bool => str_contains($m[1], 'Elm Boys are no more')) && !$story['live'], 'and the two pictures say so', $story['moves']);
check($no('gang', ['a' => $B, 'strength' => 3]), 'and not another the next day');
$forget('gang');
$db->exec("INSERT INTO `v4_resident_gangs` (`gang`, `charter`, `city`, `made`) VALUES (99901, 'x1', 1, 1), (99902, 'x2', 1, 1)");
check($one('SELECT COUNT(*) FROM `v4_resident_gangs`') > MCC_STRING_GANGS && string_bar('gang', ['a' => $B, 'strength' => 3]) === null, 'later, while there are enough of them');
$db->exec('DELETE FROM `v4_resident_gangs` WHERE `gang` > 99900');
$same('after three gangs');

echo "\n# the Hall\n";
$gov = fn (int $head, string $party, string $kind = 'minority'): int => $db->insert('v4_hall_gov', ['week' => turf_week(), 'state' => 1, 'kind' => $kind, 'party' => $party, 'partners' => '', 'head' => $head, 'seats' => 1, 'outof' => 4, 'began' => time() - 9000, 'formed' => time() - 8000, 'next' => time() + 9999]);
$db->exec('UPDATE `v4_hall_gov` SET `state` = 2');
check($no('hall', []), 'without a government there is none to bring down');
$db->exec("UPDATE `v4_hall_terms` SET `party` = 'lamp' WHERE `city` = 3");
hall_state(true);
$g = $gov($kindDon, 'lamp');
check($no('hall', []) && $no('scandal', ['city' => 2]), 'one with a player in it stands, and nobody it rests on has a scandal');
$db->exec("UPDATE `v4_hall_terms` SET `party` = '' WHERE `city` = 3");
hall_state(true);
$r = string_pull('hall', [], 1);
check($r['ok'] && $one('SELECT `state` FROM `v4_hall_gov` WHERE `id` = ?', [$g]) === 2 && $one('SELECT COUNT(*) FROM `v4_hall_gov` WHERE `state` = 0 AND `week` = ?', [turf_week()]) === 1, 'one without falls, and the talks begin again', $r);
check($one('SELECT `ousted` FROM `v4_hall_terms` WHERE `city` = 2 AND `week` = ?', [turf_week()]) === 0, 'the Dons keep their cities');
$turn(time() + 4 * 86400);
$db->exec("UPDATE `v4_hall_gov` SET `state` = 2 WHERE `state` = 0");
$don(1, $fourth, 'rate');
$r = string_pull('scandal', ['city' => 1], 1);
check($r['ok'] && $one('SELECT `ousted` FROM `v4_hall_terms` WHERE `city` = 1 AND `week` = ?', [turf_week()]) > 0 && (hall_state(true)[1]['don'] ?? 1) === 0, 'a Don who is a resident is out until Monday', $r);
$turn(time() + 2 * 86400);
$don(1, $wetDon, 'rate');
$same('after the Hall');

echo "\n# a robbery, and the police\n";
$forget('robbery');
$own = big_job_put('till', 1, string_gang($C), $F2, 'Wren Laundry', $ids[161], time() + 9 * 86400);
check($no('robbery', ['a' => $A, 'b' => $F2]) && !isset(strings_menu()['gangs'][$C]['not']['robbery']) && !isset(strings_menu()['firms'][$F2]), 'nobody is sent to a till that somebody has plans for');
$r = string_pull('robbery', ['a' => $C, 'b' => $F1], 1);
check($r['ok'] && $one("SELECT COUNT(*) FROM `v4_big_jobs` WHERE `state` = 'plan' AND `gang` = ?", [$C]) === 2, 'but a gang with something on already has time for one more', $r);
$db->exec("UPDATE `v4_big_jobs` SET `state` = 'off' WHERE `id` = ?", [$own]);
$job = $one("SELECT `id` FROM `v4_big_jobs` WHERE `state` = 'plan'");
check($r['ok'] && $job > 0 && $one('SELECT `target` FROM `v4_big_jobs` WHERE `id` = ?', [$job]) === $F1, 'one of their gangs plans it', $r);
$db->insert('v4_firm_staff', ['firm' => $F1, 'userid' => 1, 'post' => array_key_first(MCC_FIRMS['garage']['posts']), 'wage' => 500, 'since' => time()]);
$till = firm_get($F1)['till'];
$db->transaction(fn () => big_job_end($job, [100, 1]));
check($db->value('SELECT `state` FROM `v4_big_jobs` WHERE `id` = ?', [$job]) === 'off' && firm_get($F1)['till'] === $till, 'and drops it when a player has taken a post there since');
$db->exec('DELETE FROM `v4_firm_staff` WHERE `userid` = 1');
$turn($one("SELECT `due` FROM `v4_big_jobs` WHERE `id` = ?", [$job]) + 3600);
$turn(time() + 3 * 86400);
check(strings_on(true) === [], 'after which it is over');
$r = string_pull('robbery', ['a' => $C, 'b' => $F1], 1);
$job = $one("SELECT `id` FROM `v4_big_jobs` WHERE `state` = 'plan'");
$db->transaction(fn () => big_job_end($job, [100, 1]));
check($db->value('SELECT `state` FROM `v4_big_jobs` WHERE `id` = ?', [$job]) === 'won' && firm_get($F1)['till'] < $till, 'with nobody but residents there it goes as robberies go');
$turn(time() + 3 * 86400);
$turn(time() + 4 * 86400);
$db->exec("INSERT IGNORE INTO `v4_big_covers` (`firm`, `gang`, `city`, `rate`, `since`, `next`) VALUES (?, ?, 1, 5, 1, 4000000000), (?, ?, 1, 5, 1, 4000000000)", [$F1, $B, $F2, $F]);
$db->exec('UPDATE `v4_big_covers` SET `fear` = 60');
$v = $one('SELECT `gangMONEY` FROM `gangs` WHERE `gangID` = ?', [$F]);
$r = string_pull('crack', ['city' => 1], 1);
$fear = array_column($db->all('SELECT `gang`, `fear` FROM `v4_big_covers`'), 'fear', 'gang');
$facts = json_encode(string_shown(string_get($r['id']))['facts']);
check((int)$fear[$F] === 60 && (int)$fear[$B] === 30, 'the companies are less afraid of the gang they went to, and as much as before of the one with a player in it', $fear);
check(str_contains($facts, 'Birch Boys ($') && str_contains($facts, 'In a cell for it') && !str_contains($facts, 'Nobody'), 'the page says who was fined, how much, and who is explaining it', $facts);
check($r['ok'] && big_cracked(1) && $one('SELECT `gangMONEY` FROM `gangs` WHERE `gangID` = ?', [$F]) === $v, 'the police go round, and not to the gang with a player in it', $r);
$db->transaction(fn () => big_cover_day($F1, 1));
$db->transaction(fn () => big_cover_day($F2, 1));
check($one('SELECT COUNT(*) FROM `v4_big_covers` WHERE `firm` = ?', [$F1]) === 0 && $one('SELECT `paid` FROM `v4_big_covers` WHERE `firm` = ?', [$F2]) > 0, 'with a policeman in the doorway one company stops paying, and the one that pays the gang with a player in it does not');
check(string_stop($r['id']) === null && !big_cracked(1), 'and can be sent home');
$db->exec('DELETE FROM `v4_big_covers`');
$same('after thieves and policemen');

echo "\n# something going round\n";
$db->exec("UPDATE `users` SET `hospital` = 0, `jail` = 0 WHERE `user_level` = 0");
$busyboss = $one('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$C]);
$db->exec('UPDATE `v4_firm_staff` SET `userid` = ? WHERE `firm` = ?', [$busyboss, $mine['id']]);
check($no('gang', ['a' => $C, 'strength' => 1]), 'a president on a player\'s payroll is not taken from the till they mind');
$db->exec('UPDATE `v4_firm_staff` SET `userid` = ? WHERE `firm` = ?', [$ids[48], $mine['id']]);
$r = string_pull('sick', ['city' => 1, 'strength' => 3], 1);
$sid = $r['id'] ?? 0;
$began = $one('SELECT `began` FROM `v4_strings` WHERE `id` = ?', [$sid]);
$first = $one('SELECT COUNT(*) FROM `v4_string_sick` WHERE `string` = ?', [$sid]);
check($r['ok'] && $first >= 3, 'three or more have it and do not know', [$r, $first]);
check($no('flood', ['city' => 2]) && $no('sick', ['city' => 2, 'strength' => 1]), 'no flood on top of it, and no second one');
$gone = $beds = $over = $left = 0;
$live = count($ids);
for ($h = 0; $h <= 24 * 11 && strings_on(true); $h++) {
    for ($q = 0; $q < 6; $q++) {
        $turn($began + 3600 * $h + 600 * $q + 60);
    }
    $db->exec('UPDATE `users` SET `hospital` = GREATEST(0, CAST(`hospital` AS SIGNED) - 60) WHERE `user_level` = 0');
    foreach ($db->all('SELECT `s`.`city`, SUM(`s`.`state` < 2) AS `n`, (SELECT COUNT(*) FROM `users` AS `u` WHERE `u`.`location` = `s`.`city` AND `u`.`user_level` = 0) AS `folk` FROM `v4_string_sick` AS `s` WHERE `s`.`string` = ? GROUP BY `s`.`city`', [$sid]) as $c) {
        $over += (int)$c['n'] > max(4, intdiv((int)$c['folk'] * 15, 100)) + 1 ? 1 : 0;
    }
    $beds = max($beds, $one('SELECT COUNT(*) FROM `v4_string_sick` WHERE `string` = ? AND `state` = 1', [$sid]));
    if ($h === 30) {
        $gone = $one('SELECT `s`.`userid` FROM `v4_string_sick` AS `s` WHERE `s`.`string` = ? AND `s`.`state` < 2 AND `s`.`userid` NOT IN (SELECT `gangPRESIDENT` FROM `gangs`) AND `s`.`userid` NOT IN (SELECT `owner` FROM `v4_firms` WHERE `owner` IS NOT NULL) AND `s`.`userid` NOT IN (?, ?, ?, ?, ?) LIMIT 1', [$sid, $kindDon, $hardDon, $wetDon, $fourth, $ids[48]]);
        if ($gone > 0) {
            resident_depart($gone);
            $live--;
            $left += $one('SELECT COUNT(*) FROM `v4_string_sick` WHERE `userid` = ?', [$gone]);
        }
    }
}
$caught = $one('SELECT COUNT(*) FROM `v4_string_sick` WHERE `string` = ?', [$sid]);
$s = string_get($sid);
echo "      {$first} had it first, {$caught} caught it, {$beds} in bed at once, over after " . round($h / 24, 1) . " days\n";
check($caught > 3 * $first, 'it spreads', [$first, $caught]);
check($over === 0, 'and never has more of a city than it may', $over);
check($s['ended'] > 0 && $h <= 24 * 10 + 2 && $one('SELECT COUNT(*) FROM `v4_string_sick` WHERE `string` = ? AND `state` < 2', [$sid]) === 0, 'it is over by itself, and nobody is down as having it', [$s['ended'], $h]);
check($one('SELECT COUNT(*) FROM `v4_string_sick` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `u`.`user_level` <> 0') === 0, 'no player ever had it');
check($one('SELECT COUNT(*) FROM `v4_string_sick` WHERE `userid` = ?', [$ids[48]]) === 0 && string_free([$ids[48], $ids[49]]) === [$ids[49] => 0], 'nor anybody a player pays');
check($one('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1') === $live && $gone > 0 && $left === 0, 'nobody died of it, and one who left the city in the middle took it with them', [$gone, $left]);
check((firm_get((int)$mine['id'])['st']['boost'] ?? []) === [], 'a player\'s company had the days it would have had');
check(string_reasons(1) === [], 'and trade has forgotten it');
$db->exec("UPDATE `users` SET `hospital` = 0 WHERE `user_level` = 0");
$db->exec("UPDATE `v4_firms` SET `st` = '{}' WHERE `npc` = 1");
$forget('sick');
// a small town, a cold, and nobody unlucky enough to catch it of the first three: it goes on all the same. A cousin elsewhere may have it as well, now and then
$r = string_pull('sick', ['city' => 1, 'strength' => 1], 1);
$db->exec('UPDATE `v4_string_sick` SET `state` = 1, `until` = ? WHERE `string` = ?', [time() + 86400, $r['id']]);
$s = string_get($r['id']);
$had = [0, $one('SELECT COUNT(*) FROM `v4_string_sick` WHERE `string` = ? AND `city` = 1', [$r['id']]), 0];
string_sick_town($s, ['rate' => 0.0] + MCC_SICK[1], 1, [1 => $had], 0.2, $s['began'] + 600);
$now_have = $one('SELECT COUNT(*) FROM `v4_string_sick` WHERE `string` = ? AND `city` = 1', [$r['id']]);
string_sick_town($s, ['rate' => 0.0] + MCC_SICK[1], 1, [1 => [0, 1, 4 * $had[1]]], 0.2, $s['began'] + 1200);
check($now_have === $had[1] + 1 && $one('SELECT COUNT(*) FROM `v4_string_sick` WHERE `string` = ? AND `city` = 1', [$r['id']]) === $now_have, 'it does not die with the first few, and after that it is on its own', [$had, $now_have]);
string_close($r["id"], "over");
$db->exec("UPDATE `users` SET `hospital` = 0 WHERE `user_level` = 0");
$forget('sick');
$r = string_pull('sick', ['city' => 1, 'strength' => 1], 1);
$began = $one('SELECT `began` FROM `v4_strings` WHERE `id` = ?', [$r['id']]);
$s = string_get($r['id']);
$s['st']['part'][9] = 8;                                 // a city where the last of them has just got up
string_keep($s);
$sad = count(string_reasons(9));
$turn($began + 6900);
$turn($began + 7000);
check($sad === 1 && string_reasons(9) === [] && !isset(string_get($r['id'])['st']['part'][9]), 'a city where nobody has it any more is not held to have it');
$in = $one('SELECT COUNT(*) FROM `v4_string_sick` WHERE `string` = ? AND `state` = 1', [$r['id']]);
$db->exec('UPDATE `users` SET `hospital` = 200 WHERE `hospital` > 0 AND `user_level` = 0');
check($in > 0 && string_stop($r['id']) === null && $one('SELECT COALESCE(MAX(`hospital`), 0) FROM `users` WHERE `user_level` = 0') === 30, 'the cure has everybody up in half an hour', $in);
check(string_stop($r['id']) !== null, 'once');
$turn(time() + 7200);
check(strings_on(true) === [], 'and then it is over');
$forget('sick');
$same('after a fever and a cold');

echo "\n# a city under water\n";
$db->exec("UPDATE `users` SET `hospital` = 0, `jail` = 0, `location` = (SELECT `home` FROM `v4_residents` AS `r` WHERE `r`.`userid` = `users`.`userid`) WHERE `user_level` = 0 AND {$theirs}");
foreach (array_slice($ids, 50, 110) as $i => $id) {     // most of them scare easily, some have a temper, and three cities are all that will do for them
    $id === $wetDon || $temper($id, $i < 70 ? 'nervy' : ($i % 2 ? 'hot' : 'proud'));
}
$db->exec('UPDATE `users` SET `level` = 16 WHERE `level` > 16 AND `gang` = 0 AND `user_level` = 0 AND `userid` IN (SELECT `userid` FROM `v4_residents` WHERE `home` IN (1, 4))');
$db->exec('UPDATE `users` SET `level` = 18 WHERE `user_level` = 0 AND `userid` IN (SELECT `userid` FROM `v4_residents` WHERE `home` = 4)');
sway_give($hardDon, 50);
$db->exec('UPDATE `v4_resident_gangs` SET `near` = 16 WHERE `gang` = ?', [$C]);       // who would have people like them
$folk = array_map('intval', array_column($db->all('SELECT `userid`, `home` FROM `v4_residents` ORDER BY `userid`'), 'home', 'userid'));
$plan = string_plan('flood', ['city' => 1]);
check($plan['why'] === null && count($plan['lines']) === 3, 'the second look says what it would come to', $plan);
$db->insert('v4_firm_staff', ['firm' => $F3, 'userid' => 1, 'post' => array_key_first(MCC_FIRMS['press']['posts']), 'wage' => 500, 'since' => time()]);
foreach (array_slice($ids, 50, 8) as $id) {             // who work with a player, and would be among the first to go
    $db->insert('v4_firm_staff', ['firm' => $F3, 'userid' => $id, 'post' => array_key_first(MCC_FIRMS['press']['posts']), 'wage' => 500, 'since' => time()]);
}
$r = string_pull('flood', ['city' => 1], 1);
$fid = $r['id'] ?? 0;
$began = $one('SELECT `began` FROM `v4_strings` WHERE `id` = ?', [$fid]);
$left = $one('SELECT COUNT(*) FROM `v4_string_people` WHERE `string` = ?', [$fid]);
check($r['ok'] && $left > 20 && $left <= 1200 && $left < 0.8 * count(array_filter($folk, fn (int $c): bool => $c === 1)), 'some of them pack and not all', [$r, $left]);
check($one('SELECT COUNT(*) FROM `v4_string_people` WHERE `userid` IN (?, ?)', [$wetDon, $ids[48]]) === 0, 'the Don stays, and so does the one a player pays');
check($one('SELECT COUNT(*) FROM `v4_string_people` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` LEFT JOIN `v4_firm_staff` AS `s` ON `s`.`userid` = `p`.`userid` WHERE `u`.`gang` = ? OR `s`.`firm` = ?', [$F, $F3]) === 0, 'nobody is taken from beside a player, in a gang or at work');
$kept = $one('SELECT `userid` FROM `v4_string_people` WHERE `string` = ? AND `next` > ? ORDER BY `next` DESC LIMIT 1', [$fid, $began + 7200]);
$db->insert('v4_lodgings', ['deed' => 999001, 'owner' => 2, 'since' => time(), 'resident' => $kept]);       // packed, and then a player let them a room
check(count(string_gates($fid)) === count(hall_state()) - 1, 'every other city will be asked');
check(array_column(string_reasons(1), 1) === [-30], 'the shops stand in the water');
check($no('sick', ['city' => 2, 'strength' => 1]), 'and nobody is given a cold on top of it');
$turn($began + 1500);
$g = string_gates($fid);
check($g[2]['answer'] === 'open' && $g[4]['answer'] === 'guard', 'a kind Don of the Low Lamp opens the gates; a hot one of the Locked Gate puts guards on the wall', array_map(fn (array $x): array => [$x['answer'], $x['score'], $x['why']], $g));
check($g[3]['answer'] === 'quota' && $g[3]['player'] === 1, 'the city of a player takes in a fair share without asking them');
check((bool)$g[2]['said'] && json_decode($g[2]['why'], true) !== null && count(json_decode($g[4]['why'], true)) >= 3, 'and each has its reasons');
check(string_gate_for(4, 3) !== null && string_gate_for(4, 2) === null && string_gate_player(4, 2, 'in') !== null && string_gate_player(2, 3, 'in') !== null && string_gate_player(4, 3, 'guard') !== null, 'nobody speaks for a city that is not theirs, and a player cannot have anybody shot at');
check(string_gate_player(4, 3, 'shut') === null && string_gates($fid)[3]['answer'] === 'shut' && string_gate_player(4, 3, 'in') !== null, 'a player who is Don may say something, once an hour');
$then = time() - 3700;                                   // over an hour ago, and the gate has been looked at since
$db->exec('UPDATE `v4_string_gates` SET `asked` = ? WHERE `string` = ? AND `city` = 3', [$then, $fid]);
$turn($began + 1700);
check((string_get($fid)['st']['ans'][3] ?? '') === 'shut' && array_column(string_reasons(3), 1) === [-6], 'the shops there hear of it at the next look', string_get($fid)['st']['ans']);
$db->exec('UPDATE `v4_string_gates` SET `next` = 1 WHERE `string` = ? AND `city` = 3', [$fid]);
$turn($began + 1750);
check(string_gates($fid)[3]['asked'] === $then && string_gates($fid)[3]['next'] > 1 && string_gate_player(4, 3, 'half') === null, 'and something else an hour later, however often the clock has been by');
$bad = $broke = 0;
$sleep = [];
for ($q = 3; $q < 6 * 31; $q++) {
    $turn($began + 600 * $q);
    if ($q % 6 === 0) {
        $db->exec('UPDATE `users` SET `hospital` = GREATEST(0, CAST(`hospital` AS SIGNED) - 60), `jail` = GREATEST(0, CAST(`jail` AS SIGNED) - 60), `energy` = `maxenergy`, `hp` = `maxhp` WHERE `user_level` = 0');
        foreach (string_gates($fid) as $x) {
            $bad += $x['let'] > 2 * $x['cap'] || $x['hurt'] + $x['jailed'] > MCC_FLOOD_HURT ? 1 : 0;
        }
    }
    if ($q === 60) {
        for ($i = 0; $i < 40; $i++) {                    // a busy week in the rest of the city
            power_note('firm', 'opened', "Somebody opened a shop, number {$i}.", ['weight' => 3]);
        }
        $boost = array_column(firm_get($F1)['st']['boost'] ?? [], 0);
        $who = $one('SELECT `userid` FROM `v4_string_people` WHERE `string` = ? AND `state` = 1 AND `userid` NOT IN (SELECT `gangPRESIDENT` FROM `gangs`) AND `userid` NOT IN (SELECT `owner` FROM `v4_firms` WHERE `owner` IS NOT NULL) LIMIT 1', [$fid]);
        if ($who > 0) {                                  // one of them leaves for good, from a city that let them in
            resident_depart($who);
            $live--;
        }
    }
}
$g = string_gates($fid);
$moved = $db->all('SELECT `p`.`userid`, `p`.`state`, `p`.`to_city`, `r`.`home`, `u`.`location`, `u`.`level` FROM `v4_string_people` AS `p` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `p`.`userid` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` WHERE `p`.`string` = ? AND `p`.`state` IN (1, 2)', [$fid]);
$sum = function (string $k) use (&$g): int {
    return array_sum(array_column($g, $k));
};
echo "      {$left} left: " . $sum('let') . ' let in, ' . $sum('smuggled') . ' by the back way, ' . $sum('turned') . ' times sent away, ' . $sum('hurt') . ' hurt, ' . $sum('jailed') . ' in a cell, ' . $sum('climbed') . " over the wall\n";
echo '      ' . implode(', ', array_map(fn (array $x): string => city_name($x['city']) . " {$x['answer']} {$x['let']}/{$x['turned']}", $g)) . "\n";
check(count($moved) > 10 && $g[2]['let'] > 0, 'the gates that are open are used', count($moved));
check(!array_filter($moved, fn (array $m): bool => $m['home'] !== $m['to_city'] || $m['location'] !== $m['to_city']), 'whoever is let in lives there and is there', array_slice($moved, 0, 4));
check(!array_filter($moved, fn (array $m): bool => (int)$m['level'] < hall_state()[(int)$m['to_city']]['min_level']), 'nobody is in a city above their level');
check($one('SELECT `state` FROM `v4_string_people` WHERE `userid` = ?', [$kept]) === 5 && $one('SELECT `home` FROM `v4_residents` WHERE `userid` = ?', [$kept]) === 1 && $one('SELECT `location` FROM `users` WHERE `userid` = ?', [$kept]) === 1, 'one who has had a player for a landlord since they packed stays');
check($sum('worked') > 0 && $one('SELECT COUNT(*) FROM `v4_firm_staff` AS `s` INNER JOIN `v4_string_people` AS `p` ON `p`.`userid` = `s`.`userid` AND `p`.`state` IN (1, 2) WHERE `s`.`firm` = ?', [$F4]) > 0, 'some have found work where they are', $sum('worked'));
check($sum('joined') > 0 && $one('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$C]) > 8, 'and some a gang', $sum('joined'));
check($one('SELECT COUNT(*) FROM `v4_firm_staff` WHERE `firm` = ?', [$F3]) === 9, 'and the player still has the people they work with');
check($bad === 0, 'no city takes more than it can, and no more than twenty-five are hurt at a gate', $bad);
check($sum('turned') > 0 && $sum('hurt') + $sum('jailed') > 0, 'some are sent away, and some climb and are sorry', [$sum('turned'), $sum('hurt'), $sum('jailed')]);
check(in_array(-70, $boost, true) || in_array(-35, $boost, true), 'their companies in the wet city stand still', $boost);
check((firm_get((int)$mine['id'])['st']['boost'] ?? []) === [], 'and a player\'s does not');
check($one('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1') === $live, 'nobody is lost');
check(string_votes($hardDon, $began)['kind'] < 0 && string_votes($kindDon, $began)['kind'] > 0 && string_votes(4, $began) === [], 'voters remember what their Don said, unless the Don is a player');
$lines = $one("SELECT COUNT(*) FROM `v4_power_log` WHERE `id` > ? AND `kind` IN ('flood', 'gate')", [string_get($fid)['log_from']]);
check($lines >= 5 && $lines <= 30 && !preg_match('/\bstaff\b|administrator/i', implode(' ', array_column($db->all("SELECT `line` FROM `v4_power_log` WHERE `kind` IN ('flood', 'gate', 'sick', 'taken', 'war', 'fell') UNION ALL SELECT `text` FROM `v4_resident_news` WHERE `kind` = 'power'"), 'line'))), 'the record has it, in so many lines and no more, and does not say who asked for it', $lines);
check($one("SELECT COUNT(*) FROM `v4_power_log` WHERE `line` LIKE '%{%'") === 0 && $one('SELECT COUNT(*) FROM `v4_resident_news` WHERE `text` LIKE \'%{%\'') === 0, 'every name is put in');
$n = string_flood_shown(string_get($fid));
check($n['facts'][0] === ['Had to leave', $left - 1] && count(string_shown(string_get($fid))['facts']) > 10 && array_sum($n['people']) === $left - 1 && count($n['gates']) === count($g), 'the staff page can see where everybody is', $n['people']);
$same('while the water is up');
$clout = fn (int $id): int => $one('SELECT `clout` FROM `v4_resident_sway` WHERE `userid` = ?', [$id]);
[$k0, $h0] = [$clout($kindDon), $clout($hardDon)];
// the game stands still for five days, and is started again
$late = $began + 6 * 86400;
$turn($late);
$s = string_get($fid);
check($s['phase'] === 'home' && $s['ends'] > $late, 'after days of nothing it goes on from where it ought to be, and everybody still has a day to decide', [$s['phase'], $s['ends'] - $late]);
check($clout($kindDon) > $k0 && $clout($hardDon) < $h0, 'the Dons have what they had coming', [$k0, $clout($kindDon), $h0, $clout($hardDon)]);
$turn($late + 7200);
$open = $one('SELECT COUNT(*) FROM `v4_string_people` WHERE `string` = ? AND `state` IN (1, 2)', [$fid]);
[$ends, $back] = [string_get($fid)['ends'], array_sum(array_column(string_gates($fid), 'back'))];
$db->exec('UPDATE `v4_string_people` SET `next` = ? WHERE `string` = ? AND `state` IN (1, 2) ORDER BY `userid` LIMIT 2', [$late + 5 * 86400 + 7200, $fid]);
$late += 5 * 86400;                                      // and stands still again, in the middle of the day they had for it
$turn($late);
check($open > 5 && strings_on(true) !== [] && string_get($fid)['ends'] >= $ends + 4 * 86400 && array_sum(array_column(string_gates($fid), 'back')) > $back, 'if it stops while they are deciding, the day goes on where it left off and they still decide', [$open, string_get($fid)['ends'] - $ends]);
for ($q = 1; $q <= 150 && strings_on(true); $q++) {
    $turn($late + 600 * $q);
    $q % 6 === 0 && $db->exec('UPDATE `users` SET `hospital` = GREATEST(0, CAST(`hospital` AS SIGNED) - 60), `jail` = GREATEST(0, CAST(`jail` AS SIGNED) - 60) WHERE `user_level` = 0');
}
$g = string_gates($fid);
$s = string_get($fid);
echo '      ' . $sum('back') . ' went home, ' . $sum('stayed') . " stayed\n";
check($s['ended'] > 0 && $one('SELECT COUNT(*) FROM `v4_string_people` WHERE `string` = ? AND `state` < 5', [$fid]) === 0, 'then it is over, and nobody is between two cities', $db->all('SELECT `state`, COUNT(*) AS `n` FROM `v4_string_people` WHERE `string` = ? GROUP BY `state`', [$fid]));
$n = string_shown($s)['people'];
check($n[7] > 0 && $n[5] <= $sum('back') + 2 && $n[6] === $sum('stayed'), 'whoever never got in is not down as home again', [$n, $sum('back'), $sum('stayed')]);
check($sum('back') > 0 && $sum('stayed') > 0 && $sum('back') + $sum('stayed') <= $sum('let') + $sum('smuggled') + $sum('climbed'), 'most go home and some stay', [$sum('back'), $sum('stayed')]);
$home = array_map('intval', array_column($db->all('SELECT `userid`, `home` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'home', 'userid'));
$other = array_filter(array_diff_assoc($home, $folk), fn (int $c, int $id): bool => $one('SELECT `state` FROM `v4_string_people` WHERE `string` = ? AND `userid` = ?', [$fid, $id]) !== 6, ARRAY_FILTER_USE_BOTH);
check(!$other, 'everybody who did not stay lives where they lived', $other);
check(string_reasons(1) === [] && string_reasons(2) === [] && !string_spares(1, $F1), 'and nothing of it is left on trade');
$story = string_story($fid);
$own = array_values(array_filter($story['lines'], fn (array $l): bool => in_array($l['kind'], ['flood', 'gate'], true)));
check(count($story['lines']) >= 5 && !$story['live'] && $story['was']['cities'][1]['folk'] > 0, 'the story is kept', count($story['lines']));
check(count($own) === min(30, $one("SELECT COUNT(*) FROM `v4_power_log` WHERE `id` > ? AND `kind` IN ('flood', 'gate')", [$s['log_from']])) && count($story['lines']) > count($own), 'its own lines are all there, whatever else the city was busy with, and the rest after', count($own));
check(end($own)['line'] === $db->value("SELECT `line` FROM `v4_power_log` WHERE `kind` = 'flood' ORDER BY `id` DESC LIMIT 1") && str_contains(end($own)['line'], number_format($sum('stayed'))), 'to the very last of them', end($own));
check($story['moves'][0][0] === 'city' && str_contains($story['moves'][0][1], 'live in ' . city_name(1)), 'and what moved begins with how many live in the city it was about', $story['moves'][0]);
[$p, $q] = [$story['was'], $story['now']];
for ($i = 1; $i <= 40; $i++) {                           // a week in which everything moved
    $p['gangs'][90000 + $i] = $q['gangs'][90000 + $i] = ['name' => "Gang {$i}", 'members' => 5, 'respect' => 100, 'money' => 0, 'city' => 1, 'boss' => 1, 'boss_name' => 'x'];
    $q['gangs'][90000 + $i]['members'] = 15;
}
$q['cities'][1] = $p['cities'][1];
$q['cities'][5]['folk'] = $p['cities'][5]['folk'] + 500;
$q['cities'][5]['name'] = 'Elsewhere';
$q['sums']['money'] = $p['sums']['money'] + 5;
$moves = string_moves($p, $q, 1, [90040]);
$html = strings_moves_html(['moves' => $moves, 'live' => false]);
$at = fn (string $x): int => (int)array_key_first(array_filter($moves, fn (array $m): bool => str_contains($m[1], $x)));
check(count($moves) > 40 && str_starts_with($moves[0][1], 'As many residents live in') && str_contains($moves[1][1], 'Gang 40 ') && $at('on them and in the bank') < $at('Gang 1 ') && $at('Elsewhere') > $at('Gang 39 '), 'its own city and gang first, even when nothing changed, and the other cities last', array_slice($moves, 0, 4));
check(substr_count($html, '<li>') === count($moves) && str_contains($html, count($moves) - MCC_STRING_FIRST . ' more'), 'and nothing is left out without a word');
$db->exec('DELETE FROM `v4_lodgings` WHERE `deed` = 999001');
$db->exec('DELETE FROM `v4_firm_staff` WHERE `firm` = ?', [$F3]);
$same('after the flood');

echo "\n# another one: a price, a way round, and letting the water out\n";
$don(2, $kindDon, 'door');                               // the Back Door has a price, and a sly Don knows what it is
$temper($kindDon, 'sly');
$don(4, $hardDon, 'bell');
$temper($hardDon, 'cold');
$db->exec("UPDATE `v4_residents` SET `temper` = 'sly' WHERE `home` = 1");
$db->exec('UPDATE `v4_resident_gangs` SET `city` = 4 WHERE `gang` = ?', [$D]);
$fund = $one('SELECT COALESCE(SUM(`balance`), 0) FROM `v4_hall_fund` WHERE `city` = 2');
$db->exec('INSERT IGNORE INTO `v4_hall_fund` (`city`) VALUES (2)');
$purse = fn (): int => $one('SELECT `g`.`gangMONEY` + `x`.`kitty` FROM `gangs` AS `g` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `g`.`gangID` WHERE `g`.`gangID` = ?', [$D]);
$had = $purse();
$forget('flood');
$db->exec("UPDATE `users` SET `hospital` = 0, `jail` = 0 WHERE `user_level` = 0");
$r = string_pull('flood', ['city' => 1], 1);
$began = $one('SELECT `began` FROM `v4_strings` WHERE `id` = ?', [$r['id']]);
for ($q = 1; $q <= 6 * 12; $q++) {
    $turn($began + 600 * $q);
    $q === 2 && string_gate_player(4, 3, 'shut');
}
$g = string_gates($r['id']);
check(json_decode($g[2]['past'], true)[0][1] === 'toll' && $g[2]['fees'] > 0 && $one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = 2') === $fund + $g[2]['fees'], 'a toll is paid at the gate and is in the Hall, to the dollar', [$g[2], $fund]);
check(json_decode($g[4]['past'], true)[0][1] === 'shut' && $g[4]['smuggled'] > 0 && $purse() === $had + $g[4]['money'], 'a gang that knows a way round a shut gate has been paid for it, to the dollar', [$g[4], $had, $purse()]);
check($r['ok'] && $one('SELECT COUNT(*) FROM `v4_string_people` WHERE `string` = ? AND `state` = 1', [$r['id']]) > 0 && string_stop($r['id']) === null, 'a button ends it', $r);
$turn(time() + 60);
check($one("SELECT COUNT(*) FROM `v4_resident_gangs` WHERE `foe_why` = 'gate' AND `foe` IN (?, ?) AND `city` = 1 AND `gang` <> ?", [$C, $D, $F]) > 0 && $one("SELECT COUNT(*) FROM `v4_power_log` WHERE `field` = 'gang' AND `kind` = 'gate' AND (`line` LIKE '%list%' OR `line` LIKE '%forgotten%') AND `id` > ?", [string_get($fid)['log_from']]) >= 1, 'a gang of the wet city has not forgotten who stood on the wall', $db->all('SELECT `gang`, `city`, `foe`, `foe_why` FROM `v4_resident_gangs`'));
check(string_get($r['id'])['phase'] === 'home', 'and people are asked about home at once', string_get($r['id'])['phase']);
$turn(time() + 30 * 86400);
check($one("SELECT COUNT(*) FROM `v4_resident_gangs` WHERE `foe_why` = 'gate' AND `gang` = ?", [$F]) === 0, 'a gang with a player in it has no grudge put in its mouth');
check(strings_on(true) === [] && $one('SELECT COUNT(*) FROM `v4_strings` WHERE `ended` = 0 OR `slot` IS NOT NULL') === 0, 'a month later nothing is on');

echo "\n# a small city under water\n";
$forget('flood');
$db->exec("UPDATE `users` SET `hospital` = 0, `jail` = 0 WHERE `user_level` = 0");
$db->exec('UPDATE `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` SET `r`.`home` = 4, `u`.`location` = 4, `u`.`level` = 18, `r`.`temper` = IF(`r`.`userid` % 3 = 0, \'proud\', \'nervy\') WHERE `r`.`userid` IN (' . implode(',', array_slice($ids, 110, 45)) . ')');
$don(2, $kindDon, 'gate', 'curfew');
$temper($kindDon, 'hot');
$r = string_pull('flood', ['city' => 4], 1);
$began = $one('SELECT `began` FROM `v4_strings` WHERE `id` = ?', [$r['id']]);
$small = $one('SELECT COUNT(*) FROM `v4_string_people` WHERE `string` = ?', [$r['id']]);
$wait = 0;
for ($q = 1; $q <= 6 * 26; $q++) {
    $turn($began + 600 * $q);
    $wait = max($wait, string_flood_people($r['id'])[3]);
}
$g = string_gates($r['id']);
echo "      {$small} left: " . $sum('let') . ' let in, ' . $sum('smuggled') . ' by the back way, ' . $sum('turned') . ' times sent away, ' . $sum('hurt') . ' hurt, ' . $sum('jailed') . " in a cell, {$wait} on the embankment\n";
check($small > 15 && $sum('let') > 0 && $sum('turned') > 5 && $wait > 0, 'there is not room for everybody from a small city either', [$small, $sum('let'), $sum('turned'), $wait]);
check($sum('hurt') + $sum('jailed') + $sum('climbed') > 0, 'and some of them climb');
$db->exec('UPDATE `users` SET `hospital` = 0, `jail` = 0 WHERE `user_level` = 0');
for ($q = 48; $q <= 76 && strings_on(true); $q++) {
    $turn($began + 3600 * $q);
}
check(strings_on(true) === [] && $q <= 74, 'and it is over in its own time');
$same('after a small one');

echo "\n# who has the money\n";
for ($p = 0; $p < 20 && !string_eco_part(490000, $p); $p++);
[$hour, $rows] = string_eco_at();
$sum0 = $one('SELECT SUM(`money` + GREATEST(`bankmoney`, 0) + GREATEST(`cybermoney`, 0)) FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` WHERE `r`.`state` = 1');
check($hour === 490000 && $rows[0]['folk'] === $live && $rows[0]['res_money'] === $sum0 && $rows[0]['firms'] === 4 && $rows[1]['ply_tills'] === 900000 - (900000 - $one('SELECT `till` FROM `v4_firms` WHERE `id` = ?', [$mine['id']])), 'an hour is counted in parts and comes to the whole', [$rows[0], $sum0]);
string_eco_part(490001, 0);
check(string_eco_at()[0] === 490000, 'one that is not finished is not shown');
$q0 = $db->num_queries;
$eco = strings_eco();
strings_menu();
strings_live();
strings_past();
string_wars_theirs();
string_eco_line('res_money');
check($db->num_queries - $q0 <= 22, 'all the page needs is no more than 22 questions', $db->num_queries - $q0);
check(count($eco['cities']) === count(hall_state()) && isset($eco['tiles']['res_money']), 'and there is something for every city');
string_tidy(time() + 90 * 86400);
check($one('SELECT COUNT(*) FROM `v4_string_people`') === 0 && $one('SELECT COUNT(*) FROM `v4_string_sick`') === 0, 'what is old goes, of every string and not of the last few');
check(array_sum(string_shown(string_get($fid))['people']) > 10 && count(string_gates($fid)) > 5, 'and what it came to is still known');
string_tidy(time() + 400 * 86400);
check($one('SELECT COUNT(*) FROM `v4_string_gates`') === 0 && string_story($fid) !== null, 'the gates go after a year, and the story stays');

echo "\n# to end with\n";
$log = trim((string)file_get_contents($errors));
unlink($errors);
check($log === '', 'nothing went wrong on the way that only the log knows of', $log);
$same('after all of it');
check($one('SELECT COUNT(*) FROM `users` WHERE `money` < 0') === 0 && $one('SELECT COUNT(*) FROM `gangs` WHERE `gangMONEY` < 0') === 0 && $one('SELECT COUNT(*) FROM `v4_firms` WHERE `till` < 0') === 0, 'and nothing is below nothing');

echo "\n# by the clock\n";
$forget('trade');
$r = string_pull('trade', ['city' => 1, 'strength' => 1], 1);
$db->exec('UPDATE `v4_strings` SET `next` = 1, `ends` = 1 WHERE `id` = ?', [$r['id']]);
$did = [];
for ($i = 0; $i < 90 && !isset($did['strings'], $did['stringeco']); $i++) {
    $did[resident_steps()] = true;
}
check($r['ok'] && isset($did['strings'], $did['stringeco']) && string_get($r['id'])['ended'] > 0, 'the residents\' own round comes to it, and to the money, and ends what is over', [$r, array_keys($did)]);
check($one('SELECT COUNT(*) FROM `v4_string_eco` WHERE `hour` = ?', [intdiv(time(), 3600)]) > 0, 'and the hour has begun to be counted');

$idle = function () use ($db): array {
    $m = resident_settings()['marks'];
    $m['step'] = [];
    resident_marks_keep($m);
    $did = [];
    for ($i = 0; $i < 90 && ($key = resident_steps()) !== ''; $i++) {
        $did[$key] = ($did[$key] ?? 0) + 1;
    }
    return $did;
};
for ($i = 0; $i < 60; $i++) {                            // the hour is counted in as many turns as the machine needs
    $did = $idle();
    if (!isset($did['strings']) && !isset($did['stringeco'])) {
        break;
    }
}
check(count($did) > 20 && !isset($did['strings']) && !isset($did['stringeco']), 'with nothing on and the hour counted neither of them takes a place from the others', $did);
$forget('trade');
$r = string_pull('trade', ['city' => 1, 'strength' => 1], 1);
$db->exec('UPDATE `v4_strings` SET `next` = 1 WHERE `id` = ?', [$r['id']]);
check(($idle()['strings'] ?? 0) === 1, 'and when there is something the step comes');

echo "\n" . ($failed === 0 ? 'all good' : "{$failed} failed") . "\n";
exit($failed === 0 ? 0 : 1);
