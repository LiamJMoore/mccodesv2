<?php
/**
 * LMCodes: the Reserve and the savings houses, below the page (engine/mods/EconomyBank.php): every lever to the dollar, once however often it is asked, and no player the worse or the better for it.
 * tests/v4/economy.py runs this against a fresh game:  php tests/v4/economy_bank_engine.php
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
$_SERVER += ['REMOTE_ADDR' => '127.0.0.1'];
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
$ir = $db->row('SELECT * FROM `users` WHERE `userid` = 1');
$userid = 1;
if (isset($argv[1])) {                                   // one of two at the same moment
    echo json_encode(econ_bank_pull($argv[1], (array)json_decode($argv[2], true), 1));
    exit(0);
}
$failed = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $failed;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : "\n      " . substr((string)json_encode($detail, JSON_PARTIAL_OUTPUT_ON_ERROR), 0, 900)) . "\n";
    $failed += $ok ? 0 : 1;
}
$one = fn (string $sql, array $p = []): int => (int)$db->value($sql, $p, 0);
$errors = tempnam(sys_get_temp_dir(), 'eco');
ini_set('error_log', $errors);

echo "# the tables\n";
$db->exec('UPDATE `v4_econ` SET `rate` = 70 WHERE `id` = 1');
foreach ([1, 2] as $_) {
    foreach (require 'engine/schema/500-economy.php' as $sql) {
        $db->exec($sql);
    }
}
check(econ_bank()['rate'] === 70 && count(econ_banks()) === count(MCC_ECON_BANKS), 'the step can run again and again, and the Reserve is as it was');

echo "\n# a city of our own\n";
$db->exec("UPDATE `settings` SET `conf_value` = '320' WHERE `conf_name` = 'resident_target'");
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
$db->exec("UPDATE `settings` SET `conf_value` = '4000000000' WHERE `conf_name` = 'engine_resident_due'");
resident_move_in(320);
$ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
$ids = array_slice($ids, 0, 320);
$db->exec('UPDATE `v4_residents` SET `home` = 1');
$db->exec('UPDATE `users` SET `level` = 20 WHERE `userid` IN (' . implode(', ', $ids) . ')');
firm_world();
$shop = function (int $owner, string $name, int $till) use ($db): int {
    $db->exec('UPDATE `users` SET `money` = 90000000 WHERE `userid` = ?', [$owner]);
    $f = firm_open($owner, 'garage', $name);
    is_array($f) || throw new RuntimeException($f);
    $db->exec('UPDATE `users` SET `money` = 2000 WHERE `userid` = ?', [$owner]);
    $db->exec("UPDATE `v4_firms` SET `npc` = 1, `city` = 1, `till` = ?, `opened` = ? WHERE `id` = ?", [$till, time() - 9 * 86400, $f['id']]);
    return (int)$f['id'];
};
[$poor, $posted, $well] = [$shop($ids[10], 'Finch Garage', 40), $shop($ids[11], 'Wren Garage', 40), $shop($ids[12], 'Robin Garage', 90000000)];
$player = $one('SELECT `userid` FROM `users` WHERE `user_level` <> 0 AND `userid` <> 1 ORDER BY `userid` LIMIT 1');
$db->insert('v4_firm_staff', ['firm' => $posted, 'userid' => $player, 'post' => array_key_first(MCC_FIRMS['garage']['posts']), 'wage' => 500, 'since' => time() - 90000]);
$pots = function () use ($db, $ids): void {              // half of them drive themselves, half have a wage; one in ten has next to nothing
    $db->exec('DELETE FROM `v4_resident_means`');
    foreach ($ids as $i => $id) {
        $has = $i % 10 === 9 ? 1200 : 200000 + 7919 * $i;
        $db->insert('v4_resident_means', ['userid' => $id, 'saved' => $has, 'worth' => $has + ($i % 2 ? 0 : 5000), 'at' => time(), 'next' => $i % 2 ? MCC_HANDS_NEVER : time() + 9 * 86400]);
    }
};
$heard_all = [];
$reset = function () use ($db, $pots, &$heard_all): void {
    array_push($heard_all, ...array_column($db->all('SELECT `line` FROM `v4_econ_log`'), 'line'), ...array_column($db->all("SELECT `line` FROM `v4_power_log` WHERE `kind` = 'econ'"), 'line'));
    $db->exec('DELETE FROM `v4_econ_acts`');
    $db->exec('DELETE FROM `v4_econ_log`');
    $db->exec('DELETE FROM `v4_econ_days`');
    $db->exec('UPDATE `v4_econ` SET `rate` = 50, `want` = 50, `calm` = 70, `printed` = 0, `burnt` = 0, `day` = 0 WHERE `id` = 1');
    foreach (MCC_RESERVE_HOUSE as $id => $h) {
        $db->exec("UPDATE `v4_econ_banks` SET `health` = ?, `state` = 'open', `since` = 0, `deposits` = 0, `savers` = 0, `cut` = 0, `lost` = 0, `rescued` = 0 WHERE `id` = ?", [$h, $id]);
    }
    $GLOBALS['mcc_econ_rows'] = [];
    $pots();
};
$saved = fn (): array => array_map('intval', array_column($db->all('SELECT `userid`, `saved` FROM `v4_resident_means` ORDER BY `userid`'), 'saved', 'userid'));
$sums = fn (): array => array_map('intval', $db->row('SELECT SUM(`saved`) AS `saved`, SUM(`worth`) AS `worth` FROM `v4_resident_means`'));
/** All that is a player's or may reach one, and every pocket. */
$others = fn (): string => md5(serialize([$db->all('SELECT * FROM `users` ORDER BY `userid`'), $db->all('SELECT * FROM `v4_firms` WHERE `npc` = 0 OR `id` = ? ORDER BY `id`', [$posted]), $db->all('SELECT * FROM `v4_firm_staff` ORDER BY `userid`'), $db->all('SELECT * FROM `gangs` ORDER BY `gangID`'), $db->all('SELECT * FROM `v4_harrow`')]));
/** A day of the Reserve's, piece by piece. $forget: the marks are lost between every two pieces. */
$live = function (int $day, bool $forget = false): int {
    $p = [];
    for ($n = 1; !econ_bank_piece($day, $p); $n++) {
        if ($n > 500) {
            throw new RuntimeException('it goes on for ever');
        }
        $p = $forget && ($p['at'] ?? 0) < 0 ? ['d' => $day, 'at' => -1] : $p;
    }
    return $n;
};
$today = econ_day();
$was = $others();
$reset();

echo "\n# nothing going on\n";
check(econ_effects() === ['rate' => 50, 'caps' => [], 'fees' => [], 'credit' => 1.0, 'after' => []], 'no lever, no effect: everything is exactly as usual', econ_effects());
[$a, $b] = [$sums(), econ_bank()];
$live($today);
check($sums() === $a && econ_bank() == ['day' => $today] + $b && econ_bank()['calm'] === 70, 'a quiet day moves no money, no rate and nobody\'s trust', [$b, econ_bank()]);
check(array_sum(array_column(econ_banks(), 'deposits')) === $a['saved'] && array_sum(array_column(econ_banks(), 'savers')) === count($ids), 'the houses know what is kept with them, to the dollar');
$p = [];
$banks = econ_banks();
check(econ_bank_piece($today, $p) && econ_bank_piece($today - 1, $p) && econ_banks() === $banks, 'a day that is done is done, and so is the one before it');

echo "\n# what is refused\n";
$bad = [['nonsense', []], ['rate', ['rate' => '-5']], ['rate', ['rate' => 201]], ['rate', ['rate' => [5]]], ['rate', []], ['rate', ['rate' => 50]], ['print', ['percent' => 0]], ['print', ['percent' => 16]], ['print', ['percent' => '3 OR 1']], ['burn', ['percent' => 11]], ['cap', ['good' => 'gold', 'city' => 0, 'max' => 100, 'days' => 7]],
    ['cap', ['good' => 'bread', 'city' => 99999, 'max' => 100, 'days' => 7]], ['cap', ['good' => 'bread', 'city' => 0, 'max' => 74, 'days' => 7]], ['cap', ['good' => 'bread', 'city' => 0, 'max' => 100, 'days' => 22]], ['bailout', ['whom' => 'me']], ['bailout', ['whom' => 'house', 'bank' => 7]], ['bailout', ['whom' => 'house', 'bank' => 0]],
    ['bailout', ['whom' => 'firms', 'city' => 0]], ['holiday', ['city' => 0, 'days' => 2]], ['fail', ['bank' => 5]], ['fail', []]];
$let = array_filter($bad, fn (array $x): bool => econ_bank_plan(...$x)['why'] === null || econ_bank_pull($x[0], $x[1], 1)['ok']);
check($let === [] && $one('SELECT COUNT(*) FROM `v4_econ_acts`') === 0, count($bad) . ' kinds of nonsense are refused with a reason, and write nothing', array_values($let));
$db->exec("UPDATE `settings` SET `conf_value` = '1' WHERE `conf_name` = 'resident_paused'");
check(str_contains((string)econ_bank_plan('print', ['percent' => 3])['why'], 'standing still'), 'nor while the residents stand still');
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
$ways = ['rate' => ['rate' => 90], 'print' => ['percent' => 5], 'burn' => ['percent' => 5], 'cap' => ['good' => 'bread', 'city' => 1, 'max' => 95, 'days' => 5], 'bailout' => ['whom' => 'firms', 'city' => 1], 'holiday' => ['city' => 1, 'days' => 4], 'fail' => ['bank' => 2]];
$thin = array_filter(array_keys(MCC_ECON_LEVERS), function (string $l) use ($ways): bool {
    $x = econ_bank_plan($l, $ways[$l]);
    return $x['why'] !== null || $x['title'] === '' || count($x['does']) < 2 || count($x['bill']) < 1 || $x['when'] === '' || preg_match('/&|<|\x{2014}|NAN|INF|  /u', implode(' ', [$x['title'], ...$x['does'], ...$x['bill'], $x['when']]));
});
check($thin === [] && $one('SELECT COUNT(*) FROM `v4_econ_acts`') === 0, 'every lever says what it does, what it costs and when, and saying so changes nothing', $thin);

echo "\n# print\n";
$plan = econ_bank_plan('print', ['percent' => 10]);
$logs = $one('SELECT COUNT(*) FROM `stafflog`');
$x = econ_bank_pull('print', ['percent' => 10], 1);
$y = econ_bank_pull('print', ['percent' => 10], 1);
check($x['ok'] && $x['title'] === $plan['title'] && !$y['ok'] && !econ_bank_pull('burn', ['percent' => 2], 1)['ok'] && $one('SELECT COUNT(*) FROM `stafflog`') === $logs + 1, 'pressed twice it is pulled once, as it was planned, and logged once; and nobody burns meanwhile', [$x, $y]);
$a = econ_acts()[0];
[$from, $pots0] = [$sums(), $saved()];
check($a['from'] === $today + 1 && ($n = econ_bank_money()['money']) > 0 && abs($a['amount'] - 0.09 * $n) < 2, 'it begins tomorrow, since today is done, and is nine tenths of what was asked for', $a);
$live($today);
check($sums() === $from, 'nothing moves before that');
$each = [];
for ($d = 1; $d <= 5; $d++) {
    $before = $sums()['saved'];
    $live($today + $d, true);
    $live($today + $d);
    $each[] = $sums()['saved'] - $before;
}
$to = $sums();
$a = econ_acts(null)[0];
check(min($each) > 0.19 * $a['amount'] && max($each) < 0.21 * $a['amount'], 'a fifth of it each day, though the marks were lost at every piece and every day asked for twice', $each);
check($to['saved'] - $from['saved'] === econ_bank()['printed'] && $to['worth'] - $from['worth'] === econ_bank()['printed'] && $a['done'] === econ_bank()['printed'] && $a['done'] <= $a['amount'] && $a['done'] > 0.999 * $a['amount'], 'saved, worth, the lever and the ledger agree to the dollar', [$a['done'], $a['amount'], econ_bank(), $from, $to]);
check($a['state'] === 'off' && econ_acts() === [] && !econ_bank_pull('print', ['percent' => 1], 1)['ok'], 'then it is over, and not to be done again for some days');
$now = $saved();
check($now[$ids[9]] - $pots0[$ids[9]] > 10000 && ($now[$ids[9]] / $pots0[$ids[9]]) > 5 && $now[$ids[300]] / $pots0[$ids[300]] < 1.2, 'it is a good deal to a poor one and little to a rich one');
check(econ_banks()[4]['health'] > 58 + 5, 'the savings houses are the sounder for it', array_column(econ_banks(), 'health'));
check($others() === $was, 'no player, no pocket, no gang and no company of theirs is changed by a dollar');

echo "\n# a day that breaks off\n";
$reset();
econ_bank_pull('print', ['percent' => 10], 1);
$other = new mysqli($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$other->begin_transaction();
$other->query("SELECT * FROM `v4_resident_means` WHERE `userid` = {$ids[200]} FOR UPDATE");
$from = $sums();
$GLOBALS['mcc_db_throw'] = true;
$db->run('SET SESSION innodb_lock_wait_timeout = 0');
$thrown = '';
try {
    $live($today);
} catch (Throwable $e) {
    $thrown = $e->getMessage();
}
check(str_starts_with($thrown, '1205') && $sums() === $from && econ_bank()['printed'] === 0, 'somebody holds one purse: it lets go at once, and nobody has had anything', $thrown);
$other->rollback();
$live($today);
check($sums()['saved'] - $from['saved'] === econ_bank()['printed'] && econ_bank()['printed'] > 0, 'and does it when they have finished', econ_bank());
$db->run('SET SESSION innodb_lock_wait_timeout = ' . MCC_DB_WAIT);
$GLOBALS['mcc_db_throw'] = false;
$db->exec('UPDATE `v4_econ` SET `day` = 0');              // two workers with the same page in their hands
$a = econ_acts()[0];
$db->exec('UPDATE `v4_econ_acts` SET `last` = 0 WHERE `id` = ?', [$a['id']]);
$stale = econ_act($a['id']);
$at = $sums();
econ_bank_stretch($stale, $today + 1);
$mid = $sums();
econ_bank_stretch($stale, $today + 1);
check($mid['saved'] > $at['saved'] && $sums() === $mid, 'the same stretch from an old page does nothing', [$at, $mid, $sums()]);
$n = econ_bank()['printed'];
$live($today + 9);
check(econ_acts()[0]['done'] - $a['done'] < 2 * intdiv($a['amount'], 5) + 9, 'after a week that nobody lived through one day is done, not eight', [econ_acts()[0], $a]);
check(econ_bank_stop($a['id'], 1) === null && econ_acts() === [] && econ_bank_stop($a['id'], 1) !== null, 'it can be stopped, once');
$at = $sums();
$live($today + 10);
check($sums() === $at && econ_bank()['printed'] === econ_acts(null)[0]['done'], 'and what is done stays done');

echo "\n# burn\n";
$reset();
$db->insert('v4_among_kept', ['resident' => $ids[14], 'userid' => $player, 'why' => 'friend', 'until' => time() + 40 * 86400]);
$x = econ_bank_pull('burn', ['percent' => 10], 1);
$from = $sums();
$old = $saved();
$most = 0.0;
for ($d = 0; $d < 5; $d++) {
    $one_day = $saved();
    $live($today + $d, true);
    foreach ($saved() as $id => $has) {
        $most = max($most, 1 - $has / $one_day[$id]);
    }
}
$now = $saved();
$to = $sums();
check($x['ok'] && $from['saved'] - $to['saved'] === econ_bank()['burnt'] && $from['worth'] - $to['worth'] === econ_bank()['burnt'] && econ_bank()['burnt'] > 0.08 * $from['saved'], 'saved, worth and the ledger agree to the dollar', [$from, $to, econ_bank()]);
check($most <= MCC_RESERVE_BURN_MOST / 1e6 + 1e-9 && $most > 0.01, 'nobody loses more than a small part in a day', $most);
check($now[$ids[9]] === $old[$ids[9]] && $now[$ids[19]] === $old[$ids[19]], 'whoever has less than a week\'s living keeps all of it');
check($now[$ids[11]] === $old[$ids[11]] && $now[$ids[12]] < $old[$ids[12]], 'and so does the owner of a company with a player in it');
check($now[$ids[14]] === $old[$ids[14]] && $now[$ids[15]] < $old[$ids[15]], 'and so does whoever a player counts on');
$db->exec('DELETE FROM `v4_among_kept` WHERE `resident` = ?', [$ids[14]]);
check($others() === $was, 'no player is touched');

echo "\n# a savings house goes\n";
$reset();
$live($today - 1);
$plan = econ_bank_plan('fail', ['bank' => 1]);
$x = econ_bank_pull('fail', ['bank' => 1], 1);
$a = econ_acts()[0];
$heard = $one('SELECT COUNT(*) FROM `v4_econ_log`');
check($x['ok'] && $heard === 0 && $a['amount'] >= 15 && $a['amount'] <= 35 && str_contains($plan['does'][0], $a['amount'] . '%'), 'nobody is told beforehand, and what it will cost is what was said', [$x, $plan]);
check(!econ_bank_pull('fail', ['bank' => 2], 1)['ok'] && !econ_bank_pull('bailout', ['whom' => 'house', 'bank' => 1], 1)['ok'], 'one at a time, and it is not saved meanwhile');
[$old, $from, $path, $stood] = [$saved(), $sums(), [], econ_banks()[2]['health']];
for ($d = 0; $d < 5; $d++) {
    $live($today + $d, true);
    $path[] = [econ_banks()[1]['state'], $from['saved'] - $sums()['saved'], econ_banks()[1]['cut']];
}
check([$path[0][0], $path[1][0], $path[2][0]] === ['run', 'run', 'failed'] && $path[1][1] === 0 && $path[2][1] > 0 && $path[2][1] < $path[3][1] && $path[3][1] < $path[4][1] && $path[4][2] === 0 && $path[2][2] > 0, 'two days of queues, three of losses', $path);
$now = $saved();
[$wrong, $poorer] = [[], 0];
foreach ($old as $id => $had) {
    $lost = 1 - $now[$id] / $had;
    $i = array_search($id, $ids, true);
    $poorer += $lost > 0 ? 1 : 0;
    if ((econ_bank_of($id) !== 1 || $id === $ids[11] || $i % 10 === 9) ? $lost !== 0.0 && $now[$id] !== $had : abs($lost - $a['amount'] / 100) > 0.001 && $now[$id] > 7 * 20000) {
        $wrong[$id] = $lost;
    }
}
check($wrong === [] && $poorer > 40, "its savers lose {$a['amount']}% and nobody else anything", $wrong);
check($path[4][1] === econ_bank()['burnt'] && econ_banks()[1]['lost'] === $path[4][1] && $from['worth'] - $sums()['worth'] === $path[4][1], 'the ledger and the house agree about it to the dollar', [econ_bank(), econ_banks()[1]]);
$c = array_map(fn (int $d): float => econ_effects($today + $d)['credit'], [2, 5, 9, 15, 16]);
check($c[0] < 0.7 && $c[0] < $c[1] && $c[1] < $c[2] && $c[2] < $c[3], 'nobody lends as they did, and it comes back slowly', $c);
check(econ_banks()[2]['health'] < $stood && econ_bank()['calm'] < 60, 'the house next door is shaken, and so are people', [$stood, econ_banks()[2], econ_bank()]);
$db->exec('UPDATE `v4_econ_acts` SET `at` = 0');
check(str_contains((string)econ_bank_stop($a['id'], 1), 'has happened'), 'it cannot be called back now');
for ($d = 5; $d <= 16; $d++) {
    $live($today + $d);
}
check($from['saved'] - $sums()['saved'] === $path[4][1] && $one("SELECT COUNT(*) FROM `v4_econ_log` WHERE `line` LIKE 'The books of%'") === 1 && econ_banks()[1]['lost'] === $path[4][1], 'nobody loses anything after the fifth day, and it is said once', [$path[4], $from, $sums()]);
check(econ_acts() === [] && econ_banks()[1]['state'] === 'open' && econ_effects($today + 16)['credit'] === 1.0, 'two weeks later its doors are open and money is lent as usual', [econ_acts(), econ_banks()[1], econ_effects($today + 16)]);
check($others() === $was, 'no player is touched');
$reset();
econ_bank_pull('fail', ['bank' => 3], 1);
$from = $sums();
$live($today);
check(econ_banks()[3]['state'] === 'run' && econ_bank_stop(econ_acts()[0]['id'], 1) === null && econ_banks()[3]['state'] === 'open', 'a run can be called off');
$live($today + 1);
check($sums() === $from && econ_banks()[3]['health'] >= 40, 'and nobody has lost anything by it');

echo "\n# caps\n";
$reset();
$lines = function (int $day, float $free, float $shown) use ($db): void {
    foreach ([1, 0] as $c) {
        $db->run('REPLACE INTO `v4_econ_days` (`city`, `day`, `bread`, `st`) VALUES (?, ?, ?, ?)', [$c, $day, (int)(1000 * exp($shown)), json_encode($c ? ['f' => ['bread' => $free], 'p' => ['bread' => $shown]] : ['l' => 0])]);
    }
    $GLOBALS['mcc_econ_rows'] = [];
};
$lines($today - 1, 0.18, 0.18);
$plan = econ_bank_plan('cap', ['good' => 'bread', 'city' => 1, 'max' => 105, 'days' => 3]);
$x = econ_bank_pull('cap', ['good' => 'bread', 'city' => 1, 'max' => 105, 'days' => 3], 1);
check($x['ok'] && str_contains(implode(' ', $plan['does']), '120%') && econ_effects()['caps'] === [1 => ['bread' => 1050]] && !econ_bank_pull('cap', ['good' => 'bread', 'city' => 0, 'max' => 90, 'days' => 3], 1)['ok'] && econ_bank_plan('cap', ['good' => 'fuel', 'city' => 0, 'max' => 90, 'days' => 3])['why'] === null, 'one good in one city, and not the same one twice', [$x, $plan, econ_effects()]);
for ($d = 0; $d < 3; $d++) {
    $lines($today + $d, 0.2, 0.05);
    $live($today + $d);
}
$e = array_map(fn (int $d): array => econ_effects($today + $d), [2, 3, 4, 7]);
check($e[0]['caps'] !== [] && $e[1]['caps'] === [] && $e[1]['after'] === [['city' => 1, 'good' => 'bread', 'by' => 170]] && $e[2]['after'][0]['by'] < 170 && $e[3]['after'] === [], 'when it ends, what it held back is waiting, and passes', $e);
for ($d = 3; $d < 8; $d++) {
    $live($today + $d);
}
check(econ_acts() === [] && $one("SELECT COUNT(*) FROM `v4_econ_log` WHERE `kind` = 'cap'") === 2, 'then it is over, and the public has heard of both ends of it');
$reset();
$lines($today, 0.2, 0.05);
econ_bank_pull('cap', ['good' => 'bread', 'city' => 1, 'max' => 105, 'days' => 9], 1);
$live($today);
$id = econ_acts()[0]['id'];
check(econ_bank_stop($id, 1) === null && econ_effects()['caps'] === [] && econ_effects()['after'] !== [] && econ_bank_stop($id, 1) !== null, 'lifted early it is off at once, and the price still catches up');

foreach (['cap' => ['good' => 'bread', 'city' => 1, 'max' => 105, 'days' => 9], 'holiday' => ['city' => 1, 'days' => 9]] as $lever => $args) {
    foreach ([false, true] as $counted) {
        $reset();
        $lines($today, 0.2, 0.05);
        econ_bank_pull($lever, $args, 1);
        $db->exec('UPDATE `v4_econ_acts` SET `from` = `from` - 2, `until` = `until` - 2');
        $counted && $live($today);
        econ_bank_stop(econ_acts()[0]['id'], 1);
        $live($today + ($counted ? 1 : 0));
        $n = $one("SELECT COUNT(*) FROM `v4_econ_log` WHERE `kind` = ? AND (`line` LIKE '%what it likes again%' OR `line` LIKE '%is over%')", [$lever]);
        check($n === 1, "a {$lever} ended early is given out as over, once" . ($counted ? ', after the day is counted too' : ''), $n);
    }
}

$reset();
$x = econ_banks()[3];
econ_bank_pull('fail', ['bank' => 3], 1);
check(econ_bank_stop(econ_acts()[0]['id'], 1) === null && econ_banks()[3] === $x && $one("SELECT COUNT(*) FROM `v4_econ_log` WHERE `kind` = 'house'") === 0, 'a house nobody has run to yet is as weak as it was when that is called off, and nobody heard a thing', econ_banks()[3]);

echo "\n# a tax holiday\n";
$reset();
econ_bank_pull('holiday', ['city' => 1, 'days' => 3], 1);
$fees = array_map(fn (int $d): int => econ_effects($today + $d)['fees'][1] ?? 1000, range(0, 6));
check($fees === [750, 500, 500, 1150, 1150, 1150, 1000], 'half dues, and more than the usual for as many days', $fees);
check(min($fees) >= MCC_ECON_FEES[0] && max($fees) <= MCC_ECON_FEES[1], 'inside what the economy allows');
for ($d = 0; $d < 6; $d++) {
    $live($today + $d);
}
check(econ_acts() === [], 'then it is over');
$reset();
econ_bank_pull('holiday', ['city' => 1, 'days' => 7], 1);
$db->exec('UPDATE `v4_econ_acts` SET `from` = `from` - 2, `until` = `until` - 2, `st` = ?', [json_encode(['back' => $today + 11, 'days' => 7])]);
$id = econ_acts()[0]['id'];
$x = econ_bank_stop($id, 1);
$fees = array_map(fn (int $d): int => econ_effects($today + $d)['fees'][1] ?? 1000, range(-1, 3));
check($x === null && $fees === [500, 1150, 1150, 1000, 1000] && str_contains((string)econ_bank_stop($id, 1), 'cannot be stopped'), 'ended early it is paid for all the same, for the days it had', [$x, $fees]);

echo "\n# bailouts\n";
$reset();
$tills = fn (): array => array_map('intval', array_column($db->all('SELECT `id`, `till` FROM `v4_firms` WHERE `npc` = 1 ORDER BY `id`'), 'till', 'id'));
$db->exec('UPDATE `v4_firms` SET `till` = 40 WHERE `id` IN (?, ?)', [$poor, $posted]);
$was2 = $others();
$from = $tills();
$put = $one('SELECT COALESCE(SUM(`put`), 0) FROM `v4_firm_books` WHERE `firm` = ?', [$poor]);
$x = econ_bank_pull('bailout', ['whom' => 'firms', 'city' => 1], 1);
$a = econ_acts()[0];
for ($d = 0; $d < 3; $d++) {
    $live($today + $d, true);
}
$to = $tills();
check($x['ok'] && $to[$poor] > $from[$poor] && $to[$poor] - $from[$poor] === econ_bank()['printed'] && $one('SELECT COALESCE(SUM(`put`), 0) FROM `v4_firm_books` WHERE `firm` = ?', [$poor]) - $put === econ_bank()['printed'], 'a company in trouble has a float, its books say so, and the ledger agrees', [$from, $to, econ_bank(), $a]);
check($to[$posted] === $from[$posted] && $to[$well] === $from[$well] && $others() === $was2, 'one with a player in it is left alone, and so is one that pays its way');
check(econ_acts() === [] && in_array(MCC_RESERVE_LAZY, firm_get($poor)['st']['boost'], true) && econ_bank()['printed'] <= $a['amount'], 'and it is over in three days, never for more than was set aside. Whoever was saved is a little lazy');
$db->exec('UPDATE `v4_econ_banks` SET `health` = 30, `state` = \'run\', `since` = ? WHERE `id` = 4', [$today]);
[$from, $old, $n] = [$sums(), $saved(), econ_bank()['printed']];
$db->exec('UPDATE `v4_econ` SET `day` = ?', [$today - 1]);
$x = econ_bank_pull('bailout', ['whom' => 'house', 'bank' => 4], 1);
for ($d = 0; $d < 3; $d++) {
    $live($today + $d);
}
$b = econ_banks()[4];
$now = $saved();
$odd = array_filter($now, fn (int $has, int $id): bool => econ_bank_of($id) === 4 ? $has <= $old[$id] : $has !== $old[$id], ARRAY_FILTER_USE_BOTH);
check($x['ok'] && $b['state'] === 'open' && $b['health'] >= 55 && $b['health'] <= 60 && $b['rescued'] === 1 && $odd === [] && $sums()['saved'] - $from['saved'] === econ_bank()['printed'] - $n, 'a house in a run is open again, its savers and nobody else have had the money, and the ledger agrees', [$x, $b, $odd]);

echo "\n# the rate\n";
$reset();
$x = econ_bank_pull('rate', ['rate' => 63], 1);
$path = [];
for ($d = 0; $d < 4; $d++) {
    $live($today + $d);
    $path[] = econ_bank()['rate'];
}
check($x['ok'] && $path === [55, 60, 63, 63] && econ_acts() === [] && !econ_bank_pull('rate', ['rate' => 90], 1)['ok'], 'half a point a day, to where it was going and no further, and then it rests', $path);
$db->exec('UPDATE `v4_econ_acts` SET `at` = 0');
econ_bank_pull('rate', ['rate' => 0], 1);
$x = econ_bank_reckons('rate', ['rate' => econ_bank()['rate']]);
check(str_contains(json_encode($x), 'It stays at') && !str_contains(json_encode($x), 'half a point a day'), 'to stop where it stands is told as what it is', $x);
$live($today + 4);
check(econ_bank()['rate'] === 58 && econ_bank_stop(econ_acts()[0]['id'], 1) === null && econ_bank()['want'] === 58, 'stopped, it stays where it is');

echo "\n# the houses' own lives\n";
$years = function (int $rate, int $trade, int $strikes = 0): array {
    $h = [];
    foreach (MCC_RESERVE_HOUSE as $id => $n) {
        $h[$id] = ['health' => $n, 'state' => 'open', 'since' => 0, 'rescued' => 0];
    }
    [$n, $out] = [['shaky' => 0, 'run' => 0, 'held' => 0, 'falls' => 0], []];
    for ($day = 20000; $day < 20000 + 730; $day++) {
        foreach ($out as $id => $back) {
            if ($back <= $day) {
                $h[$id] = ['state' => 'open', 'health' => 50, 'since' => $day] + $h[$id];
                unset($out[$id]);
            }
        }
        [$h, $does] = econ_houses_day($h, ['day' => $day, 'rate' => $rate, 'trade' => $trade, 'strikes' => $strikes, 'rescued' => [], 'busy' => $out]);
        foreach ($does as [$id, $what]) {
            $n[$what]++;
            $what === 'falls' && $out[$id] = $day + 17;
        }
    }
    return $n;
};
[$calm, $dear, $cheap, $hard] = [$years(50, 1000), $years(120, 1000), $years(0, 1000), $years(200, 930, 6)];
echo '      two years of ordinary days ' . json_encode($calm) . ', of 12% ' . json_encode($dear) . ', of nothing at all ' . json_encode($cheap) . ', of 20% and bad trade ' . json_encode($hard) . "\n";
check($calm['run'] === 0 && $calm['falls'] === 0, 'in ordinary times nobody queues', $calm);
check($dear['run'] > 0 && $cheap['run'] > 0 && $dear['held'] > 2 * $dear['falls'] && $hard['run'] > $dear['run'] && $hard['falls'] > 0, 'dear money and money for nothing both bring runs. Most are survived', [$dear, $cheap, $hard]);
$h = array_map(fn (int $n): array => ['health' => 5, 'state' => 'run', 'since' => 1, 'rescued' => 0], MCC_RESERVE_HOUSE);
check(econ_houses_day($h, ['day' => 9, 'rate' => 200, 'trade' => 920, 'strikes' => 9, 'rescued' => [], 'busy' => []]) === econ_houses_day($h, ['day' => 9, 'rate' => 200, 'trade' => 920, 'strikes' => 9, 'rescued' => [], 'busy' => []]), 'the same day comes out the same');
$reset();
$db->exec("UPDATE `v4_econ` SET `rate` = 200, `want` = 200");
$db->exec("UPDATE `v4_econ_banks` SET `health` = 5, `state` = 'run', `since` = ? WHERE `id` = 4", [$today - 2]);
$from = $sums();
for ($d = 0; $d < 60 && $one("SELECT COUNT(*) FROM `v4_econ_acts` WHERE `lever` = 'fail'") === 0; $d++) {
    $live($today + $d);
}
$a = econ_acts()[0] ?? null;
for ($i = 0; $i < 3; $i++) {
    $live($today + $d + $i);
}
check($a !== null && $a['staff'] === 0 && $a['amount'] >= 5 && $a['amount'] <= 12 && $from['saved'] - $sums()['saved'] === econ_bank()['burnt'] && econ_bank()['burnt'] > 0 && econ_banks()[(int)$a['st']['bank']]['state'] === 'failed', 'one that falls over by itself costs its savers a little, and the ledger agrees', [$a, econ_bank()]);

echo "\n# a losing day that midnight cuts off\n";
$reset();
$db->exec('UPDATE `v4_resident_means` SET `saved` = 900000, `worth` = 900000, `next` = ' . MCC_HANDS_NEVER . ' WHERE `userid` % ' . count(MCC_ECON_BANKS) . ' = 1');
for ($i = 0; $i < 500; $i++) {                         // purses of people who have left: enough of them that the day takes more than one stretch
    $db->insert('v4_resident_means', ['userid' => 90000001 + $i * count(MCC_ECON_BANKS) - 90000000 % count(MCC_ECON_BANKS), 'saved' => 5, 'worth' => 5, 'at' => time(), 'next' => MCC_HANDS_NEVER]);
}
$x = econ_bank_pull('fail', ['bank' => 1], 1);
$act = econ_act($x['id']);
[$first, $before] = [$act['from'], $saved()];
$live($first);
$live($first + 1);
$p = [];
while (econ_act($x['id'])['done'] === 0) {
    econ_bank_piece($first + 2, $p);
}
$many = array_filter($before, fn (int $n, int $id): bool => $id % count(MCC_ECON_BANKS) === 1 && $n === 900000 && $id !== $ids[11], ARRAY_FILTER_USE_BOTH);
$gone = array_filter($many, fn (int $n, int $id): bool => $saved()[$id] < $n, ARRAY_FILTER_USE_BOTH);
$why = econ_act($x['id'])['st']['n'] === MCC_RESERVE_RUN ? econ_bank_stop($x['id'], 1) : 'counted';
check($why !== null && count($gone) > 0, 'while the first of them are losing it nobody can say that all were paid', [$why, count($gone)]);
check(econ_act($x['id'])['st']['n'] === MCC_RESERVE_RUN, 'the day was not over yet');
for ($d = 3; $d < 9; $d++) {
    $live($first + $d);
}
$now = $saved();
$part = array_map(fn (int $n, int $id): float => round(100 * (1 - $now[$id] / $n), 1), $many, array_keys($many));
check(count($many) > 5 && max($part) - min($part) < 0.3 && abs(max($part) - $act['amount']) < 0.6, 'everybody loses the same part, and it is what was said', [$act['amount'], min($part), max($part)]);

echo "\n# trust\n";
$to = function (?float $inflation, bool $presses, int $c = 70): int {
    for ($i = 0; $i < 200; $i++) {
        $c = econ_calm_to($c, $inflation, $presses);
    }
    return $c;
};
check(econ_calm_to(70, null, false) === 70 && $to(null, false, 20) === 70 && $to(0.2, false) > 70 && $to(6.0, false) < 55 && $to(40.0, true) >= 10, 'it follows what prices do, and stays where it is when nobody knows', [$to(0.2, false), $to(6.0, false), $to(40.0, true)]);

echo "\n# two at once\n";
$reset();
$go = fn (): mixed => popen('php ' . escapeshellarg(__FILE__) . ' print ' . escapeshellarg('{"percent":4}'), 'r');
$both = [$go(), $go()];
$said = array_map(fn ($h): array => (array)json_decode((string)stream_get_contents($h), true), $both);
array_map(pclose(...), $both);
check(count(array_filter($said, fn (array $x): bool => $x['ok'] ?? false)) === 1 && $one('SELECT COUNT(*) FROM `v4_econ_acts`') === 1, 'two press at the same moment: one of them does it', $said);

echo "\n# what the public hears\n";
$reset();
$heard_all = array_values(array_unique($heard_all));
$odd = preg_grep('/\bstaff\b|admin|lever|button|somebody has decided|ordered|&amp;|  |[^ -~]/i', $heard_all);
check(count($heard_all) > 20 && $odd === [], 'never that anybody had it done, in ' . count($heard_all) . ' different lines', $odd);

$log = trim((string)file_get_contents($errors));
unlink($errors);
check($log === '', 'nothing went wrong on the way that only the log knows of', $log);
echo "\n" . ($failed === 0 ? 'all good' : "{$failed} failed") . "\n";
exit($failed === 0 ? 0 : 1);
