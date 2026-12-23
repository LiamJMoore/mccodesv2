<?php
/** The Picture House: what becomes a picture, whose name is on it, and that a week is made and counted once. Run by tests/v4/pictures.py. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
foreach (['version', 'helpers', 'Ui', 'Art', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress'] as $f) {
    require "engine/{$f}.php";
}
foreach (glob('engine/mods/*.php') as $f) {
    require_once $f;
}
require 'global_func.php';
$set = $_SESSION = [];
include 'config.php';
require "class/class_db_{$_CONFIG['driver']}.php";
$db = new database();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
$bad = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : ' ' . json_encode($detail)) . "\n";
    $bad += $ok ? 0 : 1;
}
$ir = ['location' => 1, 'username' => 'player1', 'lastip' => ''];
$clean = function () use ($db): void {
    foreach (['v4_pictures', 'v4_picture_cast', 'v4_picture_votes', 'v4_wire', 'v4_replay_faces', 'v4_scores', 'v4_heists', 'v4_heist_crew', 'v4_rail_bands', 'v4_wars', 'v4_week_ladder', 'v4_chases', 'v4_marks', 'events'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
};
$wire = fn (string $kind, int $u, string $text, int $at) => $db->insert('v4_wire', ['kind' => $kind, 'userid' => $u, 'city' => 1, 'text' => $text, 'at' => $at]);
$bill = fn (string $week): array => array_column($db->all('SELECT * FROM `v4_pictures` WHERE `week` = ? ORDER BY `place`', [$week]), null, 'genre');
$man = (int)$db->value('SELECT MIN(`userid`) FROM `users` WHERE `user_level` = 0');
if ($man === 0) {
    $man = (int)$db->insert('users', ['username' => 'A resident of ours', 'user_level' => 0, 'location' => 1]);
}
$db->exec("UPDATE `users` SET `user_level` = 1, `fedjail` = 0 WHERE `userid` IN (2, 3, 4)");
foreach ([1, 2, 3, 4] as $u) {
    $db->exec('UPDATE `users` SET `lastip` = ?, `lastip_login` = ?, `lastip_signup` = ? WHERE `userid` = ?', ["10.0.{$u}.1", "10.0.{$u}.1", "10.0.{$u}.1", $u]);
}

// ---- the book
$wrong = [];
foreach (cinema_book() as $k => $g) {
    foreach ([...$g['frames'], ...array_map(fn (array $s): array => [...$s, ['x']], $g['stage'])] as $f) {
        if ($f[0] === '@') {
            $g['stage'] || $wrong[] = "{$k}: no stage";
            continue;
        }
        if (count($f) !== 4 || !in_array($f[1], ['night', 'amber', 'rose', 'sea', 'day'], true) || cinema_set($f[0], 1) === cinema_set('nowhere', 1)) {
            $wrong[] = "{$k}: {$f[0]} {$f[1]}";
            continue;
        }
        foreach (array_filter(explode(' ', $f[2])) as $on) {
            $x = explode(':', rtrim($on, '<')) + [2 => 'stand', 3 => ''];
            if ($on[0] === '*' ? cinema_prop(substr($x[0], 1), 100) === '' : (!isset(MCC_CINEMA_POSES[$x[2]]) || ($x[3] !== '' && !isset(MCC_CINEMA_HELD[$x[3]])) || (!is_numeric($x[0]) && !isset(MCC_CINEMA_EXTRAS[$x[0]])))) {
                $wrong[] = "{$k}: {$on}";
            }
        }
    }
    if (isset($g['classic']) && (count($g['frames']) < MCC_CINEMA_SCENES[0] || count($g['frames']) > MCC_CINEMA_SCENES[1])) {
        $wrong[] = "{$k}: length";
    }
}
check(!$wrong, 'every scene in the book is on a set that is drawn, by people who can stand like that', $wrong);
check(!array_diff(array_column(cinema_reads(), 2), array_keys(cinema_book())), 'there is a script for everything that is read from the wire');

// ---- a quiet week
$clean();
$now = strtotime('2031-03-12 15:00:00');
$week = turf_week($now);
check(cinema_ready($now) === true && cinema_ready($now) === false, 'a week is made once');
$b = $db->all('SELECT * FROM `v4_pictures`');
check(count($b) === MCC_CINEMA_LEAST && array_sum(array_column($b, 'house')) === count($b) && count(array_unique(array_column($b, 'genre'))) === count($b), 'when nothing happened there are house classics, each a different one');
check((int)$db->value('SELECT COUNT(*) FROM `v4_picture_cast`') === 0 && (int)$db->value('SELECT COUNT(*) FROM `events`') === 0, 'with nobody real in them');

// ---- what is chosen
$clean();
setting_put('staff_boards', '1');
$wire('fight', 2, 'mugged player2 for $9,000', $now - 500);
$wire('fight', 2, 'mugged player2 for $90,000', $now - 400);
$wire('crime', 3, 'was chased across the city, and is not there any more', $now - 300);
$wire('crime', 1, 'broke out of jail with 23 minutes still to serve', $now - 300);
$wire('money', 4, 'bought an island and called it ZZSECRET', $now - 300);
$wire('fight', $man, 'got the better of ZZSECRET', $now - 200);
$wire('dirt', 4, 'ZZSECRET was seen with somebody', $now - 100);
$wire('boss', 4, 'landed the last hit on Iron Mabel. They did it alone', $now - 9 * 86400);
$db->insert('v4_heists', ['job' => 'pawn', 'leader' => 4, 'city' => 1, 'state' => 'lost', 'take' => 90000, 'log' => '[]', 'created' => 1, 'touched' => 1, 'ended' => $now - 50]);
cinema_ready($now);
$b = $bill($week);
$data = implode('', array_map(fn (array $p): string => $p['title'] . $p['data'], $b));
check(isset($b['fight'], $b['chase'], $b['island'], $b['scrap']), 'a mugging, a chase, an island and a resident\'s quarrel are on the bill', array_keys($b));
check(!isset($b['boss']) && !isset($b['heist']), 'not what is older than a week, and not a job that failed');
check(!isset($b['jail']), 'staff are not in pictures');
check(str_contains($data, '$90,000') && !str_contains($data, '$9,000'), 'the bigger of two alike is the one that is made');
check(!str_contains($data, 'ZZSECRET') && !preg_match('/player[123]/', $data), 'no name of a player is kept in the words of a picture');
check((int)$b['scrap']['place'] === 3 && (int)end($b)['house'] === 1 && (int)end($b)['place'] === 4, 'players come first, then residents, then a classic');
foreach ($b as $p) {
    $n = count(json_decode($p['data'], true)['frames']);
    $n >= MCC_CINEMA_SCENES[0] && $n <= MCC_CINEMA_SCENES[1] || $wrong[] = [$p['genre'], $n];
}
check(!$wrong, 'each has from four to eight scenes', $wrong);
check((int)$db->value('SELECT COUNT(DISTINCT `evUSER`) FROM `events`') === 3, 'the players in them are told, and residents are not', $db->all('SELECT `evUSER` FROM `events`'));

// ---- whose name
$cast = fn (string $genre): array => array_column(cinema_show([$bill($week)[$genre]], 4)[0]['cast'], 'name');
$name = (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = 2');
check($cast('fight')[0] === $name && $cast('fight')[1] === 'Somebody else', 'whoever the wire named is named, and the other one is not', $cast('fight'));
replay_face_set(2, 'stand');
check($cast('fight')[0] === 'a stranger', 'somebody who chose a stand-in for their films is a stranger here');
replay_face_set(2, 'none');
check($cast('fight')[0] === 'a stranger', 'and so is somebody who wants to be in none');
$fight = (int)$bill($week)['fight']['id'];
$db->exec('UPDATE `v4_picture_cast` SET `credit` = 1 WHERE `picture` = ?', [$fight]);
check($cast('fight')[0] === $name, 'unless they say so for this one');
$db->exec('UPDATE `v4_picture_cast` SET `credit` = 0');
$db->exec('DELETE FROM `v4_replay_faces`');
foreach (['lost', 'with'] as $role) {
    $db->run('REPLACE INTO `v4_picture_cast` (`picture`, `n`, `userid`, `role`) VALUES (?, 1, 3, ?)', [$fight, $role]);
    $hidden = $cast('fight')[1] === 'a stranger';
    replay_face_set(3, 'name');
    $shown = $cast('fight')[1] === (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = 3');
    $db->exec('DELETE FROM `v4_replay_faces`');
    check($hidden && $shown, ['lost' => 'whoever came off worse', 'with' => 'somebody who was only with them'][$role] . ' is a stranger until they agree');
}
$p = cinema_show([$bill($week)['fight']], 4)[0];
$art = cinema_poster($p) . implode('', array_map(fn (array $f): string => cinema_scene($f, $p['cast'], 5) . $f['say'], $p['frames']));
check(!preg_match('/[?;]id=3\b/', $art) && !str_contains($art, (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = 3')), 'neither a poster nor a scene says who a stranger is');

// ---- the vote
$isle = (int)$bill($week)['island']['id'];
check(cinema_vote(2, $fight, $now) !== null && cinema_vote(3, $fight, $now) !== null, 'nobody votes for a picture they are in, whatever their part');
check(cinema_vote(2, $isle, $now) === null && cinema_vote(3, $isle, $now) === null && cinema_vote(3, (int)$bill($week)['scrap']['id'], $now) === null, 'a vote can be given, and moved');
check(cinema_votes($week, 2) === ['mine' => $isle, $isle => 1, (int)$bill($week)['scrap']['id'] => 1], 'and is one vote', cinema_votes($week, 2));
$db->exec("UPDATE `users` SET `lastip` = '10.0.4.1', `lastip_login` = '10.0.4.1', `lastip_signup` = '10.0.4.1' WHERE `userid` = 3");
check(!accounts_shared([3, 4]) || cinema_vote(3, $isle, $now) !== null, 'a second account of somebody in it cannot vote for it', accounts_shared([3, 4]));
check((bool)accounts_shared([3, 4]), 'the two are seen to share an address');
$db->exec("UPDATE `users` SET `lastip` = '10.0.3.1', `lastip_login` = '10.0.3.1', `lastip_signup` = '10.0.3.1' WHERE `userid` = 3");
check(cinema_vote(2, $isle, $now + 7 * 86400) !== null, 'last week\'s bill is closed');
$db->exec('DELETE FROM `v4_picture_votes`');
cinema_vote(3, $isle, $now);
cinema_vote(2, $isle, $now);
cinema_vote(4, $fight, $now);
$db->exec('DELETE FROM `events`');

// ---- the week after
$next = $now + 7 * 86400;
$wire('money', 4, 'bought an island and called it Another', $now - 10);
check(cinema_ready($next) && !cinema_ready($next), 'the next week is made once too');
$won = $db->all("SELECT `id`, `votes` FROM `v4_pictures` WHERE `state` = 'won'");
check($won === [['id' => $isle, 'votes' => 2]] || $won === [['id' => (string)$isle, 'votes' => '2']], 'the one with the most votes is the favourite', $won);
check(array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_picture_cast` WHERE `prize` = 1'), 'userid')) === [4], 'and only those in it have an usher');
check((int)$db->value("SELECT COUNT(*) FROM `events` WHERE `evUSER` = 4 AND `evTEXT` LIKE '%brass usher%'") === 1, 'which they are told once');
check(!isset($bill(turf_week($next))['island']), 'a deed is not filmed twice');
$u = fn (): int => (int)showcase_facts(4)['y_ushers'];
check($u() === 1, 'it is on their profile');
replay_face_set(4, 'stand');
check($u() === 0, 'but not when their name is off the screen');
$db->exec('DELETE FROM `v4_replay_faces`');
$db->exec("UPDATE `v4_picture_cast` SET `role` = 'lost' WHERE `prize` = 1");
check($u() === 0, 'and nobody\'s profile says that they came off worse in a picture unless they agree');
$db->exec("UPDATE `v4_picture_cast` SET `role` = 'star' WHERE `prize` = 1");
cinema_ready($next + 7 * 86400);
check((int)$db->value("SELECT COUNT(*) FROM `v4_pictures` WHERE `state` = 'won'") === 1, 'a week with no votes has no favourite');

// ---- years on
cinema_ready($next + 400 * 86400);
check(array_map('intval', array_column($db->all('SELECT `id` FROM `v4_pictures` WHERE `week` < ?', [turf_week($next + 300 * 86400)]), 'id')) === [$isle] && $u() === 1, 'old pictures are thrown out, except the favourites');
$clean();
$db->exec('DELETE FROM `v4_wire`');
echo "pictures done\n";
exit($bad ? 1 : 0);
