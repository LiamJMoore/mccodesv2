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
    $db->exec("UPDATE `users` SET `level` = 5, `money` = 0, `bankmoney` = 0, `crystals` = 0, `gang` = 0, `location` = 1, `signedup` = ?, `laston` = ?, `lastip` = CONCAT('192.0.2.', `userid`), `lastip_login` = '127.0.0.1', `lastip_signup` = '127.0.0.1' WHERE `userid` > 1", [$now - 20 * 86400, $now]);
    $db->run("INSERT INTO `gangs` (`gangID`, `gangNAME`, `gangDESC`, `gangRESPECT`, `gangPRESIDENT`, `gangVICEPRES`, `gangCAPACITY`, `gangAMENT`) VALUES (1, 'Reds', '', 100, 2, 2, 20, '')");
    $db->exec('UPDATE `users` SET `gang` = 1 WHERE `userid` BETWEEN 2 AND ?', [1 + $size]);
};
$roof = fn (int $from, int $to, string $ip = '198.51.100.7') => $db->exec('UPDATE `users` SET `lastip` = ? WHERE `userid` BETWEEN ? AND ?', [$ip, $from, $to]);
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
$roof(2, 9);
check(($r = $draw(range(2, 9))) === [6400, -1600, 8], 'eight names are not two people either', $r);
foreach (['v3_lotto_tickets', 'v3_lotto_draws'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}
$db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_lotto_day'", [$day]);
$fresh();

echo $failed ? "\n{$failed} failed.\n" : "\nEverything passed.\n";
exit($failed ? 1 : 0);
