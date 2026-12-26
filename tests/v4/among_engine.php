<?php
/**
 * LMCodes: a life among them, below the pages (engine/mods/Among.php). tests/v4/among.py runs this against a fresh game:  php tests/v4/among_engine.php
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
$log = ini_set('error_log', $trouble = tempnam(sys_get_temp_dir(), 'mcc'));
resident_set('resident_target', '40');
for ($n = 0; $n < 40; $n++) {
    resident_arrive($n);
}
$ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
$in = implode(', ', $ids);
check(count($ids) === 40, 'forty residents have moved in', count($ids));
$db->exec("UPDATE `users` SET `location` = 1, `jail` = 0, `hospital` = 0, `gang` = 0, `level` = 10, `money` = 5000 WHERE `userid` IN ({$in})");
$db->exec('UPDATE `v4_residents` SET `home` = 1');
$db->exec("UPDATE `users` SET `location` = 1, `laston` = ?, `level` = 10, `money` = 10000, `lastip` = CONCAT('10.9.', `userid`, '.1'), `lastip_login` = '', `last_login` = 0 WHERE `userid` IN (2, 3, 4)", [$now]);
$db->exec('DELETE FROM `v4_among_me`');
$row = fn (int $id, int $city): ?array => $db->row('SELECT * FROM `v4_among_name` WHERE `userid` = ? AND `city` = ?', [$id, $city]);

echo "The name\n";
check(among_name_of($me, 1) === ['trust' => 0, 'fear' => 0, 'band' => 0, 'key' => 'nobody', 'lean' => ''], 'nobody has heard of somebody who has done nothing', among_name_of($me, 1));
living_deed($me, 'crimes', 4);
check($row($me, 1) === null, 'nothing is written while the page is busy');
among_flush();
$first = $row($me, 1);
check($first !== null && $first['fear'] > 7 && $first['fear'] <= 8 && (float)$first['trust'] === 0.0 && $one('SELECT `n` FROM `v4_among_deeds` WHERE `userid` = 2 AND `city` = 1 AND `deed` = ?', ['crimes']) === 4, 'what living_deed() hears of is on their name in the city they are in, and trust does not go below nothing', $first);
living_deed($me, 'crimes', 500);
among_flush();
check((int)json_decode($row($me, 1)['today'], true)['crimes'] === 10 && $row($me, 1)['fear'] < 20, 'only so many count in a day', $row($me, 1));
$was = $row($me, 1);
living_deed($me, 'crimes', 5);
among_flush();
check($row($me, 1) === $was, 'and after that nothing is written at all');
among_did($me, 'wages', 3, 1, 'Odd & Sons');
among_flush();
check((int)$row($me, 3)['trust'] === 9 && (int)$row($me, 3)['fear'] === 0 && among_deeds_of($me, 3)[0]['about'] === 'Odd & Sons' && among_deeds_of($me)[0]['deed'] !== '', 'wages are talked about where the company is, and with its name', $row($me, 3));
check(array_keys(among_names($me)) === [1, 3], 'each city has a mind of its own', among_names($me));
among_did($me, 'nonsense');
among_did(0, 'crimes');
among_did($ids[0], 'crimes', 0, 3);
among_did(999999, 'crimes');
among_flush();
check($one("SELECT COUNT(*) FROM `v4_among_name` WHERE `userid` IN ({$ids[0]}, 0, 999999)") === 0, 'residents, and people who are not there, have no such name');
$db->exec('UPDATE `users` SET `location` = 0 WHERE `userid` = 4');
among_did($other, 'mug');
among_flush();
check($one('SELECT COUNT(*) FROM `v4_among_name` WHERE `userid` = 4') === 0, 'nobody sees what is done on a train');
$db->exec('UPDATE `users` SET `location` = 1 WHERE `userid` = 4');
$tries = 0;
$db->transaction(function () use (&$tries, $twin): void {
    among_did($twin, 'heists');
    if (++$tries < 3) {
        throw new DbDeadlock('1213: again');
    }
});
among_flush();
check($tries === 3 && $one("SELECT `n` FROM `v4_among_deeds` WHERE `userid` = 3 AND `deed` = 'heists'") === 1, 'something that had to be tried three times is one deed', $db->all('SELECT * FROM `v4_among_deeds` WHERE `userid` = 3'));
$half = MCC_AMONG_HALF * 86400;
check(abs(among_faded(400.0, $now - $half, $now) - 200) < 0.01 && among_faded(400.0, $now + 5, $now) === 400.0, 'half of a name is gone in sixty days');
check(among_name_read(400, 20, $now, $now)['key'] === 'name' && among_name_read(400, 20, $now, $now)['lean'] === 'trust' && among_name_read(100, 700, $now, $now)['key'] === 'great' && among_name_read(100, 700, $now, $now)['lean'] === 'fear'
    && among_name_read(200, 180, $now, $now)['lean'] === 'both' && among_name_read(400, 20, $now - 4 * $half, $now)['key'] === 'nobody', 'what a figure is called, and what it leans to');
$db->exec('UPDATE `v4_among_name` SET `trust` = 995, `fear` = 3, `at` = ?, `today` = \'\' WHERE `userid` = 2 AND `city` = 1', [$now]);
among_did($me, 'votes_cast');
among_flush();
$top = (float)$row($me, 1)['trust'];
among_did($me, 'conned');
among_flush();
check($top > 995 && $top < 995.1 && $row($me, 1)['trust'] < $top - 7.9, 'near the top a good deed adds little, and a bad one costs what it always did', [$top, $row($me, 1)]);
check(!array_diff(array_keys(MCC_AMONG_DEEDS), [...array_keys(MCC_DEEDS), 'wages', 'post', 'crisis', 'freed', 'kept', 'broke']), 'every deed in the list is one that something reports');
progress_add($twin, 'shifts', 1);
among_flush();
check($one("SELECT COUNT(*) FROM `v4_among_deeds` WHERE `userid` = 3 AND `deed` = 'post'") === 1, 'a day at a post counts');

echo "Where it is settled\n";
$till = function (int $till) use ($db, $now, $one): array {            // a newsstand of player 3's in the fourth city, with player 4 behind the counter, and one night of it
    $today = firm_today();
    $db->exec("DELETE FROM `v4_among_deeds` WHERE `userid` = 3 AND `city` = 4");
    $db->exec("DELETE FROM `v4_among_name` WHERE `userid` = 3 AND `city` = 4");
    $db->exec('DELETE FROM `v4_firm_staff` WHERE `userid` = 4');
    $db->exec('DELETE FROM `v4_firms` WHERE `owner` = 3');
    $id = $db->insert('v4_firms', ['owner' => 3, 'class' => 1, 'kind' => 'stand', 'name' => 'The Early Edition', 'city' => 4, 'opened' => $now - 864000, 'till' => $till, 'day' => $today - 2, 'tended' => $today - 1, 'st' => '{}']);
    $db->insert('v4_firm_staff', ['userid' => 4, 'firm' => $id, 'post' => 'seller', 'wage' => 500, 'since' => $now - 864000]);
    firm_settle($id);
    among_flush();
    return [$one("SELECT `n` FROM `v4_among_deeds` WHERE `userid` = 3 AND `city` = 4 AND `deed` = 'wages'"), $one('SELECT `earned` FROM `v4_firm_staff` WHERE `userid` = 4'), $one('SELECT `day` FROM `v4_firms` WHERE `id` = ?', [$id]) - $today];
};
check(($got = $till(500000)) === [1, 500, -1], 'a night on which everybody was paid is on the owner\'s name, in the company\'s city', $got);
$db->exec("INSERT INTO `v4_marks` (`userid`, `mark`, `first_at`, `last_at`) VALUES (3, 'one-hand', {$now}, {$now}), (4, 'one-hand', {$now}, {$now})");
check(!nw_strangers(3, 4) && ($got = $till(500000)) === [0, 500, -1], 'nor is one on which nobody was paid but the owner by another name', $got ?? null);
$db->exec("DELETE FROM `v4_marks` WHERE `mark` = 'one-hand'");
check(among_wages_real(3, [4 => 1], []) && !among_wages_real(3, [4 => 0], []) && !among_wages_real(3, [], []) && among_wages_real(3, [$last ?? 9 => 5], [$last ?? 9 => 0]) && !among_wages_real(3, [9 => 0], [9 => 0]), 'a stranger or a resident will do, if there was money in it');
check(($got = $till(-900000))[0] === 0 && $got[2] === -1, 'one on which they were not is not', $got);
$db->exec("DELETE FROM `v4_among_deeds` WHERE `deed` = 'crisis'");
$db->exec('UPDATE `users` SET `laston` = ? WHERE `userid` IN (2, 3, 4)', [$now]);
$started = crisis_start('flood');
$put = fn (int $job) => $db->transaction(fn (): array => crisis_put(crisis_lock(crisis_on()['id']), 3, 'fight', 1, 1, $job, $now));
is_int($started) && $put(-1);
among_flush();
$none = $one("SELECT COUNT(*) FROM `v4_among_deeds` WHERE `deed` = 'crisis'");
is_int($started) && $put(0);
among_flush();
check(is_int($started) && $none === 0 && $one("SELECT `n` FROM `v4_among_deeds` WHERE `deed` = 'crisis' AND `userid` = 3") === 1, 'work in a crisis counts when it is done by hand, and not when it is only counted', [$started, $none]);

$db->exec('UPDATE `users` SET `money` = 90000000 WHERE `userid` = 2');
$ir = $db->row('SELECT * FROM `users` WHERE `userid` = 2');
$out = function (int $who) use ($db, $me, $one): int {                 // player 2 pays somebody's bail: how much of it is on their name
    $db->exec("DELETE FROM `v4_among_deeds` WHERE `userid` = 2 AND `deed` = 'freed'");
    $db->exec("UPDATE `v4_among_name` SET `today` = '' WHERE `userid` = 2");
    $db->exec('UPDATE `users` SET `jail` = 30 WHERE `userid` = ?', [$who]);
    jail_bail($me, $who);
    among_flush();
    return $one('SELECT `jail` FROM `users` WHERE `userid` = ?', [$who]) === 0 ? $one("SELECT `n` FROM `v4_among_deeds` WHERE `userid` = 2 AND `deed` = 'freed'") : -1;
};
$was = $db->value('SELECT `lastip` FROM `users` WHERE `userid` = 3');
$got = [$out($ids[0]), $out($twin)];
$db->exec("UPDATE `users` SET `lastip` = '10.9.2.1' WHERE `userid` = 3");
check([...$got, $out($twin)] === [1, 1, 0], 'to get somebody out of a cell is on a name, but not to get out a second account of one\'s own', $got);
$db->exec('UPDATE `users` SET `lastip` = ? WHERE `userid` = 3', [$was]);
$db->exec('UPDATE `users` SET `money` = 10000 WHERE `userid` IN (2, 3)');
$db->exec('UPDATE `users` SET `money` = 5000 WHERE `userid` = ?', [$ids[0]]);

echo "One pair of hands, and money\n";
check(!among_hand_used($me, 'fee') && among_alone(fn () => among_hand_take($me, 'fee')) === true && among_alone(fn () => among_hand_take($me, 'fee')) === false, 'once a day');
check(!among_hand_used($twin, 'fee') && !among_hand_used($me, 'tip'), 'somebody else, or something else, is another matter');
$db->exec("UPDATE `users` SET `lastip` = '10.9.2.1' WHERE `userid` = 3");
check(among_hand_used($twin, 'fee') && among_alone(fn () => among_hand_take($twin, 'fee')) === false, 'but not a second account of the same person');
$db->exec("UPDATE `v4_among_hand` SET `day` = '2001-01-01'");
check(!among_hand_used($me, 'fee'), 'and tomorrow is another day');
$has = fn (int $id): int => $one('SELECT `money` FROM `users` WHERE `userid` = ?', [$id]);
[$r, $s] = $ids;
$sum = $has($r) + $has($me) + $has($s);
check(among_pays($r, $me, 1200) === 1200 && $has($r) === 3800 && $has($me) === 11200, 'a resident pays out of their own pocket');
check(among_pays($r, $me, 99999) === 3800 && $has($r) === 0 && among_pays($r, $me, 10) === 0, 'and no more than is in it');
check(among_gives($me, $s, 700) && $has($s) === 5700 && !among_gives($me, $s, 10000000) && !among_gives($me, $twin, 5) && !among_gives($me, $s, -5) && $has($s) === 5700, 'a player hands over what they have, to a resident, and never less than nothing');
check(among_passes($s, $r, 5000) === 5000 && $has($r) === 5000 && among_passes($s, $twin, 5) === 0 && $has($r) + $has($me) + $has($s) === $sum, 'nothing was made on the way, and nothing lost', [$sum, $has($r), $has($me), $has($s)]);
check($one("SELECT COUNT(*) FROM `v4_resident_book` WHERE `kind` IN ('trouble', 'helped') AND `money` <> 0") === 2 && isset(MCC_RESIDENT_BOOK['trouble'], MCC_RESIDENT_BOOK['helped']), 'it is in the residents\' book, under names the staff page has');
$fair = true;
foreach ([1, 5, 10, 30, 60, 100] as $l) {
    $fair = $fair && among_fee($l) >= 5 && among_fee($l) <= max(5, ordinary_day($l) * 0.022);
}
check($fair, 'what they pay is about a fiftieth of an ordinary day at every level', array_map(among_fee(...), [1, 5, 10, 30, 60, 100]));

echo "Who stays\n";
$free = fn (int $id): bool => $one('SELECT COUNT(*) FROM `v4_residents` AS `r` WHERE `r`.`userid` = ? AND ' . MCC_RESIDENT_FREE_SQL, [$id]) === 1;
$last = $one('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `came` DESC, `userid` DESC LIMIT 1');
check($free($last) && among_keep($last, $me, 'first', $now + 1000) && !$free($last), 'somebody a player is in the middle of something with is not free to go');
$gone = resident_depart();
check($gone > 0 && $gone !== $last, 'so somebody else leaves the city', [$gone, $last]);
check(!among_keep($gone, $me, 'first', $now + 1000), 'and whoever has left cannot be kept');
among_keep($last, $twin, 'trouble', $now + 5);
among_release($last, $me, 'first');
check(!$free($last), 'one player lets go, another does not');
$db->exec('UPDATE `v4_among_kept` SET `until` = 1');
$db->exec('UPDATE `v4_among_me` SET `next` = 0');                      // nobody's turn: what is found in one is luck, and it may be that very resident
$m = [];
check(among_due(), 'when the time is up there is something to do');
among_round($m);
check($free($last) && !among_due(), 'and they are free again');
$db->insert('v4_among_trouble', ['userid' => $me, 'resident' => $last, 'kind' => 'debt', 'state' => 'open', 'city' => 1, 'facts' => '{}', 'made' => $now, 'ends' => $now + 9000]);
check(resident_depart($last) === $last && $db->value('SELECT `state` FROM `v4_among_trouble`') === 'gone', 'whoever is sent away by hand leaves no trouble open behind them');
check((json_decode((string)$db->value('SELECT `facts` FROM `v4_among_trouble`'), true)['why'] ?? '') === 'self' && isset(among_trouble_words()['*']['gone']['self']), 'and the player is told that it was they who left, and nobody else', $db->value('SELECT `facts` FROM `v4_among_trouble`'));

echo "Where they live\n";
$ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
check($one('SELECT COUNT(*) FROM `v4_residents` WHERE `lot` <> `userid` % ' . MCC_AMONG_LOTS) === 0, 'everybody has a number without being given one');
$names = [];
foreach (array_keys(city_names()) as $city) {
    foreach (range(0, MCC_AMONG_LOTS - 1) as $lot) {
        $a = among_address($city, $lot);
        $names[$city][$a['street']][$a['no']] = true;
    }
}
check(count(array_filter($names, fn (array $s): bool => count($s) === MCC_AMONG_STREETS && min(array_map(count(...), $s)) === 40)) === count($names), 'twenty-four streets in each city with forty numbers each, and none of them twice');
check(!preg_grep('/[^\x20-\x7e]/', array_keys(array_merge(...array_values($names)))), 'and names that anybody can type');
$db->exec('DELETE FROM `v4_among_me`');                             // the round has looked round theirs already
$block = among_me($me);
check($block['city'] === 1 && $block['wide'] === (int)ceil(960 * 14 / 38) && $block['lot'] + $block['wide'] <= 960 && $block['seen'] === [] && among_me($me) === $block, 'a player has a block, wide enough for about fourteen, and it stays theirs', $block);
$wide = true;
foreach ([2, 3, 4, 77, 12345] as $p) {
    [$lot, $w] = among_plot($p, 1);
    $wide = $wide && $lot >= 0 && $lot + $w <= 960;
}
check($wide && among_plot(5, 9) === [0, 960], 'where hardly anybody lives the whole town is the block', among_plot(5, 9));
$plan = $db->row('EXPLAIN SELECT `r`.`userid` FROM `v4_residents` AS `r` FORCE INDEX (`lives_at`) WHERE ' . among_block_sql(['city' => 1, 'lot' => 10, 'wide' => 3]));
check($plan['key'] === 'lives_at' && $plan['type'] === 'range', 'who lives on a block is found by an index', $plan);
$could = array_values(array_filter($ids, fn (int $id): bool => life_marries($id) && !life_likes($id)));      // who marries, and whom, follows from their number
[$a, $b] = $could;
$c = array_values(array_diff($ids, [$a, $b]))[0];
life_of($a);
life_of($b);
$db->exec("UPDATE `users` SET `gender` = IF(`userid` = ?, 'Male', 'Female') WHERE `userid` IN (?, ?)", [$a, $a, $b]);
$db->exec("UPDATE `v4_lives` SET `last` = IF(`userid` = ?, 'Quill', 'Osier') WHERE `userid` IN (?, ?)", [$a, $a, $b]);
$db->exec("UPDATE `v4_lives` SET `spouse` = 0, `sweet` = 0, `house` = 0, `parent` = 0, `heir` = 0, `kin` = '' WHERE `userid` IN (?, ?)", [$a, $b]);
$lot = fn (int $id): int => $one('SELECT `lot` FROM `v4_residents` WHERE `userid` = ?', [$id]);
check($db->transaction(fn (): bool => life_wed($a, $b)) && $lot($b) === $lot($a) && $lot($a) === $a % 960, 'the married share a door');
$who = among_people([$a, $b, $b, 0, 999999, $me]);
check(array_keys($who) === [$a, $b] && $who[$a]['spouse'] === $b && $who[$a]['spouse_name'] === $who[$b]['username'] && $who[$b]['lot'] === $lot($a) && !str_contains($who[$a]['name'], '(resident)') && $who[$a]['firm'] === 0, 'who they are is told in one go, and players are not among them', $who);
check($db->transaction(fn (): bool => life_part($a)) && $lot($b) === $b % 960, 'and when they part each has their own again');
// a gang in the second city that is worth joining to anybody, whatever is drawn
$hall = $db->insert('gangs', ['gangNAME' => 'Far Side (residents)', 'gangPREF' => 'FS', 'gangDESC' => '', 'gangRESPECT' => 9000, 'gangPRESIDENT' => $ids[5], 'gangVICEPRES' => $ids[5], 'gangCAPACITY' => 60, 'gangAMENT' => '']);
$db->insert('v4_gang', ['gang' => $hall, 'week' => turf_week()]);
$db->insert('v4_resident_gangs', ['gang' => $hall, 'charter' => 'test1', 'city' => 2, 'made' => $now, 'members' => 16, 'near' => 10, 'form' => 5]);
$db->exec('UPDATE `cities` SET `cityminlevel` = 1 WHERE `cityid` = 2');
$db->exec('UPDATE `users` SET `level` = 10, `gang` = 0, `jail` = 0, `hospital` = 0 WHERE `userid` = ?', [$c]);
$db->exec('UPDATE `v4_residents` SET `rival` = 0, `home` = 1 WHERE `userid` = ?', [$c]);
$joins = fn (int $city): array => [resident_club_join($db->row('SELECT * FROM `v4_residents` WHERE `userid` = ?', [$c]), $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$c]), ['userid' => $c, 'saved' => 0, 'paid' => 0, 'was' => 0, 'rest' => 0], $city), $one('SELECT `home` FROM `v4_residents` WHERE `userid` = ?', [$c])];
among_keep($c, $twin, 'first', $now + 1000);
$got = [$joins(0), $joins(2)];
among_release($c, $twin, 'first');
check([...$got, $joins(0)] === [[false, 1], [false, 1], [true, 2]], 'whoever is kept for a player joins no gang in another city, and whoever is not may', $got);
$db->exec('UPDATE `v4_residents` SET `home` = 1 WHERE `userid` = ?', [$c]);
$db->exec('DELETE FROM `gangs` WHERE `gangID` = ?', [$hall]);
$db->exec('DELETE FROM `v4_resident_gangs` WHERE `gang` = ?', [$hall]);
$db->exec('UPDATE `users` SET `gang` = 1 WHERE `userid` = ?', [$c]);
check(!among_moves($c, 2) && !among_moves($b, 999), 'nobody leaves a gang behind, or goes to a city that is not there');
among_keep($b, $twin, 'first', $now + 1000);
check(!among_moves($b, 2, $a), 'nor away from somebody new who was told that they live round the corner');
among_release($b, $twin, 'first');
$db->exec('INSERT INTO `v4_king_patrons` (`userid`, `climber`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `climber` = VALUES(`climber`)', [$twin, $b]);
check(among_move_bar($b, $me) === 'no' && !among_moves($b, 2, $a, $me) && among_move_bar($b, $twin) === '', 'nor whoever another player stands behind, though that player may ask them to');
$db->exec('DELETE FROM `v4_king_patrons` WHERE `userid` = ?', [$twin]);
among_keep($b, $twin, 'door', $now + 1000);
check(among_move_bar($b, $me) === 'busy' && !among_moves($b, 2, $a, $me) && among_move_bar($b, $twin) === '', 'nor away from a table that is kept for another player, for as long as it is');
among_release($b, $twin, 'door');
foreach (['jail', 'hospital'] as $bar) {
    $db->exec("UPDATE `users` SET `{$bar}` = 9 WHERE `userid` = ?", [$b]);
    check(among_move_bar($b, $me) === $bar && !among_moves($b, 2, $a, $me), "nor from where they are just now: {$bar}");
    $db->exec("UPDATE `users` SET `{$bar}` = 0 WHERE `userid` = ?", [$b]);
}
check(among_moves($b, 2, $a) && $db->row('SELECT `r`.`home`, `r`.`flat`, `u`.`location` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` USING (`userid`) WHERE `r`.`userid` = ?', [$b]) == ['home' => 2, 'flat' => null, 'location' => 2], 'a move is a real one, and nobody lives beside somebody in another city');
check(among_moves($a, 2, $b) && $lot($a) === $lot($b) && $one('SELECT `home` FROM `v4_residents` WHERE `userid` = ?', [$a]) === 2, 'but beside somebody in this one they do');

echo "What is remembered\n";
$db->exec('UPDATE `v4_lives` SET `spouse` = ?, `parent` = ?, `heir` = ? WHERE `userid` = ?', [$b, $c, $gone, $a]);
check(among_remember($a, $me, 'cell', 1, 'You got my brother out.', 'You got their brother out.', 7) === 3, 'they remember, and so do a husband and a parent, but not somebody who has left');
$said = array_column($db->all('SELECT `resident`, `text` FROM `v4_among_memory` WHERE `userid` = 2'), 'text', 'resident');
check($said[$a] === 'You got my brother out.' && $said[$b] === $said[$c] && $said[$b] === 'You got their brother out.' && !isset($said[$gone]), 'each in their own words', $said);
check((int)resident_bond_of($a, $me)['standing'] === 3 && (int)resident_bond_of($b, $me)['standing'] === 1 && resident_bond_of($c, $me)['note'] === 'kinhelp', 'and think better of the player for it');
among_remember($a, $me, 'cell', -1, 'You left him there.', '', 7);
check($one('SELECT COUNT(*) FROM `v4_among_memory` WHERE `userid` = 2') === 3 && $db->value('SELECT `text` FROM `v4_among_memory` WHERE `resident` = ? AND `userid` = 2', [$a]) === 'You left him there.', 'one thing is remembered once, as it ended');
$words = resident_words()['notes'];
check(isset($words['stoodby'], $words['letdown'], $words['kinhelp'], $words['kinhurt']), 'and a profile has words for all of it');

echo "The step\n";
$db->exec('DELETE FROM `v4_among_me`');
check(!among_due(), 'with nobody to look after there is nothing to do');
among_wake($me);
among_wake($other);
$at = $one('SELECT `next` FROM `v4_among_me` WHERE `userid` = 2');
$db->exec('UPDATE `v4_among_me` SET `next` = ? WHERE `userid` = 2', [$at - 50]);
among_wake($me);
check($one('SELECT `next` FROM `v4_among_me` WHERE `userid` = 2') === $at - 50, 'to be woken twice is not to be put back');
$db->exec('UPDATE `users` SET `laston` = ? WHERE `userid` = 4', [$now - MCC_AMONG_AWAY - 100]);
$keep = $GLOBALS['mcc_among_turns'];
$came = [];
check(array_keys($keep) === ['block', 'first', 'name', 'trouble'], 'the four parts hang on it', array_keys($keep));
$GLOBALS['mcc_among_turns'] = [];
among_on_turn('bad', function (int $p, int $t): void {
    throw new DomainException('4711');
});
among_on_turn('good', function (int $p, int $t) use (&$came): void {
    $came[] = $p;
});
$then = [];
among_on_turn('slow', function (int $p, int $t) use (&$then): void {
    $then[] = $p;
}, true);
check($GLOBALS['mcc_among_heavy'] === ['trouble' => true, 'slow' => true], 'to look for somebody in trouble is the heavy part', $GLOBALS['mcc_among_heavy']);
check(among_due(), 'it is somebody\'s time');
$m = ['keep' => 1];
among_round($m);
check($came === [$me] && $then === [] && $m['among_rest'][0] === $me && among_due($m), 'what is heavy is not done with the rest, and is still to come', [$came, $then, $m]);
$old = ['among_rest' => [$me, $now - 1]];
$db->exec('UPDATE `v4_among_me` SET `next` = 0 WHERE `userid` = 4');
check(!among_due($old), 'but not for ever');
$db->exec('UPDATE `v4_among_me` SET `next` = 1 WHERE `userid` = 4');
among_round($m);
check($then === [$me] && !isset($m['among_rest']), 'it is the next round, once', $then);
for ($i = 0; $i < 9 && among_due($m); $i++) {
    among_round($m);
}
check($came === [$me] && $then === [$me], 'whoever has been about is looked after, whoever has not is left alone, and one part in trouble does not stop the next', $came);
check($one('SELECT `next` FROM `v4_among_me` WHERE `userid` = 2') >= $now + MCC_AMONG_EVERY && $one('SELECT `next` FROM `v4_among_me` WHERE `userid` = 4') === 0 && !among_due($m), 'one in some hours again, the other when they do something');
check($m['keep'] === 1 && $m['among_tidy'] === date('Y-m-d', $now), 'the marks are kept, and the tidying is once a day', $m);
$db->exec('UPDATE `v4_among_me` SET `next` = 1');
for ($p = 1000; $p < 1012; $p++) {
    $db->run("INSERT INTO `v4_among_me` (`userid`, `next`, `seen`) VALUES (?, 2, '')", [$p]);
}
$asked = $db->num_queries;
among_round($m);
check($one('SELECT COUNT(*) FROM `v4_among_me` WHERE `next` IN (1, 2)') === 14 - MCC_AMONG_FEW && $db->num_queries - $asked < 20, 'only a few at a time', $db->num_queries - $asked);
$db->exec('DELETE FROM `v4_among_trouble`');
$old = $now - MCC_AMONG_KEEP['over'];
$put = fn (int $ended, string $state): int => $db->insert('v4_among_trouble', ['userid' => $me, 'resident' => $ids[0], 'kind' => 'work', 'state' => $state, 'city' => 1, 'facts' => '{}', 'made' => 5, 'ends' => 5, 'ended' => $ended]);
$left = [1 => $put($old - 50, 'done'), 2 => $put($old + 500, 'gone'), 3 => $put(0, 'open')];
$m = ['among_tidy' => ''];
$db->exec('UPDATE `v4_among_me` SET `next` = 0');
among_round($m);
check(array_map('intval', array_column($db->all('SELECT `id` FROM `v4_among_trouble` ORDER BY `id`'), 'id')) === [$left[2], $left[3]], 'troubles that ended long ago are cleared away, and no others');
$plan = $db->row('EXPLAIN DELETE FROM `v4_among_trouble` WHERE `ended` BETWEEN 1 AND 5 ORDER BY `ended` LIMIT 1000');
check($plan['key'] === 'over', 'by an index', $plan);
$db->exec('DELETE FROM `v4_among_trouble`');
$name = "Ren\xE9e d'\xC9t\xE9";
$db->insert('v4_among_trouble', ['userid' => $me, 'resident' => $ids[0], 'kind' => 'work', 'state' => 'open', 'stage' => 'a', 'city' => 1, 'facts' => living_pack(['rn' => $name, 'n' => 7]), 'made' => 5, 'ends' => $now + 500]);
$db->transaction(fn () => among_gone($ids[0]));
$t = $db->row('SELECT * FROM `v4_among_trouble`');
check($t['state'] === 'gone' && (int)$t['ended'] >= $now && living_unpack($t['facts']) == ['why' => 'self', 'rn' => $name, 'n' => 7], 'when somebody leaves, a name with an accent in it is as it was', $t['state']);
$db->exec('DELETE FROM `v4_among_trouble`');
$steps = array_filter(array_keys($GLOBALS['mcc_resident_steps']), fn (string $k): bool => str_starts_with($k, 'among'));
check(array_values($steps) === ['among'] && $GLOBALS['mcc_resident_steps']['among']['due'] !== null, 'there is one step in the residents\' minute, and it can say that it has nothing to do');
$plans = [];
foreach (['SELECT 1 FROM `v4_among_me` WHERE `next` > 0 AND `next` <= 5 LIMIT 1', 'SELECT 1 FROM `v4_among_kept` WHERE `until` <= 5 LIMIT 1'] as $q) {
    $plans[] = $db->row('EXPLAIN ' . $q);
}
check(!array_filter($plans, fn (array $p): bool => $p['type'] === 'ALL'), 'and to ask it reads no table through', $plans);
$GLOBALS['mcc_among_turns'] = $keep;

echo "An account that is removed\n";
$db->insert('v4_among_first', ['userid' => $me, 'resident' => $a, 'part' => 'work', 'facts' => '{}', 'made' => $now]);
among_did($me, 'crimes');
$db->transaction(fn () => among_forget($me));
among_flush();
$left = 0;
foreach (['name', 'deeds', 'doors', 'trouble', 'memory', 'me', 'kept', 'first', 'news'] as $t) {
    $left += $one("SELECT COUNT(*) FROM `v4_among_{$t}` WHERE `userid` = 2");
}
check($left === 0 && $one('SELECT COUNT(*) FROM `v4_among_name` WHERE `userid` = 3') > 0, 'nothing of it is left, and nobody else has lost anything', $left);
ini_set('error_log', (string)$log);
$said = (string)file_get_contents($trouble);
unlink($trouble);
check(substr_count($said, 'Residents: ') === substr_count($said, '4711') && str_contains($said, '4711'), 'and nothing went wrong but what was meant to', $said);
echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
