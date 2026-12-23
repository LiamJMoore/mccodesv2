<?php
/** The Hard Bench: what a gift counts for, what it does, and what is never shown. Run by tests/v4/mission.py. */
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
$ir = ['location' => 2, 'username' => 'player1', 'lastip' => ''];
$_SERVER['SCRIPT_NAME'] ??= '/hardbench.php';
$me = fn (string $c): int => (int)$GLOBALS['db']->value("SELECT `{$c}` FROM `users` WHERE `userid` = 2");
$set = array_column($db->all('SELECT `conf_name`, `conf_value` FROM `settings`'), 'conf_value', 'conf_name');
$fresh = function () use ($db): void {
    foreach (['weeks', 'givers', 'given', 'plate'] as $t) {
        $db->exec("DELETE FROM `v4_bench_{$t}`");
    }
    setting_put('engine_bench_good', '');
    $db->exec('DELETE FROM `v4_souls_known`');
    $db->exec("UPDATE `users` SET `level` = 20, `money` = 5000000, `bankmoney` = -1, `cybermoney` = -1, `hp` = 50, `maxhp` = 100, `will` = 50, `maxwill` = 100, `laston` = UNIX_TIMESTAMP(), `user_level` = 1, `fedjail` = 0 WHERE `userid` IN (2, 3, 4)");
    souls_forget(2);
    heat_change(2, fn (): array => ['points' => 0]);
};
$giver = fn (string $c, int $u = 2): int => (int)$GLOBALS['db']->value("SELECT `{$c}` FROM `v4_bench_givers` WHERE `userid` = ?", [$u], 0);
$heat = function (float $points) use ($db): void {
    heat_change(2, fn (): array => ['points' => $points]);
    $db->exec('UPDATE `v4_bench_givers` SET `helped` = 0');
};

// ---- against the sergeant
$dear = $strong = true;
foreach ([1, 5, 20, 50, 100] as $l) {
    for ($h = 1; $h <= 5; $h++) {
        $dear = $dear && bench_enough($l, $h) / MCC_BENCH_HEAT[0] > heat_payoff_price($l, $h) / MCC_HEAT_PAYOFF[0];
    }
}
check($dear && MCC_BENCH_HEAT[0] < MCC_HEAT_PAYOFF[0] && MCC_BENCH_HEAT[1] > MCC_HEAT_PAYOFF[1], 'the box is dearer than the sergeant for each point, takes off less, and less often');
$fresh();
bench_give(2, 10, false);
$heat(50);
$need = bench_enough(20, 3);
$r = bench_give(2, $need - 1, false);
check($r['cooled'] === 0 && round(heat_facts(2)['points']) == 50, 'a dollar short takes nothing off', $r);
$r = bench_give(2, $need, false);
check($r['cooled'] === 20 && round(heat_facts(2)['points']) == 30, 'enough takes 20 off', $r);
$r = bench_give(2, $need, false);
check($r['cooled'] === 0 && round(heat_facts(2)['points']) == 30, 'and once in twelve hours', $r);

// ---- what a gift counts for
$fresh();
$day = (int)round(ordinary_day(20));
$r = bench_give(2, bench_tin(20), false);
check($r['tins'] === 100 && $giver('open_sum') === bench_tin(20), 'a tin costs a hundredth of a day', $r);
$db->exec('UPDATE `users` SET `level` = 2, `money` = 200 WHERE `userid` = 3');
$r = bench_give(3, bench_tin(2), false);
check($r['tins'] >= 100 && bench_tin(2) < bench_tin(20) / 5, 'and a small giver has one for a small sum', $r);
$fresh();
$db->exec('UPDATE `users` SET `money` = 1000000 WHERE `userid` IN (2, 3)');
bench_give(2, 500000, false);
foreach (range(1, 10) as $i) {
    bench_give(3, 50000, false);
}
check($giver('share') === 5000 && abs($giver('share', 3) - 5000) <= 10, 'half of it is half of it, at once or in slices', [$giver('share'), $giver('share', 3)]);
$fresh();
$db->exec('UPDATE `users` SET `money` = 100 WHERE `userid` = 2');
bench_give(2, 100, false);
check($giver('share') < 100, 'somebody who has hidden the rest is measured by an ordinary day', $giver('share'));
$fresh();
$db->exec('UPDATE `users` SET `money` = 100, `bankmoney` = 9999900 WHERE `userid` = 2');
bench_give(2, 100, false);
check($giver('share') === 0, 'and what is in the bank is counted');
$fresh();
$r = bench_give(2, $day * 2, false);
check($r['tins'] === 6000 && $r['over'], 'sixty tins of one person\'s count in a week', $r);
check(is_string(bench_give(2, 0, false)) && is_string(bench_give(2, 2000000000, false)) && $me('money') === 5000000 - $day * 2, 'nothing, and more than they have, are refused');

// ---- the shelves
$fresh();
[$week] = bench_weeks();
$target = $week['target'];
$tins = fn (int $n): int => (int)ceil(ordinary_day(20) * $n / 100);
bench_give(2, $tins(1), false);
$db->exec('UPDATE `v4_bench_weeks` SET `target` = 6000');
$r = bench_give(2, $tins(15) - 100, false);
check($r['full'] === [] && bench_bonus(2, 'hospital_time') === 0, 'nearly full is not full', [$target, $r]);
$r = bench_give(3, $tins(1), true);
check($r['full'] === [0] && bench_bonus(4, 'hospital_time') === 8 && bench_bonus(4, 'jail_time') === 0, 'a full shelf does everybody good', $r);
$line = (string)$db->value("SELECT CONCAT(`userid`, ' ', `text`) FROM `v4_wire` ORDER BY `id` DESC LIMIT 1");
check(str_starts_with($line, '0 The soup shelf'), 'the Wire says so, and not who', $line);
$r = bench_give(4, $tins(1), false);
check($r['full'] === [], 'once');
$r = bench_give(4, $tins(59), false);
check($r['full'] === [1, 2] && bench_bonus(2, 'jail_time') === 6 && bench_pot() === MCC_BENCH_BIG && (int)$db->value('SELECT `marks` FROM `v4_bench_weeks`') === 3, 'one gift can fill two', $r);
setting_put('engine_bench_good', (time() - 1) . ':' . (time() - 1) . ':0');
check(bench_bonus(2, 'hospital_time') === 0 && bench_pot() === MCC_BENCH_BOWL, 'and it is over when it is over');

// ---- without a name
$fresh();
bench_give(2, 40000, true);
$wall = json_encode(bench_wall());
check(!str_contains($wall, 'player1') && $giver('open_sum') === 0 && $giver('sum') === 40000 && !str_contains($wall, '40000') && (int)$db->value('SELECT `open_sum` + `open_share` FROM `v4_bench_given` WHERE `userid` = 2') === 0, 'a quiet gift is on no list', $wall);
bench_give(2, 5000, false);
$w = bench_wall();
check($w['week']['sum'][0] === [2, 'player1', 5000] && $w['ever']['sum'][0][2] === 5000 && count($w['week']['share'][0]) === 2, 'a named one counts for itself alone, and the list of shares has no figures', $w);
bench_hide(2);
check(bench_wall()['ever']['sum'] === [] && bench_wall()['week']['share'] === [], 'a name can come down');
bench_hide(2);
check(count(bench_wall()['ever']['sum']) === 1, 'and go up again');

// ---- the bowl
$b = bench_bowl(2);
check($b === ['hp' => 15, 'will' => 0] && $me('hp') === 65 && is_string(bench_bowl(2)) && $me('hp') === 65, 'one bowl a day', $b);

// ---- things
$fresh();
$type = fn (string $like): int => (int)$db->value('SELECT `itmtypeid` FROM `itemtypes` WHERE `itmtypename` LIKE ? LIMIT 1', [$like]);
$make = fn (string $name, int $t, int $worth): int => $db->insert('items', ['itmtype' => $t, 'itmname' => $name, 'itmdesc' => '', 'itmbuyprice' => 0, 'itmsellprice' => $worth, 'effect1' => '', 'effect2' => '', 'effect3' => '']);
$give = function (int $item) use ($db): array|string {
    item_add(2, $item, 1);
    return bench_bring(2, (int)$db->value('SELECT `inv_id` FROM `inventory` WHERE `inv_userid` = 2 AND `inv_itemid` = ?', [$item]), false);
};
$db->exec('DELETE FROM `inventory` WHERE `inv_userid` = 2');
[$crust, $coat, $axe] = [$make('A test crust', $type('%food%'), 1), $make('Test coat', $type('%armo%'), 900), $make('Test axe', $type('%blade%'), 900)];
$got = [$give($crust), $give($crust), $give($crust), $give($coat), $give($axe)];
check($got[0]['tins'] === 100 && $got[1]['tins'] === 100 && $got[2]['tins'] === 0 && $got[3]['tins'] > 100 && is_string($got[4]), 'the first two things in a day are a tin each; then it is what they are worth; and no axes', array_map(fn ($x) => is_array($x) ? $x['tins'] : $x, $got));
check((int)$db->value('SELECT COALESCE(SUM(`inv_qty`), 0) FROM `inventory` WHERE `inv_userid` = 2') === 1 && $giver('open_sum') === 903 && $me('money') === 5000000, 'they leave the bag, and count on the wall for what a shop would give');

// ---- the plate
$fresh();
$r = bench_steal(2, 100);
check(!$r['seen'] && $r['money'] > 0 && $r['money'] <= $day * 0.02 + 5 && $me('money') === 5000000 + $r['money'] && round(heat_facts(2)['points']) >= 5, 'a hand nobody saw', $r);
$t = bench_thieves();
check($t[0]['username'] === null && (int)$t[0]['userid'] === 0, 'the wall says somebody', $t);
check(is_string(bench_steal(3, 100)) && is_string(bench_steal(2, 100)), 'the plate goes round once a day');
$db->exec("UPDATE `v4_bench_plate` SET `day` = `day` - INTERVAL 1 DAY");
check(is_string(bench_steal(2, 100)), 'and the same hand waits a week');
$r = bench_steal(3, 1);
$g = bench_giver(3);
check($r['seen'] && (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = 3') === 5000000 && $g['shut'] && $g['owes'] === 3 * $r['money'] && bench_thieves()[0]['username'] === 'player2', 'a hand that was seen gets nothing, and a line on the wall', $g);
check(is_string(bench_give(3, 100, false)) && is_string(bench_bowl(3)) && souls_like(3, 'edda') < -MCC_SOULS_COLD, 'the door is shut, and Edda remembers', souls_like(3, 'edda'));
$paid = bench_put_back(3);
check($paid === 3 * $r['money'] && is_string(bench_put_back(3)) && is_array(bench_give(3, 100, false)) && (int)bench_thieves()[0]['paid'] === 1, 'three times over opens it again, once');
$fresh();
echo $bad ? "{$bad} failed\n" : "bench done\n";
exit($bad ? 1 : 0);
