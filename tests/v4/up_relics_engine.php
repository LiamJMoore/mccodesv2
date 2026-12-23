<?php
/** Lost bags, chalk, the guide in the museum, the swap board and the visiting shows: the rules, without the pages. Run by tests/v4/up_relics.py. */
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
$_SERVER['SCRIPT_NAME'] ??= '/under.php';
$one = fn (string $q, array $p = []): mixed => $GLOBALS['db']->value($q, $p);
$cash = fn (int $u): int => (int)$GLOBALS['db']->value('SELECT `money` FROM `users` WHERE `userid` = ?', [$u]);
$holds = fn (int $u, string $k): int => (int)$GLOBALS['db']->value('SELECT `qty` FROM `v4_relics` WHERE `userid` = ? AND `relic` = ?', [$u, $k], 0);
$fresh = function () use ($db): void {
    $db->exec("DELETE FROM `v3_perk_uses` WHERE `perk` = 'lost_bag'");
    foreach (['v4_under_bags', 'v4_relics', 'v4_museum_offers', 'v4_museum_loans', 'v4_museum_sets', 'v4_museum_weeks', 'v4_marks', 'v4_household_members', 'v4_under_chalk'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    $db->exec("UPDATE `users` SET `money` = 1000, `level` = 10, `lastip` = '', `lastip_login` = '', `lastip_signup` = '', `email` = CONCAT('p', `userid`, '@example.test') WHERE `userid` IN (2, 3, 4)");
};
$lay = fn (array $b = []): int => $GLOBALS['db']->insert('v4_under_bags', $b + ['owner' => 3, 'city' => 1, 'depth' => 5, 'money' => 0, 'relic' => '', 'state' => 'lying', 'at' => time()]);
$trip = fn (array $r = []): array => $r + ['userid' => 2, 'city' => 1, 'depth' => 5, 'bag' => ['money' => 0, 'relics' => []]];

// ---- a lost bag takes the place of a find, and is worth exactly as much
$fresh();
$wrong = $met = 0;
foreach ([1, 700, 5000, 45000, 999999] as $lost) {
    foreach ([300, 5000, 60000] as $find) {
        $db->exec("DELETE FROM `v3_perk_uses` WHERE `perk` = 'lost_bag'");
        $db->exec('DELETE FROM `v4_under_bags`');
        $lay(['money' => $lost]);
        $b = lost_meet($trip(), 'scrap', $find, 1);
        $met += $b === null ? 0 : 1;
        $wrong += $b !== null && $b['money'] + $b['rest'] === $find && $b['money'] <= $lost ? 0 : 1;
    }
}
check($met === 15 && $wrong === 0, 'a bag of money, small or huge, comes to exactly the scrap that lay there', [$met, $wrong]);
$wrong = 0;
foreach (MCC_RELICS as $lost => $l) {
    foreach (['token', 'sign', 'watch'] as $find) {
        $db->exec("DELETE FROM `v3_perk_uses` WHERE `perk` = 'lost_bag'");
        $db->exec('DELETE FROM `v4_under_bags`');
        $lay(['relic' => $lost]);
        $b = lost_meet($trip(), 'relic', $find, 1);
        $wrong += ($b === null) === ($l[1] !== MCC_RELICS[$find][1]) && ($b === null || $b['relic'] === $lost) ? 0 : 1;
    }
}
check($wrong === 0, 'and a relic in one only ever takes the place of a relic of the same grade', $wrong);

// ---- who may come across which
$cases = [
    'one of your own' => [['owner' => 2], []], 'one under another city' => [['city' => 2], []], 'one that has lain too long' => [['at' => time() - MCC_LOST_DAYS * 86400 - 60], []],
    'one three levels away' => [['depth' => 8], []], 'one somebody has picked up' => [['state' => 'carried', 'finder' => 4], []], 'one by the bottom, where there is always a rare relic' => [['depth' => 12], ['depth' => 12]],
];
foreach ($cases as $what => [$bag, $r]) {
    $fresh();
    $lay($bag + ['money' => 500]);
    check(lost_meet($trip($r), 'scrap', 900, 1) === null, "nobody comes across {$what}");
}
$fresh();
$lay(['money' => 500]);
check(lost_meet($trip(), 'scrap', 900, 0) === null && lost_meet($trip(), 'oil', 2, 1) === null && lost_meet($trip(), 'none', 0, 1) === null, 'nor one where the way had no room for it, or where there was nothing');
$db->exec("UPDATE `users` SET `lastip` = '10.9.8.7' WHERE `userid` IN (2, 3)");
check(lost_meet($trip(), 'scrap', 900, 1) === null, 'nor one lost from the same address');
$db->exec("UPDATE `users` SET `lastip` = '' WHERE `userid` IN (2, 3)");
$db->exec("INSERT INTO `v4_marks` (`mark`, `userid`) VALUES ('same', 2), ('same', 3)");
check(lost_meet($trip(), 'scrap', 900, 1) === null, 'nor from the same device');
$db->exec('DELETE FROM `v4_marks`');
$lay(['money' => 500, 'owner' => 4]);
$b = lost_meet($trip(), 'scrap', 900, 1);
$db->exec('UPDATE `v4_under_bags` SET `state` = \'kept\' WHERE `id` = ?', [$b['id']]);
check($b !== null && lost_meet($trip(), 'scrap', 900, 1) === null && lost_meet($trip(['userid' => 1]), 'scrap', 900, 1) !== null, 'strangers do, one a day, and the next is somebody else\'s to find');

// ---- falling, and falling with somebody else's
$fresh();
$db->run("INSERT INTO `v4_under` (`userid`, `day`, `ways`, `bag`, `trail`) VALUES (3, CURDATE(), '[]', '[]', '[]') ON DUPLICATE KEY UPDATE `lost` = 0");
$left = lost_fall($trip(['userid' => 3, 'depth' => 4, 'bag' => ['money' => 800, 'relics' => ['eye']]]));
check($left === ['money' => 0, 'relic' => 'eye'] && $one("SELECT CONCAT(`owner`, ' ', `city`, ' ', `depth`, ' ', `relic`, ' ', `state`) FROM `v4_under_bags`") === '3 1 4 eye lying', 'a lost bag lies where its owner fell, with one thing left in it', $left);
check(lost_fall($trip(['userid' => 3])) === null && (int)$one('SELECT COUNT(*) FROM `v4_under_bags`') === 1, 'an empty one is not worth a name');
$fresh();
$id = $lay(['money' => 5000]);
$r = $trip(['depth' => 6]);
$r['bag']['lost'] = lost_meet($r, 'scrap', 900, 1);
lost_fall(['depth' => 7] + $r);
check($one("SELECT CONCAT(`owner`, ' ', `depth`, ' ', `money`, ' ', `cut`, ' ', `state`, ' ', `finder`) FROM `v4_under_bags` WHERE `id` = ?", [$id]) === '3 7 5000 0 lying 0', 'whoever falls with it leaves it for the next one, as full as it was');

// ---- keeping it, and handing it back
foreach ([true, false] as $back) {
    $fresh();
    $id = $lay(['money' => 5000, 'cut' => 900, 'state' => 'held', 'finder' => 2]);
    $a = lost_answer(2, $id, $back);
    $b = lost_answer(2, $id, !$back);
    check(is_array($a) && is_string($b) && [$cash(2), $cash(3)] === ($back ? [1300, 1600] : [1900, 1000]), $back ? 'handed back, the money is parted once: a third and two thirds' : 'kept, it is the finder\'s, once', [$cash(2), $cash(3)]);
    $fresh();
    $id = $lay(['relic' => 'eye', 'state' => 'held', 'finder' => 2]);
    lost_answer(2, $id, $back);
    check([$holds(2, 'eye'), $holds(3, 'eye'), $cash(2)] === ($back ? [0, 1, 1750] : [1, 0, 1000]), $back ? 'a relic handed back pays half the desk\'s price, so less than keeping it' : 'a relic kept is a relic', [$holds(2, 'eye'), $holds(3, 'eye'), $cash(2)]);
}
$id = $lay(['money' => 50, 'cut' => 50, 'state' => 'held', 'finder' => 2, 'owner' => 987654]);
check(is_string(lost_answer(2, $id, true)) && is_array(lost_answer(2, $id, false)), 'the bag of somebody who has left town cannot be handed back, and can be kept');
$id = $lay(['money' => 50, 'cut' => 50, 'state' => 'held', 'finder' => 4]);
check(is_string(lost_answer(2, $id, false)), 'nobody answers for a bag somebody else carried up');
$db->exec("UPDATE `v4_under_bags` SET `state` = 'back' WHERE `id` = ?", [$id]);
$n = (int)$one('SELECT COUNT(*) FROM `events` WHERE `evUSER` = 4');
check(!lost_thank(2, $id) && lost_thank(3, $id) && !lost_thank(3, $id) && (int)$one('SELECT COUNT(*) FROM `events` WHERE `evUSER` = 4') === $n + 1, 'only its owner says thank you, and once');

// ---- a resident's, when there is no player's
$fresh();
$db->exec('UPDATE `v4_residents` SET `state` = 0');
check(lost_meet($trip(), 'scrap', 900, 2) === null, 'a city without residents has none of their bags');
resident_arrive(1);
check(lost_meet($trip(), 'scrap', 900, 1) === null, 'a way with room for a player\'s bag alone has no resident\'s');
$b = lost_meet($trip(), 'scrap', 900, 2);
check($b !== null && $b['money'] + $b['rest'] === 900 && $db->value('SELECT 1 FROM `v4_residents` WHERE `userid` = ?', [$b['owner']]) !== null, 'a resident\'s bag is worth the find as well', $b);

// ---- the museum's directions
$wrong = 0;
foreach (array_column($db->all('SELECT `cityid` FROM `cities`'), 'cityid') as $c) {
    $wrong += array_keys(array_filter(museum_places(), fn (array $p): bool => $p['city'] === (int)$c)) === under_city_sets((int)$c) ? 0 : 1;
}
check($wrong === 0 && count(museum_places()) === 8, 'the city on each case is the one whose tunnels favour that set', $wrong);
foreach ([1, 3, 14] as $cities) {
    $wrong = [];
    foreach (MCC_RELICS as $key => $r) {
        $at = (int)array_search($r[0], array_keys(MCC_RELIC_SETS), true) % $cities;
        $share = array_map(fn (int $d): float => under_relic_weights($d, $at, $cities)[$key] / array_sum(under_relic_weights($d, $at, $cities)), range(1, 11));
        $t = museum_depth($key, $at, $cities);
        if ($share[$t['level'] - 1] < 0.7 * max($share) || abs(1 / $share[$t['level'] - 1] - $t['one_in']) > 0.51) {
            $wrong[] = $key;
        }
    }
    check($wrong === [], "with {$cities} cities the level and the odds on every gap are what the tunnels do", $wrong);
}

// ---- the board
$fresh();
$db->exec("INSERT INTO `v4_relics` (`userid`, `relic`, `qty`, `shown`) VALUES (2, 'token', 1, 0), (2, 'chip', 1, 1), (2, 'card', 3, 0), (3, 'eye', 1, 0)");
check(is_string(board_offer(2, 'token', 'eye')) && is_string(board_offer(2, 'croc', 'eye')) && is_string(board_offer(2, 'chip', 'chip')) && is_string(board_offer(2, 'chip', 'nosuch')), 'your only one, one you have not got, or a thing for itself does not go up');
check(board_offer(2, 'chip', 'eye') === null && is_string(board_offer(2, 'chip', 'eye')), 'a spare does, once for the same thing');
foreach (['bell', 'belt', 'stub', 'mask'] as $w) {
    board_offer(2, 'card', $w);
}
check(is_string(board_offer(2, 'card', 'tiara')) && (int)$one('SELECT COUNT(*) FROM `v4_museum_offers`') === MCC_BOARD_OFFERS, 'and five at a time is all');
$list = board_list(3);
check(count($list) === 5 && $list[0]['give'] === 'chip' && (int)$list[0]['need'] === 1 && (int)$list[0]['can'] === 1 && board_list(2) === [] && board_gaps(3)['chip']['can'] === 'eye' && !isset(board_gaps(2)['chip']) && count(board_list(3, 'card')) === 4, 'what you need and can pay for is at the top, and your own is not there', $list);
$db->exec("UPDATE `v4_relics` SET `qty` = 0 WHERE `userid` = 2 AND `relic` = 'chip'");
$id = (int)$one("SELECT `id` FROM `v4_museum_offers` WHERE `give` = 'chip'");
check(!in_array('chip', array_column(board_list(3), 'give'), true) && (int)board_mine(2)[4]['gone'] === 1 && is_string(museum_answer(3, $id, 'accept')) && $holds(3, 'eye') === 1, 'when the spare has gone the offer is not shown, and taking it moves nothing');
$id = (int)$one("SELECT `id` FROM `v4_museum_offers` WHERE `give` = 'card' LIMIT 1");
$db->exec('UPDATE `v4_museum_offers` SET `at` = ?, `want` = \'eye\' WHERE `id` = ?', [time() - MCC_BOARD_DAYS * 86400 - 5, $id]);
check(is_string(museum_answer(3, $id, 'accept')) && is_string(museum_answer(3, $id, 'decline')) && $holds(2, 'card') === 3, 'an offer that has been up too long is not taken, and nobody declines one for everybody');
$fresh();
$now = strtotime('2031-03-05 12:00:00');
board_locals($now);
board_locals($now + 86400);
$n = (int)$one('SELECT COUNT(*) FROM `v4_museum_offers`');
$like = array_filter($db->all('SELECT `give`, `want` FROM `v4_museum_offers`'), fn (array $o): bool => $o['give'] !== $o['want'] && MCC_RELICS[$o['give']][1] === MCC_RELICS[$o['want']][1]);
board_locals($now + 7 * 86400);
check($n === 3 && count($like) === 3 && (int)$one('SELECT COUNT(*) FROM `v4_museum_offers`') === 6, 'residents put three up a week, like for like', $n);

// ---- the visiting shows
$off = 0;
for ($w = 1000; $w < 1100; $w++) {
    foreach (array_keys(MCC_RELIC_SETS) as $set) {
        $k = museum_ask($set, $w);
        $off += MCC_RELICS[$k][0] === $set && MCC_RELICS[$k][1] < 3 ? 0 : 1;
    }
}
check($off === 0 && museum_week(strtotime('2031-03-09 23:59:00')) + 1 === museum_week(strtotime('2031-03-10 00:01:00')) && museum_week(strtotime('2031-03-10 00:01:00')) === museum_week(strtotime('2031-03-16 23:59:00')), 'a show asks for something of each set, never the rare one, and changes on Monday', $off);
$fresh();
$now = strtotime('2031-03-05 12:00:00');
$week = museum_week($now);
$ask = fn (string $s): string => museum_ask($s, $week);
foreach (['line', 'dry', 'stage', 'mint', 'saints'] as $set) {
    $db->run('INSERT INTO `v4_relics` (`userid`, `relic`, `qty`, `shown`) VALUES (2, ?, 2, 1)', [$ask($set)]);
    $set !== 'saints' ? $db->run('INSERT INTO `v4_museum_sets` (`setkey`, `userid`, `at`) VALUES (?, 2, 1)', [$set]) : null;
}
check(is_string(museum_lend(2, 'saints', $now)) && is_string(museum_lend(2, 'nosuch', $now)), 'it borrows only from a finished set');
$paid = 0;
foreach (['line', 'line', 'dry', 'stage', 'mint'] as $set) {
    $r = museum_lend(2, $set, $now);
    $paid += is_array($r) ? $r['money'] : 0;
}
$desk = array_sum(array_map(fn (string $s): int => MCC_MUSEUM_PRICES[MCC_RELICS[$ask($s)][1]], ['line', 'dry', 'stage']));
check((int)$one('SELECT COUNT(*) FROM `v4_museum_loans`') === 3 && $cash(2) === 1000 + $paid && $paid * 4 === $desk * 5 && $holds(2, $ask('line')) === 1 && $holds(2, $ask('mint')) === 2, 'one from each set and three a week, for a quarter over the desk', $paid);
$db->run('INSERT INTO `v4_relics` (`userid`, `relic`, `qty`, `shown`) VALUES (2, ?, 1, 1) ON DUPLICATE KEY UPDATE `qty` = 2', [museum_ask('mint', $week + 1)]);
check(is_array(museum_lend(2, 'mint', $now + 7 * 86400)), 'and next week there is another');
check(str_contains(museum_plaques(2), 'museum.php?u=2') && museum_plaques(4) === '', 'the profile leads to the cases of whoever has any');

// ---- chalk
$db->run("INSERT INTO `v4_under` (`userid`, `day`, `ways`, `bag`, `trail`) VALUES (2, CURDATE(), '[]', '[]', '[]') ON DUPLICATE KEY UPDATE `lost` = `lost`");
$db->exec("UPDATE `v4_under` SET `live` = 1, `city` = 1, `depth` = 3, `step` = 9 WHERE `userid` = 2");
check(is_string(chalk_write(2, 9, 'my own words')) && is_array(chalk_write(2, 9, 'oil')) && is_string(chalk_write(2, 9, 'back')) && is_array(chalk_write(2, 10, 'back')) && (int)$one('SELECT COUNT(*) FROM `v4_under_chalk`') === 1, 'a mark is one from the list, and a new one rubs out the old');
check(chalk_read(1, 3)[0]['mark'] === 'back' && array_filter(chalk_read(1, 4), fn (array $c): bool => (int)$c['userid'] === 2) === [], 'it is read on its own level');
$db->exec('UPDATE `v4_under_chalk` SET `at` = ?', [time() - MCC_CHALK_DAYS * 86400 - 5]);
check(array_filter(chalk_read(1, 3), fn (array $c): bool => (int)$c['userid'] === 2) === [], 'for a week');
$fresh();
echo "relics done\n";
exit($bad ? 1 : 0);
