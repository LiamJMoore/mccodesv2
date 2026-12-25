<?php
/**
 * LMCodes: residents, below the pages. tests/v4/residents.py runs this against a fresh game:  php tests/v4/residents_engine.php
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
$user = fn (int $id): array => $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$id]);
$here = fn (): int => $one('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1');
$anyone = fn (string $more = '1 = 1'): int => $one("SELECT `u`.`userid` FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` WHERE `r`.`state` = 1 AND `u`.`gang` = 0 AND `u`.`hospital` = 0 AND {$more} ORDER BY `u`.`userid` LIMIT 1");

// arriving, and what they are
$db->exec('UPDATE `users` SET `laston` = 0');
$db->exec("UPDATE `settings` SET `conf_value` = '50' WHERE `conf_name` = 'resident_target'");
$before = api_game();
$had = $here();
check(resident_move_in(500) === 50 - $had && $here() === 50, 'fifty are asked for and fifty move in', $here());
check($one("SELECT COUNT(*) FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `u`.`user_level` = 0 AND `u`.`laston` = 0 AND `u`.`crystals` = 0 AND `u`.`username` LIKE '% (resident)'") === 50, 'every one is marked by name, is no player, was never online and has no crystals');
$after = api_game();
check([$before['residents'], $after['residents']] === [$had, 50], 'the public figures have a number for residents');
unset($before['time'], $after['time'], $before['residents'], $after['residents']);
check($after === $before, 'and no other public figure has moved', [$before, $after]);
check($one('SELECT COUNT(DISTINCT `username`) FROM `users`') === $one('SELECT COUNT(*) FROM `users`'), 'no two of them share a name');
check(gang_name_wrong('Fine People (Residents)') !== '' && gang_name_wrong('Fine People') === '', 'players cannot give a gang the mark');

$at = array_column($db->all('SELECT `u`.`level` FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` WHERE `r`.`state` = 1'), 'level');
$parts = array_map(fn (array $b): int => count(array_filter($at, fn ($l): bool => $l >= $b[0] && $l <= $b[1])), MCC_RESIDENT_LEVELS);
check(min($parts) >= 3 && max($at) >= 76 && max($at) <= 100, 'they are at every level, high and low', $parts);

// a turn leaves the page as it was
$ir = $user(2);
$userid = 2;
$heard = 0;
progress_listen(function () use (&$heard): void {
    $heard++;
});
$listeners = count($GLOBALS['mcc_progress_listeners']);
$db->exec('UPDATE `v4_residents` SET `due` = 1');
$n = resident_tick(2500.0);
check($n > 5, "a tick gives them turns ({$n})");
check($heard === 0 && $ir['userid'] === $user(2)['userid'] && $userid === 2 && count($GLOBALS['mcc_progress_listeners']) === $listeners && !isset($GLOBALS['mcc_ledger_page']), 'and leaves the page\'s own player, and everything that listens for players\' deeds, alone');
check($one("SELECT COUNT(*) FROM `v3_ledger` AS `l` INNER JOIN `users` AS `u` ON `u`.`userid` = `l`.`userid` WHERE `u`.`user_level` = 0 AND `l`.`page` <> 'residents'") === 0, 'the ledger says whose doing it was');
for ($i = 0; $i < 3; $i++) {
    $db->exec('UPDATE `v4_residents` SET `due` = 1, `starts` = ?', [(int)date('G')]);
    $db->exec('UPDATE `users` SET `energy` = `maxenergy`, `hp` = `maxhp`, `hospital` = 0 WHERE `user_level` = 0');
    resident_tick(2500.0);
}
check($one('SELECT COUNT(*) FROM `itemmarket`') > 0 && $one('SELECT COUNT(*) FROM `users` WHERE `money` < 0') === 0, 'after a few turns there is something on the market, and nobody owes');
check($one("SELECT COUNT(*) FROM `attacklogs` WHERE `attacked` IN (1, 2, 3, 4)") === 0, 'players who are away are not touched');

// somebody else holds every row: the tick neither waits nor breaks the page
$other = new mysqli($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$other->begin_transaction();
$other->query('SELECT `userid` FROM `users` FOR UPDATE')->fetch_all();
$db->exec('UPDATE `v4_residents` SET `due` = 1, `starts` = ?', [(int)date('G')]);
$at = microtime(true);
$log = ini_set('error_log', '/dev/null');
$n = resident_tick(300.0);
ini_set('error_log', (string)$log);
check($n > 0 && microtime(true) - $at < 3 && $one('SELECT @@SESSION.innodb_lock_wait_timeout') >= 1, 'with every row held by somebody else it neither waits nor stops the page', microtime(true) - $at);
$other->rollback();
$other->close();

// the staff switch
resident_set('resident_paused', '1');
$db->exec('UPDATE `v4_residents` SET `due` = 1');
check(resident_tick(500.0) === 0, 'paused, nobody does anything');
resident_set('resident_paused', '0');
$db->exec('UPDATE `v4_residents` SET `due` = ?', [time() + 86400]);

// selling to them. A thing of our own: a shop asks 100 and gives 40
$db->exec('DELETE FROM `itemmarket`');
$type = $one('SELECT MIN(`itmtypeid`) FROM `itemtypes`');
$item = $db->insert('items', ['itmtype' => $type, 'itmname' => 'Test Lamp', 'itmdesc' => 'x', 'itmbuyprice' => 100, 'itmsellprice' => 40, 'itmbuyable' => 1, 'effect1' => '', 'effect2' => '', 'effect3' => '']);
$db->insert('shopitems', ['sitemSHOP' => 1, 'sitemITEMID' => $item]);
$cash = $db->insert('items', ['itmtype' => $type, 'itmname' => 'Test Bond', 'itmdesc' => 'x', 'itmbuyprice' => 100, 'itmsellprice' => 40, 'itmbuyable' => 1, 'effect1_on' => 1, 'effect1' => serialize(['stat' => 'money', 'dir' => 'pos', 'inc_type' => 'figure', 'inc_amount' => 500]), 'effect2' => '', 'effect3' => '']);
$db->insert('shopitems', ['sitemSHOP' => 1, 'sitemITEMID' => $cash]);
resident_prices_keep();
$p = $db->row('SELECT * FROM `v4_resident_prices` WHERE `item` = ?', [$item]);
check($p !== null && 40 < $p['bid'] && $p['bid'] < $p['ask'] && $p['ask'] <= 100, 'they give more than a shop, ask less than one, and ask more than they give', $p);
check($one('SELECT COUNT(*) FROM `v4_resident_prices` WHERE `item` = ?', [$cash]) === 0, 'they do not deal in what turns into money');
$bid = (int)$p['bid'];
$db->exec('UPDATE `users` SET `level` = 5, `money` = 0, `signedup` = ? WHERE `userid` = 2', [time() - 30 * 86400]);
$list = fn (int $price, int $qty): int => $db->insert('itemmarket', ['imITEM' => $item, 'imADDER' => 2, 'imPRICE' => $price, 'imCURRENCY' => 'money', 'imQTY' => $qty]);
$market = function (array $marks, int $times) use ($db, $user, $one): void {
    foreach ($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid` LIMIT ' . $times) as $r) {
        $id = (int)$r['userid'];
        $db->exec('UPDATE `users` SET `money` = 5000 WHERE `userid` = ?', [$id]);
        resident_as($user($id), fn () => resident_market($user($id), $marks));
    }
};
$fair = $list($bid, 1000);
$market(['seen' => [$fair - 1, 0, 0]], 12);
check($one('SELECT `imQTY` FROM `itemmarket` WHERE `imID` = ?', [$fair]) === 1000, 'a listing is left for players to have first pick');
$market(['seen' => [$fair, 0, 0]], 50);
$got = (int)$user(2)['money'];
$counts = $one('SELECT `spent` FROM `v4_resident_sales` WHERE `userid` = 2');
check($got > 0 && $counts <= resident_cap(5) && $counts > resident_cap(5) - resident_charge($bid, 40, 1), 'then they buy, and all fifty together stop at the day\'s limit for that player', [$got, $counts, resident_cap(5)]);
check($counts === resident_charge($bid, 40, intdiv($got, $bid)) && $counts < $got, 'what counts is what they paid above the shop\'s price, three times', [$counts, $got]);
$db->exec('DELETE FROM `v4_resident_sales`');
$db->exec('UPDATE `itemmarket` SET `imPRICE` = ? WHERE `imID` = ?', [$bid + 1, $fair]);
$left = $one('SELECT `imQTY` FROM `itemmarket` WHERE `imID` = ?', [$fair]);
$market(['seen' => [$fair, 0, 0]], 50);
check($one('SELECT `imQTY` FROM `itemmarket` WHERE `imID` = ?', [$fair]) === $left, 'a dollar over what they give and nobody buys');
$db->exec('DELETE FROM `itemmarket`');

// lots
$lot = fn (int $seller, int $start, int $bidder, int $now): int => $db->insert('v3_auctions', ['seller' => $seller, 'item' => $item, 'qty' => 2, 'start_bid' => $start, 'bid' => $now, 'bidder' => $bidder, 'ends' => time() + 3000, 'status' => 'open', 'created' => time()]);
$db->exec('DELETE FROM `v3_auctions`');
$theirs = $anyone();
[$a, $b, $c] = [$lot($theirs, 50, 3, 60), $lot(2, 60, 0, 0), $lot(2, 2 * $bid + 1, 0, 0)];
foreach ($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 AND `userid` <> ? LIMIT 15', [$theirs]) as $r) {
    $db->exec('UPDATE `users` SET `money` = 3000 WHERE `userid` = ?', [(int)$r['userid']]);
    resident_as($user((int)$r['userid']), fn () => resident_auction($user((int)$r['userid'])));
}
check($one('SELECT `bidder` FROM `v3_auctions` WHERE `id` = ?', [$a]) === 3, 'they never bid against a player for another resident\'s lot');
check($one('SELECT `bidder` FROM `v3_auctions` WHERE `id` = ?', [$b]) > 4 && $one('SELECT `bid` FROM `v3_auctions` WHERE `id` = ?', [$b]) === 60, 'they bid once on a player\'s fair lot, and do not bid each other up');
check($one('SELECT `bidder` FROM `v3_auctions` WHERE `id` = ?', [$c]) === 0, 'and not on a dear one');

// fights: remembered, learned from, and fair
$id = $anyone('`u`.`location` = 1');
$db->exec("UPDATE `v4_residents` SET `temper` = 'hot' WHERE `userid` = ?", [$id]);
$same = function () use ($db, $id): void {
    foreach ([2, $id] as $who) {
        $db->exec('DELETE FROM `v3_travel` WHERE `userid` = ?', [$who]);       // this one may have taken a train in the turns above, and nobody on a train can fight
        $db->exec('UPDATE `users` SET `level` = 10, `maxhp` = 550, `hp` = 550, `energy` = 30, `maxenergy` = 30, `hospital` = 0, `jail` = 0, `location` = 1, `equip_primary` = 0, `equip_armor` = 0, `exp` = 0 WHERE `userid` = ?', [$who]);
        $db->exec('UPDATE `userstats` SET `strength` = 300, `agility` = 300, `guard` = 300 WHERE `userid` = ?', [$who]);
    }
};
$same();
$first = fight_win($user(2), $id, 'mug');
$db->exec("DELETE FROM `v4_resident_bonds`");
resident_remember($db->row('SELECT * FROM `v4_residents` WHERE `userid` = ?', [$id]), $user($id));
$bond = resident_bond_of($id, 2);
check($first !== null && $bond['note'] === 'mugged' && (int)$bond['standing'] < 0 && (int)$bond['beaten'] === 1, 'one who is mugged remembers who did it', $bond);
$db->exec('DELETE FROM `attacklogs`');
$exp = [];
foreach ($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 AND `userid` <> ? LIMIT 4', [$id]) as $r) {
    $db->exec('UPDATE `users` SET `level` = 10, `hp` = 550, `hospital` = 0 WHERE `userid` = ?', [(int)$r['userid']]);
    $exp[] = fight_win($user(2), (int)$r['userid'], 'leave')['exp'];
}
check(min(array_slice($exp, 0, MCC_RESIDENT_LESSONS)) >= 500 && max(array_slice($exp, MCC_RESIDENT_LESSONS)) <= 200, 'the first wins of a day teach in full, the rest a tenth: residents are no ladder', $exp);
$db->exec('UPDATE `users` SET `energy` = 30, `exp` = 0');
$try = function (array $me) use ($db, $id, $same, $user, $one): bool {
    $same();
    $db->exec('DELETE FROM `attacklogs`');
    foreach ($me + ['laston' => time(), 'signedup' => time() - 30 * 86400] as $k => $v) {
        $db->exec("UPDATE `users` SET `{$k}` = ? WHERE `userid` = 2", [$v]);
    }
    $db->exec('UPDATE `v4_resident_bonds` SET `revenge` = ? WHERE `resident` = ? AND `userid` = 2', [time() - 10, $id]);
    resident_as($user($id), fn () => resident_grudge($db->row('SELECT * FROM `v4_residents` WHERE `userid` = ?', [$id]), $user($id), []));
    return $one('SELECT COUNT(*) FROM `attacklogs` WHERE `attacker` = ? AND `attacked` = 2', [$id]) > 0;
};
check(!$try(['level' => 4]), 'a grudge is not taken out on anybody under level 5');
check(!$try(['signedup' => time() - 86400]), 'nor on somebody who came yesterday');
check(!$try(['laston' => time() - 3 * 3600]), 'nor on somebody who is away');
check(!$try(['hp' => 100]), 'nor on somebody who is hurt');
$db->exec('UPDATE `userstats` SET `strength` = 300 WHERE `userid` = 2');
check($try([]), 'a fair one is fought');
check($one('SELECT `revenge` FROM `v4_resident_bonds` WHERE `resident` = ? AND `userid` = 2', [$id]) === 0 && $one('SELECT COUNT(*) FROM `events` WHERE `evUSER` = 2') > 0, 'and settled, and the player hears of it');
check(!$try([]), 'nobody else comes for the same player that day');

// gangs
$db->exec('UPDATE `v4_residents` SET `home` = 1');
$db->exec('UPDATE `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` SET `u`.`location` = 1, `u`.`hospital` = 0 WHERE `r`.`state` = 1');
resident_gangs_form(50);
$g = $db->row('SELECT `x`.*, `g`.`gangNAME`, `g`.`gangPRESIDENT` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang`');
check($g !== null && resident_named($g['gangNAME']), 'they start a gang, and it carries the mark', $g);
check(ladder_table() === [] || !in_array((int)$g['gang'], array_map('intval', array_column(ladder_table(), 'gangID')), true), 'it is not in the list of the best gangs');
$c = resident_charter($g['charter']);
$db->exec('UPDATE `users` SET `gang` = 0, `level` = 40 WHERE `userid` IN (2, 3)');
$db->insert('v4_resident_bonds', ['resident' => (int)$g['gangPRESIDENT'], 'userid' => 3, 'standing' => 5, 'at' => time()]);
foreach ([2, 3] as $who) {
    $db->insert('applications', ['appUSER' => $who, 'appGANG' => (int)$g['gang'], 'appTEXT' => 'Hello']);
}
$db->insert('v4_resident_bonds', ['resident' => (int)$g['gangPRESIDENT'], 'userid' => 2, 'standing' => -9, 'at' => time()]);
for ($i = 0; $i < 2; $i++) {
    resident_as($user((int)$g['gangPRESIDENT']), fn () => resident_gang_turn($g, $user((int)$g['gangPRESIDENT'])));
}
check((int)$user(3)['gang'] === (int)$g['gang'] && (int)$user(2)['gang'] === 0 && $one('SELECT COUNT(*) FROM `applications`') === 0, 'a friend is let in, and somebody they cannot stand is not');
$db->exec("UPDATE `v4_resident_gangs` SET `week` = ?", [turf_week()]);
for ($i = 0; $i < 60; $i++) {
    $g = $db->row('SELECT * FROM `v4_resident_gangs`');
    resident_as($user((int)$one('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$g['gang']])), fn () => resident_gang_turn(['feud' => time() + 999] + $g, $user(2)));
}
check($one('SELECT SUM(`points`) FROM `v3_turf` WHERE `gang` = ?', [$g['gang']]) <= resident_turf_most($g), 'their hold on the city has a limit');
// making way
$db->exec('UPDATE `users` SET `laston` = ? WHERE `userid` IN (2, 3, 4)', [time()]);
check(resident_want(50, resident_players()) === 50 && resident_want(50, MCC_RESIDENT_ROOM + 3) === 47 && resident_want(50, 999) === 0, 'there is room for the first players, and then one makes way for each');
resident_set('resident_target', '0');
$holds = $one("SELECT `bidder` FROM `v3_auctions` WHERE `id` = ?", [$b]);
for ($i = 0; $i < 60 && $here() > 2; $i++) {
    resident_move_in(20);
}
check($holds > 0 && $one('SELECT `state` FROM `v4_residents` WHERE `userid` = ?', [$holds]) === 1 && $one('SELECT `state` FROM `v4_residents` WHERE `userid` = ?', [$theirs]) === 1, 'nobody goes while they owe on a lot, or a player has bid on theirs');
$db->exec("UPDATE `v3_auctions` SET `status` = 'cancelled'");
$stands = $db->all('SELECT `r`.`state` FROM `v4_hall_candidates` AS `c` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `c`.`userid` WHERE `c`.`settled` = 0');
check(!array_filter($stands, fn (array $r): bool => (int)$r['state'] !== 1), 'nor while they stand for City Hall', $stands);
$db->exec('UPDATE `v4_hall_candidates` SET `settled` = 1');
for ($i = 0; $i < 60 && $here() > 0; $i++) {
    resident_move_in(20);
}
check($here() === 0, 'asked to go, they all go', $here());
$mine = $db->row('SELECT * FROM `gangs` WHERE `gangID` = ?', [(int)$g['gang']]);
check($mine !== null && (int)$mine['gangPRESIDENT'] === 3 && !resident_named($mine['gangNAME']) && $one('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$g['gang']]) === 1, 'the player in their gang is left the chair, and the gang loses the mark', $mine);
check($one('SELECT COUNT(*) FROM `itemmarket` AS `m` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `m`.`imADDER`') === 0 && $one('SELECT COUNT(*) FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` WHERE `u`.`location` <> 0') === 0, 'they leave nothing on the market and nobody in the street');
$was = $one('SELECT COUNT(*) FROM `v4_residents`');
resident_set('resident_target', '20');
resident_move_in(5);
check($here() === 5 && $one('SELECT COUNT(*) FROM `v4_residents`') === $was, 'the ones who left are the first to come back');
echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
