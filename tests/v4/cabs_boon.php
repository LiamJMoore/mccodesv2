<?php
/** Whether a cab driver's good turn counts for as long as it should, and no longer. Run by tests/v4/cabs.py. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
foreach (['version', 'helpers', 'Ui', 'Art', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress', 'CityMap'] as $f) {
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
$set['engine_weather'] = 'off';
$give = function (int $until): void {
    heat_change(2, fn (array $row): array => ['boons' => json_encode(['c_wilf' => $until])]);
    heat_forget(2);
};
[$kind, $by] = cab_drivers()['wilf']['gift'];
$give(time() - 5);
$none = cab_bonus(2, $kind);
$give(time() + 600);
$some = cab_bonus(2, $kind);
$other = cab_bonus(2, 'jail_time');
$given = [$none, $some, $other, $by];
heat_change(2, fn (array $row): array => ['boons' => '[]']);
echo $given === [0, $by, 0, $by] ? "boon done\n" : json_encode($given) . "\n";
