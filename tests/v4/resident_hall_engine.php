<?php
/**
 * LMCodes: residents at City Hall, below the pages: the ballot, the vote, the count, the office and the government. tests/v4/resident_hall.py runs this against a game with 1000 residents:  php tests/v4/resident_hall_engine.php
 * The election is held at noon on days of the week before this one, so it does not matter when the test is run.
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
$failed = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $failed;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : "\n      " . substr((string)json_encode($detail, JSON_PARTIAL_OUTPUT_ON_ERROR), 0, 600)) . "\n";
    $failed += $ok ? 0 : 1;
}
$one = fn (string $sql, array $p = []): int => (int)$db->value($sql, $p, 0);

/* the words */
$parties = hall_parties();
$stump = hall_stump();
$bad = [];
foreach ($parties as $key => $p) {
    count($p['runs']) === 2 && !array_diff($p['runs'], array_keys(MCC_HALL_POLICIES)) && !array_diff($p['builds'], array_keys(MCC_HALL_WORKS)) && $p['builds'] && strlen($key) <= 12 && $p['cut'] >= 0 && $p['cut'] <= MCC_HALL_TAX_MAX || $bad[] = $key;
    foreach ($parties as $other => $o) {
        $key === $other || (hall_between($key, $other) === hall_between($other, $key) && abs(hall_between($key, $other)) <= 2) || $bad[] = "{$key}/{$other}";
    }
}
check(count($parties) === 5 && !$bad && count(array_unique(array_column($parties, 'name'))) === 5, 'five parties, each with two policies, works it likes and a view of the others', $bad);
$in = $bad = [];
foreach (array_keys(resident_words()['trades']) as $trade) {
    foreach (array_keys(resident_words()['tempers']) as $temper) {
        $in[resident_party($trade, $temper)][] = "{$trade} {$temper}";
        foreach (range(1, 40) as $id) {
            $cut = resident_cut($id, resident_party($trade, $temper), $temper);
            $cut >= 0 && $cut <= MCC_HALL_TAX_MAX && in_array(resident_policy($id, $trade, $temper, resident_party($trade, $temper)), hall_party(resident_party($trade, $temper))['runs'], true) || $bad[] = [$trade, $temper, $cut];
        }
    }
}
check(count($in) === 5 && min(array_map(count(...), $in)) >= 10 && !$bad, 'every trade and temper has a party, none is empty, and all of them keep to the limits of the office', array_map(count(...), $in));
$bad = array_filter(array_merge(...array_values($stump['says']), ...array_values($stump['trades'])), fn (string $s): bool => strlen($s) > MCC_HALL_PLEDGE_LENGTH || !mb_check_encoding($s, 'ASCII') || trim($s) === '');
check(!$bad && !array_diff_key(MCC_HALL_POLICIES, $stump['says']) && count(array_unique(array_merge(...array_values($stump['says'])))) >= 60, 'plenty of pledges for each policy, and all of them fit a poster', $bad);

/* what players are promised */
$week = hall_next_week();
$bad = [];
$me = ['userid' => 2, 'username' => 'me', 'policy' => 'wage', 'pledge' => 'x', 'party' => '', 'at' => 900, 'votes' => 1];
$her = ['userid' => 3, 'username' => 'her', 'votes' => 0] + $me;
$them = array_map(fn (int $i): array => ['userid' => 100 + $i, 'username' => "R{$i} (resident)", 'policy' => 'curfew', 'pledge' => 'x', 'party' => 'gate', 'at' => $i, 'votes' => 0], range(1, 6));
foreach (array_keys(hall_words()['cities']) as $city) {
    $k = array_keys(hall_crowds($city));
    $all = ['u101' => 4765];
    $r = hall_count($city, $week, [...$them, $me], [], [$k[0] => [2 => 9], $k[1] => [2 => 9], $k[2] => [101 => 90], $k[3] => [101 => 90]], 7, $all);
    $r['won']['key'] === 'u2' || $bad[] = [$city, 'one vote and two crowds'];
    $r = hall_count($city, $week, [...$them, ['votes' => 2] + $me, ['votes' => 1] + $her], [], [], 7, ['u3' => 4000, 'u101' => 700]);
    $r['won']['key'] === 'u2' || $bad[] = [$city, 'two votes to one'];
    $r = hall_count($city, $week, [...$them, ['votes' => 10] + $me], [], array_fill_keys($k, [101 => 90]), 7, $all);
    $r['won']['key'] === 'u2' && $r['total'] === 33 && $r['bloc'] === 3 || $bad[] = [$city, 'ten players', $r['total']];
    $r = hall_count($city, $week, [...$them, ['votes' => 1] + $me, ['votes' => 1] + $her], [], [$k[0] => [2 => 9], $k[1] => [3 => 9]], 7, ['u2' => 10, 'u3' => 90]);
    $r['won']['key'] === 'u3' || $bad[] = [$city, 'a tie is what they are for'];
    // one who votes for themself, does nothing for anybody and has a fifth of the residents
    $r = hall_count($city, $week, [...$them, $me], [], [$k[0] => [101 => 9], $k[1] => [102 => 9], $k[2] => [103 => 9], $k[3] => [104 => 9]], 7, ['u2' => 1000, 'u101' => 1300, 'u102' => 1200]);
    $r['won'] !== null && $r['won']['resident'] && reset($r['posters'])['key'] === 'u2' || $bad[] = [$city, 'nobody gets in on their own vote', $r['won']['key'] ?? null];
    $r = hall_count($city, $week, $them, [], [], 7, $all);
    $r['won']['key'] === 'u101' && $r['bloc'] === MCC_HALL_BLOC_ALONE && count($r['posters']) === 6 || $bad[] = [$city, 'among themselves'];
}
check(!$bad && MCC_HALL_BLOC <= MCC_HALL_VOTE, 'in every city your own vote and two crowds beat any resident, whatever thousands of them want; what players vote is never overturned, and a tie of theirs is broken', $bad);
$x = hall_share(12, ['a' => 5, 'b' => 3, 'c' => 1]);
check(array_sum($x) === 12 && $x['a'] > $x['b'] && $x['b'] > $x['c'] && hall_share(3, []) === [], 'the bloc is shared out as they voted, and nothing is lost', $x);

/* the talks: nothing but arithmetic */
$seat = fn (string $party, bool $resident = true, string $stance = '', int $who = 0): array => ['city' => 'X', 'who' => $who, 'called' => $resident ? "N{$who} (resident)" : "N{$who}", 'resident' => $resident, 'party' => $party, 'stance' => $stance, 'share' => 30];
$t = [1 => $seat('gate', who: 11), 2 => $seat('gate', who: 12), 3 => $seat('gate', who: 13), 4 => $seat('rate', who: 14), 5 => $seat('door', who: 15)];
$d = dons_talk($t, '2031-W01', 0);
check($d['party'] === 'gate' && $d['kind'] === 'alone' && $d['partners'] === [], 'a party with a majority governs alone', $d);
check(dons_head($t, 'gate', [], [12 => 90, 11 => 5]) === 2, 'and the best known of its residents has the head of the table');
$t = [1 => $seat('gate', who: 11), 2 => $seat('gate', who: 12), 3 => $seat('rate', who: 13), 4 => $seat('door', who: 14), 5 => $seat('lamp', who: 15), 6 => $seat('bell', who: 16)];
$agreed = $short = $sour = 0;
foreach (range(1, 60) as $w) {
    foreach (range(0, MCC_DONS_ROUNDS) as $n) {
        $d = dons_talk($t, "2031-X{$w}", $n);
        if ($d['kind'] !== '') {
            count(array_filter($t, fn (array $s): bool => dons_with($s, [$d['party'], ...$d['partners']]))) >= 4 && !in_array($d['party'], $d['partners'], true) || $short++;
            $agreed++;
            break;
        }
    }
    foreach (range(0, 20) as $n) {
        $d = dons_talk($t, "2031-X{$w}", $n, ['gate/rate']);
        $sour += in_array('gate', $x = [$d['party'], ...$d['partners']], true) && in_array('rate', $x, true) ? 1 : 0;
    }
}
check($agreed >= 40 && $short === 0, 'otherwise some of them come to terms, most weeks, and have a majority when they do', [$agreed, $short]);
check($sour === 0, 'two who fell out do not sit down together again');
check(dons_talk($t, '2031-W01', 0, [], true)['kind'] !== '', 'and if nobody can agree the largest goes ahead');
$t = [1 => $seat('gate', who: 11), 2 => $seat('gate', who: 12), 3 => $seat('', false, '', 2), 4 => $seat('door', who: 14), 5 => $seat('door', who: 15)];
$d = dons_talk($t, '2031-W01', 0, ['gate/door']);
check($d['kind'] === '' && $d['waits'] === [2 => 'N2'], 'a player who has said nothing is waited for, by name', $d);
$t[3]['stance'] = 'out';
check(dons_talk($t, '2031-W01', 0, ['gate/door'])['waits'] === [], 'and not once they have said they stay out');
$t[3]['stance'] = 'chair';
$d = dons_talk($t, '2031-W01', 0, ['gate/door']);
check($d['kind'] === 'coalition' && dons_head($t, $d['party'], $d['partners'], [11 => 999, 14 => 999]) === 3, 'one chair can tip it, and whoever has that chair can ask for the head of the table', $d);
$t[4]['party'] = $t[5]['party'] = 'gate';
check(dons_head($t, 'gate', [], [11 => 999]) !== 3, 'but not where it can do without them');
$t[3]['party'] = 'gate';
check(dons_head($t, 'gate', [], [11 => 999]) === 3, 'unless they are in the leading party, where a player who asks goes before any resident');

/* a week of it, last week, with a thousand residents */
$monday = strtotime('monday this week noon') - 7 * 86400;
$at = fn (int $day): int => strtotime("+{$day} days", $monday);
$this_week = hall_next_week($at(2));
check($this_week === turf_week(), 'the week before this one elects the Dons of this one', [$this_week, turf_week()]);
foreach (['candidates', 'votes', 'favour', 'polls', 'terms', 'gov'] as $x) {
    $db->exec("DELETE FROM `v4_hall_{$x}`");
}
$db->exec("DELETE FROM `v4_power_log` WHERE `field` = 'hall'");
$db->exec('UPDATE `users` SET `signedup` = ? WHERE `userid` IN (SELECT `userid` FROM `v4_residents`)', [$monday - 30 * 86400]);
$db->exec('UPDATE `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` SET `u`.`hospital` = 0, `u`.`jail` = 0, `u`.`location` = `r`.`home`, `u`.`money` = GREATEST(`u`.`money`, 60000)');
$set['engine_hall_residents'] = '9999-W01';
check(hall_nominate(1, $at(1)) === [] && hall_poll_city(1, $at(1)) === [], 'an election that began before they could take part is left as it was');
$set['engine_hall_residents'] = $set['engine_hall_new'] = '2020-W01';
$was = array_column($db->all('SELECT `userid`, `money` FROM `users`'), 'money', 'userid');
$most = 0;
foreach (range(1, 7) as $i) {
    foreach (range(1, 14) as $city) {
        $most = max($most, count(hall_nominate($city, $at(1))));
    }
}
$up = $db->all('SELECT `c`.*, `u`.`username`, `u`.`money`, `u`.`level`, `r`.`trade`, `r`.`temper`, `r`.`home` FROM `v4_hall_candidates` AS `c` INNER JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `c`.`userid`');
check(count($up) >= 20 && $most <= MCC_HALL_R_AT_ONCE, 'residents put up posters, a couple at a time', [count($up), $most]);
$bad = array_filter($up, fn (array $c): bool => $c['level'] < MCC_HALL_STAND_LEVEL || (int)$c['deposit'] !== MCC_HALL_DEPOSIT || (int)$c['money'] !== (int)$was[$c['userid']] - MCC_HALL_DEPOSIT || $c['home'] !== $c['city'] || ($c['party'] !== '' && $c['party'] !== resident_party($c['trade'], $c['temper'])) || resident_drive((int)$c['userid']) < MCC_HALL_R_DRIVE);
check(!$bad, 'by the players\' rules: the level, the deposit out of their own pocket, and the city they live in', array_slice($bad, 0, 2));
$n = array_count_values(array_map(fn (array $c): string => $c['city'] . '/' . $c['party'], $up));
check(max($n) === 1, 'one name for each party in a city, and at most one who stands alone', $n);
check(count(array_unique(array_map(fn (array $c): string => $c['city'] . $c['pledge'], $up))) === count($up), 'and no two posters on a wall say the same');
check($one("SELECT COUNT(*) FROM `v4_power_log` WHERE `field` = 'hall' AND `kind` = 'stands'") === count($up), 'each is on the record');
check(hall_nominate(1, $at(6)) === [], 'no new posters on Sunday');

/* the vote */
$a = [];
foreach (range(1, 14) as $city) {
    $a[$city] = hall_poll_city($city, $at(3));
}
$home = array_column($db->all('SELECT `home`, COUNT(*) AS `n` FROM `v4_residents` WHERE `state` = 1 GROUP BY `home`'), 'n', 'home');
$bad = array_filter(array_keys($a), fn (int $c): bool => array_sum($a[$c]) > (int)($home[$c] ?? 0));
check(!$bad && array_sum($a[1]) > (int)$home[1] / 10, 'by Thursday some of those who live in a city have voted, each once', [$a[1], $home[1]]);
$b = hall_poll_city(1, $at(3));
ksort($a[1]);
ksort($b);
check($a[1] === $b, 'asked again they say the same', [$a[1], $b]);
$b = hall_poll_city(1, $at(6));
check(array_sum($b) > array_sum($a[1]) && array_sum($b) < (int)$home[1], 'more have made up their minds by Sunday, and never everybody', [array_sum($a[1]), array_sum($b), $home[1]]);
check(count(array_filter($b, fn (int $n, int $k): bool => $k !== 0 && $n > 0, ARRAY_FILTER_USE_BOTH)) >= 2, 'and they do not all want the same', $b);
$who = (int)array_values(array_filter($up, fn (array $c): bool => (int)$c['city'] === 1))[0]['userid'];
$some = array_column($db->all('SELECT `r`.`userid` FROM `v4_residents` AS `r` WHERE `r`.`state` = 1 AND `r`.`home` = 1 AND `r`.`userid` NOT IN (SELECT `userid` FROM `v4_hall_candidates`) ORDER BY `r`.`userid` LIMIT 120'), 'userid');
$marks = implode(', ', array_fill(0, count($some), '?'));
$gangs = array_column($db->all("SELECT `userid`, `gang` FROM `users` WHERE `userid` IN ({$marks}, ?)", [...$some, $who]), 'gang', 'userid');
$db->exec("UPDATE `users` SET `gang` = 0 WHERE `userid` IN ({$marks}, ?)", [...$some, $who]);
$before = hall_poll_city(1, $at(6))[$who] ?? 0;
$db->exec("UPDATE `users` SET `gang` = 65000 WHERE `userid` IN ({$marks}, ?)", [...$some, $who]);
$after = hall_poll_city(1, $at(6))[$who] ?? 0;
foreach ($gangs as $id => $g) {
    $db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = ?', [$g, $id]);
}
check($after > $before + 10, 'a gang votes for its own', [$before, $after]);
// a great house does too, and one that has a feud with it does not (engine/mods/ResidentHouses.php)
$lives = $db->all('SELECT * FROM `v4_lives`');
$ties = $db->all('SELECT * FROM `v4_great_ties`');
$db->exec('DELETE FROM `v4_lives`');
$db->exec('DELETE FROM `v4_great_ties`');
foreach ([$who, ...$some] as $id) {
    $db->insert('v4_lives', ['userid' => $id, 'house' => 0]);
}
$voted = [hall_poll_city(1, $at(6))[$who] ?? 0];
$db->exec('UPDATE `v4_lives` SET `house` = 64001');
$voted[] = hall_poll_city(1, $at(6))[$who] ?? 0;
$db->exec('UPDATE `v4_lives` SET `house` = 0');                          // their gang is behind them for the other half of it: somebody nobody was going to vote for has nothing to lose
$db->exec("UPDATE `users` SET `gang` = 65000 WHERE `userid` IN ({$marks}, ?)", [...$some, $who]);
$voted[] = hall_poll_city(1, $at(6))[$who] ?? 0;
$db->exec('UPDATE `v4_lives` SET `house` = IF(`userid` = ?, 64001, 64002)', [$who]);
great_tie_set(64001, 64002, 'feud', 'first', $who, (int)$some[0]);
$voted[] = hall_poll_city(1, $at(6))[$who] ?? 0;
foreach ($gangs as $id => $g) {
    $db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = ?', [$g, $id]);
}
$db->exec('DELETE FROM `v4_lives`');
$db->exec('DELETE FROM `v4_great_ties`');
foreach (['v4_lives' => $lives, 'v4_great_ties' => $ties] as $table => $rows) {
    foreach ($rows as $row) {
        $db->insert($table, $row);
    }
}
check($voted[1] > $voted[0] + 10 && $voted[3] < $voted[2] - 5, 'so does a great house, and one that does not speak to it votes for somebody else', $voted);
$rivals = array_column($db->all("SELECT `userid`, `rival` FROM `v4_residents` WHERE `userid` IN ({$marks})", $some), 'rival', 'userid');
$before = hall_poll_city(1, $at(6))[$who] ?? 0;
$db->exec("UPDATE `v4_residents` SET `rival` = ? WHERE `state` = 1 AND `home` = 1 AND `userid` <> ?", [$who, $who]);
$after = hall_poll_city(1, $at(6))[$who] ?? 0;
$db->exec('UPDATE `v4_residents` SET `rival` = 0 WHERE `rival` = ?', [$who]);
check($after < $before / 3 + 2, 'and hardly anybody votes for somebody they cannot stand', [$before, $after]);

/* round the crowds */
foreach (range(0, 6) as $day) {
    foreach ([0, 3, 6, 9] as $h) {
        hall_canvass($at($day) + $h * 3600);
    }
}
$top = $one('SELECT MAX(`pts`) FROM `v4_hall_favour`');
check($top > 0 && $top < 7 * MCC_HALL_FAVOUR_DAY, 'they go round the crowds, and none gets as far with one as a player can', $top);

/* a player stands in the third city, votes, and does two crowds some good */
$db->exec('UPDATE `users` SET `money` = 500000, `crystals` = 0, `level` = 20, `location` = 3, `hospital` = 0, `jail` = 0, `signedup` = ? WHERE `userid` IN (2, 3)', [$monday - 30 * 86400]);
$db->exec("INSERT INTO `v4_hall_candidates` (`week`, `userid`, `city`, `policy`, `pledge`, `deposit`, `at`, `settled`) VALUES (?, 2, 3, 'wage', 'Me.', ?, ?, 0)", [$this_week, MCC_HALL_DEPOSIT, $at(5)]);
$db->exec('INSERT INTO `v4_hall_votes` (`week`, `voter`, `city`, `candidate`, `at`) VALUES (?, 2, 3, 2, ?)', [$this_week, $at(5)]);
foreach (range(0, 6) as $day) {
    hall_favour_add($this_week, array_map(fn (string $k): array => [3, $k, 2, 99], array_slice(array_keys(hall_crowds(3)), 0, 2)), $at($day));
}
foreach (range(1, 14) as $city) {
    hall_poll_city($city, $at(6));
}

/* the count */
$gold = $one('SELECT SUM(`crystals`) FROM `users` WHERE `userid` IN (SELECT `userid` FROM `v4_residents`)');
$told = $one('SELECT COUNT(*) FROM `events` WHERE `evUSER` IN (SELECT `userid` FROM `v4_residents`)');
$sum = fn (): int => $one('SELECT SUM(`money`) FROM `users`') + $one('SELECT SUM(`balance`) FROM `v4_hall_fund`') + $one('SELECT COALESCE(SUM(`cost`), 0) FROM `v4_hall_works`');
$db->run('INSERT IGNORE INTO `v4_hall_fund` (`city`) SELECT `cityid` FROM `cities`');
$db->exec('UPDATE `v4_hall_fund` SET `balance` = 500000');
$before = $sum();
$in = $one('SELECT SUM(`deposit`) FROM `v4_hall_candidates` WHERE `settled` = 0');
$db->exec("UPDATE `settings` SET `conf_value` = '2020-W01' WHERE `conf_name` = 'engine_hall_week'");
$set['engine_hall_week'] = '2020-W01';
hall_settle();
$terms = $db->all('SELECT `t`.*, `u`.`username` FROM `v4_hall_terms` AS `t` LEFT JOIN `users` AS `u` ON `u`.`userid` = `t`.`userid` WHERE `t`.`week` = ? ORDER BY `t`.`city`', [$this_week]);
$theirs = array_filter($terms, fn (array $t): bool => resident_named((string)$t['username']));
check(count($terms) === 14 && count($theirs) >= 5, 'on Monday residents have City Hall in a good many cities', array_column($terms, 'username', 'city'));
check((int)$terms[2]['userid'] === 2, 'and not in the one where a player campaigned', $terms[2]);
check($sum() === $before + $in, 'every deposit went back or into a city fund: nothing was made and nothing lost', [$before, $in, $sum()]);
check($one('SELECT SUM(`crystals`) FROM `users` WHERE `userid` IN (SELECT `userid` FROM `v4_residents`)') === $gold && $one('SELECT COUNT(*) FROM `events` WHERE `evUSER` IN (SELECT `userid` FROM `v4_residents`)') === $told, 'residents got no gold and no letters for it');
check($one("SELECT COUNT(*) FROM `v4_power_log` WHERE `field` = 'hall' AND `kind` = 'elected'") === count($theirs) + 1, 'every one of them is on the record');
$first = reset($theirs);
check(sway_of((int)$first['userid']) >= MCC_HALL_SWAY['won'], 'and is somebody now');
check(hall_settle() === 0, 'it is counted once');

/* the office */
hall_state(true);
$mine = $db->row('SELECT * FROM `v4_hall_terms` WHERE `city` = 3 AND `week` = ?', [$this_week]);
$m = $did = [];
foreach (range(1, 400) as $i) {
    foreach (hall_rule_round($m) as $what) {
        $did[$what] = ($did[$what] ?? 0) + 1;
    }
    if (count($m) && $i % 40 === 0) {
        $db->exec('UPDATE `v4_residents` SET `starts` = (`starts` + 5) % 24');
    }
}
$terms = $db->all('SELECT `t`.*, `u`.`username` FROM `v4_hall_terms` AS `t` INNER JOIN `users` AS `u` ON `u`.`userid` = `t`.`userid` WHERE `t`.`week` = ? AND `t`.`userid` > 3', [$this_week]);
$over = array_filter($terms, fn (array $t): bool => $t['tax'] < 0 || $t['tax'] > MCC_HALL_TAX_MAX || !isset(MCC_HALL_POLICIES[$t['policy']]));
check(!$over && ($did['build'] ?? 0) > 0 && ($did['tax'] ?? 0) > 0, 'resident Dons set a cut and sign for works, within the limits of the office', $did);
$now = time();
check($one('SELECT COALESCE(MAX(`n`), 0) FROM (SELECT COUNT(*) AS `n` FROM `v4_hall_works` WHERE `until` > ? GROUP BY `city`) AS `x`', [$now]) <= MCC_HALL_WORKS_AT_ONCE && $one('SELECT MIN(CAST(`balance` AS SIGNED)) FROM `v4_hall_fund`') >= 0, 'never more works than may run at once, and never more than the fund holds');
check($db->row('SELECT * FROM `v4_hall_terms` WHERE `city` = 3 AND `week` = ?', [$this_week]) === $mine, 'and nothing they do touches a player\'s office');

/* the government, with thirteen chairs we know */
$ids = array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid` LIMIT 6'), 'userid');
$chairs = function (array $who) use ($db, $this_week): void {
    $db->exec("UPDATE `v4_hall_terms` SET `userid` = 0, `soul` = '', `party` = '', `stance` = '', `stance_at` = 0, `ousted` = 0 WHERE `week` = ?", [$this_week]);
    $db->exec('DELETE FROM `v4_hall_gov`');
    foreach ($who as $city => [$id, $party]) {
        $db->exec('UPDATE `v4_hall_terms` SET `userid` = ?, `party` = ? WHERE `city` = ? AND `week` = ?', [$id, $party, $city, $this_week]);
    }
    hall_state(true);
};
$chairs([1 => [$ids[0], 'gate'], 2 => [$ids[1], 'rate']]);
dons_step();
check(hall_government()['state'] === 'none', 'two Dons are no government');
$chairs([1 => [$ids[0], 'gate'], 2 => [$ids[1], 'gate'], 3 => [2, ''], 4 => [$ids[2], 'rate']]);
dons_step();
check($one("SELECT COUNT(*) FROM `v4_hall_gov` WHERE `state` = 0") === 1 && $one("SELECT COUNT(*) FROM `events` WHERE `evUSER` = 2 AND `evTEXT` LIKE '%choosing a government%'") === 1, 'the Dons sit down, and a player who is one of them is told');
check(hall_government()['state'] === 'talks', 'there are talks');
$next = fn (): int => $db->exec('UPDATE `v4_hall_gov` SET `next` = 1');
check(dons_say(2, 3, 'nonsense', 'back') !== null && dons_say(3, 3, 'gate', 'back') !== null, 'nobody speaks for a chair that is not theirs');
check(dons_say(2, 3, 'gate', 'chair') === null, 'the player joins the largest and asks for the head of the table');
$next();
dons_step();
$g = hall_government();
check($g['state'] === 'sits' && $g['head'] === 2 && $g['party'] === 'gate' && $g['kind'] === 'alone' && $g['have'] === 3 && $g['of'] === 4 && $g['need'] === 3 && $g['since'] > 0, 'and has it', array_diff_key($g, ['seats' => 1]));
check((int)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_hall_head'") === 2 && $one("SELECT COUNT(*) FROM `v4_power_log` WHERE `kind` = 'government' AND `who` = 2 AND `weight` = 3") === 1, 'every page can know, and it is history');
check($one('SELECT `crystals` FROM `users` WHERE `userid` = 2') === 0, 'it pays nothing');
check(dons_say(2, 3, '', 'out') !== null, 'nobody changes their mind twice in a day');
$db->exec('UPDATE `v4_hall_terms` SET `stance_at` = 1 WHERE `city` = 3');
check(dons_say(2, 3, '', 'out') === null && hall_government()['state'] === 'talks', 'a player who gets up brings it down');
check($one("SELECT COUNT(*) FROM `v4_power_log` WHERE `kind` = 'fell'") === 1 && count(hall_governments_past()) === 1, 'and that is history too');
$db->exec("UPDATE `v4_hall_gov` SET `rounds` = 99, `began` = 1, `next` = 1 WHERE `state` = 0");
dons_step();
$g = hall_government();
check($g['state'] === 'sits' && resident_named($g['head_name']), 'the others go on without them', array_diff_key($g, ['seats' => 1]));

$chairs([1 => [$ids[0], 'gate'], 2 => [$ids[1], 'gate'], 4 => [$ids[2], 'rate']]);
dons_step();
$next();
dons_step();
$g = hall_government();
$head = $db->row('SELECT `t`.*, `r`.`trade`, `r`.`temper` FROM `v4_hall_terms` AS `t` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `t`.`userid` WHERE `t`.`week` = ? AND `t`.`userid` = ?', [$this_week, $g['head']]);
$user = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$g['head']]);
$clout = sway_of($g['head']);
check(hall_scandal($head, $user, null, true) === 'survives' && hall_government()['head'] === $g['head'], 'a scandal can be sat out');
check(hall_scandal($head, $user, null, false) === 'out', 'or not');
hall_state(true);
check($one('SELECT `ousted` FROM `v4_hall_terms` WHERE `week` = ? AND `userid` = ?', [$this_week, $g['head']]) > 0 && sway_of($g['head']) < $clout && hall_government()['head'] !== $g['head'], 'then the office is gone, the name suffers and the government needs another head', hall_government()['head_name']);

/* somebody who leaves town */
$chairs([1 => [$ids[0], 'gate'], 2 => [$ids[1], 'gate'], 4 => [$ids[2], 'rate']]);
check($one("SELECT COUNT(*) FROM `v4_residents` AS `r` WHERE `r`.`userid` = ? AND " . MCC_RESIDENT_FREE_SQL, [$ids[0]]) === 0, 'a Don is not picked to leave town');
resident_depart((int)$ids[0]);
check($one('SELECT COUNT(*) FROM `v4_hall_terms` WHERE `userid` = ? AND `closed` = 0 AND `ousted` = 0', [$ids[0]]) === 0, 'one who is sent away gives up the keys');

/* what it asks of a cheap host: statements for each step, whatever the size of the world */
$n = [];
foreach (['nominate' => fn () => hall_nominate(2, $at(2)), 'poll' => fn () => hall_poll_city(2, $at(4)), 'canvass' => fn () => hall_canvass($at(4)), 'government' => fn () => dons_step()] as $what => $do) {
    $from = $db->num_queries;
    $do();
    $n[$what] = $db->num_queries - $from;
}
check(max($n) <= 25, 'every step is a few statements', $n);
echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
