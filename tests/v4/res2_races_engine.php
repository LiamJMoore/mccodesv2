<?php
/**
 * LMCodes: residents on the race wall and in the pawnbroker's window, below the pages. tests/v4/res2_races.py runs this against a fresh game:  php tests/v4/res2_races_engine.php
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
$booked = fn (string $what = 'n'): int => $one("SELECT `{$what}` FROM `v4_resident_book` WHERE `day` = ? AND `kind` = 'races'", [date('Y-m-d')]);
$post = fn (int $id): bool => resident_as($user($id), fn (): bool => $db->transaction(fn (): bool => resident_race_post($user($id))));
$answers = fn (int $id): bool => resident_as($user($id), fn (): bool => $db->transaction(fn (): bool => resident_duels($id, $user($id))));
$step = function (string $key): void {
    $m = [];
    $GLOBALS['mcc_resident_steps'][$key]['do']($m);
};

$db->exec("UPDATE `settings` SET `conf_value` = '30' WHERE `conf_name` = 'resident_target'");
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
resident_move_in(30);
$ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
check(count($ids) === 30, 'thirty live here');
$db->exec('DELETE FROM `v4_motor_cars`');
foreach ($ids as $n => $id) {                    // fifteen of level 5 to 10, fifteen of level 40, and everybody has a car
    $level = $n < 15 ? 5 + $n % 6 : 40;
    $db->exec('UPDATE `users` SET `level` = ?, `money` = ? WHERE `userid` = ?', [$level, resident_pocket($level), $id]);
    resident_car($id, $level);
}
[$low, $high] = [array_slice($ids, 0, 15), array_slice($ids, 15)];
$total = $one('SELECT SUM(`money`) FROM `users`');

echo "\n# up on the wall\n";
$n = count(array_filter($high, $post));
check($n === MCC_RESIDENT_WALL - MCC_RESIDENT_WALL_LOW[2], 'the strong leave room for the rest', $n);
$n = count(array_filter($low, $post));
check($n === MCC_RESIDENT_WALL_LOW[2] && $one("SELECT COUNT(*) FROM `v4_motor_duels` WHERE `status` = 'open'") === MCC_RESIDENT_WALL, 'eight are up and no more', $n);
$bad = $db->all("SELECT `d`.`stake`, `u`.`level` FROM `v4_motor_duels` AS `d` INNER JOIN `users` AS `u` ON `u`.`userid` = `d`.`from_user` WHERE `d`.`stake` > 150 + 40 * `u`.`level` OR `d`.`stake` < 0.55 * (150 + 40 * `u`.`level`) OR `u`.`money` < 0");
check($bad === [] && $one('SELECT SUM(`money`) FROM `users`') + $one('SELECT SUM(`stake`) FROM `v4_motor_duels`') === $total, 'for stakes of their own size, out of their own pockets', $bad);
$poor = $low[14];
$db->exec("UPDATE `v4_motor_duels` SET `status` = 'expired' WHERE `from_user` = ?", [$low[0]]);
$db->exec('UPDATE `users` SET `money` = 50 WHERE `userid` = ?', [$poor]);
check(!$post($poor) && $user($poor)['money'] == 50, 'one who cannot cover the stake puts up nothing');
check(!$post($low[0]), 'nor does one who has had theirs up today, whatever became of it');
$db->exec('DELETE FROM `v4_motor_duels` WHERE `from_user` = ?', [$low[0]]);
$db->exec('UPDATE `v4_motor_cars` SET `duel` = 0, `cond` = 80 WHERE `userid` = ?', [$low[0]]);
check($post($low[3]), 'a place that comes free is taken');
$seen = motors_open(2, 7);
check(count($seen) >= 3 && max(array_column($seen, 'stake')) <= resident_race_most(7) && array_unique(array_column($seen, 'resident')) == [1], 'level 7 has three residents to race, all within the limit', array_column($seen, 'stake'));
check($seen === motors_open(2, 7), 'and the same ones on the next look');
$seen = motors_open(2, 40);
check((int)$seen[0]['level'] === 40 && count($seen) === MCC_RESIDENT_WALL_SHOWN, 'the nearest in level are the ones shown', array_column($seen, 'level'));

echo "\n# taking one\n";
$db->exec('UPDATE `users` SET `level` = 7, `money` = 100000, `jail` = 0, `hospital` = 0 WHERE `userid` IN (2, 3)');
motors_garage(2);
motors_garage(3);
$car = fn (int $who): int => $db->insert('v4_motor_cars', ['userid' => $who, 'model' => array_key_first(MCC_MOTORS_MODELS), 'paint' => array_key_first(MCC_MOTORS_PAINTS), 'trim' => 'plain', 'cond' => 90, 'taken' => time()]);
[$mine, $spare, $his] = [$car(2), $car(2), $car(3)];
$up = $db->all("SELECT `d`.*, `u`.`level` FROM `v4_motor_duels` AS `d` INNER JOIN `users` AS `u` ON `u`.`userid` = `d`.`from_user` WHERE `d`.`status` = 'open' ORDER BY `d`.`stake`");
$dear = end($up);
$said = motors_accept(2, (int)$dear['id'], $mine, 'save');
check(is_string($said) && str_contains($said, 'at the most') && $user(2)['money'] == 100000, 'a stake over the limit is refused, though it was not on the page', $said);
$db->exec('UPDATE `v4_motor_duels` SET `stake` = 300 WHERE `id` IN (?, ?)', [$up[0]['id'], $up[1]['id']]);
$did = motors_accept(2, (int)$up[0]['id'], $mine, 'save');
$won = is_array($did) && $did['winner'] === 2;
check(is_array($did) && $user(2)['money'] == 100000 + ($did['winner'] === 0 ? 0 : ($won ? 270 : -300)), 'the first one is run and paid', $did);
check($booked() === 1 && $booked('money') === ($won ? 300 : 0) && $one('SELECT `standing` FROM `v4_resident_bonds` WHERE `resident` = ? AND `userid` = 2', [$up[0]['from_user']]) === 1, 'it is in the book, and they remember it');
$was = $user(2)['money'];
$said = motors_accept(2, (int)$up[1]['id'], $spare, 'save');
check(is_string($said) && str_contains($said, 'One a day') && $user(2)['money'] == $was, 'a second the same day is refused', $said);
check(motors_open(2, 7) === [] && motors_open(3, 7) !== [], 'and the wall does not offer it to them, only to others');
check($one('SELECT COUNT(*) FROM `v4_motor_races` AS `m` INNER JOIN `users` AS `u` ON `u`.`userid` = `m`.`userid` WHERE `u`.`user_level` = 0') === 0, 'no resident is in the races that pay prizes');

echo "\n# the other way about\n";
$to = $low[7];
$name = $user($to)['username'];
$d = motors_challenge(2, $name, date('Y-m-d'), 1, $spare, 'save', 200);
check(is_array($d) && $answers($to) && $db->value('SELECT `status` FROM `v4_motor_duels` WHERE `id` = ?', [$d['id']]) === 'refused' && $user(2)['money'] == $was, 'having taken a resident\'s, they are refused by name the same day, and get the stake back');
$d = motors_challenge(3, $name, date('Y-m-d'), 1, $his, 'save', 200);
check($answers($to) && $db->value('SELECT `status` FROM `v4_motor_duels` WHERE `id` = ?', [$d['id']]) === 'done', 'somebody else is raced');
$said = motors_accept(3, (int)$up[1]['id'], $his, 'save');
check(is_string($said) && str_contains($said, 'One a day'), 'and having challenged one, cannot take another\'s', $said);
$db->exec("UPDATE `v4_motor_duels` SET `closed` = `closed` - 86401 WHERE `status` = 'done'");
$busy = (int)$up[1]['from_user'];
$d = motors_challenge(3, $user($busy)['username'], date('Y-m-d'), 1, $his, 'save', 200);
check($answers($busy) && $db->value('SELECT `status` FROM `v4_motor_duels` WHERE `id` = ?', [$d['id']]) === 'done' && $db->value('SELECT `status` FROM `v4_motor_duels` WHERE `id` = ?', [$up[1]['id']]) === 'cancelled', 'a day later they may, and one whose car is on the wall takes it down for somebody who asks by name');

echo "\n# among themselves\n";
$db->exec("DELETE FROM `v4_motor_duels`");
$db->exec('UPDATE `v4_motor_cars` SET `duel` = 0, `cond` = 80');
$db->exec('DELETE FROM `v4_resident_book`');
$db->exec('DELETE FROM `v4_resident_bonds`');
$db->exec("UPDATE `users` SET `money` = 3000 WHERE `userid` IN (" . implode(',', $low) . ')');
check($post($low[1]), 'one goes up');
$id = $one("SELECT `id` FROM `v4_motor_duels` WHERE `status` = 'open'");
check(!$answers($low[2]) && $db->value('SELECT `status` FROM `v4_motor_duels`') === 'open', 'the others leave it to players');
$db->exec('UPDATE `v4_motor_duels` SET `expires` = `expires` - 72060');
check(!$answers($low[1]), 'whoever put it up cannot take it');
check($answers($low[5]) && $db->value('SELECT `status` FROM `v4_motor_duels` WHERE `id` = ?', [$id]) === 'done', 'after twenty hours one of them takes it');
check($booked() === 1 && $booked('money') === 0 && $one('SELECT COUNT(*) FROM `v4_resident_bonds`') === 0, 'which is nobody\'s income, and no resident has a bond with another');
$html = resident_races_said();
check(substr_count($html, '(resident)</a>') === 2 && substr_count($html, '<li>') === 1, 'it is told on the wall, with their mark', $html);
$d = motors_challenge(2, '', date('Y-m-d'), 1, $mine, 'save', 200);
$old = $post($low[3]);
$db->exec("UPDATE `v4_motor_duels` SET `expires` = `expires` - 79200 WHERE `status` = 'open'");
check($old && $answers($low[6]) && $db->value('SELECT `status` FROM `v4_motor_duels` WHERE `id` = ?', [$d['id']]) === 'done', 'a player\'s is answered before a resident\'s');

echo "\n# cleared up\n";
$db->exec("UPDATE `v4_motor_duels` SET `closed` = `closed` - 300000, `expires` = `expires` - 300000 WHERE `status` = 'done'");
$db->exec("UPDATE `v4_motor_duels` SET `expires` = 5 WHERE `status` = 'open'");
$step('races');
check($db->all('SELECT `id`, `status` FROM `v4_motor_duels` ORDER BY `id`') == [['id' => $d['id'], 'status' => 'done'], ['id' => $db->value("SELECT MAX(`id`) FROM `v4_motor_duels`"), 'status' => 'expired']], 'an unanswered one comes down, races between residents are forgotten, a player\'s is kept', $db->all('SELECT `id`, `status` FROM `v4_motor_duels`'));
check($one('SELECT COUNT(*) FROM `v4_motor_cars` WHERE `duel` > 0') === 0 && $user($low[3])['money'] == 3000, 'and the car and the stake are back');
$db->exec("DELETE FROM `v4_motor_duels`");
check($post($low[8]) && $user($low[8])['money'] < 3000 && resident_depart($low[8]) === $low[8], 'one leaves with a challenge up');
check($db->value('SELECT `status` FROM `v4_motor_duels`') === 'cancelled' && $one('SELECT COUNT(*) FROM `v4_motor_cars` WHERE `duel` > 0') === 0 && $user($low[8])['money'] == 3000, 'it comes down, and the car and the stake are free');
$db->exec('DELETE FROM `v4_motor_duels`');

echo "\n# the pawnbroker's window\n";
require_once 'engine/world/World.php';                // the ready-made city's goods, all of them
world_topup(array_keys(MCC_WORLD_KINDS));
resident_prices_keep();
$db->exec('DELETE FROM `v4_pawns`');
$deals = array_column($db->all('SELECT `r`.*, `i`.`itmsellprice`, `i`.`itmname` FROM `v4_resident_prices` AS `r` INNER JOIN `items` AS `i` ON `i`.`itmid` = `r`.`item`'), null, 'item');
$wrong = [];
foreach ($deals as $id => $p) {
    $row = ['price' => (int)$p['ask'], 'due' => time(), 'loan' => 0];
    $players = pawn_asks(['loan' => 9, 'price' => (int)ceil((int)$p['itmsellprice'] * MCC_PAWN_WINDOW / 100)] + $row, $p);
    foreach ((int)$p['ask'] > 0 ? [pawn_asks($row, $p), $players] : [$players] as $asks) {
        if ($asks <= (int)$p['bid'] || $asks <= 1.15 * (int)$p['itmsellprice'] || $asks <= (int)ceil((int)$p['itmsellprice'] * MCC_MARKET_SELL[1]) || $asks < (int)$p['ask']) {
            $wrong[] = [$p['itmname'], $asks, $p['bid'], $p['ask'], $p['itmsellprice']];
        }
    }
}
check(count($deals) > 200 && $wrong === [], 'nothing in it, a player\'s or a resident\'s, can be sold on at a profit (' . count($deals) . ' things)', $wrong);
for ($i = 0; $i < 12; $i++) {
    $step('pawns');
}
$in = $db->all('SELECT `p`.*, `i`.`weapon`, `i`.`armor`, `r`.`state` FROM `v4_pawns` AS `p` INNER JOIN `items` AS `i` ON `i`.`itmid` = `p`.`item` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `p`.`userid`');
$gear = count(array_filter($in, fn (array $p): bool => (int)$p['weapon'] > 0 || (int)$p['armor'] > 0));
check(count($in) === 8 && $gear === 5 && count(array_unique(array_column($in, 'item'))) === 8, 'eight things, five of them weapons or coats, no two alike', [count($in), $gear]);
check(count(array_filter($in, fn (array $p): bool => (int)$p['price'] <= 5000)) >= 3 && count(array_filter($in, fn (array $p): bool => (int)$p['price'] !== (int)$deals[$p['item']]['ask'] || (int)$p['loan'] !== 0)) === 0, 'some of them cheap, all at what residents ask');
$p = $in[0];
$db->exec('UPDATE `users` SET `money` = ? WHERE `userid` = 2', [3 * $p['price']]);
$has = fn (): int => $one('SELECT COALESCE(SUM(`inv_qty`), 0) FROM `inventory` WHERE `inv_userid` = 2 AND `inv_itemid` = ?', [$p['item']]);
$was = $has();
$db->exec('UPDATE `v4_resident_prices` SET `ask` = `ask` + 1 WHERE `item` = ?', [$p['item']]);
pawn_buy(2, (int)$p['id']);
$db->exec('UPDATE `v4_resident_prices` SET `ask` = 0 WHERE `item` = ?', [$p['item']]);
pawn_buy(2, (int)$p['id']);
check($has() === $was && $user(2)['money'] == 3 * $p['price'], 'not for sale when residents ask more by now, or do not sell it');
$db->exec('UPDATE `v4_resident_prices` SET `ask` = ? WHERE `item` = ?', [$p['price'], $p['item']]);
pawn_buy(2, (int)$p['id']);
pawn_buy(2, (int)$p['id']);
check($has() === $was + 1 && $user(2)['money'] == 2 * $p['price'], 'otherwise it is sold, once');
$db->exec('DELETE FROM `v4_tip`');
$db->exec('UPDATE `v4_pawns` SET `due` = ?', [time() - 30 * 86400]);
$q = $in[1];
pawn_buy(2, (int)$q['id']);
check(pawn_clear(1) === 0 && $one('SELECT COUNT(*) FROM `v4_tip`') === 0 && $one('SELECT COUNT(*) FROM `v4_pawns`') === 7, 'one that has been there too long is not sold, and none of theirs ever reaches the Tip');
$step('pawns');
check($one('SELECT COUNT(*) FROM `v4_pawns`') === 1, 'they are taken away, and the window fills up again');

$dear = array_values(array_filter($deals, fn (array $d): bool => (int)$d['ask'] > ceil((int)$d['itmsellprice'] * 1.4)))[0];
$low = (int)ceil((int)$dear['itmsellprice'] * 1.4);
$db->exec('DELETE FROM `v4_pawns`');
$t = $db->insert('v4_pawns', ['userid' => 3, 'item' => $dear['item'], 'loan' => 5, 'price' => $low, 'due' => time() - 5]);
$db->exec('UPDATE `users` SET `money` = ? WHERE `userid` = 2', [$dear['ask'] + 7]);
pawn_buy(2, $t, $low);
check($user(2)['money'] == $dear['ask'] + 7, 'a player\'s thing is not sold above the price that was on the button');
pawn_buy(2, $t, (int)$dear['ask']);
check($user(2)['money'] == 7 && $one('SELECT COUNT(*) FROM `v4_pawns`') === 0, 'and costs what residents ask for one, not less');
echo "races and pawns done\n";
exit($failed ? 1 : 0);
