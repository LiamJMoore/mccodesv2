<?php
/**
 * LMCodes: city projects and Dons with a hand in the till, below the pages. tests/v4/city_projects.py runs this against a game with 1000 residents.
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
$failed = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $failed;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : "\n      " . substr((string)json_encode($detail, JSON_PARTIAL_OUTPUT_ON_ERROR), 0, 700)) . "\n";
    $failed += $ok ? 0 : 1;
}
$one = fn (string $sql, array $p = []): int => (int)$db->value($sql, $p, 0);
$errors = tempnam(sys_get_temp_dir(), 'proj');
ini_set('error_log', $errors);
$now = time();
$week = turf_week();
$again = function (): void {
    unset($GLOBALS['mcc_city_last'], $GLOBALS['mcc_city_page'], $GLOBALS['mcc_nation_kept']);
    hall_state(true);
};
/** Everything a city and those in it have, and what is on its way: what goes out of one goes into another. */
$worth = fn (int $city): array => [$one('SELECT COALESCE(SUM(`balance`), 0) FROM `v4_hall_fund`'), $one("SELECT COALESCE(SUM(`till`), 0) FROM `v4_firms`"), $one('SELECT COALESCE(SUM(`money`), 0) FROM `users`'),
    $one('SELECT COALESCE(SUM(`saved`), 0) FROM `v4_resident_means`'), $one('SELECT COALESCE(SUM(`left`), 0) FROM `v4_city_projects`')];
$all = fn (): int => array_sum($worth(0));
$don = function (int $city, int $who) use ($db, $week, $again): void {
    $db->exec("INSERT INTO `v4_hall_terms` (`city`, `week`, `userid`, `promise`, `policy`, `votes`, `turnout`) VALUES (?, ?, ?, 'wage', 'wage', 3, 3) ON DUPLICATE KEY UPDATE `userid` = VALUES(`userid`), `soul` = '', `ousted` = 0, `closed` = 0, `promise` = 'wage', `policy` = 'wage', `tax` = 0", [$city, $week, $who]);
    $again();
};
$fund = function (int $city, int $n) use ($db, $again): void {
    $db->exec('INSERT INTO `v4_hall_fund` (`city`, `balance`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `balance` = VALUES(`balance`)', [$city, $n]);
    $again();
};
$db->exec('DELETE FROM `v4_hall_gov`');
$folk = array_map('intval', array_column($db->all('SELECT `r`.`userid` FROM `v4_residents` AS `r` WHERE `r`.`state` = 1 AND `r`.`home` = 2 ORDER BY `r`.`userid` LIMIT 3'), 'userid'));
// three shops, and savings for everybody, so that every dollar can be followed
$db->exec('INSERT IGNORE INTO `v4_resident_means` (`userid`, `at`) SELECT `userid`, UNIX_TIMESTAMP() FROM `v4_residents`');
foreach ($folk as $i => $id) {
    $db->exec('UPDATE `users` SET `money` = 5000000, `level` = 30, `jail` = 0, `hospital` = 0 WHERE `userid` = ?', [$id]);
    $f = firm_open($id, 'garage', ['Finch Garage', 'Wren Garage', 'Robin Garage'][$i]);
    check(is_array($f), 'a shop in the city', $f);
    $db->exec("UPDATE `v4_firms` SET `npc` = 1, `city` = 2, `till` = 0, `opened` = ? WHERE `id` = ?", [time() - 20 * 86400, $f['id']]);
    $db->exec('UPDATE `users` SET `money` = 1000 WHERE `userid` = ?', [$id]);
}
$firms = $one("SELECT COUNT(*) FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open' AND `city` = 2");
check(count($folk) === 3, 'people live in the second city', $folk);

echo "# who signs\n";
$don(2, 2);
$fund(2, 3999999);
check(city_project_sign(3, 2, 'estate') === 'Only the Don can sign for that.' && city_project_sign(2, 1, 'estate') === 'Only the Don can sign for that.', 'only the Don, and only at home');
check(str_contains((string)city_project_sign(2, 2, 'estate'), '$4,000,000') && $one('SELECT COUNT(*) FROM `v4_city_projects`') === 0 && hall_state(true)[2]['fund'] === 3999999, 'not without the money');
check(city_project_sign(2, 2, 'castle') !== null, 'nor for what is not on the list');
$fund(2, 60000000);
$was = $all();
check(city_project_sign(2, 2, 'estate', $now) === null && hall_state(true)[2]['fund'] === 56000000 && $all() === $was, 'with it, yes: it leaves the fund and is held for the builders', [$worth(2), $was]);
check(str_contains((string)city_project_sign(2, 2, 'estate', $now), 'building one now'), 'one estate at a time');
check(city_project_sign(2, 2, 'ward', $now) === null && city_project_sign(2, 2, 'wall', $now) === null && str_contains((string)city_project_sign(2, 2, 'police', $now), 'Three at a time'), 'and three buildings at a time');
check(city_projects_open(2, $now) === [] && city_homes(2, $now) === 0 && city_projects_bonus(2, 'hospital_time') === 0, 'nothing is any good to anybody before it opens');

echo "\n# where the money goes\n";
$was = $worth(2);
city_projects_step($now);
$is = $worth(2);
check(array_sum($was) === array_sum($is) && $is[4] < $was[4] && $is[2] + $is[3] > $was[2] + $was[3] && ($firms === 0 || $is[1] > $was[1]), 'a piece of it is with companies and hands, and no dollar is lost or made', [$was, $is, $firms]);
check($one('SELECT `money` FROM `users` WHERE `userid` = 2') === $one('SELECT `money` FROM `users` WHERE `userid` = 2 AND `money` >= 0') && $one("SELECT COUNT(*) FROM `v4_city_projects` WHERE `next` <= ? AND `next` > 0", [$now]) === 0, 'the next is hours away');
$cash = $one('SELECT SUM(`money`) FROM `users` WHERE `user_level` <> 0');
for ($t = $now; $t <= $now + 97 * 3600; $t += 6 * 3600) {
    for ($i = 0; $i < 4; $i++) {
        city_projects_step($t);
    }
}
$end = $now + 97 * 3600;
$is = $worth(2);
check(array_sum($is) === array_sum($was) && $is[4] === 0 && $one('SELECT COUNT(*) FROM `v4_city_projects` WHERE `next` > 0 OR `told` = 0') === 0, 'when it is built it is paid for, to the dollar', [$was, $is]);
check($one('SELECT SUM(`money`) FROM `users` WHERE `user_level` <> 0') === $cash, 'and no player has had any of it');

echo "\n# what it is good for\n";
city_projects_note($end);
$homes = $one("SELECT `homes` FROM `v4_city_projects` WHERE `kind` = 'estate'");
$open = city_projects_open(2, $end);
sort($open);
check($open === ['estate', 'wall', 'ward'] && $homes >= 40 && city_homes(2, $end) === $homes && city_homes(1, $end) === 0, 'they are open, and there are homes', [$open, $homes]);
$db->exec('UPDATE `v4_city_projects` SET `at` = `at` - 360000, `opens` = `opens` - 360000, `until` = IF(`until` = 0, 0, `until` - 360000)');
city_projects_note();
$db->exec('UPDATE `users` SET `location` = 2 WHERE `userid` = 1');
$ir['location'] = 2;
check(city_projects_bonus(1, 'hospital_time') === 8 && city_projects_war(2) === 10 && city_projects_war(1) === 0, 'whoever stands there has the good of it, and an enemy has not');
$ir['location'] = 1;
check(city_projects_bonus(1, 'hospital_time') === 0, 'and nobody anywhere else');
check(isset(city_projects_prices(2)['medicine']) && $one("SELECT COUNT(*) FROM `v4_power_log` WHERE `kind` = 'project' AND `city` = 2") === 3, 'medicine is cheaper, and it is on the record');
$town = ['folk' => 700, 'jobs' => 500, 'money' => 700000, 'firms' => ['cart' => 9]];
$day = econ_model(['day' => 20000, 'was' => [], 'now' => [1 => $town], 'anchor' => 0]);
$plain = econ_model(['day' => 20001, 'was' => $day, 'now' => [1 => $town], 'anchor' => 0]);
$more = econ_model(['day' => 20001, 'was' => $day, 'now' => [1 => $town + ['new' => 60]], 'anchor' => 0]);
$then = econ_model(['day' => 20002, 'was' => $more, 'now' => [1 => $town + ['new' => 60]], 'anchor' => 0]);
check($more[1]['homes'] - $plain[1]['homes'] >= 59 && abs($then[1]['homes'] - $more[1]['homes']) < 10 && $more[1]['rent'] < $plain[1]['rent'], 'an estate is so many homes, once, and rent eases', [$plain[1]['homes'], $more[1]['homes'], $then[1]['homes'], $plain[1]['rent'], $more[1]['rent']]);
$w = ['id' => 1, 'a' => 2, 'b' => 1, 'front' => 0, 'st' => ['homes' => ['a' => 5, 'b' => 5]]];
check((bool)array_filter(nation_war_push($w, ['a' => 1, 'b' => 1])[1], fn (array $x): bool => str_contains($x[0], 'has built for this') && $x[1] === 10), 'a wall is felt at the front', nation_war_push($w, ['a' => 1, 'b' => 1]));

echo "\n# from door to door\n";
$again();
$heads = $one('SELECT COUNT(*) FROM `v4_residents` WHERE `home` = 2 AND `state` = 1');
$was = $worth(2);
check(city_project_sign(2, 2, 'share') === null, 'a share for everybody', city_project_bar(2, 'share'));
for ($i = 0; $i < 6; $i++) {
    city_projects_step();
}
$p = $db->row("SELECT * FROM `v4_city_projects` WHERE `kind` = 'share'");
$is = $worth(2);
// whoever puts nothing by has a good evening: that part is spent, as it is with Old Man Harrow
check((int)$p['left'] === 0 && (int)$p['heads'] === $heads && (int)$p['each'] === intdiv(2000000, $heads) && $was[0] - $is[0] === (int)$p['cost'] && $is[2] + $is[3] > $was[2] + $was[3], 'they have all had the same', [$p, $was, $is]);
check(str_contains((string)city_project_sign(2, 2, 'share'), 'too soon'), 'and not again tomorrow');
if ($firms > 0) {
    $was = $worth(2);
    check(city_project_sign(2, 2, 'grant') === null, 'a grant for every company');
    for ($i = 0; $i < 6; $i++) {
        city_projects_step();
    }
    $is = $worth(2);
    check(array_sum($was) === array_sum($is) && $is[1] > $was[1] && $is[4] === 0, 'is in the tills', [$was, $is]);
}
check(city_project_sign(2, 2, 'statue') === null && $one("SELECT `until` FROM `v4_city_projects` WHERE `kind` = 'statue'") === 0, 'a statue is for good');
$pic = city_projects_picture(city_projects_rows(2, $now + 90000), 2, 'X');
check(substr_count($pic, '<svg') === 1 && @simplexml_load_string($pic) !== false, 'and it is all in the picture');
$r = art_random(1);
check(array_filter(array_keys(MCC_CITY_PROJECTS), fn (string $k): bool => !isset(MCC_CITY_PROJECTS[$k]['doors']) && (city_project_art($k, true, $r) === '' || !@simplexml_load_string('<svg>' . city_project_art($k, false, $r) . '</svg>'))) === [], 'everything that can be built can be drawn');

echo "\n# a hand in the till\n";
$fund(2, 10000000);
check(city_bent_take(2, 2, 'lots') !== null && hall_state(true)[2]['fund'] === 10000000, 'never a player');
$ir = $db->row('SELECT * FROM `users` WHERE `userid` = 1');
check(city_bent_take(1, 2, 'lots') !== null, 'nor an administrator');
[$x, $y] = $folk;
$don(2, $x);
$was = $worth(2);
check(city_bent_take($y, 2, 'some') !== null, 'nor somebody who is not Don');
check(city_bent_take($x, 2, 'some') === null && hall_state(true)[2]['fund'] === 9600000, 'a resident in the office may');
check(city_bent_take($x, 2, 'some') !== null, 'but not twice in a day');
$b = $db->row('SELECT * FROM `v4_city_bent` ORDER BY `id` DESC LIMIT 1');
check((int)$b['amount'] === 400000 && (int)$b['odds'] === 30 && city_bent_look((int)$b['id'], time(), false) === false && hall_state(true)[2]['don'] === $x, 'and may get away with it', $b);
$db->exec('UPDATE `v4_city_bent` SET `at` = 1');
$db->exec("UPDATE `v4_resident_means` SET `saved` = 5000000 WHERE `userid` = ?", [$x]);
check(city_bent_take($x, 2, 'bit') === null, 'they try again');
$id = $one('SELECT MAX(`id`) FROM `v4_city_bent`');
$left = hall_state(true)[2]['fund'];
$sum = $one('SELECT `amount` FROM `v4_city_bent` WHERE `id` = ?', [$id]);
check(city_bent_look($id, time(), true) === true && hall_state(true)[2]['don'] === 0 && hall_state()[2]['fund'] === $left + $sum && $one('SELECT `ousted` FROM `v4_hall_terms` WHERE `city` = 2 AND `week` = ?', [$week]) > 0, 'and are found out: out of the office, and the money is back', [hall_state()[2], $left, $sum, $db->row('SELECT * FROM `v4_city_bent` WHERE `id` = ?', [$id])]);
check(city_bent_look($id, time(), true) === false, 'once');
check($one("SELECT COUNT(*) FROM `v4_power_log` WHERE `kind` = 'bent'") === 1, 'the city hears of it');

echo "\n# residents in the office\n";
$db->exec('DELETE FROM `v4_city_projects`');
$db->exec('DELETE FROM `v4_city_bent`');
$db->exec("UPDATE `v4_residents` SET `temper` = 'kind' WHERE `userid` = ?", [$y]);
$don(2, $y);
$fund(2, 30000000);
$got = [];
$u = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$y]);
for ($i = 0; $i < 60; $i++) {
    $got[] = $db->transaction(fn (): string => city_resident_signs($y, 2, 'lamp', 'kind', $u, hall_state()[2]['fund'], time()));
}
$got = array_values(array_filter($got));
check(count($got) >= 3 && $got[0] === 'share' && array_diff($got, ['share', 'ward', 'bread', 'carnival']) === [], 'somebody kind, of the Low Lamp: a share, a hospital, bread', $got);
check(!in_array('bent', $got, true), 'and never a hand in the till');
$fund(2, 900000);
check(city_resident_signs($y, 2, 'lamp', 'kind', $u, 900000, time()) === '', 'with thousands they buy lamps');
$bar = harrow_order_bar('project', 2, 'wall');
check($bar !== null && str_contains($bar, 'fund does not hold'), 'Old Man Harrow cannot order what the fund cannot pay', $bar);

echo "\n# one of the Twelve is Don, and there is an old man with a vault\n";
$db->exec('DELETE FROM `v4_city_projects`');
$ai = 3;
$db->exec("INSERT INTO `v4_cast` (`key`, `userid`, `state`, `notes`, `things`, `page_text`) VALUES ('nina', 3, 'here', '', '', '') ON DUPLICATE KEY UPDATE `userid` = 3, `state` = 'here'");
setting_put('cast_ids', '3');
setting_put('cast_on', '1');
$db->exec('UPDATE `users` SET `money` = 1000000, `bankmoney` = 99000000 WHERE `userid` = 3');
$db->exec('INSERT IGNORE INTO `v4_harrow` (`id`) VALUES (1)');
$db->exec('UPDATE `v4_harrow` SET `vault` = 20000000 WHERE `id` = 1');
harrow(true);
$don(2, $ai);
$fund(2, 1000000);
$vault = fn (): int => $one('SELECT `vault` FROM `v4_harrow` WHERE `id` = 1');
$has = fn (): int => $one('SELECT `money` + `bankmoney` FROM `users` WHERE `userid` = 3');
check(city_ask(2, 'own', 500000, 'Please.') !== null && city_put(2, 2, 200000) !== null, 'a player can neither ask him nor use this door');
check(city_put($ai, 1, 200000) !== null && city_put($ai, 2, 30000000) !== null && city_put($ai, 2, -5) !== null && $has() === 100000000, 'nor can one of the Twelve elsewhere, or with more than a fifth of what they have');
check(city_put($ai, 2, 15000000) === null && $has() === 85000000 && $one('SELECT `money` FROM `users` WHERE `userid` = 3') === 0 && hall_state(true)[2]['fund'] === 16000000, 'their own money goes in, the pocket first');
check(city_put($ai, 2, 6000000) !== null && city_put($ai, 2, 5000000) === null, 'a fifth in a day, counted together');
check(city_ask($ai, 'city', 500, 'x y') !== null && city_ask($ai, 'moon', 500000, 'x y') !== null && city_ask($ai, 'city', 500000, ' ') !== null, 'a letter has a sum, a purpose and a reason');
$ev = $one('SELECT COUNT(*) FROM `events` WHERE `evUSER` = 1');
check(city_ask($ai, 'city', 6000000, 'Beds, and somebody awake beside them.') === null && city_asks_waiting() === 1 && $one('SELECT COUNT(*) FROM `events` WHERE `evUSER` = 1') === $ev + 1, 'they ask, and he hears of it');
check(str_contains((string)city_ask($ai, 'own', 500000, 'And me.'), 'has your last letter'), 'one letter at a time');
$id = $one('SELECT MAX(`id`) FROM `v4_city_asks`');
$r = city_ask_answer($id, 30000000, 1);
check(!$r['ok'] && $vault() === 20000000 && hall_state(true)[2]['fund'] === 21000000 && city_asks_waiting() === 1, 'he cannot give what is not there, and the letter stays', $r);
$r = city_ask_answer($id, 7000000, 1);
check($r['ok'] && $vault() === 13000000 && hall_state(true)[2]['fund'] === 28000000 && $has() === 80000000 && city_asks_waiting() === 0, 'he gives another sum than they asked: out of the vault and into the fund, to the dollar', $r);
check(!city_ask_answer($id, 7000000, 1)['ok'] && $vault() === 13000000, 'once');
check(str_contains(implode(' ', city_twelve_desk('nina', $db->row('SELECT * FROM `users` WHERE `userid` = 3'), 2, 28000000, time())), 'has sent $7,000,000'), 'and they are told to build something');
check(city_ask($ai, 'own', 500000, 'Something for me.') !== null, 'nobody asks twice in a day');
$db->exec('UPDATE `v4_city_asks` SET `at` = `at` - 200000, `done` = `done` - 200000');
check(city_ask($ai, 'own', 3000000, 'Something for me.') === null && city_ask_all(1)['ok'] && $has() === 83000000 && $vault() === 10000000, 'their own business: into their bank');
$db->exec('UPDATE `v4_city_asks` SET `at` = `at` - 200000, `done` = `done` - 200000');
check(city_ask($ai, 'city', 3000000, 'More.') === null && city_ask_answer($one('SELECT MAX(`id`) FROM `v4_city_asks`'), 0, 1)['ok'] && $vault() === 10000000 && $one('SELECT `state` FROM `v4_city_asks` ORDER BY `id` DESC LIMIT 1') === 2, 'and no is an answer');

echo "\n# the clerk\n";
$again();
$m = [];
check(city_clerk($m) === ['nina' => 'signed'] && $one('SELECT COUNT(*) FROM `v4_city_projects` WHERE `who` = 3') === 1 && $db->value('SELECT `kind` FROM `v4_city_projects` WHERE `who` = 3') === 'academy', 'signs for what they want most');
check(city_clerk($m) === ['nina' => ''], 'and not again the same morning');
$db->exec('UPDATE `v4_city_projects` SET `at` = `at` - 40000');
$fund(2, 100000);
$own = $has();
check(city_clerk($m) === ['nina' => 'put'] && $has() < $own && hall_state(true)[2]['fund'] > 100000, 'with nothing in the fund one puts in their own');
$fund(2, 100000);
$db->exec("UPDATE `v4_city_asks` SET `at` = `at` - 200000, `done` = `done` - 200000");
$db->exec("UPDATE `v4_cast` SET `key` = 'silas' WHERE `userid` = 3");
$own = $has();
check(city_clerk($m) === ['silas' => 'asked'] && $has() === $own && str_contains((string)$db->value('SELECT `line` FROM `v4_city_asks` ORDER BY `id` DESC LIMIT 1'), 'A modest sum for a trade hall in Saltgate'), 'and another writes to the old man first', $db->row('SELECT * FROM `v4_city_asks` ORDER BY `id` DESC LIMIT 1'));
check(city_clerk($m) === ['silas' => ''] && $has() === $own, 'and waits for the answer');
$db->exec('UPDATE `v4_city_asks` SET `at` = 1 WHERE `state` = 0');
setting_put('cast_on', '0');
check(city_clerk($m) === [] && city_asks_waiting() === 0, 'an old letter is given up, and with the Twelve switched off the clerk does nothing');
check(array_keys(MCC_ASK_LINES) === array_intersect(array_keys(MCC_ASK_LINES), array_keys(MCC_CAST)) && count(MCC_ASK_LINES) === count(MCC_CAST), 'each of them has a hand of their own');
$db->exec('DELETE FROM `v4_cast` WHERE `userid` = 3');
setting_put('cast_ids', '');

$log = (string)file_get_contents($errors);
check(trim($log) === '', 'and nothing in the error log', $log);
echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
