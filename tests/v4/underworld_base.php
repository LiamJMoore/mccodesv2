<?php
/**
 * LMCodes: a small underworld for the tests of it to be run on: the engine, check(), and uw_test_city(). Not a test. Asked for by tests/v4/underworld_*_engine.php, in a game that has just been installed with --world.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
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
$failed = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $failed;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : "\n      " . substr((string)json_encode($detail, JSON_PARTIAL_OUTPUT_ON_ERROR), 0, 900)) . "\n";
    $failed += $ok ? 0 : 1;
}

/**
 * Residents in the city, and gangs of them. $gangs: [[city, how many people, kitty], ...]. Nobody in them is busy, in a war or bound by a treaty. Returns their numbers in the same order.
 */
function uw_test_city(array $gangs): array
{
    global $db, $set;
    $n = array_sum(array_column($gangs, 1)) + 20;
    foreach (['resident_target' => $n, 'resident_paused' => 0] as $k => $v) {
        $db->exec('UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = ?', [(string)$v, $k]);
        $set[$k] = (string)$v;
    }
    while ((int)$db->value('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1') < $n && resident_move_in($n) > 0) {
    }
    $free = array_map('intval', array_column($db->all('SELECT `r`.`userid` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 AND `u`.`gang` = 0 ORDER BY `r`.`userid`'), 'userid'));
    $out = [];
    foreach ($gangs as $i => [$city, $size, $kitty]) {
        $who = array_splice($free, 0, $size);
        $db->exec('UPDATE `users` SET `level` = 30, `location` = ?, `hospital` = 0, `jail` = 0 WHERE `userid` IN (' . implode(', ', $who) . ')', [$city]);
        $name = ['Pewter', 'Lantern', 'Gravel', 'Marrow', 'Thimble', 'Candle', 'Bramble', 'Saddle', 'Copper', 'Harbour'][$i % 10] . ' Row' . ($i >= 10 ? ' ' . $i : '');
        $g = resident_gang_open($who, "{$name} (residents)", 'T' . $i, 'A gang for a test.', $city, $size + 5, resident_charter_make('', 30, 1));
        $db->exec('UPDATE `v4_resident_gangs` SET `kitty` = ?, `made` = ?, `chair_at` = ? WHERE `gang` = ?', [$kitty, time() - 60 * 86400, time() - 30 * 86400, $g]);
        $db->exec('UPDATE `gangs` SET `gangRESPECT` = 1000 WHERE `gangID` = ?', [$g]);
        $out[] = $g;
    }
    uw_roster(time());
    return $out;
}
