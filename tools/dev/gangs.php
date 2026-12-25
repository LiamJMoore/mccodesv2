<?php
/**
 * LMCodes: who ends up running the gangs? Plays the residents' part in gangs, and nothing else, for as many days as asked, about half a minute a day.
 *
 *   php tools/dev/gangs.php --days=60        prints a line for each day, and the biggest gangs at the end
 *   php tools/dev/gangs.php --days=1 --time  the same, writing to the disk as often as the game does, for what a round and a turn really cost
 *
 * FOR A DEVELOPMENT GAME ONLY: it moves clocks and money in the game in config.php. Every turn about gangs, every round of theirs and every fight in a war is the
 * game's own code. What is made up is the rest of their lives: a day brings each of them a third of what they can carry, their wounds heal, and nobody goes up a level.
 * It can be run again and goes on from where the city is.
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
$o = getopt('', ['days::', 'time']);
$days = max(1, (int)($o['days'] ?? 60));
$fast = !isset($o['time']);
const STEPS = 8;                           // a day is eight of these
const TURNS = 0.9;                         // turns about gangs, for each of them, a day: an estimate, from five or six turns a day and two chances in eleven or so
const HITS = 1.2;                          // fights a day for each member of a gang at war
$step = intdiv(86400, STEPS);
$spent = ['round' => [], 'turn' => []];
$clock = function (string $of, callable $do) use (&$spent): mixed {
    $at = hrtime(true);
    try {
        return resident_quietly($do);
    } finally {
        $spent[$of][] = (hrtime(true) - $at) / 1e6;
    }
};
$back = fn (string $c): string => "`{$c}` = IF(`{$c}` > 0, GREATEST(1, CAST(`{$c}` AS SIGNED) - {$step}), 0)";
$m = ['fell' => 0, 'form' => 0];
$part = function () use ($db, $back, $clock, $step, &$m): void {
    $db->exec('UPDATE `v4_resident_gangs` SET ' . implode(', ', array_map($back, ['due', 'feud', 'made', 'rent_at', 'chair_at'])));
    $db->exec('UPDATE `v4_wars` SET ' . implode(', ', array_map($back, ['started', 'ends', 'ended'])));
    $db->exec('UPDATE `v4_war_hits` SET ' . $back('at'));
    $db->exec('UPDATE `gangwars` SET ' . $back('warTIME'));
    $db->exec('UPDATE `v4_resident_club` SET ' . $back('rest') . ' WHERE `rest` > 0');
    $db->exec('UPDATE `v4_resident_charters` SET ' . $back('rest'));
    $db->exec('UPDATE `users` SET `energy` = `maxenergy`, `hp` = `maxhp`, `hospital` = 0, `jail` = 0 WHERE `user_level` = 0 AND `gang` > 0 AND (`hp` < `maxhp` OR `hospital` > 0 OR `energy` < `maxenergy` OR `jail` > 0)');
    $m['fell'] = max(0, $m['fell'] - $step);
    $m['form'] = max(0, $m['form'] - $step);
    unset($GLOBALS['mcc_resident_fighting']);
    for ($n = 0; $n < 40; $n++) {
        $clock('round', function () use (&$m): void {
            resident_gangs_round($m);
        });
        if ($db->value('SELECT 1 FROM `v4_resident_gangs` WHERE `due` <= ? LIMIT 1', [time()]) === null) {
            break;
        }
    }
    foreach ($db->all('SELECT `w`.`warDECLARER` AS `a`, `w`.`warDECLARED` AS `b` FROM `gangwars` AS `w` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `w`.`warDECLARER` INNER JOIN `v4_resident_gangs` AS `y` ON `y`.`gang` = `w`.`warDECLARED`') as $w) {
        foreach ([[$w['a'], $w['b']], [$w['b'], $w['a']]] as [$us, $them]) {
            $ours = $db->all('SELECT `userid`, `level` FROM `users` WHERE `gang` = ? AND `user_level` = 0 ORDER BY RAND() LIMIT 60', [$us]);
            foreach (array_slice($ours, 0, (int)ceil(count($ours) * HITS / STEPS)) as $u) {
                $on = $db->row('SELECT `userid`, `location` FROM `users` WHERE `gang` = ? AND `user_level` = 0 AND `hospital` = 0 AND `level` <= ? ORDER BY ABS(CAST(`level` AS SIGNED) - ?), RAND() LIMIT 1', [$them, (int)ceil($u['level'] * 1.1), (int)$u['level']]);
                if ($on !== null) {
                    $db->exec('UPDATE `users` SET `location` = ? WHERE `userid` = ?', [(int)$on['location'], (int)$u['userid']]);
                    resident_quietly(fn () => resident_as($db->row('SELECT * FROM `users` WHERE `userid` = ?', [(int)$u['userid']]), fn () => resident_fight((int)$u['userid'], (int)$on['userid'], 'leave')));
                }
            }
        }
    }
    foreach ($db->all('SELECT `r`.`userid`, `u`.`gang` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1') as $r) {
        $id = (int)$r['userid'];
        if (random_int(1, 1000) > 1000 * TURNS / STEPS || ((int)$r['gang'] === 0 && resident_club_wants($id) === '')) {
            continue;
        }
        $clock('turn', fn () => $db->transaction(function () use ($db, $id): void {
            $u = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$id]);
            resident_as($u, fn (): bool => resident_club_turn($db->row('SELECT * FROM `v4_residents` WHERE `userid` = ?', [$id]), $u));
        }));
    }
};
$from = (int)$db->value('SELECT COALESCE(MAX(`id`), 0) FROM `v4_power_log`');
echo "day  gangs  in them  biggest          middle  alone  wars  |  founded split old  merged fell broken left  |  coups votes heirs\n";
for ($day = 1; $day <= $days; $day++) {
    $db->exec('UPDATE `users` SET `daysingang` = `daysingang` + 1 WHERE `gang` > 0');
    $db->exec('UPDATE `users` SET `money` = GREATEST(`money`, LEAST(2000 + 60 * `level` * `level`, `money` + (2000 + 60 * `level` * `level`) / 3)) WHERE `user_level` = 0');
    if ($day % 7 === 0) {
        $db->exec('UPDATE `v4_resident_sway` SET `clout` = `clout` - CEIL(`clout` * ' . MCC_SWAY_FADE . ' / 100) WHERE `clout` > 0');
        $db->exec("UPDATE `v4_resident_gangs` SET `week` = ''");
    }
    for ($s = 0; $s < STEPS; $s++) {
        $fast ? $db->transaction($part) : $part();       // written to the disk eight times a day, or as often as the game does
    }
    $did = array_column($db->all("SELECT `kind`, COUNT(*) AS `n` FROM `v4_power_log` WHERE `id` > ? AND `field` = 'gang' GROUP BY `kind`", [$from]), 'n', 'kind');
    $from = (int)$db->value('SELECT COALESCE(MAX(`id`), 0) FROM `v4_power_log`');
    $sizes = array_map('intval', array_column($db->all('SELECT COUNT(*) AS `n` FROM `v4_resident_gangs` AS `x` INNER JOIN `users` AS `u` ON `u`.`gang` = `x`.`gang` GROUP BY `x`.`gang` ORDER BY `n` DESC'), 'n'));
    printf("%3d  %5d  %7d  %-15s  %6d  %5d  %4d  |  %7d %5d %3d  %6d %4d %6d %4d  |  %5d %5d %5d\n", $day, count($sizes), array_sum($sizes), implode(' ', array_slice($sizes, 0, 4)), $sizes[intdiv(count($sizes), 2)] ?? 0, count(array_filter($sizes, fn (int $n): bool => $n <= 2)), resident_wars(),
        ...array_map(fn (string $k): int => (int)($did[$k] ?? 0), ['founded', 'split', 'old', 'merged', 'fell', 'broken', 'left', 'coup', 'vote', 'heir']));
}
foreach ($spent as $of => $all) {
    sort($all);
    printf("\nA %s: middle %.1f ms, one in a hundred over %.1f, worst %.1f, of %d", $of, $all[intdiv(count($all), 2)], $all[(int)(count($all) * 0.99)], end($all), count($all));
}
echo "\n\nThe biggest now:\n";
foreach (resident_gangs_top(15) as $g) {
    printf("  %-46s %3d people, respect %4d, %-26s %-16s kitty %10s, %3d days old\n", $g['name'], $g['members'], $g['respect'], $g['president_name'], $g['city_name'], number_format($g['money']), intdiv(time() - $g['since'], 86400));
}
echo "Cities, and how many gangs have their hall there: ", implode(', ', array_map(fn (array $c): string => text_from_html($c['cityname']) . " {$c['n']}", $db->all('SELECT `c`.`cityname`, COUNT(`x`.`gang`) AS `n` FROM `cities` AS `c` LEFT JOIN `v4_resident_gangs` AS `x` ON `x`.`city` = `c`.`cityid` GROUP BY `c`.`cityid`, `c`.`cityname`, `c`.`cityminlevel` ORDER BY `c`.`cityminlevel`'))), ".\n";
