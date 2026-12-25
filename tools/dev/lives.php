<?php
/**
 * LMCodes: residents' lives and houses, months of them in a minute or two, and what came of it.
 *
 *   php tools/dev/lives.php --days=60 [--residents=1000]      FOR A DEVELOPMENT GAME ONLY: it moves clocks, and moves people in
 *
 * A day here is only what makes families: an evening for most, a fight for some, the houses' turns, heirs, and people hanging up their coats. It checks at the end that
 * nobody is married to somebody who is not married to them, that every tree hangs together, and that no house is over its size, and says how long each kind of step took.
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
schema_upgrade();
$set = array_column($db->all('SELECT `conf_name`, `conf_value` FROM `settings`'), 'conf_value', 'conf_name');
$o = getopt('', ['days::', 'residents::']);
$days = max(1, (int)($o['days'] ?? 30));
if (isset($o['residents'])) {
    resident_set('resident_target', (string)(int)$o['residents']);
}
$db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_clock_at'", [time() + 86400]);        // as if the host's timer ran, or a throng does not come
$db->exec('UPDATE `v4_residents` SET `due` = ? WHERE `state` = 1', [time() + 3600]);
while (resident_move_in(5000) > 0);
$took = [];
$step = function (string $what, callable $do) use (&$took): mixed {
    $GLOBALS['mcc_db_throw'] = true;                                     // here trouble is shown
    $at = hrtime(true);
    $out = $do();
    $took[$what][] = (hrtime(true) - $at) / 1e6;
    return $out;
};
$m = resident_settings()['marks'];
do {
    $was = $m['lives'] ?? 0;
    $step('enrol', function () use (&$m): void { lives_enrol($m); });
} while ($was !== ($m['lives'] ?? 0));
$row = fn (int $id): array => [$db->row('SELECT * FROM `v4_residents` WHERE `userid` = ?', [$id]), $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$id])];
for ($day = 0; $day < $days; $day++) {
    foreach (['v4_lives' => ['met', 'wed', 'gone'], 'v4_life_lines' => ['at'], 'v4_great' => ['made', 'due', 'worn', 'ended'], 'v4_great_ties' => ['began', 'at'], 'v4_resident_news' => ['at'], 'v4_resident_ties' => ['at'], 'v4_residents' => ['came']] as $table => $cols) {
        $db->exec("UPDATE `{$table}` SET " . implode(', ', array_map(fn (string $c): string => "`{$c}` = IF(`{$c}` > 86400, `{$c}` - 86400, `{$c}`)", $cols)));
    }
    $db->exec('UPDATE `users` SET `energy` = `maxenergy`, `hp` = `maxhp`, `hospital` = 0, `jail` = 0 WHERE `user_level` = 0');
    $db->exec('UPDATE `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` SET `u`.`location` = `r`.`home` WHERE `r`.`state` = 1 AND `u`.`location` <> `r`.`home` AND NOT EXISTS (SELECT 1 FROM `v3_travel` AS `t` WHERE `t`.`userid` = `u`.`userid`)');
    foreach ($db->all('SELECT `userid` FROM `v3_travel` WHERE `userid` IN (SELECT `userid` FROM `v4_residents`)') as $t) {
        $db->exec('UPDATE `v3_travel` SET `arrives` = 1 WHERE `userid` = ?', [(int)$t['userid']]);
        travel_arrive((int)$t['userid'], time());
    }
    foreach ($db->all('SELECT `userid`, `rival` FROM `v4_residents` WHERE `state` = 1') as $r) {
        $id = (int)$r['userid'];
        $n = random_int(1, 100);
        if ($n <= 60) {
            [$r, $u] = $row($id);
            $step('evening', fn () => $db->transaction(fn () => resident_as($u, fn () => life_evening($r, $u))));
        } elseif ($n <= 68 || ((int)$r['rival'] > 0 && $n <= 85)) {
            [$r, $u] = $row($id);
            (int)$r['rival'] > 0 && $step('grievance', fn () => $db->transaction(fn () => resident_as($u, fn () => great_grievance($r, $u))));
            $step('street', fn () => $db->transaction(fn () => resident_as($u, fn () => resident_street(['temper' => 'kind'] + $r, $u, []))));
        }
    }
    for ($n = 0; $n < 700; $n += 60) {
        if ($step('house', fn () => great_turn()) === 0) {
            $step('house', fn () => great_round());
        }
    }
    foreach ($db->all('SELECT `id` FROM `v4_great` WHERE `ended` = 0') as $h) {
        for ($n = 0; $n < 4; $n++) {
            $step('house', fn () => great_turn((int)$h['id']));
        }
    }
    for ($n = 0; $n < 10; $n++) {
        $m = resident_settings()['marks'];
        $m['fell'] = 0;
        $db->exec('UPDATE `v4_resident_gangs` SET `due` = 1');
        resident_gangs_round($m);
        $step('heirs', fn () => lives_heirs());
    }
    for ($n = 0; $n < 3; $n++) {
        (int)$db->value('SELECT COUNT(*) FROM `v4_great` WHERE `ended` = 0') < great_want((int)$db->value('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1')) && $step('found', fn () => great_found());
    }
    $m = [];
    $day % 4 === 0 && resident_firm_open();
    $day % 3 === 0 && $step('fall', fn () => life_fall());
    $step('retire', fn () => life_retire());
    resident_retire();
    resident_move_in(20);
    $m = ['lives' => (int)$db->value('SELECT MAX(`userid`) FROM `v4_lives`')];
    $step('enrol', function () use (&$m): void { lives_enrol($m); });
}
$bad = 0;
$one = fn (string $sql): int => (int)$db->value($sql);
$check = function (string $what, int $n) use (&$bad): void {
    $bad += $n > 0 ? 1 : 0;
    echo $n > 0 ? "FAIL  {$n} {$what}\n" : "ok    no {$what}\n";
};
$check('marriages with one person in them', $one('SELECT COUNT(*) FROM `v4_lives` AS `l` LEFT JOIN `v4_lives` AS `s` ON `s`.`userid` = `l`.`spouse` WHERE `l`.`spouse` > 0 AND (`s`.`userid` IS NULL OR `s`.`spouse` <> `l`.`userid`)'));
$check('people walking out with somebody who is not', $one('SELECT COUNT(*) FROM `v4_lives` AS `l` LEFT JOIN `v4_lives` AS `s` ON `s`.`userid` = `l`.`sweet` WHERE `l`.`sweet` > 0 AND (`s`.`userid` IS NULL OR `s`.`sweet` <> `l`.`userid`)'));
$check('marriages with somebody who has left', $one('SELECT COUNT(*) FROM `v4_lives` AS `l` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `l`.`userid` WHERE `r`.`state` <> 1 AND (`l`.`spouse` > 0 OR `l`.`sweet` > 0)'));
$check('people in a house that has closed', $one('SELECT COUNT(*) FROM `v4_lives` AS `l` LEFT JOIN `v4_great` AS `h` ON `h`.`id` = `l`.`house` AND `h`.`ended` = 0 WHERE `l`.`house` > 0 AND `h`.`id` IS NULL'));
$check('people here who left, and are still in a house', $one('SELECT COUNT(*) FROM `v4_lives` AS `l` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `l`.`userid` WHERE `l`.`house` > 0 AND `r`.`state` = 0'));
$check('names over two doors', $one('SELECT COUNT(*) FROM (SELECT `name` FROM `v4_great` WHERE `ended` = 0 GROUP BY `name` HAVING COUNT(*) > 1) AS `x`'));
$check('houses over their size', count(array_filter($db->all('SELECT COUNT(*) AS `n` FROM `v4_lives` WHERE `house` > 0 AND `gone` = 0 GROUP BY `house`'), fn (array $r): bool => (int)$r['n'] > MCC_GREAT_ROOM[1])));
$check('ties of a house that has closed', $one('SELECT COUNT(*) FROM `v4_great_ties` AS `t` WHERE NOT EXISTS (SELECT 1 FROM `v4_great` WHERE `id` = `t`.`a` AND `ended` = 0) OR NOT EXISTS (SELECT 1 FROM `v4_great` WHERE `id` = `t`.`b` AND `ended` = 0)'));
$loops = $lost = 0;
foreach ($db->all('SELECT `id` FROM `v4_great` WHERE `ended` = 0') as $h) {
    $people = great_people((int)$h['id']);
    foreach ($people as $id => $p) {
        for ($at = $id, $n = 0; isset($people[$at]) && $n <= 40; $n++) {
            $at = (int)$people[$at]['parent'];
        }
        $loops += (int)($n > 40);
        $lost += (int)($at !== 0);
    }
}
$check('people who are their own ancestor', $loops);
$check('people hung from somebody who is not in the tree', $lost);
echo "\n{$days} days, ", $one('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1'), ' residents. ', $one('SELECT COUNT(*) FROM `v4_lives` WHERE `spouse` > 0'), ' of them married, ', $one('SELECT COUNT(*) FROM `v4_lives` WHERE `sweet` > 0'), ' walking out, ', $one('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 2'), " retired.\nThe book: ";
echo implode(', ', array_map(fn (array $r): string => "{$r['kind']} {$r['n']}", $db->all("SELECT `kind`, SUM(`n`) AS `n` FROM `v4_resident_book` WHERE `kind` IN ('weddings', 'partings', 'houses', 'fights') GROUP BY `kind`"))), "\nMilliseconds:\n";
foreach ($took as $what => $all) {
    sort($all);
    printf("  %-10s %6d   middle %5.1f   one in twenty over %5.1f   worst %6.1f\n", $what, count($all), $all[intdiv(count($all), 2)], $all[(int)(count($all) * 0.95)], end($all));
}
echo "\nThe houses:\n";
$houses = great_all();
foreach ($houses as $id => $h) {
    printf("  %-12s %4d  fame %4d  %2d people  %-6s head %-28s %s\n", $h['name'], $h['standing'], $h['fame'], $h['size'], $h['known'], resident_plain((string)$h['username']), implode(', ', array_map(fn (array $t): string => "{$t['kind']} {$t['name']}" . ($t['kind'] === 'feud' ? " {$t['won']}:{$t['lost']} {$t['why']}" : ''), great_ties($id))));
}
echo "\nLately:\n";
foreach ($db->all("SELECT `n`.`text`, `u`.`username` FROM `v4_resident_news` AS `n` INNER JOIN `users` AS `u` ON `u`.`userid` = `n`.`a` WHERE `n`.`kind` IN ('house', 'wed', 'parted', 'heir', 'fell') AND `n`.`big` >= 2 ORDER BY `n`.`big` DESC, `n`.`id` DESC LIMIT 40") as $r) {
    echo '  ', $r['username'], ' ', $r['text'], ".\n";
}
exit($bad ? 1 : 0);
