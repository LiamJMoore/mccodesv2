<?php
/**
 * LMCodes: the pipes under Blackfin Rock (engine/mods/RockPipes.php): that they make and lose nothing, that no player is touched by them, and that nobody else can turn them.
 * tests/v4/rock.py runs this against a fresh game:  php tests/v4/rock_engine.php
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
if (($argv[1] ?? '') === 'draw') {                       // one of several hands in the same cavern
    echo json_encode(rock_draw(1, (int)$argv[2], $argv[3]));
    exit(0);
}
if (($argv[1] ?? '') === 'step') {
    echo json_encode(rock_pipes_step((int)$argv[2]));
    exit(0);
}
$failed = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $failed;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : "\n      " . substr((string)json_encode($detail, JSON_PARTIAL_OUTPUT_ON_ERROR), 0, 900)) . "\n";
    $failed += $ok ? 0 : 1;
}
$one = fn (string $sql, array $p = []): int => (int)$db->value($sql, $p, 0);
$hands = function (int $n, string ...$args): array {
    for ($i = 0; $i < $n; $i++) {
        $h[$i] = proc_open([PHP_BINARY, __FILE__, ...$args], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes[$i]);
    }
    for ($i = 0; $i < $n; $i++) {
        $said[] = json_decode((string)stream_get_contents($pipes[$i][1]), true);
        proc_close($h[$i]);
    }
    return $said;
};

echo "# a city to drain\n";
$db->exec("UPDATE `settings` SET `conf_value` = '320' WHERE `conf_name` = 'resident_target'");
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
$set['resident_paused'] = '0';
resident_move_in(320);
$ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
$theirs = '`userid` IN (SELECT `userid` FROM `v4_residents`)';
$db->exec("UPDATE `users` SET `level` = 45, `money` = 40000, `jail` = 0, `hospital` = 0, `gang` = 0, `location` = 1 WHERE `user_level` = 0 AND {$theirs}");
$db->exec("UPDATE `v4_residents` SET `home` = 1, `rival` = 0, `temper` = 'cold'");
$db->exec('DELETE FROM `v4_resident_sway`');
$db->exec('DELETE FROM `v4_resident_means`');
$db->exec('DELETE FROM `v4_hall_terms`');
foreach (array_slice($ids, 0, 260) as $i => $id) {       // the later, the richer
    $db->insert('v4_resident_means', ['userid' => $id, 'saved' => 1000000 + 20000 * $i, 'worth' => 1000000 + 20000 * $i, 'at' => time(), 'next' => time() + 9 * 86400]);
}
$club = function (string $n, int $from, int $size) use ($db, $ids): int {
    $who = array_slice($ids, $from, $size);
    $g = $db->insert('gangs', ['gangNAME' => "The {$n} Boys (residents)", 'gangPREF' => $n[0], 'gangDESC' => '', 'gangRESPECT' => 200, 'gangPRESIDENT' => $who[0], 'gangVICEPRES' => $who[1], 'gangCAPACITY' => 20, 'gangAMENT' => '', 'gangMONEY' => 60000]);
    $db->insert('v4_gang', ['gang' => $g, 'week' => turf_week()]);
    $db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` IN (' . implode(',', $who) . ')', [$g]);
    $db->insert('v4_resident_gangs', ['gang' => $g, 'charter' => 'test' . $n, 'city' => 1, 'made' => time() - 30 * 86400, 'feud' => time() + 9 * 86400, 'size' => 6, 'members' => $size, 'near' => 45, 'due' => time() + 9 * 86400]);
    return $g;
};
[$A, $B, $C, $D] = [$club('Alder', 0, 8), $club('Birch', 8, 8), $club('Cedar', 16, 8), $club('Fir', 24, 8)];
firm_world();
$shop = function (int $i, string $kind, string $name) use ($db, $ids): int {
    $db->exec('UPDATE `users` SET `money` = 5000000 WHERE `userid` = ?', [$ids[$i]]);
    $f = firm_open($ids[$i], $kind, $name);
    $db->exec("UPDATE `v4_firms` SET `npc` = 1, `city` = 1, `till` = 0, `opened` = ?, `name` = CONCAT(`name`, ' (resident)') WHERE `id` = ?", [time() - 20 * 86400, $f['id']]);
    return (int)$f['id'];
};
[$F1, $F2, $F3] = [$shop(40, 'garage', 'Finch Garage'), $shop(41, 'laundry', 'Wren Laundry'), $shop(42, 'press', 'Robin Press')];
$post = fn (int $firm, string $kind, int $who): int => $db->insert('v4_firm_staff', ['firm' => $firm, 'userid' => $who, 'post' => array_key_first(MCC_FIRMS[$kind]['posts']), 'wage' => 500, 'since' => time() - 90000]);
$post($F1, 'garage', $ids[50]);
$db->exec('UPDATE `users` SET `level` = 40, `money` = 9000000, `location` = 1, `jail` = 0, `hospital` = 0, `gang` = 0 WHERE `user_level` <> 0');
$mine = (int)firm_open(2, 'garage', 'Honest Motors')['id'];
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 1', [$D]);                   // the Fir Boys have a player among them
$post($F2, 'laundry', 3);                                                              // and the laundry has one behind the counter

$t = time();
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = 5000000');
$db->exec("INSERT INTO `v4_harrow_payers` (`kind`, `id`, `city`, `at`, `next`, `seen`) SELECT 'gang', `gang`, 1, ?, ?, 4900000 FROM `v4_resident_gangs`", [$t, $t + 86400]);
$db->exec('DELETE FROM `v4_hall_fund`');
foreach ([1, 2, 3] as $c) {
    $db->insert('v4_hall_fund', ['city' => $c, 'balance' => 10000000]);
}
$week = turf_week();
$db->exec('DELETE FROM `v4_hall_terms`');
$db->insert('v4_hall_terms', ['city' => 2, 'week' => $week, 'userid' => 2]);           // a player is the Don of the second
$db->insert('v4_hall_terms', ['city' => 3, 'week' => $week, 'userid' => 1]);           // and he is of the third
$db->exec('UPDATE `v4_harrow` SET `vault` = 80000000, `taken` = 80000000, `spent` = 0, `lost` = 0, `cavern` = 0, `heat` = 100, `heat_at` = ? WHERE `id` = 1', [$t]);
$sum = fn (): int => $one('SELECT SUM(`saved`) FROM `v4_resident_means`') + $one('SELECT SUM(`kitty`) FROM `v4_resident_gangs`') + $one('SELECT SUM(`balance`) FROM `v4_hall_fund`') + $one('SELECT `vault` + `cavern` FROM `v4_harrow`');
$all = $sum();
$players = fn (): array => [$db->all('SELECT * FROM `users` WHERE `user_level` <> 0 ORDER BY `userid`'), $db->all('SELECT * FROM `v4_firms` ORDER BY `id`'), $db->all('SELECT `gangID`, `gangMONEY` FROM `gangs` ORDER BY `gangID`'), $one('SELECT COUNT(*) FROM `v4_power_log`'), $one('SELECT COUNT(*) FROM `v4_resident_news`'),
    $one('SELECT `kitty` FROM `v4_resident_gangs` WHERE `gang` = ?', [$D]), $one('SELECT `saved` FROM `v4_resident_means` WHERE `userid` = ?', [$ids[41]]), $one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = 2')];
$run = function (int $now): array {
    $did = [];
    while (($k = rock_pipes_step($now)) !== '' && count($did) < 100) {
        $did[] = $k;
    }
    return $did;
};

echo "\n# without the keys\n";
$db->exec('UPDATE `v4_rock_pipes` SET `open` = 3');
check($run($t) === [] && $sum() === $all && $one('SELECT `cavern` FROM `v4_harrow`') === 0, 'nothing runs while nobody lives there');
$db->exec('UPDATE `v4_rock_pipes` SET `open` = 0');
check(rock_pipes_set(1, ['people' => 3]) !== null && rock_draw(1, 1, 'pocket') !== null, 'nobody turns a tap or takes a dollar from the shore');
check(rock_take(1) === null, 'he moves in');
check($run($t) === [], 'and nothing runs until he opens something');
check(rock_pipes_set(2, ['people' => 3]) !== null && rock_pipes_set(1, ['people' => 4]) !== null && rock_pipes_set(1, ['people' => -1]) !== null && rock_pipes_set(1, ['firms' => 1]) !== null && rock_pipes_set(1, []) !== null, 'a tap turns one way, for one person');

echo "\n# a round\n";
$before = $players();
$heat = harrow(true)['heat'];
$loyal = $db->all('SELECT `kind`, `id`, `loyal`, `favour`, `state` FROM `v4_harrow_payers` ORDER BY `kind`, `id`');
$was = array_map(intval(...), array_column($db->all('SELECT `userid`, `saved` FROM `v4_resident_means`'), 'saved', 'userid'));
check(rock_pipes_set(1, ['vault' => 1, 'people' => 3, 'gangs' => 2, 'halls' => 2]) === null, 'he opens all four');
$did = $run($t);
$p = rock_pipes();
$h = harrow(true);
check(count(array_keys($did, 'people')) === 2 && array_diff(['vault', 'gangs', 'halls'], $did) === [], 'everybody is called on once: the people in two streets', $did);
check($sum() === $all, 'and not a dollar is made or lost on the way', $sum() - $all);
check($h['cavern'] === array_sum(array_column($p, 'total')) && $h['cavern'] === array_sum(array_column($p, 'today')) && $h['cavern'] > 0, 'what the pipes say is what is there', [$h['cavern'], $p]);
check($p['vault']['total'] === 2000000 && $h['vault'] === 78000000 && $h['vault'] === $h['taken'] - $h['spent'] - $h['lost'], 'a trickle from the vault is a quarter of a tenth, and its book still adds up', $h);
check($p['halls']['total'] === 400000 && $one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = 1') === 9800000 && $one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = 3') === 9800000, 'the funds of a city without a player, and of his own', $p['halls']);
$bad = [];
foreach ($db->all('SELECT `m`.`userid`, `m`.`saved`, `m`.`worth`, `u`.`level` FROM `v4_resident_means` AS `m` INNER JOIN `users` AS `u` ON `u`.`userid` = `m`.`userid`') as $m) {
    $id = (int)$m['userid'];
    $lost = $was[$id] - (int)$m['saved'];
    $lost < 0 || $lost > $was[$id] * 0.031 || ($lost > 0 && (int)$m['saved'] < harrow_floor($id, (int)$m['level'])) || (int)$m['worth'] < 0 ? $bad[] = [$id, $was[$id], $m] : null;
}
check($bad === [] && $p['people']['total'] > 1000000, 'nobody loses more than their part, or what they live on', $bad);
check($players() === $before, 'no player, company, gang with a player, or city of a player\'s is a dollar poorer, and nobody has heard a thing', array_keys(array_filter($players(), fn (mixed $v, int $k): bool => $v !== $before[$k], ARRAY_FILTER_USE_BOTH)));
check(harrow(true)['heat'] === $heat && $db->all('SELECT `kind`, `id`, `loyal`, `favour`, `state` FROM `v4_harrow_payers` ORDER BY `kind`, `id`') === $loyal, 'nobody is angry');
$k = $db->row('SELECT `x`.`kitty`, `p`.`seen` FROM `v4_resident_gangs` AS `x` INNER JOIN `v4_harrow_payers` AS `p` ON `p`.`kind` = \'gang\' AND `p`.`id` = `x`.`gang` WHERE `x`.`gang` = ?', [$A]);
check((int)$k['kitty'] === 4900000 && (int)$k['seen'] === 4800000, 'a gang is taxed tomorrow on what it was going to be', $k);

echo "\n# the clock\n";
$c = $h['cavern'];
check($run($t + 60) === [] && $run($t + MCC_ROCK_ROUND - 1) === [] && harrow(true)['cavern'] === $c, 'not again before six hours');
check(count($run($t + 9 * 86400)) === 5 && harrow(true)['cavern'] < 2 * $c + 1, 'nine days of a clock that stood still are one round');
$now = $t + 10 * 86400;
$at = harrow(true)['cavern'];
$totals = array_column(rock_pipes(), 'total');
$all2 = $sum();
$said = array_merge(...array_map(fn (int $i): array => $hands(4, 'step', (string)$now), range(1, 4)));
$run($now);
$got = harrow(true)['cavern'] - $at;
check($sum() === $all2 && $got === array_sum(array_column(rock_pipes(), 'total')) - array_sum($totals) && $got < 2 * $c, 'four clocks at once are one clock', [$got, $c, $said]);
check($one('SELECT COUNT(*) FROM `v4_resident_means` WHERE `saved` < 0') === 0 && $one('SELECT COUNT(*) FROM `v4_resident_gangs` WHERE `kitty` < 0') === 0, 'and nobody is below nothing');
check(rock_pipes_set(1, ['vault' => 3, 'people' => 0, 'gangs' => 0, 'halls' => 0]) === null && $run($now + 86400) === ['vault'] && harrow(true)['vault'] === 0, 'a flood takes the vault to the last dollar, and a tap that is shut is shut');

$now += 3 * 86400;
$db->exec("UPDATE `v4_rock_pipes` SET `open` = IF(`kind` = 'halls', 2, 0)");
$other = new mysqli($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$other->begin_transaction();
$other->query('SELECT * FROM `v4_hall_fund` WHERE `city` = 1 FOR UPDATE');
$at = harrow(true)['cavern'];
$threw = '';
$GLOBALS['mcc_db_throw'] = true;
$db->exec('SET SESSION innodb_lock_wait_timeout = 1');
try {
    rock_pipes_step($now);
} catch (Throwable $e) {
    $threw = $e->getMessage();
}
$other->rollback();
check(str_starts_with($threw, '1205') && harrow(true)['cavern'] === $at && rock_pipes_step($now + 60) === 'halls' && harrow(true)['cavern'] > $at, 'a city hall that is busy is asked again the next minute, not the next day', $threw);
$db->exec('SET SESSION innodb_lock_wait_timeout = 50');
$GLOBALS['mcc_db_throw'] = false;
$now += 3 * 86400;
$db->exec("UPDATE `v4_rock_pipes` SET `open` = IF(`kind` = 'people', 3, 0)");
rock_pipes_step($now);
check(rock_pipes()['people']['down'] > 0 && count($run($now + 86400)) === 2 && $run($now + 86460) === [], 'a round that was left half way is over, and does not take twice');
$now += 2 * 86400;

echo "\n# out of the cavern\n";
$c = harrow(true)['cavern'];
$m = $one('SELECT `money` FROM `users` WHERE `userid` = 1');
check(rock_draw(1, 0, 'pocket') !== null && rock_draw(1, -5, 'pocket') !== null && rock_draw(1, $c + 1, 'pocket') !== null && rock_draw(1, 5, 'gang') !== null && rock_draw(2, 5, 'pocket') !== null && harrow(true)['cavern'] === $c && $one('SELECT `money` FROM `users` WHERE `userid` = 1') === $m, 'no more than there is, for nobody else, and to nowhere else');
$said = $hands(5, 'draw', (string)$c, 'pocket');
check(count(array_keys($said, null, true)) === 1 && harrow(true)['cavern'] === 0 && $one('SELECT `money` FROM `users` WHERE `userid` = 1') === $m + $c, 'five hands in it at once, and one comes up full', $said);
$db->exec('UPDATE `v4_harrow` SET `cavern` = 1000000 WHERE `id` = 1');
check(rock_draw(1, 400000, 'vault') === null && ($h = harrow(true))['vault'] === 400000 && $h['cavern'] === 600000 && $h['vault'] === $h['taken'] - $h['spent'] - $h['lost'], 'and back to the vault, with the book right', $h);
$roles = $db->all('SELECT * FROM `users_roles` WHERE `userid` = 1');
$db->exec("UPDATE `v4_rock_pipes` SET `open` = 1");
$db->exec('DELETE FROM `users_roles` WHERE `userid` = 1');
check($run($now + 5 * 86400) === [], 'who is no longer an administrator has no pipes');
foreach ($roles as $r) {
    $db->insert('users_roles', $r);
}
check(rock_leave(1) === null && $run($now + 9 * 86400) === [] && harrow(true)['cavern'] === 600000 && rock_draw(1, 5, 'pocket') !== null, 'when he leaves the taps are dry, and it is all still there');
echo "\n" . ($failed === 0 ? 'all good' : "{$failed} failed") . "\n";
exit($failed === 0 ? 0 : 1);
