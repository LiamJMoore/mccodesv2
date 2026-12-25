<?php
/**
 * LMCodes: what one person with several accounts is paid. tests/v4/hole_accounts.py runs this against a fresh game:  php tests/v4/hole_accounts_engine.php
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
$ir = null;
$now = time();
$left = strtotime('tomorrow') - $now;
$left < 40 && sleep($left + 1);                             // a day must not end in the middle of this

$row = $db->row('SELECT * FROM `users` WHERE `userid` = 4');
$stats = $db->row('SELECT * FROM `userstats` WHERE `userid` = 4');
for ($id = 5; $id <= 41; $id++) {
    if ($db->value('SELECT 1 FROM `users` WHERE `userid` = ?', [$id]) === null) {
        $db->insert('users', ['userid' => $id, 'username' => "player{$id}", 'login_name' => "player{$id}", 'email' => "p{$id}@example.test"] + $row);
        $db->insert('userstats', ['userid' => $id] + $stats);
    }
}
/** Everybody as they were, each at an address of their own, and one gang of player 2 with $size members in it. */
$fresh = function (int $size = 1) use ($db, $now): void {
    foreach (['v3_progress', 'v3_achievements', 'v3_loans', 'v3_daily', 'v4_guide', 'v4_marks', 'v4_households', 'v4_household_members', 'gangs', 'v4_gang', 'v4_gang_deeds', 'v4_gang_goals', 'v3_turf', 'v4_turf_by', 'v3_turf_wins', 'v4_turf_told', 'v4_resident_gangs', 'v4_blocks'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    $db->exec("UPDATE `users` SET `level` = 5, `money` = 0, `bankmoney` = 0, `crystals` = 0, `gang` = 0, `location` = 1, `signedup` = ?, `laston` = ?, `last_login` = `laston`, `lastip` = CONCAT('192.0.2.', `userid`), `lastip_login` = '127.0.0.1', `lastip_signup` = '127.0.0.1' WHERE `userid` > 1", [$now - 20 * 86400, $now]);
    accounts_homes_fill();
    $db->run("INSERT INTO `gangs` (`gangID`, `gangNAME`, `gangDESC`, `gangRESPECT`, `gangPRESIDENT`, `gangVICEPRES`, `gangCAPACITY`, `gangAMENT`) VALUES (1, 'Reds', '', 100, 2, 2, 20, '')");
    $db->exec('UPDATE `users` SET `gang` = 1 WHERE `userid` BETWEEN 2 AND ?', [1 + $size]);
};
$roof = function (int $from, int $to, string $ip = '198.51.100.7') use ($db): void {
    $db->exec('UPDATE `users` SET `lastip` = ? WHERE `userid` BETWEEN ? AND ?', [$ip, $from, $to]);
    accounts_homes_fill();
};
$home = function (int ...$ids) use ($db): void {
    $house = $db->insert('v4_households', ['why' => 'test', 'made_by' => 1, 'at' => 1]);
    foreach ($ids as $id) {
        $db->insert('v4_household_members', ['userid' => $id, 'house' => $house]);
    }
};
$mark = fn (int ...$ids) => array_map(fn (int $id) => $db->insert('v4_marks', ['mark' => str_repeat('a', 32), 'userid' => $id, 'first_at' => $now, 'last_at' => $now]), $ids);
$cash = fn (int $id): int => $one('SELECT `money` FROM `users` WHERE `userid` = ?', [$id]);
$gold = fn (int $id): int => $one('SELECT `crystals` FROM `users` WHERE `userid` = ?', [$id]);
$vault = fn (): int => $one('SELECT `gangMONEY` FROM `gangs` WHERE `gangID` = 1');
$last = turf_week($now - 7 * 86400);
$did = fn (int $from, int $to, string $stat, int $n, string $week) => array_map(fn (int $id) => $db->insert('v4_gang_deeds', ['gang' => 1, 'week' => $week, 'userid' => $id, 'stat' => $stat, 'amount' => $n]), range($from, $to));

echo "Which addresses are one home\n";
$fresh();
$roof(2, 2, '2001:db8:1:2::a');
$roof(3, 3, '2001:db8:1:2:ffff::b');
$roof(4, 4, '2001:db8:1:3::a');
$roof(5, 5, '::ffff:198.51.100.7');
$roof(6, 6);
$db->exec("UPDATE `users` SET `lastip` = '127.0.0.1' WHERE `userid` = 8");
$db->exec("UPDATE `users` SET `lastip` = '::ffff:127.0.0.1' WHERE `userid` = 9");
$db->exec("UPDATE `users` SET `lastip` = '::1' WHERE `userid` IN (10, 11)");
$db->exec("UPDATE `users` SET `lastip` = '' WHERE `userid` = 12");
accounts_homes_fill();
$two = [accounts_shared(range(2, 12)), accounts_others(2), accounts_others(4), accounts_others(5), accounts_kin(3, range(2, 12)), accounts_shares(2, [3]), accounts_shares(2, [4]), kin_same_hand(2, 3), kin_same_hand(2, 4), kin_same_hand(5, 6)];
check($two === [['2-3' => 'address', '5-6' => 'address'], [3], [], [6], [2], true, false, true, false, true], 'half of an IPv6 address is a home, and the next one is somebody else\'s; an IPv4 address is itself however it is written', $two);
$two = accounts_hands(range(2, 12));
check($two[3] === 2 && $two[4] === 4 && $two[6] === 5 && count(array_unique($two)) === 9, 'and so many people live there: the addresses that everybody has are nobody\'s', $two);
$ip = fn (int $id): array => $db->row('SELECT `lastip`, `lasthome`, `lasthome_login` FROM `users` WHERE `userid` = ?', [$id]);
check($ip(3) === ['lastip' => '2001:db8:1:2:ffff::b', 'lasthome' => '2001:db8:1:2::/64', 'lasthome_login' => ''] && $ip(10)['lasthome'] === '', 'staff still have the address as it was', $ip(3));
invite_begin(3, 2, $now);
check(!invite_clean(3, 2) && invite_clean(4, 2), 'nobody is paid for inviting themselves from the next room');
$db->exec('DELETE FROM `v4_invites`');
check(loan_take(2, 25000, 5, $now) === null && is_string(loan_take(3, 25000, 5, $now)) && loan_take(4, 25000, 5, $now) === null, 'one of a home has a loan, and so has the house next door');
check([daily_claim(2, 5, '2031-03-01')['money'], daily_claim(3, 5, '2031-03-01')['money'], daily_claim(4, 5, '2031-03-01')['money']] === [840, 84, 840], 'and it is the same with the envelope');
$been = $db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_schema_steps'");
$db->exec('ALTER TABLE `users` DROP COLUMN `lasthome`, DROP COLUMN `lasthome_login`');
$db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_schema_steps'", [implode(',', array_diff(explode(',', $been), ['448']))]);
$db->exec("UPDATE `users` SET `lastip_login` = '198.51.100.8' WHERE `userid` = 7");
check(schema_upgrade() === [448] && $ip(3)['lasthome'] === '2001:db8:1:2::/64' && $ip(7)['lasthome_login'] === '198.51.100.8' && accounts_others(2) === [3], 'whoever was here before there was a place for it has theirs from the start', $ip(7));
$marks = array_map(fn (string $sql): string => hash('crc32b', (string)preg_replace('/\s+/', ' ', $sql)), array_values(schema_steps()[448]));
$db->exec("UPDATE `users` SET `lasthome` = '', `lasthome_login` = '' WHERE `userid` BETWEEN 3 AND 7");
$db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_schema_steps'", [implode(',', array_diff(explode(',', $been), ['448']))]);
$db->exec("DELETE FROM `settings` WHERE `conf_name` = 'engine_schema_part'");
$db->insert('settings', ['conf_name' => 'engine_schema_part', 'conf_value' => '448:' . schema_file_mark(448) . ':' . implode(',', $marks), 'data_type' => 'string']);
check(schema_upgrade() === [448] && $ip(3)['lasthome'] === '2001:db8:1:2::/64' && $ip(7)['lasthome_login'] === '198.51.100.8' && $db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_schema_part'") === '', 'also when the update was cut off with the tables done and half the homes not yet written down', $ip(7));
$somebody = $db->insert('users', ['username' => 'Sam Resident', 'login_name' => 'npc_sam', 'userpass' => '', 'level' => 30, 'user_level' => 0, 'email' => '', 'laston' => $now, 'display_pic' => '', 'staffnotes' => '', 'voted' => '', 'user_notepad' => '']);
$another = $db->insert('users', ['username' => 'Kim Resident', 'login_name' => 'npc_kim', 'userpass' => '', 'level' => 30, 'user_level' => 0, 'email' => '', 'laston' => $now, 'display_pic' => '', 'staffnotes' => '', 'voted' => '', 'user_notepad' => '']);
accounts_homes_fill();
check(accounts_shared([2, $somebody, $another]) === [] && accounts_others($somebody) === [] && accounts_others(2) === [3], 'a resident shares a home with nobody');
$db->exec('DELETE FROM `users` WHERE `userid` IN (?, ?)', [$somebody, $another]);

echo "How long it takes to ask\n";
$fresh(20);
$row = ['level' => 9, 'lastip' => '', 'lasthome' => '', 'lasthome_login' => '', 'gang' => 0] + $db->row('SELECT * FROM `users` WHERE `userid` = 4');
$db->transaction(function () use ($db, $row): void {
    for ($id = 5001; $id <= 8000; $id++) {
        $db->insert('users', ['userid' => $id, 'username' => "many{$id}", 'login_name' => "many{$id}", 'email' => "m{$id}@example.test"] + $row);
    }
});
foreach (range(2, 20, 2) as $id) {
    $roof($id, $id + 1, "198.51.100.{$id}");
}
$db->all('ANALYZE TABLE `users`');
$read = function (callable $do) use ($db): int {            // rows gone through one after another
    $at = fn (): int => (int)$db->row("SHOW SESSION STATUS LIKE 'Handler_read_rnd_next'")['Value'];
    $from = $at();
    $do();
    return $at() - $from;
};
$none = $read(fn () => null);
$took = [$read(fn () => accounts_shared(range(2, 21))), $read(fn () => accounts_hands(range(2, 21))), $read(fn () => accounts_others(2)), $read(fn () => accounts_kin(2, range(3, 21))), $read(fn () => accounts_shares(2, range(3, 21)))];
check(max($took) - $none < 1500, 'nobody has to read the whole of the city to find who else is at an address', [$none, $took]);
$db->exec('DELETE FROM `users` WHERE `userid` BETWEEN 5001 AND 8000');

echo "The loan shark\n";
$fresh();
$db->exec('UPDATE `users` SET `level` = 1, `signedup` = ? WHERE `userid` = 3', [$now]);
check(is_string(loan_take(3, 5000, 1, $now)) && $cash(3) === 0 && $one('SELECT COUNT(*) FROM `v3_loans`') === 0, 'somebody who came to town a minute ago gets nothing', $cash(3));
$db->exec('UPDATE `users` SET `level` = 4, `signedup` = 1 WHERE `userid` = 3');
check(is_string(loan_take(3, 5000, 4, $now)) && $cash(3) === 0, 'nor does anybody below level 5');
$db->exec('UPDATE `users` SET `level` = 5, `signedup` = ? WHERE `userid` = 3', [$now - 5 * 86400 + 60]);
check(is_string(loan_take(3, 5000, 5, $now)) && $cash(3) === 0, 'nor anybody still new in town');
check(loan_take(3, 5000, 5, $now + 60) === null && $cash(3) === 5000, 'a minute later they are not');
check(loan_take(2, 25000, 5, $now) === null && $cash(2) === 25000 && is_string(loan_take(2, 500, 5, $now)) && $cash(2) === 25000, 'an ordinary player has what he always lent, and one loan at a time');
$roof(2, 4);
check(is_string(loan_take(4, 500, 5, $now)) && $cash(4) === 0 && $one('SELECT COUNT(*) FROM `v3_loans` WHERE `userid` = 4') === 0, 'a second account at the same address does not have a second loan');
$home(2, 3, 4);
check(loan_take(4, 500, 5, $now) === null && $cash(4) === 500, 'people staff know to share a home each have their own');
$mark(5, 2);
check(is_string(loan_take(5, 500, 5, $now)) && $cash(5) === 0, 'the same device is the same as the same address');
$db->exec('UPDATE `v4_marks` SET `last_at` = 1');
check(loan_take(5, 500, 5, $now) === null, 'and is forgotten when it is old');
$fresh();
$db->exec("UPDATE `users` SET `lastip_login` = '198.51.100.7' WHERE `userid` IN (2, 3)");
accounts_homes_fill();
check(loan_take(2, 500, 5, $now) === null && is_string(loan_take(3, 500, 5, $now)), 'where somebody logged in counts as much as where they were last seen');
$fresh();
$db->exec("UPDATE `users` SET `lastip_login` = '198.51.100.7', `last_login` = ? WHERE `userid` = 2", [$now - 40 * 86400]);
$roof(3, 3);
$two = [accounts_others(2), accounts_others(3), accounts_shared([2, 3]), accounts_shares(3, [2]), accounts_kin(3, [2]), count(array_unique(accounts_hands([2, 3])))];
check($two === [[], [], [], false, [], 2], 'but not weeks later, when they have been somewhere else since: a stranger has that address now', $two);
check(loan_take(2, 500, 5, $now) === null && loan_take(3, 500, 5, $now) === null && daily_claim(2, 5, '2031-03-01')['money'] === 840 && daily_claim(3, 5, '2031-03-01')['money'] === 840, 'and both have their loan and their envelope');
$db->exec('UPDATE `users` SET `last_login` = ? WHERE `userid` = 2', [$now - 6 * 86400]);
$two = [accounts_others(2), accounts_others(3), array_keys(accounts_shared([2, 3])), accounts_shares(3, [2]), accounts_kin(3, [2]), count(array_unique(accounts_hands([2, 3])))];
check($two === [[3], [2], ['2-3'], true, [2], 1], 'six days are not that long', $two);
$fresh();
$roof(2, 3);
$db->exec('UPDATE `users` SET `laston` = ? WHERE `userid` = 2', [$now - 91 * 86400]);
$db->insert('v3_loans', ['userid' => 2, 'principal' => 500, 'taken' => $now, 'due' => $now + 86400]);
check(loan_take(3, 500, 5, $now) === null, 'and whoever has not been seen for ninety days does not stand in anybody\'s way');

echo "What is a crowd\n";
$lent = fn (int $from, int $to): int => count(array_filter(range($from, $to), fn (int $id): bool => loan_take($id, 25000, 5, $now) === null));
$fresh(5);
$roof(2, 14);
$db->exec('UPDATE `users` SET `level` = 1, `laston` = ? WHERE `userid` BETWEEN 12 AND 14', [$now - 200 * 86400]);
check($lent(2, 11) === 1, 'three accounts that nobody plays do not make a crowd of ten: one loan', $one('SELECT COUNT(*) FROM `v3_loans`'));
$paid = array_map(fn (int $id): int => daily_claim($id, 5, '2031-03-01')['money'], range(2, 11));
check($paid === [840, ...array_fill(0, 9, 84)], 'and one envelope', $paid);
check(count(array_unique(accounts_hands(range(2, 6)))) === 1 && count(accounts_shared([2, 3])) === 1 && accounts_shares(2, [3]) && accounts_kin(2, [3]) === [3], 'and one person, whoever asks');
$db->exec('UPDATE `users` SET `level` = 1, `laston` = ? WHERE `userid` BETWEEN 12 AND 14', [$now]);
$db->exec('DELETE FROM `v3_loans`');
check($lent(2, 11) === 1, 'nor do they when they have just been made');
$staff = fn (): bool => str_contains((string)json_encode(accounts_pairs($now)), 'Played from the same address');
check($staff(), 'and staff still see the ten');
$db->exec('UPDATE `users` SET `level` = 9, `laston` = ? WHERE `userid` BETWEEN 12 AND 14', [$now - 91 * 86400]);
$db->exec('DELETE FROM `v3_loans`');
check($lent(2, 11) === 1, 'nor when they were somebody once');
$fresh();
$roof(2, 14);
check(accounts_others(2) === [] && $lent(2, 14) === 5, 'thirteen people are a crowd, and he has money out to five of them', $one('SELECT COUNT(*) FROM `v3_loans`'));
check(str_contains((string)loan_roof(9, accounts_others(9)), 'as much money out') && loan_take(15, 500, 5, $now) === null, 'the page can say so, and nobody else is the worse for it');
$db->exec('DELETE FROM `v3_loans` WHERE `userid` = 3');
check($lent(9, 11) === 1, 'when one has paid him there is room for one more');
$home(2, 4, 5, 6, 12);
check(loan_take(12, 500, 5, $now) === null, 'people staff know to share a home do not count against each other there either');
$fresh();
$roof(2, 20);
check($lent(2, 6) === 5 && is_string(loan_take(9, 500, 5, $now)), 'five loans in one place are as many as he likes');
$db->exec('UPDATE `users` SET `laston` = ? WHERE `userid` BETWEEN 2 AND 6', [$now - 100 * 86400]);
check(loan_take(9, 500, 5, $now) === null, 'but five who have left the game with theirs do not close his door to the rest');

echo "The day's envelope\n";
$fresh();
$db->exec("INSERT INTO `v3_daily` (`userid`, `last_claim`, `streak`, `best`, `claims`, `spares`) SELECT `userid`, '2031-02-28', 6, 6, 6, 0 FROM `users` WHERE `userid` BETWEEN 2 AND 9");
$roof(2, 4);
$mark(6, 7);
$whole = daily_reward(7, 5);
$a = daily_claim(2, 5, '2031-03-01');
check([$a['money'], $a['crystals']] === [$whole['money'], $whole['crystals']] && $cash(2) >= $whole['money'], 'whoever comes first has all of it', $a);
$b = daily_claim(3, 5, '2031-03-01');
check($b['money'] === intdiv($whole['money'], 10) && $b['crystals'] === 0 && $cash(3) === $b['money'] && $gold(3) === 0, 'a second account of theirs has a tenth, no gold and no medal', [$b, $cash(3), $gold(3)]);
check($b['day'] === 7 && $one('SELECT `streak` FROM `v3_daily` WHERE `userid` = 3') === 7, 'its run goes on all the same');
check(daily_claim(5, 5, '2031-03-01')['money'] === $whole['money'], 'somebody who lives elsewhere has all of it, having done nothing but come');
check(daily_claim(6, 5, '2031-03-01')['money'] === $whole['money'] && daily_claim(7, 5, '2031-03-01')['money'] === intdiv($whole['money'], 10), 'a shared device counts as a shared address does');
$home(2, 3, 4);
check(daily_claim(4, 5, '2031-03-01')['money'] === $whole['money'], 'people staff know to share a home each have their own');
$next = daily_claim(3, 5, '2031-03-02');
check($next['money'] === daily_reward(8, 5)['money'] && isset(achievements_earned(3)['daily_7']), 'and the medal comes on the first day that counts', $next);
$fresh();
$roof(2, 21);
$db->exec('UPDATE `users` SET `level` = 1');
$paid = array_map(fn (int $id): int => daily_claim($id, 1, '2031-03-01')['money'], range(2, 21));
check(array_sum($paid) === 500 + 19 * 50, 'twenty new accounts at one address do not hide each other', $paid);
check(daily_claim(22, 1, '2031-03-01')['money'] === 500, 'and are nothing to anybody else');
$roof(23, 23);
$db->exec('UPDATE `users` SET `level` = 5 WHERE `userid` = 23');
check(daily_claim(23, 5, '2031-03-01')['money'] === daily_reward(1, 5)['money'], 'nor to a player who has got somewhere, in a crowd');

echo "The first hour\n";
$fresh();
$db->exec('UPDATE `users` SET `level` = 3');
foreach (range(2, 5) as $id) {
    foreach (MCC_GUIDE_STEPS as $step) {
        $step['stat'] !== 'level' && $db->run('INSERT INTO `v3_progress` (`userid`, `stat`, `amount`) VALUES (?, ?, ?)', [$id, $step['stat'], $step['need']]);
    }
}
$roof(2, 4);
$home(2, 4);
$all = array_sum(array_column(MCC_GUIDE_STEPS, 'pay'));
$collect = function (int $id) use ($db, $cash, $gold): array {
    guide_collect($db->row('SELECT * FROM `users` WHERE `userid` = ?', [$id]));
    guide_collect($db->row('SELECT * FROM `users` WHERE `userid` = ?', [$id]));
    return [$cash($id), $gold($id)];
};
check($collect(2) === [$all, MCC_GUIDE_CRYSTALS] && $collect(5) === [$all, MCC_GUIDE_CRYSTALS], 'two newcomers are paid for the whole list, once', [$cash(2), $cash(5)]);
check($collect(3) === [intdiv($all, 10), 0], 'a second account of one of them has a tenth and no gold', [$cash(3), $gold(3)]);
check(guide_status($db->row('SELECT * FROM `users` WHERE `userid` = 3'))['finished'], 'and is done with the list');
$db->exec("DELETE FROM `v4_guide` WHERE `userid` = 3");
check($collect(4) === [$all, MCC_GUIDE_CRYSTALS], 'people staff know to share a home are paid as anybody', [$cash(4), $gold(4)]);
$db->exec('UPDATE `v4_guide` SET `at` = ?', [$now - 8 * 86400]);
$db->exec('UPDATE `users` SET `money` = 0 WHERE `userid` = 3');
check($collect(3) === [$all, MCC_GUIDE_CRYSTALS], 'and so is whoever moves in a week later', [$cash(3), $gold(3)]);
$db->exec('DELETE FROM `v4_guide`');
$db->exec('UPDATE `users` SET `money` = 0, `crystals` = 0, `level` = IF(`userid` > 5, 5, 3)');
$roof(2, 21);
$st = guide_status($db->row('SELECT * FROM `users` WHERE `userid` = 5'));
check($st['due'] === $all && $st['thin'] === [], 'the list says what it will pay');
check($collect(2) === [$all, MCC_GUIDE_CRYSTALS], 'at a crowd\'s address somebody has to be first');
$st = guide_status($db->row('SELECT * FROM `users` WHERE `userid` = 5'));
check($st['due'] === intdiv($all, 10) && isset($st['thin']['all']), 'and says it to the next one too', $st['due']);
check($collect(5) === [intdiv($all, 10), 0], 'but a second newcomer there has a tenth: below level 5 a crowd hides nobody', [$cash(5), $gold(5)]);
$fresh();
$row = ['level' => 9, 'laston' => $now, 'gang' => 0] + $db->row('SELECT * FROM `users` WHERE `userid` = 4');
$db->transaction(function () use ($db, $row): void {
    for ($id = 5001; $id <= 5200; $id++) {
        $db->insert('users', ['userid' => $id, 'username' => "many{$id}", 'login_name' => "many{$id}", 'email' => "m{$id}@example.test"] + $row);
    }
});
$roof(5001, 5200);
$roof(4, 4);
$db->exec('UPDATE `users` SET `level` = 3 WHERE `userid` = 4');
foreach (MCC_GUIDE_STEPS as $step) {
    $step['stat'] !== 'level' && $db->run('INSERT INTO `v3_progress` (`userid`, `stat`, `amount`) VALUES (4, ?, ?)', [$step['stat'], $step['need']]);
}
$row = $db->row('SELECT * FROM `users` WHERE `userid` = 4');
$was = $db->num_queries;
$got = guide_collect($row);
$was = $db->num_queries - $was;
check($got === ['money' => $all, 'crystals' => MCC_GUIDE_CRYSTALS] && [$cash(4), $gold(4)] === [$all, MCC_GUIDE_CRYSTALS] && $was < 100, 'two hundred others at the address are not each asked to stand still for it', [$got, $was]);
$db->exec('DELETE FROM `users` WHERE `userid` BETWEEN 5001 AND 5200');

echo "What an operation makes for the vault\n";
$plan = syn_plan('crates');
$fresh(20);
$did(2, 2, 'crimes', 5, turf_week($now));
$did(3, 21, 'daily', 3, turf_week($now));
$sum = fn (int $people): array => array_fill(0, 2, (int)round(MCC_SYN_HOUSE * $people * $plan['hours'] / 24 * $plan['mult'], -2));
check(syn_house(1, $plan) === $sum(1), 'nineteen who only looked in are worth nothing', syn_house(1, $plan));
$db->exec('DELETE FROM `v4_gang_deeds`');
$did(2, 21, 'crimes', 1, turf_week($now));
check(syn_house(1, $plan) === $sum(20), 'twenty who did something are worth what they were', syn_house(1, $plan));
$db->exec('UPDATE `users` SET `laston` = ? WHERE `userid` = 21', [$now - 3 * 86400 - 60]);
check(syn_house(1, $plan) === $sum(19), 'whoever has not been seen for three days is not about', syn_house(1, $plan));
$db->exec('DELETE FROM `v4_gang_deeds` WHERE `userid` = 20');
check(syn_house(1, $plan) === $sum(18), 'nor whoever did nothing');
$db->exec("INSERT INTO `v4_residents` (`userid`, `trade`, `temper`, `ambition`) VALUES (20, 'thief', 'calm', 'money')");
check(syn_house(1, $plan) === $sum(19), 'but a resident who is a member always counts', syn_house(1, $plan));
$db->exec('DELETE FROM `v4_residents` WHERE `userid` = 20');
$db->exec('DELETE FROM `v4_gang_deeds`');
$did(2, 2, 'crimes', 5, turf_week($now));
$db->exec('UPDATE `users` SET `laston` = ? WHERE `userid` = 21', [$now]);
$db->exec('UPDATE `users` SET `money` = 1');
foreach (range(3, 21) as $id) {
    gang_donate(1, $id, 1, 0);
}
check($one("SELECT COUNT(*) FROM `v4_gang_deeds` WHERE `stat` = 'vault'") === 19 && syn_house(1, $plan) === $sum(1), 'a dollar in the vault is not a deed either', syn_house(1, $plan));
$db->exec('DELETE FROM `v4_gang_deeds`');
foreach (['goods', 'armoury'] as $i => $stat) {
    $did(2 + 10 * $i, 11 + 10 * $i, $stat, 5000, turf_week($now));
}
check(syn_house(1, $plan) === $sum(1), 'nor is anything else that is only put down', syn_house(1, $plan));
$db->exec('DELETE FROM `v4_gang_deeds`');
$did(2, 21, 'crimes', 1, turf_week($now));
$db->exec('UPDATE `v4_gang_deeds` SET `week` = ?', [$last]);
check(syn_house(1, $plan) === $sum(20), 'on a Monday morning too, for what they did last week');
$roof(3, 12);
check(syn_house(1, $plan) === $sum(11), 'ten names at one address are one person', syn_house(1, $plan));
$roof(2, 21);
check(syn_house(1, $plan) === $sum(5), 'and twenty are never more than five', syn_house(1, $plan));
$home(...range(2, 21));
check(syn_house(1, $plan) === $sum(20), 'unless staff know them', syn_house(1, $plan));

echo "The week's goal\n";
$goal = fn (int $members): array => gang_goal(gang_get(1), $members, gang_board(1));
$fresh(20);
$did(2, 21, 'daily', 4, $last);
$g = $goal(20);
check($g['stat'] !== 'daily', 'it is never the taking of envelopes', $g);
$did(2, 21, 'daily', 4, turf_week($now));
$goal(20);
check($vault() === 0, 'and eighty of those bring the vault nothing', $vault());
$fresh(20);
$did(2, 2, 'crimes', 5, $last);
$did(3, 21, 'daily', 4, $last);
check($goal(20)['money'] === 5000, 'one who did something and nineteen who did not are one', $goal(20));
$fresh(20);
$did(2, 2, 'crimes', 5, $last);
$did(3, 21, 'vault', 1, $last);
check($goal(20)['money'] === 5000, 'and so are one who did something and nineteen who gave a dollar', $goal(20));
$fresh(20);
$did(2, 21, 'crimes', 1, $last);
$g = $goal(20);
check($g['money'] === 100000 && $g['target'] === 800, 'twenty who each did something have the goal they always had', $g);
$did(2, 2, 'crimes', 800, turf_week($now));
$goal(20);
$goal(20);
check($vault() === 100000, 'paid when it is met, and once', $vault());
$fresh(3);
check($goal(3)['money'] === 15000, 'a gang of three that has only just begun is a gang of three', $goal(3));
$fresh(20);
$did(2, 21, 'crimes', 1, $last);
$roof(2, 11);
check($goal(20)['money'] === 55000, 'names that share an address are one there too', $goal(20));

echo "Holding cities\n";
$cities = array_map('intval', array_column($db->all('SELECT `cityid` FROM `cities` ORDER BY `cityminlevel`, `cityid` LIMIT 3'), 'cityid'));
$worth = fn (int $c): int => turf_payout($one('SELECT `cityminlevel` FROM `cities` WHERE `cityid` = ?', [$c]))['money'];
$pay = function (array $points) use ($fresh, $last, $vault, $db): int {
    $db->exec('DELETE FROM `v3_turf`');
    $db->exec('DELETE FROM `v4_turf_by`');
    $db->exec('DELETE FROM `v3_turf_wins`');
    $db->exec('DELETE FROM `v4_turf_told`');
    $was = $vault();
    foreach ($points as [$city, $n, $by]) {
        turf_add($city, 1, $n, $last, $by);
    }
    turf_pay($last);
    $first = $vault() - $was;
    turf_pay($last);
    return $vault() - $was === $first ? $first : -1;
};
[$x, $y, $z] = $cities;
$fresh(6);
check($pay([[$x, 10, 2]]) === $worth($x), 'one city is paid for in full, whoever took it', $worth($x));
check($pay([[$x, 12, 2], [$y, 11, 2], [$z, 11, 2]]) === $worth($x) + intdiv($worth($y), 5) + intdiv($worth($z), 5), 'one person passing through three has one of them and a part of the others');
check($db->value('SELECT `money` FROM `v3_turf_wins` WHERE `city` = ?', [$y]) == intdiv($worth($y), 5) && $one("SELECT COUNT(*) FROM `events` WHERE `evUSER` = 2 AND `evTEXT` LIKE ?", ['%' . money_formatter($worth($x) + intdiv($worth($y), 5) + intdiv($worth($z), 5)) . ' went into the vault%']) === 1, 'the receipt and the news say what was paid');
check($pay([[$x, 400, 2], [$y, 300, 2]]) === $worth($x) + $worth($y), 'a good week\'s work in a second city is paid in full');
check($pay([[$x, 30, 2], [$y, 30, 3]]) === $worth($x) + $worth($y), 'and so are two cities that two people see to');
$roof(2, 3);
check($pay([[$x, 30, 2], [$y, 30, 3]]) === $worth($x) + intdiv($worth($y), 5), 'but not when the two are one');
$roof(2, 2, '192.0.2.2');
$roof(3, 3, '192.0.2.3');
check($pay([[$x, 60, 2], [$x, 60, 3], [$y, 20, 2], [$y, 20, 3]]) === $worth($x) + $worth($y), 'two people who go about together have two cities as well');
$fresh(6);
check($pay([[$x, 90, 2], [$x, 90, 3], [$x, 90, 4], [$x, 90, 5], [$x, 90, 6], [$y, 2, 2], [$y, 2, 3], [$y, 2, 4], [$y, 2, 5], [$y, 2, 6]]) === $worth($x) + $worth($y), 'five people in a city are enough');
check($pay([[$x, 90, 2], [$y, 15, 0]]) === $worth($x) + $worth($y), 'and a night that all of them won is nobody\'s passing through');
$db->run("INSERT INTO `v4_resident_gangs` (`gang`, `charter`, `city`, `made`) VALUES (1, 'lost', 1, 1)");
check($pay([[$x, 12, 2], [$y, 11, 2]]) === $worth($x) + $worth($y), 'residents\' gangs are paid as they were');

$fresh(6);
[$high] = array_map('intval', array_column($db->all('SELECT `cityid` FROM `cities` ORDER BY `cityminlevel` DESC, `cityid` LIMIT 1'), 'cityid'));
$got = [$pay([[$high, 12, 2], [$x, 11, 2]]), $pay([[$high, 11, 2], [$x, 12, 2]])];
check($worth($high) > $worth($x) && $got === [$worth($high) + intdiv($worth($x), 5), $worth($x) + intdiv($worth($high), 5)], 'the city where the most was done is the one that is paid in full', $got);

echo "One person in several gangs\n";
$gangs = function (array $who) use ($db, $fresh): void {    // [gang => [members]]
    $fresh(0);
    $db->exec('DELETE FROM `gangs`');
    foreach ($who as $gang => $ids) {
        $db->run("INSERT INTO `gangs` (`gangID`, `gangNAME`, `gangDESC`, `gangRESPECT`, `gangPRESIDENT`, `gangVICEPRES`, `gangCAPACITY`, `gangAMENT`) VALUES (?, ?, '', 100, ?, ?, 5, '')", [$gang, "Gang {$gang}", $ids[0], $ids[0]]);
        $db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` IN (' . implode(', ', $ids) . ')', [$gang]);
    }
};
$split = function (array $points) use ($db, $last): array { // what each gang's vault has of it: [[city, gang, points, by], ...]
    foreach (['v3_turf', 'v4_turf_by', 'v3_turf_wins', 'v4_turf_told'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    $db->exec('UPDATE `gangs` SET `gangMONEY` = 0');
    foreach ($points as [$city, $gang, $n, $by]) {
        turf_add($city, $gang, $n, $last, $by);
    }
    turf_pay($last);
    turf_pay($last);
    return array_map('intval', array_column($db->all('SELECT `gangMONEY` FROM `gangs` ORDER BY `gangID`'), 'gangMONEY'));
};
[$a, $b, $c] = [$worth($x), $worth($y), $worth($z)];
$three = [[$x, 1, 13, 2], [$y, 2, 12, 3], [$z, 3, 11, 4]];
$gangs([1 => [2], 2 => [3], 3 => [4]]);
check(($r = $split($three)) === [$a, $b, $c], 'three gangs of different people have their pay in full', $r);
$roof(2, 4);
check(($r = $split($three)) === [$a, intdiv($b, 5), intdiv($c, 5)], 'three gangs of one person are paid for one city, and a part of the others', $r);
check(($r = $split([[$x, 1, 13, 2], [$y, 2, 300, 3]])) === [intdiv($a, 5), $b, 0], 'a good week\'s work is paid for whoever did it, and it is still one city', $r);
$home(2, 3, 4);
check(($r = $split($three)) === [$a, $b, $c], 'unless staff know them to be three', $r);
$gangs([1 => [2], 2 => [3, 5], 3 => [4]]);
$roof(2, 3);
check(($r = $split([[$x, 1, 11, 2], [$y, 2, 12, 3], [$y, 2, 3, 5], [$z, 3, 11, 4]])) === [$a, $b, $c], 'a gang with somebody else in it has its city by them, whoever was counted first', $r);
$gangs([1 => [2], 2 => [3]]);
$db->run("INSERT INTO `v4_resident_gangs` (`gang`, `charter`, `city`, `made`) VALUES (1, 'lost', 1, 1)");
$roof(2, 3);
check(($r = $split([[$x, 1, 13, 2], [$y, 2, 12, 3]])) === [$a, $b], 'and a residents\' gang takes nobody\'s place', $r);
$gangs([1 => range(2, 6), 2 => range(7, 11), 3 => range(12, 16)]);
$fifteen = array_merge(...array_map(fn (int $id): array => [[$cities[intdiv($id - 2, 5)], 1 + intdiv($id - 2, 5), 12, $id]], range(2, 16)));
$apart = $split($fifteen);
$roof(2, 16);
$held = turf_shares($last, turf_standings($last, 1));
check($apart === [$a, $b, $c] && ($r = $split($fifteen)) === $apart && array_merge(...array_map('array_values', array_values($held))) === [1.0, 1.0, 1.0], 'three gangs of five from one college are paid as three gangs of five from anywhere', [$apart, $r, $held]);

echo "How many people a list of accounts is\n";
$fresh();
$mark(2, 3);
check(accounts_hands([2, 3]) === [2 => 2, 3 => 2], 'two on one device are one');
$db->exec('UPDATE `v4_marks` SET `last_at` = ? WHERE `userid` = 3', [$now - 91 * 86400]);
check(accounts_hands([2, 3]) === [2 => 2, 3 => 3], 'until it was ninety days ago');
$fresh();
$roof(2, 4);
$mark(2, 3);
$home(3, 4);
check(accounts_hands([2, 3, 4]) === [2 => 2, 3 => 2, 4 => 4], 'two whom staff know as a household are two, also when one of them has a second name', accounts_hands([2, 3, 4]));
$home(2, 3, 4);
check(accounts_hands([2, 3, 4]) === [2 => 2, 3 => 3, 4 => 4], 'and three when they know all three');
$fresh();

echo "What the machine says about him\n";
foreach (glob('engine/mate/*.php') as $part) {
    require_once $part;
}
$ask = fn (int $id): string => mate_a_loan(['id' => $id, 'now' => $now, 'ir' => $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$id])])['say'];
$db->exec('UPDATE `v4_marks` SET `last_at` = ?', [$now]);
$say = fn (int $id): string => mate_a_daily(['id' => $id, 'now' => $now, 'ir' => $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$id])])['say'];
daily_claim(2, 5);
check(str_contains($say(3), money_formatter(intdiv(daily_reward(1, 5)['money'], 10))), 'it knows an envelope that will be thin', $say(3));
$db->exec('UPDATE `users` SET `signedup` = ? WHERE `userid` = 3', [$now]);
check(str_contains($ask(2), 'would lend you up to') && str_contains($ask(3), 'does not know you well enough'), 'it does not send a newcomer to somebody who will not lend', [$ask(2), $ask(3)]);

echo "The box at City Hall\n";
$votes = function () use ($db, $fresh): void {
    $fresh();
    foreach (['v4_hall_votes', 'v4_hall_candidates', 'v4_hall_recall', 'v4_hall_terms'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
};
$votes();
$noon = strtotime('2031-03-05 12:00');                       // a Wednesday
$next = hall_next_week($noon);
foreach ([2, 6] as $id) {
    $db->insert('v4_hall_candidates', ['week' => $next, 'userid' => $id, 'city' => 1, 'pledge' => 'Lamps for everybody', 'policy' => 'fights', 'deposit' => 0, 'at' => $noon]);
}
$for = fn (int $who): int => $one('SELECT COUNT(*) FROM `v4_hall_votes` WHERE `candidate` = ?', [$who]);
$roof(2, 4);
$mark(5, 7);
check(hall_vote(2, 2, $noon) === null && $for(2) === 1, 'somebody who stands votes for themselves');
$why = hall_vote(3, 2, $noon);
check(is_string($why) && str_contains($why, 'under your roof') && $for(2) === 1 && progress_get(3, 'votes_cast') === 0, 'their other account does not do it again', [$why, $for(2)]);
check(hall_vote(5, 2, $noon) === null && $for(2) === 2, 'a stranger\'s vote is a second one');
check(is_string(hall_vote(7, 2, $noon)) && $for(2) === 2, 'and another account on the same device is not a third', $for(2));
check(str_contains((string)hall_vote(5, 2, $noon), 'used your vote'), 'who has voted is told so');
check(hall_vote(3, 6, $noon) === null && is_string(hall_vote(4, 6, $noon)) && $for(6) === 1, 'they may vote for somebody else, and once between them', $for(6));
$home(2, 3, 4);
check(hall_vote(4, 2, $noon) === null && $for(2) === 3, 'people staff know to share a home each have a vote');
$votes();
$was = $set['engine_hall_new'] ?? '';
$set['engine_hall_new'] = '2020-W01';
$who = (string)array_key_first(hall_race(1, 0, $noon)['posters']);
$roof(8, 9);
$told = [hall_vote_folk(8, $who, $noon), hall_vote_folk(9, $who, $noon), hall_vote_folk(10, $who, $noon)];
check($told[0] === null && is_string($told[1]) && $told[2] === null && $for(-hall_folk($who)['n']) === 2, 'the city\'s own people have one vote from each roof too', $told);
$votes();
$roof(8, 9);
$late = null;
$stood = false;
$told = [$db->transaction(function () use ($db, $who, $noon, &$late, &$stood): ?string {     // the second of them comes while the first is still at the box
    $first = hall_vote_folk(8, $who, $noon);
    $late = proc_open([PHP_BINARY, '-r', '$MCC_BOOT = "public"; require "engine/boot.php"; ob_end_clean(); $set["engine_hall_new"] = "2020-W01"; echo json_encode(hall_vote_folk(9, $argv[1], (int)$argv[2]));', $who, (string)$noon], [1 => ['pipe', 'w']], $pipes);
    $late = [$late, $pipes[1]];
    for ($i = 0; $i < 800 && !$stood && proc_get_status($late[0])['running']; $i++) {
        usleep(25000);
        $stood = array_filter($db->all('SHOW FULL PROCESSLIST'), fn (array $r): bool => ($r['db'] ?? '') === $GLOBALS['_CONFIG']['database'] && str_contains((string)$r['Info'], 'FROM `cities` WHERE `cityid` = ')) !== [];
    }
    return $first;
}), json_decode((string)stream_get_contents($late[1]))];
proc_close($late[0]);
check($stood && $told[0] === null && is_string($told[1]) && str_contains($told[1], 'under your roof') && $for(-hall_folk($who)['n']) === 1, 'also when two of them vote at the same moment: the second waits, and is told', [$stood, $told, $for(-hall_folk($who)['n'])]);
$set['engine_hall_new'] = $was;
$votes();
$db->insert('v4_hall_terms', ['city' => 1, 'week' => turf_week(), 'userid' => 30, 'votes' => 0]);
$roof(2, 4);
$mark(5, 7);
$out = fn (): int => $one('SELECT COUNT(*) FROM `v4_hall_terms` WHERE `ousted` > 0');
$told = array_map(fn (int $id): ?string => hall_recall($id, 1)['why'], [2, 3, 4]);
check($told[0] === null && is_string($told[1]) && is_string($told[2]) && $out() === 0 && $one('SELECT COUNT(*) FROM `v4_hall_recall`') === 1, 'three accounts of one person are one name on a petition', $told);
check(hall_recall(5, 1)['why'] === null && is_string(hall_recall(7, 1)['why']) && $out() === 0 && hall_recall(6, 1)['out'] && $out() === 1, 'three people are three, and the Don is out');
$votes();

echo "The house's part in the lottery\n";
$day = $db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_lotto_day'");
$draw = function (array $who) use ($db, $one): array {       // what is in the pot the evening before, and what they are up or down between them
    foreach (['v3_lotto_tickets', 'v3_lotto_draws'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    $db->exec("UPDATE `settings` SET `conf_value` = '2031-03-01' WHERE `conf_name` = 'engine_lotto_day'");
    $db->exec('UPDATE `users` SET `money` = 5000 WHERE `userid` BETWEEN 2 AND 9');
    foreach ($who as $id) {
        lotto_buy($id, 1, '2031-03-01');
    }
    $t = lotto_today($who[0], '2031-03-01');
    lotto_settle('2031-03-02', fn (int $n): int => $n);
    return [$t['pot'], $one('SELECT SUM(`money`) FROM `users` WHERE `userid` BETWEEN 2 AND 9') - 40000, $t['players']];
};
$fresh();
$roof(2, 3);
check(($r = $draw([2, 3])) === [1600, -400, 2], 'two accounts of one person have only their own money to win', $r);
check(($r = $draw([4, 5])) === [11600, 9600, 2], 'the house adds its part for two strangers', $r);
check(($r = $draw([2, 3, 5])) === [12400, 9400, 3], 'and for one stranger among them', $r);
$fresh();
$roof(2, 3);
$mark(2, 4);
check(($r = $draw([2, 3, 4])) === [12400, 9400, 3], 'somebody who knows them both does not make one person of two strangers', $r);
$fresh();
$roof(2, 31);
$was = $db->num_queries;
$people = lotto_people(range(2, 31));
check($people === 1 && $db->num_queries - $was <= 3 * (30 + 40), 'and thirty names of one house are not all held against each other to find that out', [$people, $db->num_queries - $was]);
check(($r = $draw(range(2, 9))) === [6400, -1600, 8], 'eight names are not two people either', $r);
foreach (['v3_lotto_tickets', 'v3_lotto_draws'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}
$db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_lotto_day'", [$day]);
$fresh();

echo $failed ? "\n{$failed} failed.\n" : "\nEverything passed.\n";
exit($failed ? 1 : 0);
