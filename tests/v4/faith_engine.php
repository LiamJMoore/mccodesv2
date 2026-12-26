<?php
/**
 * LMCodes: what residents believe, and players in the pews, below the pages (engine/mods/Faith.php, FaithPew.php). tests/v4/faith.py runs this against a fresh game:  php tests/v4/faith_engine.php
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
$failed = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $failed;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : "\n      " . substr((string)json_encode($detail, JSON_PARTIAL_OUTPUT_ON_ERROR), 0, 400)) . "\n";
    $failed += $ok ? 0 : 1;
}
$one = fn (string $sql, array $p = []): int => (int)$db->value($sql, $p, 0);

$GLOBALS['mcc_db_throw'] = true;                                         // as in the residents' round: trouble is shown
$db->exec("UPDATE `settings` SET `conf_value` = '420' WHERE `conf_name` = 'resident_target'");
resident_move_in(420);
$ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
$db->exec("UPDATE `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` SET `r`.`home` = 1 + `r`.`userid` % 2, `u`.`location` = 1 + `r`.`userid` % 2, `r`.`rival` = 0");
$m = [];
lives_enrol($m);
$db->exec('UPDATE `users` SET `level` = 20, `money` = 5000, `location` = 1, `jail` = 0, `hospital` = 0 WHERE `user_level` <> 0');
$players = fn (): array => [$db->all('SELECT * FROM `users` WHERE `user_level` <> 0 ORDER BY `userid`'), $db->all('SELECT * FROM `inventory` WHERE `inv_userid` IN (SELECT `userid` FROM `users` WHERE `user_level` <> 0) ORDER BY `inv_id`')];
$before = $players();
$now = strtotime('2030-05-07 12:00:00');                                 // a Tuesday, whatever day it is
/** Everybody is asked once, chapels or none. */
$round = function (int $at) use (&$m): int {
    $m['faith']['at'] = 0;
    for ($n = $all = 0; $n < 99 && ($did = faith_look($m, $at)) > 0; $n++) {
        $all += $did;
    }
    return $all;
};
$believers = fn (): array => $db->all('SELECT `userid`, `faith`, `belief` FROM `v4_believers` ORDER BY `userid`');

echo "# what can be believed\n";
$creeds = faith_creeds();
$trades = array_keys(resident_words()['trades']);
$bad = [];
foreach ($creeds as $k => $c) {
    if (array_diff(array_keys($c['trades']), $trades) || array_diff(array_keys($c['tempers']), array_keys(MCC_FAITH_NOTHING)) || count($c['tempers']) !== 6 || array_diff(array_keys(MCC_FAITH_KINDS), array_keys($c['feels'])) || array_diff(array_keys($c['feels']), array_keys(MCC_FAITH_KINDS)) || !isset(MCC_FAITH_MARKS[$k], MCC_FAITH_WALLS[$k])) {
        $bad[] = $k;
    }
}
check(count($creeds) >= 6 && !$bad, 'each creed knows trades and tempers that there are, has a feeling about everything that can happen, and a sign', $bad);
check(count(faiths(true)) === 3 && array_column(faiths(), 'creed') === ['owed', 'landlord', 'waits'], 'three have always been there');
$r = ['userid' => 77, 'trade' => 'nurse', 'temper' => 'kind', 'faith' => 0, 'lean' => 0, 'with' => 0, 'brought' => 0, 'chapel' => 0, 'home' => 1];
$s = faith_scores($r, faiths(), [], []);
check($s === faith_scores($r, faiths(), [], []) && array_keys($s) === [0, 1, 2, 3], 'what somebody makes of them is worked out, and comes out the same twice', $s);
$w = faith_scores(['with' => 2] + $r, faiths(), [], []);
check($w[2] - $s[2] === MCC_FAITH_KIN[0] && $w[1] === $s[1] && $w[3] === $s[3], 'whoever they married pulls them to one of them, and to no other');
$b = faith_scores(['brought' => 3] + $r, faiths(), [], []);
check($b[3] - $s[3] === MCC_FAITH_KIN[1] && $b[2] === $s[2], 'and so does whoever brought them up');
$near = fn (int $by): int => faith_choice([0 => 10, 1 => 50, 2 => 50 + $by], 1)[0];
check([$near(1), $near(MCC_FAITH_TURN), $near(MCC_FAITH_TURN + 1)] === [1, 1, 2], 'nobody changes for something that is only a little better');
$doubt = fn (int $none): int => faith_doubt([1 => ['souls' => 100 - $none]], $none);
check($doubt(0) > 0 && $doubt(100) < 0 && $doubt(1) >= $doubt(20) && $doubt(20) >= $doubt(60) && $doubt(0) <= MCC_FAITH_DOUBT[2] && faith_doubt([], 0) === 0, 'and the fewer doubt, the more there is to be said for it');
check(faith_choice([0 => 90, 1 => 10], 1) === [0, 0] && faith_choice([0 => 90, 7 => 1], 9)[0] === 0, 'and somebody may stop believing, or lose what they believed in from under them');

echo "\n# asking everybody\n";
check($round($now) === count($ids) && $one('SELECT COUNT(*) FROM `v4_believers`') === count($ids), 'everybody is asked, a few at a time', $one('SELECT COUNT(*) FROM `v4_believers`'));
check($one('SELECT COUNT(*) FROM `v4_believers` AS `b` INNER JOIN `users` AS `u` ON `u`.`userid` = `b`.`userid` WHERE `u`.`user_level` <> 0') === 0, 'and no player is');
check($m['faith']['at'] === 0 && $m['faith']['rest'] === $now + MCC_FAITH_ROUND, 'the round is over, and rests');
$split = array_map('intval', array_column($db->all('SELECT `faith`, COUNT(*) AS `n` FROM `v4_believers` GROUP BY `faith`'), 'n', 'faith'));
check(count($split) === 4 && min($split) >= 10 && $split[0] < 0.8 * count($ids), 'each faith has somebody, and so has nothing', $split);
for ($i = 0; $i < 6; $i++) {                                             // the first round opened chapels, and those count for something with whoever is near them
    $round($now + 10 + $i);
}
$was = $believers();
$round($now + 60);
check($was === $believers(), 'when that has settled and nothing happens, nobody changes their mind');
$gone = implode(',', array_slice($ids, 0, 5));
$db->exec("DELETE FROM `v4_believers` WHERE `userid` IN ({$gone})");
$round($now + 90);
$was = $believers();
$db->exec("DELETE FROM `v4_believers` WHERE `userid` IN ({$gone})");
$round($now + 91);
check($was === $believers() && count($was) === count($ids), 'and whoever is asked afresh says what they said the last time', count($was));

echo "\n# something happens\n";
$db->exec('DELETE FROM `v4_faith_events`');
check(faith_happened('test/flood', 'flood', 1, 0, 0, 150, $now + 100) && !faith_happened('test/flood', 'flood', 1, 0, 0, 150, $now + 101), 'it is written down once, however often it is said');
$threw = false;
try {
    faith_happened('test/odd', 'nothing');
} catch (InvalidArgumentException) {
    $threw = true;
}
check($threw, 'and nothing happens that there is no word for');
$db->exec("INSERT INTO `v4_faith_events` (`mark`, `kind`, `city`, `size`, `at`) SELECT CONCAT('busy/', `userid`), 'answered', 1, 100, ? FROM `v4_residents` ORDER BY `userid` LIMIT 450", [$now + 50]);
$many = $one("SELECT COUNT(*) FROM `v4_faith_events` WHERE `mark` LIKE 'busy/%'");
for ($i = $many; $i < 450; $i++) {
    faith_happened("busy/more/{$i}", 'answered', 1, 0, 0, 100, $now + 50);
}
$last = faith_lately($now + 200);
check(count($last) === 400 && end($last)['kind'] === 'flood' && $last[0]['at'] <= end($last)['at'], 'a flood is not lost behind a busy week at the tray', [count($last), end($last)]);
$db->exec("DELETE FROM `v4_faith_events` WHERE `mark` LIKE 'busy/%'");
$bent = 0;
foreach (range(1, 300) as $i) {
    $x = ['userid' => 1000 + $i] + $r;
    $a = faith_choice(faith_scores($x, faiths(), [], [], 0, 20000), 1)[0];
    $bent += $a !== faith_choice(faith_scores($x, faiths(), [], [], 0, 20021), 1)[0] ? 1 : 0;
}
check($bent > 5 && $bent < 150, 'in three quiet weeks a few still think again, and most do not', $bent);
$events = faith_lately($now + 200);
$feels = fn (string $k): int => $creeds[$k]['feels']['flood'];
check(faith_felt($events, 'owed', 1, 1, 0) === (int)round($feels('owed') * 1.5) && faith_felt($events, 'owed', 2, 1, 0) === 0, 'they feel it in that city and not in the next one');
check(faith_felt($events, 'owed', 1, 1, 0, $now + 100) === 0 && faith_felt($events, 'owed', 1, 1, 0, $now + 99) > 0, 'and nobody feels what they felt before');
$lean = fn (int $home): int => $one('SELECT SUM(`b`.`lean`) FROM `v4_believers` AS `b` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `b`.`userid` WHERE `r`.`home` = ? AND `b`.`faith` IN (1, 2, 3)', [$home]);
$db->exec('UPDATE `v4_believers` SET `lean` = 0');
$round($now + 200);
$first = $lean(1);
$round($now + 300);
check($first > 0 && $lean(1) > 0 && $lean(1) < $first && $lean(2) === 0, 'it moves them once, and then it wears off', [$first, $lean(1), $lean(2)]);
check(faith_lately($now + 101 + MCC_FAITH_FEEL) === [], 'in the end it is only something that happened');
$one1 = $one('SELECT `userid` FROM `v4_believers` WHERE `faith` = 1 AND `belief` BETWEEN 40 AND 80 ORDER BY `userid` LIMIT 1');
$had = faith_of($one1);
faith_move($one1, 10);
$up = faith_of($one1)['belief'];
faith_move($one1, -200);
check($up === $had['belief'] + 10 && faith_of($one1)['belief'] === 0 && faith_of($one1)['faith'] === 1 && $one('SELECT `lean` FROM `v4_believers` WHERE `userid` = ?', [$one1]) === -40, 'one of them can be moved, as far as nothing and no further');

echo "\n# a marriage\n";
// a couple in which one is close to changing: the pull of the other has to be what does it
$pair = null;
$all = [];
$day = intdiv($now, 86400) + 7;
foreach ($db->all('SELECT `r`.`userid`, `r`.`trade`, `r`.`temper`, `b`.`faith` FROM `v4_residents` AS `r` INNER JOIN `v4_believers` AS `b` ON `b`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 ORDER BY `r`.`userid`') as $x) {
    $x = faith_ints($x) + ['lean' => 0, 'with' => 0, 'brought' => 0];
    foreach (faiths() as $f) {
        [$alone, $wed] = [faith_choice(faith_scores($x, faiths(), [], [], 0, $day), $x['faith'])[0], faith_choice(faith_scores(['with' => $f['id']] + $x, faiths(), [], [], 0, $day), $x['faith'])[0]];
        $pair ??= $alone !== $f['id'] && $wed === $f['id'] ? [$x['userid'], $f['id']] : null;
    }
}
check($pair !== null, 'there is somebody whom a marriage would move');
[$who, $to] = $pair;
$other = $one('SELECT `userid` FROM `v4_believers` WHERE `faith` = ? AND `userid` <> ? ORDER BY `belief` DESC, `userid` LIMIT 1', [$to, $who]);
$db->exec('DELETE FROM `v4_faith_events`');
$db->exec('UPDATE `v4_believers` SET `lean` = 0');
$db->exec('UPDATE `v4_chapels` SET `fervour` = 0');
$db->exec('UPDATE `v4_lives` SET `spouse` = ? WHERE `userid` = ?', [$other, $who]);
$round($now + 7 * 86400);
check(faith_of($who)['faith'] === $to, 'and it does', [$pair, faith_of($who)]);

echo "\n# heads\n";
$m['faith']['day'] = '';
faith_count($m, $now);
check(array_sum(array_column(faiths(), 'souls')) + $m['faith']['none'] === count($ids), 'everybody is counted, and once');
$souls = array_column(faiths(), 'souls', 'id');
$db->exec('UPDATE `v4_believers` SET `faith` = 1, `chapel` = 0 WHERE `faith` = 0 ORDER BY `userid` LIMIT 7');
faith_count($m, $now + 60);
check(faiths()[1]['souls'] === $souls[1] + 7 && faiths()[1]['was'] === faiths()[1]['souls'] - 7, 'seven more are seven more than yesterday', faiths()[1]);
faith_count($m, $now + 86400);
check(faiths()[1]['was'] === faiths()[1]['souls'], 'and tomorrow they are nothing new', faiths()[1]);
$young = faith_new('The Short Queue', 'sums', 'Somebody is counting, and we are next.', '#5b8fc9', 1);
check($young > 3 && faith_new('The Short Queue', 'sums', '', '#5b8fc9') === 0 && faith_new('Another One', 'nonsense', '', '#5b8fc9') === 0 && faith_new('', 'sums', '', '#5b8fc9') === 0, 'a new one begins, if it has a creed there is and a name nobody has');
$db->exec('UPDATE `v4_faiths` SET `began` = ? WHERE `id` = ?', [$now - 3 * 86400, $young]);
faith_count($m, $now);
check(isset(faiths(true)[$young]), 'it has a week to find somebody');
$db->exec('UPDATE `v4_faiths` SET `began` = ? WHERE `id` = ?', [$now - 8 * 86400, $young]);
faith_count($m, $now);
check(!isset(faiths(true)[$young]) && $one("SELECT COUNT(*) FROM `v4_faith_log` WHERE `kind` = 'over' AND `faith` = ?", [$young]) === 1, 'and then it is over, and it says so');
$db->exec('UPDATE `v4_believers` SET `faith` = 0, `chapel` = 0 WHERE `faith` = 3');
faith_count($m, $now);
check(isset(faiths(true)[3]) && faiths()[3]['souls'] === 0, 'the first three are there with nobody in them');
$db->exec('UPDATE `v4_believers` SET `faith` = ?, `belief` = 99, `lean` = 40 WHERE `userid` = ?', [$young, $ids[3]]);
$round($now + 8 * 86400);
check(faith_of($ids[3])['faith'] !== $young && $one('SELECT COUNT(*) FROM `v4_believers` WHERE `faith` = ?', [$young]) === 0, 'nobody goes on holding with one that is over');

echo "\n# the step\n";
$m = [];
$did = [];
for ($t = $now + 9 * 86400; $t < $now + 10 * 86400; $t += 60) {
    faith_due($m, $t) && $did[] = faith_step($m, $t);
}
$n = array_count_values($did);
check(($n['world'] ?? 0) === 24 && ($n['count'] ?? 0) === 48 && ($n['look'] ?? 0) >= 6 * (int)ceil(count($ids) / MCC_FAITH_LOOK) && ($n['chapel'] ?? 0) > 0, 'in a day it hears the news, counts, goes round everybody and has its chapels', $n);
$m['faith'] = ['world' => $t, 'count' => $t, 'rest' => $t + 999] + $m['faith'];
$db->exec('UPDATE `v4_chapels` SET `next` = ?', [$t + 999]);
check(!faith_due($m, $t) && faith_step($m, $t) === '', 'and with nothing to do it does nothing');

echo "\n# a player in a pew\n";
$db->exec('UPDATE `v4_chapels` SET `ended` = 1');
$db->exec('DELETE FROM `v4_faith_players`');
$db->exec('UPDATE `v4_believers` SET `chapel` = 0');
$open = function (int $faith, int $city) use ($db): int {                // a chapel, whoever preaches in it
    $db->exec('INSERT INTO `v4_chapels` (`faith`, `city`, `name`, `souls`, `began`, `next`) VALUES (?, ?, ?, 20, 1, 4000000000)', [$faith, $city, "Room {$faith} of {$city}"]);
    faith_chapels(true);
    return (int)$db->value('SELECT MAX(`id`) FROM `v4_chapels`');
};
[$A, $B, $C, $D] = [$open(1, 1), $open(2, 1), $open(1, 2), $open(3, 1)];
[$p, $q] = [2, 3];
$day = fn (int $n): int => $now + $n * 86400;
check(pew_join($p, $C, $day(0)) !== null && pew_join($p, 999999, $day(0)) !== null && pew_join($ids[0], $A, $day(0)) !== null && faith_player($p, $day(0))['chapel'] === 0, 'nobody sits in another city, nor in nothing, and no resident sits as a player');
$db->exec('UPDATE `users` SET `jail` = 5 WHERE `userid` = ?', [$p]);
check(pew_join($p, $A, $day(0)) !== null, 'nor from a cell');
$db->exec('UPDATE `users` SET `jail` = 0 WHERE `userid` = ?', [$p]);
check(!pew_candle($p, 0, $day(0))['ok'], 'there is no candle for somebody without a seat');
check(pew_join($p, $A, $day(0)) === null && pew_join($p, $A, $day(0)) !== null && pew_join($p, $B, $day(0)) !== null && faith_player($p, $day(0))['chapel'] === $A, 'one seat, and one change of it a day');
check(pew_candle($p, 0, $day(0))['ok'] && !pew_candle($p, 0, $day(0))['ok'] && faith_player($p, $day(0))['standing'] === 1 && faith_player($p, $day(0))['today'], 'one candle a day, and one more to their name');
for ($i = 1; $i < 9; $i++) {
    pew_candle($p, 0, $day($i));
}
$at = fn (int $n): int => faith_player($p, $day($n))['standing'];
check([$at(8), $at(11), $at(12), $at(13), $at(14), $at(40)] === [9, 9, 9, 8, 7, 0], 'it keeps for three days without one, and then goes by one a day', [$at(8), $at(11), $at(12), $at(13), $at(14), $at(40)]);
check(pew_keep($q, $day(8)) !== null && pew_says($p, 'theme', 'roof', $day(8)) !== null, 'the keys are for somebody they know, and nobody without them is listened to');
check(pew_keep($p, $day(8)) === null && faith_player($p, $day(8))['keeper'] && faith_keeper(faith_chapels()[$A], $day(8)) === $p, 'they are given to somebody they know');
$db->exec('INSERT INTO `v4_faith_players` (`userid`, `faith`, `chapel`, `standing`, `lit`) VALUES (?, 1, ?, 50, ?)', [$q, $A, living_day($day(8))]);
check(pew_keep($q, $day(8)) !== null, 'and to one person');
$row = fn (): array => faith_ints($db->row('SELECT * FROM `v4_chapels` WHERE `id` = ?', [$A]));
$plate = $row();
check(pew_says($p, 'goes', 'purse', $day(8)) !== null && pew_says($p, 'goes', 'hall', $day(8)) !== null && pew_says($p, 'goes', 'owed', $day(8)) !== null && pew_says($p, 'theme', 'nonsense', $day(8)) !== null && pew_says($p, 'plate', '99', $day(8)) !== null && $row() === $plate, 'a keeper cannot send the plate to anybody\'s pocket, or make up a sermon');
check(pew_says($p, 'goes', 'feast', $day(8)) === null && pew_says($p, 'goes', 'roof', $day(8)) !== null && $row()['goes'] === 'feast', 'the plate is settled once a day');
check(pew_says($p, 'theme', 'roof', $day(8)) === null && pew_says($p, 'theme', 'rent', $day(8)) !== null && $row()['theme'] === 'roof' && pew_says($p, 'theme', 'rent', $day(9)) === null, 'and so is the sermon');
check(!function_exists('faith_sermon_pick') || array_keys(pew_themes()) === array_keys(MCC_CHAPEL_THEMES), 'every sermon a preacher has is one a keeper can ask for');
check(!pew_lapsed(living_day($day(8)), living_day($day(15))) && faith_player($p, $day(15))['keeper'] && !faith_player($p, $day(16))['keeper'], 'a week without a candle, and the keys are somebody else\'s');
check(faith_keeper(faith_chapels()[$A], $day(16)) === 0 && $row()['keeper'] === 0, 'they go back on the hook when somebody looks');
$db->exec('UPDATE `v4_chapels` SET `keeper` = ? WHERE `id` = ?', [$p, $A]);
faith_chapels(true);
check(pew_hand($p) && !pew_hand($p) && $row()['keeper'] === 0, 'or are handed back');
$db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'cast_ids'", [(string)$q]);
$GLOBALS['mcc_cast_ids'] = (string)$q;
$set['cast_ids'] = (string)$q;
check(cast_is($q) && pew_keep($q, $day(8)) !== null && $row()['keeper'] === 0, 'none of the Twelve has them');
$db->exec("UPDATE `settings` SET `conf_value` = '' WHERE `conf_name` = 'cast_ids'");
$GLOBALS['mcc_cast_ids'] = $set['cast_ids'] = '';

echo "\n# a candle for somebody\n";
$prayer = function (int $chapel, int $ends, int $state = 0) use ($db, $ids): int {
    return (int)$db->insert('v4_prayers', ['userid' => $ids[9], 'faith' => 1, 'chapel' => $chapel, 'city' => 1, 'kind' => 'thanks', 'line' => 'Thank you for the coat.', 'at' => 1, 'ends' => $ends, 'state' => $state]);
};
[$ours, $theirs, $late, $done] = [$prayer($A, $day(30)), $prayer($B, $day(30)), $prayer($A, $day(1)), $prayer($A, $day(30), 1)];
$lit = fn (int $id): int => $one('SELECT `candles` FROM `v4_prayers` WHERE `id` = ?', [$id]);
check(!pew_candle($p, $theirs, $day(10))['ok'] && !pew_candle($p, $late, $day(10))['ok'] && !pew_candle($p, $done, $day(10))['ok'] && !faith_player($p, $day(10))['today'] && $lit($theirs) + $lit($late) + $lit($done) === 0, 'not for one of another chapel, nor for one that is over, and the candle is not used up');
$got = pew_candle($p, $ours, $day(10));
check($got['ok'] && $lit($ours) === 1 && !pew_candle($p, $ours, $day(10))['ok'] && $lit($ours) === 1, 'one for one of their own', $got);

echo "\n# another seat\n";
$db->exec('UPDATE `v4_faith_players` SET `standing` = 40, `sat` = 0, `lit` = ? WHERE `userid` = ?', [living_day($day(10)), $p]);
$db->exec('UPDATE `users` SET `location` = 2 WHERE `userid` = ?', [$p]);
check(pew_join($p, $C, $day(10)) === null && faith_player($p, $day(10))['standing'] === 20 && faith_player($p, $day(10))['today'], 'another room of the same faith knows half of it, and has no second candle for today', faith_player($p, $day(10)));
$db->exec('UPDATE `users` SET `location` = 1 WHERE `userid` = ?', [$p]);
check(pew_join($p, $B, $day(11)) === null && faith_player($p, $day(11))['standing'] === 0, 'and another faith knows nothing');
$db->exec('UPDATE `v4_faith_players` SET `standing` = 12, `lit` = ? WHERE `userid` = ?', [living_day($day(11)), $p]);
$db->exec('UPDATE `v4_chapels` SET `ended` = 5 WHERE `id` = ?', [$B]);
faith_chapels(true);
$x = faith_player($p, $day(11));
check($x['chapel'] === 0 && $x['faith'] === 2 && $x['standing'] === 12 && !$x['keeper'] && !pew_candle($p, 0, $day(12))['ok'], 'a chapel that has closed is no seat, and they are not blamed for it');
$E = $open(2, 1);
check(pew_join($p, $E, $day(12)) === null && faith_player($p, $day(12))['standing'] === 12, 'the next one of that faith has them as they were');
$db->exec('UPDATE `v4_faiths` SET `ended` = 5 WHERE `id` = 2');
faiths(true);
check(faith_player($p, $day(12))['faith'] === 0 && faith_player($p, $day(12))['standing'] === 0 && faith_pew_html(faith_player($p, $day(12)), faiths(), array_filter(faith_chapels(), fn (array $c): bool => isset(faiths()[$c['faith']])), 'x') === '', 'nor does a faith that is over break anything');
$db->exec('UPDATE `v4_faiths` SET `ended` = 0 WHERE `id` = 2');
faiths(true);
check(pew_leave($p) && !pew_leave($p) && faith_player($p, $day(12))['standing'] === 0, 'they may get up and go');

echo "\n# somebody leaves the city\n";
[$goes] = [$one('SELECT MIN(`userid`) FROM `v4_residents` WHERE `state` = 1 AND `userid` > ?', [$ids[20]])];
$db->exec('UPDATE `v4_faiths` SET `prophet` = ? WHERE `id` = 1', [$goes]);
$db->exec('UPDATE `v4_chapels` SET `preacher` = ? WHERE `id` = ?', [$goes, $A]);
$db->insert('v4_prayers', ['userid' => $goes, 'faith' => 1, 'chapel' => $A, 'city' => 1, 'kind' => 'home', 'line' => 'A ticket.', 'at' => 1, 'ends' => $day(30)]);
faith_chapels(true);
$gone = resident_depart($goes);
check($gone === $goes && faith_of($goes) === null && $one('SELECT `prophet` FROM `v4_faiths` WHERE `id` = 1') === 0 && $row()['preacher'] !== $goes && $one('SELECT COUNT(*) FROM `v4_prayers` WHERE `userid` = ? AND `state` = 0', [$goes]) === 0, 'and leaves no belief, no pulpit, no prayer and no following behind', $gone);

echo "\n# and nobody pays for it\n";
$db->exec('UPDATE `users` SET `location` = 1, `jail` = 0 WHERE `userid` = ?', [$p]);
check($players() === $before, 'no player has lost or gained a thing by any of it');
foreach ([1, 2, 3] as $w) {
    $db->insert('v4_faith_log', ['at' => 5, 'kind' => 'old', 'weight' => $w, 'line' => 'Long ago.']);
}
$plan = $db->all('EXPLAIN DELETE FROM `v4_faith_log` WHERE `weight` IN (1, 2) AND `at` < 9');
faith_world($now);
check(($plan[0]['possible_keys'] ?? '') === 'old' && $one("SELECT SUM(`weight`) FROM `v4_faith_log` WHERE `kind` = 'old'") === 3 && $one("SELECT COUNT(*) FROM `v4_faith_log` WHERE `kind` = 'old'") === 1, 'what was small is forgotten after a while, and what was not is kept', $plan);
$db->exec("DELETE FROM `v4_faith_log` WHERE `kind` = 'old'");
check($one("SELECT COUNT(*) FROM `v4_faith_log` WHERE CONCAT(' ', `line`) LIKE '% staff%' OR `line` LIKE '%administrator%' OR `line` LIKE '%{%'") === 0, 'and the record is all in whole sentences, and names no hand behind it');
echo "\n" . ($failed ? "{$failed} failed\n" : "all good\n");
exit($failed ? 1 : 0);
