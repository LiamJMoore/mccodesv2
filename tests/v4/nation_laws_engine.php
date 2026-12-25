<?php
/**
 * LMCodes: the laws of the Dons (engine/mods/NationLaws.php): how one is put up, argued over and counted, what it does and to whom, that a player only ever gains by one, and what becomes of it when the table changes.
 * tests/v4/nation_laws.py runs this against a fresh game:  php tests/v4/nation_laws_engine.php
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
/** What is put up on a Sunday is put off until Monday, and nothing here is about that: late in the week this runs a little to the west or, when it is late there as well, on the far side of midnight. */
$zones = [date_default_timezone_get(), 'Etc/GMT+12', 'Etc/GMT-14'];
$left = [];
foreach ($zones as $z) {
    date_default_timezone_set($z);
    $left[$z] = turf_week_left();
}
date_default_timezone_set($left[$zones[0]] > 40 * 3600 ? $zones[0] : (string)array_search(max($left), $left, true));
if (($argv[1] ?? '') === 'pull') {                       // one of several hands on the same lever
    echo json_encode(nation_pull($argv[2], ['arg' => $argv[3], 'id' => (int)($argv[4] ?? 0)], 1));
    exit(0);
}
if (($argv[1] ?? '') === 'step') {
    echo json_encode(string_alone(fn (): int => nation_laws_step(time()), -1));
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
$errors = tempnam(sys_get_temp_dir(), 'nl');
ini_set('error_log', $errors);
$public = fn (): string => implode("\n", [...array_column($db->all('SELECT `line` FROM `v4_nation_log`'), 'line'), ...array_column($db->all('SELECT `line` FROM `v4_nation_marks`'), 'line'), ...array_column($db->all('SELECT `line` FROM `v4_power_log`'), 'line'), ...array_column($db->all('SELECT `text` FROM `v4_resident_news`'), 'text')]);

echo "# fourteen cities and a table\n";
$db->exec("UPDATE `settings` SET `conf_value` = '320' WHERE `conf_name` = 'resident_target'");
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
$set['resident_paused'] = '0';
resident_move_in(320);
firm_world();
$ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
$db->exec('UPDATE `users` SET `level` = 40, `money` = 900000, `signedup` = 1, `jail` = 0, `hospital` = 0, `gang` = 0 WHERE `userid` IN (1, 2, 3)');
$db->exec('UPDATE `users` SET `location` = 1 WHERE `userid` IN (1, 2)');
$db->exec('UPDATE `users` SET `location` = 7 WHERE `userid` = 3');
$week = turf_week();
$parties = array_keys(hall_parties());
$tempers = ['kind', 'cold', 'proud', 'sly', 'hot', 'nervy'];
/** A Don for every city but the last two: the first of the residents, by number, with parties and tempers in turn. Player 3 has the seventh. Cities 13 and 14 have a caretaker. */
$table = function (int $turn = 0, bool $player = true) use ($db, $ids, $parties, $tempers): void {
    $week = turf_week();
    $db->exec('DELETE FROM `v4_hall_terms`');
    foreach (range(1, 12) as $city) {
        $who = $city === 7 && $player ? 3 : $ids[$city + 20 * $turn];
        $db->run("INSERT INTO `v4_hall_terms` (`city`, `week`, `userid`, `promise`, `policy`, `party`, `score`, `outof`, `tax`, `tax_at`) VALUES (?, ?, ?, 'wage', 'wage', ?, 5, 10, 3, 1)", [$city, $week, $who, $city === 7 && $player ? '' : $parties[($city + $turn) % 5]]);
        $who === 3 || $db->exec('UPDATE `v4_residents` SET `temper` = ?, `home` = ? WHERE `userid` = ?', [$tempers[($city * 5 + $turn) % 6], $city, $who]);
    }
    hall_state(true);
};
/** A government of these parties, with the Don of $city at the head. */
$govern = function (int $city, array $with = ['gate', 'bell', 'lamp']) use ($db): int {
    $db->exec('DELETE FROM `v4_hall_gov`');
    $c = hall_state(true)[$city];
    $in = count(array_filter(dons_seats(), fn (array $s): bool => dons_with($s, [$c['term']['party'], ...$with])));
    $id = $db->insert('v4_hall_gov', ['week' => turf_week(), 'state' => 1, 'kind' => 'minority', 'party' => $c['term']['party'], 'partners' => implode(',', array_diff($with, [$c['term']['party']])), 'head' => $c['don'], 'seats' => $in, 'outof' => 12, 'began' => time(), 'formed' => time(), 'next' => time() + 9 * 86400]);
    nation_fresh();
    return $id;
};
/** So much time goes by for everything that has been put up. */
$ago = function (int $s) use ($db): void {
    foreach (['at', 'due', 'owed', 'began', 'until', 'ended'] as $k) {
        $db->exec("UPDATE `v4_nation_laws` SET `{$k}` = `{$k}` - ? WHERE `{$k}` > 0", [$s]);
    }
    $db->exec('UPDATE `v4_nation_votes` SET `due` = `due` - ?', [$s]);
    nation_laws_keep(time());
    nation_fresh();
};
/** Until there is nothing left to do now. Returns [how many looks, the longest of them in ms]. */
$tick = function (int $most = 60): array {
    $slow = 0.0;
    for ($n = 0; $n < $most; $n++) {
        nation_fresh();
        $t = hrtime(true);
        $next = nation_laws_step(time());
        $slow = max($slow, (hrtime(true) - $t) / 1e6);
        if ($next > time() + 31) {
            break;
        }
    }
    nation_fresh();
    return [$n, $slow];
};
$bill = fn (): array => nation_bill() ?? [];
$clean = function () use ($db): void {
    foreach (['v4_nation_laws', 'v4_nation_votes', 'v4_nation_letters', 'v4_nation_marks', 'v4_nation_city'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    setting_put('engine_nation_laws', '');
    nation_fresh();
};
/** A law in force without anybody having argued about it. */
$law = function (string $key, array $takes = [], int $days = 6, int $city = 2) use ($db): int {
    $id = $db->insert('v4_nation_laws', ['law' => $key, 'state' => 1, 'city' => $city, 'who' => (int)hall_state()[$city]['don'], 'name' => 'Somebody', 'week' => turf_week(), 'at' => time() - 90000, 'due' => time() - 100, 'began' => time() - 50, 'until' => time() + $days * 86400, 'takes' => (string)json_encode((object)$takes)]);
    nation_laws_keep(time());
    nation_fresh();
    return $id;
};
$players = fn (): array => ['users' => $db->all('SELECT * FROM `users` WHERE `user_level` <> 0 ORDER BY `userid`'), 'firms' => $db->all('SELECT * FROM `v4_firms` WHERE `npc` = 0 ORDER BY `id`'), 'fund' => $one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = 7'),
    'term' => $db->row('SELECT * FROM `v4_hall_terms` WHERE `city` = 7'), 'bags' => $db->all('SELECT * FROM `inventory` WHERE `inv_userid` IN (1, 2, 3, 4) ORDER BY `inv_id`')];
foreach ([1, 1, 2, 3, 4, 6, 7] as $i => $city) {            // some companies of residents
    $db->exec('UPDATE `users` SET `money` = 5000000, `level` = 45 WHERE `userid` = ?', [$ids[260 + $i]]);
    $f = firm_open($ids[260 + $i], ['garage', 'laundry', 'press'][$i % 3], 'Finch and Wren ' . chr(65 + $i));
    $db->exec('UPDATE `v4_firms` SET `npc` = 1, `city` = ?, `till` = 0 WHERE `id` = ?', [$city, $f['id']]);
}
nation_count(time());
$table();
foreach (hall_state() as $city => $c) {
    $db->run('INSERT INTO `v4_hall_fund` (`city`, `balance`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `balance` = VALUES(`balance`)', [$city, 200000 + 10000 * $city]);
}
nation_fresh();
$before = $players();
$db->exec('DELETE FROM `events`');
check(count(dons_seats()) === 12 && nation_player(7) && !nation_player(1), 'twelve Dons, and one of them is a player');

echo "\n# without a government\n";
$db->exec('DELETE FROM `v4_hall_gov`');
$tick();
check($bill() === [] && !nation_pull('law_bill', ['arg' => 'wage'], 1)['ok'] && nation_law('wage') === null, 'nobody puts anything up');
check(!nation_says('law_bill', ['a' => 7, 'arg' => 'wage'], 3)['ok'], 'and a player who is Don is told why');

echo "\n# somebody has an idea\n";
$gov = $govern(1);
$tick();
$b = $bill();
check($b !== [] && $b['player'] === 0 && isset(MCC_NLAWS[$b['law']]) && $b['due'] >= time() + 86400 - 5 && $b['due'] <= time() + array_sum(MCC_NLAW_TALKS), 'a resident puts up a bill, and there is a day at least', $b);
check(array_sum(array_column(nation_law_mind($b['law'], $b['city'], dons_seats()[$b['city']]), 1)) > 0, 'one that they like themselves');
check($one('SELECT COUNT(*) FROM `v4_nation_votes`') === 12 && $one('SELECT COUNT(*) FROM `v4_nation_votes` WHERE `side` <> 0') === 1, 'every Don has a line, and only one of them has voted');
$told = fn (): int => $one("SELECT COUNT(*) FROM `events` WHERE `evUSER` = 3 AND `evTEXT` LIKE '%you have a vote until%'");
$tick();
check($told() === 1 && $one('SELECT COUNT(*) FROM `events` WHERE `evUSER` <> 3') === 0, 'the player among them is told, once, and nobody else is');
check(!nation_pull('law_bill', ['arg' => 'wage'], 1)['ok'] && !nation_says('law_bill', ['a' => 7, 'arg' => 'wage'], 3)['ok'], 'one bill at a time');
$clean();
$many = $hands(4, 'pull', 'law_bill', 'works');
check(count(array_filter($many, fn (?array $r): bool => $r['ok'] ?? false)) === 1 && $one('SELECT COUNT(*) FROM `v4_nation_laws`') === 1, 'four hands on the lever make one bill', $many);
nation_fresh();

echo "\n# the argument\n";
$b = $bill();
check($b['law'] === 'works' && $b['player'] === 0, 'it is the one that was asked for, and a resident\'s own idea', $b);
$ago((int)(0.3 * ($b['due'] - $b['at'])));
$tick();
$half = $one('SELECT COUNT(*) FROM `v4_nation_votes` WHERE `said` > 0');
check($half >= 2 && $half < 11, 'some have spoken after a third of the time, and some have not', $half);
$b = $bill();
$ago((int)(0.28 * ($b['due'] - $b['at'])));
[$n, $slow] = $tick();
$v = nation_law_votes($b['id']);
check(count(array_filter($v, fn (array $v): bool => $v['player'] === 0 && $v['said'] === 0)) === 0 && $v[7]['said'] === 0, 'then all of them have, but for the player');
check(!array_filter($v, fn (array $v): bool => $v['player'] === 0 && ($v['score'] !== array_sum(array_column($v['why'], 1)) || ($v['score'] !== 0 && $v['side'] !== ($v['score'] <=> 0)))), 'everybody\'s side is the sum of their reasons', $v);
check($one("SELECT COUNT(*) FROM `v4_nation_log` WHERE `kind` = 'law_says'") >= 10, 'and every one of them can be read');
check($slow < 60, 'no look is long', $slow);
echo 'note  the longest look took ' . round($slow, 1) . " ms\n";

echo "\n# letters\n";
$free = $v[2]['who'] === $b['who'] ? 3 : 2;
check(nation_says('law_letter', ['id' => $b['id'], 'arg' => 'for'], 1)['ok'] && !nation_says('law_letter', ['id' => $b['id'], 'arg' => 'against'], 1)['ok'], 'anybody may write, once');
check(!nation_says('law_letter', ['id' => $b['id'], 'arg' => 'for'], 3)['ok'], 'a Don has a vote and needs no letter');
check(!nation_says('law_letter', ['id' => $b['id'] + 1, 'arg' => 'for'], 2)['ok'] && !nation_says('law_letter', ['id' => $b['id'], 'arg' => 'maybe'], 2)['ok'], 'nor is there one about nothing');
$db->exec('UPDATE `users` SET `signedup` = ? WHERE `userid` = 2', [time()]);
check(!nation_says('law_letter', ['id' => $b['id'], 'arg' => 'for'], 2)['ok'], 'whoever came today is not known yet');
$db->exec('UPDATE `users` SET `signedup` = 1 WHERE `userid` = 2');
/** The same count twice: with so many letters, and with everybody else as they are. */
$sides = function (array $score, int $letters) use ($db, $clean, $govern, $bill, $ago): array {
    $clean();
    $govern(1);
    nation_pull('law_bill', ['arg' => 'works'], 1);
    $b = $bill();
    foreach (nation_law_votes($b['id']) as $city => $v) {
        if ($city !== $b['city'] && $v['player'] === 0) {
            $s = $score[$city] ?? -4;
            $db->exec('UPDATE `v4_nation_votes` SET `said` = 1, `turned` = 1, `score` = ?, `side` = ?, `why` = ? WHERE `bill` = ? AND `city` = ?', [$s, $s <=> 0, firm_pack([['It was so', $s]]), $b['id'], $city]);
        }
    }
    for ($i = 0; $i < abs($letters); $i++) {
        $db->insert('v4_nation_letters', ['bill' => $b['id'], 'userid' => 1000 + $i, 'side' => $letters <=> 0, 'at' => time()]);
    }
    $db->exec('UPDATE `v4_nation_laws` SET `tries` = 2');
    $ago($b['due'] - time() + 1);
    nation_laws_step(time());
    nation_fresh();
    return nation_law_seen($b['id']);
};
$city = nation_law_friend('works');
$score = array_diff_key(array_fill_keys([1, 2, 3, 4, 5, 6, 8, 9, 10, 11, 12], 5), [$city => 0]);
$score = array_replace($score, array_combine(array_slice(array_keys($score), 0, 6), [-1, -1, -4, -4, -4, -4]));
$r = $sides($score, 0);
check([$r['yes'], $r['nay'], $r['stay'], $r['need'], $r['state']] === [5, 6, 1, 6, 2], 'five to six is not enough', $r);
check($told() >= 1 && $r['need'] === dons_need(11), 'the player who said nothing is not counted, neither way');
$r = $sides($score, 50);
check([$r['yes'], $r['nay'], $r['state']] === [6, 5, 1], 'fifty letters move one Don, and only one', $r);
$score[(int)array_search(-1, $score, true)] = -4;
$score[(int)array_search(-1, $score, true)] = -4;
$r = $sides($score, 50);
check([$r['yes'], $r['nay'], $r['state']] === [5, 6, 2], 'and nobody who has made up their mind', $r);

echo "\n# a player who is Don\n";
$clean();
$govern(1);
nation_pull('law_bill', ['arg' => 'wage'], 1);
$b = $bill();
check(!nation_says('law_vote', ['a' => 1, 'id' => $b['id'], 'arg' => 'for'], 3)['ok'] && !nation_says('law_vote', ['a' => 7, 'id' => $b['id'], 'arg' => 'for'], 1)['ok'], 'nobody votes from a chair that is not theirs');
$r = nation_says('law_vote', ['a' => 7, 'id' => $b['id'], 'arg' => 'against'], 3);
check($r['ok'] && $one('SELECT `side` FROM `v4_nation_votes` WHERE `city` = 7') === -1, 'they vote against it', $r);
$r = nation_says('law_vote', ['a' => 7, 'id' => $b['id'], 'arg' => 'for'], 3);
check($r['ok'] && $one('SELECT `side` FROM `v4_nation_votes` WHERE `city` = 7') === 1, 'and change their mind', $r);
$db->exec('UPDATE `v4_nation_votes` SET `side` = 1, `said` = 1, `score` = 9, `turned` = 1');
$ago($b['due'] - time() + 1);
check(!nation_says('law_vote', ['a' => 7, 'id' => $b['id'], 'arg' => 'against'], 3)['ok'], 'when the time is up it is too late');
nation_laws_step(time());
nation_fresh();
$l = nation_law('wage');
check($l !== null && $l['name'] === "The Day's Pay Act" && $l['until'] >= time() + MCC_NLAW_LASTS[0] * 86400 - 5 && $l['until'] <= time() + MCC_NLAW_LASTS[1] * 86400, 'it is law, for five to ten days', $l);
check(nation_law_in('wage', 1) && nation_law_in('wage', 7) && nation_law_in('wage', 14), 'it holds everywhere, and in the player\'s city because they voted for it');
check($one("SELECT COUNT(*) FROM `v4_nation_log` WHERE `kind` = 'law_pass' AND `weight` = 3") >= 1, 'and the city has heard');
$clean();
$id = $law('wage');
check(nation_law_in('wage', 1) && !nation_law_in('wage', 7), 'one they did not vote for does not hold there');
$user = fn (int $who, int $city): int => $db->exec('UPDATE `users` SET `location` = ? WHERE `userid` = ?', [$city, $who]);
$at = function (int $city, string $kind) use (&$ir): int {
    $ir['location'] = $city;
    return nation_law_bonus(1, $kind);
};
check($at(1, 'job_pay') === 3 && $at(7, 'job_pay') === 0 && $at(1, 'gym_gain') === 0 && $at(99, 'job_pay') === 0, 'a player has three in the hundred more where it holds, and nothing anywhere else');
check(nation_says('law_take', ['a' => 7, 'id' => $id, 'arg' => 'yes'], 3)['ok'] && $at(7, 'job_pay') === 3, 'the Don can have it all the same');
check(nation_says('law_take', ['a' => 7, 'id' => $id, 'arg' => 'no'], 3)['ok'] && $at(7, 'job_pay') === 0, 'and think better of it');
$law('school');
$law('ring');
foreach (MCC_NLAWS as $key => $x) {
    $n = $x['bonus'] ?? null;
    if ($n !== null && !($n[1] > 0 && $n[1] <= 3 && in_array($n[0], ['job_pay', 'gym_gain', 'exp_gain', 'jail_time', 'hospital_time'], true) && max(array_map(fn (array $p): int => $p['does'][$n[0]] ?? 0, MCC_HALL_POLICIES)) >= $n[1])) {
        check(false, "{$key} gives no more than a policy of the Hall does", $n);
    }
}
$db->insert('v4_nation_laws', ['law' => 'wage', 'state' => 6, 'began' => time(), 'until' => time() + 86400]);
nation_laws_keep(time());
nation_fresh();
hall_state();
$q = $db->num_queries;
$got = [$at(1, 'job_pay'), $at(1, 'exp_gain'), $at(1, 'gym_gain'), nation_law_in('wage', 1), nation_law_street(1), nation_law_protest(1), count(nation_law_trade(1)), count(nation_law_live())];
check(array_slice($got, 0, 3) === [3, 3, 3] && $db->num_queries === $q, 'never more than one law of a kind, and no page asks the database', [$got, $db->num_queries - $q]);

echo "\n# what it does\n";
$clean();
$id = [$law('open'), $law('order'), $law('street')];
check(nation_law_protest(1) === 60 && nation_law_protest(7) === 100 && nation_law_street(1) === 75 && nation_law_street(7) === 100, 'protests are smaller and Old Man Harrow has less of the street, but not in the player\'s city');
check(array_column(nation_law_trade(1), 1) === [5] && nation_law_trade(7) === [], 'trade is better for open gates');
$live = nation_law_live();
check(count($live) === 13 * 12 / 2 && !array_filter($live, fn (array $x): bool => in_array(7, [$x[0], $x[1]], true)), 'and thirteen cities get on better', count($live));
nation_count(time());
nation_fresh();
check(in_array('The gates are open between them', array_column(nation_why(1, 2), 0), true), 'which anybody can read');
$db->exec("UPDATE `v4_nation_laws` SET `takes` = '{\"7\":3}'");
nation_laws_keep(time());
$clean();
$law('toll', [7 => 3]);
check(array_column(nation_law_trade(2), 1) === [4, -6] && min([0, ...array_column(nation_law_trade(7), 1)]) === 0 && array_sum(array_column(nation_law_trade(7), 1)) > 0, 'a player who takes a law over has the good of it and none of the bad', [nation_law_trade(2), nation_law_trade(7)]);
nation_out_set(2, time() + 86400, time());
nation_fresh();
check(!nation_law_in('toll', 2) && nation_law_trade(2) === [], 'a city that has left has no part in it');
nation_out_set(2, 0, time());
nation_fresh();

echo "\n# out of the funds and into the tills\n";
$clean();
$id = $law('works', [7 => 3]);
$sum = fn (): int => $one('SELECT SUM(`balance`) FROM `v4_hall_fund`') + $one('SELECT SUM(`till`) FROM `v4_firms`');
$was = [$sum(), $db->all('SELECT `city`, `balance` FROM `v4_hall_fund` ORDER BY `city`')];
$tick();
$now = $db->all('SELECT `city`, `balance` FROM `v4_hall_fund` ORDER BY `city`');
$paid = array_filter(array_map(fn (array $x, array $y): array => [(int)$x['city'], (int)$x['balance'] - (int)$y['balance'], (int)$x['balance']], $was[1], $now), fn (array $x): bool => $x[1] !== 0);
check(count($paid) >= 3 && $sum() === $was[0], 'cities buy bricks, and every dollar is in a till', [$paid, $sum() - $was[0]]);
check(!array_filter($paid, fn (array $x): bool => $x[0] === 7 || $x[1] < 0 || $x[1] > ($x[2] - MCC_NATION_FLOOR) * .03 + 1), 'no more than three in the hundred of what a fund can spare, and nothing out of the player\'s');
check($one('SELECT `spent` FROM `v4_nation_laws` WHERE `id` = ?', [$id]) === array_sum(array_column($paid, 1)), 'and it is written down');
$anger = $one('SELECT `anger` FROM `v4_nation_city` WHERE `city` = 1');
check($anger === 95 && $one('SELECT COUNT(*) FROM `v4_nation_city` WHERE `city` = 7') === 0, 'people are a little easier for it, and the player\'s city is left alone', $anger);
$tick();
check($db->all('SELECT `city`, `balance` FROM `v4_hall_fund` ORDER BY `city`') === $now, 'once a day, however often it is looked at');
$ago(4 * 86400);
$tick();
check($one('SELECT `anger` FROM `v4_nation_city` WHERE `city` = 1') === 90, 'and days that nobody looked are not made up for');
$clean();
$id = $law('purse');
$db->exec('UPDATE `v4_hall_fund` SET `balance` = 900000 WHERE `city` = 7');
$db->exec('UPDATE `v4_hall_fund` SET `balance` = 500000 WHERE `city` = 5');
$db->exec('UPDATE `v4_hall_fund` SET `balance` = 50000 WHERE `city` = 9');
nation_fresh();
$tick();
check($one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = 5') === 490200 && $one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = 9') === 59800 && $one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = 7') === 900000, 'the fullest fund sends a little to the emptiest, and the player\'s has no part in it');
check($one('SELECT COUNT(*) FROM `v4_nation_marks` WHERE `a` = 5 AND `b` = 9 AND `points` = 3') === 1, 'which is remembered');
$db->exec('UPDATE `v4_hall_fund` SET `balance` = ? WHERE `city` = 7', [$before['fund']]);
$db->exec('UPDATE `v4_hall_terms` SET `tax` = 9 WHERE `city` IN (3, 4, 7)');
$db->run('INSERT INTO `v4_harrow_tax` (`city`, `week`, `own`) VALUES (4, ?, 2)', [turf_week()]);
$clean();
$law('cap', [7 => 3]);
$tick();
$tax = array_column($db->all('SELECT `city`, `tax` FROM `v4_hall_terms` WHERE `city` IN (3, 4, 7)'), 'tax', 'city');
check((int)$tax[3] === 4 && (int)$tax[4] === 2 && (int)$tax[7] === 9, 'residents who ask for more come down, players never pay more than before, and the player\'s cut is their own', $tax);
$db->exec('UPDATE `v4_hall_terms` SET `tax` = 3, `tax_at` = 1');

echo "\n# struck down, and made to last\n";
$clean();
$id = $law('order');
$bail = $law('bail');
$r = nation_pull('law_longer', ['id' => $bail, 'arg' => '4'], 1);
check($r['ok'] && nation_law('bail')['until'] > time() + 9 * 86400 && !nation_pull('law_longer', ['id' => $bail, 'arg' => '4'], 1)['ok'], 'four days more, once', $r);
$was = nation_cities()[3]['anger'];
$many = $hands(3, 'pull', 'law_strike', '', (string)$id);
nation_fresh();
$set['engine_nation_laws'] = (string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_nation_laws'");
check(count(array_filter($many, fn (?array $r): bool => $r['ok'] ?? false)) === 1 && nation_law('order') === null, 'it is struck down once', $many);
check(nation_cities()[3]['anger'] === $was + 90 && nation_cities()[7]['anger'] === MCC_NATION_ANGER, 'and what it kept down comes up, but not where a player is Don', [nation_cities()[3], $was]);
$r = nation_pull('law_strike', ['id' => $bail], 1);
check($r['ok'] && nation_law('bail') === null && $at(1, 'jail_time') === 3, 'what players had by a law they keep until its time would have been up', $r);
check(str_contains((string)nation_bar('law_bill', ['arg' => 'bail']), 'lately'), 'and nobody can bring it again for two weeks', nation_bar('law_bill', ['arg' => 'bail']));
$ago(15 * 86400);
check(nation_bar('law_bill', ['arg' => 'bail']) === null && $at(1, 'jail_time') === 0, 'after which it is all over');
$law('open');
check(str_contains((string)nation_bar('law_bill', ['arg' => 'toll']), 'opposite'), 'two laws that say the opposite do not go together');
$law('ring');
$law('school');
check(str_contains((string)nation_bar('law_bill', ['arg' => 'wage']), 'Three'), 'and three are enough');
$db->exec("UPDATE `v4_nation_laws` SET `player` = 1 WHERE `law` = 'ring'");
check(!nation_pull('law_strike', ['id' => nation_law('ring')['id']], 1)['ok'], 'one that a player put up is not struck down');
setting_put('engine_nation_laws', '');
nation_laws_step(time());
check(nation_law('ring') !== null, 'if the note on the wall is lost it is put back');
$db->exec("UPDATE `v4_nation_laws` SET `until` = ? WHERE `law` = 'open'", [time() - 1]);
$tick();
check(nation_law('open') === null && $one("SELECT `state` FROM `v4_nation_laws` WHERE `law` = 'open' ORDER BY `id` DESC LIMIT 1") === 4, 'and a law whose time is up is over');

echo "\n# to be rid of one\n";
$clean();
$id = $law('night', [], 9);
$r = nation_says('law_off', ['a' => 7, 'id' => $id], 3);
$b = $bill();
check($r['ok'] && $b['kind'] === 'end' && $b['player'] === 1 && $b['target'] === $id && $one('SELECT `side` FROM `v4_nation_votes` WHERE `city` = 7') === 1, 'a player who is Don asks the others to vote it away', $r);
$x = nation_law_mind('night', 5, dons_seats()[5]);
$y = nation_law_mind('night', 5, dons_seats()[5], ['id' => 1, 'kind' => 'end', 'city' => 5, 'gov' => 0]);
check($x && $y && array_filter($y, fn (array $w): bool => $w[1] === -$x[0][1]) !== [], 'whoever liked it is against being rid of it', [$x, $y]);
$db->exec('UPDATE `v4_nation_votes` SET `side` = 1, `said` = 1, `score` = 9, `turned` = 1');
$ago($b['due'] - time() + 1);
$tick(1);
check(nation_law('night') === null && $one('SELECT `state` FROM `v4_nation_laws` WHERE `id` = ?', [$id]) === 5, 'and it is gone');
check(!nation_says('law_bill', ['a' => 7, 'arg' => 'wage'], 3)['ok'], 'they have had their turn this week');
$db->exec("UPDATE `v4_nation_laws` SET `week` = '2000-W01'");
$r = nation_says('law_bill', ['a' => 7, 'arg' => 'wage'], 3);
check($r['ok'] && $bill()['who'] === 3 && $told() === $told(), 'and next week they may again', $r);
check(!nation_pull('law_strike', ['id' => $bill()['id']], 1)['ok'], 'nobody takes it off the table for them');

echo "\n# somebody has a word\n";
$clean();
$govern(1);
nation_pull('law_bill', ['arg' => 'school'], 1);
$b = $bill();
$ago((int)(0.57 * ($b['due'] - $b['at'])));
$db->exec('UPDATE `v4_nation_laws` SET `tries` = 2');
$tick();
$was = nation_law_votes($b['id']);
$ears = nation_law_ears($b, -1);
check(count($ears) > 0 && count($ears) <= 3 && !isset($ears[7]) && !isset($ears[$b['city']]), 'three ears at the most, and none of them a player\'s', array_keys($ears));
$r = nation_pull('law_lean', ['id' => $b['id'], 'arg' => 'against'], 1);
$is = nation_law_votes($b['id']);
$moved = array_filter($is, fn (array $v): bool => $v['score'] !== $was[$v['city']]['score']);
check($r['ok'] && array_keys($moved) === array_values(array_intersect(array_keys($is), array_keys($ears))) && !array_filter($moved, fn (array $v): bool => $v['score'] !== $was[$v['city']]['score'] - 3), 'each has one more reason, worth three', $r);
check(!nation_pull('law_lean', ['id' => $b['id'], 'arg' => 'for'], 1)['ok'], 'once for each bill');
$seen = fn (bool $staff): string => (string)json_encode(nation_law_cards($staff));
check(str_contains($seen(true), 'Somebody of yours') && !str_contains($seen(false), 'of yours') && !str_contains($seen(false), 'law_lean'), 'and only one page says who asked');
$ago(86400 * 2);
$tick(2);
$owed = $one('SELECT `owed` FROM `v4_nation_laws` WHERE `id` = ?', [$b['id']]);
check($owed > time(), 'after the count it may still come out', $owed);
$out = 0;                                                // some lunches are noticed and some are not: by the number of the bill, so enough numbers settle it
for ($i = 900001; $i < 900013; $i++) {
    $db->exec("UPDATE `v4_nation_votes` SET `bill` = ? WHERE `bill` = ?", [$i, $i === 900001 ? $b['id'] : $i - 1]);
    $db->exec("UPDATE `v4_nation_laws` SET `id` = ?, `owed` = 1 WHERE `id` = ?", [$i, $i === 900001 ? $b['id'] : $i - 1]);
    $n = $one("SELECT COUNT(*) FROM `v4_nation_log` WHERE `kind` = 'law_scandal'");
    nation_laws_step(time());
    $out += $one("SELECT COUNT(*) FROM `v4_nation_log` WHERE `kind` = 'law_scandal'") - $n;
}
check($out >= 1 && $out <= 11 && $one("SELECT COUNT(*) FROM `v4_nation_marks` WHERE `kind` = 'law' AND `points` = -8") >= $out, 'now and then it does, and two cities think less of each other', $out);

echo "\n# several hands at the count\n";
$clean();
$govern(1);
nation_pull('law_bill', ['arg' => 'wage'], 1);
$ago($bill()['due'] - time() + 1);
$n = $one("SELECT COUNT(*) FROM `v4_nation_log` WHERE `kind` IN ('law_pass', 'law_fail')");
$hands(4, 'step');
nation_fresh();
check($one("SELECT COUNT(*) FROM `v4_nation_log` WHERE `kind` IN ('law_pass', 'law_fail')") === $n + 1 && $bill() === [], 'the hands are counted once');

echo "\n# promises\n";
$clean();
$govern(1);
[$yes, $no, $kept, $broke] = [0, 0, 0, 0];
for ($i = 1; $i <= 24; $i++) {
    $db->exec('DELETE FROM `v4_nation_votes`');
    $db->exec('DELETE FROM `v4_nation_laws`');
    $id = $db->insert('v4_nation_laws', ['id' => 700 + $i, 'law' => 'ring', 'slot' => 'bill', 'city' => 1, 'who' => $ids[1], 'name' => 'Somebody', 'week' => turf_week(), 'at' => time() - 60000, 'due' => time() + 30000]);
    foreach (dons_seats() as $city => $s) {
        $n = $city === 1 ? 6 : ($city < 6 ? 3 : -2);
        $db->insert('v4_nation_votes', ['bill' => $id, 'city' => $city, 'who' => $s['who'], 'player' => (int)!$s['resident'], 'name' => 'Don', 'party' => $s['party'], 'side' => $s['resident'] ? $n <=> 0 : 0, 'score' => $s['resident'] ? $n : 0, 'why' => firm_pack([['It was so', $n]]), 'said' => $s['resident'] ? 1 : 0, 'turned' => $n > 0 ? 1 : 0]);
    }
    nation_laws_step(time());
    $v = array_values(array_filter(nation_law_votes($id), fn (array $v): bool => $v['deal'] !== ''));
    if (!$v) {
        $no++;
        continue;
    }
    $yes++;
    $v[0]['side'] === 1 && $v[0]['player'] === 0 || check(false, 'a promise brings a vote', $v);
    $db->exec("UPDATE `v4_nation_laws` SET `state` = 2, `slot` = NULL, `owed` = 1");
    $was = $one('SELECT COUNT(*) FROM `v4_nation_marks` WHERE `points` = -14');
    nation_laws_step(time());
    $one('SELECT COUNT(*) FROM `v4_nation_marks` WHERE `points` = -14') > $was ? $broke++ : $kept++;
}
check($yes >= 6 && $no >= 1 && $yes + $no === 24, 'some can be won over by a promise, and some cannot', [$yes, $no]);
check($kept >= 1 && $broke >= 1, 'and some promises are kept', [$kept, $broke]);

echo "\n# when the table changes\n";
$start = function (string $key = 'ring') use ($clean, $govern, $bill, $ago, $tick, $table): array {
    $clean();
    $table();
    $govern(1);
    nation_pull('law_bill', ['arg' => $key], 1);
    $b = $bill();
    $ago((int)(0.57 * ($b['due'] - $b['at'])));
    $tick();
    return $bill();
};
$b = $start();
$db->exec("UPDATE `v4_nation_laws` SET `week` = '2000-W01'");
$on = $law('night');
$tick(1);
check($bill() === [] && $one('SELECT `state` FROM `v4_nation_laws` WHERE `id` = ?', [$b['id']]) === 3 && nation_law('night') !== null, 'on Monday what was argued over is dropped, and what is law stays law');
$ends = [];
for ($i = 0; $i < 12 && count($ends) < 2; $i++) {        // the government falls: somebody carries it on, or nobody does
    $b = $start();
    $db->exec('UPDATE `v4_nation_laws` SET `gov` = 999999 WHERE `slot` = \'bill\'');
    $db->exec("UPDATE `v4_nation_votes` SET `party` = ? WHERE `city` = ?", [$b['party'], 2]);
    $db->exec("UPDATE `v4_nation_votes` SET `side` = 1, `score` = 9 WHERE `city` = ?", [2]);
    $tick(1);
    $r = nation_law_seen($b['id']);
    $ends[$r['state'] === 3 ? 'dropped' : ($r['state'] === 0 && $r['gov'] !== 999999 ? 'carried' : 'neither')] = true;
}
check(isset($ends['carried']) && !isset($ends['neither']), 'when the government falls a bill of its own is carried on by one of them, or dies', $ends);
$b = $start();
$db->exec("UPDATE `v4_nation_laws` SET `gov` = 999999, `party` = 'none'");
$tick(1);
check(nation_law_seen($b['id'])['state'] === 3, 'and it dies when there is nobody');
$b = $start();
$other = $b['city'] === 5 ? 6 : 5;
$n = $told();
$db->exec('UPDATE `v4_hall_terms` SET `userid` = 2 WHERE `city` = ?', [$other]);
nation_fresh();
$tick(1);
$v = nation_law_votes($b['id']);
check($v[$other]['who'] === 2 && $v[$other]['said'] === 0 && nation_law_seen($b['id'])['due'] >= time() + 86400 - 5, 'a player who has just been elected is asked, and has a day', $v[$other]);
check($one("SELECT COUNT(*) FROM `events` WHERE `evUSER` = 2 AND `evTEXT` LIKE '%you have a vote until%'") === 1 && $told() === $n, 'and is told, once');
$b = $start();
$db->exec('DELETE FROM `v4_hall_terms` WHERE `city` > 2');
nation_fresh();
$tick(1);
check(nation_law_seen($b['id'])['state'] === 3, 'with two Dons left there is nothing to argue about');

echo "\n# whoever will not have it gets up\n";
$gone = 0;
for ($i = 0; $i < 10 && $gone === 0; $i++) {
    $clean();
    $table(0, false);
    $gov = $govern(1, ['gate', 'door', 'bell', 'lamp', 'rate']);
    $db->exec("UPDATE `v4_hall_gov` SET `kind` = 'coalition'");
    $id = $db->insert('v4_nation_laws', ['id' => 5000 + $i, 'law' => 'cap', 'slot' => 'bill', 'city' => 1, 'who' => $ids[1], 'name' => 'Somebody', 'gov' => $gov, 'week' => turf_week(), 'at' => time() - 90000, 'due' => time() - 1]);
    foreach (dons_seats() as $city => $s) {
        $db->insert('v4_nation_votes', ['bill' => $id, 'city' => $city, 'who' => $s['who'], 'name' => 'Don', 'party' => $s['party'], 'side' => $s['party'] === dons_seats()[1]['party'] ? 1 : -1, 'score' => 5, 'said' => 1, 'turned' => 1]);
    }
    if (turf_week_left() >= 86400) {
        $tick(1);
        $gone = $one("SELECT COUNT(*) FROM `v4_hall_terms` WHERE `stance` = 'out'");
    }
}
check($gone === 1 && $one('SELECT `seats` FROM `v4_hall_gov` WHERE `id` = ?', [$gov]) === 11, 'a partner who voted against the government\'s own bill leaves its side of the table, and it is seen whether it stands', $gone);

echo "\n# the table, thirty times\n";
$n = ['passed' => 0, 'failed' => 0];
$which = [];
$db->exec('DELETE FROM `v4_harrow_tax`');
for ($i = 0; $i < 30; $i++) {
    $clean();
    $table($i % 10, false);
    $govern(1 + $i % 12, [array_keys(hall_parties())[$i % 5], array_keys(hall_parties())[($i + 2) % 5]]);
    $db->exec('ALTER TABLE `v4_nation_laws` AUTO_INCREMENT = ' . (10000 + 100 * $i));
    $db->insert('v4_nation_laws', ['law' => 'x', 'state' => 3, 'at' => time() - 20 * 86400]);
    nation_laws_step(time());
    nation_fresh();
    $b = $bill();
    if ($b) {
        $ago($b['due'] - time() + 1);
        $db->exec('UPDATE `v4_nation_laws` SET `tries` = 2');
        nation_laws_step(time());
        $r = nation_law_seen($b['id']);
        $n[$r['state'] === 1 ? 'passed' : 'failed']++;
        $which[$b['law']] = ($which[$b['law']] ?? 0) + 1;
    }
}
echo 'note  ' . json_encode($n) . ' of ' . json_encode($which) . "\n";
check(array_sum($n) >= 25 && $n['passed'] >= 4 && $n['failed'] >= 4 && count($which) >= 5, 'some pass and some do not, and it is not always the same one', [$n, $which]);

echo "\n# the page\n";
$b = $start('meeting');
$law('works');
$law('relief');
nation_fresh();
hall_state();
$q = $db->num_queries;
$cards = array_map(nation_card(...), nation_law_cards(false));
check($db->num_queries - $q <= 4 && count($cards) === 3, 'three cards for four questions at the most', $db->num_queries - $q);
check(count($cards[0]['list']) === 12 && $cards[0]['bar']['at'] >= 0 && $cards[0]['bar']['at'] <= 100 && str_contains((string)json_encode($cards[0]['list']), 'for years') || str_contains((string)json_encode($cards[0]['list']), 'For.') , 'the bill says who votes how, and why', $cards[0]['list']);
check(!$cards[0]['levers'] && array_column($cards[0]['says'], 0) === ['law_letter', 'law_letter'], 'and what somebody without a chair can do about it');
$userid = 3;
$cards = nation_law_cards(false);
check(array_column($cards[0]['says'], 0) === ['law_vote', 'law_vote', 'law_vote'] && in_array('law_take', array_column($cards[1]['says'], 0), true), 'and what a player with one can', $cards[0]['says']);
$userid = 1;
$db->exec('UPDATE `v4_nation_laws` SET `state` = 4, `slot` = NULL, `ended` = 5');
$q = $db->num_queries;
$past = nation_law_past(false);
check(count($past) >= 3 && $db->num_queries - $q <= 2 && !array_filter([...$cards, ...$past], fn (array $c): bool => $c['title'] === '' || $c['at'] !== 'laws'), 'what is over can be read as well');

echo "\n# nobody is worse off\n";
$after = $players();
foreach (['users', 'firms', 'fund', 'bags'] as $k) {
    $strip = fn (mixed $v): mixed => $k === 'users' ? array_map(fn (array $u): array => array_diff_key($u, ['new_events' => 1, 'location' => 1, 'laston' => 1]), $v) : $v;
    check($strip($after[$k]) === $strip($before[$k]), "no player has lost or gained anything they did not ask for: {$k}");
}
check(preg_match('/\b(staff|administrator|admin|lever|player|computer|script)\b/i', $public()) === 0, 'and nothing that anybody can read says who else had a hand in it', preg_match('/.*\b(staff|administrator|admin|lever|player|computer|script)\b.*/i', $public(), $m) ? $m[0] : '');
$long = array_filter(array_column($db->all("SELECT `line` FROM `v4_nation_log` WHERE `kind` LIKE 'law%'"), 'line'), fn (string $l): bool => strlen($l) > 190 || str_contains($l, '{') || preg_match('/^[a-z]/', $l) === 1 || !preg_match('/[.?!]$/', $l));
check(!$long, 'every line is a whole sentence', array_slice($long, 0, 3));
check(trim((string)file_get_contents($errors)) === '', 'and nothing has complained', substr((string)file_get_contents($errors), 0, 600));
unlink($errors);
echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
