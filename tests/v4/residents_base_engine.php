<?php
/**
 * LMCodes: residents, below the pages: what other modules build on. tests/v4/residents_base.py runs this against a fresh game:  php tests/v4/residents_base_engine.php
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

$db->exec('UPDATE `users` SET `laston` = 0');
$db->exec("UPDATE `settings` SET `conf_value` = '30' WHERE `conf_name` = 'resident_target'");
check(resident_move_in(30) === 30, 'thirty move in');
$db->exec('UPDATE `v4_residents` SET `home` = 1, `starts` = ?', [(int)date('G')]);
$db->exec('UPDATE `users` SET `location` = 1, `level` = 10, `maxhp` = 550, `hp` = 550, `exp` = 0, `energy` = `maxenergy` WHERE `user_level` = 0');
$ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
$row = fn (int $id): array => $db->row('SELECT * FROM `v4_residents` WHERE `userid` = ?', [$id]);
$marks = fn (): array => resident_settings()['marks'];

// step 413, on a game that has what a broken gang used to leave behind, run twice as an interrupted upgrade would
$db->insert('v4_resident_gangs', ['gang' => 99999, 'charter' => 'tally', 'city' => 1, 'made' => 1]);
$db->exec('UPDATE `users` SET `gang` = 99999 WHERE `userid` IN (?, ?)', [$ids[0], $ids[1]]);
foreach ([1, 2] as $_) {
    foreach (require 'engine/schema/413-resident-news.php' as $sql) {
        preg_match('/^(ALTER|CREATE)/', $sql) ? $db->change_table($sql) : $db->run($sql);
    }
}
check($one('SELECT COUNT(*) FROM `v4_resident_gangs`') === 0 && $one('SELECT COUNT(*) FROM `users` WHERE `gang` = 99999') === 0, 'gangs that are no more hold nobody, and their charter is free again');
check(($db->row("EXPLAIN SELECT `conf_id` FROM `settings` WHERE `conf_name` = 'resident_marks'")['key'] ?? '') === 'by_name', 'a setting is found by its name');
$other = new mysqli($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$other->query('SET SESSION innodb_lock_wait_timeout = 1');
$db->transaction(function () use ($other): void {
    resident_set('resident_marks', '{"filled":1}');
    $free = true;
    try {
        $free = $other->query("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
    } catch (mysqli_sql_exception) {
        $free = false;
    }
    check($free === true, 'and changing one does not hold the others');
});
$other->close();

// what a win teaches them
$won = [];
for ($i = 0; $i < 20; $i++) {
    $db->exec('UPDATE `users` SET `hp` = 550, `hospital` = 0 WHERE `userid` = ?', [$ids[1]]);
    $won[] = resident_as($user($ids[0]), fn () => fight_win($user($ids[0]), $ids[1], 'leave'))['exp'];
}
check(max($won) <= intdiv(1000, MCC_FIGHT_RESIDENT) && min($won) >= 1, 'a win teaches a resident a fortieth', $won);
[$GLOBALS['mcc_resident_crowd'], $GLOBALS['mcc_resident_pace']] = [10000, 2.5];
$won = [];
for ($i = 0; $i < 20; $i++) {
    $db->exec('UPDATE `users` SET `hp` = 550, `hospital` = 0 WHERE `userid` = ?', [$ids[1]]);
    $won[] = resident_as($user($ids[0]), fn () => fight_win($user($ids[0]), $ids[1], 'leave'))['exp'];
}
unset($GLOBALS['mcc_resident_crowd'], $GLOBALS['mcc_resident_pace']);
check(max($won) <= 1000 / MCC_FIGHT_RESIDENT / 2.5 && min($won) >= 1, 'and less of it where they have more fights in a day', $won);
$db->exec('UPDATE `users` SET `hp` = 550, `hospital` = 0 WHERE `user_level` = 0');
$db->exec('DELETE FROM `attacklogs`');
$db->exec('UPDATE `users` SET `level` = 10 WHERE `userid` = 2');
check(fight_win($user(2), $ids[1], 'leave')['exp'] >= 500, 'and a player as much as before');
$db->exec('UPDATE `users` SET `hp` = 550, `hospital` = 0 WHERE `user_level` = 0');

// the story book
$db->exec('DELETE FROM `v4_resident_news`');
$db->exec('DELETE FROM `v4_wire`');
resident_marks_keep(['filled' => 1]);
resident_news('fight', $ids[0], 'a scuffle', 1);
$m = $marks();
check(!resident_news_out($m) && $one('SELECT COUNT(*) FROM `v4_wire`') === 0, 'a plain fight stays in the book');
resident_news('want', $ids[0], str_repeat('x', 300), 0, 2);
resident_news('gang', $ids[1], 'the big one', 1, 3, $ids[2], 7);
resident_news('rose', $ids[2], 'a later one', 1, 2);
$db->insert('v4_resident_news', ['at' => time() - 7 * 3600, 'kind' => 'gang', 'a' => $ids[0], 'big' => 9, 'text' => 'yesterday']);
check($marks() === ['filled' => 1] && $one('SELECT COUNT(*) FROM `v4_wire`') === 0, 'writing in it touches neither the marks nor the Wire');
$m = $marks();
check(resident_news_out($m) && ($w = $db->row('SELECT * FROM `v4_wire`')) !== null && $w['text'] === 'the big one' && $w['kind'] === 'gang' && (int)$w['userid'] === $ids[1] && $marks()['news'] > 0, 'the best of the last hours goes on the Wire', $w ?? null);
check(!resident_news_out($m) && $one('SELECT COUNT(*) FROM `v4_wire`') === 1, 'and no other for a while');
$m['news'] = time() - MCC_RESIDENT_LINES - 60;
for ($i = 0; $i < MCC_RESIDENT_LINES_BUSY[0]; $i++) {
    wire_post('event', 2, 'did something');
}
check(!resident_news_out($m), 'longer when players make the news');
$m['news'] = time() - MCC_RESIDENT_LINES_BUSY[1] - 60;
check(resident_news_out($m) && $db->value('SELECT `kind` FROM `v4_wire` ORDER BY `id` DESC LIMIT 1') === 'event' && $db->value('SELECT `text` FROM `v4_wire` ORDER BY `id` DESC LIMIT 1') === 'a later one', 'then the next, as a happening');
$db->exec('DELETE FROM `v4_resident_news`');
foreach (['a cell', 'another cell'] as $text) {
    resident_news('jail', $ids[0], $text, 1, 2);
}
$m['news'] = 0;
check(resident_news_out($m) && $db->value('SELECT `kind` FROM `v4_wire` ORDER BY `id` DESC LIMIT 1') === 'crime', 'somebody sent to the cells is a story about crime');
$m['news'] = 0;
check(!resident_news_out($m), 'and the next one is not told the same day');
$db->run("UPDATE `v4_resident_news` SET `at` = `at` - ? WHERE `wired` = 1", [MCC_RESIDENT_CRIME_REST + 60]);
check(resident_news_out($m), 'but after half a day it may be');
$db->exec('DELETE FROM `v4_resident_news`');
foreach ([[50, 1, 0], [51, 2, 0], [52, 2, 40]] as [$n, $big, $days]) {
    $db->insert('v4_resident_news', ['id' => $n, 'at' => time() - $days * 86400, 'kind' => 'fight', 'a' => $ids[0], 'big' => $big, 'text' => 'old']);
}
$db->insert('v4_resident_news', ['id' => 39999, 'at' => time(), 'kind' => 'fight', 'a' => $ids[0], 'text' => 'new']);
resident_news('fight', $ids[0], 'the one that turns the page');
check(array_map('intval', array_column($db->all('SELECT `id` FROM `v4_resident_news` ORDER BY `id`'), 'id')) === [51, 39999, 40000], 'old scuffles go out of the book, and news stays a month');
$db->exec('DELETE FROM `v4_resident_news`');
$db->exec('UPDATE `users` SET `exp` = 9999999, `level` = 19 WHERE `userid` = ?', [$ids[0]]);
resident_level($user($ids[0]));
resident_level($user($ids[0]));
check((int)$user($ids[0])['level'] === 21 && $one("SELECT COUNT(*) FROM `v4_resident_news` WHERE `kind` = 'rose' AND `big` = 2") === 1, 'every tenth level is a story');
$db->exec("UPDATE `v4_residents` SET `ambition` = 'iron', `goal` = 1, `got` = 0 WHERE `userid` = ?", [$ids[0]]);
resident_got($ids[0], 'iron');
check($db->value("SELECT `text` FROM `v4_resident_news` WHERE `kind` = 'want'") === 'lifted the anvil outside the smithy', 'and so is an ambition reached');
$db->exec('UPDATE `users` SET `level` = 10, `exp` = 0 WHERE `userid` = ?', [$ids[0]]);

// something more to do with a turn
$ran = [];
$say = true;
resident_does('testing', ['' => 100000], function (array $r, array $u, array $marks) use (&$ran, &$say): bool {
    $ran[] = [(int)$r['userid'], (int)$u['userid'], (int)$GLOBALS['userid']];
    return $say;
}, 'Trying something new');
$db->exec('UPDATE `users` SET `gang` = 0, `hospital` = 0, `jail` = 0, `new_events` = 0 WHERE `user_level` = 0');
$db->exec('DELETE FROM `v3_travel`');
resident_turn($ids[3]);
check(count($ran) === 1 && $ran[0][0] === $ids[3] && $ran[0][2] === $ids[3], 'what another module adds is drawn, and done as the resident', $ran);
check($row($ids[3])['doing'] === 'testing' && resident_doing($row($ids[3])) === 'Trying something new', 'and said of them in its own words');
$held = $db->insert('v4_fights', ['attacker' => 2, 'defender' => $ids[3], 'city' => 1, 'state' => 'on', 'kit' => '{}', 'log' => '[]', 'started' => time(), 'acted' => time()]);
resident_turn($ids[3]);
check(count($ran) === 1 && resident_fight($ids[4], $ids[3], 'leave') === '', 'nobody goes on with their day, nor is set upon by another resident, while a player is fighting them', $ran);
$db->exec('UPDATE `v4_fights` SET `acted` = ? WHERE `id` = ?', [time() - MCC_FIGHT_IDLE - 5, $held]);
check(!resident_held($ids[3]), 'nor for longer than a fight may stand still');
$db->exec('DELETE FROM `v4_fights` WHERE `id` = ?', [$held]);
$say = false;
resident_turn($ids[3]);
check(count($ran) === 2 && !in_array($row($ids[3])['doing'], ['testing', ''], true), 'when it comes to nothing they do something else', $row($ids[3])['doing']);
$db->exec("UPDATE `v4_residents` SET `trade` = 'dock' WHERE `userid` = ?", [$ids[3]]);
resident_does('testing', ['nobody' => 100000], fn (): bool => (bool)($ran[] = 1));
for ($i = 0; $i < 10; $i++) {
    resident_turn($ids[3]);
}
check(count($ran) === 2, 'one that is not for their trade is never drawn');
resident_does('testing', 100000, function () use ($db, $ids): bool {
    $db->exec('UPDATE `users` SET `money` = 77 WHERE `userid` = ?', [$ids[3]]);
    throw new RuntimeException('test');
});
$had = (int)$user($ids[3])['money'];
$log = ini_set('error_log', '/dev/null');
resident_quietly(fn () => resident_turn($ids[3]));
check((int)$user($ids[3])['money'] === $had && (int)$row($ids[3])['due'] > time(), 'one that breaks undoes the turn, and they have another later');
unset($GLOBALS['mcc_resident_does']['testing']);
$bad = false;
try {
    resident_does('Too long a name', 1, fn (): bool => true);
} catch (InvalidArgumentException) {
    $bad = true;
}
check($bad, 'a name the table cannot hold is refused');

// work for the minute, with nobody else's in the way
$GLOBALS['mcc_resident_steps'] = [];
$steps = [];
$depth = new ReflectionProperty($db, 'tx_depth');
foreach (['one' => 3600, 'two' => 7200] as $key => $every) {
    resident_house_step($key, $every, function (array &$m) use ($key, &$steps, $depth, $db): void {
        $steps[] = [$key, $depth->getValue($db), isset($GLOBALS['mcc_ledger_page'])];
        $m[$key . '_kept'] = count($steps);
    });
}
resident_marks_keep(['filled' => 1, 'seen' => [0, 0, time()], 'prices' => time(), 'tidy' => date('Y-m-d'), 'move' => time(), 'news' => time()]);
$db->exec('UPDATE `v4_residents` SET `due` = ?', [time() + 86400]);
foreach ([1, 2, 3, 4] as $_) {
    resident_tick(500.0);
}
sort($steps);
check(array_column($steps, 0) === ['one', 'two'], 'each piece of work is done once in its time', $steps);
check($steps[0][1] === 0 && $steps[0][2] === false && $steps[1][1] === 0, 'outside any transaction, and as nobody');
$m = $marks();
check(isset($m['one_kept'], $m['two_kept'], $m['step']['one'], $m['step']['two']) && $m['filled'] === 1, 'what it leaves in the marks is kept, and the rest are as they were', $m);
$m['step']['one'] = 1;
resident_marks_keep($m);
resident_house_step('one', 3600, function (array &$m): void {
    $m = [];
    throw new RuntimeException('test');
});
check(resident_steps() === 'one' && resident_steps() === '' && ($n = $marks())['filled'] === 1 && abs($n['step']['one'] + 3600 - time() - 300) <= 3, 'one that breaks spoils nothing and is tried again in five minutes', $marks());
ini_set('error_log', (string)$log);
$GLOBALS['mcc_resident_steps'] = [];
resident_set('resident_paused', '1');
$steps = [];
resident_house_step('one', 1, function () use (&$steps): void {
    $steps[] = 1;
});
resident_tick(500.0);
resident_set('resident_paused', '0');
$GLOBALS['mcc_resident_steps'] = [];
check($steps === [], 'paused, none of it is done');
// twenty of them due at once: quick ones share a minute, slow ones have three places in it, and whoever waited longest is first
foreach ([[0, 60000.0, 18, 'quick ones do not wait for one another, up to six times three'], [30000, 500.0, 3, 'of slow ones there are three in a minute']] as [$sleep, $ms, $want, $what]) {
    $GLOBALS['mcc_resident_steps'] = [];
    $steps = [];
    $m = $marks();
    foreach (range(1, 20) as $i) {
        $m['step']["s{$i}"] = $i;
        resident_house_step("s{$i}", 3600, function () use (&$steps, $i, $sleep): void {
            $steps[] = $i;
            usleep($sleep);
        });
    }
    resident_marks_keep($m);
    resident_tick($ms);
    check($steps === range(1, $want), $what, $steps);
}
$GLOBALS['mcc_resident_steps'] = [];

// jail and hospital
check(resident_doing(['jail' => 75] + $row($ids[3])) === 'In jail for another 1 hour and 15 minutes' && resident_doing(['hospital' => 1] + $row($ids[3])) === 'In hospital for another 1 minute', 'a stay says how long');

// lots that are over
$db->exec('DELETE FROM `v3_auctions`');
$db->exec('DELETE FROM `v4_resident_prices`');
$item = $one('SELECT `itmid` FROM `items` WHERE `itmbuyprice` BETWEEN 50 AND 5000 ORDER BY `itmid` LIMIT 1');
$db->insert('v4_resident_prices', ['item' => $item, 'bid' => 60, 'ask' => 110, 'cost' => 100]);
$lots = function (int $ends) use ($db, $item, $ids): void {
    $db->exec('DELETE FROM `v3_auctions`');
    for ($i = 0; $i < MCC_RESIDENT_LOTS; $i++) {
        $db->insert('v3_auctions', ['seller' => $ids[$i], 'item' => $item, 'qty' => 1, 'start_bid' => 99999999, 'bid' => 0, 'bidder' => 0, 'ends' => time() + $ends, 'status' => 'open', 'created' => time()]);
    }
};
$db->exec('UPDATE `users` SET `money` = 8000 WHERE `user_level` = 0');
$lots(3000);
$full = resident_as($user($ids[9]), fn () => resident_auction($user($ids[9])));
$lots(-60);
check(!$full && resident_as($user($ids[9]), fn () => resident_auction($user($ids[9]))), 'lots whose time is up do not keep the next one out');
$db->exec('DELETE FROM `v3_auctions`');

// their gangs: the vault
$db->exec('DELETE FROM `v4_resident_news`');
foreach ([1, 2, 3] as $i) {                                // a gang of theirs has a city to itself, and half of a small world stays without
    $db->insert('cities', ['cityname' => "Out There {$i}", 'citydesc' => '', 'cityminlevel' => 1]);
}
$make = function () use ($db): array {
    $db->exec('DELETE FROM `v4_resident_charters`');                     // no name has to rest: tests/v4/resident_gangs.py is about that
    $db->exec('UPDATE `users` SET `hospital` = 0, `jail` = 0, `hp` = `maxhp` WHERE `user_level` = 0');
    $had = array_column($db->all('SELECT `gang` FROM `v4_resident_gangs`'), 'gang');
    for ($i = 0; $i < 40 && count($had) === count($now = array_column($db->all('SELECT `gang` FROM `v4_resident_gangs`'), 'gang')); $i++) {
        resident_gangs_form(500);
    }
    $id = (int)array_values(array_diff($now, $had))[0];
    return $db->row('SELECT `g`.*, `x`.`charter`, `x`.`city`, `x`.`week`, `x`.`turf`, `x`.`feud` FROM `gangs` AS `g` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `g`.`gangID` WHERE `g`.`gangID` = ?', [$id]);
};
$fill = function (int $gang, int $money, int $gold) use ($db): void {
    $db->exec('UPDATE `gangs` SET `gangMONEY` = ?, `gangCRYSTALS` = ? WHERE `gangID` = ?', [$money, $gold, $gang]);
};
$give = function (int $gang, int $who, int $money, int $gold) use ($db): void {
    $db->exec('UPDATE `users` SET `gang` = ?, `money` = ?, `crystals` = ? WHERE `userid` = ?', [$gang, $money, $gold, $who]);
    $did = gang_donate($gang, $who, $money, $gold);
    $did['ok'] || check(false, 'a player puts money in', $did);
};
$g = $make();
$gang = (int)$g['gangID'];
check($db->value("SELECT `text` FROM `v4_resident_news` WHERE `kind` = 'gang' AND `gang` = ? AND `big` = 3", [$gang]) === "founded a gang: " . gang_plain($g['gangNAME']), 'a gang founded is a story');
$fill($gang, 300000, 10);
$give($gang, 2, 1000, 4);
$db->insert('v4_gang_tally', ['gang' => $gang, 'userid' => 2, 'stat' => 'vault', 'amount' => 500]);
$turn = fn () => resident_as($user((int)$g['gangPRESIDENT']), fn () => resident_gang_turn($db->row('SELECT * FROM `v4_resident_gangs` WHERE `gang` = ?', [$gang]), $user((int)$g['gangPRESIDENT'])));
$turn();
$v = $db->row('SELECT `gangMONEY`, `gangCRYSTALS` FROM `gangs` WHERE `gangID` = ?', [$gang]);
check((int)$v['gangMONEY'] === MCC_RESIDENT_VAULT + 1500 && (int)$v['gangCRYSTALS'] === 4, 'every week what the city paid is spent, gold too, and what players put in is left, weeks ago or now', $v);

// turf: never more than they are allowed
$db->exec('UPDATE `v4_resident_gangs` SET `turf` = ?, `feud` = ? WHERE `gang` = ?', [MCC_RESIDENT_TURF - 1, time() + 9999, $gang]);
$db->exec('DELETE FROM `v3_turf` WHERE `gang` = ?', [$gang]);
for ($i = 0; $i < 40; $i++) {
    $turn();
}
check($one('SELECT `turf` FROM `v4_resident_gangs` WHERE `gang` = ?', [$gang]) === MCC_RESIDENT_TURF && $one('SELECT SUM(`points`) FROM `v3_turf` WHERE `gang` = ?', [$gang]) === 1, 'their influence stops at the limit exactly');

// a war with a players' gang
$db->exec('UPDATE `users` SET `gang` = 0, `money` = 9000000, `level` = 30, `laston` = ?, `energy` = 100 WHERE `userid` = 3', [time()]);
$mine = gang_found(3, 'The Testers', '')['id'];
$h = $make();
$first = gang_declare($mine, 3, $gang);
$second = gang_declare($mine, 3, (int)$h['gangID']);
check($first['ok'] && !$second['ok'] && str_contains($second['why'], 'One at a time'), 'a players\' gang is at war with one gang of residents at a time', [$first, $second]);
check(gang_declare($mine, 3, (int)$h['gangID'], 0, true)['ok'], 'unless it is called');
gang_war_call_off($one('SELECT `warID` FROM `gangwars` WHERE `warDECLARED` = ?', [(int)$h['gangID']]));
check(war_bar($gang, (int)$h['gangID'])['why'] === null, 'and residents\' gangs are not held to it among themselves', war_bar($gang, (int)$h['gangID']));
$victim = $one('SELECT `userid` FROM `users` WHERE `gang` = ? AND `user_level` = 0 ORDER BY `userid` DESC LIMIT 1', [$gang]);
$beat = function () use ($db, $user, $victim): ?array {
    $db->exec('UPDATE `users` SET `hp` = `maxhp`, `hospital` = 0 WHERE `userid` = ?', [$victim]);
    return fight_win($user(3), $victim, 'hospitalise');
};
$respect = fn (): array => [$one('SELECT `gangRESPECT` FROM `gangs` WHERE `gangID` = ?', [$mine]), $one('SELECT `gangRESPECT` FROM `gangs` WHERE `gangID` = ?', [$gang])];
$was = $respect();
$got = [];
for ($i = 0; $i < 6; $i++) {
    $got[] = $beat()['respect'];
}
check($got === [3, 3, 3, 0, 0, 0] && $respect() === [$was[0] + 9, $was[1] - 9], 'the same win over and over moves no more respect than it scores', [$got, $was, $respect()]);
// nor can a player who sits with them give it away, beaten or beating
$was = $respect();
[$kept, $sat] = [$user(2), (int)$user(2)['gang']];
$db->exec('UPDATE `users` SET `gang` = ?, `hp` = `maxhp`, `hospital` = 0 WHERE `userid` = 2', [$gang]);
$got = fight_win($user(3), 2, 'hospitalise')['respect'];
$db->exec('UPDATE `users` SET `hp` = `maxhp`, `hospital` = 0, `energy` = `maxenergy`, `level` = 30 WHERE `userid` IN (2, 3)');
$lose = function (int $who) use ($db, $user): int {
    $f = ['id' => 0, 'attacker' => $who, 'defender' => 3, 'city' => 1, 'kit' => [], 'turn' => 3, 'log' => [], 'ahp' => 0, 'dhp' => 50, 'state' => 'on'];
    return (int)$db->transaction(fn (): array => fight_lose($f, $user($who), $user(3)))['respect'];
};
$lost = $lose(2);
check($got === 0 && $lost === 0 && $respect() === $was, 'a player who sits with them cannot give their respect away', [$got, $lost, $was, $respect()]);
$db->exec('UPDATE `users` SET `hp` = ?, `hospital` = ?, `level` = ?, `gang` = ? WHERE `userid` = 2', [$kept['hp'], $kept['hospital'], $kept['level'], $sat]);
$other = $one('SELECT `userid` FROM `users` WHERE `gang` = ? AND `user_level` = 0 AND `userid` <> ? ORDER BY `userid` DESC LIMIT 1', [$gang, $victim]);
$many = [];
for ($i = 0; $i < 6; $i++) {
    $many[] = $lose($other);
}
check($many === [-1, -1, -1, 0, 0, 0], 'and one of theirs who loses over and over costs them no more than it scores', $many);
$db->exec('UPDATE `gangs` SET `gangRESPECT` = 0 WHERE `gangID` = ?', [$gang]);
check($beat() !== null && $one('SELECT COUNT(*) FROM `gangs` WHERE `gangID` = ?', [$gang]) === 1, 'nor does it break a gang');

// broken in a war, with a player inside: nothing of the city's is shared out
$db->exec('DELETE FROM `v4_war_hits`');
$db->exec('UPDATE `gangs` SET `gangRESPECT` = 2 WHERE `gangID` = ?', [$gang]);
$fill($gang, 321000, 14);
$db->exec('UPDATE `users` SET `money` = 0, `crystals` = 0 WHERE `gang` = ?', [$gang]);
$beat();
check($one('SELECT COUNT(*) FROM `gangs` WHERE `gangID` = ?', [$gang]) === 0 && (int)$user(2)['money'] <= 1500 && (int)$user(2)['crystals'] <= 4 && $one('SELECT SUM(`crystals`) FROM `users` WHERE `user_level` = 0') + (int)$user(2)['crystals'] === 4, 'a friend inside a gang that is broken gets no more than players put in', [$user(2)['money'], $user(2)['crystals']]);
check($one('SELECT COUNT(*) FROM `v4_resident_gangs` WHERE `gang` = ?', [$gang]) === 0 && $one("SELECT COUNT(*) FROM `v4_resident_news` WHERE `gang` = ? AND `text` LIKE '%broken in a war'", [$gang]) === 1, 'its charter is free, and it is in the book');
$db->run("INSERT INTO `v4_resident_gangs` (`gang`, `charter`, `city`, `made`) VALUES (88888, 'lost', 1, 1)");
for ($i = 0; $i < 60; $i++) {
    resident_gangs_form(1);
}
check($one('SELECT COUNT(*) FROM `users` WHERE `gang` = 88888') === 0, 'nobody is taken into a gang that is not there');
$db->run('DELETE FROM `v4_resident_gangs` WHERE `gang` = 88888');

// left to the player inside: with an empty vault, and what they put in
$db->exec('UPDATE `users` SET `crystals` = 0 WHERE `user_level` = 0');
$gang = (int)$h['gangID'];
$fill($gang, 200000, 10);
$give($gang, 4, 700, 0);
$db->exec('UPDATE `users` SET `gang` = 0 WHERE `gang` = ? AND `user_level` = 0 AND `userid` <> ?', [$gang, (int)$h['gangPRESIDENT']]);
resident_gang_fold($gang);
$v = $db->row('SELECT * FROM `gangs` WHERE `gangID` = ?', [$gang]);
check((int)$v['gangPRESIDENT'] === 4 && (int)$v['gangMONEY'] === 700 && (int)$v['gangCRYSTALS'] === 0, 'a gang left to a player comes with what players put in', $v);
$g = $make();
$fill((int)$g['gangID'], 200000, 10);
$db->exec('UPDATE `users` SET `gang` = 0 WHERE `gang` = ? AND `userid` <> ?', [(int)$g['gangID'], (int)$g['gangPRESIDENT']]);
resident_gang_fold((int)$g['gangID']);
check($one('SELECT COUNT(*) FROM `gangs` WHERE `gangID` = ?', [(int)$g['gangID']]) === 0 && $one('SELECT SUM(`crystals`) FROM `users` WHERE `user_level` = 0') === 0 && $one("SELECT COUNT(*) FROM `v4_resident_news` WHERE `gang` = ? AND `big` = 3 AND `text` LIKE 'has turned the key on%'", [(int)$g['gangID']]) === 1, 'one with nobody left closes, and that is a story');

// leaving
$db->exec('DELETE FROM `v3_bounties`');                                 // they may have put prices on one another by now
$go = $ids[12];
$db->exec('UPDATE `users` SET `gang` = 0, `bankmoney` = -1, `money` = 0 WHERE `userid` = 2');
$price = fn (int $target, int $placer): int => $db->insert('v3_bounties', ['target' => $target, 'placer' => $placer, 'amount' => 5000, 'anonymous' => 0, 'placed' => time(), 'status' => 'open', 'ends' => time() + 9999]);
[$on, $by, $not] = [$price($go, 2), $price($ids[13], $go), $price($ids[13], 2)];
$db->insert('v3_stalls', ['userid' => $go, 'name' => 'Odds', 'opened' => 1]);
$db->insert('v3_stall_stock', ['userid' => $go, 'item' => $item, 'qty' => 1, 'price' => 5]);
$gone = [];
$fail = true;
resident_on_depart(function (int $id) use (&$gone, &$fail, $db, $depth): void {
    $gone = [$id, $depth->getValue($db) > 0, (int)$db->value('SELECT `location` FROM `users` WHERE `userid` = ?', [$id])];
    if ($fail) {
        throw new RuntimeException('test');
    }
});
$log = ini_set('error_log', '/dev/null');
resident_quietly(fn () => resident_depart($go));
ini_set('error_log', (string)$log);
check((int)$row($go)['state'] === 1 && $one("SELECT COUNT(*) FROM `v3_bounties` WHERE `status` = 'open'") === 3, 'if something that clears up fails, they stay, and nothing has changed');
$fail = false;
resident_depart($go);
check($gone === [$go, true, 1] && (int)$row($go)['state'] === 0, 'other modules clear up inside the departure, while they are still there', $gone);
check($one("SELECT COUNT(*) FROM `v3_bounties` WHERE `status` = 'open'") === 1 && $db->value('SELECT `status` FROM `v3_bounties` WHERE `id` = ?', [$not]) === 'open' && (int)$user(2)['money'] === 5000, 'prices on them and by them come down, and the money goes back once', $user(2)['money']);
resident_depart($go);
check((int)$user(2)['money'] === 5000, 'and only once');
check($one('SELECT COUNT(*) FROM `v3_stalls` WHERE `userid` = ?', [$go]) + $one('SELECT COUNT(*) FROM `v3_stall_stock` WHERE `userid` = ?', [$go]) === 0, 'their stall is gone');

// the mark is theirs
foreach (['Rye (resident)', 'Rye (RESIDENTS)', 'Rye ( resident', 'Rye <b>(res</b>ident)'] as $name) {
    check(firm_name($name) === null && stall_name_clean($name) === '' && gang_name_wrong(strip_tags($name)) !== '', "no player can call anything {$name}");
}
check(firm_name('The President (Cafe)') === 'The President (Cafe)' && stall_name_clean('Resident Evils') === 'Resident Evils' && str_contains((string)stall_open(3, 'Me (resident)'), 'mark'), 'other names are as they were');
echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
