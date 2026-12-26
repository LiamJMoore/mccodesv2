<?php
/**
 * LMCodes: a war between two cities (engine/mods/NationWar.php): when there can be one, that it always ends, that every dollar comes from somewhere, and that no player is ever the worse for it.
 * tests/v4/nation_war.py runs this against a fresh game:  php tests/v4/nation_war_engine.php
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
    echo json_encode(nation_pull($argv[2], ['a' => $argv[3], 'b' => $argv[4], 'id' => $argv[5] ?? 0], 1));
    exit(0);
}
if (($argv[1] ?? '') === 'accent') {                     // trade and the ties are counted by somebody who has only just read what the cities are called
    $db->transaction(fn () => big_pulse_take((int)$argv[2]));
    $db->transaction(fn () => nation_count(time()));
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
$errors = tempnam(sys_get_temp_dir(), 'nw');
ini_set('error_log', $errors);

echo "# two cities, and twelve that watch\n";
$db->exec("UPDATE `settings` SET `conf_value` = '420' WHERE `conf_name` = 'resident_target'");
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
$set['resident_paused'] = '0';
resident_move_in(420);
$ids = array_map(intval(...), array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
$cities = array_map(intval(...), array_column($db->all('SELECT `cityid` FROM `cities` ORDER BY `cityid`'), 'cityid'));
[$A, $B, $C, $D] = $cities;
$db->exec('UPDATE `cities` SET `cityminlevel` = 1');
$db->exec("UPDATE `users` SET `level` = 30, `money` = 5000, `jail` = 0, `hospital` = 0, `gang` = 0, `hp` = 500, `maxhp` = 500, `energy` = 100, `maxenergy` = 100 WHERE `user_level` = 0 AND `userid` IN (SELECT `userid` FROM `v4_residents`)");
$db->exec('UPDATE `userstats` SET `strength` = 500, `agility` = 500, `guard` = 500 WHERE `userid` IN (SELECT `userid` FROM `v4_residents`)');
$db->exec("UPDATE `v4_residents` SET `rival` = 0, `temper` = ELT(1 + `userid` % 5, 'hot', 'proud', 'cold', 'nervy', 'sly')");
foreach (['v4_hall_terms', 'v4_hall_candidates', 'v4_resident_jobs', 'v4_resident_bonds', 'v4_firm_staff', 'v4_lodgings', 'v4_king_patrons', 'v4_nation_ties', 'v4_nation_marks', 'v4_nation_city', 'v3_travel'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}
$db->exec('DELETE FROM `v3_auctions`');
foreach ($ids as $i => $id) {                            // 110 in each of the two, and the others share the rest
    $home = $i < 110 ? $A : ($i < 220 ? $B : $cities[2 + $i % 12]);
    $db->exec('UPDATE `users` SET `location` = ? WHERE `userid` = ?', [$home, $id]);
    $db->exec('UPDATE `v4_residents` SET `home` = ? WHERE `userid` = ?', [$home, $id]);
}
foreach ($cities as $c) {
    $db->exec('INSERT INTO `v4_hall_fund` (`city`, `balance`) VALUES (?, 2100000) ON DUPLICATE KEY UPDATE `balance` = 2100000', [$c]);
}
$don = function (int $city, int $who, string $temper = '') use ($db): void {
    $temper === '' || $db->exec('UPDATE `v4_residents` SET `temper` = ? WHERE `userid` = ?', [$temper, $who]);
    $db->run("INSERT INTO `v4_hall_terms` (`city`, `week`, `userid`, `promise`, `policy`, `soul`, `party`, `score`, `outof`) VALUES (?, ?, ?, 'blind', 'blind', '', 'bell', 50, 100) ON DUPLICATE KEY UPDATE `userid` = VALUES(`userid`), `ousted` = 0", [$city, turf_week(), $who]);
    nation_fresh();
};
$db->exec("UPDATE `v4_residents` SET `temper` = 'cold' WHERE `userid` IN (?, ?)", [$ids[1], $ids[111]]);
$dons = [$A => $ids[0], $B => $ids[110]];
$don($A, $ids[0], 'hot');
$don($B, $ids[110], 'proud');
$in = fn (int $c): array => array_values(array_filter($ids, fn (int $id): bool => $one('SELECT `home` FROM `v4_residents` WHERE `userid` = ?', [$id]) === $c));
$kind = $in($C)[0];
$don($C, $kind, 'kind');
firm_world();
$shop = function (int $i, string $kind, string $name, int $city) use ($db, $ids): int {
    $db->exec('UPDATE `users` SET `money` = 5000000 WHERE `userid` = ?', [$ids[$i]]);
    $f = firm_open($ids[$i], $kind, $name);
    $db->exec("UPDATE `v4_firms` SET `npc` = 1, `city` = ?, `till` = 0, `opened` = ?, `name` = CONCAT(`name`, ' (resident)') WHERE `id` = ?", [$city, time() - 20 * 86400, $f['id']]);
    $db->exec('UPDATE `users` SET `money` = 5000 WHERE `userid` = ?', [$ids[$i]]);
    return (int)$f['id'];
};
[$F1, $F2, $F3] = [$shop(20, 'garage', 'Finch Garage', $A), $shop(130, 'laundry', 'Wren Laundry', $B), $shop(131, 'garage', 'Robin Garage', $B)];
$post = fn (int $firm, string $kind, int $who): int => $db->insert('v4_firm_staff', ['firm' => $firm, 'userid' => $who, 'post' => array_key_first(MCC_FIRMS[$kind]['posts']), 'wage' => 500, 'since' => time() - 90000]);
$db->exec('UPDATE `users` SET `level` = 40, `money` = 9000000, `location` = ?, `jail` = 0, `hospital` = 0, `gang` = 0 WHERE `user_level` <> 0', [$B]);
$mine = (int)firm_open(2, 'garage', 'Honest Motors')['id'];
$post($F2, 'laundry', 3);                                // the laundry has a player behind the counter
$post($F2, 'laundry', $ids[140]);                        // and a resident beside them
$post($F3, 'garage', $ids[141]);
$post($mine, 'garage', $ids[142]);
$boys = $db->insert('gangs', ['gangNAME' => 'The Fir Boys (residents)', 'gangPREF' => 'F', 'gangDESC' => '', 'gangRESPECT' => 200, 'gangPRESIDENT' => $ids[143], 'gangVICEPRES' => $ids[144], 'gangCAPACITY' => 20, 'gangAMENT' => '', 'gangMONEY' => 60000]);
$db->insert('v4_gang', ['gang' => $boys, 'week' => turf_week()]);
$db->insert('v4_resident_gangs', ['gang' => $boys, 'charter' => 'testf', 'city' => $B, 'made' => time() - 30 * 86400, 'feud' => time() + 9 * 86400, 'size' => 6, 'members' => 3, 'near' => 45, 'due' => time() + 9 * 86400]);
$db->exec("UPDATE `users` SET `gang` = ? WHERE `userid` IN (1, {$ids[143]}, {$ids[144]}, {$ids[145]})", [$boys]);
$db->insert('v3_bounties', ['target' => $ids[146], 'placer' => 2, 'amount' => 5000, 'status' => 'open', 'placed' => time()]);
$db->insert('v4_king_patrons', ['userid' => 2, 'climber' => $ids[147], 'since' => time()]);
resident_bond($ids[148], 2, 5, 'helped');
$counted = [$ids[110], $ids[140], $ids[142], $ids[143], $ids[144], $ids[145], $ids[146], $ids[147], $ids[148]];
$people = "SELECT `userid` FROM `users` WHERE `user_level` <> 0";
$players = fn (): array => ['users' => $db->all('SELECT * FROM `users` WHERE `user_level` <> 0 ORDER BY `userid`'), 'stats' => $db->all("SELECT * FROM `userstats` WHERE `userid` IN ({$people}) ORDER BY `userid`"), 'bags' => $db->all("SELECT * FROM `inventory` WHERE `inv_userid` IN ({$people}) ORDER BY `inv_id`"),
    'firm' => $db->all('SELECT * FROM `v4_firms` WHERE `npc` = 0 ORDER BY `id`'), 'crew' => $db->all('SELECT * FROM `v4_firm_staff` WHERE `firm` IN (?, ?) ORDER BY `userid`', [$mine, $F2]), 'gang' => $db->all('SELECT * FROM `gangs` ORDER BY `gangID`'), 'bounty' => $db->all('SELECT * FROM `v3_bounties` ORDER BY `id`'),
    'king' => $db->all('SELECT * FROM `v4_king_patrons`'), 'bonds' => $db->all('SELECT * FROM `v4_resident_bonds`'), 'ledger' => $one("SELECT COUNT(*) FROM `v3_ledger` WHERE `userid` IN ({$people})"), 'fights' => $one("SELECT COUNT(*) FROM `attacklogs` WHERE `attacker` IN ({$people}) OR `attacked` IN ({$people})"),
    'events' => $one("SELECT COUNT(*) FROM `events` WHERE `evUSER` IN ({$people})"), 'spared' => $db->all('SELECT `r`.`userid`, `r`.`home`, `u`.`location`, `u`.`hospital`, `u`.`jail`, `u`.`gang` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`userid` IN (' . implode(', ', $counted) . ') ORDER BY `r`.`userid`')];
$before = $players();
$same = function (string $when) use ($players, &$before): void {
    $now = $players();
    check($now === $before, "{$when}: no player has more or less of anything, nor has anybody or anything they count on", array_keys(array_filter($now, fn (mixed $v, string $k): bool => $v !== $before[$k], ARRAY_FILTER_USE_BOTH)));
};
nation_count(time());
$foes = function (int $a, int $b, int $since) use ($db): void {
    [$a, $b] = nation_pair($a, $b);
    $db->exec("UPDATE `v4_nation_ties` SET `base` = -90, `score` = -90, `mood` = 'foe', `since` = ? WHERE `a` = ? AND `b` = ?", [$since, $a, $b]);
    nation_fresh();
};
$fresh = function () use ($db): void {                   // as if there never had been one
    foreach (['v4_nation_wars', 'v4_nation_war_people', 'v4_nation_war_signs'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    $db->exec("DELETE FROM `v4_nation_marks`");
    $db->exec("DELETE FROM `v4_nation_city`");
    nation_fresh();
};
$start = fn (int $a, int $b, int $now): int => (int)$db->transaction(fn () => nation_war_start($a, $b, '', $now));
$step = function (int $now): int {
    nation_fresh();
    $GLOBALS['mcc_nation_now'] = $now;                       // as nation_step() does: a purse has its own days
    try {
        return nation_war_step($now);
    } finally {
        unset($GLOBALS['mcc_nation_now']);
    }
};
$row = function (): array {
    nation_fresh();
    return nation_war_latest();
};
$put = function (array $change) use ($db): void {
    nation_fresh();
    $w = nation_war_latest();
    $w = ['st' => ($change['st'] ?? []) + $w['st']] + $change + $w;
    nation_war_keep($w);
    nation_fresh();
};
$T = time();
/** Into the war itself, whatever the letter came to. */
$open = function (int $now) use ($put, $step): void {
    $put(['ends' => $now]);
    global $db, $B, $ids;
    $db->exec("UPDATE `v4_residents` SET `temper` = 'proud' WHERE `userid` = ?", [hall_state()[$B]['don']]);
    $step($now);
};
check(count($ids) === 420 && nation_don($A)['temper'] === 'hot' && nation_don($B)['party'] === 'bell' && !nation_player($A), 'a Don in each, companies, a gang, and players here and there');

echo "\n# when there can be one\n";
$bar = fn (int $a, int $b, bool $lock = false): ?string => nation_war_bar($a, $b, null, $lock);
check($bar($A, $B) === null, 'two cities, two Dons who are residents', $bar($A, $B));
check($bar($A, $A) !== null && $bar($A, 999) !== null && $bar($A, $D) !== null, 'not with itself, nor with nowhere, nor with a city that has nobody in the office', $bar($A, $D));
$don($D, 4);
check(nation_player($D) && str_contains((string)$bar($A, $D), 'player') && str_contains((string)$bar($D, $A), 'player'), 'nor with a player\'s, either way round', $bar($D, $A));
$db->insert('v4_strings', ['kind' => 'flood', 'slot' => 'flood', 'city' => $C, 'began' => $T, 'next' => $T + 86400, 'ends' => $T + 2 * 86400, 'phase' => 'high', 'st' => string_pack(['at' => [$T, $T + 86400, $T + 90000], 'ans' => []]), 'pic_was' => '', 'pic_now' => '']);
nation_fresh();
check(str_contains((string)$bar($A, $B), 'under water'), 'nor while a city is under water');
$db->exec('DELETE FROM `v4_strings`');
nation_fresh();
if (function_exists('nation_deal_make')) {
    $id = $db->transaction(fn () => nation_deal_make('pact', $A, $B, 0, 5.0, 'they shook hands on it', $T));
    nation_fresh();
    check(str_contains((string)$bar($A, $B), 'pact'), 'nor against a pact', $bar($A, $B));
    nation_deal_end($id, 'test', 'and then they did not');
    nation_fresh();
    $db->exec('DELETE FROM `v4_nation_marks`');
}

echo "\n# how one begins by itself\n";
$foes($A, $B, $T - 86400);
nation_war_brew($T);
check($one('SELECT COUNT(*) FROM `v4_nation_wars`') === 0, 'not after one day of cold war');
$foes($A, $B, $T - 3 * 86400);
[$n, $why] = nation_war_score($A, $B, $T);
check($n === array_sum(array_column($why, 1)) && $n >= MCC_NWAR_SCORE, 'a hot Don with money and a grudge has reasons, and they add up', [$n, $why]);
$don($A, $ids[0], 'kind');
$don($B, $ids[110], 'kind');
nation_war_brew($T);
check($one('SELECT COUNT(*) FROM `v4_nation_wars`') === 0 && nation_war_score($A, $B, $T)[0] <= $n - 40, 'two kind ones have not enough of them', nation_war_score($A, $B, $T));
$don($A, $ids[0], 'hot');
$don($B, $ids[110], 'cold');
nation_war_brew($T);
$w = $row();
check($w !== null && $w['a'] === $A && $w['phase'] === 'talk' && $w['ends'] - $T >= 6 * 3600 && $w['ends'] - $T < 18 * 3600 && nation_war() !== null, 'the hot one sends a letter, with a date in it', $w);
check($one("SELECT COUNT(*) FROM `v4_nation_log` WHERE `kind` = 'war' AND `weight` = 3") === 1 && $one("SELECT COUNT(*) FROM `v4_nation_marks` WHERE `kind` = 'war'") === 1, 'the city hears of it, and the two of them will remember');
check(str_contains((string)$bar($C, $A), 'on already'), 'one at a time');
$same('after a letter');

echo "\n# a letter that is answered\n";
$don($B, $ids[110], 'nervy');
$db->exec("UPDATE `v4_hall_terms` SET `party` = 'lamp' WHERE `city` = ?", [$B]);
$put(['st' => ['ask' => ['kind' => 'money', 'money' => 100000]]]);
$fund = fn (int $c): int => $one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = ?', [$c]);
$had = [$fund($A), $fund($B)];
$yield = nation_war_yield($row());
check($yield[0] >= MCC_NWAR_YIELD && $yield[0] === array_sum(array_column($yield[1], 1)), 'a nervous Don has more reasons for it than against it', $yield);
$step($T + 3600);
check($row()['phase'] === 'talk', 'not before the date');
$step($w['ends']);
$w = $row();
check($w['phase'] === 'peace' && $w['how'] === 'gave' && $w['won'] === $A && nation_war() === null, 'and gives in on the day', $w);
check($fund($A) === $had[0] + 100000 && $fund($B) === $had[1] - 100000 && $w['st']['paid'] === 100000, 'the money goes from one fund to the other, to the dollar', [$fund($A), $fund($B)]);
$step($w['ended'] + 60);
check($row()['phase'] === 'over' && str_contains((string)nation_war_bar($A, $B, $w['ended'] + 5 * 86400), 'got over') && nation_war_bar($A, $B, $w['ended'] + 6 * 86400) === null, 'and then there is none for six days');
$db->exec("UPDATE `v4_hall_terms` SET `party` = 'bell' WHERE `city` = ?", [$B]);
$don($B, $ids[110], 'proud');

echo "\n# the lever\n";
$fresh();
$said = $hands(3, 'pull', 'war_start', (string)$A, (string)$B);
check(count(array_filter($said, fn (?array $r): bool => $r !== null && $r['ok'])) === 1 && $one('SELECT COUNT(*) FROM `v4_nation_wars`') === 1, 'three clicks at once are one letter', $said);
$w = $row();
check($w['st']['word'] >= MCC_NWAR_WORD && $w['st']['why'][0][1] === $w['st']['word'], 'it is one more reason among the others, and it is written with them', $w['st']['why']);
check($one("SELECT COUNT(*) FROM `stafflog` WHERE `action` LIKE 'Nations: Start a war%'") === 1, 'the staff log has it');
$pull = fn (string $k, array $x): array => nation_pull($k, $x, 1);
/** What anybody may read of this war, at every stage it can be in: the reasons on its card, before, in the middle and long after. */
$read = function () use ($db, $row): array {
    $w = $row();
    $out = [];
    foreach (['talk' => 0, 'war' => 0, 'over' => time()] as $phase => $ended) {
        $db->exec('UPDATE `v4_nation_wars` SET `phase` = ?, `ended` = ?, `how` = ? WHERE `id` = ?', [$phase, $ended, $ended ? 'even' : '', $w['id']]);
        nation_fresh();
        $out[$phase] = nation_cards(false, $ended ? 'past' : 'cards', 'war')[0]['why'];
    }
    $db->exec('UPDATE `v4_nation_wars` SET `phase` = ?, `ended` = 0, `how` = ? WHERE `id` = ?', [$w['phase'], '', $w['id']]);
    nation_fresh();
    return $out;
};
$open_why = $read();
check(!str_contains(serialize($open_why), 'cannot go on') && count(array_unique($open_why, SORT_REGULAR)) === 1 && min(array_column($open_why['talk'], 1)) > 0 && array_sum(array_column($open_why['talk'], 1)) <= 100 + count($open_why['talk'])
    && str_contains(serialize(nation_war_reasons($row(), true)), 'cannot go on'), 'at no stage does anybody outside read that the Don was asked, nor that the rest was not enough', $open_why);
$x = ['why' => 'a goat'];
check(nation_war_reasons($x + ['st' => ['word' => 45, 'why' => [['asked', 45], ['one', 3], ['two', 1], ['not', -4]]]], false) === nation_war_reasons($x + ['st' => ['word' => 0, 'why' => [['one', 60], ['two', 20], ['not', -4]]]], false)
    && nation_war_reasons($x + ['st' => ['word' => 45, 'why' => [['asked', 45], ['not', -4]]]], false) === [['The matter was a goat', 100]], 'one that was asked for and one that was not read alike');
check(!$pull('war_start', ['a' => $A, 'b' => $D])['ok'] && !$pull('war_tip', ['a' => $A])['ok'] && !$pull('war_gates', ['a' => $C])['ok'] && !$pull('war_end', ['id' => 77])['ok'], 'what makes no sense yet is refused');
$r = $pull('war_peace', ['id' => $w['id']]);
check($r['ok'] && $row()['how'] === 'calm', 'and the letter can be taken back', $r);
$step(time() + 120);
check($row()['phase'] === 'over' && $one("SELECT COUNT(*) FROM `v4_nation_log` WHERE `line` LIKE '%taff%' OR `line` LIKE '%layer%' OR `line` LIKE '%dministrator%'") === 0, 'nobody outside is told who asked for any of it');

echo "\n# the war\n";
$fresh();
$start($A, $B, $T);
$open($T);
$w = $row();
check($w['phase'] === 'war' && $w['ends'] - $T >= 2 * 86400 && $w['ends'] - $T < 4 * 86400 && $w['front'] === 0, 'a proud Don does not answer, and it is war for two to four days', [$w['phase'], $w['ends'] - $T]);
$called = $one('SELECT 1 FROM `cities` WHERE `cityid` = ?', [$B]) ? city_name($B) : '';
$db->exec('UPDATE `cities` SET `cityname` = ? WHERE `cityid` = ?', ["Saint-R\xe9my", $B]);
$db->exec("INSERT INTO `v4_big_pulse` (`city`, `mood`, `state`, `since`, `at`, `why`) VALUES (?, -90, 'slump', 1, 1, '[]') ON DUPLICATE KEY UPDATE `mood` = -90, `state` = 'slump'", [$A]);
$hands(1, 'accent', (string)$A);
nation_fresh();
$p = big_pulses(true)[$A];
$l = nation_tie($A, $B)['live'];
check($p['state'] === 'slump' && nation_slump($A) && str_contains(serialize($p['why']), "Saint-R\xe9my") && $l !== [] && array_sum(array_column($l, 1)) < 0, 'a city with an accent in its name keeps its reasons, and players\' companies are still spared', [$p['state'], bin2hex(serialize($p['why'])), $l]);
$db->exec('UPDATE `cities` SET `cityname` = ? WHERE `cityid` = ?', [$called, $B]);
check(nation_war_trade($A)[0][1] < 0 && nation_war_trade($C) === [] && nation_war_live()[0][3] === -40, 'trade suffers in both, and how they get on');
$funds = fn (): int => $one('SELECT SUM(`balance`) FROM `v4_hall_fund`');
$tills = fn (): int => $one('SELECT SUM(`till`) FROM `v4_firms` WHERE `id` IN (?, ?, ?)', [$F1, $F2, $F3]);
$sum = $funds() + $tills();
$step($T + 30);
$step($T + 60);
$vols = $db->all("SELECT * FROM `v4_nation_war_people` WHERE `kind` = 'v'");
$of = array_count_values(array_column($vols, 'side'));
check(($of['a'] ?? 0) >= 5 && $of['a'] <= MCC_NWAR_SIDE && ($of['b'] ?? 0) >= 5 && $of['b'] <= MCC_NWAR_SIDE, 'some dozen on each side put their names down', $of);
check(array_intersect($counted, array_map(intval(...), array_column($vols, 'userid'))) === [], 'and nobody a player counts on: not from their company or their gang, not with their price on them, not their climber, nor a friend');
check($one('SELECT COUNT(*) FROM `v4_residents` AS `r` WHERE NOT (' . nation_war_free() . ')') === count($vols), 'nation_war_free() leaves out exactly those');
$step($T + 700);
$step($T + 1000);
$w = $row();
$spent = array_sum($w['st']['spent']);
check($spent > 0 && $funds() + $tills() === $sum && $w['st']['spent']['a'] <= 2200000 / 75, 'supplies go from the fund into the tills of the city\'s own companies, and not a dollar is lost', [$spent, $funds() + $tills() - $sum]);
for ($i = 1; $i <= 6 || ($i <= 60 && empty($row()['st']['wins'])); $i++) {      // some end in a draw, and then two others try
    $i > 6 && $db->exec('UPDATE `users` SET `energy` = `maxenergy`, `hp` = IF(`hospital` > 0, `hp`, `maxhp`) WHERE `user_level` = 0');
    $w = $row();
    $w['st']['at'] = ['fight' => $T + 1] + array_map(fn (): int => $T + 90 * 86400, $w['st']['at']);
    nation_war_keep($w);
    $step($T + 3600 * $i);
}
$w = $row();
$met = array_sum($w['st']['wins'] ?? []);
check($met >= 1 && $met <= 6, 'they meet, two at a time', $w['st']);
check($one("SELECT COUNT(*) FROM `v4_residents` AS `r` INNER JOIN `v4_nation_war_people` AS `p` ON `p`.`userid` = `r`.`userid` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`home` <> `p`.`from_city` OR `u`.`location` <> `p`.`from_city`") === 0, 'and everybody sleeps at home afterwards, or in the hospital there');
check($one('SELECT COUNT(*) FROM `attacklogs`') >= $met && $one("SELECT COUNT(*) FROM `users` WHERE `user_level` = 0 AND `hospital` > 0") === array_sum($w['st']['hurt'] ?? []), 'whoever is in a bed was put there in a fight that is on the books', $w['st']);
$same('after the first fights');
// two gangs of theirs with a war of their own
$bo = $db->all("SELECT `userid`, `side` FROM `v4_nation_war_people` WHERE `kind` = 'v' ORDER BY `side`");
$xa = (int)$bo[0]['userid'];
$yb = (int)end($bo)['userid'];
$g1 = $db->insert('gangs', ['gangNAME' => 'The Oak Boys (residents)', 'gangPREF' => 'O', 'gangDESC' => '', 'gangRESPECT' => 200, 'gangPRESIDENT' => $xa, 'gangVICEPRES' => 0, 'gangCAPACITY' => 20, 'gangAMENT' => '']);
$g2 = $db->insert('gangs', ['gangNAME' => 'The Elm Boys (residents)', 'gangPREF' => 'E', 'gangDESC' => '', 'gangRESPECT' => 200, 'gangPRESIDENT' => $yb, 'gangVICEPRES' => 0, 'gangCAPACITY' => 20, 'gangAMENT' => '']);
$db->insert('gangwars', ['warDECLARER' => $g1, 'warDECLARED' => $g2, 'warTIME' => $T]);
$db->exec("UPDATE `users` SET `gang` = IF(`userid` = ?, ?, ?) WHERE `userid` IN (?, ?)", [$xa, $g1, $g2, $xa, $yb]);
check(nation_war_pair([$xa => ['level' => 30, 'gang' => $g1]], [$yb => ['level' => 30, 'gang' => $g2]]) === null && nation_war_pair([$xa => ['level' => 30, 'gang' => $g1]], [$yb => ['level' => 30, 'gang' => 0]]) !== null, 'two whose gangs are at war do not meet here');
$w = $row();
$db->exec('UPDATE `users` SET `hospital` = 0, `hp` = `maxhp`, `energy` = `maxenergy` WHERE `userid` IN (?, ?)', [$xa, $yb]);
nation_war_fight($w, 'a', $xa, $yb, $T);
check($one('SELECT SUM(`gangRESPECT`) FROM `gangs` WHERE `gangID` IN (?, ?) AND `gangRESPECT` = 200', [$g1, $g2]) === 400 && $one('SELECT `hospital` + 0 FROM `users` WHERE `userid` = ?', [$yb]) === 0, 'not even when the war begins between the choice and the blow, so no respect moves by it');
$db->exec('DELETE FROM `gangwars`');
$db->exec("UPDATE `users` SET `gang` = 0 WHERE `userid` IN (?, ?)", [$xa, $yb]);
$db->exec('DELETE FROM `gangs` WHERE `gangID` IN (?, ?)', [$g1, $g2]);
$db->insert('v4_lodgings', ['deed' => 4711, 'owner' => 2, 'resident' => $yb, 'began' => $T]);
$w = $row();
nation_war_fight($w, 'a', $xa, $yb, $T);
check($one('SELECT `state` FROM `v4_nation_war_people` WHERE `userid` = ?', [$yb]) === 5 && $one('SELECT `hospital` + 0 FROM `users` WHERE `userid` = ?', [$yb]) === 0, 'and one who has taken a room with a player since is out of it');
$db->exec('DELETE FROM `v4_lodgings`');
$before = $players();

echo "\n# the front\n";
$at = fn (string $what): array => [$what => $T + 1] + array_map(fn (): int => $T + 90 * 86400, $row()['st']['at']);
$put(['front' => 24, 'st' => ['at' => $at('front')]]);
$was = $row()['front'];
$next = $step($T + 7200);
$w = $row();
check(abs($w['front'] - $was) <= 8 && $w['st']['push'] !== [], 'moves a few streets in an hour, for reasons that are written down', [$was, $w['front'], $w['st']['push']]);
$same2 = $row()['front'];
$step($T + 7200);
$step($T + 7230);
check($row()['front'] === $same2, 'however often anybody looks');
$push = nation_war_push(['front' => 0] + $w, ['a' => 20, 'b' => 2]);
$less = nation_war_push(['front' => 80] + $w, ['a' => 20, 'b' => 2]);
check($push[0] === array_sum(array_column($push[1], 1)) && $less[0] === $push[0] - 10, 'and whoever is close to home holds on harder', [$push, $less]);
$r = $pull('war_tip', ['a' => $B]);
check($r['ok'] && $row()['front'] === max(-90, $same2 - 12) && !$pull('war_tip', ['a' => $B])['ok'] && !$pull('war_tip', ['a' => $C])['ok'], 'the lever helps one side along, a little, and not twice', $r);
$card = nation_cards(true, 'cards', 'war')[0];
check($card['bar']['left'] === city_name($A) && $card['bar']['at'] >= 0 && $card['bar']['at'] <= 100 && count($card['levers']) === 4 && count($card['says']) === 2, 'there is a card with a front line on it', $card);
$open_card = nation_cards(false, 'cards', 'war')[0];
check($open_card['levers'] === [] && !preg_match('/\bstaff\b|you gave|Points towards|-100/i', (string)json_encode([$open_card['line'], $open_card['facts'], $open_card['why']])), 'and the one everybody reads has nothing on it that is not for them', $open_card);

echo "\n# those who leave\n";
$put(['front' => 70, 'st' => ['at' => $at('flee')]]);
$hosts = nation_war_hosts($row(), $B);
check(isset($hosts[$C]) && !isset($hosts[$A]) && !isset($hosts[$B]) && !isset($hosts[$D]), 'a kind Don has beds; the other side is not asked, and a city whose Don is a player neither', array_keys($hosts));
for ($i = 1; $i <= 30; $i++) {
    $put(['front' => 70, 'st' => ['at' => $at('flee')]]);
    $step($T + 8000 + 3000 * $i);
}
$w = $row();
$out = $db->all("SELECT * FROM `v4_nation_war_people` WHERE `kind` = 'r'");
$sent = count($out);
check($sent >= 5 && $sent <= intdiv(110, 8) && $w['st']['fled']['b'] === $sent && array_sum($w['st']['hosts']) === $sent, 'a bounded number of the losing side leaves', [$sent, $w['st']['hosts'] ?? []]);
check($one("SELECT COUNT(*) FROM `v4_nation_war_people` AS `p` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `p`.`userid` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` WHERE `p`.`kind` = 'r' AND `r`.`home` = `p`.`to_city` AND `u`.`location` = `p`.`to_city` AND `p`.`to_city` NOT IN (?, ?, ?)", [$A, $B, $D]) === $sent, 'and lives where it was let in');
check(array_intersect([...$counted, $ids[130], $ids[131]], array_map(intval(...), array_column($out, 'userid'))) === [], 'not one a player counts on, nor the owner of a company');
check($one("SELECT COUNT(*) FROM `v4_nation_war_people` WHERE `kind` = 'v' AND `state` < 5 AND `userid` IN (SELECT `userid` FROM (SELECT `userid` FROM `v4_nation_war_people` WHERE `kind` = 'r') AS `x`)") === 0, 'nobody is on the front and on the road at once');
$r = $pull('war_gates', ['a' => $cities[5]]);
check($r['ok'] && !$pull('war_gates', ['a' => $cities[5]])['ok'] && !$pull('war_gates', ['a' => $D])['ok'] && !$pull('war_gates', ['a' => $A])['ok'], 'a gate can be opened, once, and never a player\'s', $r);
nation_fresh();
check((nation_war_hosts($row(), $B)[$cities[5]]['points'] ?? -99) > ($hosts[$cities[5]]['points'] ?? -99), 'and looks better for it');
$same('after people have left');

echo "\n# what players can say\n";
$id = $row()['id'];
$says = fn (string $k, array $x, int $who): array => nation_says($k, $x, $who);
check($says('peace_sign', ['id' => $id], 2)['ok'] && !$says('peace_sign', ['id' => $id], 2)['ok'] && $says('peace_sign', ['id' => $id], 3)['ok'] && !$says('peace_sign', ['id' => $id + 1], 1)['ok'] && nation_war_signs($id) === 2, 'one name each under the peace');
check(!$says('peace_table', ['a' => $C, 'id' => $id], 2)['ok'] && $says('peace_table', ['a' => $D, 'id' => $id], 4)['ok'] && !$says('peace_table', ['a' => $D, 'id' => $id], 4)['ok'] && $row()['st']['host'] === $D, 'and a player who is Don of another city can offer a table, once');
$t = nation_war_tired(['front' => 0] + $row(), 500, $T + 86400);
$u = nation_war_tired(['front' => 0] + $row(), 0, $T + 86400);
check($t[0] - $u[0] === MCC_NWAR_SIGNS && in_array(MCC_NWAR_TABLE, array_column($u[1], 1), true), 'both count for something, and not for too much', [$t, $u]);
$same('after they have spoken');

echo "\n# to the end of the line\n";
$fell = $fund($B);
$got = $fund($A);
$clout = fn (int $who): int => $one('SELECT `clout` FROM `v4_resident_sway` WHERE `userid` = ?', [$who]);
sway_give($ids[110], 50);
$cl = [$clout($ids[0]), $clout($ids[110])];
$put(['front' => 100]);
$E = $T + 2 * 86400;
$step($E);
$w = $row();
$paid = (int)($w['st']['paid'] ?? 0);
check($w['phase'] === 'peace' && $w['how'] === 'won' && $w['won'] === $A && nation_war() === null, 'at a hundred it is won', $w['how']);
check($paid > 0 && $fund($A) === $got + $paid && $fund($B) === $fell - $paid && $paid <= intdiv($fell - MCC_NATION_FLOOR, 10), 'the loser pays out of its fund, and no more than a tenth of what it has in a day', [$paid, $fell - $fund($B)]);
check($clout($ids[0]) === $cl[0] + 12 && $clout($ids[110]) === $cl[1] - 12, 'the Dons are thought more and less of');
check($one("SELECT COUNT(*) FROM `v4_nation_war_people` WHERE `kind` = 'v' AND `state` < 5") === 0, 'and the front goes home');
if (function_exists('nation_deal_make')) {
    nation_fresh();
    check(($d = nation_deal($B, $A, 'debt')) !== null && $d['money'] === $w['st']['owes'] && nation_deal($B, $A, 'shut') !== null, 'what the fund could not pay is a debt, and the border is shut', [$w['st'], $d ?? null]);
}
nation_war_over($w, 'won', $E);
check($fund($A) === $got + $paid, 'nobody pays twice');
$moved = (int)$out[0]['userid'];
$db->exec('UPDATE `v4_residents` SET `home` = ? WHERE `userid` = ?', [$cities[7], $moved]);
$put(['st' => ['fall' => [$B, $ids[110], $E + 60]]]);
$step($E + 60);
check(!isset($row()['st']['fall']), 'somebody asks the Don who lost whose idea it was, once');
$don($B, $ids[110]);
for ($i = 0, $now = $E + 100; $i < 200 && $row()['phase'] !== 'over'; $i++) {
    $now = max($now + 30, $step($now));
}
$end = array_count_values(array_map(intval(...), array_column($db->all("SELECT `state` FROM `v4_nation_war_people` WHERE `kind` = 'r'"), 'state')));
check($row()['phase'] === 'over' && $now <= $E + 5 * 86400 && array_sum($end) === $sent && !isset($end[1]), 'within some days everybody has made up their mind', [$end, $now - $E]);
check(($end[5] ?? 0) >= 1 && ($end[7] ?? 0) === 1 && $one('SELECT `home` FROM `v4_residents` WHERE `userid` = ?', [$moved]) === $cities[7], 'most go home, some may stay, and one who has moved of their own accord is left alone', $end);
check($one("SELECT COUNT(*) FROM `v4_nation_war_people` AS `p` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `p`.`userid` WHERE `p`.`kind` = 'r' AND `p`.`state` = 5 AND `r`.`home` <> `p`.`from_city`") === 0, 'home is where they came from');
check(count(nation_cards(false, 'past', 'war')) === 1 && nation_cards(false, 'cards', 'war') === [], 'and it is history');
$same('after a whole war');

echo "\n# how else it can end\n";
$ways = [
    'tired' => [['front' => 40, 'ends' => $T + 100], 'tired', 'ahead when the days run out'],
    'even' => [['front' => 10, 'ends' => $T + 100], 'even', 'nobody ahead when the days run out'],
    'week' => [['front' => -5], 'even', 'a game that stood still for ten days'],
    'nobody' => [[], 'nobody', 'an office that stays empty'],
    'player' => [['front' => 60], 'player', 'a player who becomes Don'],
    'flood' => [[], 'flood', 'a river'],
];
foreach ($ways as $k => [$change, $how, $what]) {
    $fresh();
    foreach ([$A, $B] as $c) {
        $don($c, $dons[$c]);
    }
    $start($A, $B, $T);
    $open($T);
    $put($change);
    $f = [$fund($A), $fund($B)];
    $go = $T + 200;
    if ($k === 'nobody') {
        $db->exec('UPDATE `v4_hall_terms` SET `ousted` = 1 WHERE `city` = ?', [$B]);
        $step($go);
        check($row()['phase'] === 'war', 'an office that is empty for an hour ends nothing');
        $go += 7 * 3600;
    } elseif ($k === 'player') {
        $don($B, 4);
        $before = $players();
    } elseif ($k === 'flood') {
        $db->insert('v4_strings', ['kind' => 'flood', 'slot' => 'flood', 'city' => $C, 'began' => $T, 'next' => $T + 86400, 'ends' => $T + 2 * 86400, 'phase' => 'high', 'st' => string_pack(['at' => [$T, $T + 86400, $T + 90000], 'ans' => []]), 'pic_was' => '', 'pic_now' => '']);
    } elseif ($k === 'week') {
        $go = $T + 10 * 86400;
    }
    $logs = $one('SELECT COUNT(*) FROM `v4_nation_log`');
    $step($go);
    $w = $row();
    check($w['phase'] === 'peace' && $w['how'] === $how && $one('SELECT COUNT(*) FROM `v4_nation_log`') === $logs + 1, "{$what}: " . $w['how'], [$w['phase'], $w['how']]);
    check($k === 'tired' ? $fund($B) < $f[1] && $fund($A) - $f[0] === $f[1] - $fund($B) && $fund($A) - $f[0] <= 200000 : [$fund($A), $fund($B)] === $f, $k === 'tired' ? '  and the bill is smaller' : '  and nobody pays');
    $db->exec('DELETE FROM `v4_strings`');
}
$don($B, $dons[$B]);
$fresh();
$start($A, $B, time());
$open(time());
$put(['st' => ['at' => $at('look')]]);
$r = $pull('war_peace', ['id' => $row()['id']]);
check($r['ok'] && !$pull('war_peace', ['id' => $row()['id']])['ok'] && $row()['phase'] === 'war', 'a form of words on the doormat', $r);
$step(time() + 3000);
check($row()['how'] === 'even', 'and an hour later it is signed', $row()['st']['tired'] ?? null);
$fresh();
$start($A, $B, time());
$open(time());
$id = (string)$row()['id'];
$said = $hands(3, 'pull', 'war_end', '0', '0', $id);
check(count(array_filter($said, fn (?array $r): bool => $r !== null && $r['ok'])) === 1 && $row()['how'] === 'stop', 'and it can be ended there and then, once', $said);
$fresh();
$start($A, $B, time());
$don($B, 4);
$step(time());
check($row()['how'] === 'player' && $one("SELECT COUNT(*) FROM `v4_nation_marks` WHERE `kind` = 'peace'") === 0 && !$pull('war_end', ['id' => $row()['id']])['ok'], 'a letter to a city that has a player for a Don since is no letter');
$don($B, $dons[$B]);
$before = $players();

echo "\n# by the clock of the house, from the letter to the last ticket home\n";
foreach ([1, 2] as $round) {                             // whatever the dice say, it is over in time and adds up
    $fresh();
    $db->exec('DELETE FROM `v4_nation_clock`');
    if (function_exists('nation_deals')) {
        foreach (nation_deals() as $d) {
            nation_deal_end((int)$d['id'], 'test', 'and that was that');
        }
        $db->exec('DELETE FROM `v4_nation_marks`');
        nation_fresh();
    }
    $db->exec('UPDATE `users` SET `hospital` = 0, `hp` = `maxhp`, `energy` = `maxenergy` WHERE `user_level` = 0');
    $parts = $GLOBALS['mcc_nation_parts'];
    $GLOBALS['mcc_nation_parts'] = ['war' => $parts['war']];
    $t0 = $T + $round * 7777;
    $start($A, $B, $t0);
    $don($B, $dons[$B], 'proud');
    $all = $funds() + $tills();
    $slow = 0.0;
    $n = 0;
    for ($now = $t0; $now < $t0 + 14 * 86400 && $row()['phase'] !== 'over'; $now += 300) {
        $m = hrtime(true);
        nation_step($now) !== '' && $n++;
        $slow = max($slow, (hrtime(true) - $m) / 1e6);
        $now % 7200 === 0 && $db->exec('UPDATE `users` SET `hospital` = 0, `hp` = `maxhp`, `energy` = `maxenergy` WHERE `user_level` = 0');
    }
    $GLOBALS['mcc_nation_parts'] = $parts;
    $w = $row();
    check($w['phase'] === 'over' && $w['ended'] - $t0 <= (18 + 96 + 2) * 3600 && $now - $w['ended'] <= 5 * 86400 + 600, "round {$round}: " . $w['how'] . ' after ' . round(($w['ended'] - $t0) / 86400, 1) . ' days, with ' . array_sum($w['st']['hurt'] ?? []) . ' hurt and ' . array_sum($w['st']['fled'] ?? []) . " gone, in {$n} steps, the slowest " . round($slow, 1) . ' ms', [$w['phase'], $w['how'], $w['front']]);
    check(array_sum($w['st']['hurt'] ?? []) <= MCC_NWAR_HURT + 1 && $one("SELECT COUNT(*) FROM `v4_nation_war_people` WHERE `state` < 5") === 0, 'nobody is left on a front or on the road', $w['st']);
    check($one('SELECT COUNT(*) FROM `v4_hall_fund` WHERE `balance` < ' . MCC_NATION_FLOOR) === 0 && $funds() + $tills() <= $all && $all - $funds() - $tills() < 50000, 'and what there was is still there, but for wages', $all - $funds() - $tills());
}
$same('after two of them');
check($one('SELECT MAX(CHAR_LENGTH(`line`)) FROM `v4_nation_log`') <= 190, 'every line could be printed');
check(count($db->all("SELECT `line` FROM `v4_nation_log` WHERE `line` LIKE '%{%'")) === 0, 'and every name was filled in');
$bad = trim((string)file_get_contents($errors));
check($bad === '', 'nothing went wrong on the quiet', $bad);
unlink($errors);
echo "\n" . ($failed ? "{$failed} failed" : 'all good') . "\n";
exit($failed ? 1 : 0);
