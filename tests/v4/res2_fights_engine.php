<?php
/**
 * LMCodes: what residents bring to a fight, and what they do in hospital. tests/v4/res2_fights.py runs this against a fresh game with a world in it:  php tests/v4/res2_fights_engine.php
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
$booked = fn (string $kind, string $what = 'n'): int => $one("SELECT `{$what}` FROM `v4_resident_book` WHERE `day` = ? AND `kind` = ?", [date('Y-m-d'), $kind]);

// ---- how good they are: 600 fights a cell, the player exactly on the curve and as well armed, trading plain blows
$w = resident_words();
$kit = fn (array $s, int $level): array => $s + ['level' => $level, 'max' => 50 + 50 * $level, 'weapons' => ['primary' => [1, 4 * $level]], 'armour_id' => 0, 'armour' => 1.5 * $level, 'damage_bonus' => 0, 'guard_bonus' => 0];
$won = function (string $grade, int $level, int $n) use ($kit, $w): float {
    $you = array_fill_keys(['strength', 'agility', 'guard'], resident_stat($level));
    $wins = 0;
    for ($i = 0; $i < $n; $i++) {
        $t = array_values($w['tempers'])[$i % count($w['tempers'])];
        [$a, $d] = [$kit($you, $level), $kit(resident_stats($grade, $level, $t[2]), $level) + ['orders' => $t[5]]];
        $f = ['state' => 'on', 'turn' => 0, 'a_hp' => $a['max'], 'd_hp' => $d['max'], 'a_max' => $a['max'], 'd_max' => $d['max'], 'a_edge' => 0, 'd_edge' => 0, 'tell' => '', 'pace' => fight_pace($a, $d), 'kit' => ['a' => $a, 'd' => $d], 'log' => []];
        $f['tell'] = fight_policy($f);
        while ($f['state'] === 'on' && $f['turn'] < 90) {
            $f = fight_round($f, 'strike', 'primary');
        }
        $wins += $f['state'] === 'won' ? 1 : 0;
    }
    return 100 * $wins / $n;
};
foreach (['plain' => [85, 100], 'fit' => [60, 90], 'hard' => [38, 66]] as $grade => [$least, $most]) {
    $got = array_map(fn (int $l): float => round($won($grade, $l, 600), 1), [20, 60, 100]);
    check(min($got) >= $least && max($got) <= $most, "against a {$grade} one, an equal wins " . implode(', ', $got) . ' in a hundred at level 20, 60 and 100', $got);
}
$n = array_count_values(array_map(fn (int $id): string => resident_grade($id, 8), range(1, 5000)));
check(abs($n['plain'] / 50 - 60) < 4 && abs($n['fit'] / 50 - 27) < 4 && abs($n['hard'] / 50 - 13) < 4, 'three in five are plain, one in eight is hard', $n);
check(array_unique(array_map(fn (int $id): string => resident_grade($id, 7), range(1, 500))) === ['plain'], 'nobody a beginner meets is anything but plain');
$ok = true;
foreach (MCC_RESIDENT_GRADES as $grade => [, $from, $to]) {
    for ($i = 0; $i < 300; $i++) {
        $s = resident_stats($grade, 40, 'agility');
        $ok = $ok && min($s) >= resident_stat(40) * $from / 100 - .001 && max($s) <= resident_stat(40) * $to / 100 + .001;
    }
}
check($ok, 'what a temper likes best stays inside its grade too');

// ---- what they carry
$list = resident_gear_list();
$ok = true;
$kinds = $type = [];
foreach ([1, 5, 20, 60, 100] as $level) {
    foreach (['weapon', 'armor'] as $what) {
        $seen = [];
        for ($i = 0; $i < 400; $i++) {
            $item = $list[resident_gear_pick($what, $level, 'watch')];
            $seen[(int)$item['itmid']] = 1;
            $ok = $ok && (int)$item[$what] > 0 && ($what === 'armor' || (int)$item['armor'] === 0) && $item['itmbuyprice'] <= resident_gear_budget($level) && $item['itmbuyprice'] * 10 >= resident_gear_budget($level);
        }
        $kinds["{$what} {$level}"] = count($seen);
    }
}
check($ok, 'everything they are given is out of the shops, within their means, and no weapon is a coat');
check(min(array_diff_key($kinds, ['weapon 1' => 1, 'armor 1' => 1])) >= 4, 'and there is some choice at every level', $kinds);
foreach (['watch' => 0, 'butcher' => 0] as $trade => $_) {
    for ($i = 0; $i < 600; $i++) {
        $type[$trade] = ($type[$trade] ?? 0) + ((int)$list[resident_gear_pick('weapon', 30, $trade)]['itmtype'] === 4 ? 1 : 0);
    }
}
check($type['watch'] > $type['butcher'] + 60, 'a watchman leans to guns and a butcher does not', $type);

$db->exec('UPDATE `users` SET `laston` = 0');
$db->exec("UPDATE `settings` SET `conf_value` = '90' WHERE `conf_name` = 'resident_target'");
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
$db->exec('DELETE FROM `v3_perk_uses`');
resident_move_in(90);
$ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
check(count($ids) === 90, 'ninety live here', count($ids));
check($one('SELECT COUNT(*) FROM `users` WHERE `user_level` = 0 AND `username` LIKE \'%(resident)\' AND (`equip_primary` = 0 OR `equip_armor` = 0)') === 0, 'nobody arrives without a weapon and a coat');
$second = array_filter($ids, fn (int $id): bool => (int)$user($id)['equip_secondary'] > 0);
check(count($second) > 5 && !array_filter($second, fn (int $id): bool => (int)$user($id)['level'] < 15 || $user($id)['equip_secondary'] === $user($id)['equip_primary']), 'some have a second weapon, none below level 15, and not the same thing twice', count($second));
$over = $db->all('SELECT `u`.`userid`, `u`.`level`, GREATEST(`s`.`strength`, `s`.`agility`, `s`.`guard`) AS `top` FROM `users` AS `u` INNER JOIN `userstats` AS `s` ON `s`.`userid` = `u`.`userid` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid`');
check(!array_filter($over, fn (array $r): bool => (float)$r['top'] > resident_stat_most((int)$r['userid'], (int)$r['level']) * 1.0001), 'and nobody is stronger than their grade');

// ---- the gym stops there
$id = $ids[0];
$db->exec('UPDATE `users` SET `level` = 10, `maxhp` = 550, `hp` = 550, `exp` = 0, `location` = 1, `hospital` = 0, `jail` = 0, `money` = 8000, `maxwill` = 100 WHERE `userid` = ?', [$id]);
$most = resident_stat_most($id, 10);
$db->exec('UPDATE `userstats` SET `strength` = ?, `agility` = ?, `guard` = ? WHERE `userid` = ?', [$most - 1, $most + 50, $most - 1, $id]);
$r = $db->row('SELECT * FROM `v4_residents` WHERE `userid` = ?', [$id]);
for ($i = 0; $i < 30; $i++) {
    $db->exec('UPDATE `users` SET `energy` = 30, `maxenergy` = 30, `will` = 100 WHERE `userid` = ?', [$id]);
    resident_as($user($id), fn () => resident_train($r, $user($id)));
}
$s = $db->row('SELECT * FROM `userstats` WHERE `userid` = ?', [$id]);
check(abs((float)$s['strength'] - $most) < .01 && abs((float)$s['guard'] - $most) < .01, 'thirty mornings in the gym end at the top of the grade', [$most, $s]);
check(abs((float)$s['agility'] - $most - 50) < .01, 'and whoever was stronger already is left as they are');

// ---- better things as they rise
$bat = (int)$db->value("SELECT `itmid` FROM `items` WHERE `itmname` = 'Broken Bottle'");
$db->exec('UPDATE `users` SET `level` = 12, `equip_primary` = ?, `equip_armor` = 0, `equip_secondary` = 0, `money` = 3000 WHERE `userid` = ?', [$bat, $id]);
$before = [$booked('gear', 'money'), 3000];
$n = 0;
while ($n < 12 && resident_gear_wants($user($id))) {
    $db->transaction(fn () => resident_as($user($id), fn () => resident_rearm($r, $user($id))));
    $n++;
}
$u = $user($id);
check(!in_array('armor', resident_gear_wants($u), true) || resident_gear_worth((int)$u['equip_armor']) > 0, 'somebody without a coat gets one');
check(resident_gear_worth((int)$u['equip_primary']) > 90 && (int)$u['money'] > 0 && $booked('gear', 'money') - $before[0] === (int)$u['money'] - 3000, 'they pay for it out of their pocket, and never all of it', [$u['money'], $booked('gear', 'money')]);
$db->exec('UPDATE `users` SET `level` = 3, `money` = 3000 WHERE `userid` = ?', [$id]);
$u = $user($id);
check(resident_gear_wants($u) === [] && !resident_as($u, fn () => resident_rearm($r, $u)) && $user($id) === $u, 'with good things on them they leave the shop alone');

// ---- what a player sells them
$sell = function (int $item, int $price, int $qty = 1) use ($db): array {
    $db->exec('DELETE FROM `itemmarket`');
    $m = $db->insert('itemmarket', ['imITEM' => $item, 'imADDER' => 2, 'imPRICE' => $price, 'imCURRENCY' => 'money', 'imQTY' => $qty]);
    return ['imID' => $m, 'imITEM' => $item, 'imPRICE' => $price, 'imQTY' => $qty, 'imADDER' => 2, 'level' => 40];
};
$named = fn (string $name): int => (int)$db->value('SELECT `itmid` FROM `items` WHERE `itmname` = ?', [$name]);
$db->exec('UPDATE `users` SET `level` = 40 WHERE `userid` = 2');
$db->exec('DELETE FROM `v4_resident_sales`');
$db->exec('DELETE FROM `events`');
$db->exec('UPDATE `users` SET `level` = 12, `equip_primary` = ?, `equip_armor` = 0, `money` = 20000 WHERE `userid` = ?', [$bat, $id]);
$db->transaction(fn () => resident_as($user($id), fn () => resident_buys($user($id), $sell($named('Boathook'), 5000))));
check((int)$user($id)['equip_primary'] === $named('Boathook') && $one('SELECT COALESCE(SUM(`inv_qty`), 0) FROM `inventory` WHERE `inv_userid` = ? AND `inv_itemid` = ?', [$id, $named('Boathook')]) === 0, 'a better weapon bought from a player is in their hand, and not in their bag as well');
check(str_contains((string)$db->value('SELECT `evTEXT` FROM `events` WHERE `evUSER` = 2'), 'bought your Boathook x1 from the market'), 'the seller is told what they always were');
$db->transaction(fn () => resident_as($user($id), fn () => resident_buys($user($id), $sell($named('Flick Knife'), 900))));
check((int)$user($id)['equip_primary'] === $named('Boathook'), 'a worse one is not');
$db->exec('UPDATE `users` SET `level` = 5 WHERE `userid` = ?', [$id]);
$db->transaction(fn () => resident_as($user($id), fn () => resident_buys($user($id), $sell($named('Crowbar'), 7000))));
check((int)$user($id)['equip_primary'] === $named('Boathook'), 'nor one too grand for their level');

// ---- those who were here before
$db->exec('UPDATE `userstats` SET `strength` = 1, `agility` = 1, `guard` = 4000000 WHERE `userid` IN (SELECT `userid` FROM `v4_residents`)');
$db->exec('UPDATE `users` SET `equip_primary` = 0, `equip_secondary` = 0 WHERE `userid` IN (SELECT `userid` FROM `v4_residents`)');
$db->exec('UPDATE `users` SET `equip_primary` = ? WHERE `userid` = ?', [$bat, $ids[1]]);
$m = ['other' => 5];
$steps = [];
while (($m['gear'] ?? 0) >= 0 && count($steps) < 9) {
    resident_gear_step($m);
    $steps[] = $one('SELECT COUNT(*) FROM `users` WHERE `equip_primary` > 0 AND `userid` IN (SELECT `userid` FROM `v4_residents`)');
}
check($m === ['other' => 5, 'gear' => -1] && $steps[0] === 40 && $steps[1] === 80 && end($steps) === $one('SELECT COUNT(*) FROM `v4_residents`') && (int)$user($ids[1])['equip_primary'] === $bat, 'forty at a time are given what they lack, and keep what they have', [$m, $steps]);
$bad = 0;
foreach ($db->all('SELECT `s`.*, `u`.`level` FROM `userstats` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `s`.`userid`') as $s) {
    $grade = resident_grade((int)$s['userid'], (int)$s['level']);
    $least = $grade === 'plain' ? 1 : round(resident_stat((int)$s['level']) * MCC_RESIDENT_GRADES[$grade][1] / 100, 4);
    $bad += (float)$s['guard'] !== 4000000.0 || (float)$s['strength'] < $least * .9999 || ($grade === 'plain' && (float)$s['strength'] !== 1.0) ? 1 : 0;
}
check($bad === 0, 'the fit and the hard are brought up to it, and nobody is brought down', $bad);
$db->exec('UPDATE `users` SET `equip_primary` = 0 WHERE `userid` = ?', [$id]);
resident_gear_step($m);
check((int)$user($id)['equip_primary'] === 0 && $m['gear'] === -1, 'once it is over it is over');

// ---- a resident comes for a player who has left orders
$db->exec('DELETE FROM `v4_fights`');
$db->exec('DELETE FROM `events`');
$db->exec('UPDATE `v4_residents` SET `rival` = 0, `home` = 1');
$even = function (int $a, int $d = 2) use ($db): void {
    $db->exec('DELETE FROM `v4_fair`');                      // whoever was beaten is left alone for a while
    foreach ([$a, $d] as $who) {
        $db->exec('UPDATE `users` SET `level` = 10, `maxhp` = 550, `hp` = 550, `energy` = 30, `maxenergy` = 30, `hospital` = 0, `jail` = 0, `location` = 1, `gang` = 0, `equip_primary` = 0, `equip_secondary` = 0, `equip_armor` = 0, `exp` = 0, `signedup` = 1000000000, `laston` = ? WHERE `userid` = ?', [$who === 2 ? time() : 0, $who]);
        $db->exec('UPDATE `userstats` SET `strength` = 270, `agility` = 270, `guard` = 270 WHERE `userid` = ?', [$who]);
    }
};
$come = function (int $a, string $how = 'leave') use ($user, $even): string {
    $even($a);
    return resident_as($user($a), fn (): string => resident_fight($a, 2, $how));
};
$db->run("REPLACE INTO `v4_fight_orders` (`userid`, `first`, `hurt`, `them`, `since`) VALUES (2, 'guard', 'guard', 'guard', 1)");
$guards = function () use ($db): float {
    $n = $g = 0;
    foreach ($db->all('SELECT `log` FROM `v4_fights` WHERE `defender` = 2') as $r) {
        foreach (json_decode($r['log'], true) as $b) {
            $n += $b['side'] === 'd' ? 1 : 0;
            $g += $b['side'] === 'd' && $b['move'] === 'guard' ? 1 : 0;
        }
    }
    return 100 * $g / max(1, $n);
};
$out = [];
for ($i = 0; $i < 100; $i++) {
    $out[] = $come($ids[$i % 80]);
}
$n = array_count_values($out);
$rows = array_column($db->all('SELECT `state`, COUNT(*) AS `n` FROM `v4_fights` GROUP BY `state`'), 'n', 'state');
check(($n['won'] ?? 0) > 5 && ($n['lost'] ?? 0) > 5 && ($rows['done'] ?? 0) == $n['won'] && $rows['lost'] == $n['lost'] && !array_diff(array_keys($rows), ['done', 'lost', 'void']), 'each fight is written down once, as over: won, lost or broken off', [$n, $rows]);
$with = $guards();
$f = $db->row("SELECT * FROM `v4_fights` WHERE `state` = 'done' ORDER BY `id` DESC LIMIT 1");
$k = json_decode($f['kit'], true);
check($k['d']['orders'] === ['first' => 'guard', 'hurt' => 'guard', 'them' => 'guard'] && $k['from'] === [550, 550] && (int)$f['ended'] > 0 && $f['ending'] === 'leave' && (int)$f['turn'] > 0, 'with the orders and where both began', $f['ending']);
check(fight_open((int)$f['attacker']) === null && $one("SELECT COUNT(*) FROM `v4_fights` WHERE `ended` = 0 OR `state` IN ('on', 'won')") === 0, 'nobody is left with a fight to finish');
$events = array_column($db->all('SELECT `evTEXT` FROM `events` WHERE `evUSER` = 2'), 'evTEXT');
check(count($events) === 100 && count(array_filter($events, fn (string $t): bool => preg_match("~stance\.php\?fight=\d+'>See the fight~", $t) === 1)) === 100, 'and each time the player is told where to see it', $events[0] ?? '');
check(count(orders_fights(2)) === MCC_ORDER_LISTED && orders_fight(2, (int)$f['id']) !== null && orders_fight(3, (int)$f['id']) === null, 'it is on their list and in nobody else\'s');
$db->exec('DELETE FROM `v4_fights`');
$db->exec('DELETE FROM `v4_fight_orders`');
for ($i = 0; $i < 100; $i++) {
    $come($ids[$i % 80], 'mug');
}
$none = $guards();
check($with > $none + 2 && $none > 3, sprintf('orders to stay behind the guard are followed: %.0f%% of the moves, %.0f%% without', $with, $none));
$gone = (int)$db->value('SELECT `attacker` FROM `v4_fights` LIMIT 1');
$db->exec("UPDATE `users` SET `money` = 0 WHERE `userid` = ?", [$gone]);
check($one('SELECT COUNT(*) FROM `v4_residents` AS `r` WHERE `r`.`userid` = ? AND ' . MCC_RESIDENT_FREE_SQL, [$gone]) === 1 && resident_depart($gone) === $gone, 'it does not keep whoever started it from leaving the city');
$db->exec('DELETE FROM `v4_fights`');
[$x, $y] = array_values(array_diff($ids, [$gone]));
$even($x, $y);
resident_as($user($x), fn (): string => resident_fight($x, $y, 'leave'));
check($one('SELECT COUNT(*) FROM `v4_fights`') === 0 && $one('SELECT COUNT(*) FROM `attacklogs` WHERE `attacker` = ? AND `attacked` = ?', [$x, $y]) === 1, 'a fight between two of them is not written down like that');

// however many mean to, one resident a day
$db->exec('DELETE FROM `attacklogs`');
$db->exec('DELETE FROM `v4_resident_bonds`');
foreach (array_slice(array_diff($ids, [$gone]), 0, 20) as $a) {
    $even($a);
    $db->run('INSERT INTO `v4_resident_bonds` (`resident`, `userid`, `standing`, `note`, `hit`, `revenge`, `at`) VALUES (?, 2, -3, ?, 0, ?, ?)', [$a, 'beat', time() - 60, time()]);
    $r = $db->row('SELECT * FROM `v4_residents` WHERE `userid` = ?', [$a]);
    resident_as($user($a), fn (): bool => resident_grudge($r, $user($a), []));
}
check($one('SELECT COUNT(*) FROM `v4_fights` WHERE `defender` = 2') === 1, 'twenty with a score to settle make one fight in a day', $one('SELECT COUNT(*) FROM `v4_fights` WHERE `defender` = 2'));

// ---- a player starts on a resident: their temper is their orders, and the tent has none
foreach (['cold' => 'guard', 'hot' => 'hard'] as $temper => $plan) {
    $db->exec('DELETE FROM `v4_fights`');
    $even($x);
    $db->exec('UPDATE `v4_residents` SET `temper` = ? WHERE `userid` = ?', [$temper, $x]);
    $f = $db->transaction(fn () => fight_start(2, $x));
    check(is_array($f) && $f['kit']['d']['orders'] === $w['tempers'][$temper][5] && $f['kit']['d']['orders']['first'] === $plan && !isset($f['kit']['d']['habit']), "started on, a {$temper} one fights that way", is_array($f) ? '' : $f);
}
$ok = true;
foreach ($w['tempers'] as $t) {
    $ok = $ok && array_keys($t[5]) === array_keys(MCC_ORDER_MOMENTS) && !array_diff($t[5], array_keys(MCC_ORDER_PLANS));
}
check($ok, 'every temper has a plan for every moment');
$db->exec('DELETE FROM `v4_fights`');
$db->exec('UPDATE `users` SET `attacking` = 0');
$bot = $one('SELECT `b`.`cb_npcid` FROM `challengebots` AS `b` INNER JOIN `users` AS `u` ON `u`.`userid` = `b`.`cb_npcid` LIMIT 1');
$even($x, 2);
$db->exec('UPDATE `users` SET `location` = 1, `hospital` = 0, `hp` = `maxhp` WHERE `userid` = ?', [$bot]);
$f = $bot > 0 ? $db->transaction(fn () => fight_start(2, $bot)) : [];
check(is_array($f) && $f && !isset($f['kit']['d']['orders']) && isset($f['kit']['d']['habit']), 'the tent has habits and no orders', is_array($f) ? '' : $f);
$db->exec('DELETE FROM `v4_fights`');
$db->exec('UPDATE `users` SET `attacking` = 0');

// ---- the ward
resident_prices_keep();
$salts = $named('Smelling Salts');
$bid = $one('SELECT `bid` FROM `v4_resident_prices` WHERE `item` = ?', [$salts]);
check($bid > 0, 'they deal in medicine', $bid);
$bed = function (int $min, int $money, int $city = 1) use ($db, $x): void {
    $db->exec('UPDATE `users` SET `hospital` = ?, `money` = ?, `location` = ?, `hp` = 1 WHERE `userid` = ?', [$min, $money, $city, $x]);
};
$send = fn (array $marks): bool => $db->transaction(fn (): bool => resident_as($user($x), fn (): bool => resident_ward($user($x), $marks)));
$db->exec('DELETE FROM `v4_resident_sales`');
$db->exec('UPDATE `users` SET `level` = 40, `money` = 0 WHERE `userid` = 2');
$bed(25, 20000);
$l = $sell($salts, $bid, 10);
check($send(['seen' => [$l['imID'] - 1]]) && $one('SELECT `imQTY` FROM `itemmarket`') === 10, 'a player\'s medicine is left alone until others have had their pick');
$bed(25, 20000);
check($send(['seen' => [$l['imID']]]) && $one('SELECT `imQTY` FROM `itemmarket`') === 7 && (int)$user($x)['hospital'] === 0, 'then they buy three and are on their feet', [$one('SELECT `imQTY` FROM `itemmarket`'), $user($x)['hospital']]);
check((int)$user(2)['money'] === 3 * $bid && $one('SELECT `spent` FROM `v4_resident_sales` WHERE `userid` = 2') > 0 && $one('SELECT COUNT(*) FROM `inventory` WHERE `inv_userid` = ? AND `inv_itemid` = ?', [$x, $salts]) === 0, 'the player is paid, it counts against the day, and the medicine is gone');
$db->exec('UPDATE `v4_resident_sales` SET `spent` = ?', [resident_cap(40)]);
$bed(60, 20000);
$was = $booked('medicine', 'money');
check($send(['seen' => [$l['imID']]]) && $one('SELECT `imQTY` FROM `itemmarket`') === 7 && (int)$user($x)['hospital'] < 60, 'when that player has had their limit it is the shop\'s', $user($x)['hospital']);
check((int)$user($x)['money'] >= 18000 && (int)$user($x)['money'] < 20000 && $booked('medicine', 'money') - $was === (int)$user($x)['money'] - 20000, 'for no more than a tenth of their pocket, and the money is gone', $user($x)['money']);
$db->exec('DELETE FROM `itemmarket`');
$bed(60, 100);
check(!$send(['seen' => [0]]) && (int)$user($x)['hospital'] === 60 && (int)$user($x)['money'] === 100, 'nobody without the money is cured');

// a real turn of theirs, in bed
$db->exec('UPDATE `v4_residents` SET `starts` = ? WHERE `userid` = ?', [(int)date('G'), $x]);
$bed(60, 20000);
for ($i = 0; $i < 60 && (int)$user($x)['hospital'] === 60; $i++) {
    resident_turn($x);
}
check((int)$user($x)['hospital'] < 60, 'their own turns get them out sooner', $i);
$bed(19, 20000);
for ($i = 0; $i < 25; $i++) {
    resident_turn($x);
}
check((int)$user($x)['hospital'] === 19, 'but nobody pays for the last few minutes');
$db->exec('UPDATE `v4_residents` SET `starts` = ? WHERE `userid` = ?', [((int)date('G') + 5) % 24, $x]);
$bed(60, 20000);
for ($i = 0; $i < 25; $i++) {
    resident_turn($x);
}
check((int)$user($x)['hospital'] === 60, 'or in their sleep');
echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
