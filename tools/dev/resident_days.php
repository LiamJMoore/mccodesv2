<?php
/** LMCodes: one part of a day for tools/dev/resident_days.py: everything that is due is done, and what there is may be printed. php resident_days.php <database, whose name ends in _days> [show|end] */
declare(strict_types=1);
if (PHP_SAPI !== 'cli' || !str_ends_with($argv[1] ?? '', '_days')) {
    exit('Command line only, and on a copy.');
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
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $argv[1]);
$db->connect();
schema_upgrade();
$set = array_column($db->all('SELECT `conf_name`, `conf_value` FROM `settings`'), 'conf_value', 'conf_name');
$m = json_decode((string)stream_get_contents(STDIN), true) ?: [];
$left = fn (): int => (int)$db->value("SELECT (SELECT COUNT(*) FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open' AND `day` < ?) + (SELECT COUNT(*) FROM `v4_resident_means` WHERE `next` <= ?)", [firm_today() - 1, time()]);
[$steps, $from, $n] = [0, microtime(true), $left()];
do {
    resident_firms_step($m, 1000);
    $m['took'] = microtime(true) - $from;
} while (++$steps < 60 && ($left() > 0 || (int)($m['means'] ?? 0) > 0 || $steps < 2));
if (!empty($m['stuck'])) {
    fwrite(STDERR, json_encode($m['stuck']));
}
echo json_encode($m), "\n";
if (($argv[2] ?? '') === '') {
    exit;
}
$k = fn (float $n): string => '$' . ($n >= 1e6 ? round($n / 1e6, 1) . 'M' : round($n / 1000) . 'k');
$f = $db->all("SELECT * FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open'");
$tell = $db->all("SELECT `kind`, COUNT(*) AS `n` FROM `v4_power_log` WHERE `field` = 'firm' GROUP BY `kind` ORDER BY `kind`");
$p = $db->row('SELECT COUNT(*) AS `n`, SUM(`saved`) AS `saved`, SUM(`worth`) AS `worth`, SUM(`failed`) AS `failed` FROM `v4_resident_means`');
$net = (int)$db->value('SELECT SUM(`b`.`sales` + `b`.`other` - `b`.`goods` - `b`.`wages` - `b`.`hands` - `b`.`running` - `b`.`fees` - `b`.`upkeep` - `b`.`losses`) FROM `v4_firm_books` AS `b` INNER JOIN `v4_firms` AS `f` ON `f`.`id` = `b`.`firm` AND `f`.`npc` = 1 WHERE `b`.`day` = ?', [firm_today() - 1]);
$sizes = array_count_values(array_column($f, 'size'));
ksort($sizes);
$kinds = [];
foreach (MCC_RESIDENT_FIRM_TRADE as $kind => $_) {
    $of = array_filter($f, fn (array $x): bool => $x['kind'] === $kind);
    $kinds[] = $kind . ' ' . count($of) . '/' . round(resident_firm_crowd($kind), 2);
}
echo count($f) . ' open, sizes ' . json_encode($sizes) . ', stars ' . round(array_sum(array_column($f, 'stars')) / max(1, count($f)), 1) . ', staff ' . $db->value('SELECT COUNT(*) FROM `v4_firm_staff` AS `s` INNER JOIN `v4_firms` AS `f` ON `f`.`id` = `s`.`firm` WHERE `f`.`npc` = 1') . ', hands ' . $db->value('SELECT COUNT(*) FROM `v4_resident_hands`') . "\n",
    implode(', ', $kinds) . "\n", implode(', ', array_map(fn (array $r): string => "{$r['kind']} {$r['n']}", $tell)) . "\n",
    "{$p['n']} with money: {$k((float)$p['saved'])} put by, {$k((float)$p['worth'])} in all, tills {$k((float)array_sum(array_column($f, 'till')))}, yesterday's profit {$k((float)$net)}, {$p['failed']} bankrupt in all, behind {$left()}\n";
if ($argv[2] === 'end') {
    foreach (resident_firms_top(15) as $x) {
        echo str_pad($x['name'], 31) . "{$x['kind']} {$x['size']}, {$x['stars']} stars, worth {$k((float)$x['worth'])}, week {$k((float)$x['week'])}, head " . resident_head($x['owner']) . ', drive ' . resident_drive($x['owner']) . ', ' . intdiv(time() - $x['since'], 86400) . " days\n";
    }
    foreach (resident_richest(10) as $x) {
        echo str_pad($x['username'], 31) . "level {$x['level']}, {$k((float)$x['worth'])}, opened {$x['opened']}, failed {$x['failed']}\n";
    }
    foreach ([0.1, 0.25, 0.5, 0.75, 0.9, 0.99] as $q) {
        echo round($q * 100) . '%: ' . $k((float)$db->value('SELECT `worth` FROM `v4_resident_means` ORDER BY `worth` LIMIT 1 OFFSET ' . (int)($p['n'] * $q))) . '  ';
    }
    echo "\n";
}
