<?php
/**
 * LMCodes: the Twelve get off the train, for tests/v4/cast_view.py: all of them at once, on levels of their own, with something written and something done.
 *   php tests/v4/cast_view_engine.php          then what is counted, below the pages:   php tests/v4/cast_view_engine.php counts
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

$now = time();
if (($argv[1] ?? '') !== 'counts') {
    $players = resident_players($now);
    cast_move_in($now - 7200);
    cast_move_in($now);
    check(count(cast_ids()) === 12, 'all twelve are here', cast_ids());
    $n = 0;
    foreach (cast_rows() as $id => $r) {
        $db->exec('UPDATE `users` SET `level` = ?, `exp` = ?, `money` = ?, `bankmoney` = ?, `laston` = ? WHERE `userid` = ?', [40 - 3 * $n, $n, 1200 * (13 - $n), 500000 * $n, $now - 60 - 400 * $n, $id]);
        $db->exec('UPDATE `v4_cast` SET `due` = ?, `day` = CURDATE(), `moves` = ?, `letters` = 2, `fights` = 1, `last` = ?, `what` = ?, `came` = ? WHERE `key` = ?', [$now + 300, 30 + $n, $now - 60 - 400 * $n, 'Trained strength at the gym with 5 energy', 'You gained 1.42 strength.', $r['key']]);
        $db->insert('v4_cast_diary', ['key' => $r['key'], 'day' => date('Y-m-d', $now - 86400 * ($n % 2)), 'at' => $now - 86400 * ($n % 2) - $n, 'text' => "Up early & down to the gym. The bank opens at nine, so I waited. <b>{$n}</b>\nSomebody robbed me on the way home. I know the face, na\xEFve &#8364;5."]);
        $db->insert('v4_cast_log', ['key' => $r['key'], 'at' => $now - 60, 'kind' => '', 'who' => 2, 'page' => 'gym.php', 'what' => 'Trained <i>strength</i>', 'came' => 'You gained 1.42 strength for &#8364;5.', 'ok' => $n % 2]);
        $n++;
    }
    $db->exec('UPDATE `v4_cast` SET `why` = ? WHERE `key` = ?', ['Claude did not answer in time.', array_column(cast_rows(), 'key')[2]]);
    check(resident_players($now) === $players, 'and the city counts as many players as before', [$players, resident_players($now)]);
} else {
    // whatever a player could win, or be counted in
    $id = cast_ids()[0];
    $db->exec('UPDATE `users` SET `level` = 99, `exp` = 1, `money` = 900000000, `bankmoney` = 900000000, `laston` = ? WHERE `userid` = ?', [$now, $id]);
    $off = array_column($db->all('SELECT `u`.`userid` FROM `users` AS `u` WHERE `u`.`user_level` <> 0' . staff_off_boards('u') . ' ORDER BY `u`.`level` DESC'), 'userid');
    check($off !== [] && array_intersect(cast_ids(), array_map('intval', $off)) === [], 'no board of the best has one of them on it');
    check(array_intersect(cast_ids(), array_map('intval', array_column($db->all('SELECT `u`.`userid` FROM `users` AS `u` WHERE `u`.`user_level` <> 0' . staff_off_boards_only('u')), 'userid'))) !== [], 'and yet they can be followed');
    check(founder_give($id) === 0, 'they get no stone on the Founders\' Wall');
    check(folk_kind($db->row('SELECT `username`, `user_level` FROM `users` WHERE `userid` = ?', [$id])) === 'ai' && folk_kind($db->row('SELECT `username`, `user_level` FROM `users` WHERE `userid` = 2')) === 'real', 'a row says ai for one of them, and real for a player');
    $before = players_about(0);
    $db->exec('UPDATE `users` SET `laston` = 0 WHERE `userid` = ?', [$id]);
    check(players_about(0) === $before, 'one of them being about does not make another player about');
    check(cast_above([1, 100000]) === [1 => 0, 100000 => $db->value("SELECT COUNT(*) FROM `users` WHERE `user_level` = 0 AND `username` LIKE '%(resident)'") > 0 ? 100 : 0], 'nobody is below level 1, and everybody is below level 100000', cast_above([1, 100000]));
    check(folk_kind(['userid' => $id, 'username' => 'Rook', 'user_level' => 1]) === 'ai', 'nor does another name make a player of one');
    // names nobody may have, and names anybody may
    $as = ['Dutch CaIIoway', 'DutchCaIIoway', 'Dutch Calloway', 'Dutch Calloway A1', 'Dutch Calloway Al', 'Dutch Calloway 1', 'Dutch CallowayAI', 'Dutch Calloway AI 1', 'Vera Llndqvlst', 'Bram Oakes real', 'Mags Tolliver A1', 'Ivy SorrowAI', 'Somebody AI', 'Somebody_A1', 'SomebodyAI', 'Some (AI)'];
    $free = array_values(array_filter($as, fn (string $n): bool => cast_name_wrong($n) === ''));
    check($free === [], 'nobody can be called like one of them, or nearly', $free);
    $not = array_values(array_filter(['Big Al', 'Mumbai', 'Bram', 'Dutch', 'Vera', 'player1', 'Oakes and Sons', 'Calloway', 'Samurai', 'Bonsai', 'MONTANA1', 'Ali'], fn (string $n): bool => cast_name_wrong($n) !== ''));
    check($not === [], 'and an ordinary name is an ordinary name', $not);
    // the most wanted: the pot is shared, the prizes that only one can have are for people
    $boss = function (array $hits, int $killer) use ($db, $now): array {
        $db->exec('DELETE FROM `v4_wanted`');
        $db->exec('DELETE FROM `v4_wanted_hits`');
        $db->exec('DELETE FROM `v4_wire`');
        $b = $db->insert('v4_wanted', ['villain' => array_key_first(MCC_WANTED), 'city' => 1, 'health' => 0, 'maxhealth' => 1000, 'players' => 3, 'pot' => 100000, 'began' => $now - 60, 'ends' => $now + 60]);
        foreach ($hits as $who => $damage) {
            $db->insert('v4_wanted_hits', ['boss' => $b, 'userid' => $who, 'damage' => $damage, 'hits' => 10, 'day' => date('Y-m-d'), 'last_at' => $now]);
        }
        wanted_close($db->row('SELECT * FROM `v4_wanted` WHERE `id` = ?', [$b]), 'fallen', $killer, $now);
        return [array_map('intval', array_column($db->all('SELECT `userid`, `crystals` FROM `v4_wanted_hits`'), 'crystals', 'userid')), (string)$db->value("SELECT `text` FROM `v4_wire` WHERE `kind` = 'boss'")];
    };
    $c = MCC_WANTED_CRYSTALS;
    [$got, $said] = $boss([$id => 800, 2 => 150, 3 => 50], $id);
    check($got === [2 => $c['helper'] + $c['top'] + $c['last'], 3 => $c['helper'], $id => $c['helper']], 'the best of the Twelve against the Most Wanted leaves the prizes to the best of the players', $got);
    check(str_contains($said, '2 players and some of the Twelve share $100,000'), 'and the wire counts players', $said);
    [$got, $said] = $boss([$id => 800, 2 => 200], 2);
    check($got === [2 => $c['helper'] + $c['last'], $id => $c['helper']] && str_contains($said, '1 player and some'), 'one player has beaten nobody', [$got, $said]);
    [$got, $said] = $boss([2 => 800, 3 => 200], 3);
    check($got === [2 => $c['helper'] + $c['top'], 3 => $c['helper'] + $c['last']] && str_contains($said, '. 2 players share $100,000'), 'without them it is as it was', [$got, $said]);
    [$got] = $boss([$id => 1000], $id);
    check($got === [$id => $c['helper']], 'alone they have their share and no prize', $got);
    // the week's best drivers
    $week = turf_week($now - 7 * 86400);
    $db->exec('DELETE FROM `v4_motor_races`');
    foreach ([$id => 90, 2 => 20, 3 => 10] as $who => $points) {
        $db->insert('v4_motor_races', ['userid' => $who, 'day' => date('Y-m-d', $now - 7 * 86400), 'course' => 1, 'week' => $week, 'place' => 1, 'points' => $points, 'run' => '', 'at' => $now - 7 * 86400]);
    }
    check(array_map('intval', array_column(motors_board($week), 'userid')) === [2, 3], 'the week\'s best drivers are people, and so are those who are paid for it', motors_board($week));
    // what is waiting: they are not what a player is told of first
    $by = fn (int $u): string => "<a href='viewuser.php?u={$u}'>" . $db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$u]) . '</a> did something.';
    $db->exec('DELETE FROM `events` WHERE `evUSER` = 3');
    foreach ([2, $id] as $u) {
        $db->insert('events', ['evUSER' => 3, 'evTIME' => $now, 'evREAD' => 0, 'evTEXT' => $by($u)]);
    }
    check(event_rank($by($id), 3) === 1 && event_rank($by(2), 3) === 0, 'what one of them did does not rank as what a player did', event_rank($by($id), 3));
    check((int)$db->value('SELECT COUNT(*) FROM `events` WHERE `evUSER` = 3 AND ' . event_real_sql(3)) === 1, 'nor when the database is asked');
    // friends
    $db->exec('UPDATE `users` SET `gang` = 77, `laston` = ? WHERE `userid` IN (2, 3, ?)', [$now, $id]);
    check(array_map('intval', array_column(friend_maybe(['userid' => 2, 'gang' => 77]), 'userid')) === [3], 'nobody is told to make friends with one', friend_maybe(['userid' => 2, 'gang' => 77]));
    $db->exec('UPDATE `users` SET `gang` = 0 WHERE `gang` = 77');
    check(str_contains(friend_ask(2, $id)['why'] ?? '', 'AI') && $db->value('SELECT 1 FROM `v4_friend_asks` WHERE `target` = ?', [$id]) === null, 'and who asks one is told why not', friend_ask(2, $id));
    // the money
    $db->exec("DELETE FROM `v4_writer_log` WHERE `job` = 'cast'");
    setting_put('cast_cap', '31');
    $of = cast_afford((int)strtotime('2027-01-01 00:00:00'));
    check($of === 2000, 'a dollar a day is two thousand moves of the size we guess', $of);
    for ($i = 0; $i < 12; $i++) {
        $db->insert('v4_writer_log', ['job' => 'cast', 'at' => $now, 'cost' => 1000]);
    }
    check(cast_each() === 1000, 'and once there are moves to go by, it is what those cost', cast_each());
    // away and back
    $key = cast_key($id);
    $db->exec('UPDATE `users` SET `location` = 3 WHERE `userid` = ?', [$id]);
    $db->exec("UPDATE `v4_cast` SET `marks` = '{\"seen\":5}' WHERE `key` = ?", [$key]);
    check(cast_send($key, true) && !cast_send($key, true) && (int)$db->value('SELECT `location` FROM `users` WHERE `userid` = ?', [$id]) === 0 && cast_gone() === [$id], 'sent away, once, and in no city');
    check(cast_send($key, false) && (int)$db->value('SELECT `location` FROM `users` WHERE `userid` = ?', [$id]) === 3 && cast_row($key)['marks'] === '{"seen":5}' && cast_gone() === [], 'brought back to the city they lived in, with the rest of what is kept about them as it was', cast_row($key)['marks']);
}
echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
