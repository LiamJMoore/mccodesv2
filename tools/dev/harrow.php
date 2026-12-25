<?php
/**
 * LMCodes: what Old Man Harrow (engine/mods/Harrow.php) has come to in the game in config.php: the cut, the vault, what came in by kind and by day, who is loyal, and what the ten richest residents have of it all.
 *
 *   php tools/dev/society.php --days=20     first, to let the city live
 *   php tools/dev/harrow.php                reads, and changes nothing
 *   php tools/dev/harrow.php --steps=300    and takes so many steps with everybody due, to see how long one is. It takes their money. FOR A DEVELOPMENT GAME ONLY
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
$k = fn (float $n): string => ($n < 0 ? '-$' : '$') . number_format(abs($n));
$h = harrow();
echo "He asks {$h['rate']}%", harrow_rate() < $h['rate'] ? ', and gets no more than ' . harrow_rate() . '% as he has promised' : '', ". The heat is {$h['heat']} (", harrow_mood(), '), on its way to ', harrow_heat_of(harrow_rate()), $h['strike'] > time() ? ', and they are on strike' : '', ".\n";
echo $k($h['vault']), ' in the vault: ', $k($h['taken']), ' came in, ', $k($h['spent']), ' was spent, ', $k($h['lost']), ' was lost', $h['vault'] === $h['taken'] - $h['spent'] - $h['lost'] ? '' : '. THAT DOES NOT ADD UP', ".\n";
echo "What came in, and what was asked and did not:\n";
foreach (MCC_HARROW_KINDS as $kind => $name) {
    $r = $db->row('SELECT COALESCE(SUM(`money`), 0) AS `money`, COALESCE(SUM(`owed`), 0) AS `owed`, COALESCE(SUM(`n`), 0) AS `n` FROM `v4_harrow_takes` WHERE `kind` = ?', [$kind]);
    printf("  %-24s %18s %18s  %s times\n", $name, $k((float)$r['money']), $k((float)$r['owed']), number_format((float)$r['n']));
}
echo "The last fourteen days:\n  day        ", implode('', array_map(fn (string $kind): string => str_pad($kind, 15, ' ', STR_PAD_LEFT), array_keys(MCC_HARROW_KINDS))), "\n";
$days = [];
foreach ($db->all('SELECT `day`, `kind`, SUM(`money`) AS `m` FROM `v4_harrow_takes` WHERE `day` > ? GROUP BY `day`, `kind` ORDER BY `day`', [harrow_today() - 14]) as $r) {
    $days[(int)$r['day']][$r['kind']] = (float)$r['m'];
}
foreach ($days as $day => $by) {
    echo '  ', gmdate('Y-m-d', $day * 86400), ' ', implode('', array_map(fn (string $kind): string => str_pad($k($by[$kind] ?? 0), 15, ' ', STR_PAD_LEFT), array_keys(MCC_HARROW_KINDS))), "\n";
}
echo "Who answers to him:\n";
foreach ($db->all('SELECT `kind`, `state`, COUNT(*) AS `n`, ROUND(AVG(`loyal`)) AS `loyal`, SUM(`due`) AS `due`, SUM(`paid`) AS `paid` FROM `v4_harrow_payers` GROUP BY `kind`, `state` ORDER BY `kind` DESC, `n` DESC') as $r) {
    printf("  %-5s %-20s %6d  loyal %3d  behind with %14s  has paid %16s\n", $r['kind'], MCC_HARROW_STATES[$r['state']] ?? $r['state'], $r['n'], $r['loyal'], $k((float)$r['due']), $k((float)$r['paid']));
}
$f = harrow_fortunes();
echo "The ten richest residents have {$f['share']}% of ", $k($f['all']), ', counting pockets, banks, savings and companies. ', $k($f['saved']), ' is put by; the one in the middle has ', $k($f['middle']), ".\n";
if (($n = (int)($o['steps'] ?? 0)) > 0) {
    // everybody due at once, and seen yesterday, so that they are really asked
    $db->exec('UPDATE `v4_harrow_payers` SET `next` = ?, `at` = ?', [time() - 5, time() - 86400]);
    $all = (int)$db->value('SELECT COUNT(*) FROM `v4_harrow_payers`');
    $m = ['harrow_found' => time()];
    [$took, $did] = [[], []];
    for ($i = 0; $i < $n; $i++) {
        $what = null;
        $at = hrtime(true);
        resident_quietly(function () use (&$m, &$what): void {
            $what = harrow_step($m);
        });
        $took[] = (hrtime(true) - $at) / 1e6;
        $what = $what === '' ? 'nothing left' : $what ?? 'broke off';
        $did[$what] = ($did[$what] ?? 0) + 1;
    }
    sort($took);
    printf("A step: middle %.1f ms, one in a hundred over %.1f, worst %.1f, of %d, with %s due (%s)\n", $took[intdiv($n, 2)], $took[(int)($n * 0.99)], end($took), $n, number_format($all), implode(', ', array_map(fn (string $w, int $c): string => "{$c} {$w}", array_keys($did), $did)));
}
