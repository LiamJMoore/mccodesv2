<?php
/**
 * LMCodes: those who want Old Man Harrow gone (engine/mods/NationRising.php): that a movement grows, wins or runs out by itself, that everything he does to it has its price on its day and once, that two clicks are one,
 * that the public never reads what only his room knows, and that no player is a dollar or a minute the worse for any of it.
 * tests/v4/nation_rising.py runs this against a fresh game:  php tests/v4/nation_rising_engine.php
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
if (($argv[1] ?? '') === 'pull') {                       // one of several hands on the same lever
    echo json_encode(nation_pull($argv[2], json_decode($argv[3], true), 1));
    exit(0);
}
if (($argv[1] ?? '') === 'say') {
    echo json_encode(nation_says($argv[2], json_decode($argv[3], true), (int)$argv[4]));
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
/** The same thing, $n times at once: what each of them was told. */
$hands = function (int $n, string ...$args): array {
    for ($i = 0; $i < $n; $i++) {
        $h[$i] = proc_open([PHP_BINARY, __FILE__, ...$args], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes[$i]);
    }
    for ($i = 0; $i < $n; $i++) {
        $said[] = json_decode((string)stream_get_contents($pipes[$i][1]), true);
        proc_close($h[$i]);
    }
    nation_fresh();
    return $said;
};
$errors = tempnam(sys_get_temp_dir(), 'nr');
ini_set('error_log', $errors);
const LOOK = MCC_RISING_LOOK;

echo "# fourteen cities of our own\n";
$db->exec("UPDATE `settings` SET `conf_value` = '700' WHERE `conf_name` = 'resident_target'");
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
$set['resident_paused'] = '0';
resident_move_in(700);
$cities = array_keys(hall_state());
sort($cities);
$ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
$tempers = ['cold', 'kind', 'hot', 'sly', 'proud', 'nervy'];
$trades = ['books', 'butcher', 'boxer', 'press', 'cab', 'tailor', 'docks', 'watch'];
$db->exec('DELETE FROM `v4_resident_means`');
foreach ($ids as $i => $id) {                            // fifty in every city, of every kind, with a little put by
    $db->exec('UPDATE `v4_residents` SET `home` = ?, `temper` = ?, `trade` = ?, `rival` = 0 WHERE `userid` = ?', [$cities[$i % 14], $tempers[$i % 6], $trades[intdiv($i, 3) % 8], $id]);
    $db->insert('v4_resident_means', ['userid' => $id, 'saved' => 100000 + 50 * $i, 'worth' => 100000 + 50 * $i, 'at' => time(), 'next' => time() + 9 * 86400]);
}
$theirs = '`userid` IN (SELECT `userid` FROM `v4_residents`)';
$db->exec("UPDATE `users` SET `level` = 40, `money` = 40000, `jail` = 0, `hospital` = 0, `gang` = 0 WHERE `user_level` = 0 AND {$theirs}");
$db->exec('UPDATE `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` SET `u`.`location` = `r`.`home` WHERE `u`.`user_level` = 0');
foreach (['v4_resident_bonds', 'v4_harrow_payers', 'v4_harrow_orders', 'v4_harrow_plots', 'v4_hall_terms', 'v4_nation_wars', 'v4_nation_laws'] as $t) {
    $db->value('SELECT 1 FROM `information_schema`.`tables` WHERE `table_schema` = DATABASE() AND `table_name` = ?', [$t]) !== null && $db->exec("DELETE FROM `{$t}`");
}
$db->exec("INSERT INTO `v4_harrow_payers` (`kind`, `id`, `city`, `loyal`, `at`, `next`) SELECT 'man', `userid`, `home`, 60, ?, ? FROM `v4_residents`", [time(), time() + 86400]);
$don = [];
foreach ([[$cities[0], $ids[0]], [$cities[1], $ids[1]], [$cities[2], $ids[2]], [$cities[13], 2]] as [$city, $who]) {       // three residents and a player in office
    $db->run('INSERT INTO `v4_hall_terms` (`city`, `week`, `userid`, `promise`, `policy`, `party`) VALUES (?, ?, ?, ?, ?, ?)', [$city, turf_week(), $who, 'wage', 'wage', 'rate']);
    $don[$city] = $who;
}
foreach ($cities as $city) {
    $db->run('INSERT INTO `v4_hall_fund` (`city`, `balance`) VALUES (?, 300000) ON DUPLICATE KEY UPDATE `balance` = 300000', [$city]);
}
nation_fresh();
$base = time();
$him = function (int $rate, int $heat, int $vault = 50000000) use ($db): void {
    $db->exec('UPDATE `v4_harrow` SET `rate` = ?, `rate_was` = ?, `rate_at` = 0, `heat` = ?, `heat_at` = ?, `strike` = 0, `cap` = 0, `cap_until` = 0, `vault` = ?, `taken` = ?, `spent` = 0, `lost` = 0, `day` = 0, `day_spent` = 0, `since` = ? WHERE `id` = 1', [$rate, $rate, $heat, time(), $vault, $vault, time()]);
    harrow(true);
};
$clean = function () use ($db, $ids): void {
    foreach (['v4_nation_rising', 'v4_nation_memory', 'v4_nation_pamphlets', 'v4_nation_log', 'v4_harrow_log', 'v4_nation_city', 'v4_harrow_plots', 'v4_harrow_orders'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    $db->exec('UPDATE `users` SET `jail` = 0 WHERE `user_level` = 0');
    $db->exec("UPDATE `v4_harrow_payers` SET `favour` = 0, `loyal` = 60, `state` = 'pays'");
    harrow_plot(true);
    nation_fresh();
};
/** One step at that time, as the clock would. When it wants the next. */
$step = function (int $now) use ($db): int {
    nation_fresh();
    $next = rising_step($now);
    nation_fresh();
    return $next;
};
/** Look after look until something is so, or $n looks are over. The time it is then. The heat stands still. */
$until = function (int $now, callable $so, int $n = 200) use ($step, $db): int {
    for ($i = 0; $i < $n && !$so(); $i++) {
        $now += LOOK;
        for ($k = 0; $k < 6 && $step($now) <= $now + 60; $k++) {
        }
    }
    return $now;
};
$row = fn (): ?array => nation_rising();
/** The one that is on, with something about it as we want it. */
$make = function (callable $do) use ($db): array {
    nation_fresh();
    $p = nation_rising();
    $do($p);
    rising_keep($p);
    nation_fresh();
    return nation_rising();
};
$pull = function (string $key, array $args = []): array {
    $r = nation_pull($key, $args, 1);
    nation_fresh();
    return $r;
};
$players = fn (): array => ['users' => $db->all('SELECT * FROM `users` WHERE `user_level` <> 0 ORDER BY `userid`'), 'bags' => $db->all('SELECT * FROM `inventory` WHERE `inv_userid` IN (SELECT `userid` FROM `users` WHERE `user_level` <> 0) ORDER BY `inv_id`'), 'firms' => $db->all('SELECT * FROM `v4_firms` WHERE `npc` = 0 ORDER BY `id`'),
    'term' => $db->all('SELECT * FROM `v4_hall_terms` WHERE `userid` = 2'), 'fund' => $one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = ?', [$cities[13]]), 'anger' => nation_cities()[$cities[13]]['anger'], 'ledger' => $one('SELECT COUNT(*) FROM `v3_ledger` WHERE `userid` IN (SELECT `userid` FROM `users` WHERE `user_level` <> 0)')];
$adds = function (): bool {
    $h = harrow(true);
    return $h['vault'] === $h['taken'] - $h['spent'] - $h['lost'] && $h['vault'] >= 0;
};
$money = fn (): int => $one('SELECT SUM(`balance` + `spent`) FROM `v4_hall_fund`') + harrow(true)['vault'];
$before = $players();
check(count($ids) >= 690 && nation_player($cities[13]) && nation_don($cities[0]) !== null, 'residents in every city, three Dons of theirs and one who is a player', count($ids));

echo "\n# whether one begins\n";
$clean();
$him(10, 80);
$now = $until($base, fn (): bool => $row() !== null, 60);
check($row() === null, 'nobody gets up over what everybody is used to');
$db->exec('UPDATE `v4_harrow` SET `since` = ?', [$base - 90 * 86400]);
$now = $until($base, fn (): bool => $row() !== null, 60);
check($row() !== null && $row()['strength'] < 25, 'but after a long time there is always the principle of the thing', $row());
$clean();
$him(20, 580);
$now = $until($base, fn (): bool => $row() !== null, 60);
$p = $row();
$led = rising_in($p ?? ['st' => ['in' => []]]);
check($p !== null && $p['grief'] === 'rate' && $p['stage'] === 'whispers' && str_contains($p['line'], '20 in the hundred'), 'when he asks for a lot it is not long until somebody finds a teapot', $p);
check(count($led) >= 3 && count($led) <= 5 && count(rising_free(array_column($led, 'id'))) === count($led) && count(array_unique(array_column($led, 'role'))) === count($led), 'it has three to five leaders, each with a part of their own, and none of them is somebody a player counts on', $led);
check(count($p['st']['ch']) === 2 && !isset($p['st']['ch'][$cities[13]]) && count(array_filter($p['st']['asks'], fn (array $a): bool => $a['met'] === 0)) >= 2, 'chapters in two cities, not where a player is Don, and two demands or three', $p['st']);
check($one("SELECT COUNT(*) FROM `v4_nation_log` WHERE `kind` = 'rising'") === 2 && $one("SELECT COUNT(*) FROM `v4_harrow_log` WHERE `kind` = 'rising'") === 1, 'anybody can read that it has begun, and he has a line in his own book');
$r = $pull('rising_stir', ['a' => $cities[3], 'arg' => 'police']);
check(!$r['ok'], 'only one at a time', $r);
$db->exec("UPDATE `v4_nation_rising` SET `slot` = NULL, `ended` = ?", [$now]);
$n = $one('SELECT COUNT(*) FROM `v4_nation_rising`');
$later = $until($now, fn (): bool => $one('SELECT COUNT(*) FROM `v4_nation_rising`') > $n, 90);
check($later - $now >= MCC_RISING_REST[0] * 86400 && $row() !== null, 'and a week of rest between two', ($later - $now) / 86400);

echo "\n# by itself, to the end\n";
$clean();
$him(20, 580);
$fund = $money();
$now = $until($base, fn (): bool => $row() !== null, 60);
$seen = [];
$most = 0;
$heat = [];
$start = $now;
for ($i = 0; $i < 220 && ($p = $row()) !== null; $i++) {
    $seen[$p['stage']] ??= $i;
    $most = max($most, max(array_column($p['st']['ch'], 'n')));
    $was = harrow(true)['heat'];
    $now += LOOK;
    $t = microtime(true);
    $step($now);
    $took[] = (microtime(true) - $t) * 1000;
    $heat[] = harrow(true)['heat'] - $was;
    $db->exec('UPDATE `v4_harrow` SET `heat` = 580');
}
sort($took);
check(array_keys($seen) === array_keys(MCC_RISING_STAGES), 'whispers, pamphlets, marches, and a week of empty chairs', $seen);
$x = rising_unpack($db->row('SELECT * FROM `v4_nation_rising` ORDER BY `id` DESC LIMIT 1'));
check($x['how'] === 'won' && $now - $start <= MCC_RISING_DAYS * 86400 && $most <= 100, 'nobody did anything, and it has won', [$x['how'], ($now - $start) / 86400]);
$h = harrow(true);
check($h['cap_until'] === $now + MCC_RISING_CAP[0] * 86400 && $h['rate'] === 20 && $h['cap'] >= 7 && $h['cap'] <= 17 && harrow_rate($now) === $h['cap'], 'he is held to less for four days, and after that it is as it was', $h);
check($x['took'] > 0 && $x['took'] <= 2500000 && $h['lost'] === $x['took'] && $adds() && $money() === $fund, 'a twentieth of the vault has gone into the funds of the cities, to the dollar', [$x['took'], $money() - $fund]);
check(max($heat) <= 40 && min($heat) >= -100, 'no look did more to the heat than one order of his would', [min($heat), max($heat)]);
check($took[(int)(count($took) * 0.9)] < 40, 'and nine looks in ten are over in no time', $took[(int)(count($took) * 0.9)]);
check($one("SELECT COUNT(*) FROM `v4_nation_memory` WHERE `what` = 'won' AND `open` > 0") === 1, 'it is remembered');
$bad = array_filter(array_column($db->all('SELECT `line` FROM `v4_nation_log`'), 'line'), fn (string $l): bool => str_contains($l, '{') || str_contains($l, 'rising_') || strlen($l) > 200 || preg_match('/\bstaff\b|administrator|player|\$/i', $l) === 1);
check($bad === [], 'and every line of it can be printed', $bad);
check($players() === $before, 'no player is a dollar the worse, nor a city with a player in the office');

echo "\n# it blows over\n";
$clean();
$him(20, 580);
$now = $until($base, fn (): bool => $row() !== null, 60);
$him(3, 24);
$start = $now;
$now = $until($now, fn (): bool => $row() === null, 200);
$x = $db->row('SELECT `how`, `took` FROM `v4_nation_rising` ORDER BY `id` DESC LIMIT 1');
check($row() === null && in_array($x['how'], ['faded', 'met'], true) && (int)$x['took'] === 0 && $now - $start < 10 * 86400, 'when he asks for next to nothing it is over in some days, and costs him nothing', [$x, ($now - $start) / 86400]);
$clean();
$him(20, 580);
$now = $until($base, fn (): bool => $row() !== null, 60);
$p = $row();
$late = $now + 9 * 86400;
$step($late);
$q = $row();
check($q !== null && $q['stage'] === 'whispers' && $q['st']['look'] === $p['st']['look'] + 1 && $q['due'] - $p['due'] === 9 * 86400 - 2 * LOOK, 'nine days in which nobody lived are one look, and are added to its time', [$q['due'] - $p['due'], $q['st']['look']]);

echo "\n# what is on besides\n";
$clean();
$him(20, 580);
$stir = fn (string $g = 'police'): array => $pull('rising_stir', ['a' => $cities[0], 'arg' => $g]);
$r = $stir();
check($r['ok'] && $row()['grief'] === 'police' && $row()['city'] === $cities[0], 'he can start one himself', $r);
$bare = array_sum(array_column(rising_why($row(), time()), 1));
$pick = harrow_plot_pick(1, 20);
$db->exec("INSERT INTO `v4_harrow_plots` (`id`, `slot`, `began`, `due`, `first`, `st`) VALUES (1, 'on', ?, ?, 3, ?)", [time(), time() + 90000, firm_pack(['kind' => 'plot', 'asks' => 12, 'in' => []])]);
harrow_plot(true);
check(array_sum(array_column(rising_why($row(), time()), 1)) === $bare + 8, 'while the rich plot, the street has the wind behind it');
$make(function (array &$p): void {
    $p['stage'] = 'marches';
    $p['stage_at'] = time() - 4 * 86400;
    foreach ($p['st']['ch'] as &$c) {
        $c['n'] = 95;
    }
});
$db->exec('UPDATE `v4_harrow` SET `strike` = ?', [time() + 5 * 86400]);
$step(time() + LOOK + 1);
check($row()['stage'] === 'marches', 'but it keeps its chairs indoors while they are on strike', $row()['stage']);
$db->exec('UPDATE `v4_harrow` SET `strike` = 0, `cap` = 9, `cap_until` = ?', [time() + 6 * 86400]);
$db->exec('DELETE FROM `v4_harrow_plots`');
harrow_plot(true);
harrow(true);
check(in_array(-15, array_column(rising_why($row(), time()), 1), true), 'and it is the weaker for his keeping his word');
$make(function (array &$p): void {
    $p['stage'] = 'chairs';
    $p['stage_at'] = time() - 9 * 86400;
    $p['st']['asks'] = [['k' => 'rate', 'met' => 0, 'since' => 0, 'arg' => '14', 'city' => 1, 'who' => ''], ['k' => 'sorry', 'met' => 0, 'since' => 0, 'arg' => '', 'city' => 1, 'who' => '']];
    foreach ($p['st']['ch'] as &$c) {
        $c['n'] = 95;
    }
});
$was = harrow(true);
$db->transaction(function (): void {
    rising_end(rising_hold(), 'won', time());
});
$h = harrow(true);
check($h['cap'] === 9 && $h['cap_until'] === $was['cap_until'] && $row() === null, 'a word he has given for less already stands as it was', [$h['cap'], $h['cap_until']]);

echo "\n# crush it\n";
$clean();
$him(20, 300);
check(!$pull('rising_stir', ['a' => $cities[13], 'arg' => 'rate'])['ok'] && !$pull('rising_stir', ['a' => $cities[0], 'arg' => 'martyr'])['ok'] && !$pull('rising_crush', [])['ok'], 'not in a player\'s city, not over nobody, and nothing can be done to what is not there');
$stir();
$p = $row();
$in = rising_in($p);
$some = array_key_first($in);
$db->insert('v4_lodgings', array_intersect_key(['resident' => $in[$some]['id'], 'userid' => 2, 'since' => time(), 'rent' => 1, 'prop' => 1, 'at' => time()], array_flip(array_column($db->all('SHOW COLUMNS FROM `v4_lodgings`'), 'Field'))));      // somebody a player counts on by now
$said = $hands(3, 'pull', 'rising_crush', json_encode(['id' => $p['id']]));
check(count(array_filter($said, fn (?array $r): bool => $r !== null && $r['ok'])) === 1, 'three clicks at once are one night', $said);
$jail = array_map('intval', array_column($db->all('SELECT `userid` FROM `users` WHERE `jail` > 0'), 'userid'));
sort($jail);
$want = array_values(array_diff(array_column($in, 'id'), [$in[$some]['id']]));
sort($want);
check($jail === $want, 'every leader is in a cell but the one a player counts on', [$jail, $want]);
$x = $db->row('SELECT `how`, `ended` FROM `v4_nation_rising` WHERE `id` = ?', [$p['id']]);
check($row() === null && $x['how'] === 'crushed' && harrow(true)['heat'] === 300 + MCC_RISING_HEAT['crush'], 'it is over at once, and the heat is up by as much as a scandal', harrow()['heat']);
$m = $db->all("SELECT * FROM `v4_nation_memory` WHERE `what` = 'jailed' AND `due` > 0");
check(count($m) === 1 && (int)$m[0]['due'] >= time() + 4 * 86400 - 60 && (int)$m[0]['due'] <= time() + 9 * 86400 && $one("SELECT COUNT(*) FROM `v4_nation_memory` WHERE `what` = 'jailed'") === count($want), 'everybody who went is remembered, and one of them has a day', $m);
$db->exec('DELETE FROM `v4_lodgings`');
$db->exec('UPDATE `users` SET `jail` = 0 WHERE `user_level` = 0');
$now = $until(time(), fn (): bool => $row() !== null, 90);
$q = $row();
check($q !== null && $q['grief'] === 'martyr' && $now >= (int)$m[0]['due'] && $now <= (int)$m[0]['due'] + LOOK + 600 && (str_contains($q['line'], $m[0]['name'])), 'and on that day there is a new one, that remembers the name', [$q['line'] ?? null, $m[0]['name']]);
check($q['strength'] > $p['strength'] && count($q['st']['in']) > MCC_RISING_HEADS[0] && count($q['st']['asks']) === 3 && in_array((int)$m[0]['who'], array_column($q['st']['in'], 'id'), true), 'it starts stronger, has more leaders and asks for more, and the one they took is among them', [$p['strength'], $q['strength'], $q['st']['asks']]);
check($q['st']['old'] === 5 * min(4, count($want) + 1), 'what was done is what it is larger by', $q['st']['old']);

echo "\n# arrest one of them\n";
$clean();
$him(20, 300);
$stir();
$p = $row();
$seat = array_key_first($p['st']['in']);
$ref = ['id' => rising_ref($p['id'], $seat)];
check(!$pull('rising_cell', $ref)['ok'], 'nobody can be fetched whose name nobody has');
$r = $pull('rising_ears', ['id' => $p['id']]);
check($r['ok'] && !$pull('rising_ears', ['id' => $p['id']])['ok'] && count(array_filter($row()['st']['in'], fn (array $l): bool => $l['known'] === 1)) === count($p['st']['in']), 'his ears have the names', $r);
$who = $p['st']['in'][$seat];
$r = $pull('rising_cell', $ref);
$q = $row();
check($r['ok'] && $q['st']['in'][$seat]['out'] === 'cell' && $one('SELECT `jail` FROM `users` WHERE `userid` = ?', [$who['id']]) >= MCC_RISING_CELL[0] && harrow(true)['heat'] === 320, 'one of them goes to a cell, and it is quieter and hotter', $r);
check(!$pull('rising_cell', $ref)['ok'] && !$pull('rising_cell', ['id' => 999999 * 1000 + 1])['ok'], 'and not twice');
$i = array_key_last($q['st']['asks']);
check($q['st']['asks'][$i]['k'] === 'free' && $q['st']['asks'][$i]['who'] === $who['name'], 'now they want them back');
$r = $pull('rising_give', ['id' => rising_ref($p['id'], $i)]);
check($r['ok'] && $one('SELECT `jail` FROM `users` WHERE `userid` = ?', [$who['id']]) === 0 && $row()['st']['in'][$seat]['out'] === '', 'and get them', $r);
$db->exec("UPDATE `v4_nation_memory` SET `due` = 0 WHERE `what` <> 'jailed'");
$due = $one("SELECT `due` FROM `v4_nation_memory` WHERE `what` = 'jailed'");
$was = $row();
$db->exec('UPDATE `v4_nation_rising` SET `next` = ?', [$due + 9000]);
$step($due);
check(array_sum(array_column($row()['st']['ch'], 'n')) > array_sum(array_column($was['st']['ch'], 'n')) && in_array("They have not forgotten {$who['name']}", array_column($row()['st']['marks'], 0), true), 'some days later there is a song, and every chapter is the stronger for it');
$log = $one('SELECT COUNT(*) FROM `v4_nation_log`');
$step($due + 1);
check($one('SELECT COUNT(*) FROM `v4_nation_log`') === $log, 'which is sung once');

echo "\n# buy it\n";
$clean();
$him(20, 300);
$stir();
$pull('rising_ears', []);
$p = $row();
$seat = array_key_first($p['st']['in']);
$who = $p['st']['in'][$seat];
$purse = $one('SELECT `saved` FROM `v4_resident_means` WHERE `userid` = ?', [$who['id']]);
$plan = $GLOBALS['mcc_nation_levers']['rising_pay']['plan'](nation_args(['id' => rising_ref($p['id'], $seat)]));
$said = $hands(3, 'pull', 'rising_pay', json_encode(['id' => rising_ref($p['id'], $seat)]));
$m = $db->row("SELECT * FROM `v4_nation_memory` WHERE `what` = 'bought'");
check(count(array_filter($said, fn (?array $r): bool => $r !== null && $r['ok'])) === 1 && $m !== null && harrow(true)['spent'] === (int)$m['money'] && $adds(), 'three clicks at once are one envelope, and it is out of the vault', $said);
$has = $one('SELECT `saved` FROM `v4_resident_means` WHERE `userid` = ?', [$who['id']]);
check(abs($has - $purse - (int)$m['money']) < 20000, 'and in what they have put by', [$has, $purse, $m['money']]);
check(str_contains(implode(' ', $plan), "{$m['odds']} in a hundred"), 'the odds he was told are the odds there are', [$plan, $m['odds']]);
$public = json_encode([nation_cards(false, 'cards', 'rising'), $db->all('SELECT `line` FROM `v4_nation_log`'), rising_memory(40)]);
check(!str_contains($public, 'paid') && !str_contains($public, 'envelope') && str_contains(json_encode(nation_cards(true, 'cards', 'rising')), 'paid'), 'nobody can read it anywhere but in his room', $public);
$yes = $no = 0;
foreach (['yes' => 100, 'no' => 0] as $as => $odds) {                  // both ways it can go
    $db->exec("UPDATE `v4_nation_memory` SET `due` = 0 WHERE `what` <> 'bought'");
    $db->exec("UPDATE `v4_nation_memory` SET `odds` = ?, `due` = ?, `open` = 0 WHERE `what` = 'bought'", [$odds, time() + 3 * 86400]);
    $db->exec('UPDATE `v4_harrow` SET `heat` = 300');
    $make(function (array &$p) use ($seat, $who): void {
        $p['next'] = time() + 9 * 86400;
        $p['st']['in'][$seat] = ['out' => '', 'sold' => 1, 'known' => 1] + $who;
    });
    $step(time() + 3 * 86400);
    $l = $row()['st']['in'][$seat];
    $public = json_encode(nation_cards(false, 'cards', 'rising'));
    $as === 'yes' ? check($l['out'] === 'thrown' && harrow(true)['heat'] === 325 && str_contains(json_encode(rising_memory(40)), $who['name']), 'when it comes out they are thrown out, the heat goes up, and everybody may read whose money it was', [$l, harrow()['heat']])
        : check($l['out'] === '' && harrow(true)['heat'] === 300 && !str_contains($public, 'paid') && rising_memory(40) === [], 'and when it does not, nothing is said', [$l, harrow()['heat'], rising_memory(40)]);
}
$r = $pull('rising_buy', []);
check($r['ok'] && $row() === null && $db->value('SELECT `how` FROM `v4_nation_rising` ORDER BY `id` DESC LIMIT 1') === 'split', 'when more of them have been paid than have not, it falls out with itself', $r);
check($adds() && harrow(true)['day_spent'] * 100 <= 50000000 * MCC_HARROW_DAY, 'and never more goes out than on any other day', harrow()['day_spent']);

echo "\n# give in\n";
$clean();
$him(20, 300);
$fund = $money();
$stir('rate');
$rate = ['k' => 'rate', 'met' => 0, 'since' => 0, 'arg' => '9', 'city' => $cities[0], 'who' => ''];
$p = $make(function (array &$p) use ($cities, $rate): void {
    $p['st']['asks'] = [$rate, ['k' => 'work', 'arg' => 'lamps'] + $rate, ['k' => 'sorry', 'arg' => ''] + $rate, ['k' => 'inquiry', 'arg' => ''] + $rate];
});
$said = $hands(3, 'pull', 'rising_give', json_encode(['id' => rising_ref($p['id'], 0)]));
$h = harrow(true);
check(count(array_filter($said, fn (?array $r): bool => $r !== null && $r['ok'])) === 1 && $h['rate'] === 9 && $h['cap'] === 9 && $h['cap_until'] >= time() + 7 * 86400 - 60 && harrow_set_rate(12, 1) !== null, 'the rate comes down, and he is held to it for a week', [$said, $h]);
$spent = $one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = ?', [$cities[0]]);
$r = $pull('rising_give', ['id' => rising_ref($p['id'], 1)]);
check($r['ok'] && in_array('lamps', hall_state(true)[$cities[0]]['works'], true) && $one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = ?', [$cities[0]]) === $spent && harrow(true)['spent'] === MCC_HALL_WORKS['lamps']['cost'] && $money() === $fund, 'a public work is paid from the vault, signed for by the Don, and costs the city nothing', [$r, $money() - $fund]);
$r = $pull('rising_give', ['id' => rising_ref($p['id'], 2)]);
check($r['ok'] && $row() !== null && $pull('rising_give', ['id' => rising_ref($p['id'], 2)])['ok'] === false, 'an apology is given once', $r);
$r = $pull('rising_give', ['id' => rising_ref($p['id'], 3)]);
check($r['ok'] && $row() === null && $db->value('SELECT `how` FROM `v4_nation_rising` WHERE `id` = ?', [$p['id']]) === 'met', 'and when they have all of it they go home', $r);
$loyal = $one("SELECT `loyal` FROM `v4_harrow_payers` WHERE `kind` = 'man' AND `id` = ?", [$don[$cities[0]]]);
$end = time();
$other = $one("SELECT `loyal` FROM `v4_harrow_payers` WHERE `kind` = 'man' AND `id` = ?", [$ids[100]]);
for ($i = 0; $i < 12; $i++) {
    $step($end + 8 * 86400);
}
check($one("SELECT `loyal` FROM `v4_harrow_payers` WHERE `kind` = 'man' AND `id` = ?", [$don[$cities[0]]]) === $loyal - 8 && $one("SELECT `loyal` FROM `v4_harrow_payers` WHERE `kind` = 'man' AND `id` = ?", [$ids[100]]) === $other, 'a week later every Don has seen that asking works, twice for each thing', [$loyal]);
$him(20, 580);
$db->exec("DELETE FROM `v4_nation_rising` WHERE `id` > ?", [$p['id']]);
nation_fresh();
$now = $until($end, fn (): bool => $row() !== null, 60);
check($row() !== null && $now - $end >= MCC_RISING_REST[1] * 86400 && $now - $end < MCC_RISING_REST[0] * 86400 && count($row()['st']['asks']) === 3 && $row()['st']['gave'] === 4, 'the next one comes sooner, and asks for more', [($now - $end) / 86400, $row()['st']['asks'] ?? null]);

if (function_exists('nation_laws_keep')) {
    echo "\n# a law\n";
    $clean();
    $him(20, 300);
    $law = $db->insert('v4_nation_laws', ['kind' => 'make', 'law' => 'order', 'state' => 1, 'city' => $cities[0], 'who' => $don[$cities[0]], 'name' => 'Somebody', 'week' => turf_week(), 'at' => time(), 'began' => time(), 'until' => time() + 9 * 86400]);
    nation_laws_keep(time());
    nation_fresh();
    check(rising_griefs(time())[0][0] === 'law' && rising_law()['key'] === 'order', 'a law about corners is something to be angry about');
    $id = rising_found('law', $cities[0], time());
    nation_fresh();
    $a = $row()['st']['asks'][0];
    $r = $pull('rising_give', ['id' => rising_ref($id, 0)]);
    check($a['k'] === 'law' && $r['ok'] && nation_law('order') === null && $row()['st']['asks'][0]['met'] === 1, 'they want it gone, and it can be had', [$a, $r]);
    $db->exec("UPDATE `v4_nation_laws` SET `state` = 1, `ended` = 0, `player` = 1 WHERE `id` = ?", [$law]);
    nation_laws_keep(time());
    nation_fresh();
    check(rising_law() === null, 'and nobody asks for one that a player put up');
    $db->exec('DELETE FROM `v4_nation_laws`');
    nation_laws_keep(time());
}

echo "\n# what comes true by itself\n";
$clean();
$him(20, 300);
$stir('rate');
$make(function (array &$p) use ($rate): void {
    $p['st']['asks'] = [$rate, ['k' => 'sorry', 'arg' => ''] + $rate];
});
harrow_set_rate(9, 1);
$t = $row()['next'];
$step($t);
check($row()['st']['asks'][0]['met'] === 0 && $row()['st']['asks'][0]['since'] === $t, 'when he comes down without a word they wait a day');
$t = $until($t, fn (): bool => $row() === null || $row()['st']['asks'][0]['met'] === 1, 12);
check($row() !== null && $row()['st']['asks'][0]['met'] === 1, 'and then believe it');

echo "\n# stall, and listen\n";
$clean();
$him(20, 300);
$stir();
$sum = array_sum(array_column(rising_why($row(), time()), 1));
$r = $pull('rising_stall', []);
check($r['ok'] && array_sum(array_column(rising_why($row(), time()), 1)) === $sum - 18 && !$pull('rising_stall', [])['ok'], 'a promise is worth eighteen points, once', $r);
check(!str_contains(json_encode(nation_cards(false, 'cards', 'rising')), 'nothing') && rising_memory(40) === [], 'and nobody knows yet what the report will say');
$due = $one("SELECT `due` FROM `v4_nation_memory` WHERE `what` = 'stalled'");
$make(function (array &$p) use ($due): void {
    $p['next'] = $due + 9000;
});
$step($due);
check(in_array(15, array_column($row()['st']['marks'], 1), true) && harrow(true)['heat'] === 310 && count(rising_memory(40)) === 1, 'then it comes, and says nothing, and that is remembered', harrow()['heat']);
$db->exec("DELETE FROM `v4_nation_memory`");
$pull('rising_ears', []);
$db->exec("UPDATE `v4_nation_memory` SET `odds` = 100 WHERE `what` = 'ears'");
$due = $one("SELECT `due` FROM `v4_nation_memory` WHERE `what` = 'ears'");
$make(function (array &$p) use ($due): void {
    $p['next'] = $due + 9000;
});
$step($due);
check(harrow(true)['heat'] === 318 && in_array(8, array_column($row()['st']['marks'], 1), true), 'and now and then they find the man at the wall');

echo "\n# who may lead\n";
$clean();
$him(20, 300);
$stir();
$p = $row();
$seat = array_key_first($p['st']['in']);
$gone = $p['st']['in'][$seat]['id'];
$db->insert('v3_bounties', ['target' => $gone, 'placer' => 3, 'amount' => 1000, 'placed' => time(), 'ends' => time() + 9 * 86400]);
$t = $until($p['next'] - LOOK, fn (): bool => false, 2);
check(!in_array($gone, array_column($row()['st']['in'], 'id'), true) && count(rising_in($row())) >= 3, 'somebody a player has come to count on is out of it at the next look, and somebody else has the chair', $row()['st']['in']);
$db->exec('DELETE FROM `v3_bounties`');
$db->exec('UPDATE `v4_hall_terms` SET `userid` = 3 WHERE `city` = ?', [$cities[0]]);
$t = $until($t, fn (): bool => false, 1);
check($row() === null || (!isset($row()['st']['ch'][$cities[0]]) && !in_array($cities[0], array_column($row()['st']['in'], 'city'), true)), 'and nobody meets any more in a city whose Don is a player now', $row()['st']['ch'] ?? null);
$db->exec('UPDATE `v4_hall_terms` SET `userid` = ? WHERE `city` = ?', [$don[$cities[0]], $cities[0]]);

echo "\n# what a player can say\n";
$clean();
$him(20, 300);
$stir();
$id = $row()['id'];
$mine = $players();
$said = $hands(3, 'say', 'rising_sign', json_encode(['id' => $id]), '2');
check(count(array_filter($said, fn (?array $r): bool => $r !== null && $r['ok'])) === 1 && $row()['signs'] === 1, 'one pamphlet each, however often they ask', $said);
check(!nation_says('rising_home', ['id' => $id], 2)['ok'] && nation_says('rising_home', ['id' => $id], 3)['ok'], 'and one word each', $row()['homes']);
nation_fresh();
$db->exec('UPDATE `v4_nation_rising` SET `signs` = 4000');
nation_fresh();
$w = array_values(array_filter(rising_why($row(), time()), fn (array $w): bool => str_contains($w[0], 'pamphlets')));
check(($w[0][1] ?? 0) === MCC_RISING_WORD, 'four thousand of them are three points', $w);
check($players() === $mine, 'it costs them nothing, and gives them nothing');

echo "\n# the cards\n";
$make(function (array &$p): void {
    $p['stage'] = 'marches';
    foreach ($p['st']['in'] as &$l) {
        $l['open'] = 1;
    }
});
$shape = array_keys(nation_card([]));
$cards = nation_cards(true, 'cards', 'rising');
$open = nation_cards(false, 'cards', 'rising');
$pastly = nation_cards(true, 'past', 'rising');
$ok = fn (array $all): bool => !array_filter($all, fn (array $c): bool => array_diff(array_keys($c), $shape) !== [] || $c['at'] !== 'rising' || $c['title'] === '');
check(count($cards) >= 3 && $ok($cards) && $ok($open) && $ok($pastly), 'they have the shape the page wants', $cards);
check(!array_filter($open, fn (array $c): bool => $c['levers'] !== []) && $open[0]['says'] !== [] && !str_contains(json_encode($open), 'What comes next'), 'the public ones have no levers on them');
$missing = [];
foreach ($cards as $c) {
    foreach ($c['levers'] as [$key, $args]) {
        isset($GLOBALS['mcc_nation_levers'][$key]) && (nation_bar($key, $args) !== null || array_filter(isset($GLOBALS['mcc_nation_levers'][$key]['plan']) ? $GLOBALS['mcc_nation_levers'][$key]['plan'](nation_args($args)) : ['x'], fn (mixed $l): bool => is_string($l) && $l !== '')) || $missing[] = $key;
    }
}
check($missing === [], 'and every button does something, or says why not', $missing);
$trade = nation_kept('x', fn (): array => array_map(fn (int $c): array => rising_trade($c), array_combine($cities, $cities)));
check(min(array_map(fn (array $w): int => $w[0][1] ?? 0, $trade)) >= -12 && $trade[$cities[13]] === [], 'the shops feel it a little, and not in a player\'s city', $trade);
$log = $db->all('SELECT `kind` FROM `v4_nation_log`');
nation_step(time() + 40 * 86400);
check($one("SELECT COUNT(*) FROM `v4_nation_clock` WHERE `part` = 'rising'") <= 1, 'it hangs on the one clock there is');
$clean();
$wrote = (string)file_get_contents($errors);
check(trim($wrote) === '', 'and nothing was written to the error log', substr($wrote, 0, 600));
unlink($errors);
echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
