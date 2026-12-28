<?php
/**
 * LMCodes: an election called for today, below the pages: from the pull to a government, with the residents a new city has. tests/v4/snap.py runs this against a game with 1000 of them.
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
$errors = tempnam(sys_get_temp_dir(), 'snap');
ini_set('error_log', $errors);
/** The clock of the residents, from one time to another, a look every minute. */
$walk = function (int $from, int $to): array {
    $slow = 0.0;
    for ($t = $from; $t <= $to; $t += 60) {
        $m = ['strings_tidy' => PHP_INT_MAX];
        $began = hrtime(true);
        string_step($m, $t);
        $slow = max($slow, (hrtime(true) - $began) / 1e6);
    }
    return [$slow, $t];
};

echo "# late on a Sunday there is nothing left to win\n";
$zone = date_default_timezone_get();
$sunday = (int)strtotime('next monday', strtotime(date('Y-m-d'))) - 3600;
check(turf_week_left($sunday) === 3600 && MCC_VOTE_TAKES[1] + MCC_VOTE_LEFT > 3600, 'an hour before the count is too late to call one');
// and when this is run at such a time, or while the last posters for Monday go up, it is run somewhere the clocks say otherwise
$good = fn (): bool => turf_week_left() > 15 * 3600 && (turf_week_left() < 24 * 3600 || turf_week_left() > 32 * 3600);
foreach ([$zone, 'Etc/GMT+12', 'Etc/GMT-14', 'Etc/GMT+6', 'Etc/GMT-6'] as $z) {
    date_default_timezone_set($z);
    if ($good()) {
        break;
    }
}
hall_settle();
hall_state(true);

echo "\n# the city as its owner finds it on the first day\n";
check($one('SELECT COUNT(*) FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` WHERE `u`.`signedup` < ?', [time() - 86400]) === 0, 'everybody came today');
$can = array_column($db->all('SELECT `r`.`home`, COUNT(*) AS `n` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 AND `u`.`money` >= ? AND `u`.`level` >= ? GROUP BY `r`.`home`', [MCC_HALL_DEPOSIT, MCC_HALL_STAND_LEVEL]), 'n', 'home');
echo 'note  who has the deposit, by city: ' . json_encode($can) . "\n";
$db->exec('UPDATE `users` SET `level` = 40, `money` = 900000, `signedup` = 1, `jail` = 0, `hospital` = 0, `gang` = 0 WHERE `userid` IN (1, 2, 3)');
$db->exec('UPDATE `users` SET `location` = 3 WHERE `userid` IN (1, 2)');
$db->exec('UPDATE `users` SET `location` = 5 WHERE `userid` = 3');
$week = turf_week();
// a player has the seventh city, and somebody a player stands behind the eighth
$behind = $one('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 AND `home` = 8 LIMIT 1');
$old = $one('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 AND `home` = 2 LIMIT 1');
foreach ([7 => 3, 8 => $behind, 2 => $old, 4 => $one('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 AND `home` = 4 LIMIT 1')] as $city => $who) {
    $db->run("INSERT INTO `v4_hall_terms` (`city`, `week`, `userid`, `promise`, `policy`, `party`, `score`, `outof`, `tax`) VALUES (?, ?, ?, 'blind', 'port', 'gate', 5, 10, 9) ON DUPLICATE KEY UPDATE `userid` = VALUES(`userid`), `policy` = 'port', `promise` = 'blind', `party` = 'gate', `soul` = '', `tax` = 9, `ousted` = 0, `closed` = 0", [$city, $week, $who]);
}
$cols = array_column($db->all("SELECT `COLUMN_NAME` AS `c` FROM `information_schema`.`COLUMNS` WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'v4_king_patrons'"), 'c');
$db->insert('v4_king_patrons', array_intersect_key(['userid' => 3, 'climber' => $behind], array_flip($cols)));
$db->run("INSERT INTO `v4_harrow_tax` (`city`, `week`, `own`) VALUES (4, ?, 1)", [$week]);
hall_state(true);
$next = hall_next_week();
check(hall_stand(2, 'For Monday, as usual', 'wage', time() - (hall_posters_open(time(), 3) ? 0 : 86400)) === null && hall_vote(1, 2) === null, 'a player stands for next week, and has a vote');
$monday = $db->all('SELECT * FROM `v4_hall_candidates` WHERE `week` = ? UNION ALL SELECT `week`, `voter`, `city`, \'\', \'\', 0, `at`, 0, \'\' FROM `v4_hall_votes` WHERE `week` = ?', [$next, $next]);
$all = $one('SELECT SUM(`money`) FROM `users`') + $one('SELECT SUM(`balance`) FROM `v4_hall_fund`');

echo "\n# called, and called off\n";
$plan = string_plan('vote', ['strength' => 2]);
check($plan['why'] === null && $plan['title'] === 'An election in 12 cities' && str_contains(implode(' ', $plan['lines']), city_name(7)), 'twelve cities vote, and the two that belong to players do not', $plan);
check(!string_pull('vote', ['strength' => 9], 1)['ok'] && !string_pull('vote', [], 1)['ok'], 'it has to be said when');
$r = string_pull('vote', ['strength' => 2], 1);
$id = (int)($r['id'] ?? 0);
$key = hall_snap_key($id);
check($r['ok'] && hall_ahead(1) === $key && hall_ahead(7) === $next && hall_ahead(8) === $next && hall_snap() !== null, 'it is on in the twelve and not in the others', $r);
check($db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_hall_snap'") === $set['engine_hall_snap'] && $set['engine_hall_snap'] !== '', 'and every page can see it');
check(!string_pull('vote', ['strength' => 1], 1)['ok'], 'one at a time');
$walk(time(), time() + 300);
check($one('SELECT COUNT(*) FROM `v4_hall_candidates` WHERE `week` = ?', [$key]) >= 12, 'posters go up within minutes', $one('SELECT COUNT(*) FROM `v4_hall_candidates` WHERE `week` = ?', [$key]));
check(hall_stand(2, 'Today, then', 'port') === null, 'the same player can stand today as well');
check(string_stop($id) === null && hall_snap() === null && hall_ahead(1) === $next, 'it can be called off');
check($one('SELECT SUM(`money`) FROM `users`') + $one('SELECT SUM(`balance`) FROM `v4_hall_fund`') === $all, 'every deposit is back');
check($one('SELECT COUNT(*) FROM `v4_hall_candidates` WHERE `week` = ?', [$key]) === 0 && $db->all('SELECT * FROM `v4_hall_candidates` WHERE `week` = ? UNION ALL SELECT `week`, `voter`, `city`, \'\', \'\', 0, `at`, 0, \'\' FROM `v4_hall_votes` WHERE `week` = ?', [$next, $next]) === $monday, 'and Monday\'s ballot is as it was');

// the refunds are in, and somebody stands before the string has been put away
$r = string_pull('vote', ['strength' => 2], 1);
$s = string_get((int)$r['id']);
$old_page = $set['engine_hall_snap'];
string_vote_off($s, time());
$set['engine_hall_snap'] = $old_page;
$purse = $one('SELECT `money` FROM `users` WHERE `userid` = 2');
check(str_contains((string)hall_stand(2, 'One moment too late', 'port'), 'just closed') && $one('SELECT `money` FROM `users` WHERE `userid` = 2') === $purse, 'whoever stands a moment after it was called off is refused, and pays nothing');
$m = ['strings_tidy' => PHP_INT_MAX];
string_step($m, time() + 1);
check(string_get((int)$r['id'])['ended'] > 0, 'and the clock puts it away if nobody else did');
$set['engine_hall_snap'] = '';
// a player who was Don and was thrown out is in the city's books
$db->run("INSERT INTO `v4_hall_terms` (`city`, `week`, `userid`, `policy`, `ousted`) VALUES (6, ?, 1, 'port', 1) ON DUPLICATE KEY UPDATE `userid` = 1, `ousted` = 1", [$week]);
hall_state(true);
check(!isset(string_vote_cities()[6]) && isset(string_vote_cities()[1]), 'a city that threw a player out this week does not vote: that would strike them from its books');
$db->run('DELETE FROM `v4_hall_terms` WHERE `city` = 6 AND `week` = ?', [$week]);
$db->run('INSERT INTO `v4_hall_terms` (`city`, `week`) VALUES (6, ?)', [$week]);
hall_state(true);
$fav = fn (string $w): int => $one('SELECT COALESCE(SUM(`pts`), 0) FROM `v4_hall_favour` WHERE `week` = ? AND `userid` = 2', [$w]);

echo "\n# an hour of it\n";
$r = string_pull('vote', ['strength' => 2], 1);
$id = (int)($r['id'] ?? 0);
$key = hall_snap_key($id);
$snap = hall_snap();
[$t0, $t1] = [$snap['began'], $snap['ends']];
[$slow] = $walk($t0, $t0 + 600);
$had = [$fav($key), $fav($next)];
hall_favour(2, 3, array_key_first(hall_words()['crowds'][array_key_first(hall_crowds(3))]['deeds']), $t0 + 600);
check($fav($key) > $had[0] && $fav($next) > $had[1], 'what a player does for the city counts today, and for Monday as well', [$had, $fav($key), $fav($next)]);
check(hall_stand(2, 'A chair for everybody', 'wage', $t0 + 600) === null, 'a player puts up a poster');
check(str_contains((string)hall_stand(2, 'And another one', 'wage', $t0 + 601), 'already up'), 'one each');
$db->exec('UPDATE `users` SET `signedup` = ? WHERE `userid` = 3', [time()]);
check(str_contains((string)hall_stand(3, 'I am new here', 'wage', $t0 + 601), 'Nobody here knows you'), 'a player who came today still has to wait');
$db->exec('UPDATE `users` SET `signedup` = 1 WHERE `userid` = 3');
check(hall_vote(1, 2, $t0 + 700) === null && str_contains((string)hall_vote(1, 2, $t0 + 701), 'in this election'), 'a player has one vote in it');
$db->exec('UPDATE `users` SET `money` = 900000, `location` = 5 WHERE `userid` = 3');
check(str_contains((string)hall_stand(3, 'Two desks are better', 'wage', $t0 + 650), 'One desk each') && $one('SELECT `money` FROM `users` WHERE `userid` = 3') === 900000, 'whoever is Don of a city that does not vote cannot take a second one');
$rival = $one('SELECT `userid` FROM `v4_hall_candidates` WHERE `week` = ? AND `city` = 3 AND `userid` <> 2 LIMIT 1', [$key]);
check($rival > 0 && hall_vote(2, 2, $t0 + 702) === null, 'and so has whoever stands');
[$more] = $walk($t0 + 660, $t1 - 30);
check(hall_stand(3, 'Better late than never', 'wage', $t1 - 60) !== null && hall_posters_open($t1 - 60, 5) === false, 'the wall is closed towards the end');
$n = array_column($db->all('SELECT `city`, COUNT(*) AS `n` FROM `v4_hall_candidates` WHERE `week` = ? GROUP BY `city`', [$key]), 'n', 'city');
echo 'note  posters by city: ' . json_encode($n) . '; the longest step ' . round(max($slow, $more)) . " ms\n";
$many = array_filter(array_diff_key($can, [7 => 1, 8 => 1]), fn (int|string $x): bool => (int)$x >= 25);
check($many && !array_diff_key($many, $n) && array_sum($n) >= 12, 'every city of any size has names of its own on the wall', [$many, $n]);
$polls = array_column($db->all('SELECT `city`, SUM(`votes`) AS `n` FROM `v4_hall_polls` WHERE `week` = ? GROUP BY `city`', [$key]), 'n', 'city');
$homes = array_filter(array_diff_key(string_homes(), [7 => 1, 8 => 1]), fn (int|string $x): bool => (int)$x >= 10);
check(!array_diff_key($homes, $polls) && array_sum($polls) >= 300, 'and residents have voted wherever they live', $polls);
check(max($slow, $more) < 1500, 'no step is long', [$slow, $more]);
$before = $one('SELECT SUM(`money`) FROM `users`') + $one('SELECT SUM(`balance`) FROM `v4_hall_fund`') + $one('SELECT SUM(`deposit`) FROM `v4_hall_candidates` WHERE `week` = ? AND `settled` = 0', [$key]) - $one("SELECT COALESCE(SUM(`cost`), 0) FROM `v4_hall_works` WHERE `userid` = 0");

echo "\n# the count\n";
// two votes can lose to a street of residents, and now and then they do: here a hundred more players are behind them
$db->exec('INSERT INTO `v4_hall_votes` (`week`, `voter`, `city`, `candidate`, `at`) VALUES ' . implode(', ', array_map(fn (int $i): string => "('{$key}', " . (900000 + $i) . ", 3, 2, {$t0})", range(1, 100))));
// a player has gone and stood behind the Don of the second city since it was called
$king = $one('SELECT `userid` FROM `v4_hall_terms` WHERE `city` = 2 AND `week` = ?', [$week]);
$db->insert('v4_king_patrons', array_intersect_key(['userid' => 1, 'climber' => $king], array_flip($cols)));
$there = $db->all('SELECT `c`.`userid`, `u`.`money` FROM `v4_hall_candidates` AS `c` INNER JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid` WHERE `c`.`week` = ? AND `c`.`city` = 2', [$key]);
$m = ['strings_tidy' => PHP_INT_MAX];
$db->exec('UPDATE `v4_strings` SET `next` = ? WHERE `id` = ?', [$t1, $id]);
string_step($m, $t1);
$s = string_get($id);
check($s['phase'] === 'talks' && hall_snap() === null && $db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_hall_snap'") === '', 'it is counted, and the polls are closed', $s['phase']);
$state = hall_state(true);
$don = array_filter(array_column($state, 'don_name', null));
$res = array_filter($state, fn (array $c): bool => $c['don'] > 0 && resident_named($c['don_name']));
$race = array_filter($n, fn (int|string $x): bool => (int)$x >= 2);                  // with two of them on the wall the city's own people step back
check(count($race) >= 3 && !array_diff_key($race, [2 => 1, 3 => 1], $res), 'residents run every city where two of them stood', array_map(fn (array $c): string => $c['runs'], $state));
check($state[3]['don'] === 2 && $state[3]['policy'] === 'wage' && in_array('3', explode(',', $set['engine_hall_dons']), true), 'the player with the most behind them runs theirs', $state[3]['runs']);
check($state[7]['don'] === 3 && $state[8]['don'] === $behind && $state[7]['tax'] === 9, 'and nobody has touched the other two');
check($there && $state[2]['don'] === $king && $state[2]['tax'] === 9 && !array_filter($there, fn (array $c): bool => $one('SELECT `money` FROM `users` WHERE `userid` = ?', [$c['userid']]) !== (int)$c['money'] + MCC_HALL_DEPOSIT), 'the Don a player stood behind meanwhile stays, and whoever stood against them has their deposit back', [$king, $state[2]['don'], $there]);
check(($state[4]['don'] !== 0 || (!isset($race[4]) && $state[4]['soul'] !== '')) && $state[4]['tax'] === 0 && $state[4]['own'] === 0 && $one('SELECT COUNT(*) FROM `v4_harrow_tax` WHERE `city` = 4 AND `week` = ?', [$week]) === 0 && $state[4]['policy'] === $state[4]['own_policy'], 'whoever sits in the fourth starts with a clean desk', $state[4]);
check($one('SELECT SUM(`money`) FROM `users`') + $one('SELECT SUM(`balance`) FROM `v4_hall_fund`') === $before + $one("SELECT COALESCE(SUM(`cost`), 0) FROM `v4_hall_works` WHERE `userid` = 0") * -1, 'every deposit is in a pocket or a city fund');
check($one('SELECT COUNT(*) FROM `v4_hall_terms` WHERE `week` = ?', [$week]) === 14, 'one office for each city');
$terms = $db->all('SELECT * FROM `v4_hall_terms` WHERE `week` = ? ORDER BY `city`', [$week]);
$again = ['phase' => 'polls'] + $s;
check(string_vote_count($again, $t1 + 1) === 0 && $db->all('SELECT * FROM `v4_hall_terms` WHERE `week` = ? ORDER BY `city`', [$week]) === $terms, 'it is not counted twice');
$purse = $one('SELECT `money` FROM `users` WHERE `userid` = 3');
$set['engine_hall_snap'] = "{$id}:{$t0}:{$t1}:" . ($t1 + 9999) . ':5';              // a page that began before the count
check(str_contains((string)hall_stand(3, 'From an old page', 'wage', $t0 + 60), 'just closed') && hall_vote(3, 2, $t0 + 60) !== null && $one('SELECT `money` FROM `users` WHERE `userid` = 3') === $purse, 'a page from before it can neither stand nor vote, and pays nothing');
$set['engine_hall_snap'] = '';

echo "\n# the government\n";
$walk($t1 + 60, $t1 + 7500);
$s = string_get($id);
$gov = $db->row('SELECT * FROM `v4_hall_gov` WHERE `week` = ? ORDER BY `id` DESC LIMIT 1', [$week]);
check($gov !== null && (int)$gov['state'] === 1 && (int)$gov['head'] > 0 && (int)$gov['formed'] - $t1 < 7300, 'the Dons have one within two hours', $gov);
echo 'note  it took ' . round(((int)($gov['formed'] ?? 0) - $t1) / 60) . ' minutes: ' . ($gov['line'] ?? '') . "\n";
check($s['ended'] > 0 && $s['how'] === 'over' && count($s['st']['took']) >= 10, 'and the string is over, with who was elected', $s['how']);
$shown = string_shown($s);
check(str_contains(strings_card($shown, ''), 'Elected') && $shown['facts'][0][1] >= 12, 'the page has something to show for it', $shown['facts']);
foreach (['candidates', 'votes', 'favour', 'polls'] as $x) {
    $one("SELECT COUNT(*) FROM `v4_hall_{$x}` WHERE `week` = ?", [$key]) === 0 || check(false, "nothing is left in {$x}");
}
check($db->all('SELECT * FROM `v4_hall_candidates` WHERE `week` = ? UNION ALL SELECT `week`, `voter`, `city`, \'\', \'\', 0, `at`, 0, \'\' FROM `v4_hall_votes` WHERE `week` = ?', [$next, $next]) === $monday, 'Monday\'s ballot is still as it was');
check(hall_nominate(4) !== [] || !hall_posters_open(), 'and residents who came today put up posters for it too');
check($one("SELECT COUNT(*) FROM `v4_power_log` WHERE `kind` = 'elected' AND `field` = 'hall'") === count(array_diff_key($res, [2 => 1, 7 => 1, 8 => 1])) + 1, 'who won is on the record');

echo "\n# a second one, with a government, and a clock that stands still over a Monday\n";
$gate = string_bar('vote', ['strength' => 2]);
$player = string_player_governs(string_government());
check($player === ($gate !== null), 'it is only held back by a player in the government', [$player, $gate]);
$db->exec("UPDATE `v4_hall_terms` SET `stance` = 'out' WHERE `week` = ? AND `userid` IN (1, 2, 3)", [$week]);
hall_state(true);
if ((int)$gov['head'] <= 3) {
    $db->exec('UPDATE `v4_hall_gov` SET `head` = ? WHERE `id` = ?', [reset($res)['don'], (int)$gov['id']]);
}
$r = string_pull('vote', ['strength' => 1], 1);
check($r['ok'], 'it can be called while residents govern', $r);
$id = (int)($r['id'] ?? 0);
$snap = hall_snap();
$walk($snap['began'], $snap['began'] + 240);
$all = $one('SELECT SUM(`money`) FROM `users`') + $one('SELECT SUM(`deposit`) FROM `v4_hall_candidates` WHERE `week` = ?', [hall_snap_key($id)]);
$terms = $db->all('SELECT * FROM `v4_hall_terms` WHERE `week` = ? ORDER BY `city`', [$week]);
$m = ['strings_tidy' => PHP_INT_MAX];
string_step($m, time() + turf_week_left() + 86400);
check(string_get($id)['ended'] > 0 && hall_snap() === null && $one('SELECT SUM(`money`) FROM `users`') === $all, 'when the week is over before it is counted, nobody has won and everybody is paid back');
check($db->all('SELECT * FROM `v4_hall_terms` WHERE `week` = ? ORDER BY `city`', [$week]) === $terms, 'and the Dons are who they were');

echo "\n# a rigged one\n";
$set['cast_on'] = '0';
$no = string_bar('vote', ['strength' => 4]);
check($no !== null && str_contains($no, 'None of the Twelve') && string_bar('vote', ['strength' => 1]) === null, 'without the Twelve there is nobody to rig it for', $no);
setting_put('cast_on', '1');
for ($i = 0; $i < 40 && count(cast_ids()) < 12; $i++) {
    cast_move_in(time() + $i * 4000);
}
$ai = array_map(intval(...), cast_ids());
check(count($ai) === 12, 'the Twelve are here', count($ai));
$db->exec('UPDATE `users` SET `level` = 60, `money` = 5000 WHERE `userid` IN (' . implode(',', $ai) . ')');
$plan = string_plan('vote', ['strength' => 4]);
check($plan['why'] === null && str_starts_with($plan['title'], 'A rigged election') && str_contains(implode(' ', $plan['lines']), 'decided already'), 'the owner is told who will win', $plan);
$snapped = string_vote_cities();
$r = string_pull('vote', ['strength' => 4], 1);
$id = (int)($r['id'] ?? 0);
$key = hall_snap_key($id);
$up = array_column($db->all('SELECT `city`, `userid` FROM `v4_hall_candidates` WHERE `week` = ? AND `userid` IN (' . implode(',', $ai) . ')', [$key]), 'userid', 'city');
check($r['ok'] && count($up) === min(12, count($snapped)) && count(array_unique($up)) === count($up) && !array_diff_key($up, string_vote_cities()), 'their posters are up at once, one to a city', [$r, $up]);
$snap = hall_snap();
$walk($snap['began'], $snap['began'] + 240);
$db->exec('UPDATE `users` SET `location` = 1, `money` = 900000 WHERE `userid` = 1');
$db->exec("DELETE FROM `v4_king_patrons` WHERE `userid` = 1");
hall_state(true);
check(isset($up[1]) && hall_stand(1, 'An honest count, please', 'wage', $snap['began'] + 250) === null && $one('SELECT COUNT(*) FROM `v4_hall_candidates` WHERE `week` = ? AND `city` = 1 AND `userid` IN (' . implode(',', $ai) . ')', [$key]) === 0, 'where a player stands theirs comes down');
$walk($snap['began'] + 300, $snap['ends'] + 180);
$state = hall_state(true);
$lost = array_filter(array_diff_key($up, [1 => 1]), fn (mixed $who, int $city): bool => $state[$city]['don'] !== (int)$who, ARRAY_FILTER_USE_BOTH);
check($lost === [], 'they win everywhere else', [$lost, array_column($state, 'don')]);
check(!in_array($state[1]['don'], $ai, true), 'and not where the player stood', $state[1]['runs']);
$gov = $db->row('SELECT * FROM `v4_hall_gov` WHERE `week` = ? ORDER BY `id` DESC LIMIT 1', [$week]);
check($gov !== null && (int)$gov['state'] === 1 && in_array((int)$gov['head'], $ai, true) && in_array($gov['kind'], ['alone', 'minority'], true) && (int)$set['engine_hall_head'] === (int)$gov['head'], 'one of them is Don of Dons', $gov);
check($one('SELECT COUNT(*) FROM `users` WHERE `money` <> 5000 AND `userid` IN (' . implode(',', $ai) . ')') === 0, 'no deposit is paid back that was never paid');
$far = array_filter($up, fn (int $city): bool => $city > 10, ARRAY_FILTER_USE_KEY);
$who = (int)reset($far);
$ir = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$who]);
check($far !== [] && hall_set_tax($who, (int)array_key_first($far), 2) === null, 'and a city none of them could walk into is run from outside');
check($state[7]['don'] === 3, 'the player who has a city has it still');
$log = trim((string)file_get_contents($errors));
check($log === '', 'nothing went wrong on the way', substr($log, 0, 600));
@unlink($errors);
echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
