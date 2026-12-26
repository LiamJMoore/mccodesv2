<?php
/**
 * LMCodes: the Eye below the pages: that an hour is counted right and once, what is unusual in it, how it is wound back, and what is kept from players.
 * tests/v4/eye.py runs this against a fresh game:  php tests/v4/eye_engine.php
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
$check = function (bool $ok, string $what, mixed $more = null) use (&$failed): void {
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $more === null ? '' : "\n      " . substr((string)json_encode($more, JSON_INVALID_UTF8_SUBSTITUTE), 0, 500)) . "\n";
    $failed += $ok ? 0 : 1;
};
$one = fn (string $sql, array $p = []): int => (int)$db->value($sql, $p, 0);
$hour = intdiv(time(), 3600) - 1;
[$from, $until] = [$hour * 3600, $hour * 3600 + 3600];
$cell = fn (int $h, int $city, string $col): mixed => $db->value("SELECT `{$col}` FROM `v4_eye_city` WHERE `hour` = ? AND `city` = ?", [$h, $city]);

echo "# an hour, counted\n";
$check($hour > 0 && eye_hours(0, true) === [0, 0, 0] && eye_at($hour, true) === null, 'a new game has no hours yet, and says so');
$db->exec("UPDATE `settings` SET `conf_value` = '60' WHERE `conf_name` = 'resident_target'");
resident_move_in(60);
$ids = array_map(intval(...), array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
$db->exec('UPDATE `users` SET `location` = 1, `hospital` = 0, `jail` = 0 WHERE `user_level` = 0');
$db->exec('UPDATE `users` SET `location` = 2 WHERE `userid` IN (' . implode(',', array_slice($ids, 0, 20)) . ')');
$db->exec('UPDATE `users` SET `hospital` = 9 WHERE `userid` IN (' . implode(',', array_slice($ids, 0, 5)) . ')');
$db->exec('UPDATE `users` SET `jail` = 9 WHERE `userid` IN (' . implode(',', array_slice($ids, 5, 3)) . ')');
$folk = [1 => count($ids) - 20, 2 => 20];                                                // and not those who fight in the Battle Tent
$db->exec('DELETE FROM `v4_resident_news`');
$db->exec('DELETE FROM `v4_travellers`');
$db->exec('DELETE FROM `v4_big_flows`');
$db->exec('DELETE FROM `v4_power_log`');
foreach ([$from - 1, $from, $from + 5, $until - 1, $until] as $at) {                    // the first and the last are not of this hour
    $db->insert('v4_resident_news', ['at' => $at, 'kind' => 'fight', 'a' => $ids[0], 'b' => $ids[1], 'city' => 2, 'text' => 'x']);
    $db->insert('v4_big_flows', ['at' => $at, 'city' => 1, 'kind' => 'test', 'a' => 'u', 'b' => 'u', 'money' => 1000]);
}
foreach (array_slice($ids, 0, 4) as $i => $id) {
    $db->insert('v4_travellers', ['userid' => $id, 'trips' => 1, 'origin' => 1, 'city' => 2, 'landed' => $from + $i]);
}
$db->insert('v4_travellers', ['userid' => 2, 'trips' => 1, 'origin' => 3, 'city' => 2, 'landed' => $from + 9]);                  // a player
$db->insert('v4_wars', ['id' => 901, 'a' => 1, 'b' => 2, 'started' => $from, 'ended' => $from + 30, 'state' => 'draw']);           // it ended within the hour
foreach ([[$ids[0], $ids[1]], [$ids[0], 2], [2, $ids[1]]] as [$w, $l]) {
    $db->insert('v4_war_hits', ['war' => 901, 'at' => $from + 20, 'side' => 'a', 'points' => 1, 'winner' => $w, 'loser' => $l, 'city' => 2]);
}
$m = [];
$check(eye_due($m) && !eye_due(['eye' => [$hour, 0]]) && eye_due(['eye' => [$hour, 2]]), 'an hour that has ended is due, once, and one that was begun is finished');
$rev = $one("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_eye_rev'");
foreach (MCC_EYE_PARTS as $i => $part) {
    if ($part === 'sum') {
        $check(eye_hours(0, true) === [0, 0, 0], 'half an hour is not shown');
    }
    eye_part($hour, $part);
}
$check($one("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_eye_rev'") === $rev + 1, 'open pages are told once');
$check((int)$cell($hour, 1, 'folk') === $folk[1] && (int)$cell($hour, 2, 'folk') === 20, 'residents by city', [$cell($hour, 1, 'folk'), $folk]);
$check([(int)$cell($hour, 2, 'ward'), (int)$cell($hour, 2, 'cells')] === [5, 3], 'hospital and cells');
$check((int)$cell($hour, 2, 'fights') === 3 && (int)$cell($hour, 1, 'moved') === 3000, 'fights and money of this hour, and not of the next or the one before', [$cell($hour, 2, 'fights'), $cell($hour, 1, 'moved')]);
$check($db->all('SELECT `a`, `b`, `n` FROM `v4_eye_route` WHERE `hour` = ?', [$hour]) == [['a' => 1, 'b' => 2, 'n' => 4]], 'four residents went one way, and the player who went another is on no line', $db->all('SELECT * FROM `v4_eye_route`'));
$check((int)$cell($hour, 2, 'hits') === 1, 'a blow between residents counts, and one with a player in it is not told', $cell($hour, 2, 'hits'));
$was = $db->all('SELECT * FROM `v4_eye_city` ORDER BY `hour`, `city`');
foreach (MCC_EYE_PARTS as $part) {
    eye_part($hour, $part);
}
$check($was == $db->all('SELECT * FROM `v4_eye_city` ORDER BY `hour`, `city`') && $one('SELECT COUNT(*) FROM `v4_eye_route`') === 1, 'counted twice it is the same hour');
$m = ['eye' => [$hour - 5, 0]];
for ($i = 0; $i < 20 && eye_due($m); $i++) {
    eye_count($m);
}
$check($m['eye'][1] === 0 && $m['eye'][0] >= $hour && $i <= count(MCC_EYE_PARTS), 'the step gets to the end of it, and does not make up the hours it missed', $m);

echo "# what is unusual\n";
$check(eye_middle([]) === 0.0 && eye_middle([5, 1, 3]) === 3.0 && eye_middle([4, 1]) === 2.5, 'the one in the middle');
$check(eye_steps(99.0, [1, 1, 1, 1], 1.0) === 0.0, 'four days are too few to know what is usual');
$check(eye_steps(40.0, [40, 41, 39, 40, 42], 5.0) === 0.0, 'forty where it is always forty is nothing');
$check(eye_steps(150.0, [0, 0, 0, 0, 0], 0, true) < 0.1 && eye_steps(1e6, [0, 0, 0, 0, 0], 0, true) > 3, 'a hundred and fifty is no news where nothing moves, and a million is');
$check(eye_steps(40.0, [4, 5, 6, 5, 4], 5.0) >= 3 && eye_steps(1.0, [60, 61, 59, 60, 62], 5.0) <= -3, 'forty where it is mostly five is something, and so is one where it is mostly sixty');
$check(abs(eye_steps(1e6, [1e6, 1.1e6, 0.9e6, 1e6, 1e6], 0, true)) < 0.1 && eye_steps(5e7, [1e6, 1.1e6, 0.9e6, 1e6, 1e6], 0, true) > 3, 'money counts by how many times as much it is');
$db->exec('DELETE FROM `v4_eye_city`');
$db->exec('DELETE FROM `v4_eye_route`');
$db->exec('DELETE FROM `v4_eye_hour`');
$row = fn (int $h, int $city, array $c): int => (int)$db->exec('INSERT INTO `v4_eye_city` (`hour`, `city`, `' . implode('`, `', array_keys($c)) . '`) VALUES (?, ?, ' . implode(', ', array_fill(0, count($c), '?')) . ')', [$h, $city, ...array_values($c)]);
for ($d = 0; $d <= 15; $d++) {
    $row($hour - 24 * $d, 1, ['fights' => 40 + $d % 3, 'folk' => 1000, 'sick' => $d === 0 ? 50 : 0]);
    $row($hour - 24 * $d, 2, ['fights' => $d === 0 ? 44 : 5 + $d % 2, 'folk' => 300]);
}
$db->insert('v4_power_log', ['at' => $until - 60, 'field' => 'hall', 'kind' => 'test', 'weight' => 3, 'city' => 3, 'line' => 'Something public happened']);
$db->insert('v4_power_log', ['at' => $until - 60, 'field' => 'hall', 'kind' => 'test', 'weight' => 1, 'city' => 3, 'line' => 'Something small happened']);
$db->insert('v4_power_log', ['at' => $until + 60, 'field' => 'hall', 'kind' => 'test', 'weight' => 3, 'city' => 3, 'line' => 'Something later happened']);
$feed = eye_odd($hour);
$said = implode('|', array_column($feed, 'say'));
$check(str_contains($said, '44 fights in ' . city_name(2)) && !str_contains($said, 'fights in ' . city_name(1)), 'the city that has 44 fights and mostly 5 is in the list, and the one that always has 40 is not', $said);
$check(str_contains($said, 'Something public happened.') && !str_contains($said, 'small') && !str_contains($said, 'later'), 'so is the public record, but not its small print nor the hour after', $said);
$check(array_column($feed, 'odd') === (function (array $o): array { rsort($o); return $o; })(array_column($feed, 'odd')) && count($feed) <= 2 * MCC_EYE_FEED, 'the most unusual comes first');
$check((int)$cell($hour, 2, 'odd') > 60 && (int)$cell($hour, 1, 'odd') > 0, 'and the map knows where to point');

echo "# winding back\n";
$put = fn (int $h): bool => $db->exec('REPLACE INTO `v4_eye_hour` (`hour`, `at`, `folk`, `fights`, `head`, `feed`) VALUES (?, ?, 1300, ?, \'\', ?)', [$h, ($h + 1) * 3600, 45, json_encode($h === $hour ? $feed : [])]) !== null;
for ($d = 0; $d <= 30; $d++) {
    $put($hour - 24 * $d);
}
$check(eye_hours(0, true) === [$hour - 720, $hour, $hour] && eye_hours(0, false) === [$hour - 24 * MCC_EYE_SEEN, $hour, $hour], 'administrators go back as far as there is, players two weeks', [eye_hours(0, true), eye_hours(0, false)]);
$check(eye_hours($hour - 30, true)[2] === $hour - 48 && eye_hours($hour + 99, true)[2] === $hour && eye_hours(5, false)[2] === $hour - 24 * MCC_EYE_SEEN, 'an hour nobody counted is the one before it, and there is no way past either end', eye_hours($hour - 30, true));
$db->exec('DELETE FROM `v4_eye_hour` WHERE `hour` = ?', [$hour - 24 * MCC_EYE_SEEN]);
$check(eye_hours(5, false) === [$hour - 24 * (MCC_EYE_SEEN - 1), $hour, $hour - 24 * (MCC_EYE_SEEN - 1)], 'and the first of the two weeks is one that was counted', eye_hours(5, false));
$a = eye_at($hour, true);
$p = eye_at($hour, false);
$check($a['cities'][1]['sick'] === 50 && !array_intersect(MCC_EYE_KEPT, array_keys($p['cities'][1])) && !isset($p['all']['sick']), 'players are not told of sickness, of how many players there are, or where to look');
$check(str_contains(implode('|', array_column($a['feed'], 'say')), 'carrying it') && !str_contains(json_encode($p), 'carrying it'), 'nor in the list');
$check(count(eye_line('fights', $hour - 720)) === 30 && count(eye_line('fights', $hour - 720, 10)) <= 10 && eye_line('sick', 0) === [], 'the curve');
$row($hour - 24 * (MCC_EYE_KEEP + 2), 1, ['folk' => 1]);
$put($hour - 24 * (MCC_EYE_KEEP + 2));
foreach (MCC_EYE_PARTS as $part) {
    eye_part($hour, $part);
}
$check($one('SELECT MIN(`hour`) FROM `v4_eye_city`') >= $hour - 24 * MCC_EYE_KEEP && $one('SELECT MIN(`hour`) FROM `v4_eye_hour`') >= $hour - 24 * MCC_EYE_KEEP, 'what is older than ' . MCC_EYE_KEEP . ' days goes');

echo "# the next vote\n";
$noon = (int)strtotime('next wednesday 12:00');
foreach ([[1, hall_next_week($noon)], [2, hall_next_week($noon)], [2, hall_snap_key(77)]] as $i => [$city, $week]) {
    $db->insert('v4_hall_candidates', ['week' => $week, 'city' => $city, 'userid' => $ids[$i]]);
}
$check(eye_standing($noon) === [1 => '1 name is on the posters for Monday', 2 => '1 name is on the posters for Monday'], 'who stands on Monday', eye_standing($noon));
$set['engine_hall_snap'] = '77:' . $noon . ':' . ($noon + 1800) . ':' . ($noon + 3600) . ':2,3';
$got = eye_standing($noon);
$check($got[1] === '1 name is on the posters for Monday' && $got[2] === 'A Don is being chosen today, by 13:00, out of 1 name' && str_ends_with($got[3], 'nobody stands yet'), 'and in the cities where an election was called for today, that one', $got);
unset($set['engine_hall_snap']);

echo "# what it is written with\n";
$check(json_decode(eye_json(['a' => "Caf\xe9 <b>", 'b' => "Caf\u{e9}"]), true) === ['a' => "Caf\u{e9} <b>", 'b' => "Caf\u{e9}"] && !str_contains(eye_json(['<script>']), '<'), 'text of both kinds goes out as JSON, and nothing in it closes a tag');
$check(array_values(array_diff(array_keys(MCC_EYE_LAYERS), array_keys(eye_marks(1, ['wars' => 1, 'hits' => 2, 'moved' => 5, 'fights' => 1] + $a['cities'][1], $until)))) === ['ways'], 'every layer has a word beside the city');
$check(is_string(($GLOBALS['mcc_god_doors']['eye']['now'])()) && $GLOBALS['mcc_god_doors']['eye']['page'] === 'staff_eye.php', 'the door says what is behind it');
$check(array_diff(array_merge(array_values(MCC_EYE_ICONS), array_column(MCC_EYE_LAYERS, 1), ['ticket', 'crate', 'bolt', 'vault']), array_keys(MCC_ICONS)) === [], 'every picture there is one of');
$check($one('SELECT COUNT(*) FROM `v4_faults`') === 0, 'no faults', $db->all('SELECT * FROM `v4_faults` LIMIT 3'));
echo $failed ? "{$failed} failed\n" : "all good\n";
exit($failed ? 1 : 0);
