<?php
/**
 * LMCodes: your block, below the page (engine/mods/AmongBlock.php). tests/v4/among_block.py runs this against a fresh game:  php tests/v4/among_block_engine.php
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
[$me, $twin, $other] = [2, 3, 4];
$was_log = ini_set('error_log', $trouble = tempnam(sys_get_temp_dir(), 'mcc'));
resident_set('resident_target', '40');
for ($n = 0; $n < 40; $n++) {
    resident_arrive($n);
}
$ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
$in = implode(', ', $ids);
check(count($ids) === 40, 'forty residents have moved in', count($ids));
$hour = (int)date('G');
// ten of them on one street of the first city, two at each number from 80 to 84. The others live in the second city
$db->exec('UPDATE `v4_residents` SET `home` = 2, `flat` = NULL, `rival` = 0, `starts` = ?, `came` = ?, `temper` = \'kind\', `trade` = \'docks\', `doing` = \'\', `did_at` = 0', [($hour + 20) % 24, $now - 90 * 86400]);
$db->exec("UPDATE `users` SET `location` = 2, `jail` = 0, `hospital` = 0, `gang` = 0, `level` = 10, `money` = 5000 WHERE `userid` IN ({$in})");
$ten = array_slice($ids, 0, 10);
foreach ($ten as $i => $id) {
    $db->exec('UPDATE `v4_residents` SET `home` = 1, `flat` = ? WHERE `userid` = ?', [80 + intdiv($i, 2), $id]);
    $db->exec('UPDATE `users` SET `location` = 1, `username` = ? WHERE `userid` = ?', ['Neighbour ' . chr(65 + $i) . ' (resident)', $id]);
}
$db->exec("UPDATE `users` SET `location` = 1, `laston` = ?, `level` = 10, `money` = 10000, `energy` = 40, `maxenergy` = 100, `jail` = 0, `hospital` = 0, `lastip` = CONCAT('10.9.', `userid`, '.1'), `lastip_login` = '', `last_login` = 0 WHERE `userid` IN (2, 3, 4)", [$now]);
foreach (['v4_among_me', 'v4_among_news', 'v4_among_hand', 'v4_among_memory', 'v4_resident_bonds', 'v4_resident_news', 'v3_ledger'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}
$place = function (int $player, int $lot = 80, int $wide = 5) use ($db, $now): void {
    $db->exec('DELETE FROM `v4_among_me` WHERE `userid` = ?', [$player]);
    $db->insert('v4_among_me', ['userid' => $player, 'next' => $now + 799, 'city' => 1, 'lot' => $lot, 'wide' => $wide, 'moved' => $now - 40 * 86400, 'taken' => $now - 40 * 86400, 'seen' => '', 'at' => 0]);
};
$place($me);
$news = fn (): array => array_column($db->all('SELECT `resident`, CONCAT(`kind`, \': \', `text`) AS `t` FROM `v4_among_news` WHERE `userid` = 2 ORDER BY `id`'), 't', 'resident');
$turn = function () use ($db, $me, $now): int {
    static $later = 5;
    $was = $db->num_queries;
    among_block_turn($me, $now + $later++);
    return $db->num_queries - $was;
};
$user = fn (int $id): array => $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$id]);
$post = fn (int $player, string $do, int $who = 0): string => among_block_post($user($player), ['do' => $do, 'who' => (string)$who]);
$bond = fn (int $who, int $player = 2): int => (int)resident_bond_of($who, $player)['standing'];
$tomorrow = fn () => $db->exec("UPDATE `v4_among_hand` SET `day` = DATE_SUB(`day`, INTERVAL 1 DAY)");

echo "Who lives there\n";
$people = among_block_people($me, among_me($me));
check(array_keys($people) === $ten && $people[$ten[0]]['lot'] === 80 && $people[$ten[9]]['lot'] === 84, 'everybody at those numbers, by the door, and nobody else', array_keys($people));
check(array_keys(among_block_people($me, among_me($me))) === $ten, 'and the same ones when it is asked again');
$db->exec('UPDATE `v4_residents` SET `state` = 0 WHERE `userid` = ?', [$ten[4]]);
check(!isset(among_block_people($me, among_me($me))[$ten[4]]), 'somebody who has left the city does not');
$db->exec('UPDATE `v4_residents` SET `state` = 1 WHERE `userid` = ?', [$ten[4]]);
$db->exec("UPDATE `v4_residents` SET `home` = 1, `flat` = 81 WHERE `userid` IN ({$in})");
check(count(among_block_people($me, among_me($me))) === MCC_BLOCK_MOST, 'never more than so many on the page', count(among_block_people($me, among_me($me))));
$block = among_me($me);
$door = among_block_door($block);
check(among_block_fit($block, 40) && $block['wide'] < 5 && among_block_door(among_me($me)) === $door && among_me($me)['wide'] === $block['wide'], 'a block that has filled up gets shorter, round the player\'s own door', [$block, $door]);
$db->exec('UPDATE `v4_residents` SET `home` = 2, `flat` = NULL WHERE `userid` NOT IN (' . implode(', ', $ten) . ')');
foreach ($ten as $i => $id) {
    $db->exec('UPDATE `v4_residents` SET `flat` = ? WHERE `userid` = ?', [80 + intdiv($i, 2), $id]);
}
$ok = true;
foreach ([[80, 1, 2], [0, 3, 1], [950, 10, 3], [100, 300, 60], [480, 900 - 480, 5]] as [$lot, $wide, $n]) {
    $place($me, $lot, $wide);
    $block = among_me($me);
    $door = among_block_door($block);
    among_block_fit($block, $n);
    $ok = $ok && $block['lot'] >= 0 && $block['lot'] + $block['wide'] <= MCC_AMONG_LOTS && $door >= $block['lot'] && $door < $block['lot'] + $block['wide'] && among_block_door($block) >= $block['lot'] && among_block_door($block) < $block['lot'] + $block['wide'];
}
check($ok, 'however it is made to fit, it stays in the city and keeps their door', $block);
$place($me);
$block = among_me($me);
check(!among_block_fit($block, 14), 'and one that is right is left alone');

echo "Players on the street\n";
$place($twin, 100, 3);
$place($other, 160, 3);
$there = among_block_players($me, among_me($me));
check(array_keys($there) === [$twin] && $there[$twin]['door'] >= 100, 'whoever has rooms on the same street, and not from the next one', array_keys($there));
check(array_keys(among_block_players($twin, among_me($twin))) === [$me], 'and each sees the other');
$db->exec('UPDATE `users` SET `fedjail` = 1 WHERE `userid` = 3');
check(among_block_players($me, among_me($me)) === [], 'not somebody whom staff have shut away');
$db->exec('UPDATE `users` SET `fedjail` = 0 WHERE `userid` = 3');
$db->insert('blacklist', ['bl_ADDER' => 3, 'bl_ADDED' => 2, 'bl_COMMENT' => '']);
check(among_block_players($me, among_me($me)) === [], 'nor somebody who wants nothing to do with them');
$db->exec('DELETE FROM `blacklist` WHERE `bl_ADDER` = 3');
$db->exec("INSERT INTO `v3_perks` (`userid`, `perk`, `value`) VALUES (3, 'unnamed', '1')");
check(among_block_players($me, among_me($me)) === [], 'nor somebody who asked not to be named');
$db->exec("DELETE FROM `v3_perks` WHERE `userid` = 3 AND `perk` = 'unnamed'");
$on = function () use ($db, $me, $twin): array {                       // [on the list, anywhere on the page: the drawn windows are on it]
    $row = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$me]);
    return [isset(among_block_players($me, among_me($me))[$twin]), str_contains(among_block_page($row, among_me($me), 'x'), "viewuser.php?u={$twin}'")];
};
check($on() === [true, true], 'with nothing against it they are on the list and on the page', $on());
foreach ([
    'a price on their head' => ["INSERT INTO `v3_bounties` (`target`, `placer`, `amount`, `status`, `placed`, `ends`) VALUES (3, 4, 500, 'open', {$now}, {$now} + 86400)", 'DELETE FROM `v3_bounties` WHERE `target` = 3'],
    'who lies low' => ['INSERT INTO `v4_heat` (`userid`, `low_until`) VALUES (3, ' . ($now + 9000) . ') ON DUPLICATE KEY UPDATE `low_until` = VALUES(`low_until`)', 'UPDATE `v4_heat` SET `low_until` = 0 WHERE `userid` = 3'],
    'with a false trail' => ['INSERT INTO `v4_covers` (`userid`, `trail_until`) VALUES (3, ' . ($now + 9000) . ') ON DUPLICATE KEY UPDATE `trail_until` = VALUES(`trail_until`)', 'UPDATE `v4_covers` SET `trail_until` = 0 WHERE `userid` = 3'],
    'on the road' => ['INSERT INTO `v3_travel` (`userid`, `arrives`) VALUES (3, ' . ($now + 9000) . ')', 'DELETE FROM `v3_travel` WHERE `userid` = 3'],
    'who never took rooms' => ['UPDATE `v4_among_me` SET `taken` = 0 WHERE `userid` = 3', "UPDATE `v4_among_me` SET `taken` = {$now} WHERE `userid` = 3"],
] as $what => [$do, $undo]) {
    $db->exec($do);
    $hid = $on();
    $db->exec($undo);
    check($hid === [false, false] && $on() === [true, true], "nobody is told where somebody lives {$what}", $hid);
}
$db->exec('DELETE FROM `v4_among_me` WHERE `userid` = 3');
$city = $one('SELECT `location` FROM `users` WHERE `userid` = 3');
among_wake($twin);
$found = among_me($twin);
$db->exec('UPDATE `users` SET `location` = 2 WHERE `userid` = 3');
$row = fn (): array => $db->row('SELECT * FROM `users` WHERE `userid` = 3');
$took = among_block_take($row(), $found);
$db->exec('UPDATE `users` SET `location` = 1 WHERE `userid` = 3');
$again = among_block_take($row(), $took);
check($found['taken'] === 0 && $took['taken'] > 0 && $took['city'] === 2 && $again === $took, 'rooms are taken by opening the page, where they are by then, and once', [$found, $took, $again]);
$db->exec('UPDATE `users` SET `location` = ? WHERE `userid` = 3', [$city]);
$db->exec('DELETE FROM `v4_among_me` WHERE `userid` IN (3, 4)');

echo "New and gone\n";
$q = $turn();
check($news() === [] && count(among_me($me)['seen']) === 10 && among_me($me)['at'] > 0, 'the first look is written down, and is no news', $news());
check($turn() <= 8 && $q <= 8 && $news() === [], 'nor is a day on which nothing happens', [$q, $news()]);
[$a, $b, $c, $d, $f, $g, $k, $x] = [...array_slice($ten, 0, 7), $ids[20]];
$db->exec('UPDATE `v4_residents` SET `home` = 2, `flat` = 5 WHERE `userid` = ?', [$a]);
$db->exec('UPDATE `v4_residents` SET `flat` = 200 WHERE `userid` = ?', [$b]);
$db->exec('UPDATE `v4_residents` SET `state` = 0 WHERE `userid` = ?', [$c]);
$db->exec('UPDATE `v4_residents` SET `state` = 2 WHERE `userid` = ?', [$d]);
$db->exec('UPDATE `users` SET `jail` = 30 WHERE `userid` = ?', [$f]);
$db->exec('INSERT INTO `v4_lives` (`userid`, `spouse`, `wed`) VALUES (?, ?, ?), (?, ?, ?) ON DUPLICATE KEY UPDATE `spouse` = VALUES(`spouse`), `wed` = VALUES(`wed`)', [$g, $k, $now + 7, $k, $g, $now + 7]);
$db->exec('UPDATE `v4_residents` SET `home` = 1, `flat` = 82 WHERE `userid` = ?', [$x]);
$q = $turn();
$got = $news();
check($q <= 8, 'within its queries, however much has happened', $q);
$there = among_block_at(2, 5, 1);
check($got[$a] === "went: Neighbour A has moved to {$there}" && str_contains($there, text_from_html(city_name(2))), 'who has gone to another city, and where to', $got[$a] ?? '');
check($got[$b] === 'went: Neighbour B has moved to ' . among_block_at(1, 200), 'or a few streets away', $got[$b] ?? '');
check(str_contains($got[$c] ?? '', 'left the city') && str_contains($got[$d] ?? '', 'hung up their coat'), 'who has left it, and who for good', $got);
check(($got[$f] ?? '') === 'cell: Neighbour E is in a cell', 'who is in a cell', $got[$f] ?? '');
check(count(array_filter($got, fn (string $t): bool => str_starts_with($t, 'wed: '))) === 1, 'who has married, said once for the two of them', $got);
check(str_starts_with($got[$x] ?? '', 'came: ') && str_contains($got[$x], 'number ' . among_address(1, 82)['no']), 'and who has moved in, and where', $got[$x] ?? '');
check(count($got) === 7, 'and nothing else', $got);
$turn();
check(count($news()) === 7 && $one('SELECT COUNT(*) FROM `v4_among_news`') === 7, 'the same thing is not told twice', $news());
$db->exec('UPDATE `users` SET `jail` = 0 WHERE `userid` = ?', [$f]);
$turn();
check($one("SELECT COUNT(*) FROM `v4_among_news` WHERE `resident` = ? AND `kind` = 'out'", [$f]) === 1, 'and it is said when they are out again');
foreach (['hospital' => 40, 'location' => 3] as $col => $v) {
    $was = $user($f)[$col];
    $db->exec('DELETE FROM `v4_among_news` WHERE `resident` = ?', [$f]);
    $db->exec('UPDATE `users` SET `jail` = 30 WHERE `userid` = ?', [$f]);
    $turn();
    $db->exec("UPDATE `users` SET `jail` = 0, `{$col}` = ? WHERE `userid` = ?", [$v, $f]);
    $turn();
    check($db->value("SELECT `text` FROM `v4_among_news` WHERE `resident` = ? AND `kind` = 'out'", [$f]) === 'Neighbour E is out', 'but not that they are back when they are not at home: ' . $col, $db->all('SELECT * FROM `v4_among_news` WHERE `resident` = ?', [$f]));
    $db->exec("UPDATE `users` SET `{$col}` = ? WHERE `userid` = ?", [$was, $f]);
}
$n = $one('SELECT COUNT(*) FROM `v4_among_news`');
$db->exec("UPDATE `v4_residents` SET `state` = 1, `home` = 1, `flat` = 82 WHERE `userid` IN ({$in})");
$turn();
check($one('SELECT COUNT(*) FROM `v4_among_news`') === $n && among_me($me)['wide'] < 5, 'when a city fills up the block gets shorter, and nobody is said to have moved', [$n, among_me($me)['wide']]);

$db->exec("UPDATE `v4_residents` SET `home` = 2, `flat` = NULL WHERE `userid` IN ({$in})");
foreach ($ten as $i => $id) {
    $db->exec('UPDATE `v4_residents` SET `home` = 1, `flat` = ? WHERE `userid` = ?', [80 + intdiv($i, 2), $id]);
}
$db->exec('DELETE FROM `v4_among_news`');
$place($me);

echo "Their day\n";
$r = among_block_people($me, among_me($me))[$a];
$shares = among_block_shares('docks');
check(array_key_first($shares) === 'work' && array_sum($shares) <= 1.0001 && array_key_first(among_block_shares('broker')) === 'stocks', 'how it is shared out follows from their trade', $shares);
$vague = [];
foreach (array_keys(resident_words()['trades']) as $trade) {
    $most = max(among_block_shares($trade)) >= 0.175;
    $says = among_block_day(['trade' => $trade] + $r);
    substr_count($says, 'a little') < 3 && str_contains($says, $most ? 'is spent' : 'They are most often') || $vague[$trade] = $says;
}
check($vague === [], 'and nobody spends a little, and a little, and a little', $vague);
$foes = [1 => ['userid' => 1, 'name' => 'Ann', 'rival' => 2, 'standing' => 0, 'home' => 1, 'lot' => 80], 2 => ['userid' => 2, 'name' => 'Ben', 'rival' => 1, 'standing' => 0, 'home' => 1, 'lot' => 81], 3 => ['userid' => 3, 'name' => 'Cass', 'rival' => 99, 'standing' => -5, 'home' => 1, 'lot' => 82]];
$said = strip_tags(among_block_silent($foes, [80, 81, 82]));
check(substr_count($said, 'speak') === 3 && str_contains($said, 'Ann and Ben do not speak. Next door.') && str_contains($said, 'Cass is not speaking to you.') && among_block_silent([3 => ['standing' => 0] + $foes[3]], [82]) === '', 'who does not speak to whom is only said of this block', $said);
$state = fn (array $more): string => among_block_state($more + $r);
check([$state([]), $state(['hospital' => 5]), $state(['jail' => 5]), $state(['location' => 3]), $state(['starts' => ($hour + 3) % 24])] === ['up', 'ward', 'cell', 'away', 'bed'], 'and where they are now');
$story = fn (string $kind, int $of, int $to, string $text, int $ago = 3600) => $db->insert('v4_resident_news', ['at' => $now - $ago, 'kind' => $kind, 'a' => $of, 'b' => $to, 'text' => $text]);
$story('fight', $a, $b, 'got the better of Neighbour B (resident)');
$story('fight', $b, $a, 'got the better of Neighbour A (resident)');
$story('want', $a, 0, 'lifted the anvil outside the smithy', 3 * 86400);
$story('fight', $a, $me, 'got the better of a real player');
$story('price', $a, 0, 'has put something on the head of a real player');
$db->insert('v3_ledger', ['userid' => $a, 'wallet' => 'money', 'delta' => -50, 'at' => $now - 7200, 'page' => 'residents', 'note' => 'Monorail to Saltgate']);
$db->insert('v3_ledger', ['userid' => $a, 'wallet' => 'money', 'delta' => -77777, 'at' => $now - 7100, 'page' => 'residents', 'note' => 'lost it to a real player']);
$log = array_column(among_block_log($r, $now), 1);
check(count($log) === 3 && in_array('Got the better of Neighbour B', $log, true) && in_array('Came off worse against Neighbour B', $log, true) && in_array('Took the monorail to Saltgate', $log, true), 'what they were seen at is what is written down, and not what is old', $log);
check(!str_contains(json_encode($log), 'real player') && !str_contains(json_encode($log), '777'), 'nothing with a player in it is told, nor what anything cost', $log);
$db->exec("UPDATE `v4_residents` SET `doing` = 'train', `did_at` = ? WHERE `userid` = ?", [$now - 60, $a]);
check(among_block_log(among_block_people($me, among_me($me))[$a], $now)[0][1] === 'At the gym', 'the last thing they did is there');

echo "A cup of tea, and a pot\n";
$money = $one('SELECT SUM(`money`) FROM `users`');
$no = $post($me, 'tea', $ids[20]);
check(str_contains($no, 'Not on this block') && $bond($ids[20]) === 0, 'not with somebody who lives elsewhere', $no);
$out = $post($me, 'tea', $a);
check(str_contains($out, 'A cup of tea') && $bond($a) === 1 && resident_bond_of($a, $me)['note'] === 'gift', 'a neighbour thinks a little better of whoever called', $out);
check(str_contains($post($me, 'tea', $b), 'for today') && $bond($b) === 0, 'once a day, one house');
$place($twin);
$db->exec("UPDATE `users` SET `lastip` = '10.9.2.1' WHERE `userid` = 3");
check(str_contains($post($twin, 'tea', $b), 'for today') && $bond($b, $twin) === 0, 'and not with a second account of the same person');
$db->exec("UPDATE `users` SET `lastip` = '10.9.3.1' WHERE `userid` = 3");
check(str_contains($post($twin, 'tea', $b), 'A cup of tea') && $bond($b, $twin) === 1, 'somebody else may');
for ($day = 0; $day < 5; $day++) {
    $tomorrow();
    $post($me, 'tea', $a);
}
check($bond($a) === MCC_BLOCK_TEA_TOP, 'tea makes good neighbours, and no more than that', $bond($a));
$tomorrow();
$db->exec('UPDATE `v4_resident_bonds` SET `standing` = -4 WHERE `resident` = ? AND `userid` = 2', [$a]);
check(str_contains($post($me, 'tea', $a), 'stays shut') && $bond($a) === -4 && !among_hand_used($me, 'tea'), 'whoever was hurt does not open the door, and the day is not used up');
$db->exec('UPDATE `v4_residents` SET `starts` = ? WHERE `userid` = ?', [($hour + 3) % 24, $b]);
check(str_contains($post($me, 'tea', $b), 'Not now') && $bond($b) === 0, 'nobody is got out of bed for it');
check(str_contains($post($me, 'pot', $g), 'Not now') && $bond($g) === 0, 'a pot is for somebody who needs one');
$db->exec('UPDATE `users` SET `hospital` = 50 WHERE `userid` = ?', [$g]);
$db->exec('UPDATE `users` SET `energy` = 4 WHERE `userid` = 2');
check(str_contains($post($me, 'pot', $g), 'too tired') && $bond($g) === 0 && !among_hand_used($me, 'pot') && (int)$user($me)['energy'] === 4, 'it takes energy, and without it nothing happens at all');
$db->exec('UPDATE `users` SET `energy` = 40 WHERE `userid` = 2');
check(str_contains($post($me, 'pot', $g), 'A pot of soup') && $bond($g) === 2 && (int)$user($me)['energy'] === 35, 'with it, it is thought well of', [$bond($g), $user($me)['energy']]);
check($one("SELECT COUNT(*) FROM `v4_among_memory` WHERE `resident` = ? AND `userid` = 2 AND `kind` = 'pot' AND `tone` = 1", [$g]) === 1, 'and remembered');
check(str_contains($post($me, 'pot', $g), 'for today') && $bond($g) === 2 && (int)$user($me)['energy'] === 35, 'once a day');
for ($day = 0; $day < 4; $day++) {
    $tomorrow();
    $post($me, 'pot', $g);
}
check($bond($g) === MCC_BLOCK_POT_TOP, 'and only up to a point', $bond($g));
$tomorrow();
$db->exec('UPDATE `users` SET `jail` = 50 WHERE `userid` = ?', [$k]);
$db->insert('v4_among_memory', ['resident' => $k, 'userid' => 2, 'trouble' => 77, 'kind' => 'debt', 'about' => 0, 'tone' => 1, 'text' => 'You paid it.', 'at' => $now - 86400]);
check(str_contains($post($me, 'pot', $k), 'A pot of soup') && $bond($k) === 2 && $one('SELECT COUNT(*) FROM `v4_among_memory` WHERE `resident` = ? AND `userid` = 2', [$k]) === 1, 'soup is not remembered in place of something that mattered');
$tomorrow();
$new = $ten[7];
$db->insert('v4_among_news', ['userid' => 2, 'resident' => $new, 'kind' => 'came', 'text' => 'x', 'at' => $now - 50]);
check(str_contains($post($me, 'tea', $new), 'Not now') && str_contains($post($me, 'pot', $new), 'A pot of soup') && $bond($new) === 2, 'whoever has just moved in is brought one');
$tomorrow();
$db->exec('UPDATE `users` SET `location` = 2 WHERE `userid` = 2');
check(str_contains($post($me, 'pot', $new), 'Not now') && !among_hand_used($me, 'pot'), 'but not from another city');
check($one('SELECT SUM(`money`) FROM `users`') === $money, 'and none of it is worth any money', $one('SELECT SUM(`money`) FROM `users`') - $money);

echo "Moving\n";
check(str_contains($post($me, 'move'), 'You have moved') && among_me($me)['city'] === 2 && among_me($me)['seen'] === [] && among_me($me)['at'] === 0, 'rooms in the city they are in', among_me($me));
$db->exec('UPDATE `users` SET `location` = 3 WHERE `userid` = 2');
check(str_contains($post($me, 'move'), 'staying put') && among_me($me)['city'] === 2, 'for a week at least');
$db->exec('UPDATE `v4_among_me` SET `moved` = ? WHERE `userid` = 2', [$now - 8 * 86400]);
$db->exec('UPDATE `users` SET `jail` = 9 WHERE `userid` = 2');
check(str_contains($post($me, 'move'), 'Not from here') && among_me($me)['city'] === 2, 'not from a cell');
$db->exec('UPDATE `users` SET `jail` = 0 WHERE `userid` = 2');
check(str_contains($post($me, 'move'), 'You have moved') && among_me($me)['city'] === 3, 'and then somewhere else');
check($post($me, 'nonsense') === '', 'anything else is nothing');

ini_set('error_log', (string)$was_log);
$said = (string)file_get_contents($trouble);
check(trim($said) === '', 'nothing was complained of', $said);
unlink($trouble);
echo $failed === 0 ? "\nall passed\n" : "\n{$failed} FAILED\n";
exit($failed === 0 ? 0 : 1);
