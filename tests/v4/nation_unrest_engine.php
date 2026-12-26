<?php
/**
 * LMCodes: what a city does when it has had enough (engine/mods/NationUnrest.php): that every way out has its price, that no player is ever touched by it, and that it ends by itself.
 * tests/v4/nation_unrest.py runs this against a fresh game:  php tests/v4/nation_unrest_engine.php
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
    echo json_encode(nation_pull($argv[2], ['a' => (int)$argv[3], 'arg' => $argv[4] ?? ''], 1));
    exit(0);
}
if (($argv[1] ?? '') === 'say') {
    echo json_encode(nation_says('unrest_sign', ['id' => (int)$argv[2]], (int)$argv[3]));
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
$errors = tempnam(sys_get_temp_dir(), 'nu');
ini_set('error_log', $errors);

echo "# seven cities\n";
// Tuesday noon of the week it really is: terms are of this week, and no test hangs on the day it is run
$now = (int)strtotime('monday this week', time()) + 36 * 3600;
$week = turf_week();
$db->exec("UPDATE `settings` SET `conf_value` = '700' WHERE `conf_name` = 'resident_target'");
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
$set['resident_paused'] = '0';
while (count($ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'))) < 700 && ($tries = ($tries ?? 0) + 1) < 12) {
    resident_move_in(700);
}
$db->exec("UPDATE `users` SET `level` = 45, `money` = 40000, `jail` = 0, `hospital` = 0, `gang` = 0, `location` = 1 WHERE `user_level` = 0 AND `userid` IN (SELECT `userid` FROM `v4_residents`)");
$db->exec('UPDATE `v4_residents` SET `rival` = 0');
foreach (['v4_resident_sway', 'v4_hall_terms', 'v4_hall_gov', 'v4_hall_candidates', 'v4_big_covers', 'v4_big_pulse', 'v4_king_patrons'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}
$db->exec('UPDATE `v4_harrow` SET `rate` = 10, `heat` = 80 WHERE `id` = 1');
$cities = [1, 2, 3, 4, 5, 6, 7];
$of = [];
foreach ($ids as $i => $id) {
    $of[$cities[$i % 7]][] = $id;
}
foreach ($of as $c => $who) {
    $db->exec("UPDATE `v4_residents` SET `home` = {$c} WHERE `userid` IN (" . implode(',', $who) . ')');
}
$db->exec('INSERT IGNORE INTO `v4_hall_fund` (`city`) SELECT `cityid` FROM `cities`');
/** A resident sits down in a city: temper, party, clout and what else the term says. */
$sits = function (int $c, string $temper, string $party, int $clout = 300, array $more = []) use ($db, $of, $week): int {
    $don = $of[$c][0];
    hall_seat($c, $week);
    $db->exec('UPDATE `v4_residents` SET `temper` = ? WHERE `userid` = ?', [$temper, $don]);
    $db->exec('UPDATE `users` SET `jail` = 0, `hospital` = 0 WHERE `userid` = ?', [$don]);
    $db->exec('DELETE FROM `v4_resident_sway` WHERE `userid` = ?', [$don]);
    sway_give($don, $clout);
    $db->insert('v4_hall_terms', $more + ['city' => $c, 'week' => $week, 'userid' => $don, 'promise' => 'steady', 'policy' => 'steady', 'tax' => 4, 'tax_at' => time() - 2 * 86400, 'party' => $party, 'score' => 50, 'outof' => 100]);
    nation_fresh();
    return $don;
};
$anger = function (int $c, int $n) use ($db): void {
    $db->exec('INSERT INTO `v4_nation_city` (`city`, `anger`, `at`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `anger` = VALUES(`anger`)', [$c, $n, time()]);
    nation_fresh();
};
$is = function (int $c): int { nation_fresh(); return nation_cities()[$c]['anger']; };
$last = fn (): array => nation_unrest_unpack($db->row('SELECT * FROM `v4_nation_unrest` ORDER BY `id` DESC LIMIT 1'));
$row = fn (int $id): array => nation_unrest_unpack($db->row('SELECT * FROM `v4_nation_unrest` WHERE `id` = ?', [$id]));
/** The clock comes to this event, with every city counted already so that nothing else is due. */
$turn = function (int $id) use ($db, $row): array {
    $e = $row($id);
    $db->exec('INSERT INTO `v4_nation_grudge` (`city`, `at`, `why`, `st`) SELECT `cityid`, ?, \'[]\', \'[]\' FROM `cities` ON DUPLICATE KEY UPDATE `at` = VALUES(`at`)', [$e['next']]);
    nation_fresh();
    nation_unrest_step($e['next']);
    nation_fresh();
    return $row($id);
};
$clean = function () use ($db, &$set): void {
    foreach (['v4_nation_unrest', 'v4_nation_grudge', 'v4_nation_voices', 'v4_nation_city', 'v4_nation_marks', 'v4_nation_log', 'v4_strings', 'v4_hall_works'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    setting_put('engine_nation_unrest', '');
    setting_put('engine_nation_out', '');
    setting_put('engine_hall_snap', '');
    $db->exec("UPDATE `users` SET `jail` = 0, `hospital` = 0 WHERE `user_level` = 0");
    nation_fresh();
};
// the players: one is Don of city 7, one runs a garage in city 1, and one has asked for next week's office in city 2
$db->exec('UPDATE `users` SET `level` = 40, `money` = 9000000, `location` = 1, `jail` = 0, `hospital` = 0, `gang` = 0 WHERE `user_level` <> 0');
firm_world();
$mine = (int)firm_open(3, 'garage', 'Honest Motors')['id'];
$db->insert('v4_hall_terms', ['city' => 7, 'week' => $week, 'userid' => 2, 'promise' => 'wage', 'policy' => 'wage', 'tax' => 6, 'party' => 'rate', 'stance' => 'out', 'score' => 50, 'outof' => 100]);
$db->insert('v4_hall_candidates', ['week' => hall_next_week(), 'userid' => 3, 'city' => 2, 'pledge' => 'A lamp on every corner.', 'policy' => 'wage', 'deposit' => 1000, 'at' => time()]);
$db->insert('v4_hall_votes', ['week' => hall_next_week(), 'voter' => 1, 'city' => 2, 'candidate' => 3, 'at' => time()]);
$db->exec('UPDATE `v4_hall_fund` SET `balance` = 2100000');
$players = fn (): array => ['users' => $db->all('SELECT * FROM `users` WHERE `user_level` <> 0 ORDER BY `userid`'), 'bags' => $db->all('SELECT * FROM `inventory` WHERE `inv_userid` IN (SELECT `userid` FROM `users` WHERE `user_level` <> 0) ORDER BY `inv_id`'),
    'firm' => $db->all('SELECT * FROM `v4_firms` WHERE `npc` = 0 ORDER BY `id`'), 'term' => $db->all('SELECT * FROM `v4_hall_terms` WHERE `userid` IN (SELECT `userid` FROM `users` WHERE `user_level` <> 0)'), 'fund' => $db->row('SELECT * FROM `v4_hall_fund` WHERE `city` = 7'),
    'poster' => $db->all('SELECT * FROM `v4_hall_candidates` WHERE `userid` = 3'), 'votes' => $db->all('SELECT * FROM `v4_hall_votes` ORDER BY `voter`'), 'ledger' => $one('SELECT COUNT(*) FROM `v3_ledger` WHERE `userid` IN (SELECT `userid` FROM `users` WHERE `user_level` <> 0)'), 'events' => $one('SELECT COUNT(*) FROM `events`')];
$before = $players();
$same = function (string $when) use ($players, &$before): void {
    $is = $players();
    check($is === $before, "{$when}: no player has a dollar, a point, a post or a vote more or less", array_keys(array_filter($is, fn (mixed $v, string $k): bool => $v !== $before[$k], ARRAY_FILTER_USE_BOTH)));
};
foreach ([1, 2, 3, 4, 5, 6] as $c) {
    $sits($c, 'cold', $c < 5 ? 'rate' : 'gate');
}
check(count($ids) >= 700 && nation_player(7) && !nation_player(1) && nation_don(1)['who'] === $of[1][0] && $one('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1 AND `home` = 1') === 100, 'residents at home in seven cities, a Don in each, and a player for one', [count($ids), hall_state()[7]]);

echo "\n# what a city has against anybody\n";
$clean();
$sum = fn (int $c): int => array_sum(array_column(nation_unrest_causes($c, $now), 1));
$db->run("INSERT INTO `v4_big_pulse` (`city`, `since`, `at`, `why`, `mood`, `state`) VALUES (1, 1, ?, '[]', -72, 'slump')", [time()]);
big_pulses(true);
$plain = $sum(2) - (crc32('grumbles/2') % 7 - 3);
$bad = $sum(1) - (crc32('grumbles/1') % 7 - 3);
check($plain === 2 && $bad === 14, 'a cut of four is two points, a slump of seventy-two twelve more', [$plain, $bad]);
$db->exec("UPDATE `v4_hall_terms` SET `tax` = 9, `promise` = 'wage' WHERE `city` = 2");
nation_fresh();
check($sum(2) - $plain - (crc32('grumbles/2') % 7 - 3) === 15, 'a cut of nine and a broken poster are fifteen more', nation_unrest_causes(2, $now));
$db->transaction(fn () => nation_unrest_flag(2, 'martyrs', 5, $now));
$db->transaction(fn () => nation_unrest_flag(7, 'martyrs', 5, $now));
check(nation_unrest_has(2, 'martyrs', $now) && !nation_unrest_has(2, 'martyrs', $now + 6 * 86400) && !nation_unrest_has(7, 'martyrs', $now), 'it remembers martyrs for five days, and the city of a player has none');
$n = 0;
for ($i = 0; $i < 14; $i++) {
    nation_unrest_step($now + 60 * $i);
}
$counted = $one('SELECT COUNT(*) FROM `v4_nation_grudge` WHERE `at` > 0');
check($counted === 13 && $one('SELECT COUNT(*) FROM `v4_nation_grudge` WHERE `city` = 7') === 0 && $is(2) === 100 + 10 * intdiv(nation_anger_goes(2) - 100, 100) + (nation_anger_goes(2) - 100) % 100 / 10, 'one city at a time counts, a player\'s never does, and the sum is what its anger grows by', [$counted, $is(2), nation_anger_goes(2), nation_anger_why(2)]);
$was = $is(2);
nation_unrest_step($now + 900);
check($is(2) === $was, 'and not again the same morning');
nation_unrest_step($now + 8 * 86400);
check($is(2) <= $was + 60 && nation_anger_why(2) !== [] && nation_anger_why(7) === [], 'a week in which nobody looked is one count', [$was, $is(2)]);

echo "\n# a protest, and what the Don makes of it\n";
$clean();
$don = $sits(1, 'kind', 'lamp', 50, ['tax' => 8]);
$db->run('INSERT INTO `v4_harrow_tax` (`city`, `week`, `own`) VALUES (1, ?, 6)', [$week]);
$anger(1, 760);
$id = nation_protest_start(1, 'cut', $now);
$e = $row($id);
check($id > 0 && $e['size'] === 19 && $e['who'] > 0 && in_array($e['who'], $of[1], true) && $e['about'] === 'cut' && nation_protest_start(1, '', $now) === 0, 'a hundred people live there and nineteen march, one of them by name; and one protest is enough', $e);
$minds = nation_unrest_minds($e, $now);
$e = $turn($id);
nation_fresh();
$c = hall_state()[1];
check($e['how'] === 'gave' && $e['ended'] > 0 && $c['tax'] === 5 && $c['own'] === 5 && $is(1) === 640 && nation_unrest_has(1, 'gave', $now), 'a kind Don gives in: eight becomes five, players who paid six pay five, and the street has learned something', [$e, $c['tax'], $c['own'], $is(1), $minds]);
$sits(1, 'kind', 'lamp', 50, ['tax' => 9]);
$db->run('INSERT INTO `v4_harrow_tax` (`city`, `week`, `own`) VALUES (1, ?, 2)', [$week]);
nation_fresh();
[$what] = $db->transaction(fn (): array => nation_unrest_give(1, 'cut', $now));
nation_fresh();
check($what !== null && hall_state()[1]['tax'] === 6 && hall_state()[1]['own'] === 2, 'where players paid two they go on paying two', [$what, hall_state()[1]['tax'], hall_state()[1]['own']]);
$fund = $one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = 1');
[$what] = $db->transaction(fn (): array => nation_unrest_give(1, 'work', $now));
nation_fresh();
$left = nation_unrest_room(1, $now);
$paid = $fund - $one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = 1');
check($what !== null && $paid === 50000 && $left === 159000 && hall_state()[1]['works'] === ['legal'] && nation_unrest_room(1, $now + 86400) === 204000, 'a public work is paid for out of the fund, inside a tenth of it a day', [$what, $paid, $left]);

$clean();
$don = $sits(2, 'hot', 'gate', 300);
$anger(2, 480);
$id = nation_protest_start(2, 'work', $now);
$e = $turn($id);
check($e['phase'] === 'police' && $e['st']['round'] === false && $e['st']['cell'] === true && $one('SELECT `jail` FROM `users` WHERE `userid` = ?', [$e['who']]) >= 60 && $is(2) === 560 && nation_unrest_has(2, 'martyrs', $now), 'a hot one sends the police: whoever spoke is in a cell, and there is a song', $e);
$e = $turn($id);
check($e['ended'] > 0 && in_array($e['how'], ['police', 'strike'], true) && nation_unrest_open(2)['kind'] ?? ($e['how'] === 'police'), 'and it ends in a grudge or in a strike', [$e, nation_unrest_open(2)]);
$db->insert('v4_big_pulse', ['city' => 2, 'since' => 1, 'at' => time(), 'why' => '[]', 'mood' => 60, 'state' => 'boom']);
big_pulses(true);
check(nation_unrest_police_bar(2) !== null, 'the police do not really go round where trade booms, since players are paid by it');
$db->exec('DELETE FROM `v4_big_pulse` WHERE `city` = 2');
big_pulses(true);

$clean();
$g1 = $db->insert('gangs', ['gangNAME' => 'The Alder Boys (residents)', 'gangPREF' => 'A', 'gangDESC' => '', 'gangRESPECT' => 200, 'gangPRESIDENT' => $of[2][40], 'gangVICEPRES' => $of[2][41], 'gangCAPACITY' => 20, 'gangAMENT' => '', 'gangMONEY' => 600000]);
$db->insert('v4_gang', ['gang' => $g1, 'week' => $week]);
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` IN (?, ?, ?)', [$g1, $of[2][40], $of[2][41], $of[2][42]]);
$db->insert('v4_resident_gangs', ['gang' => $g1, 'charter' => 'testA', 'city' => 2, 'made' => time() - 30 * 86400, 'feud' => time() + 9 * 86400, 'size' => 6, 'members' => 3, 'near' => 45, 'due' => time() + 9 * 86400]);
$db->insert('v4_big_covers', ['firm' => 999999, 'gang' => $g1, 'city' => 2, 'rate' => 3, 'since' => time(), 'next' => time() + 9 * 86400]);
check(nation_unrest_police_bar(2) === null, 'a gang of residents takes envelopes there: somebody to call on', nation_unrest_police_bar(2));
$anger(2, 480);
$e = $turn(nation_protest_start(2, 'work', $now));
check($e['st']['round'] === true && big_cracked(2) && nation_police(2, $now + 3600), 'and the police go round, as they do', $e);
$db->exec('UPDATE `v4_big_pulse` SET `crack` = 0');
$gang = $one('SELECT `gang` FROM `users` WHERE `userid` = 1');
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 1', [$g1]);
big_pulses(true);
check(nation_unrest_police_bar(2) !== null, 'but not where a player is in that gang');
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 1', [$gang]);
$db->exec('DELETE FROM `v4_big_covers`');
$db->exec('DELETE FROM `v4_resident_gangs`');
$db->exec('UPDATE `users` SET `gang` = 0 WHERE `gang` = ?', [$g1]);

$clean();
nation_count(time());
$n = nation_deal_make('toll', 1, 2, 5, 5, 'There is a price on the bridge.', time());
$db->exec('DELETE FROM `v4_nation_city`');
nation_fresh();
$why = [array_column(nation_unrest_causes(1, $now), 1, 2), array_column(nation_unrest_causes(2, $now), 1, 2)];
check(($why[0]['toll'] ?? 0) === 4 && ($why[1]['deal'] ?? 0) === 4, 'a toll is held against the Don who asks for it, and counts where it is paid', $why);
[$what] = $db->transaction(fn (): array => nation_unrest_give(1, 'toll', time()));
nation_fresh();
check($what !== null && nation_deal(1, 2, 'toll') === null && $db->transaction(fn (): array => nation_unrest_give(1, 'toll', time()))[0] === null, 'and it is dropped when they shout for it', $what);
$GLOBALS['mcc_nation_kept']['war'] = ['id' => 77, 'a' => 1, 'b' => 2, 'ended' => $now - 3600, 'how' => 'won', 'won' => 2, 'st' => [], 'phase' => 'over'];
$db->transaction(fn () => nation_unrest_count(1, $now));
$GLOBALS['mcc_nation_kept']['war'] = ['id' => 77, 'a' => 1, 'b' => 2, 'ended' => $now - 3600, 'how' => 'won', 'won' => 2, 'st' => [], 'phase' => 'over'];
$db->transaction(fn () => nation_unrest_count(2, $now));
check(nation_unrest_has(1, 'lost', $now) && !nation_unrest_has(2, 'lost', $now) && in_array(12, array_column(nation_unrest_weak(1, $now), 1), true), 'a war that was lost is remembered where it was lost', [nation_grudge(1), nation_grudge(2)]);

$clean();
$war = (int)$db->transaction(fn () => nation_war_start(3, 4, '', time()));
nation_fresh();
$row_ = nation_war_unpack($db->row('SELECT * FROM `v4_nation_wars` WHERE `id` = ?', [$war]));
$row_['st']['hosts'] = [5 => 4];
$db->exec('UPDATE `v4_nation_wars` SET `st` = ? WHERE `id` = ?', [json_encode($row_['st']), $war]);
nation_fresh();
$why = array_map(fn (int $c): array => array_column(nation_unrest_causes($c, $now), 1, 2), [3, 5, 6]);
check(($why[0]['war'] ?? 0) === 12 && ($why[1]['flood'] ?? 0) === 3 && !isset($why[2]['war']) && !isset($why[2]['flood']), 'a war weighs on whoever has it, and a little on whoever takes people in', $why);
[$what] = $db->transaction(fn (): array => nation_unrest_give(3, 'peace', time()));
check($what !== null && $one("SELECT COUNT(*) FROM `v4_nation_marks` WHERE `kind` = 'street' AND `points` = 10") === 1 && $db->transaction(fn (): array => nation_unrest_give(5, 'peace', time()))[0] === null, 'peace: a letter goes to the other side, and a city without a war has none to stop', $what);
$db->exec('DELETE FROM `v4_nation_wars`');
$db->insert('v4_nation_laws', ['law' => 'open', 'state' => 1, 'city' => 5, 'name' => 'Somebody', 'week' => $week, 'at' => time() - 90000, 'due' => time() - 100, 'began' => time() - 50, 'until' => time() + 3 * 86400, 'takes' => (string)json_encode((object)[])]);
$db->transaction(fn () => nation_laws_keep(time()));
$sits(3, 'cold', 'gate');
nation_fresh();
$on = nation_law_in('open', 3);
[$what] = $db->transaction(fn (): array => nation_unrest_give(3, 'law', time()));
check($on ? nation_unrest_law(3) === 'The Open Borders Act' && $what !== null : nation_unrest_law(3) === '' && $what === null, 'a law is minded where it is in force, by a party that would not have had it', [$on, nation_unrest_law(3), $what]);
check($on && nation_unrest_law(1) === '', 'and not by one that likes it', [$on, nation_unrest_law(1)]);
$db->exec('DELETE FROM `v4_nation_laws`');
$db->transaction(fn () => nation_laws_keep(time()));

$clean();
$don = $sits(3, 'sly', 'door', 500);
$anger(3, 360);
$id = nation_protest_start(3, 'work', $now);
$e = $turn($id);
check($e['phase'] === 'talks', 'a sly one asks them in', $e);
$e = $turn($id);
$p = nation_grudge(3)['st']['promise'] ?? null;
check($e['how'] === 'talks' && $p !== null && $p[0] === 'work' && $p[2] === $don && $is(3) === 300, 'and promises something for the day after tomorrow', [$e, $p, $is(3)]);
$db->transaction(function () use ($now, $don, $db): void {              // one who cannot keep it: the fund is empty
    $db->exec('UPDATE `v4_hall_fund` SET `balance` = 0 WHERE `city` = 3');
    nation_fresh();
    nation_unrest_promise(3, ['work', $now, $don], $now);
});
check($is(3) === 360 && nation_unrest_has(3, 'broken', $now + 86400) && sway_of($don) === 492 && !isset(nation_grudge(3)['st']['promise']) && nation_unrest_weak(3, $now) !== [], 'who does not keep it has five bad days, and is weaker for it', [$is(3), nation_grudge(3), sway_of($don)]);
$db->exec('UPDATE `v4_hall_fund` SET `balance` = 2100000 WHERE `city` = 3');

$clean();
$don = $sits(4, 'proud', 'lamp', 300);
$anger(4, 400);
$db->transaction(fn () => nation_unrest_flag(4, 'broken', 5, $now));
$id = nation_protest_start(4, 'work', $now);
$e = $turn($id);
check($e['phase'] === 'waits' && $e['size'] === 8, 'a proud one whom nobody believes waits for rain, and a third of them go home', $e);
$e = $turn($id);
check($e['how'] === 'tired' && $is(4) === 360 && sway_of($don) === 294 && nation_unrest_tired(4, 'protest', $now + 2 * 86400) && nation_unrest_tired(4, 'protest', $now + 4 * 86400) === false, 'which tires both', [$e, $is(4), sway_of($don)]);
$db->exec('UPDATE `v4_hall_terms` SET `ousted` = 1 WHERE `city` = 4');
$clean();
$id = nation_protest_start(4, '', $now);
$e = $turn($id);
check($e['phase'] === 'waits' && nation_unrest_minds($e, $now) === ['waits' => [['Nobody is in who could answer', 1]]], 'where nobody has the office nobody answers', $e);
$sits(4, 'cold', 'rate');
$same('after the protests');

echo "\n# a player's city\n";
$clean();
$anger(7, 990);
check(nation_protest_start(7, '', $now) === 0 && nation_strike_start([7], $now) === 0 && nation_coup_start(7, $now) === 0 && nation_leave_start(7, $now) === 0, 'nothing begins there, whoever asks');
$no = array_map(fn (string $k, string $arg): bool => nation_pull($k, ['a' => 7, 'arg' => $arg], 1)['ok'], ['unrest_protest', 'unrest_strike', 'unrest_plot', 'unrest_vote', 'unrest_calm', 'unrest_calm', 'unrest_stir', 'unrest_home'], ['any', 'one', '', '', 'feast', 'band', 'fire', '']);
check(!in_array(true, $no, true) && $is(7) === 990 && $one('SELECT COUNT(*) FROM `v4_nation_unrest`') === 0, 'nor by any lever', $no);
$anger(6, 800);
$id = nation_strike_start([6, 5], $now);
$out = $sits(5, 'cold', 'gate');
check($id > 0 && count(nation_unrest()) === 2 && nation_street(6, $now) === 40 && nation_street(7, $now) === 100, 'two cities strike, and the street there brings forty in a hundred', nation_unrest());
$db->exec('UPDATE `v4_hall_terms` SET `userid` = 3 WHERE `city` = 6 AND `week` = ?', [$week]);        // a player has the office now
$db->transaction(fn () => nation_out_set(6, $now + 6 * 86400, $now));
nation_fresh();
check(count(nation_unrest()) === 1 && nation_unrest_trade(6, $now) === [], 'a player takes the office: nothing is said about it from that moment');
nation_unrest_step($now + 60);
nation_fresh();
nation_unrest_step($now + 90);
nation_fresh();
$e = $row($id);
check($e['how'] === 'quiet' && !nation_out(6, $now) && nation_street(6, $now) === 100 && nation_cities()[6]['out_until'] === 0 && nation_unrest_open(5) !== null, 'it ends quietly, the city is back at the table, and the other one goes on', [$e, nation_cities()[6]]);
$db->exec('UPDATE `v4_hall_terms` SET `userid` = ? WHERE `city` = 6 AND `week` = ?', [$of[6][0], $week]);
$same('and');

echo "\n# a general strike\n";
$clean();
$don = $sits(1, 'proud', 'gate', 300);
$db->exec('UPDATE `v4_hall_fund` SET `balance` = 100000 WHERE `city` = 1');
$anger(1, 700);
$id = nation_strike_start([1], $now, 'work');
$e = $row($id);
check($e['ends'] - $now >= 86400 && $e['ends'] - $now <= 2 * 86400 && $e['size'] === 75 && sway_of($don) === 292 && array_sum(array_column(nation_unrest_trade(1, $now), 1)) === -16 && nation_strike_start([1], $now) === 0, 'a day or two, three in four of them, and trade is sixteen points worse', $e);
$e = $turn($id);
check($e['ended'] === 0 && $e['next'] === $e['ends'], 'some way in, a proud Don with an empty fund looks at the shutters and shuts the curtains', $e);
$e = $turn($id);
check($e['how'] === 'tired' && $is(1) === 590 && nation_unrest_has(1, 'beaten', $e['ended']) && sway_of($don) === 282 && nation_street(1, $e['ended']) === 100, 'the soup runs out, and they will remember that they got nothing', [$e, $is(1)]);
$sits(1, 'kind', 'lamp', 50, ['tax' => 6]);
$clean();
$anger(1, 760);
$id = nation_strike_start([1], $now, 'cut');
$e = $turn($id);
check($e['how'] === 'deal' && hall_state()[1]['tax'] === 3 && $is(1) === 560, 'a kind one signs', $e);
$db->exec('UPDATE `v4_hall_fund` SET `balance` = 2100000 WHERE `city` = 1');
$clean();
$r = $hands(4, 'pull', 'unrest_strike', '2', 'all');
nation_fresh();
$on = nation_unrest();
check(count(array_filter(array_column($r, 'ok'))) === 1 && count($on) === 6 && count(array_unique(array_column($on, 'grp'))) === 1 && !in_array(7, array_column($on, 'city'), true), 'four hands call it everywhere at once: six cities stop, once, and not the player\'s', [$r, array_column($on, 'city')]);
check($one('SELECT COUNT(*) FROM `v4_nation_log` WHERE `weight` = 3') === 1, 'one line on the Wire for all of them');
$cards = nation_unrest_cards(true);
check(count(array_filter($cards, fn (array $c): bool => $c['id'] > 0)) === 1 && count($cards[0]['cities']) === 6, 'and one card', $cards[0]);
$r = nation_pull('unrest_settle', ['id' => $on[0]['grp']], 1);
nation_fresh();
check($r['ok'] && nation_unrest() === [] && nation_unrest_told() === [], 'settled in one go', $r);
$same('after the strikes');

echo "\n# a plot\n";
$clean();
$don = $sits(1, 'cold', 'door', 40, ['tax' => 5, 'policy' => 'port', 'promise' => 'port']);
$db->run('INSERT INTO `v4_harrow_tax` (`city`, `week`, `own`) VALUES (1, ?, 3)', [$week]);
$db->run("INSERT INTO `v4_harrow_policy` (`city`, `week`, `own`) VALUES (1, ?, 'school')", [$week]);
$db->exec("UPDATE `v4_residents` SET `temper` = 'cold' WHERE `home` = 1 AND `userid` <> ?", [$don]);
$db->exec("UPDATE `v4_residents` SET `temper` = 'hot', `trade` = 'docks' WHERE `userid` = ?", [$of[1][9]]);
sway_give($of[1][9], 180);
sway_give($of[1][11], 900);
$db->insert('v4_king_patrons', ['userid' => 1, 'climber' => $of[1][11], 'since' => time()]);          // a player stands behind the strongest of them
$anger(1, 850);
check(nation_coup_bar(1, $now) === null, 'the Don can be got at', nation_coup_bar(1, $now));
check(nation_coup_bar(1, $now + 5 * 86400) !== null && nation_coup_start(1, $now + 5 * 86400 - 43200) === 0, 'but not in the last day of a week');
setting_put('engine_hall_snap', '9:' . $now . ':' . ($now + 600) . ':' . ($now + 3600) . ':3');
check(nation_coup_bar(1, $now) !== null && nation_leave_bar(1, $now) !== null, 'nor while an election is on');
setting_put('engine_hall_snap', '');
$db->insert('v4_king_patrons', ['userid' => 3, 'climber' => $don, 'since' => time()]);
check(nation_coup_bar(1, $now) !== null && nation_coup_start(1, $now) === 0, 'nor one a player stands behind');
$db->exec('DELETE FROM `v4_king_patrons` WHERE `userid` = 3');
$g = (int)$db->insert('v4_hall_gov', ['week' => $week, 'state' => 1, 'kind' => 'coalition', 'party' => 'door', 'partners' => 'rate,gate', 'head' => $don, 'seats' => 6, 'outof' => 7, 'began' => time(), 'formed' => time(), 'next' => time() + 86400, 'line' => '']);
$db->exec("UPDATE `v4_hall_terms` SET `stance` = '' WHERE `city` = 7");
nation_fresh();
check(nation_coup_bar(1, $now) !== null && nation_leave_bar(1, $now) !== null, 'nor where a government with a player in it could fall by it');
$db->exec("UPDATE `v4_hall_terms` SET `stance` = 'out' WHERE `city` = 7");
nation_fresh();
$id = nation_coup_start(1, $now);
$e = $row($id);
check($id > 0 && $e['who'] === $of[1][9] && $e['name'] !== '' && !str_contains($e['name'], '(') && count($e['st']['backers']) >= 2 && !in_array($of[1][11], array_column($e['st']['backers'], 'who'), true), 'the hot one who counts for something begins, with at least two behind, and nobody whom a player stands behind', $e);
$o = nation_coup_odds($e, $now);
check($o['odds'] === max(5, min(90, array_sum(array_column($o['why'], 1)))) && $o['odds'] > 50, 'the odds are the sum of what is written there', $o);
$staff = nation_unrest_cards(true)[0];
$open = nation_unrest_cards(false)[0];
check($staff['bar']['at'] === $o['odds'] && !str_contains((string)json_encode($open), $e['name']) && !isset($open['bar']) && ($open['levers'] ?? []) === [], 'the staff reads who and how likely, and the street only that it is quiet', [$staff['bar'], $open]);
$r = nation_pull('unrest_warn', ['id' => $id], 1);
nation_fresh();
check($r['ok'] && nation_coup_odds($row($id), $now)['odds'] === max(5, min(90, array_sum(array_column($o['why'], 1)) - 30)) && !nation_pull('unrest_warn', ['id' => $id], 1)['ok'], 'a warning takes thirty off it, once', $r);
$r = nation_pull('unrest_back', ['id' => $id], 1);
nation_fresh();
check($r['ok'] && nation_coup_odds($row($id), $now)['odds'] === max(5, min(90, array_sum(array_column($o['why'], 1)) - 10)) && !nation_pull('unrest_back', ['id' => $id], 1)['ok'], 'a lorry puts twenty on it, once', $r);
$e = $turn($id);
$e = $turn($id);
check($e['phase'] === 'night' && $e['ended'] === 0, 'whispers, heads, and a night', $e);
/** What is written down decides: another hour of beginning is another end. */
$fate = function (int $id, bool $wins) use ($db, $row): void {
    $e = $row($id);
    $odds = nation_coup_odds($e, $e['next'])['odds'];
    for ($b = $e['began']; (crc32("coup/{$id}/{$e['city']}/{$b}") % 100 < $odds) !== $wins; $b++);
    $db->exec('UPDATE `v4_nation_unrest` SET `began` = ? WHERE `id` = ?', [$b, $id]);
};
$paid = [hall_state()[1]['own'], hall_state()[1]['own_policy']];
$fate($id, true);
$e = $turn($id);
$c = hall_state()[1];
$t = $c['term'];
check($e['how'] === 'took' && $c['don'] === $of[1][9] && nation_don(1)['who'] === $of[1][9] && (int)$t['ousted'] === 0 && $t['promise'] === $t['policy'] && $t['party'] === resident_party('docks', 'hot') && $t['soul'] === '' && (int)$t['tax_at'] > 0, 'it comes off: a term like any other, until Monday', [$e, $t]);
check([$c['own'], $c['own_policy']] === [min($paid[0], resident_cut($of[1][9], (string)$t['party'], 'hot')), $paid[1]] && $c['tax'] === $c['own'] && $one('SELECT COUNT(*) FROM `v4_harrow_tax` WHERE `city` = 1') + $one('SELECT COUNT(*) FROM `v4_harrow_policy` WHERE `city` = 1') === 0, 'players keep the policy they went by and pay no more than they did, and nothing of the last one is left on the desk', [$paid, $c['own'], $c['own_policy'], $c['tax']]);
$gov = $db->row('SELECT * FROM `v4_hall_gov` WHERE `id` = ?', [$g]);
check((int)$gov['head'] !== $don || (int)$gov['state'] === 2, 'and whoever was at the head of the table is not any more', $gov);
check(sway_of($don) === 0 && nation_unrest_has(1, 'taken', $now) && $is(1) === 600, 'nobody voted for it, and the city knows', [sway_of($don), $is(1)]);
$db->exec("DELETE FROM `v4_hall_gov`");
$clean();
$don = $sits(1, 'cold', 'gate', 300);
$anger(1, 720);
$id = nation_coup_start(1, $now);
$turn($id);
$turn($id);
$fate($id, false);
$who = $row($id)['who'];
$e = $turn($id);
check($e['how'] === 'foiled' && $e['st']['cell'] === true && $one('SELECT `jail` FROM `users` WHERE `userid` = ?', [$who]) >= 300 && hall_state()[1]['don'] === $don && sway_of($don) === 320 && nation_unrest_has(1, 'strong', $now) && $is(1) === 640, 'it does not: the plotter has a cell, and the Don sleeps better', [$e, sway_of($don), $is(1)]);
$clean();
$id = nation_coup_start(1, $now);
$db->exec('UPDATE `v4_hall_terms` SET `userid` = 3 WHERE `city` = 1');
nation_fresh();
$term = $db->row('SELECT * FROM `v4_hall_terms` WHERE `city` = 1');
nation_unrest_step($now + 86400);
check($row($id)['how'] === 'quiet' && $db->row('SELECT * FROM `v4_hall_terms` WHERE `city` = 1') === $term, 'a player who gets the office in the middle of one never hears of it', $row($id));
$db->exec('UPDATE `v4_hall_terms` SET `userid` = ? WHERE `city` = 1', [$don]);
nation_fresh();
$clean();
$id = nation_coup_start(1, $now);
$db->insert('v4_lodgings', ['resident' => $row($id)['who']] + array_diff_key(array_fill_keys(array_column($db->all('SHOW COLUMNS FROM `v4_lodgings`'), 'Field'), 1), ['id' => 1]));
$e = $turn($id);
check($e['how'] === 'nothing', 'a plotter who has a player\'s room by then thinks better of it', $e);
$db->exec('DELETE FROM `v4_lodgings`');
/** What happens to the plotter just before the night, and what the plot came to: it would have come off. */
$gone = function (string $sql, string $back) use ($db, $clean, $anger, $turn, $row, $fate, $of, $now): array {
    $clean();
    $anger(1, 720);
    $id = nation_coup_start(1, $now);
    $turn($id);
    $turn($id);
    $fate($id, true);
    $who = $row($id)['who'];
    $db->exec(str_replace('{who}', (string)$who, $sql));
    $cell = (int)$db->value('SELECT `jail` FROM `users` WHERE `userid` = ?', [$who]);
    $e = $turn($id);
    $out = [$e['how'], (int)$db->value('SELECT `jail` FROM `users` WHERE `userid` = ?', [$who]) === $cell, hall_state()[1]['don'] === $of[1][0]];
    $db->exec(str_replace('{who}', (string)$who, $back));
    return $out;
};
$was = array_map(fn (array $x): array => $gone(...$x), ['bed' => ['UPDATE `users` SET `hospital` = 30 WHERE `userid` = {who}', 'UPDATE `users` SET `hospital` = 0 WHERE `userid` = {who}'], 'cell' => ['UPDATE `users` SET `jail` = 30 WHERE `userid` = {who}', 'UPDATE `users` SET `jail` = 0 WHERE `userid` = {who}'],
    'away' => ['UPDATE `users` SET `location` = 3 WHERE `userid` = {who}', 'UPDATE `users` SET `location` = 1 WHERE `userid` = {who}'], 'moved' => ['UPDATE `v4_residents` SET `home` = 3 WHERE `userid` = {who}', 'UPDATE `v4_residents` SET `home` = 1 WHERE `userid` = {who}']]);
check(array_unique($was, SORT_REGULAR) === ['bed' => ['nothing', true, true]], 'a plotter in a bed, in a cell, in another city or with another home takes nothing, and it comes to nothing', $was);
$clean();
$anger(1, 720);
$id = nation_coup_start(1, $now);
$db->exec('UPDATE `users` SET `hospital` = 30 WHERE `userid` = ?', [$row($id)['who']]);
check($db->transaction(fn (): bool => nation_coup_takes($row($id), $now)) === false && hall_state(true)[1]['don'] === $of[1][0], 'and it is asked again when the door is open', $row($id));
$clean();
nation_grudge_keep(1, ['strong' => 5], [["The Don of Saint-R\xe9my has it", 7, 'x']], $now);
check(nation_grudge(1)['why'] === [["The Don of Saint-R\xe9my has it", 7, 'x']] && nation_grudge(1)['st'] === ['strong' => 5], 'a city with an accent in its name is remembered as it is written', nation_grudge(1));
$clean();
$same('after the plots');

echo "\n# leaving\n";
$clean();
foreach ([1, 2, 3, 4, 5, 6] as $c) {
    $sits($c, 'cold', $c < 5 ? 'rate' : 'gate');
}
$g = (int)$db->insert('v4_hall_gov', ['week' => $week, 'state' => 1, 'kind' => 'coalition', 'party' => 'gate', 'partners' => 'rate', 'head' => $of[5][0], 'seats' => 6, 'outof' => 7, 'began' => time(), 'formed' => time(), 'next' => time() + 86400, 'line' => '']);
$sits(2, 'proud', 'bell');
$db->exec("UPDATE `v4_residents` SET `temper` = 'proud' WHERE `home` = 2");
$db->exec("UPDATE `v4_residents` SET `temper` = 'nervy' WHERE `home` = 3");
$anger(2, 800);
$anger(3, 120);
$id = nation_leave_start(2, $now);
$e = $row($id);
check($id > 0 && $e['st']['yes'] + $e['st']['no'] >= 98 && nation_leave_share($e) > 55 && nation_unrest_cards(false)[0]['bar']['at'] === nation_leave_share($e) && count($e['st']['claims']) === 2, 'the angry and proud would go, and the page shows the count', $e['st']);
$no = nation_leave_poll(['id' => 1, 'city' => 3, 'signs' => 0, 'calm' => 0]);
check($no['yes'] < $no['no'], 'the calm and nervous would not', $no);
$n = 0;
while ($e['phase'] === 'ballot' && $e['ended'] === 0 && $n++ < 6) {
    $e = $turn($id);
}
check($n === 3 && $e['phase'] === 'out' && nation_out(2, $now + 5 * 86400) && !isset(dons_seats(true)[2]) && nation_street(2, $e['st']['left']) === 50 && $is(2) === 650, 'three looks later it is out: no chair at the table, and half of its street', [$n, $e, $is(2)]);
check((int)$db->value('SELECT `outof` FROM `v4_hall_gov` WHERE `id` = ?', [$g]) === 6 && $one('SELECT `state` FROM `v4_hall_gov` WHERE `id` = ?', [$g]) === 1, 'the Dons have counted their chairs');
nation_fresh();
$live = nation_unrest_live();
check(count($live) === 5 && !in_array(2, array_column($live, 1), true), 'and those who govern the rest think less of it', $live);
$id2 = nation_protest_start(2, 'work', $now + 86400);
check($id2 > 0, 'people there can still march');
$db->exec("DELETE FROM `v4_nation_unrest` WHERE `id` = ?", [$id2]);
nation_fresh();
$n = 0;
while ($e['ended'] === 0 && $n++ < 40) {
    $e = $turn($id);
}
check($e['how'] === 'back' && $e['ended'] - $e['st']['left'] <= 8 * 86400 && $e['ended'] - $e['st']['left'] >= 3 * 86400 && !nation_out(2) && isset(dons_seats(true)[2]) && in_array($e['st']['terms'], ['fee', 'sorry', 'asis'], true), 'about a week later it is back, on terms', [$n, $e]);
$anger(3, 120);
$id = nation_leave_start(3, $now);
for ($i = 0; $i < 3; $i++) {
    $e = $turn($id);
}
check($e['how'] === 'stays' && !nation_out(3, $now), 'the other city votes to stay', $e);
$db->exec("UPDATE `v4_residents` SET `temper` = 'hot' WHERE `home` = 4");
$anger(4, 900);
$id = nation_leave_start(4, $now);
$db->exec("UPDATE `v4_hall_terms` SET `stance` = '', `party` = 'rate' WHERE `city` = 7");
nation_fresh();
for ($i = 0; $i < 3; $i++) {
    $e = $turn($id);
}
check($e['how'] === 'late' && !nation_out(4, $now), 'a player sits behind the government by the time they count: the vote is put off', $e);
$db->exec("UPDATE `v4_hall_terms` SET `stance` = 'out' WHERE `city` = 7");
$db->exec('DELETE FROM `v4_hall_gov`');
$same('after the votes');

echo "\n# what somebody can say, and the levers\n";
$clean();
$anger(1, 400);
$id = nation_protest_start(1, 'work', time());
$r = $hands(4, 'say', (string)$id, '3');
check(count(array_filter(array_column($r, 'ok'))) === 1 && $row($id)['signs'] === 1, 'four clicks are one sign', $r);
nation_fresh();
check(nation_says('unrest_calm', ['id' => $id], 1)['ok'] && !nation_says('unrest_calm', ['id' => $id], 3)['ok'] && $row($id)['calm'] === 1, 'somebody else asks for calm, and whoever has had their say has had it');
check(!nation_says('unrest_sign', ['id' => $id + 99], 1)['ok'], 'nobody can carry a sign at nothing');
$same('having had their say');
nation_fresh();
$settled = nation_pull('unrest_settle', ['id' => $id], 1)['ok'];
nation_fresh();
check(nation_unrest_past(true)[0]['tag'] === 'Settled' && nation_unrest_past(false)[0]['tag'] === 'Blew over' && in_array(nation_unrest_past(false)[0]['line'], array_map(fn (string $l): string => strtr($l, ['{city}' => city_name($row($id)['city']), '{who}' => $row($id)['name']]), (require 'engine/nation/unrest.php')['unrest_late']), true), 'only the room reads that it was settled', nation_unrest_past(false)[0]);
check($settled && $row($id)['how'] === 'settled' && !nation_pull('unrest_settle', ['id' => $id], 1)['ok'], 'it is settled, once');
$db->exec("UPDATE `users` SET `money` = 5000000 WHERE `userid` = ?", [$of[1][30]]);
$shop = firm_open($of[1][30], 'garage', 'Finch Garage');
$db->exec("UPDATE `v4_firms` SET `npc` = 1, `city` = 1, `till` = 0, `opened` = ? WHERE `id` = ?", [time() - 20 * 86400, $shop['id']]);
$anger(1, 500);
$sums = fn (): int => $one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = 1') + $one('SELECT `till` FROM `v4_firms` WHERE `id` = ?', [$shop['id']]);
$was = [$sums(), $one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = 1')];
$r = nation_pull('unrest_calm', ['a' => 1, 'arg' => 'feast'], 1);
$is2 = [$sums(), $one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = 1')];
check($r['ok'] && $is2[0] === $was[0] && $was[1] - $is2[1] === 60000 && $is(1) === 380 && !nation_pull('unrest_calm', ['a' => 1, 'arg' => 'feast'], 1)['ok'], 'a feast goes out of the fund and into a till, to the dollar, and calms them', [$r, $was, $is2, $is(1)]);
nation_count(time());
$r = nation_pull('unrest_calm', ['a' => 2, 'arg' => 'band'], 1);
check($r['ok'] && $one("SELECT COUNT(*) FROM `v4_nation_marks` WHERE `kind` = 'band' AND `points` = -12") === 1, 'a borrowed band is held against them', $r);
$r = nation_pull('unrest_stir', ['a' => 3, 'arg' => 'list'], 1);
check($r['ok'] && $is(3) === 280 && nation_unrest_has(3, 'stirred', time()), 'a list on a door is a hundred and eighty points', [$r, $is(3)]);
$r = nation_pull('unrest_vote', ['a' => 3], 1);
check($r['ok'], 'a vote can be held', $r);
nation_fresh();
$r = nation_pull('unrest_plot', ['a' => 4], 1);
check(turf_week_left() > 2 * 86400 + 7300 ? $r['ok'] : !$r['ok'], 'a plot can be begun early enough in the week, and not later', $r);
$db->transaction(fn () => nation_out_set(5, time() + 86400, time()));
nation_fresh();
$r = nation_pull('unrest_home', ['a' => 5], 1);
check($r['ok'] && !nation_out(5), 'a city can be brought home', $r);
$public = implode("\n", array_column($db->all('SELECT `line` FROM `v4_nation_log` UNION ALL SELECT `line` FROM `v4_power_log` UNION ALL SELECT `text` FROM `v4_resident_news`'), 'line'));
check(!preg_match('/administrator|\bstaff\b|\bgame\b|player|\{\w+\}|unrest_/i', $public), 'nothing the street reads says who asked for it, or has a hole in it', preg_match('/.*(administrator|\bstaff\b|\bgame\b|player|\{\w+\}|unrest_).*/i', $public, $m) ? $m : '');
$same('after the levers');

echo "\n# a week of it by itself\n";
$clean();
$db->exec("UPDATE `v4_residents` SET `temper` = ELT(1 + `userid` % 6, 'kind', 'nervy', 'sly', 'cold', 'hot', 'proud')");
foreach ([1, 2, 3, 4, 5, 6] as $i => $c) {
    $sits($c, ['hot', 'sly', 'proud', 'kind', 'cold', 'nervy'][$i], ['gate', 'door', 'bell', 'lamp', 'rate', 'rate'][$i], 60, ['tax' => 9]);
}
$db->exec('UPDATE `v4_harrow` SET `rate` = 28, `heat` = 700 WHERE `id` = 1');
harrow(true);
$from = $now - 35 * 3600;
$most = 0;
$ms = [];
for ($t = $from; $t < $from + 6 * 86400; ) {
    if (($t - $from) % 21600 < 300) {
        foreach ([1, 2, 3, 4, 5, 6, 7] as $c) {
            nation_anger($c, 25);                        // whatever else is on their minds
        }
    }
    nation_fresh();
    harrow(true);
    $began = hrtime(true);
    $next = nation_unrest_step($t);
    $ms[] = (hrtime(true) - $began) / 1e6;
    $most = max($most, $one('SELECT COUNT(*) FROM `v4_nation_unrest` WHERE `ended` = 0'));
    $t = max($t + 120, min($next, $t + 1800));
}
$kinds = array_column($db->all('SELECT `kind`, COUNT(*) AS `n` FROM `v4_nation_unrest` GROUP BY `kind`'), 'n', 'kind');
check(array_sum($kinds) >= 6 && ($kinds['protest'] ?? 0) >= 3 && $most <= 12, 'angry cities do something about it by themselves', $kinds);
echo '      ' . json_encode([$kinds, array_column($db->all('SELECT CONCAT(`kind`, "/", `how`) AS `k`, COUNT(*) AS `n` FROM `v4_nation_unrest` GROUP BY `kind`, `how`'), 'n', 'k')]) . "\n";
check($one('SELECT COUNT(*) FROM `v4_nation_unrest` WHERE `city` = 7') === 0, 'and the player\'s city does not');
check($one("SELECT COUNT(*) FROM `v4_nation_log` WHERE `weight` = 3") <= 14, 'without filling the Wire', $one("SELECT COUNT(*) FROM `v4_nation_log` WHERE `weight` = 3"));
sort($ms);
check($ms[intdiv(count($ms) * 9, 10)] < 25, 'and nine steps in ten are short', [round($ms[intdiv(count($ms), 2)], 1), round($ms[intdiv(count($ms) * 9, 10)], 1), round(end($ms), 1)]);
$db->exec('UPDATE `v4_nation_unrest` SET `next` = ? WHERE `ended` = 0 AND `phase` <> \'out\'', [$t - 9 * 86400]);
for ($i = 0; $i < 20; $i++) {
    nation_fresh();
    nation_unrest_step($t + 120 * $i);
}
check($one("SELECT COUNT(*) FROM `v4_nation_unrest` WHERE `ended` = 0 AND `next` < ?", [$t]) === 0, 'what nobody came to see has blown over', $db->all("SELECT * FROM `v4_nation_unrest` WHERE `ended` = 0"));
nation_fresh();
$asks = function (callable $do) use ($db): int {             // how many questions a page puts to the database for it
    nation_fresh();
    $n = fn (): int => (int)$db->row("SHOW SESSION STATUS LIKE 'Questions'")['Value'];
    $was = $n();
    $do();
    return $n() - $was - 1;
};
$n = [$asks(fn () => nation_unrest_cards(true)), $asks(fn () => nation_unrest_past(true)), $asks(fn () => nation_unrest_trade(1)), $asks(nation_unrest_live(...)), $asks(fn () => nation_street(1))];
check($n[0] <= 4 && $n[1] <= 2 && $n[2] <= 1 && $n[3] <= 2 && $n[4] === 0, 'the pages ask the database four things at most, and Old Man Harrow\'s street nothing', $n);
$bad = array_filter([...nation_cards(true, 'cards', 'unrest'), ...nation_cards(false, 'cards', 'unrest'), ...nation_cards(true, 'past', 'unrest'), ...nation_cards(false, 'past', 'unrest')], fn (array $c): bool => $c['title'] === '' || !is_string($c['line']) || strlen($c['line']) > 255
    || ($c['bar'] !== null && ($c['bar']['at'] < 0 || $c['bar']['at'] > 100)) || array_filter($c['why'], fn (mixed $w): bool => !is_string($w[0]) || !is_int($w[1])) || array_filter($c['levers'], fn (array $l): bool => !isset($GLOBALS['mcc_nation_levers'][$l[0]])) || array_filter($c['says'], fn (array $l): bool => !isset($GLOBALS['mcc_nation_says'][$l[0]])));
check($bad === [] && array_filter(nation_unrest_cards(false), fn (array $c): bool => ($c['levers'] ?? []) !== []) === [], 'every card has the shape the page wants, and none for the street has a lever', $bad);
$same('at the end of the week');
$log = trim((string)file_get_contents($errors));
unlink($errors);
check($log === '', 'nothing was written to the error log', $log);
echo "\n" . ($failed ? "{$failed} failed" : 'all good') . "\n";
exit($failed ? 1 : 0);
