<?php
/**
 * LMCodes: a small town of believers for the desk they pray to. tests/v4/faith_room.py runs this against a fresh game, and does the looking:
 *   town      240 residents who believe one thing and another, chapels in three cities with a preacher each, and a trouble of every kind that is really so
 *   pray K    one of them prays about K (or everybody who may, for ''): prints the number of each prayer
 *   fill      sixty prayers wait, whatever they are about, and there are as many faiths and chapels as there can be: the most there is to draw
 *   can       what faith_prayers_can() makes of those that wait, and how many questions it asked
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
$now = time();
$do = $argv[1] ?? '';
$cities = array_slice(array_keys(city_names()), 0, 3);

/** Somebody who believes, for a trouble of one kind. */
$one = fn (int $i): int => (int)$db->value('SELECT `b`.`userid` FROM `v4_believers` AS `b` WHERE `b`.`chapel` > 0 AND `b`.`belief` >= 40 AND `b`.`userid` NOT IN (SELECT `preacher` FROM `v4_chapels`) ORDER BY `b`.`userid` LIMIT 1 OFFSET ' . $i, [], 0);

if ($do === 'town') {
    $db->exec("UPDATE `settings` SET `conf_value` = '240' WHERE `conf_name` = 'resident_target'");
    $db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
    $set['resident_paused'] = '0';
    resident_move_in(240);
    $ids = array_map(intval(...), array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
    foreach ($ids as $i => $id) {
        $city = $cities[$i % 3];
        $db->exec('UPDATE `v4_residents` SET `home` = ?, `rival` = 0, `starts` = ? WHERE `userid` = ?', [$city, ((int)gmdate('G') + 23) % 24, $id]);
        $db->exec('UPDATE `users` SET `location` = ?, `level` = 30, `jail` = 0, `hospital` = 0, `gang` = 0, `money` = 40000 WHERE `userid` = ?', [$city, $id]);
        $db->exec('INSERT INTO `v4_resident_means` (`userid`, `saved`, `worth`, `at`, `next`) VALUES (?, 50000, 90000, ?, ?) ON DUPLICATE KEY UPDATE `saved` = VALUES(`saved`), `worth` = VALUES(`worth`), `next` = VALUES(`next`)', [$id, $now, $now + 9 * 86400]);
    }
    foreach (['v4_faith_log', 'v4_faith_events', 'v4_prayers', 'v4_faith_acts', 'v4_chapels', 'v4_believers'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    foreach ($ids as $i => $id) {
        $f = [1, 2, 3, 0, 1, 2, 3][$i % 7];
        $db->insert('v4_believers', ['userid' => $id, 'faith' => $f, 'belief' => $f > 0 ? 45 + $i % 50 : 0, 'since' => $now - 86400, 'seen' => $now]);
    }
    foreach ($cities as $city) {
        foreach ([1, 2, 3] as $f) {
            $p = (int)$db->value('SELECT `b`.`userid` FROM `v4_believers` AS `b` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `b`.`userid` WHERE `b`.`faith` = ? AND `r`.`home` = ? ORDER BY `b`.`belief` DESC, `b`.`userid` LIMIT 1', [$f, $city]);
            $c = $db->transaction(fn (): int => faith_chapel_open($f, $city, $p));
            $db->exec('UPDATE `v4_believers` AS `b` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `b`.`userid` SET `b`.`chapel` = ? WHERE `b`.`faith` = ? AND `r`.`home` = ?', [$c, $f, $city]);
            $db->exec('UPDATE `v4_chapels` SET `next` = ?, `strain` = 20 WHERE `id` = ?', [$now + 9 * 86400, $c]);
        }
    }
    $db->exec("UPDATE `v4_chapels` SET `goes` = 'purse', `plate` = 700 WHERE `faith` = 2 AND `city` = ?", [$cities[0]]);
    [$a, $b] = array_map(fn (int $f): int => (int)$db->value('SELECT `id` FROM `v4_chapels` WHERE `faith` = ? AND `city` = ?', [$f, $cities[0]]), [1, 3]);
    $db->exec("UPDATE `v4_chapels` SET `foe` = IF(`id` = ?, ?, ?), `foe_at` = ?, `score` = IF(`id` = ?, 3, 1) WHERE `id` IN (?, ?)", [$a, $b, $a, $now, $a, $a, $b]);
    $m = resident_settings()['marks'];
    faith_count($m, $now);
    resident_marks_keep($m);
    $db->exec('UPDATE `v4_faiths` SET `was` = `souls`');
    $db->exec('UPDATE `v4_harrow` SET `vault` = 5000000, `taken` = 5000000, `spent` = 0, `lost` = 0');
    $who = [];
    // a trouble of each kind, one resident each, as it would stand in the tables
    foreach (['debt', 'rival', 'sick', 'jail', 'job'] as $k => $kind) {
        $who[$kind] = $one(8 * $k);
    }
    $db->exec("DELETE FROM `v4_harrow_payers` WHERE `kind` = 'man'");
    $db->insert('v4_harrow_payers', ['kind' => 'man', 'id' => $who['debt'], 'city' => $cities[0], 'loyal' => 50, 'state' => 'behind', 'due' => 1234, 'last' => 100, 'at' => $now, 'next' => $now + 9 * 86400]);
    $foe = $one(50);
    $db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` = ?', [$foe, $who['rival']]);
    $db->exec('INSERT IGNORE INTO `v4_lives` (`userid`) SELECT `userid` FROM `v4_residents` WHERE `state` = 1');
    foreach (['sick' => 'hospital', 'jail' => 'jail'] as $kind => $col) {
        $kin = $one($kind === 'sick' ? 60 : 65);
        $db->exec('UPDATE `v4_lives` SET `spouse` = ?, `wed` = ? WHERE `userid` = ?', [$kin, $now - 86400, $who[$kind]]);
        $db->exec('UPDATE `v4_lives` SET `spouse` = ?, `wed` = ? WHERE `userid` = ?', [$who[$kind], $now - 86400, $kin]);
        $db->exec("UPDATE `users` SET `{$col}` = 300 WHERE `userid` = ?", [$kin]);
        $who["{$kind}_kin"] = $kin;
    }
    $db->exec("UPDATE `users` SET `username` = '<i>Nib</i> O''Dare (resident)' WHERE `userid` = ?", [$who['debt']]);
    // a company of theirs that could take somebody on
    firm_world();
    $boss = $one(45);
    $db->exec('UPDATE `users` SET `money` = 5000000 WHERE `userid` = ?', [$boss]);
    $f = firm_open($boss, 'laundry', 'Broom');
    $db->exec("UPDATE `v4_firms` SET `npc` = 1, `city` = (SELECT `home` FROM `v4_residents` WHERE `userid` = ?), `till` = 900000, `opened` = ?, `name` = CONCAT(`name`, ' (resident)') WHERE `id` = ?", [$who['job'], $now - 20 * 86400, $f['id'] ?? 0]);
    echo json_encode($who + ['cities' => $cities]);
} elseif ($do === 'pray') {
    $out = [];
    $who = json_decode($argv[3] ?? '{}', true);
    foreach (($argv[2] ?? '') === '' ? array_intersect(array_keys($who), array_keys(MCC_PRAYERS)) : [$argv[2]] as $kind) {
        $r = $db->row('SELECT * FROM `v4_residents` WHERE `userid` = ?', [$who[$kind]]);
        $u = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$who[$kind]]);
        $db->exec('DELETE FROM `v4_prayers` WHERE `userid` = ?', [$who[$kind]]);
        $out[$kind] = $db->transaction(fn (): int => faith_pray($r, $u, $now, $kind));
    }
    echo json_encode($out);
} elseif ($do === 'fill') {
    $kinds = array_keys(MCC_PRAYERS);
    foreach ($db->all('SELECT `b`.*, `r`.`home` FROM `v4_believers` AS `b` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `b`.`userid` WHERE `b`.`faith` > 0 AND NOT EXISTS (SELECT 1 FROM `v4_prayers` AS `p` WHERE `p`.`userid` = `b`.`userid` AND `p`.`state` = 0) ORDER BY `b`.`userid` LIMIT ' . max(0, 60 - (int)$db->value('SELECT COUNT(*) FROM `v4_prayers` WHERE `state` = 0', [], 0))) as $i => $b) {
        $db->insert('v4_prayers', ['userid' => $b['userid'], 'faith' => $b['faith'], 'chapel' => $b['chapel'], 'city' => $b['home'], 'kind' => $kinds[$i % count($kinds)], 'ref' => $one(30 + $i % 20), 'sum' => 500 + $i, 'line' => substr("Number {$i} <b>asks</b> & " . str_repeat(md5((string)$i) . ' ', 9), 0, 255), 'at' => $now, 'ends' => $now + 3600 + 4000 * $i, 'candles' => $i % 3]);
    }
    for ($i = 1 + (int)$db->value('SELECT MAX(`id`) FROM `v4_faiths`', [], 0); count(faiths(true)) < MCC_FAITH_MOST; $i++) {
        faith_new("The Umbrella Stand {$i}", array_keys(faith_creeds())[$i % 6], "They hold <b>number</b> {$i}, and will tell you why if you sit down for a moment.", '#5b8fc9', 1);
    }
    foreach (array_keys(city_names()) as $city) {
        for ($f = 1; $f <= 4; $f++) {
            if ($db->value('SELECT 1 FROM `v4_chapels` WHERE `city` = ? AND `faith` = ? AND `ended` = 0', [$city, $f]) === null) {
                $db->insert('v4_chapels', ['faith' => $f, 'city' => $city, 'name' => "The Long Room behind Number {$city}{$f}", 'preacher' => $one($city + $f), 'souls' => 20 + $city, 'fervour' => 10 * $f, 'strain' => 5 * $city % 100, 'plate' => 100 * $city, 'goes' => ['poor', 'roof', 'owed', 'feast'][$f - 1], 'foe' => $a = (int)$db->value('SELECT MAX(`id`) FROM `v4_chapels`', [], 0), 'began' => $now, 'next' => $now + 9 * 86400]);
            }
        }
    }
    echo json_encode((int)$db->value('SELECT COUNT(*) FROM `v4_prayers` WHERE `state` = 0', [], 0));
} elseif ($do === 'can') {
    $rows = $db->all('SELECT * FROM `v4_prayers` WHERE `state` = 0 ORDER BY `ends`, `id` LIMIT 12');
    $n = $db->num_queries;
    $can = faith_prayers_can($rows);
    echo json_encode(['can' => $can, 'asked' => $db->num_queries - $n]);
}
