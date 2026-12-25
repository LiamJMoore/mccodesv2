<?php
/**
 * For tests/v4/hole_family.py, in a process of its own each time:
 *   hold             a connection that does the statements it is sent, one a line, and says "ok" after each;
 *   call NAME JSON   one function of the game with these arguments. It prints what came back.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
foreach (['version', 'helpers', 'Ui', 'Art', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress', 'StaffUi'] as $f) {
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

if (($argv[1] ?? '') === 'hold') {
    while (($line = fgets(STDIN)) !== false) {
        $db->query(trim($line));
        echo "ok\n";
        flush();
    }
    exit;
}

/** A won fight between two players, finished. */
function family_test_win(int $winner, int $loser, string $how): bool
{
    global $db;
    return fight_win($db->row('SELECT * FROM `users` WHERE `userid` = ?', [$winner]), $loser, $how) !== null;
}

echo json_encode($argv[2](...json_decode($argv[3], true)), JSON_INVALID_UTF8_SUBSTITUTE);
