<?php
/**
 * LMCodes: what Old Man Harrow tells the Dons, below the page: who may be ordered, who does it and why, what comes of a no, and that no player ever pays for any of it.
 * tests/v4/harrow_orders.py runs this against a fresh game:  php tests/v4/harrow_orders_engine.php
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
if (($argv[1] ?? '') === 'order') {                      // one of several hands on the same thing
    echo json_encode(harrow_order($argv[2], (int)$argv[3], $argv[4] ?? '', 1));
    exit(0);
}
if (($argv[1] ?? '') === 'after') {
    echo json_encode(harrow_order_after((int)$argv[2], $argv[3], 1));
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
$errors = tempnam(sys_get_temp_dir(), 'hor');
ini_set('error_log', $errors);
$hands = function (array $args): array {                 // three at the same moment
    $h = $pipes = $said = [];
    for ($i = 0; $i < 3; $i++) {
        $h[$i] = proc_open([PHP_BINARY, __FILE__, ...$args], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes[$i]);
    }
    foreach ($h as $i => $p) {
        $said[] = json_decode((string)stream_get_contents($pipes[$i][1]), true);
        proc_close($p);
    }
    return $said;
};

echo "# a city of our own\n";
$db->exec("UPDATE `settings` SET `conf_value` = '160' WHERE `conf_name` = 'resident_target'");
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
$set['resident_paused'] = '0';
resident_move_in(160);
$ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
$db->exec('UPDATE `users` SET `level` = 45, `money` = 40000, `jail` = 0, `hospital` = 0, `gang` = 0, `location` = 1 WHERE `user_level` = 0 AND `userid` IN (SELECT `userid` FROM `v4_residents`)');
$db->exec("UPDATE `v4_residents` SET `home` = 1, `rival` = 0, `temper` = 'cold', `trade` = 'docks', `starts` = ?", [(int)date('G')]);
$club = function (string $n, int $city, int $from, int $size) use ($db, $ids): int {
    $who = array_slice($ids, $from, $size);
    $g = $db->insert('gangs', ['gangNAME' => "The {$n} Boys (residents)", 'gangPREF' => $n[0], 'gangDESC' => '', 'gangRESPECT' => 200, 'gangPRESIDENT' => $who[0], 'gangVICEPRES' => $who[1], 'gangCAPACITY' => 20, 'gangAMENT' => '', 'gangMONEY' => 60000]);
    $db->insert('v4_gang', ['gang' => $g, 'week' => turf_week()]);
    $db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` IN (' . implode(',', $who) . ')', [$g]);
    $db->insert('v4_resident_gangs', ['gang' => $g, 'charter' => 'test' . $from, 'city' => $city, 'made' => time() - 30 * 86400, 'feud' => time() + 9 * 86400, 'size' => 6, 'members' => $size, 'near' => 45, 'due' => time() + 9 * 86400]);
    return $g;
};
[$A, $B, $F] = [$club('Alder', 1, 0, 8), $club('Birch', 1, 8, 8), $club('Fir', 5, 16, 8)];
$db->exec('UPDATE `users` SET `level` = 40, `money` = 9000000, `location` = 1, `jail` = 0, `hospital` = 0, `gang` = 0 WHERE `userid` IN (1, 2, 3, 4)');
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 1', [$F]);                   // the Fir Boys have a player among them
foreach ([[1, $A, 1], [2, $B, 1], [3, $F, 5], [4, $F, 2], [5, $A, 6]] as [$firm, $gang, $city]) {
    $db->run('INSERT INTO `v4_big_covers` (`firm`, `gang`, `city`, `rate`, `since`, `next`) VALUES (?, ?, ?, 5, ?, ?)', [900000 + $firm, $gang, $city, time(), time() + 9 * 86400]);
}
$term = function (int $city, int $who, string $party, string $policy, int $tax = 0, string $soul = '') use ($db): void {
    $db->run("INSERT INTO `v4_hall_terms` (`city`, `week`, `userid`, `promise`, `policy`, `soul`, `party`, `score`, `outof`, `tax`, `tax_at`) VALUES (?, ?, ?, ?, ?, ?, ?, 50, 100, ?, 1)
        ON DUPLICATE KEY UPDATE `userid` = VALUES(`userid`), `policy` = VALUES(`policy`), `promise` = VALUES(`promise`), `party` = VALUES(`party`), `ousted` = 0, `soul` = VALUES(`soul`), `tax` = VALUES(`tax`), `tax_at` = 1", [$city, turf_week(), $who, $policy, $policy, $soul, $party, $tax]);
    $db->run('INSERT INTO `v4_hall_fund` (`city`, `balance`) VALUES (?, 200000) ON DUPLICATE KEY UPDATE `balance` = 200000', [$city]);
    hall_state(true);
};
$is = function (int $id, string $temper, int $loyal) use ($db): void {
    $db->exec('UPDATE `v4_residents` SET `temper` = ? WHERE `userid` = ?', [$temper, $id]);
    $db->run("INSERT INTO `v4_harrow_payers` (`kind`, `id`, `city`, `loyal`, `at`, `next`) VALUES ('man', ?, 1, ?, ?, ?) ON DUPLICATE KEY UPDATE `loyal` = VALUES(`loyal`), `favour` = 0", [$id, $loyal, time(), time() + 9 * 86400]);
};
[$good, $bad, $wet, $fifth] = [$ids[60], $ids[61], $ids[62], $ids[63]];
$is($good, 'kind', 100);
$is($bad, 'proud', 0);
$is($wet, 'cold', 60);
$is($fifth, 'kind', 100);
$soul = (string)$db->value("SELECT `soul` FROM `v4_hall_terms` WHERE `soul` <> '' LIMIT 1", [], 'coil');
$term(1, $good, 'rate', 'wage', 3);
$term(2, $bad, 'lamp', 'amnesty', 1);
$term(3, 4, '', 'blind', 5);
$term(5, $fifth, 'bell', 'fights', 2);
$db->exec('DELETE FROM `v4_hall_terms` WHERE `city` NOT IN (1, 2, 3, 5)');
$db->exec('UPDATE `v4_harrow` SET `rate` = 10, `heat` = 80, `heat_at` = ?, `vault` = 50000000 WHERE `id` = 1', [time()]);
harrow(true);
hall_state(true);
$players = fn (): array => ['users' => $db->all('SELECT * FROM `users` WHERE `user_level` <> 0 ORDER BY `userid`'), 'bags' => $db->all('SELECT * FROM `inventory` WHERE `inv_userid` IN (SELECT `userid` FROM `users` WHERE `user_level` <> 0) ORDER BY `inv_id`'),
    'don' => $db->row('SELECT `userid`, `policy`, `ousted`, `closed`, `tax` FROM `v4_hall_terms` WHERE `city` = 3 AND `week` = ?', [turf_week()]), 'ledger' => $db->value('SELECT COUNT(*) FROM `v3_ledger` WHERE `userid` IN (SELECT `userid` FROM `users` WHERE `user_level` <> 0)'),
    'gang' => $db->row('SELECT `gangMONEY`, `gangRESPECT`, `kitty` FROM `gangs` INNER JOIN `v4_resident_gangs` ON `gang` = `gangID` WHERE `gangID` = ?', [$F])];
$before = $players();
$same = function (string $when) use ($players, &$before): void {
    $now = $players();
    check($now === $before, "{$when}: no player has lost or gained a thing", array_keys(array_filter($now, fn (mixed $v, string $k): bool => $v !== $before[$k], ARRAY_FILTER_USE_BOTH)));
};
$last = fn (): ?array => $db->row('SELECT * FROM `v4_harrow_orders` ORDER BY `id` DESC LIMIT 1');
$later = function () use ($db): void {                   // as if everything so far had been yesterday but one
    $db->exec('UPDATE `v4_harrow_orders` SET `at` = `at` - 40000 WHERE `slot` IS NULL');
    $db->exec('UPDATE `v4_hall_terms` SET `tax_at` = 1');
    hall_state(true);
};
$answer = function () use ($db, $last): array {          // the one that waits is answered now
    $db->exec("UPDATE `v4_harrow_orders` SET `due` = 1 WHERE `state` = 'sent'");
    harrow_orders_step(time());
    return $last();
};
$tell = function (string $kind, int $city, string $arg = '') use ($later, $answer): array {
    $later();
    $r = harrow_order($kind, $city, $arg, 1);
    return $r['ok'] ? $answer() : $r;
};
$pays = function (string $kind): int {                   // what the Hall does to a player who stands in the first city
    hall_state(true);
    return hall_bonus(1, $kind);
};
$loyal = fn (int $id): int => $one("SELECT `loyal` FROM `v4_harrow_payers` WHERE `kind` = 'man' AND `id` = ?", [$id]);
check(count($ids) >= 150 && resident_is($good) && !resident_is(4) && string_players_in([$F]), 'residents, gangs, Dons, and players among them', count($ids));

echo "\n# asking for what cannot be\n";
$bar = fn (string $kind, int $city, string $arg = ''): string => (string)harrow_order_bar($kind, $city, $arg);
check($bar('nothing', 1) !== '' && $bar('tax_up', 999, '1') !== '' && $bar('tax_up', 1) !== '' && $bar('tax_up', 1, '9') !== '' && $bar('tax_up', 1, '-1') !== '' && $bar('policy', 1, 'steady') !== '' && $bar('build', 1, 'feast') !== '' && $bar('police', 1, 'x') !== '', 'what is not on the list is refused');
check(str_contains($bar('tax_up', 4, '1'), 'caretaker') && $bar('tax_down', 3, '3') === '' && str_contains($bar('tax_down', 2, '3'), 'paying people'), 'a caretaker takes no orders, and nobody pays people to live there', [$bar('tax_up', 4, '1'), $bar('tax_down', 2, '3')]);
$db->exec("INSERT INTO `v4_hall_terms` (`city`, `week`, `userid`, `promise`, `policy`, `soul`) VALUES (4, ?, 0, 'wage', 'wage', ?)", [turf_week(), $soul]);
hall_state(true);
check(hall_state()[4]['soul'] === '' || str_contains($bar('tax_up', 4, '1'), 'belongs to the city'), 'nor does one of the city\'s own characters', $bar('tax_up', 4, '1'));
check(str_contains($bar('shut', 1), 'under water') && str_contains($bar('open', 1), 'under water'), 'there is no gate without a flood');
check(str_contains($bar('police', 5), 'No gang of residents alone') && $bar('police', 1) === '', 'the police have nobody to call on where the only gang has a player in it', $bar('police', 5));
$db->exec('UPDATE `v4_hall_terms` SET `tax_at` = ? WHERE `city` = 1', [time() - 60]);
hall_state(true);
check(str_contains($bar('tax_up', 1, '1'), 'less than a day'), 'a cut that was changed today stands until tomorrow');
$db->exec('UPDATE `v4_hall_terms` SET `tax_at` = 0, `tax` = 9 WHERE `city` = 1');
hall_state(true);
check(str_contains($bar('tax_up', 1, '1'), 'made up their own mind'), 'and a Don who has not set one of their own yet is given time to');
$term(1, $good, 'rate', 'wage', 3);
$db->exec("UPDATE `settings` SET `conf_value` = '1' WHERE `conf_name` = 'resident_paused'");
$set['resident_paused'] = '1';
check(!harrow_order('tax_up', 1, '1', 1)['ok'], 'nobody is told anything while they stand still');
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
$set['resident_paused'] = '0';
check($one('SELECT COUNT(*) FROM `v4_harrow_orders`') + $one('SELECT COUNT(*) FROM `stafflog`') === 0, 'and none of that left a row');

echo "\n# three hands, one order\n";
$pay0 = $pays('crime_pay');
$said = $hands(['order', 'tax_up', '1', '2']);
check(count(array_filter($said, fn (?array $r): bool => $r !== null && $r['ok'] && $r['state'] === 'sent')) === 1 && $one('SELECT COUNT(*) FROM `v4_harrow_orders`') === 1 && $one('SELECT COUNT(*) FROM `stafflog`') === 1 && $one('SELECT COUNT(*) FROM `v4_harrow_log`') === 1, 'three clicks at once are one order, one line in his book and one in the staff log', $said);
hall_state(true);
check(harrow_orders_step(time()) === false && hall_state()[1]['tax'] === 3, 'the answer takes its time');

echo "\n# more, but not from players\n";
$fund = $one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = 1');
$o = $answer();
hall_state(true);
check($o['state'] === 'obeyed' && (int)$o['score'] >= 0 && $o['slot'] === null && $o['said'] !== '' && hall_state()[1]['tax'] === 5, 'a loyal Don puts it up', $o);
check(hall_state()[1]['own'] === 3 && $pays('crime_pay') === $pay0, 'and a player\'s crimes pay what they did', [hall_state()[1], $pay0]);
hall_progress(1, 'crime_money', 100000, 100000);
check($one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = 1') === $fund + 3000, 'the fund gets what the Don had asked for, and no more');
check(array_sum(array_column(json_decode($o['why'], true), 1)) === (int)$o['score'] && count(json_decode($o['why'], true)) >= 4, 'the reasons come to the score', $o['why']);
check($loyal($good) < 100 && $one('SELECT `heat` FROM `v4_harrow` WHERE `id` = 1') === 90, 'it costs him a little with the Don and a little with everybody', [$loyal($good), $one('SELECT `heat` FROM `v4_harrow`')]);
$line = (string)$db->value("SELECT `line` FROM `v4_power_log` WHERE `kind` = 'cut' ORDER BY `id` DESC LIMIT 1");
check($line !== '' && !preg_match('/harrow(?! cross)|\bstaff\b|admin/i', $line), 'the record says what was done, and not who asked', $line);
check(str_contains($bar('build', 1, 'lamps'), 'only just heard'), 'the next note waits');
$is($good, 'kind', 100);
$o = $tell('tax_up', 1, '3');
check($o['state'] === 'obeyed' && hall_state()[1]['tax'] === 8 && hall_state()[1]['own'] === 3 && $pays('crime_pay') === $pay0, 'a second raise leaves players where they were', $o);
$is($good, 'kind', 100);
$o = $tell('tax_down', 1, '2');
check($o['state'] === 'obeyed' && hall_state()[1]['tax'] === 6 && hall_state()[1]['own'] === 3 && $pays('crime_pay') === $pay0, 'a little less for residents does not bring players up to them', hall_state()[1]);
$is($good, 'kind', 100);
$tell('tax_down', 1, '3');
$is($good, 'kind', 100);
$o = $tell('tax_down', 1, '1');
check(hall_state()[1]['tax'] === 2 && hall_state()[1]['own'] === 2 && $pays('crime_pay') === $pay0 + 1 && $one('SELECT COUNT(*) FROM `v4_harrow_tax`') === 0, 'and less than that is less for everybody', [$o, hall_state()[1]]);
$is($good, 'kind', 100);
$tell('tax_up', 1, '1');
$rule = [];
for ($i = 0; $i < 30; $i++) {                            // whatever the Don does by themselves in the days after, they do not make it players' business
    $t = string_don(1);
    if ($t === null) {
        break;                                           // a scandal of their own
    }
    $rule[] = hall_resident_rule($t, $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$good]));
    hall_state(true);
}
check(!in_array('tax', $rule, true) && hall_state()[1]['own'] <= 2, 'a Don at their own desk does not turn it into something players pay', $rule);
$db->exec('DELETE FROM `v4_hall_works`');
$term(1, $good, 'rate', 'wage', 3);
$db->exec('DELETE FROM `v4_harrow_tax`');
$later();
resident_as($db->row('SELECT * FROM `users` WHERE `userid` = ?', [$good]), fn (): ?string => hall_set_tax($good, 1, 4));
hall_state(true);
check(hall_state()[1]['own'] === 4, 'what a Don sets by themselves is for everybody, as it always was');
$term(1, $good, 'rate', 'wage', 3);
$same('after five changes of the cut');

echo "\n# another policy, for residents\n";
$is($good, 'kind', 100);
$job = $pays('job_pay');
$o = $tell('policy', 1, 'curfew');
check($o['state'] === 'obeyed' && hall_state()[1]['policy'] === 'curfew' && hall_state()[1]['own_policy'] === 'wage', 'the poster comes down', $o);
check($pays('job_pay') === $job && $pays('crime_pay') === $pay0 && $pays('hospital_time') === 0 && big_hall(1)['lean'] === 'hard', 'players keep what they were promised, line for line', [$pays('job_pay'), $job]);
$later();
check(str_contains($bar('policy', 1, 'port'), 'once'), 'once a week is all a week allows');
$worse = 0;
foreach (MCC_HALL_POLICIES as $was => $p) {
    foreach (MCC_HALL_POLICIES as $to => $q) {
        $worse += $was !== $to && !array_filter(array_unique([...array_keys($p['does']), ...array_keys($q['does'])]), fn (string $k): bool => ($q['does'][$k] ?? 0) < ($p['does'][$k] ?? 0)) ? 1 : 0;
    }
}
check($worse === 0, 'because there is no policy that takes nothing from players who had another');
$db->exec('DELETE FROM `v4_big_pulse`');
$db->exec('UPDATE `v4_big_covers` SET `gang` = ? WHERE `city` = 1', [$F]);              // the only gang there has a player in it now
big_pulses(true);
check($db->transaction(fn (): bool => big_crackdown(1)) === false, 'and the police a hard policy brings do not call on a gang with a player in it, when it was not the Don\'s idea');
$db->exec('DELETE FROM `v4_harrow_policy`');
hall_state(true);
$db->exec('UPDATE `v4_big_covers` SET `gang` = IF(`firm` = 900001, ?, ?) WHERE `city` = 1', [$A, $B]);
$jobid = $db->insert('v4_big_jobs', ['kind' => 'till', 'city' => 5, 'gang' => $A, 'gang_name' => 'Alder', 'target' => 900001, 'name' => 'x', 'leader' => $ids[0], 'at' => time(), 'due' => time() + 9000]);
$db->insert('v4_big_sides', ['userid' => 2, 'day' => date('Y-m-d'), 'job' => $jobid, 'side' => 'law']);
check(str_contains($bar('policy', 5, 'season'), 'side in a robbery'), 'nor is one changed under a player who has a side in a robbery there');
$db->exec('DELETE FROM `v4_big_sides`');
$db->exec('DELETE FROM `v4_big_jobs`');
$same('after another policy');

echo "\n# a public work, and the police\n";
$is($fifth, 'kind', 100);
$fund = $one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = 5');
$o = $tell('build', 5, 'gloves');
hall_state(true);
check($o['state'] === 'obeyed' && in_array('gloves', hall_state()[5]['works'], true) && $one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = 5') === $fund - MCC_HALL_WORKS['gloves']['cost'], 'a public work comes out of the city fund, at the usual price', $o);
check(!array_filter(MCC_HALL_WORKS, fn (array $w): bool => (bool)array_filter($w['does'], fn (int $n): bool => $n < 0)), 'and no public work takes anything from anybody');
$term(1, $good, 'rate', 'wage', 3);
$is($good, 'kind', 100);
$_SERVER['REMOTE_ADDR'] = '10.9.8.7';
$ir = $db->row('SELECT * FROM `users` WHERE `userid` = 2');                             // somebody else's page is what moves the clock
$logged = $one('SELECT COUNT(*) FROM `stafflog`');
$later();
$r = harrow_order('police', 1, '', 1);
$o = $answer();
check($o['state'] === 'obeyed' && big_cracked(1) && $one("SELECT COUNT(*) FROM `v4_strings` WHERE `kind` = 'crack' AND `staff` = 1") === 1, 'the police go round, by way of the strings', [$r, $o]);
$row = $db->row('SELECT * FROM `stafflog` ORDER BY `time` DESC, `action` LIKE \'Pulled%\' DESC LIMIT 1');
check($one('SELECT COUNT(*) FROM `stafflog`') === $logged + 2 && (int)$row['user'] === 1 && $row['ip'] === '' && $_SERVER['REMOTE_ADDR'] === '10.9.8.7' && (int)$ir['userid'] === 2, 'the staff log has whoever asked, and not the player whose page moved the clock', $row);
unset($_SERVER['REMOTE_ADDR']);
$ir = $db->row('SELECT * FROM `users` WHERE `userid` = 1');
$db->exec("UPDATE `v4_strings` SET `ended` = 1, `slot` = NULL WHERE `kind` = 'crack'");
$db->exec('UPDATE `v4_big_pulse` SET `crack` = 0');
strings_on(true);
big_pulses(true);
$same('after the police');

echo "\n# a no\n";
$heat = $one('SELECT `heat` FROM `v4_harrow` WHERE `id` = 1');
$o = $tell('tax_up', 2, '3');
check($o['state'] === 'refused' && (int)$o['score'] < 0 && hall_state()[2]['tax'] === 1 && $o['said'] !== '' && $one('SELECT `heat` FROM `v4_harrow` WHERE `id` = 1') === $heat + 10, 'a proud Don who owes him nothing says no, and people hear of it', $o);
$seen = harrow_orders(12);
check($seen[0]['state'] === 'refused' && array_key_exists('forget', $seen[0]['can']) && $seen[0]['can']['forget'] === null && $seen[0]['can']['scandal'] === null && is_string($seen[0]['can']['police']) && $seen[0]['why'] && $seen[1]['can'] === [], 'his room shows why, and what may be done about it', $seen[0]);
$db->exec('UPDATE `v4_harrow` SET `heat` = 700, `rate` = 20 WHERE `id` = 1');
harrow(true);
[$n, $why] = harrow_order_score($o, harrow_order_facts(2));
$db->exec('UPDATE `v4_harrow` SET `heat` = 80, `rate` = 10 WHERE `id` = 1');
harrow(true);
check($n < (int)$o['score'] - 20, 'and it is harder to be obeyed the more he takes', [$n, $o['score'], $why]);
$a = harrow_order_score($o, harrow_order_facts(2));
check($a === harrow_order_score($o, harrow_order_facts(2)), 'the same order always gets the same answer');
check(!harrow_order_after((int)$o['id'], 'nothing', 1)['ok'] && !harrow_order_after(999999, 'forget', 1)['ok'] && !harrow_order_after((int)$o['id'] - 1, 'forget', 1)['ok'], 'only a no can be answered, and only in the ways there are');
$is($bad, 'proud', 10);
$said = $hands(['after', (string)$o['id'], 'forget']);
check(count(array_filter($said, fn (?array $r): bool => $r !== null && $r['ok'])) === 1 && $loyal($bad) === 13, 'three hands forget about it once', [$said, $loyal($bad)]);
check(!harrow_order_after((int)$o['id'], 'scandal', 1)['ok'] && harrow_orders(1)[0]['can'] === [] && harrow_orders(1)[0]['after'] === 'forget', 'and that is that');

$o = $tell('policy', 2, 'fights');
foreach ([$bad, ...array_slice($ids, 100, 20)] as $i => $id) {
    resident_means_keep(['userid' => $id, 'saved' => $i === 0 ? 30000 : 5000000 + $i, 'worth' => $i === 0 ? 30000 : 5000000 + $i, 'at' => time(), 'next' => time(), 'opened' => 0, 'failed' => 0]);
}
$vault = $one('SELECT `vault` FROM `v4_harrow` WHERE `id` = 1');
$r = harrow_order_after((int)$o['id'], 'sweeten', 1);
$gave = $vault - $one('SELECT `vault` FROM `v4_harrow` WHERE `id` = 1');
check($r['ok'] && $gave > 0 && abs($one('SELECT `saved` FROM `v4_resident_means` WHERE `userid` = ?', [$bad]) - 30000 - $gave) < 100 && $loyal($bad) > 13 && harrow_orders(1)[0]['after'] === 'sweeten', 'or a sum goes from the vault to what they have put by, and they think better of him', [$r, $gave, $loyal($bad)]);
$is($bad, 'proud', 10);
$o = $tell('build', 2, 'legal');
$r = harrow_order_after((int)$o['id'], 'sweeten', 1);
check($o['state'] === 'refused' && !$r['ok'] && $vault - $gave === $one('SELECT `vault` FROM `v4_harrow` WHERE `id` = 1') && harrow_orders(1)[0]['after'] === '', 'not twice in a week, and then nothing is written down as done', $r);
$is($bad, 'proud', 0);
$o = $tell('build', 2, 'lamps');
$db->exec("UPDATE `v4_big_covers` SET `gang` = ? WHERE `city` = 2", [$B]);
check($o['state'] === 'refused' && harrow_order_after((int)$o['id'], 'police', 1)['ok'] && big_cracked(2), 'or the police go round without the Don', $o);
check($db->value("SELECT `line` FROM `v4_harrow_log` WHERE `kind` = 'after' ORDER BY `id` DESC LIMIT 1") !== null && !harrow_order_after((int)$o['id'], 'police', 1)['ok'], 'which is in his book, once');
$db->exec("UPDATE `v4_strings` SET `ended` = 1, `slot` = NULL");
strings_on(true);
$db->exec("INSERT INTO `v4_hall_gov` (`week`, `state`, `party`, `partners`, `head`) VALUES (?, 1, 'lamp', 'rate', ?)", [turf_week(), $bad]);
$db->exec("UPDATE `v4_hall_terms` SET `party` = 'lamp', `stance` = 'back' WHERE `city` = 3");
hall_state(true);
$o = $tell('build', 2, 'lamps');
$r = harrow_order_after((int)$o['id'], 'scandal', 1);
check($o['state'] === 'refused' && !$r['ok'] && $db->value('SELECT `after` FROM `v4_harrow_orders` WHERE `id` = ?', [$o['id']]) === '' && hall_state()[2]['don'] === $bad, 'no scandal where it could bring down a government with a player in it, and the no can still be answered some other way', $r);
$db->exec("UPDATE `v4_hall_terms` SET `party` = '', `stance` = 'out' WHERE `city` = 3");
hall_state(true);
$r = harrow_order_after((int)$o['id'], 'scandal', 1);
check($r['ok'] && hall_state(true)[2]['don'] === 0 && $loyal($bad) === 0, 'otherwise they are out until Monday', $r);
$db->exec('DELETE FROM `v4_hall_gov`');
$same('after three refusals');

echo "\n# nobody up\n";
$term(2, $bad, 'lamp', 'amnesty', 1);
$is($good, 'kind', 100);
$later();
$db->exec('UPDATE `v4_residents` SET `starts` = ? WHERE `userid` = ?', [((int)date('G') + 5) % 24, $good]);
$r = harrow_order('build', 1, 'lamps', 1);
$o = $answer();
check($r['ok'] && $o['state'] === 'sent' && (int)$o['due'] > time(), 'a Don who is asleep answers when they are up', [$r, $o]);
$db->exec('UPDATE `v4_residents` SET `starts` = ? WHERE `userid` = ?', [(int)date('G'), $good]);
$db->exec('UPDATE `users` SET `jail` = 90 WHERE `userid` = ?', [$good]);
check($answer()['state'] === 'sent', 'and one in a cell when they are out');
$db->exec('UPDATE `users` SET `jail` = 0, `hospital` = 90 WHERE `userid` = ?', [$good]);
check($answer()['state'] === 'sent', 'and one on a ward when they are well');
$db->exec('UPDATE `users` SET `hospital` = 0 WHERE `userid` = ?', [$good]);
$other = new mysqli($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$other->query('BEGIN');
$other->query('SELECT * FROM `v4_hall_terms` WHERE `city` = 1 FOR UPDATE');
$db->exec("UPDATE `v4_harrow_orders` SET `due` = 1 WHERE `state` = 'sent'");
resident_quietly(fn (): bool => harrow_orders_step(time()));
$other->query('ROLLBACK');
$o = $last();
check($o['state'] === 'sent' && (int)$o['due'] > time() + 200 && $one("SELECT COUNT(*) FROM `v4_hall_works` WHERE `city` = 1") === 0, 'one whose office somebody has hold of is tried again, and nothing is half done', $o);
harrow_orders_step(time() + 40 * 3600);
$o = $last();
check($o['state'] === 'lapsed' && $o['slot'] === null && $one("SELECT COUNT(*) FROM `v4_hall_works` WHERE `city` = 1") === 0, 'an order that lay for two days while the clock stood still is not carried out', $o);
$later();
harrow_order('build', 1, 'lamps', 1);
$term(1, $ids[70], 'rate', 'wage', 3);
$o = $answer();
check($o['state'] === 'lapsed' && $one("SELECT COUNT(*) FROM `v4_hall_works` WHERE `city` = 1") === 0, 'nor is one that was meant for somebody else', $o);
$term(1, $good, 'rate', 'wage', 3);
$later();
harrow_order('build', 1, 'lamps', 1);
$db->exec('UPDATE `v4_hall_fund` SET `balance` = 10 WHERE `city` = 1');
$o = $answer();
check($o['state'] === 'lapsed' && str_contains($o['said'], 'fund'), 'and one that cannot be done any more came to nothing, and nobody is blamed', $o);
$db->exec('UPDATE `v4_hall_fund` SET `balance` = 200000 WHERE `city` = 1');

echo "\n# a player in the chair\n";
$events = fn (): int => $one('SELECT COUNT(*) FROM `events` WHERE `evUSER` = 4');
$later();
check(str_contains($bar('tax_up', 3, '1'), 'player') && str_contains($bar('police', 3), 'player') && str_contains($bar('policy', 3, 'wage'), 'player'), 'what would cost other players something is not even mentioned to them');
$was = $events();
$don = $players()['don'];
$heat = $one('SELECT `heat` FROM `v4_harrow` WHERE `id` = 1');
$r = harrow_order('tax_down', 3, '1', 1);
$text = (string)$db->value('SELECT `evTEXT` FROM `events` WHERE `evUSER` = 4 ORDER BY `evID` DESC LIMIT 1');
check($r['ok'] && $r['state'] === 'letter' && $events() === $was + 1 && str_contains($text, 'City Hall') && !preg_match('/old man harrow|\bstaff\b|admin/i', $text), 'they get a letter without a name on it', [$r, $text]);
check(!harrow_order('build', 3, 'lamps', 1)['ok'] && $events() === $was + 1, 'one, and not two');
$id = (int)$r['id'];
harrow_orders_step(time() + 7 * 3600);
check($last()['state'] === 'letter' && $last()['slot'] !== null, 'it lies there for two days');
harrow_orders_step(time() + 60 * 3600);
$o = $last();
check($o['state'] === 'ignored' && $o['slot'] === null && !harrow_order_after($id, 'forget', 1)['ok'] && !harrow_order_after($id, 'scandal', 1)['ok'] && $players()['don'] === $don && $one('SELECT `heat` FROM `v4_harrow` WHERE `id` = 1') === $heat, 'then it is closed, and nothing is ever done about it', $o);
$later();
check(str_contains($bar('build', 3, 'lamps'), 'letter lately'), 'and there is no second one for three days');
$db->exec('UPDATE `v4_harrow_orders` SET `at` = `at` - 400000');
$had = $one('SELECT `money` + `crystals` FROM `users` WHERE `userid` = 4');
$r = harrow_order('tax_down', 3, '1', 1);
$userid = 4;
$ir = $db->row('SELECT * FROM `users` WHERE `userid` = 4');
$did = hall_set_tax(4, 3, 4);
$userid = 1;
$ir = $db->row('SELECT * FROM `users` WHERE `userid` = 1');
harrow_orders_step(time() + 7 * 3600);
$o = $last();
check($r['ok'] && $did === null && $o['state'] === 'thanked' && $one("SELECT COUNT(*) FROM `v4_harrow_log` WHERE `kind` = 'thanks'") === 1 && $one('SELECT `money` + `crystals` FROM `users` WHERE `userid` = 4') === $had && $events() === $was + 2, 'if they happen to do it there is a line in his book, and nothing for them', [$r, $did, $o]);

echo "\n# at the gates\n";
$db->exec('UPDATE `users` SET `location` = 4 WHERE `userid` IN (' . implode(',', array_slice($ids, 100, 50)) . ')');
$db->exec('UPDATE `v4_residents` SET `home` = 4 WHERE `userid` IN (' . implode(',', array_slice($ids, 100, 50)) . ')');
$before = $players();
$r = string_pull('flood', ['city' => 4], 1);
check($r['ok'] && $bar('open', 1) === '' && $bar('shut', 2) === '' && $bar('open', 4) !== '', 'with a city under water there are gates to talk about', [$r, $bar('open', 1), $bar('shut', 2)]);
$is($good, 'kind', 100);
$is($fifth, 'kind', 100);
$o = $tell('shut', 1);
$g = string_gates($r['id'])[1];
check($o['state'] === 'obeyed' && $g['answer'] === 'shut' && $g['next'] >= time() + 9 * 3600 && $g['said'] !== '' && string_get($r['id'])['st']['ans'][1] === 'shut' && strlen($g['why']) < 1500, 'a loyal Don shuts it, whatever they thought of it', [$o, $g]);
$m = ['strings_tidy' => PHP_INT_MAX];
for ($q = 1; $q <= 8; $q++) {
    for ($i = 0; $i < 60 && string_step($m, time() + $q * 3600, 1000.0) > 0; $i++);
}
check(string_gates($r['id'])[1]['answer'] === 'shut' && string_gates($r['id'])[2]['answer'] !== '', 'and it stays shut for hours, while the others make up their own minds', string_gates($r['id'])[1]);
for ($q = 9; $q <= 13; $q++) {
    for ($i = 0; $i < 60 && string_step($m, time() + $q * 3600, 1000.0) > 0; $i++);
}
check(string_gates($r['id'])[1]['asked'] > time() + 9 * 3600, 'after that they look at it again as they would have', string_gates($r['id'])[1]);
$o = $tell('open', 5);
$g = string_gates($r['id'])[5];
check(($o['state'] ?? '') === 'obeyed' && $g['answer'] === 'open' && string_gate_most($g) === 2 * $g['cap'] || str_contains($o['why'] ?? '', 'already'), 'or opens it', [$o, $g]);
check(string_gates($r['id'])[3]['player'] === 1 && string_gate_told(3, 'shut', 5, time()) !== null, 'the gate of a player is not touched');
$same('after the gates');

echo "\n# his room\n";
$q0 = $db->num_queries;
$menu = harrow_orders_menu();
$q1 = $db->num_queries;
check($q1 - $q0 <= 12 && count($menu) === count(hall_state()), 'all of the form is a dozen questions at most', $q1 - $q0);
check($menu[3]['player'] === true && $menu[3]['loyal'] === null && $menu[1]['loyal'] === $loyal($good) && $menu[1]['own'] === hall_state()[1]['own'] && !array_diff_key(MCC_HARROW_ORDERS, $menu[1]['can']) && is_string($menu[4]['can']['tax_up']) && !str_contains($menu[1]['don_name'], '('), 'and says who sits where, how they stand, and what cannot be asked', $menu[1]);
$agree = [];
$later();
$menu = harrow_orders_menu();
foreach ($menu as $city => $c) {
    foreach ($c['can'] as $kind => $why) {
        $args = array_map(strval(...), array_keys(MCC_HARROW_ORDERS[$kind][2])) ?: [''];
        $can = (bool)array_filter($args, fn (string $a): bool => harrow_order_bar($kind, $city, $a) === null);
        $can === ($why === null) || $agree[] = [$city, $kind, $why];
    }
}
check($agree === [], 'the form and the bar say the same', $agree);
check(count(harrow_orders(5)) === 5, 'the last few, and no more than were asked for');

echo "\n# by the clock\n";
$is($good, 'kind', 100);
$db->exec("UPDATE `v4_strings` SET `ended` = 1, `slot` = NULL");
strings_on(true);
$later();
$db->exec('DELETE FROM `v4_hall_works`');
hall_state(true);
$r = harrow_order('build', 1, 'legal', 1);
$db->exec("UPDATE `v4_harrow_orders` SET `due` = 1 WHERE `state` = 'sent'");
$m = [];
$began = hrtime(true);
$did = harrow_step($m, time());
$ms = (hrtime(true) - $began) / 1e6;
check($r['ok'] && $did === 'orders' && $last()['state'] === 'obeyed', 'his own round comes to it first', [$r, $did, $last()]);
$q0 = $db->num_queries;
check(harrow_orders_step(time()) === false && $db->num_queries - $q0 === 1, 'and when nobody has to answer it is one question');
echo "\n# what stands beside it: players' gangs, companies, bets and pay\n";
$db->exec("UPDATE `v4_strings` SET `ended` = 1, `slot` = NULL WHERE `ended` = 0");
foreach (['v4_big_covers', 'v4_big_pulse', 'v4_big_jobs', 'v4_big_sides', 'v4_big_contracts', 'v4_big_flows', 'v4_harrow_policy', 'v4_harrow_tax', 'v4_hall_works'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}
$again = function () use ($db): void {
    strings_on(true);
    big_pulses(true);
    hall_state(true);
};
$db->exec('UPDATE `v4_strings` SET `ended` = 1');
$db->exec("UPDATE `v4_firms` SET `city` = 9 WHERE `npc` = 1");
firm_world();
$shop = function (int $who, string $name) use ($db): int {
    $db->exec('UPDATE `users` SET `money` = 5000000 WHERE `userid` = ?', [$who]);
    $f = firm_open($who, 'garage', $name);
    $db->exec("UPDATE `v4_firms` SET `npc` = ?, `city` = 1, `till` = 9000000, `stars` = 3, `opened` = ? WHERE `id` = ?", [resident_is($who) ? 1 : 0, time() - 20 * 86400, $f['id']]);
    return (int)$f['id'];
};
[$S1, $S2, $S3, $P] = [$shop($ids[110], 'Finch Garage'), $shop($ids[111], 'Wren Garage'), $shop($ids[112], 'Robin Garage'), $shop(2, 'Honest Motors')];
$post = fn (int $firm, int $who): int => $db->insert('v4_firm_staff', ['firm' => $firm, 'userid' => $who, 'post' => array_key_first(MCC_FIRMS['garage']['posts']), 'wage' => 500, 'since' => time() - 90000]);
$post($S3, 3);                                           // a player works at the third
foreach ([[$S1, $F], [$S2, $A]] as [$firm, $gang]) {
    $db->run('INSERT INTO `v4_big_covers` (`firm`, `gang`, `city`, `rate`, `fear`, `since`, `next`) VALUES (?, ?, 1, 5, 40, ?, ?)', [$firm, $gang, time(), time() + 9 * 86400]);
}
$cover = fn (int $firm): ?array => $db->row('SELECT * FROM `v4_big_covers` WHERE `firm` = ?', [$firm]);
$held = fn (int $gang): int => $one('SELECT COUNT(*) FROM `users` WHERE `gang` = ? AND `jail` > 0', [$gang]);
$term(1, $good, 'rate', 'wage', 3);
$again();
$r = string_pull('crack', ['city' => 1], 1);
$again();
check($r['ok'] && big_told_police(1) && (int)$cover($S1)['fear'] === 40 && (int)$cover($S2)['fear'] === 20, 'police that were asked for take the fear out of whoever pays a gang of residents, and not of whoever pays one with a player in it', [$r, $cover($S1), $cover($S2)]);
$v = $one('SELECT `gangMONEY` FROM `gangs` WHERE `gangID` = ?', [$F]);
$db->transaction(fn () => big_cover_day($S1, 1));
$db->transaction(fn () => big_cover_day($S2, 1));
check($cover($S1) !== null && (int)$cover($S1)['paid'] > 0 && $one('SELECT `gangMONEY` FROM `gangs` WHERE `gangID` = ?', [$F]) > $v && $cover($S2) === null, 'its envelope comes in as on any other day, and the other one is lost', [$cover($S1), $cover($S2)]);
check(string_spares(1, $S3) && !string_spares(1, $S1), 'a company with a player in it is spared the bad days they bring');
$base = array_sum(array_column(big_reasons(1), 1));
$mood = max(-100, min(100, (int)round((10 - $base) / 0.3)));
$set1 = function (string $state) use ($db, $mood, $again): void {
    $db->exec('UPDATE `v4_big_pulse` SET `state` = ?, `mood` = ? WHERE `city` = 1', [$state, $mood]);
    $again();
};
$set1('boom');
$db->transaction(fn () => big_pulse_take(1));
$kept = big_pulse(1);
$db->exec("UPDATE `v4_strings` SET `ended` = 1, `slot` = NULL WHERE `kind` = 'crack'");
$set1('boom');
$db->transaction(fn () => big_pulse_take(1));
check($kept['state'] === 'boom' && $kept['mood'] < 15 && !big_told_police(1) && big_pulse(1)['state'] === 'even', 'good times, in which players are paid more, do not end by police that were asked for, and by others they do', [$base, $mood, $kept, big_pulse(1)]);

$db->exec('UPDATE `v4_big_pulse` SET `crack` = 0, `state` = \'even\', `mood` = 0');
$db->run('INSERT INTO `v4_big_covers` (`firm`, `gang`, `city`, `rate`, `fear`, `since`, `next`) VALUES (?, ?, 1, 5, 40, ?, ?)', [$S2, $A, time(), time() + 9 * 86400]);
$again();
$job = $db->insert('v4_big_jobs', ['kind' => 'till', 'city' => 1, 'gang' => $A, 'gang_name' => 'Alder', 'target' => $S2, 'name' => 'Wren', 'leader' => $ids[3], 'at' => time(), 'due' => time() + 9000]);
$db->insert('v4_big_sides', ['userid' => 2, 'day' => date('Y-m-d'), 'job' => $job, 'side' => 'law']);
$db->exec('UPDATE `v4_harrow_orders` SET `at` = `at` - 40000');
check(str_contains($bar('police', 1), 'side in a robbery'), 'nobody sends the police while a player has a side in a robbery there', $bar('police', 1));
$no = fn (int $city, int $don): int => $db->insert('v4_harrow_orders', ['city' => $city, 'don' => $don, 'kind' => 'build', 'arg' => 'lamps', 'state' => 'refused', 'at' => time(), 'done' => time(), 'due' => time(), 'said' => 'No.', 'why' => '[]', 'staff' => 1]);
$id = $no(1, $good);
$r = [harrow_order_after($id, 'police', 1), harrow_order_after($id, 'scandal', 1)];
check(str_contains($r[0]['why'] ?? '', 'side in a robbery') && str_contains($r[1]['why'] ?? '', 'side in a robbery') && !big_cracked(1) && hall_state(true)[1]['don'] === $good && str_contains((string)harrow_orders(1)[0]['can']['police'], 'side') && str_contains((string)harrow_orders(1)[0]['can']['scandal'], 'side'), 'nor to make up for a no, nor is there a scandal, and his room says why', $r);
$db->exec('DELETE FROM `v4_big_sides`');

$told = function (string $policy, string $own) use ($db, $again): void {
    $db->exec('UPDATE `v4_hall_terms` SET `policy` = ?, `promise` = ? WHERE `city` = 1 AND `week` = ?', [$policy, $own, turf_week()]);
    $db->exec('DELETE FROM `v4_harrow_policy`');
    $policy !== $own && $db->run('INSERT INTO `v4_harrow_policy` (`city`, `week`, `own`) VALUES (1, ?, ?)', [turf_week(), $own]);
    $again();
};
$row = $db->row('SELECT * FROM `v4_big_jobs` WHERE `id` = ?', [$job]);
$told('blind', 'curfew');
$lean = [big_job_air($row, $A)[1], big_job_air(['gang' => $F] + $row, $A)[1], big_job_air(['target' => $S3] + $row, 0)[1], big_job_air(['kind' => 'vault', 'target' => $F] + $row, 0)[1], big_job_air($row, $F)[1]];
check($lean === ['soft', 'hard', 'hard', 'hard', 'hard'], 'a robbery among residents goes by the policy he had made, and one with a player in the gang, in the company or in the gang it pays by the one the Don chose', $lean);
$db->exec('UPDATE `v4_firms` SET `stars` = 9 WHERE `id` = ?', [$S3]);
$work = function () use ($db, $one): int {
    $id = $db->insert('v4_big_contracts', ['city' => 1, 'work' => 1, 'at' => time() - 30 * 86400, 'due' => time()]);
    $db->transaction(fn () => big_contract_end($id));
    return $one('SELECT `firm` FROM `v4_big_contracts` WHERE `id` = ?', [$id]);
};
$won = [$work(), $work(), $work()];
$db->exec('DELETE FROM `v4_firm_staff` WHERE `firm` = ? AND `userid` = 3', [$S3]);
$then = $work();
check($won === [$S3, $S3, $S3] && in_array($then, [$S1, $S2], true), 'the work the Hall has goes to the company a player works in as it would have, and otherwise to the friends', [$won, $then, [$S1, $S2, $S3]]);
$post($S3, 3);

$told('curfew', 'port');
$db->exec("UPDATE `users` SET `jail` = 0, `hospital` = 0 WHERE `gang` IN ({$A}, {$F})");
foreach (array_slice($ids, 0, 8) as $who) {
    $post($P, $who);                                     // a player counts on every one of the Alder Boys
}
$db->exec('UPDATE `v4_big_pulse` SET `crack` = 0');
$again();
$came = $db->transaction(fn (): bool => big_crackdown(1));
$again();
check($came && big_told_police(1) && $held($A) === 0 && string_spares(1, $S3) && (int)$cover($S1)['fear'] >= 20, 'police who only come because the policy was changed are as careful as those he sends', [$came, $held($A), big_told_police(1)]);
$db->exec('DELETE FROM `v4_firm_staff` WHERE `firm` = ?', [$P]);

$told('curfew', 'port');
$row = $db->row('SELECT `t`.*, \'cold\' AS `temper`, \'docks\' AS `trade` FROM `v4_hall_terms` AS `t` WHERE `city` = 1 AND `week` = ?', [turf_week()]);
$db->run('INSERT INTO `v4_harrow_tax` (`city`, `week`, `own`) VALUES (1, ?, 3)', [turf_week()]);
$db->exec('UPDATE `v4_hall_terms` SET `tax` = 9 WHERE `city` = 1');
$again();
check(hall_own_mind(['tax' => 9] + $row) === ['port', 3] && hall_own_mind(['city' => 5, 'policy' => 'fights', 'tax' => 2]) === ['fights', 2], 'what a Don was told to do is not held against them when it is asked whether they fall', hall_own_mind($row));
$db->exec('DELETE FROM `v4_big_jobs`');
$db->exec('DELETE FROM `v4_harrow_tax`');
$db->exec('UPDATE `v4_hall_terms` SET `tax` = 0 WHERE `city` = 1');
$told('wage', 'wage');
$had = $pays('job_pay');
$r = harrow_order_after($no(1, $good), 'scandal', 1);
check($r['ok'] && hall_state(true)[1]['don'] === 0 && hall_state()[1]['policy'] === 'steady' && $had > (hall_policy('steady')['does']['job_pay'] ?? 0) && $pays('job_pay') === $had, 'and when he has one thrown out, players keep the policy they had until Monday', [$r, $had, $pays('job_pay'), hall_state()[1]['own_policy']]);

$log = trim((string)file_get_contents($errors));
unlink($errors);
check($log === '', 'nothing went wrong on the way that only the log knows of', $log);
$public = array_merge(array_column($db->all('SELECT `line` FROM `v4_power_log`'), 'line'), array_column($db->all('SELECT `text` FROM `v4_resident_news`'), 'text'), array_column($db->all('SELECT `evTEXT` FROM `events`'), 'evTEXT'));
check(!preg_grep('/harrow\b(?! cross)|administrator|\bstaff\b/i', $public), 'nowhere in public is there a word about who asked', array_values(preg_grep('/harrow\b(?! cross)|administrator|\bstaff\b/i', $public)));
check($one('SELECT COUNT(*) FROM `users` WHERE `money` < 0') === 0 && $one('SELECT COUNT(*) FROM `v4_hall_fund` WHERE `balance` < 0') === 0, 'and nothing is below nothing');

echo "\n" . ($failed === 0 ? 'all good' : "{$failed} failed") . "\n";
exit($failed === 0 ? 0 : 1);
