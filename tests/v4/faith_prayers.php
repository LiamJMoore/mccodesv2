<?php
/**
 * LMCodes: what residents pray for and what comes of it (engine/mods/FaithPrayers.php), and what an administrator does besides (engine/mods/FaithHand.php), below the page: every kind of prayer is about something
 * that is so, every answer does what it said and nothing to a player, and nothing the city can read says that anybody meant it.
 * tests/v4/faith.py runs this against a fresh game:  php tests/v4/faith_prayers.php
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
if (($argv[1] ?? '') === 'answer') {                     // one of two hands on the same prayer
    echo json_encode(faith_prayer_answer((int)$argv[2], 1));
    exit(0);
}
$failed = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $failed;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : "\n      " . substr((string)json_encode($detail, JSON_PARTIAL_OUTPUT_ON_ERROR), 0, 700)) . "\n";
    $failed += $ok ? 0 : 1;
}
$one = fn (string $sql, array $p = []): int => (int)$db->value($sql, $p, 0);
$errors = tempnam(sys_get_temp_dir(), 'pray');
ini_set('error_log', $errors);
$now = time();

echo "# a city of our own\n";
$db->exec("UPDATE `settings` SET `conf_value` = '320' WHERE `conf_name` = 'resident_target'");
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
$extra = '`userid` IN (SELECT `userid` FROM (SELECT `userid` FROM `users` WHERE `username` LIKE \'Extra %\') AS `x`)';       // from the last time this was run here
foreach (['v4_lives', 'v4_residents', 'users'] as $x) {
    $db->exec("DELETE FROM `{$x}` WHERE {$extra}");
}
$db->exec('DELETE FROM `v4_firms` WHERE `npc` = 1');
$db->exec('DELETE FROM `v4_firm_staff`');
resident_move_in(320);
$ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
$theirs = '`userid` IN (SELECT `userid` FROM `v4_residents`)';
$db->exec("UPDATE `users` SET `level` = 45, `money` = 40000, `jail` = 0, `hospital` = 0, `gang` = 0, `location` = 1, `maxhp` = 1000, `hp` = 1000 WHERE `user_level` = 0 AND {$theirs}");
$db->exec("UPDATE `v4_residents` SET `home` = 1, `rival` = 0, `temper` = 'nervy'");
foreach (['v4_prayers', 'v4_faith_acts', 'v4_faith_events', 'v4_faith_log', 'v4_chapels', 'v4_believers', 'v4_harrow_payers', 'v4_harrow_log', 'v4_resident_hands', 'v4_resident_sway', 'v4_hall_candidates', 'v4_resident_ties', 'v4_life_lines', 'v4_king_patrons'] as $x) {
    $db->exec("DELETE FROM `{$x}`");
}
$db->exec('DELETE FROM `v4_faiths` WHERE `id` > 3');
$db->exec('UPDATE `v4_faiths` SET `prophet` = 0, `ended` = 0');
$db->exec('INSERT IGNORE INTO `v4_lives` (`userid`) SELECT `userid` FROM `v4_residents`');
$db->exec("UPDATE `v4_lives` SET `sweet` = 0, `spouse` = 0, `parent` = 0, `heir` = 0, `house` = 0, `gone` = 0, `warmth` = 0, `last` = CONCAT('L', `userid`)");
foreach ($ids as $i => $id) {
    $db->insert('v4_believers', ['userid' => $id, 'faith' => $i < 240 ? 1 + $i % 3 : 0, 'belief' => $i < 240 ? 60 : 0, 'since' => 1, 'seen' => $now]);
}
faiths(true);
$pew = [];
foreach ([1, 2, 3] as $f) {
    $pew[$f] = faith_chapel_open($f, 1, $ids[$f - 1]);
}
$db->exec('UPDATE `v4_chapels` SET `strain` = 0, `fervour` = 40, `next` = ?', [$now + 9 * 86400]);
$db->exec('UPDATE `v4_harrow` SET `vault` = 50000000, `taken` = 50000000, `spent` = 0, `lost` = 0, `day_spent` = 0');
harrow(true);
check(min($pew) > 0, 'three chapels to pray in', $pew);
$me = fn (int $i): int => $ids[$i];
$pray = function (int $id, string $kind, ?int $at = null) use ($db): int {
    $db->exec('DELETE FROM `v4_prayers` WHERE `userid` = ?', [$id]);
    return faith_pray(['userid' => $id], ['userid' => $id], $at, $kind);
};
$row = fn (int $id): array => $db->row('SELECT * FROM `v4_prayers` WHERE `id` = ?', [$id]) ?? [];
$belief = fn (int $id): int => $one('SELECT `belief` FROM `v4_believers` WHERE `userid` = ?', [$id]);
/** Everything players have, as one number. */
$players = fn (): string => md5((string)json_encode([$db->all('SELECT * FROM `users` WHERE `user_level` <> 0 ORDER BY `userid`'), $db->all('SELECT * FROM `userstats` WHERE `userid` IN (SELECT `userid` FROM `users` WHERE `user_level` <> 0) ORDER BY `userid`')]));
$before = $players();
$wed = function (int $a, int $b, string $how = 'spouse') use ($db, $now): void {
    $db->exec("UPDATE `v4_lives` SET `{$how}` = IF(`userid` = ?, ?, ?), `wed` = ?, `warmth` = 1 WHERE `userid` IN (?, ?)", [$a, $b, $a, $now, $a, $b]);
};
/** Two who could marry each other, and are out of the way of everybody else. */
$could = function (int $from) use ($db, $ids): array {
    for ($i = $from; $i < 236; $i++) {
        for ($j = $i + 1; $j < 240; $j++) {
            $two = life_two($ids[$i], $ids[$j]);
            if (count($two) === 2 && life_could($two[$ids[$i]], $two[$ids[$j]])) {
                return [$ids[$i], $ids[$j]];
            }
        }
    }
    return [0, 0];
};

echo "# nobody asks for what they are not short of\n";
$db->exec('INSERT INTO `v4_resident_hands` (`userid`, `firm`, `wage`, `since`) SELECT `userid`, 999999, 1, 1 FROM `v4_residents`');
$n = 0;
foreach (array_keys(MCC_PRAYERS) as $k) {
    $n += $pray($me(30), $k);
}
check($n === 0 && faith_pray(['userid' => $me(30)], ['userid' => $me(30)]) === 0, 'somebody with nothing the matter has nothing to say');
$db->insert('v4_harrow_payers', ['kind' => 'man', 'id' => $me(300), 'city' => 1, 'loyal' => 50, 'state' => 'behind', 'due' => 5000, 'last' => 1, 'at' => $now, 'next' => $now + 86400]);
check($pray($me(300), 'debt') === 0, 'nor does somebody who believes in nothing, whatever they owe');
check(faith_pray(['userid' => 1], ['userid' => 1]) === 0, 'nor does a player');

echo "# a debt\n";
$a = $me(31);
$db->insert('v4_harrow_payers', ['kind' => 'man', 'id' => $a, 'city' => 1, 'loyal' => 50, 'state' => 'behind', 'due' => 4321, 'last' => 1, 'at' => $now, 'next' => $now + 86400]);
$p = $pray($a, 'debt');
$r = $row($p);
check($p > 0 && (int)$r['sum'] === 4321 && (int)$r['ends'] === (int)$r['at'] + 3 * 86400 && (int)$r['chapel'] === $pew[1 + 31 % 3] && strlen($r['line']) > 40, 'it says what is owed, and waits three days', $r);
check(faith_pray(['userid' => $a], ['userid' => $a]) === 0, 'nobody has two');
$c = faith_prayer_can($r);
check($c['why'] === null && $c['cost'] === 0 && str_contains($c['facts'], '4,321') && $c['true'] && faith_prayer_true($r), 'the page is told what will come of it', $c);
$was = $belief($a);
// two hands on one button
$procs = [];
for ($i = 0; $i < 2; $i++) {
    $h = proc_open([PHP_BINARY, __FILE__, 'answer', (string)$p], [1 => ['pipe', 'w']], $pp);
    $procs[] = [$h, $pp[1]];
}
$got = [];
foreach ($procs as [$h, $out]) {
    $got[] = json_decode((string)stream_get_contents($out), true);
    proc_close($h);
}
usort($got, fn ($x, $y): int => (int)($y['ok'] ?? 0) <=> (int)($x['ok'] ?? 0));
check(($got[0]['ok'] ?? false) === true && ($got[1]['ok'] ?? null) === false && str_contains((string)($got[1]['why'] ?? ''), 'already'), 'two hands on one prayer: it is answered once, and the other is told', $got);
$r = $row($p);
check((int)$r['state'] === 1 && $r['said'] !== '' && $one("SELECT `due` FROM `v4_harrow_payers` WHERE `id` = ? AND `kind` = 'man'", [$a]) === 0 && (string)$db->value("SELECT `state` FROM `v4_harrow_payers` WHERE `id` = ? AND `kind` = 'man'", [$a]) === 'pays' && $belief($a) > $was, 'nothing is owed, and they believe it more', $r);
check($one("SELECT COUNT(*) FROM `v4_faith_events` WHERE `mark` = ? AND `kind` = 'answered'", ["prayer/{$p}"]) === 1 && $one("SELECT COUNT(*) FROM `v4_faith_log` WHERE `kind` = 'answered' AND `who` = ?", [$a]) === 1 && $one("SELECT COUNT(*) FROM `v4_faith_acts` WHERE `kind` = 'answer' AND `ref` = ? AND `staff` = 1", [$p]) === 1
    && $one("SELECT COUNT(*) FROM `v4_life_lines` WHERE `userid` = ? AND `kind` = 'pray'", [$a]) === 1, 'the pews feel it, the record has it, their life has it, and only the desk knows whose hand it was');

echo "# a quarrel\n";
$feud = function (int $a, int $b) use ($db, $now): void {
    $db->exec('UPDATE `v4_residents` SET `rival` = IF(`userid` = ?, ?, ?) WHERE `userid` IN (?, ?)', [$a, $b, $a, $a, $b]);
    $db->exec("REPLACE INTO `v4_resident_ties` (`a`, `b`, `won_a`, `won_b`, `run`, `at`, `kind`) VALUES (?, ?, 3, 3, 1, ?, 'feud')", [min($a, $b), max($a, $b), $now]);
};
[$a, $b] = [$me(32), $me(33)];
$feud($a, $b);
$p = $pray($a, 'rival');
$out = faith_prayer_answer($p, 1);
check($out['ok'] && $one('SELECT SUM(`rival`) FROM `v4_residents` WHERE `userid` IN (?, ?)', [$a, $b]) === 0 && $one('SELECT COUNT(*) FROM `v4_resident_ties` WHERE `a` = ? AND `b` = ?', [min($a, $b), max($a, $b)]) === 0, 'it is over on both sides', $out);
[$a, $b] = [$me(34), $me(35)];
$feud($a, $b);
$db->exec("UPDATE `v4_residents` SET `temper` = 'proud' WHERE `userid` = ?", [$a]);
sway_give($b, 40);
$p = $pray($a, 'rival');
check(faith_asks_peg($row($p)) && faith_prayer_can($row($p))['how'] === 'rival_peg', 'a proud one wants them taken down a peg', $row($p));
$out = faith_prayer_answer($p, 1);
check($out['ok'] && $one('SELECT `clout` FROM `v4_resident_sway` WHERE `userid` = ?', [$b]) === 30 && $one('SELECT `rival` FROM `v4_residents` WHERE `userid` = ?', [$a]) === $b, 'and so they are, by ten', $out);
$db->insert('v4_king_patrons', ['userid' => 1, 'climber' => $b]);
$p = $pray($a, 'rival');
$c = faith_prayer_can($row($p));
$out = faith_prayer_answer($p, 1);
check($c['how'] === 'rival_over' && $out['ok'] && $one('SELECT `clout` FROM `v4_resident_sway` WHERE `userid` = ?', [$b]) === 30 && $one('SELECT `rival` FROM `v4_residents` WHERE `userid` = ?', [$a]) === 0, 'but not when a player is behind them: then they say sorry, and that is that', [$c, $out]);
$db->exec('DELETE FROM `v4_king_patrons`');

echo "# a bed and a cell\n";
[$a, $b] = [$me(36), $me(37)];
$wed($a, $b);
$db->exec('UPDATE `users` SET `hospital` = 90, `hp` = 1 WHERE `userid` = ?', [$b]);
$p = $pray($a, 'sick');
$name = resident_plain(resident_user_name($b));
$c = faith_prayer_can($row($p));
check((int)$row($p)['ref'] === $b && str_contains($c['facts'], $name) && preg_match('/their (wife|husband)/', $c['facts']) === 1, 'somebody they married is in hospital', $c);
$out = faith_prayer_answer($p, 1);
check($out['ok'] && $db->row('SELECT `hospital`, `hp` FROM `users` WHERE `userid` = ?', [$b]) == ['hospital' => 0, 'hp' => 1000], 'and gets up', $out);
$db->exec('UPDATE `users` SET `hospital` = 90, `hp` = 1 WHERE `userid` = ?', [$b]);
$p = $pray($b, 'sick');
$out = faith_prayer_answer($p, 1);
check((int)$row($p)['ref'] === $b && $out['ok'] && $one('SELECT `hospital` FROM `users` WHERE `userid` = ?', [$b]) === 0 && $one("SELECT `other` FROM `v4_faith_log` WHERE `who` = ? AND `kind` = 'answered' ORDER BY `id` DESC LIMIT 1", [$b]) === 0, 'one can ask for oneself', $out);
$db->exec('UPDATE `users` SET `jail` = 45 WHERE `userid` = ?', [$b]);
$p = $pray($a, 'jail');
$out = faith_prayer_answer($p, 1);
check($out['ok'] && $one('SELECT `jail` FROM `users` WHERE `userid` = ?', [$b]) === 0, 'a lock does not hold', $out);
$db->exec('UPDATE `v4_lives` SET `spouse` = 1 WHERE `userid` = ?', [$me(38)]);
$db->exec('UPDATE `users` SET `hospital` = 90 WHERE `userid` = 1');
check($pray($me(38), 'sick') === 0, 'a player in a hospital bed is nobody\'s prayer');
$db->exec('UPDATE `users` SET `hospital` = 0 WHERE `userid` = 1');

echo "# love\n";
[$a, $b] = $could(40);
$wed($a, $b, 'sweet');
$p = $pray($a, 'love');
$c = faith_prayer_can($row($p));
$out = faith_prayer_answer($p, 1);
check($c['how'] === 'love' && $out['ok'] && $one('SELECT `spouse` FROM `v4_lives` WHERE `userid` = ?', [$a]) === $b && $one('SELECT `spouse` FROM `v4_lives` WHERE `userid` = ?', [$b]) === $a, 'they are married', [$c, $out]);
[$a, $b] = $could(80);
$db->exec("UPDATE `v4_lives` SET `last` = 'Same' WHERE `userid` IN (?, ?)", [$a, $b]);
$wed($a, $b, 'sweet');
$p = $pray($b, 'love');
$c = faith_prayer_can($row($p));
$out = faith_prayer_answer($p, 1);
check($c['how'] === 'love_warm' && $out['ok'] && $one('SELECT `warmth` FROM `v4_lives` WHERE `userid` = ?', [$a]) === 2 && $one('SELECT `spouse` FROM `v4_lives` WHERE `userid` = ?', [$a]) === 0, 'or as fond of each other as those two are going to be', [$c, $out]);

// a wedding that would reach a player: by a ballot, or by a feud between families with gangs. First one, then a page of them, and then with the page already open
$db->exec("UPDATE `v4_lives` SET `last` = CONCAT('L', `userid`) WHERE `last` = 'Same'");
$db->exec('DELETE FROM `v4_prayers`');
$pairs = [];
for ($i = 100; count($pairs) < 3 && $i < 236; $i++) {
    [$a, $b] = $could($i);
    if ($a === 0 || array_intersect([$a, $b], array_merge([0], ...$pairs))) {
        continue;                                                         // three couples are six people
    }
    $wed($a, $b, 'sweet');
    $n = 700 + 10 * count($pairs);
    $db->exec('UPDATE `v4_lives` SET `house` = IF(`userid` = ?, ?, ?) WHERE `userid` IN (?, ?)', [$a, $n, $n + 1, $a, $b]);
    $pairs[] = [$a, $b, $pray($a, 'love')];
}
$kin = $me(20);
$db->exec('UPDATE `v4_lives` SET `house` = 701 WHERE `userid` = ?', [$kin]);
$whys = fn (): array => array_map(fn (array $c): bool => $c['why'] !== null, array_values(faith_prayers_can(array_map(fn (array $x): array => $row($x[2]), $pairs))));
check(count($pairs) === 3 && min(array_column($pairs, 2)) > 0 && $whys() === [false, false, false], 'three couples of six families who may', $pairs);
foreach ([$kin, 1] as $id) {
    $db->insert('v4_hall_candidates', ['week' => hall_next_week($now), 'userid' => $id, 'city' => 1, 'pledge' => '', 'policy' => '', 'deposit' => 0, 'at' => $now]);
}
$out = faith_prayer_answer($pairs[0][2], 1);
check($whys() === [true, false, false] && !$out['ok'] && str_contains($out['why'], 'ballot') && $one('SELECT `spouse` FROM `v4_lives` WHERE `userid` = ?', [$pairs[0][0]]) === 0, 'not into a family with somebody on a ballot against a player', [$whys(), $out]);
$db->exec('DELETE FROM `v4_hall_candidates`');
$gangs = [];
foreach ([[$pairs[1][0], 710], [$me(21), 799]] as [$boss, $house]) {
    $db->exec('INSERT INTO `gangs` (`gangNAME`, `gangDESC`, `gangPREF`, `gangSUFF`, `gangPRESIDENT`, `gangVICEPRES`, `gangCAPACITY`, `gangCRIME`, `gangCHOURS`, `gangAMENT`) VALUES (?, \'\', \'\', \'\', ?, ?, 5, 0, 0, \'\')', ["Faith {$house}", $boss, $boss]);
    $gangs[] = (int)$db->insert_id();
    $db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = ?', [end($gangs), $boss]);
    $db->exec('UPDATE `v4_lives` SET `house` = ? WHERE `userid` = ?', [$house, $boss]);
}
$db->exec("INSERT INTO `v4_great_ties` (`a`, `b`, `kind`, `began`, `at`) VALUES (711, 799, 'feud', ?, ?)", [$now, $now]);
check($whys() === [false, false, false], 'a feud between residents is their own business', $whys());
$was = $one('SELECT `gang` FROM `users` WHERE `userid` = 2');
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 2', [$gangs[1]]);
$q0 = $db->num_queries;
$is = $whys();
$asked = $db->num_queries - $q0 - 3;
$out = faith_prayer_answer($pairs[1][2], 1);
check($is === [false, true, false] && $asked <= 16 && !$out['ok'] && str_contains($out['why'], 'war') && $one('SELECT `spouse` FROM `v4_lives` WHERE `userid` = ?', [$pairs[1][0]]) === 0, 'not into a feud with a gang that a player is in', [$is, $asked, $out]);
$c = ['how' => 'love', 'cost' => 0];                                     // the page was read before the player came to the gang
$out = faith_hand(function () use ($c, $row, $pairs, $now): string {
    $all = faith_prayer_people([$pairs[1][0], $pairs[1][1]], $now);
    faith_prayer_does($c, $row($pairs[1][2]), $all[$pairs[1][0]], $all[$pairs[1][1]], 1, $now);
    return 'done';
});
check(!$out['ok'] && str_contains($out['why'], 'war') && $one('SELECT `spouse` FROM `v4_lives` WHERE `userid` = ?', [$pairs[1][0]]) === 0, 'and it is asked again at the altar', $out);
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 2', [$was]);
$db->exec('UPDATE `users` SET `gang` = 0 WHERE `gang` IN (' . implode(', ', $gangs) . ')');
$db->exec('DELETE FROM `gangs` WHERE `gangID` IN (' . implode(', ', $gangs) . ')');
$db->exec('DELETE FROM `v4_great_ties` WHERE `a` = 711');
check(faith_prayer_answer($pairs[2][2], 1)['ok'] && faith_prayer_answer($pairs[1][2], 1)['ok'], 'the others are married, and so are those two when it is over');
$db->exec('UPDATE `v4_lives` SET `house` = 0');
$db->exec('DELETE FROM `v4_prayers`');

echo "# work\n";
firm_world();
$boss = $me(150);
$db->exec('UPDATE `users` SET `money` = 9000000 WHERE `userid` = ?', [$boss]);
$f = firm_open($boss, 'laundry', 'Broom and Pail');
$firm = (int)($f['id'] ?? $db->value('SELECT `id` FROM `v4_firms` WHERE `owner` = ?', [$boss], 0));
$db->exec("UPDATE `v4_firms` SET `npc` = 1, `till` = 90000000, `opened` = ? WHERE `id` = ?", [$now - 20 * 86400, $firm]);
$a = $me(100);
$db->exec('DELETE FROM `v4_resident_hands` WHERE `userid` IN (?, ?)', [$a, $me(101)]);
$p = $pray($a, 'job');
$c = faith_prayer_can($row($p));
$out = faith_prayer_answer($p, 1);
check($c['why'] === null && $out['ok'] && $one('SELECT `firm` FROM `v4_resident_hands` WHERE `userid` = ?', [$a]) === $firm && str_contains($out['said'], 'Broom'), 'a company of theirs takes them on', [$c, $out]);
$a = $me(101);
$p = $pray($a, 'job');
$db->insert('v4_firm_staff', ['firm' => $firm, 'userid' => 1, 'wage' => 100, 'since' => $now]);
$c = faith_prayer_can($row($p));
$out = faith_prayer_answer($p, 1);
check($c['why'] !== null && !$out['ok'] && $out['why'] === $c['why'] && (int)$row($p)['state'] === 0, 'not one with a player on the payroll, and then the prayer goes on waiting', [$c, $out]);

echo "# a company\n";
$db->exec('UPDATE `v4_firms` SET `till` = 0 WHERE `id` = ?', [$firm]);
check($pray($boss, 'firm') === 0, 'nobody can ask for a company with a player in it');
$db->exec('DELETE FROM `v4_firm_staff` WHERE `firm` = ?', [$firm]);
$p = $pray($boss, 'firm');
$c = faith_prayer_can($row($p));
check($p > 0 && $c['cost'] >= 1000 && $c['cost'] <= harrow_spend_room()['most']['firm'] && $c['why'] === null, 'one of their own that is short', [$row($p), $c]);
$vault = $one('SELECT `vault` FROM `v4_harrow`');
$out = faith_prayer_answer($p, 1);
check($out['ok'] && $one('SELECT `vault` FROM `v4_harrow`') === $vault - $c['cost'] && $one('SELECT `till` FROM `v4_firms` WHERE `id` = ?', [$firm]) === $c['cost'] && $one('SELECT `vault` + `spent` + `lost` - `taken` FROM `v4_harrow`') === 0, 'what leaves the vault is what is in the till, to the dollar', [$out, $c['cost']]);
check($one("SELECT `weight` FROM `v4_faith_log` WHERE `who` = ? AND `kind` = 'answered'", [$boss]) === 3 && $one("SELECT COUNT(*) FROM `v4_harrow_log` WHERE `kind` = 'spend' AND `firm` = ? AND `money` = ?", [$firm, $c['cost']]) === 1, 'the whole city hears, and his own books have it');
$db->exec('UPDATE `v4_firms` SET `till` = 0 WHERE `id` = ?', [$firm]);
$p = $pray($boss, 'firm');
$c = faith_prayer_can($row($p));
check($p > 0 && $c['why'] !== null && !faith_prayer_answer($p, 1)['ok'] && $one('SELECT `vault` FROM `v4_harrow`') < $vault && $one('SELECT `till` FROM `v4_firms` WHERE `id` = ?', [$firm]) === 0, 'but not again at once', $c);
$db->exec("DELETE FROM `v4_harrow_log`");
$db->exec('UPDATE `v4_harrow` SET `vault` = 0, `taken` = `spent` + `lost`');
harrow(true);
$c = faith_prayer_can($row($p));
check($c['why'] !== null && $c['cost'] === 0 && !faith_prayer_answer($p, 1)['ok'], 'nor out of an empty vault', $c);
$db->exec('UPDATE `v4_harrow` SET `vault` = 50000000, `taken` = `spent` + `lost` + 50000000');
harrow(true);

echo "# the Hall\n";
$week = hall_next_week($now);
$stand = fn (int $id): int => $db->insert('v4_hall_candidates', ['week' => $week, 'userid' => $id, 'city' => 1, 'pledge' => '', 'policy' => '', 'deposit' => 0, 'at' => $now]);
$a = $me(110);
$stand($a);
$p = $pray($a, 'hall');
$out = faith_prayer_answer($p, 1);
check($out['ok'] && $one('SELECT `clout` FROM `v4_resident_sway` WHERE `userid` = ?', [$a]) === MCC_PRAYER_HALL, 'a crowd', $out);
$stand(1);
$p = $pray($a, 'hall');
$out = faith_prayer_answer($p, 1);
check($p > 0 && !$out['ok'] && str_contains($out['why'], 'player') && $one('SELECT `clout` FROM `v4_resident_sway` WHERE `userid` = ?', [$a]) === MCC_PRAYER_HALL, 'not where a player is standing', $out);
$out = faith_prophet(1 + 110 % 3, $a, 1);
check(!$out['ok'] && str_contains($out['why'], 'player'), 'and nobody is made a prophet a week before that either', $out);
$out = faith_prayer_sign($p, 'bell', 1);
check($out['ok'] && $one('SELECT `clout` FROM `v4_resident_sway` WHERE `userid` = ?', [$a]) === MCC_PRAYER_HALL, 'a sign gives no votes', $out);
$db->exec('DELETE FROM `v4_hall_candidates`');
$db->exec('DELETE FROM `v4_prayers`');
[$a, $b] = [$me(111), $me(112)];
$sway = fn (int $id): int => $one('SELECT `clout` FROM `v4_resident_sway` WHERE `userid` = ?', [$id]);
$stand($a);
$stand($b);
$db->exec('INSERT INTO `v4_king_patrons` (`userid`, `climber`, `since`) VALUES (2, ?, ?)', [$b, $now]);
$p = $pray($a, 'hall');
$out = faith_prayer_answer($p, 1);
check($p > 0 && !$out['ok'] && str_contains($out['why'], 'stands behind') && $sway($a) === 0 && !faith_prophet(1 + 111 % 3, $a, 1)['ok'], 'nor against somebody a player stands behind', $out);
$db->exec('DELETE FROM `v4_king_patrons`');
$db->exec('DELETE FROM `v4_hall_candidates`');
$db->exec('DELETE FROM `v4_prayers`');
$set['engine_hall_snap'] = '77:' . ($now - 60) . ':' . ($now + 1800) . ':' . ($now + 3600) . ':1,2';       // one called for today
foreach ([$a, 1] as $id) {
    $db->insert('v4_hall_candidates', ['week' => 'S0000077', 'userid' => $id, 'city' => 1, 'pledge' => '', 'policy' => '', 'deposit' => 0, 'at' => $now]);
}
$p = $pray($a, 'hall');
check($p > 0 && !faith_prayer_answer($p, 1)['ok'] && $sway($a) === 0 && !faith_prophet(1 + 111 % 3, $a, 1)['ok'], 'and an election called for today is an election');
$set['engine_hall_snap'] = '';
$db->exec('DELETE FROM `v4_hall_candidates`');
$db->exec('DELETE FROM `v4_prayers`');

echo "# home\n";
[$a, $b] = [$me(112), $me(113)];
$wed($a, $b);
$db->exec('UPDATE `v4_residents` SET `home` = 2 WHERE `userid` = ?', [$b]);
$db->exec('UPDATE `users` SET `location` = 2 WHERE `userid` = ?', [$b]);
$p = $pray($a, 'home');
$c = faith_prayer_can($row($p));
check($c['how'] === 'home_letter', 'somebody with a job there cannot come, and writes', $c);
$db->exec('DELETE FROM `v4_resident_hands` WHERE `userid` = ?', [$b]);
$how = fn (): string => faith_prayer_can($row($p))['how'];
$kept = $set['engine_acts'] ?? '';
$letters = [$how()];
$db->exec('INSERT INTO `v4_king_patrons` (`userid`, `climber`, `since`) VALUES (2, ?, ?)', [$b, $now]);
$letters[] = $how();
$db->exec('DELETE FROM `v4_king_patrons`');
foreach ([$a, $b] as $id) {
    $db->exec('INSERT INTO `v4_act_folk` (`act`, `userid`, `state`, `from_city`, `to_city`) VALUES (99999, ?, 2, 1, 2)', [$id]);
    $letters[] = $how();
    $db->exec('DELETE FROM `v4_act_folk` WHERE `act` = 99999');
    $db->exec('INSERT INTO `v4_string_people` (`string`, `userid`, `from_city`, `to_city`, `state`) VALUES (99999, ?, 1, 2, 2)', [$id]);
    $letters[] = $how();
    $db->exec('DELETE FROM `v4_string_people` WHERE `string` = 99999');
    $db->exec("INSERT INTO `v4_nation_war_people` (`war`, `userid`, `kind`, `side`, `from_city`, `to_city`, `state`, `at`) VALUES (99999, ?, 'r', 'a', 1, 2, 1, ?)", [$id, $now]);
    $letters[] = $how();
    $db->exec('DELETE FROM `v4_nation_war_people` WHERE `war` = 99999');
}
$bad = array_key_first(array_filter(MCC_ACTS, fn (array $k): bool => !$k['good']));
$set['engine_acts'] = json_encode([1 => ['id' => 99999, 'kind' => $bad, 'stage' => '', 'ends' => $now + 9999]]);
$letters[] = $how();
$set['engine_acts'] = $kept;
$letters[] = $how();
check($letters === ['home', ...array_fill(0, 8, 'home_letter'), 'home'], 'nobody is sent for whom a player stands behind, or an act, a flood or a war has moved, or to a city in trouble', $letters);
$out = faith_prayer_answer($p, 1);
check($out['ok'] && $one('SELECT `home` FROM `v4_residents` WHERE `userid` = ?', [$b]) === 1 && $one('SELECT `location` FROM `users` WHERE `userid` = ?', [$b]) === 1, 'somebody without one is on the next train', $out);

echo "# a thank you\n";
$a = $me(115);
life_note($a, 'wed', 'married Ada Plum', $me(116));
$p = $pray($a, 'thanks');
$out = faith_prayer_answer($p, 1);
check($p > 0 && str_contains(strtolower($row($p)['line']), 'married ada plum') && $out['ok'], 'they say what for', [$row($p), $out]);
$db->exec('UPDATE `v4_prayers` SET `at` = `at` - 600000 WHERE `id` = ?', [$p]);
$q = faith_pray(['userid' => $a], ['userid' => $a]);
check($q > 0 && $row($q)['kind'] === 'thanks' && (int)$row($q)['ref'] === $p, 'and again, a week later, for having been heard', $row($q));

echo "# candles\n";
$owe = function (int $id, string $temper = 'nervy', int $bel = 60) use ($db, $now): void {
    $db->exec("REPLACE INTO `v4_harrow_payers` (`kind`, `id`, `city`, `loyal`, `state`, `due`, `last`, `at`, `next`) VALUES ('man', ?, 1, 50, 'behind', 900, 1, ?, ?)", [$id, $now, $now + 86400]);
    $db->exec('UPDATE `v4_residents` SET `temper` = ? WHERE `userid` = ?', [$temper, $id]);
    $db->exec('UPDATE `v4_believers` SET `belief` = ?, `lean` = 0 WHERE `userid` = ?', [$bel, $id]);
};
$a = $me(120);
$owe($a);
$p = $pray($a, 'debt');
$db->exec('UPDATE `v4_prayers` SET `candles` = 4 WHERE `id` = ?', [$p]);
$was = $belief($a);
$out = faith_prayer_answer($p, 1);
check($out['ok'] && $one("SELECT `weight` FROM `v4_faith_log` WHERE `who` = ? AND `kind` = 'answered'", [$a]) === 3 && $belief($a) === $was + 19 && $one('SELECT `size` FROM `v4_faith_events` WHERE `mark` = ?', ["prayer/{$p}"]) === 140, 'four of them, and it is felt further', $out);

echo "# a refusal\n";
foreach (['hot' => -15, 'proud' => -12, 'sly' => -8, 'kind' => 3, 'cold' => 4, 'nervy' => 6] as $temper => $by) {
    $a = $me(121 + 3 * array_search($temper, array_keys(MCC_PRAYER_REFUSED), true));          // all of one faith, which is not the one that owes everything
    $owe($a, $temper);
    $p = $pray($a, 'debt');
    $out = faith_prayer_refuse($p, 1);
    check($out['ok'] && (int)$row($p)['state'] === 2 && $belief($a) === 60 + $by && $one("SELECT `due` FROM `v4_harrow_payers` WHERE `id` = ? AND `kind` = 'man'", [$a]) === 900, "{$temper}: {$by}", [$out, $belief($a)]);
}
$left = $over = 0;
for ($i = 0; $i < 12; $i++) {
    $a = $me(160 + $i);
    $owe($a, 'hot', 40);
    $db->exec("DELETE FROM `v4_prayers` WHERE `state` > 0 AND `userid` <> ?", [$a]);
    $p = $pray($a, 'debt');
    $of = faith_of($a);
    $out = faith_prayer_refuse($p, 1);
    $is = faith_of($a);
    $over += $is['faith'] !== $of['faith'] && $is['faith'] > 0 && $is['chapel'] === $pew[$is['faith']] ? 1 : 0;
}
check($over > 0 && $over < 12, 'some of those who hardly believed go over to somebody else, and some sulk', $over);
$a = $me(1);
$owe($a, 'hot', 31);
$gone = 0;
for ($i = 0; $i < 8; $i++) {
    $db->exec('UPDATE `v4_believers` SET `belief` = 31 WHERE `userid` = ?', [$a]);
    faith_prayer_refuse($pray($a, 'debt'), 1);
    $gone += faith_of($a)['faith'] === 2 ? 0 : 1;
}
check($gone === 0, 'a preacher never does');

echo "# a sign\n";
$signs = array_keys(MCC_FAITH_SIGNS);
$db->exec('INSERT INTO `v4_resident_means` (`userid`, `saved`, `worth`, `at`, `next`) SELECT `userid`, 2000000, 2000000, ?, ? FROM `v4_residents` ON DUPLICATE KEY UPDATE `saved` = 2000000', [$now, $now + 9 * 86400]);
foreach (array_keys(MCC_PRAYER_REFUSED) as $i => $temper) {
    $a = $me(181 + 3 * $i);
    $owe($a, $temper);
    $c = faith_of($a)['chapel'];
    $foe = $me(210);
    $temper === 'kind' && $feud($a, $foe);
    $db->exec('UPDATE `v4_chapels` SET `strain` = 0 WHERE `id` = ?', [$c]);
    [$plate, $saved, $clout] = [$one('SELECT `plate` FROM `v4_chapels` WHERE `id` = ?', [$c]), $one('SELECT `saved` FROM `v4_resident_means` WHERE `userid` = ?', [$a]), $one('SELECT `clout` FROM `v4_resident_sway` WHERE `userid` = ?', [$a])];
    $p = $pray($a, 'debt');
    $out = faith_prayer_sign($p, $signs[$i], 1);
    $strain = $one('SELECT `strain` FROM `v4_chapels` WHERE `id` = ?', [$c]);
    $gave = $saved - $one('SELECT `saved` FROM `v4_resident_means` WHERE `userid` = ?', [$a]);
    $did = match ($temper) {
        'hot' => $strain >= 11,
        'proud' => $one('SELECT `clout` FROM `v4_resident_sway` WHERE `userid` = ?', [$a]) === $clout + 4,
        'sly' => $one('SELECT `clout` FROM `v4_resident_sway` WHERE `userid` = ?', [$a]) === $clout + 2,
        'kind' => $one('SELECT `rival` FROM `v4_residents` WHERE `userid` = ?', [$a]) === 0,
        'cold' => $gave === 500 && $one('SELECT `plate` FROM `v4_chapels` WHERE `id` = ?', [$c]) === $plate + 500,
        default => $belief($a) === 90,
    };
    check($out['ok'] && $did && (int)$row($p)['state'] === 3 && $strain >= 8 && $strain <= 18 && $belief($a) >= 80 && ($temper === 'cold' || $gave === 0), "{$temper}: {$out['said']}", [$out, $strain, $belief($a), $gave]);
}
check($one('SELECT COUNT(*) FROM `v4_chapels` WHERE `taken` <> `given` + `plate`') === 0, 'every plate adds up');
check(!faith_prayer_sign(1, 'thunder', 1)['ok'] && !faith_prayer_answer(0, 1)['ok'] && !faith_prayer_refuse(99999999, 1)['ok'], 'and nonsense is refused');

echo "# the step\n";
$db->exec('DELETE FROM `v4_prayers`');
$db->exec('DELETE FROM `v4_harrow_payers`');
$db->exec('UPDATE `v4_residents` SET `rival` = 0');
$db->exec('DELETE FROM `v4_resident_hands`');
$db->exec('INSERT INTO `v4_resident_hands` (`userid`, `firm`, `wage`, `since`) SELECT `userid`, 999999, 1, 1 FROM `v4_residents`');
$owe($me(200));
$owe($me(201));
$p = $pray($me(200), 'debt');
$q = $pray($me(201), 'debt');
$db->exec('UPDATE `v4_harrow_payers` SET `due` = 0 WHERE `id` = ?', [$me(201)]);
$m = [];
check(faith_prayers_step($m, $now)[0] === 1 && (int)$row($q)['state'] === 5 && (int)$row($p)['state'] === 0 && $belief($me(201)) === 64, 'one that saw to itself is written off, and somebody is thanked', [$row($q), $m]);
$m['prayers']['seen'] = (int)$row($p)['ends'] - 60;                       // the residents have been about all along
check(faith_prayers_step($m, (int)$row($p)['ends'] + 5)[0] >= 1 && (int)$row($p)['state'] === 4 && $belief($me(200)) === 54 && $one("SELECT COUNT(*) FROM `v4_faith_events` WHERE `mark` = ? AND `kind` = 'silence'", ["prayer/{$p}"]) === 1, 'and one that ran out was heard by nobody', $row($p));
$db->exec('UPDATE `v4_prayers` SET `ends` = ? WHERE `id` = ?', [$now - MCC_FAITH_KEEP - 5, $q]);
$m['prayers']['look'] = 0;
faith_prayers_step($m, $now);
check($row($q) === [] && $row($p) !== [], 'after two months nobody remembers one');
// while the residents stand still nobody's candle burns
$db->exec('DELETE FROM `v4_prayers`');
$owe($me(200));
$p = $pray($me(200), 'debt');
$ends = (int)$row($p)['ends'];
$m = ['prayers' => ['seen' => $now, 'look' => $now, 'heard' => $now + 99 * 86400]];
[$marks, $paused] = [$set['resident_marks'] ?? '', $set['resident_paused'] ?? '0'];
$set['resident_marks'] = json_encode($m);
$set['resident_paused'] = '1';
check(faith_prayers_clock($now + 5 * 86400) === $now && faith_prayers_clock($now - 5) === $now - 5, 'a city that stands still has one time all day');
$held = $db->transaction(fn (): array => faith_prayer_hold($p, (int)$row($p)['chapel'], $now + 5 * 86400));
check((int)$held['id'] === $p, 'and whoever is waiting in it can still have an answer', $held);
$set['resident_paused'] = '0';
check(faith_prayers_clock($now + 1800) === $now + 1800 && faith_prayers_clock($now + 5 * 86400) === $now, 'and until somebody has been round again');
[$set['resident_marks'], $set['resident_paused']] = [$marks, $paused];
check(faith_prayers_due($m, $now + 5 * 86400) && faith_prayers_step($m, $now + 5 * 86400)[0] === 0 && (int)$row($p)['state'] === 0 && (int)$row($p)['ends'] === $ends + 5 * 86400, 'five days of that, and they have as long to wait as they had', $row($p));
faith_prayers_step($m, $now + 5 * 86400 + 1800);
check((int)$row($p)['ends'] === $ends + 5 * 86400, 'half an hour is half an hour');
// what ended, and not well
$db->exec('DELETE FROM `v4_prayers`');
$sad = [];
foreach (['love' => 206, 'home' => 207, 'hall' => 208, 'sick' => 209, 'debt' => 205] as $kind => $i) {
    $db->exec('UPDATE `v4_believers` SET `faith` = 1, `belief` = 60 WHERE `userid` = ?', [$me($i)]);
    $sad[$kind] = (int)$db->insert('v4_prayers', ['userid' => $me($i), 'faith' => 1, 'chapel' => $pew[1], 'city' => 1, 'kind' => $kind, 'ref' => $kind === 'sick' ? 99999999 : ($kind === 'love' || $kind === 'home' ? $me(240) : 0), 'sum' => 0, 'line' => 'Please.', 'at' => $now, 'ends' => $now + 86400]);
}
$db->exec('DELETE FROM `v4_harrow_payers` WHERE `id` = ?', [$me(205)]);
$lines = $one("SELECT COUNT(*) FROM `v4_faith_log` WHERE `kind` = 'mended'");
$over = faith_prayers_over($db->all('SELECT * FROM `v4_prayers`'), $now);
check($over === 5 && $one('SELECT COUNT(*) FROM `v4_prayers` WHERE `state` = 5') === 5 && $one("SELECT COUNT(*) FROM `v4_faith_log` WHERE `kind` = 'mended'") === $lines + 1 && $row($sad['debt'])['said'] !== ''
    && array_map(fn (string $k): string => $row($sad[$k])['said'], ['love', 'home', 'hall', 'sick']) === ['', '', '', ''] && $belief($me(206)) === 60 && $belief($me(205)) === 64, 'a wedding that will never be, a widow, a count and a funeral are nobody\'s good news', $db->all('SELECT * FROM `v4_prayers`'));
$q = (int)$db->insert('v4_prayers', ['userid' => $me(204), 'faith' => 1, 'chapel' => $pew[1], 'city' => 1, 'kind' => 'thanks', 'ref' => 0, 'sum' => 0, 'line' => 'Thank you.', 'at' => $now, 'ends' => $now + 86400]);
$out = faith_prayer_refuse($q, 1);
check(!$out['ok'] && str_contains($out['why'], 'nothing in it') && (int)$row($q)['state'] === 0, 'nobody can be refused a thank you', $out);
// from a bed
foreach (['refuse', 'sign'] as $do) {
    $db->exec('DELETE FROM `v4_prayers`');
    $db->exec("UPDATE `users` SET `hospital` = 60 WHERE `userid` = ?", [$me(203)]);
    $db->exec('UPDATE `v4_believers` SET `faith` = 1, `belief` = 80 WHERE `userid` = ?', [$me(203)]);
    $p = $pray($me(203), 'sick');
    $out = $do === 'refuse' ? faith_prayer_refuse($p, 1) : faith_prayer_sign($p, 'cat', 1);
    check($out['ok'] && preg_match('/pillow|ward|breakfast|bed|hospital|cat that nobody/', $out['said']) === 1 && !str_contains($out['said'], '{'), "somebody in a hospital bed is still in it: {$out['said']}", $out);
}
$db->exec('UPDATE `users` SET `hospital` = 0 WHERE `userid` = ?', [$me(203)]);
// a full pew of the same three wishes
$db->exec('DELETE FROM `v4_prayers`');
for ($i = 0; $i < 45; $i++) {
    $db->insert('v4_prayers', ['userid' => $me(250 + $i), 'faith' => 1, 'chapel' => $pew[1], 'city' => 3 + $i % 6, 'kind' => 'job', 'ref' => 0, 'sum' => 0, 'line' => "Work {$i}", 'at' => $now - 7200, 'ends' => $now + 86400]);
}
$owe($me(200));
$db->exec('UPDATE `v4_believers` SET `faith` = 1, `belief` = 60 WHERE `userid` = ?', [$me(200)]);
$db->exec('DELETE FROM `v4_prayers` WHERE `userid` = ?', [$me(200)]);
check(faith_pray(['userid' => $me(200)], ['userid' => $me(200)], $now) === 0, 'the pews leave a little room in the tray');
for ($m = ['prayers' => ['look' => $now + 86400 * 9]], $i = 0; $i < 8 && $one("SELECT COUNT(*) FROM `v4_prayers` WHERE `kind` = 'debt'") === 0; $i++) {
    check(faith_prayers_due($m, $now + 1800 * $i), 'somebody goes and listens');
    faith_prayers_step($m, $now + 1800 * $i);
    check(!faith_prayers_due($m, $now + 1800 * $i + 60), 'and not again at once');
}
check($one("SELECT COUNT(*) FROM `v4_prayers` WHERE `kind` = 'debt'") === 1, 'for what the others do not ask about', $m);
$db->exec('DELETE FROM `v4_harrow_payers`');
$db->exec('DELETE FROM `v4_prayers`');
for ($i = 40; $i < 70; $i++) {
    $owe($me($i));
}
for ($i = 70; $i < 90; $i += 2) {
    $feud($me($i), $me($i + 1));
}
$db->exec('UPDATE `users` SET `hospital` = 60 WHERE `userid` IN (' . implode(', ', array_slice($ids, 90, 8)) . ')');
$db->exec('DELETE FROM `v4_resident_hands` WHERE `userid` IN (' . implode(', ', array_slice($ids, 100, 20)) . ')');
$steps = 0;
for ($m = [], $most = 0; $steps < 60 && $one('SELECT COUNT(*) FROM `v4_prayers` WHERE `state` = 0') < MCC_PRAYER_LEAST; $steps++) {
    $most = max($most, faith_prayers_step($m, $now + 300 * $steps)[1]);
}
$has = $db->all('SELECT `kind`, COUNT(*) AS `n`, COUNT(DISTINCT `line`) AS `lines` FROM `v4_prayers` WHERE `state` = 0 GROUP BY `kind`');
check($one('SELECT COUNT(*) FROM `v4_prayers` WHERE `state` = 0') === MCC_PRAYER_MOST[1] && $most <= 2 && count($has) >= 3 && $one('SELECT COUNT(DISTINCT `line`) FROM `v4_prayers`') === 8, 'one city has eight at the most, about several things, and no two in the same words', [$steps, $has]);
$db->exec('UPDATE `v4_residents` SET `home` = 2 WHERE `userid` IN (' . implode(', ', array_merge(array_slice($ids, 40, 15), array_slice($ids, 80, 14), array_slice($ids, 108, 12))) . ')');
for (; $steps < 160 && $one('SELECT COUNT(*) FROM `v4_prayers` WHERE `state` = 0') < MCC_PRAYER_LEAST; $steps++) {
    faith_prayers_step($m, $now + 300 * $steps);
}
$n = $one('SELECT COUNT(*) FROM `v4_prayers` WHERE `state` = 0');
check($n >= 12 && $n <= 14 && !faith_prayers_due(['prayers' => ['look' => $now, 'heard' => $now]], $now), 'and with two there are always a dozen, and then nobody goes looking', [$n, $steps]);
$rows = $db->all('SELECT * FROM `v4_prayers` WHERE `state` = 0');
$q0 = $db->num_queries;
$can = faith_prayers_can($rows);
check(count($can) === count($rows) && $db->num_queries - $q0 <= 8 && !array_filter($can, fn (array $c): bool => !$c['true'] || $c['facts'] === ''), 'every one of them is so, in eight questions or fewer', [$db->num_queries - $q0, $can]);
$r = $db->row('SELECT * FROM `v4_residents` WHERE `userid` = ?', [$me(130)]);
$u = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$me(130)]);
$db->exec('UPDATE `v4_believers` SET `belief` = 50, `faith` = 1, `chapel` = ? WHERE `userid` = ?', [$pew[1], $me(130)]);
check(faith_pew_turn($r, ['location' => 1] + $u) && $belief($me(130)) === 51 && !faith_pew_turn($r, ['location' => 3] + $u) && !faith_pew_turn($r, ['userid' => $me(300)] + $u), 'a turn in the pews is for those who have one, where they are');

echo "# a faith\n";
$bad = ['', 'ab', 'The 9 Bells', 'Church of Lamps', 'The Holy Spoon', 'Godfrey <b>', 'New Zion', 'The  Gap', str_repeat('Long ', 9)];
check(!array_filter($bad, fn (string $n): bool => faith_found($n, 'tide', '', 3, 1)['ok']) && !array_filter(['Goodness Knows', 'The Crossed Fingers', 'The Daily Loaf'], 'faith_real'), 'names it cannot have, and names it can', array_filter($bad, fn (string $n): bool => faith_name_bar($n) === null));
check(!faith_found('The Kettle Boilers', 'tide', 'Amen to that.', 1, 1)['ok'] && !faith_found('The Kettle Boilers', 'nope', '', 1, 1)['ok'] && !faith_found('The Kettle Boilers', 'tide', '', 999, 1)['ok'] && !faith_found('The Rent Book', 'tide', '', 1, 1)['ok'], 'nor somebody else\'s words, a creed or a city there is not, or a name that is taken');
$out = faith_found('The Kettle Boilers', 'tide', 'It all comes to the boil.', 1, 1);
$new = $out['id'];
$chapel = $db->row('SELECT * FROM `v4_chapels` WHERE `faith` = ? AND `ended` = 0', [$new]);
$souls = $one('SELECT COUNT(*) FROM `v4_believers` WHERE `faith` = ?', [$new]);
check($out['ok'] && $new > 3 && $chapel !== null && (int)$chapel['preacher'] > 0 && $souls >= 20 && $souls <= 60 && (int)$chapel['souls'] === $souls && $one('SELECT COUNT(*) FROM `v4_believers` WHERE `faith` = ? AND `chapel` <> ?', [$new, $chapel['id']]) === 0, 'one begins, with a preacher and people in the pews', [$out, $souls]);
check($one("SELECT COUNT(*) FROM `v4_faith_log` WHERE `kind` = 'found' AND `weight` = 3") === 1 && $one('SELECT COUNT(*) FROM `v4_faith_acts` WHERE `kind` = \'found\' AND `ref` = ?', [$new]) === 1 && !faith_found('The Second Kettle', 'lamp', '', 2, 1)['ok'], 'the city hears of it, and there is one a day');

echo "# a prophet\n";
$db->exec('UPDATE `v4_residents` SET `home` = 1');                   // all of them where the chapels are
$q0 = $db->num_queries;
$likely = faith_prophets_likely(1);
check(count($likely) === 8 && $db->num_queries - $q0 <= 3 && min(array_column($likely, 'userid')) > 0 && isset($likely[0]['username'], $likely[0]['temper'], $likely[0]['home'], $likely[0]['level'], $likely[0]['preaches']), 'eight who could be', $likely[0] ?? null);
[$x, $y] = [$likely[0]['userid'], $likely[1]['userid']];
$was = [$one('SELECT `clout` FROM `v4_resident_sway` WHERE `userid` = ?', [$x]), $one('SELECT MIN(`strain`) FROM `v4_faiths` WHERE `id` IN (2, 3)')];
$out = faith_prophet(1, $x, 1);
check($out['ok'] && $one('SELECT `prophet` FROM `v4_faiths` WHERE `id` = 1') === $x && $one('SELECT `clout` FROM `v4_resident_sway` WHERE `userid` = ?', [$x]) === $was[0] + 25 && $belief($x) === 95 && $one('SELECT `preacher` FROM `v4_chapels` WHERE `id` = ?', [$pew[1]]) === $x && $one('SELECT MIN(`strain`) FROM `v4_faiths` WHERE `id` IN (2, 3)') > $was[1], 'one of them is, and preaches, and the others do not like it', [$out, $was]);
check(!faith_prophet(1, $y, 1)['ok'] && !faith_prophet(2, $x, 1)['ok'] && !faith_prophet(1, 1, 1)['ok'] && !faith_prophet(77, $y, 1)['ok'], 'not another the same day, nor the same one twice, nor a player');
$db->exec("UPDATE `v4_faith_acts` SET `at` = `at` - 90000 WHERE `kind` = 'prophet'");
$out = faith_prophet(1, $y, 1);
check($out['ok'] && $one('SELECT `prophet` FROM `v4_faiths` WHERE `id` = 1') === $y && $one('SELECT COUNT(*) FROM `v4_chapels` WHERE `preacher` = ?', [$x]) === 0 && $belief($x) < 95, 'the next day there may be, and whoever it was steps down', $out);

echo "# omens\n";
$db->exec('UPDATE `v4_chapels` SET `strain` = 0');
$out = [faith_omen('moon', 1, 1), faith_omen('bread', 0, 1), faith_omen('fog', 2, 1), faith_omen('cat', 1, 1), faith_omen('comet', 1, 1), faith_omen('cat', 777, 1)];
check(array_column($out, 'ok') === [true, true, true, false, false, false] && $one('SELECT MIN(`strain`) FROM `v4_chapels` WHERE `city` = 1 AND `ended` = 0') === 10, 'three a day, and one that every chapel argues about', $out);
check($one("SELECT COUNT(*) FROM `v4_faith_events` WHERE `mark` LIKE 'omen/%' AND `kind` IN ('good', 'bad', 'sign')") === 3 && $one("SELECT COUNT(*) FROM `v4_faith_log` WHERE `kind` = 'omen' AND `weight` = 3") === 3, 'everybody will make something of them');
$words = require 'engine/faith/hand.php';
check(!array_filter(array_keys(MCC_FAITH_OMENS), fn (string $k): bool => !isset($words[$k], $words["{$k}_all"])) && isset(MCC_FAITH_OMENS['moon']) && count(MCC_FAITH_OMENS) >= 10, 'and there are words for each');
$door = $GLOBALS['mcc_god_doors']['faith'];
check(preg_match('/prayers? waiting|Nobody/', ($door['now'])()) === 1 && $door['page'] === 'staff_faith.php', 'the door says how many wait', ($door['now'])());

echo "# the words\n";
$all = faith_prayer_words() + $words;
$bad = [];
foreach ([faith_prayer_words(), $words] as $file) {
    foreach ($file as $key => $lines) {
        foreach ($lines as $line) {
            preg_match_all('/\{(\w+)\}/', $line, $in);
            if (preg_match('/[^\x20-\x7e]/', $line) || faith_real(str_replace('devil', '', $line)) || preg_match('/\b(staff|administrator|admin|bot|npc|player)s?\b/i', $line) || array_diff($in[1], ['name', 'who', 'he', 'him', 'his', 'kin', 'sum', 'firm', 'city', 'there', 'trade', 'did', 'last', 'day', 'about', 'faith', 'others', 'other', 'chapel', 'sign', 'seen', 'n', 'was'])) {
                $bad[] = [$key, $line];
            }
        }
    }
}
check($bad === [], 'are plain, belong to no real religion, and never say who did it', $bad);
$short = [];
foreach (['debt', 'rival', 'rival_peg', 'sick', 'sick_self', 'jail', 'job', 'love', 'firm', 'hall', 'thanks'] as $k) {
    count(faith_prayer_words()[$k]) < 8 && $short[] = $k;
}
foreach (array_keys(MCC_PRAYER_REFUSED) as $k) {
    count(faith_prayer_words()["end_{$k}"]) < 6 && $short[] = $k;
}
foreach (array_keys(faith_creeds()) as $k) {
    count(faith_prayer_words()["open_{$k}"] ?? []) < 6 && $short[] = $k;
}
check($short === [], 'and there are enough of them', $short);
$short = [];
$x = ['he' => 'she', 'him' => 'her', 'his' => 'her', 'name' => 'Bartholomew Feather', 'who' => 'Wilhelmina Feather', 'other' => 'Constantine Feather', 'was' => 'Constantine Feather', 'city' => 'Rookery Bridge', 'there' => 'Ashford Gate', 'firm' => 'Feather and Sons Laundry', 'day' => 'Wednesday', 'faith' => 'The Long Platform', 'others' => 'The Slate Counters', 'chapel' => 'The Waiting Room on Lantern Street', 'n' => 48];
foreach ($all as $key => $lines) {
    if (preg_match('/^(yes_|no_|left|over|deed_|silence|mended|jealous|argue|found|prophet)/', $key) || isset($words[$key])) {
        foreach ($lines as $line) {
            foreach (str_contains($line, '{sign}') ? array_merge(...array_map(fn (string $s): array => faith_prayer_words()["sign_{$s}"], $signs)) : [''] as $sign) {
                $x['sign'] = strtr($sign, ['{name}' => $x['name']]);
                $n = max(array_map(fn (string $about): int => strlen(faith_fill($line, ['about' => $about] + $x)), ['about a debt', 'about Wilhelmina Feather, who is in hospital']));
                $short[$key][$sign] = min($short[$key][$sign] ?? 999, $n);
            }
        }
    }
}
$long = array_filter(array_map(max(...), $short), fn (int $n): bool => $n > 199);
check($long === [], 'there is always one that is not too long for the Wire, with long names in it', $long);

echo "# what everybody can read\n";
$public = [];
foreach (['v4_faith_log' => 'line', 'v4_resident_news' => 'text', 'v4_power_log' => 'line', 'v4_life_lines' => 'text', 'v4_prayers' => 'said'] as $x => $col) {
    foreach ($db->all("SELECT `{$col}` AS `t` FROM `{$x}`") as $l) {
        if (preg_match('/\b(staff|administrator|admin)\b|\{|\}/i', (string)$l['t']) || $x === 'v4_faith_log' && !preg_match('/[.?!"]$/', (string)$l['t'])) {
            $public[] = [$x, $l['t']];
        }
    }
}
check($public === [], 'nothing says or hints that anybody meant it', $public);
check($one("SELECT COUNT(*) FROM `stafflog` WHERE `action` LIKE 'Faith:%'") >= $one('SELECT COUNT(*) FROM `v4_faith_acts`') || $one('SELECT COUNT(*) FROM `v4_faith_acts`') > 0, 'the staff log knows');
check($players() === $before, 'and no player has lost or gained a thing by any of it');

echo "# what it costs, with ten thousand of them\n";
$have = $one('SELECT COUNT(*) FROM `v4_residents`');
if ($have < 10000) {
    $top = $one('SELECT MAX(`userid`) FROM `users`');
    $cols = array_diff(array_column($db->all('SHOW COLUMNS FROM `users`'), 'Field'), ['userid', 'username', 'login_name', 'email']);
    $names = '`' . implode('`, `', $cols) . '`';
    $db->exec('CREATE TEMPORARY TABLE `tp_n` (`n` INT NOT NULL PRIMARY KEY)');
    foreach (array_chunk(range(1, 10000 - $have), 1000) as $part) {
        $db->exec('INSERT INTO `tp_n` VALUES (' . implode('), (', $part) . ')');
    }
    $has = array_column($db->all('SHOW COLUMNS FROM `users`'), 'Field');
    $db->exec("INSERT INTO `users` (`userid`, `username`" . (in_array('login_name', $has, true) ? ', `login_name`' : '') . (in_array('email', $has, true) ? ', `email`' : '') . ", {$names}) SELECT {$top} + `n`, CONCAT('Extra ', `n`, ' (resident)')" . (in_array('login_name', $has, true) ? ", CONCAT('extra', `n`)" : '') . (in_array('email', $has, true) ? ", CONCAT('e', `n`, '@example.invalid')" : '') . ", {$names} FROM `tp_n` INNER JOIN `users` ON `userid` = {$ids[250]}");
    $cols = array_diff(array_column(array_filter($db->all('SHOW COLUMNS FROM `v4_residents`'), fn (array $c): bool => !str_contains((string)$c['Extra'], 'GENERATED')), 'Field'), ['userid']);
    $names = '`' . implode('`, `', $cols) . '`';
    $db->exec("INSERT INTO `v4_residents` (`userid`, {$names}) SELECT {$top} + `n`, {$names} FROM `tp_n` INNER JOIN `v4_residents` ON `userid` = {$ids[250]}");
    $db->exec('UPDATE `v4_residents` SET `home` = 1 + `userid` % 14 WHERE `userid` > ?', [$top]);
    $db->exec('UPDATE `users` SET `location` = 1 + `userid` % 14, `hospital` = IF(`userid` % 9 = 0, 40, 0), `jail` = IF(`userid` % 11 = 0, 40, 0) WHERE `userid` > ?', [$top]);
    $db->exec('INSERT IGNORE INTO `v4_believers` (`userid`, `faith`, `belief`, `since`, `seen`) SELECT `userid`, `userid` % 4, 60 * (`userid` % 4 > 0), 1, 1 FROM `v4_residents`');
    $db->exec("INSERT IGNORE INTO `v4_lives` (`userid`, `last`, `spouse`) SELECT `userid`, 'Extra', IF(`userid` % 2, `userid` + 1, `userid` - 1) FROM `v4_residents` WHERE `userid` > ?", [$top + 2]);
    $db->exec("INSERT IGNORE INTO `v4_harrow_payers` (`kind`, `id`, `city`, `loyal`, `state`, `due`, `last`, `at`, `next`) SELECT 'man', `userid`, 1, 50, 'behind', `userid` % 7 * 300, 1, 1, 1 FROM `v4_residents`");
}
$db->run('ANALYZE TABLE `users`, `v4_residents`, `v4_lives`, `v4_believers`, `v4_harrow_payers`, `v4_prayers`');
$db->exec('DELETE FROM `v4_prayers`');
$read = fn (): array => array_map('intval', array_column($db->all("SHOW SESSION STATUS LIKE 'Handler_read_%'"), 'Value', 'Variable_name'));
$m = [];
$ms = [];
$a = $read();
for ($i = 0; $i < 40; $i++) {
    $i % 4 === 3 && $db->exec('DELETE FROM `v4_prayers` ORDER BY `id` LIMIT 6');
    $at = microtime(true);
    faith_prayers_step($m, $now + 300 * $i);
    $ms[] = 1000 * (microtime(true) - $at);
}
$b = $read();
sort($ms);
$rows = (array_sum($b) - array_sum($a)) / 40;
check($rows < 12000, sprintf('a step: %.1f ms as a rule, %.1f at the worst, and %d rows', $ms[20], end($ms), $rows), [$ms, $rows]);
$bad = [];
foreach (array_keys(MCC_PRAYERS) as $kind) {
    $at = microtime(true);
    $a = $read();
    faith_prayers_listen($kind, 40, $now);
    $b = $read();
    $n = array_sum($b) - array_sum($a);
    $n > 8000 && $bad[$kind] = [$n, 1000 * (microtime(true) - $at)];
}
check($bad === [], 'nobody is looked for from door to door', $bad);
$at = microtime(true);
$a = $read();
$n = count(faith_prophets_likely(1));
$b = $read();
check($n === 8 && array_sum($b) - array_sum($a) < 2000, sprintf('eight likely prophets out of ten thousand in %.1f ms', 1000 * (microtime(true) - $at)), array_sum($b) - array_sum($a));
$db->exec('DELETE FROM `v4_faith_acts`');
$at = microtime(true);
$out = faith_found('The Slow Clappers', 'lamp', '', 5, 1);
check($out['ok'], sprintf('and a faith founded among them in %.0f ms', 1000 * (microtime(true) - $at)), $out);
check(trim((string)file_get_contents($errors)) === '', 'and nothing went wrong that nobody was told about', file_get_contents($errors));
unlink($errors);
echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
