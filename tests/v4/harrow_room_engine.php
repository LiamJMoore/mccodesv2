<?php
/**
 * LMCodes: a small town for the pages of Old Man Harrow's room to be about. tests/v4/harrow_room.py runs this against a fresh game, once for each state it wants to look at, and does the looking:
 *   town     three Dons (one of them a player), two gangs, two shops, everybody with money put by, one who refuses; everybody up and well
 *   plot     somebody has had enough, and his ears know two of them
 *   strike   ...and all the others have too
 *   answer   the Dons say what they have to say
 *   refuse   a Don has said no
 *   out N    prints what is known of the plot and what is not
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

if ($do === 'town') {
    $db->exec("UPDATE `settings` SET `conf_value` = '120' WHERE `conf_name` = 'resident_target'");
    $db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
    $set['resident_paused'] = '0';
    resident_move_in(120);
    $ids = array_map(intval(...), array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
    foreach (['v4_resident_means', 'v4_hall_terms', 'v4_resident_gangs', 'v4_harrow_payers', 'v4_harrow_takes', 'v4_harrow_log', 'v4_harrow_orders', 'v4_harrow_plots', 'v4_resident_sway'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    $db->exec('UPDATE `users` SET `level` = 45, `money` = 40000, `jail` = 0, `hospital` = 0, `gang` = 0, `location` = 1 WHERE `user_level` = 0 AND `userid` IN (SELECT `userid` FROM `v4_residents`)');
    $db->exec("UPDATE `v4_residents` SET `home` = 1, `rival` = 0, `temper` = 'cold', `starts` = " . ((int)gmdate('G') + 23) % 24);
    foreach ($ids as $i => $id) {
        $db->insert('v4_resident_means', ['userid' => $id, 'saved' => 1000000 + 20000 * $i, 'worth' => 1000000 + 20000 * $i, 'at' => $now, 'next' => $now + 9 * 86400]);
        $db->insert('v4_resident_sway', ['userid' => $id, 'clout' => 5]);
        $db->insert('v4_harrow_payers', ['kind' => 'man', 'id' => $id, 'city' => 1, 'loyal' => $i === 50 ? 5 : 60, 'state' => $i === 50 ? 'refuses' : ($i === 51 ? 'behind' : 'pays'), 'due' => $i === 51 ? 900 : 0, 'last' => 1000 + $i, 'at' => $now, 'next' => $now + 9 * 86400]);
    }
    foreach (['<b>Ferret</b> & Sons', 'Lamp'] as $k => $n) {
        $who = array_slice($ids, 10 + 6 * $k, 6);
        $g = $db->insert('gangs', ['gangNAME' => e($n) . ' (residents)', 'gangPREF' => 'T' . $k, 'gangDESC' => '', 'gangRESPECT' => 200, 'gangPRESIDENT' => $who[0], 'gangVICEPRES' => $who[1], 'gangCAPACITY' => 20, 'gangAMENT' => '', 'gangMONEY' => 60000]);
        $db->exec("UPDATE `users` SET `gang` = {$g} WHERE `userid` IN (" . implode(', ', $who) . ')');
        $db->insert('v4_resident_gangs', ['gang' => $g, 'charter' => "test{$k}", 'city' => 1, 'made' => $now - 30 * 86400, 'feud' => $now + 9 * 86400, 'size' => 6, 'members' => 6, 'near' => 45, 'kitty' => 0, 'due' => $now + 9 * 86400]);
        $db->insert('v4_harrow_payers', ['kind' => 'gang', 'id' => $g, 'city' => 1, 'loyal' => 55, 'last' => 0, 'at' => $now, 'next' => $now + 9 * 86400]);
    }
    firm_world();
    foreach ([30 => 'Broom', 31 => 'Anvil'] as $i => $n) {
        $db->exec('UPDATE `users` SET `money` = 5000000 WHERE `userid` = ?', [$ids[$i]]);
        $f = firm_open($ids[$i], 'laundry', $n);
        $db->exec("UPDATE `v4_firms` SET `npc` = 1, `city` = 1, `till` = 0, `opened` = ?, `name` = CONCAT(`name`, ' (resident)') WHERE `id` = ?", [$now - 20 * 86400, $f['id']]);
        $n === 'Anvil' && $db->insert('v4_firm_owed', ['firm' => $f['id'], 'userid' => 2, 'amount' => 50]);
    }
    foreach ([1 => $ids[0], 2 => $ids[1], 3 => 2] as $city => $don) {
        $db->insert('v4_hall_terms', ['city' => $city, 'week' => turf_week(), 'userid' => $don, 'promise' => 'wage', 'policy' => 'wage', 'soul' => '', 'party' => '', 'score' => 50, 'outof' => 100, 'tax' => 4, 'tax_at' => 1]);
    }
    $db->exec("UPDATE `users` SET `username` = '<i>Nib</i> O''Dare (resident)' WHERE `userid` = {$ids[0]}");
    $db->exec("UPDATE `v4_harrow_payers` SET `last` = 9000 WHERE `kind` = 'man' AND `id` = {$ids[0]}");
    foreach (['street' => 700, 'means' => 5300, 'firm' => 20] as $kind => $money) {
        $db->transaction(fn () => harrow_in($kind, 1, $money, 3, $kind === 'means' ? 77 : 0));
    }
    $db->exec('UPDATE `v4_harrow` SET `rate` = 10, `rate_at` = 0, `heat` = 80, `heat_at` = ?, `vault` = 90000000, `taken` = 90000000, `spent` = 0, `lost` = 0, `day` = 0, `day_spent` = 0', [$now]);
    echo json_encode($ids);
} elseif ($do === 'plot') {
    $db->exec("UPDATE `v4_harrow_payers` SET `loyal` = 20, `state` = IF(`state` = 'refuses', 'pays', `state`)");
    $db->exec('UPDATE `v4_harrow` SET `rate` = 22, `rate_at` = 0, `heat` = 640, `heat_at` = ?', [$now]);
    harrow(true);
    harrow_plot_begin($now);
    $p = harrow_plot(true);
    $i = 0;
    foreach ($p['st']['in'] as &$m) {
        $m['known'] = $i++ < 2 ? $now - 60 : $now + 40000;
    }
    unset($m);
    harrow_plot_keep($p);
} elseif ($do === 'strike') {
    $db->exec('UPDATE `v4_harrow` SET `rate` = 28, `heat` = 900');
    harrow(true);
    $p = harrow_plot(true);
    $p['st']['kind'] = 'strike';
    harrow_plot_keep($p);
    harrow_plot_open((int)$p['id'], $now + 50 * 3600);
} elseif ($do === 'answer') {
    $db->exec('UPDATE `v4_harrow_orders` SET `due` = ? WHERE `player` = 0', [$now - 5]);
    for ($i = 0; $i < 4; $i++) {
        harrow_orders_step($now);
    }
} elseif ($do === 'refuse') {
    $db->exec("UPDATE `v4_harrow_orders` SET `slot` = NULL, `state` = 'refused', `score` = -9, `after` = '', `done` = ?, `said` = 'He said <no>.', `why` = ? WHERE `id` = ?", [$now, string_pack([['Nobody has ever said no to him <b>', -9]]), (int)$argv[2]]);
} elseif ($do === 'flood') {
    $on = ($argv[2] ?? '') === 'on';                     // some of them live there for as long as it takes
    $of = implode(', ', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid` DESC LIMIT 50'), 'userid'));
    $db->exec("UPDATE `v4_residents` SET `home` = ? WHERE `userid` IN ({$of})", [$on ? 4 : 1]);
    $db->exec("UPDATE `users` SET `location` = ? WHERE `userid` IN ({$of})", [$on ? 4 : 1]);
    $on || $db->exec("UPDATE `v4_strings` SET `ended` = 1, `slot` = NULL WHERE `kind` = 'flood'");
    echo json_encode($on ? string_pull('flood', ['city' => 4], 1) : null);
} elseif ($do === 'out') {
    $p = harrow_plot(true);
    $row = fn (array $m): array => [$m['k'], $m['id'], resident_plain($m['name'])];
    echo json_encode(['id' => $p['id'], 'seats' => array_keys(array_filter($p['st']['in'], fn (array $m): bool => $m['known'] <= $now)), 'dark' => array_values(array_map($row, array_filter($p['st']['in'], fn (array $m): bool => $m['known'] > $now)))]);
}
