<?php
/**
 * LMCodes: what big money among the residents (engine/mods/BigMoney.php) has come to in the game in config.php: who paid whom, how robberies went, how trade stands in each city, and who has the longest round.
 *
 *   php tools/dev/society.php --days=20     first, to let the city live
 *   php tools/dev/big_money.php             reads, and changes nothing
 *   php tools/dev/big_money.php --steps=300 and takes so many steps with everything due as it stands, to see how long one is. FOR A DEVELOPMENT GAME ONLY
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
$o = getopt('', ['steps:']);
$one = fn (string $sql): int => (int)$db->value($sql, [], 0);
$k = fn (float $n): string => '$' . number_format($n);
$towns = big_towns();
echo array_sum($towns), ' companies in ', count($towns), ' cities, ', $one('SELECT COUNT(*) FROM `v4_resident_gangs`'), ' gangs with ', $one('SELECT COALESCE(SUM(`members`), 0) FROM `v4_resident_gangs`'), " people, {$k((float)$one('SELECT COALESCE(SUM(`kitty`), 0) FROM `v4_resident_gangs`'))} in the kitties.\n";
echo $one('SELECT COUNT(*) FROM `v4_big_covers`'), ' companies pay ', $one('SELECT COUNT(DISTINCT `gang`) FROM `v4_big_covers`'), ' gangs; ', $one('SELECT COUNT(*) FROM `v4_big_covers` AS `c` LEFT JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `c`.`gang` WHERE `x`.`gang` IS NULL'), " of them one that is no more, until tomorrow. Longest rounds:\n";
foreach ($db->all('SELECT `g`.`gangNAME`, `x`.`members`, COUNT(*) AS `n` FROM `v4_big_covers` AS `c` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `c`.`gang` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` GROUP BY `x`.`gang`, `g`.`gangNAME`, `x`.`members` ORDER BY `n` DESC LIMIT 5') as $g) {
    echo '  ', str_pad(gang_plain($g['gangNAME']), 40), $g['n'], ' companies, ', $g['members'], " people\n";
}
echo "What moved:\n";
foreach ($db->all('SELECT `kind`, COUNT(*) AS `n`, SUM(`money`) AS `m`, ROUND(AVG(`fear`)) AS `fear` FROM `v4_big_flows` GROUP BY `kind` ORDER BY `n` DESC') as $r) {
    printf("  %-8s %6d  $%-14s fear %3d\n", $r['kind'], $r['n'], number_format((float)$r['m']), $r['fear']);
}
echo 'Robberies: ', implode(', ', array_map(fn (array $r): string => "{$r['n']} {$r['state']}", $db->all('SELECT `state`, COUNT(*) AS `n` FROM `v4_big_jobs` GROUP BY `state`'))), "\n";
echo 'On the record: ', implode(', ', array_map(fn (array $r): string => "{$r['n']} {$r['field']} {$r['kind']}", $db->all("SELECT `field`, `kind`, COUNT(*) AS `n` FROM `v4_power_log` WHERE `kind` IN ('robbery', 'contract', 'crackdown', 'boom', 'slump', 'war', 'merged', 'split', 'fell', 'broken', 'bankrupt', 'closed', 'bought') GROUP BY `field`, `kind` ORDER BY `field`, `kind`"))), "\n";
foreach (big_pulses() as $city => $p) {
    printf("  %-22s %4d companies  %4d %-6s %s\n", city_name($city), $towns[$city] ?? 0, $p['mood'], $p['state'], implode('; ', array_map(fn (array $w): string => "{$w[0]} {$w[1]}", array_slice($p['why'], 0, 4))));
}
if (($n = (int)($o['steps'] ?? 0)) > 0) {
    [$m, $took] = [[], []];
    for ($i = 0; $i < $n; $i++) {
        $m['big'] = 0;
        $at = hrtime(true);
        resident_quietly(function () use (&$m): void {
            big_step($m);
        });
        $took[] = (hrtime(true) - $at) / 1e6;
    }
    sort($took);
    printf("A step: middle %.1f ms, one in a hundred over %.1f, worst %.1f, of %d\n", $took[intdiv($n, 2)], $took[(int)($n * 0.99)], end($took), $n);
}
