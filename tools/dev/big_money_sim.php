<?php
/**
 * LMCodes: weeks of big money among the residents (engine/mods/BigMoney.php) at once: who paid whom, how robberies went, how often trade was good or bad, and how long a step takes.
 *
 *   php tools/dev/big_money_sim.php --days=14 [--firms=40]
 *
 * FOR A DEVELOPMENT GAME ONLY: it moves clocks, closes the residents' companies' days and opens companies.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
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
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
$set = array_column($db->all('SELECT `conf_name`, `conf_value` FROM `settings`'), 'conf_value', 'conf_name');
$o = getopt('', ['days::', 'firms::']);
$days = max(1, (int)($o['days'] ?? 14));
$one = fn (string $sql): int => (int)$db->value($sql, [], 0);
while (resident_move_in(MCC_RESIDENT_MOST) > 0);
for ($i = 0; $i < 60 && $one('SELECT COUNT(*) FROM `v4_resident_gangs`') < 8; $i++) {
    resident_gangs_form($one('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1'));
}
$kinds = array_keys(MCC_RESIDENT_FIRM_NAMES);
for ($i = 0; $i < 400 && $one("SELECT COUNT(*) FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open'") < (int)($o['firms'] ?? 12); $i++) {
    resident_firm_open($kinds[$i % count($kinds)]);
}
echo $one("SELECT COUNT(*) FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open'"), ' companies in ', count(big_cities()), ' cities, ', $one('SELECT COUNT(*) FROM `v4_resident_gangs`'), " gangs. The Hall in each city takes a policy by turns.\n";
$keys = ['steady', 'blind', 'curfew', 'port', 'school'];
foreach (array_keys(hall_state()) as $i => $c) {
    $db->run("INSERT INTO `v4_hall_terms` (`city`, `week`, `userid`, `promise`, `policy`, `soul`) VALUES (?, ?, ?, ?, ?, '') ON DUPLICATE KEY UPDATE `policy` = VALUES(`policy`), `userid` = VALUES(`userid`)", [$c, turf_week(), $i % 5 ? 2 : 0, $keys[$i % 5], $keys[$i % 5]]);
}
hall_state(true);
$took = $times = [];
$m = [];
for ($n = 0; $n < $days * 24; $n++) {                    // an hour at a time
    foreach (['v4_big_covers' => ['next', 'since'], 'v4_big_flows' => ['at'], 'v4_big_grudges' => ['due'], 'v4_wars' => ['started'], 'v4_big_jobs' => ['at', 'due'], 'v4_big_contracts' => ['at', 'due'], 'v4_big_pulse' => ['at', 'since', 'crack'], 'v4_firms' => ['opened'], 'v4_resident_gangs' => ['made', 'feud', 'due']] as $t => $cols) {
        $db->exec("UPDATE `{$t}` SET " . implode(', ', array_map(fn (string $c): string => "`{$c}` = GREATEST(0, CAST(`{$c}` AS SIGNED) - 3600)", $cols)));
    }
    $db->exec('UPDATE `users` SET `hospital` = GREATEST(0, `hospital` - 60), `jail` = GREATEST(0, `jail` - 60) WHERE `user_level` = 0');
    $m['big'] = max(0, ($m['big'] ?? 0) - 3600);
    if ($n % 24 === 0) {
        $db->exec('UPDATE `v4_big_pulse` SET `fed` = 0');
        $db->exec('UPDATE `v4_firm_books` SET `day` = `day` - 1 ORDER BY `day`');
        $db->exec("UPDATE `v4_firms` SET `day` = `day` - 1 WHERE `npc` = 1 AND `state` = 'open'");
        foreach ($db->all("SELECT `id` FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open'") as $f) {
            firm_settle((int)$f['id'], 1);
            $db->transaction(function () use ($f): void {
                $f = firm_get((int)$f['id'], true);
                if ($f !== null && $f['state'] === 'open') {
                    resident_firm_tend($f);
                    firm_save($f);
                }
            });
        }
        if ($n % 168 === 0) {
            foreach ($db->all('SELECT `gang` FROM `v4_resident_gangs`') as $g) {
                $db->transaction(fn (): array => resident_gang_vault_trim((int)$g['gang'], MCC_RESIDENT_VAULT));
            }
        }
    }
    for ($i = 0; $i < 60; $i++) {                        // a step a minute, or thereabouts
        $was = $m;
        $at = hrtime(true);
        resident_quietly(function () use (&$m): void {
            big_step($m);
        });
        $took[] = (hrtime(true) - $at) / 1e6;
        if ($i > 10 && $m === $was) {
            break;
        }
    }
    foreach (big_pulses(true) as $p) {
        $times[$p['state']] = ($times[$p['state']] ?? 0) + 1;
    }
}
echo "\nWhat moved in {$days} days:\n";
foreach ($db->all('SELECT `kind`, COUNT(*) AS `n`, SUM(`money`) AS `m`, ROUND(AVG(`fear`)) AS `fear` FROM `v4_big_flows` GROUP BY `kind` ORDER BY `n` DESC') as $r) {
    printf("  %-8s %6d  $%-14s fear %3d\n", $r['kind'], $r['n'], number_format((float)$r['m']), $r['fear']);
}
echo 'Robberies: ', implode(', ', array_map(fn (array $r): string => "{$r['n']} {$r['state']}", $db->all('SELECT `state`, COUNT(*) AS `n` FROM `v4_big_jobs` GROUP BY `state`'))), "\n";
$all = max(1, array_sum($times));
echo 'Trade: ', implode(', ', array_map(fn (string $k, int $n): string => round(100 * $n / $all) . "% {$k}", array_keys($times), $times)), "\n";
echo 'Companies still open: ', $one("SELECT COUNT(*) FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open'"), ', in the tills ', number_format((float)$db->value("SELECT SUM(`till`) FROM `v4_firms` WHERE `npc` = 1")), '; in the vaults ', number_format((float)$db->value('SELECT SUM(`gangMONEY`) FROM `gangs` WHERE `gangID` IN (SELECT `gang` FROM `v4_resident_gangs`)')), "\n";
echo 'Made and spent: ', implode(', ', array_map(fn (array $r): string => $r['kind'] . ' ' . number_format((float)$r['m']), $db->all("SELECT `kind`, SUM(`money`) AS `m` FROM `v4_resident_book` WHERE `kind` IN ('contracts', 'fines', 'bigspent', 'sides', 'firms') GROUP BY `kind`"))), "\n";
sort($took);
printf("A step: middle %.1f ms, one in a hundred over %.1f, worst %.1f, of %d\n", $took[intdiv(count($took), 2)], $took[(int)(count($took) * 0.99)], end($took), count($took));
