<?php
/** Second wind: what the clock keeps and what can be taken. Run by tests/v4/wind.py. */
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
$set = [];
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
const SILENT_CRONS = true;
const CRON_OVERRIDE = true;
require 'crons/CronHandler.php';
$turn = function (int $n = 1) use ($db): void { CronHandler::getInstance($db)->run('minute-5', $n); };
$is = fn (int $id): array => array_map('floatval', $db->row('SELECT `energy`, COALESCE(`kept`, 0) AS `kept` FROM `users` LEFT JOIN `v4_second_wind` USING (`userid`) WHERE `userid` = ?', [$id]));
$put = function (int $id, int $energy, int $days = 0, int $seen = 0) use ($db): void {
    $db->exec('UPDATE `users` SET `energy` = ?, `maxenergy` = 100, `donatordays` = ?, `laston` = ?, `user_level` = 1 WHERE `userid` = ?', [$energy, $days, time() - $seen, $id]);
    $db->exec('DELETE FROM `v4_second_wind` WHERE `userid` = ?', [$id]);
};
$put(2, 100); $put(3, 100, 30); $put(4, 50);
$turn();
check($is(2)['kept'] === 2.0 && $is(3)['kept'] === 2.0 && $is(4)['kept'] === 0.0, 'a full bar keeps a fiftieth each turn, the same for a member, and one that is not full keeps nothing', [$is(2), $is(3), $is(4)]);
$put(4, 95);
$turn();
check($is(4) === ['energy' => 100.0, 'kept' => 0.0], 'the turn that fills the bar is not counted twice', $is(4));
$turn(30);
check($is(2)['kept'] === 64.0, 'turns the clock missed are made up', $is(2));
$turn(500);
check($is(2) === ['energy' => 100.0, 'kept' => 100.0], 'it stops at one bar, however long somebody is away', $is(2));
$put(4, 100, 0, 8 * 86400);
$turn(5);
check($is(4)['kept'] === 0.0, 'an account nobody has opened for a week is left alone');
check(wind_take(2) === 0 && $is(2)['kept'] === 100.0, 'nothing is lost by taking it with a full bar');
$db->exec('UPDATE `users` SET `energy` = 70 WHERE `userid` = 2');
check(wind_take(2) === 30 && $is(2) === ['energy' => 100.0, 'kept' => 70.0], 'it gives what the bar has room for and keeps the rest', $is(2));
$db->exec('UPDATE `users` SET `energy` = 0 WHERE `userid` = 2');
check(wind_take(2) === 70 && wind_take(2) === 0 && $is(2) === ['energy' => 70.0, 'kept' => 0.0], 'and it is not there a second time', $is(2));
$db->exec('UPDATE `v4_second_wind` SET `kept` = 0.96 WHERE `userid` = 2');
check(wind_take(2) === 0 && $is(2)['kept'] === 0.96, 'less than one energy waits until it is one');
check(MCC_WIND_TICKS >= 4 * 12.5, 'it fills at a quarter of the speed of the bar or slower: being there is worth more than being away');
check((int)$db->value("SELECT COUNT(*) FROM `logs_cron_fails` WHERE `method` = 'keepSecondWind'") === 0, 'the clock had no trouble with it');
echo "clock done\n";
exit($bad > 0 ? 1 : 0);
