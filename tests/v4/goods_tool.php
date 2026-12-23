<?php
/**
 * Hands for up_goods.py.  php tests/v4/goods_tool.php strip | step | dig <player> <heap> <times>
 *   strip  the game as it was before there were modern things: every trace of them out, and the step not yet had
 *   step   the step's statements, whether the game has had them or not
 *   dig    the bottom of a heap, with the dice on one of the heap's own things
 */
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
$new = require 'engine/world/more/modern.php';
$list = fn (array $names): string => "('" . implode("', '", $names) . "')";
switch ($argv[1] ?? '') {
    case 'strip':
        $items = $list(array_column($new['items'], 1));
        $recipes = $list(array_column($new['recipes'], 0));
        foreach (["DELETE FROM `shopitems` WHERE `sitemITEMID` IN (SELECT `itmid` FROM `items` WHERE `itmname` IN {$items})", "DELETE FROM `inventory` WHERE `inv_itemid` IN (SELECT `itmid` FROM `items` WHERE `itmname` IN {$items})",
            "DELETE FROM `v3_recipe_parts` WHERE `recipe` IN (SELECT `id` FROM `v3_recipes` WHERE `name` IN {$recipes})", "DELETE FROM `v3_recipes` WHERE `name` IN {$recipes}", "DELETE FROM `items` WHERE `itmname` IN {$items}",
            'DELETE FROM `shops` WHERE `shopNAME` IN ' . $list(array_column($new['shops'], 1)), 'DELETE FROM `itemtypes` WHERE `itmtypename` IN ' . $list($new['types'])] as $q) {
            $db->run($q);
        }
        $had = array_diff(explode(',', (string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_schema_steps'")), ['390']);
        $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_schema_steps'", [implode(',', $had)]);
        $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_schema'", [(string)max($had)]);
        break;
    case 'step':
        foreach (require 'engine/schema/390-modern-things.php' as $q) {
            $db->run($q);
        }
        break;
    case 'dig':
        $who = (int)$argv[2];
        $ir = ['location' => 1, 'username' => 'player1', 'lastip' => ''];
        for ($i = 0; $i < (int)$argv[4]; $i++) {
            $db->exec('DELETE FROM `v4_tip_days`');
            $db->exec('UPDATE `users` SET `energy` = `maxenergy` WHERE `userid` = ?', [$who]);
            while (tip_depth($seen = tip_heaps(1)[(int)$argv[3]]) < MCC_TIP_DEEP) {
                $db->run('INSERT INTO `v4_tip_heaps` (`city`, `heap`, `digs`) VALUES (1, ?, 1) ON DUPLICATE KEY UPDATE `digs` = `digs` + 1', [(int)$argv[3]]);
            }
            $r = tip_dig($who, 1, (int)$argv[3], $seen, [100, 1, 100]);
            echo is_array($r) ? ($r['item']['itmname'] ?? '-') : $r, "\n";
        }
        break;
    default:
        exit("strip, step or dig\n");
}
