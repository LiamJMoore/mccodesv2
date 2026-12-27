<?php
/**
 * LMCodes: what Old Man Harrow does to everybody at once (engine/mods/HarrowPlans.php): that the money adds up to the dollar, that everybody has it once, and that no player is given or loses anything.
 * tests/v4/harrow_plans.py runs this against a fresh game:  php tests/v4/harrow_plans_engine.php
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
if (($argv[1] ?? '') === 'plan') {                       // one of several hands at once
    echo json_encode(harrow_plan($argv[2], json_decode($argv[3], true), 1));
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
    return $said;
};
$errors = tempnam(sys_get_temp_dir(), 'hv');
ini_set('error_log', $errors);

echo "# a city of our own\n";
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
$players = fn (): array => ['users' => $db->all('SELECT * FROM `users` WHERE `user_level` <> 0 ORDER BY `userid`'), 'bags' => $db->all('SELECT * FROM `inventory` WHERE `inv_userid` IN (SELECT `userid` FROM `users` WHERE `user_level` <> 0) ORDER BY `inv_id`'),
    'firm' => $db->all('SELECT * FROM `v4_firms` WHERE `npc` = 0 ORDER BY `id`'), 'laundry' => $db->all('SELECT * FROM `v4_firms` WHERE `id` = ?', [$F2]), 'crew' => $db->all('SELECT * FROM `v4_firm_staff` WHERE `userid` < 10 ORDER BY `userid`'), 'fir' => $db->all('SELECT * FROM `gangs` WHERE `gangID` = ?', [$D]),
    'kitty' => $one('SELECT `kitty` FROM `v4_resident_gangs` WHERE `gang` = ?', [$D]), 'vaults' => $db->all('SELECT `gangID`, `gangMONEY`, `gangCRYSTALS`, `gangPRESIDENT` FROM `gangs` ORDER BY `gangID`'), 'owner' => $one('SELECT `saved` FROM `v4_resident_means` WHERE `userid` = ?', [$ids[41]]),
    'funds' => $db->all('SELECT * FROM `v4_hall_fund` ORDER BY `city`'), 'ledger' => $one('SELECT COUNT(*) FROM `v3_ledger` WHERE `userid` IN (SELECT `userid` FROM `users` WHERE `user_level` <> 0)')];
$before = $players();
$same = function (string $when) use ($players, &$before): void {
    $now = $players();
    check($now === $before, "{$when}: no player, nothing with a player in it and no vault of a gang has a dollar more or less", array_keys(array_filter($now, fn (mixed $v, string $k): bool => $v !== $before[$k], ARRAY_FILTER_USE_BOTH)));
};
/** What he has, and an opinion for everybody: $loyal for all, on a quiet day. */
$him = function (int $vault, int $rate, int $heat, int $loyal = 60) use ($db): void {
    $db->exec('UPDATE `v4_harrow` SET `rate` = ?, `rate_was` = ?, `rate_at` = 0, `heat` = ?, `heat_at` = ?, `strike` = 0, `cap` = 0, `cap_until` = 0, `vault` = ?, `taken` = ?, `spent` = 0, `lost` = 0, `day` = 0, `day_spent` = 0 WHERE `id` = 1', [$rate, $rate, $heat, time(), $vault, $vault]);
    $db->exec('DELETE FROM `v4_harrow_log`');
    $db->exec('DELETE FROM `v4_harrow_payers`');
    $db->exec("INSERT INTO `v4_harrow_payers` (`kind`, `id`, `city`, `loyal`, `at`, `next`) SELECT 'man', `userid`, 1, ?, ?, ? FROM `v4_resident_means`", [$loyal, time(), time() + 86400]);
    $db->exec("INSERT INTO `v4_harrow_payers` (`kind`, `id`, `city`, `loyal`, `at`, `next`, `seen`) SELECT 'gang', `gang`, 1, ?, ?, ?, `kitty` FROM `v4_resident_gangs`", [$loyal, time(), time() + 86400]);
    harrow(true);
};
$adds = function (): bool {
    $h = harrow(true);
    return $h['vault'] === $h['taken'] - $h['spent'] - $h['lost'] && $h['vault'] >= 0;
};
$him(50000000, 10, 80);
check(count($ids) >= 300 && string_players_in([$D]) && !string_players_in([$A, $B, $C]) && string_firm_free($F1) && !string_firm_free($F2), 'residents with money put by, gangs, companies, and players among them', count($ids));

$plan = function (string $kind, array $in = []): array {
    $r = harrow_plan($kind, $in, 1);
    harrow(true);
    return $r;
};
$walk = function (): int {
    $n = 0;
    foreach (harrow_plans_on() as $p) {
        while (harrow_plan_round($p['id']) > 0) {
            $n++;
        }
    }
    return $n;
};
$fresh = fn (): int => $db->exec('UPDATE `v4_harrow_plans` SET `at` = `at` - 864000');
$home = fn (): array => $db->row('SELECT * FROM `v4_harrow_plans` ORDER BY `id` DESC LIMIT 1');

echo "\n# every company\n";
$him(50000000, 10, 400);
$tills = fn (): array => array_column($db->all("SELECT `id`, `till` FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open'"), 'till', 'id');
$free = harrow_plan_who('firms', 0, 5000);
check(in_array($F1, $free, true) && in_array($F3, $free, true) && !in_array($F2, $free, true) && !in_array($mine, $free, true) && count($free) === harrow_plan_heads('firms'), 'it is for the companies residents own, and not for one with a player in it', $free);
$was = $tills();
$r = $plan('firms', ['sum' => 100007 * count($free)]);
check($r['ok'] && $home()['each'] == 100007 && harrow()['spent'] === 100007 * count($free) && $adds() && harrow()['heat'] === 360 && $tills() === $was, 'the whole of it is set aside when he says so, more than a fifth or not, and the mood is better', [$r, harrow()]);
check(!$plan('firms', ['sum' => 5000000])['ok'], 'and there is no second one while somebody is going round');
$walk();
$now = $tills();
check(!array_filter($free, fn (int $id): bool => (int)$now[$id] - (int)$was[$id] !== 100007) && $now[$F2] === $was[$F2] && $home()['ended'] > 0 && (int)$home()['paid'] === 100007 * count($free) && $adds() && $one('SELECT `favour` FROM `v4_harrow_payers` WHERE `kind` = \'man\' AND `id` = ?', [$ids[40]]) === 12, 'every one of them has the same, once, and its owner remembers', [$home(), array_intersect_key($now, array_flip($free))]);
$same('every company');
$again = $plan('firms', ['sum' => 5000000]);
check(!$again['ok'] && str_contains($again['why'], 'Not again before'), 'not twice in a day', $again);

echo "\n# every gang\n";
$kitty = fn (): array => array_map(intval(...), array_column($db->all('SELECT `gang`, `kitty` FROM `v4_resident_gangs` WHERE `gang` IN (?, ?, ?, ?)', [$A, $B, $C, $D]), 'kitty', 'gang'));
$him(50000000, 10, 80);
$was = $kitty();
$heads = harrow_plan_heads('gangs');
$r = $hands(4, 'plan', 'gangs', json_encode(['sum' => 50000 * $heads + 2]));
check(count(array_filter($r, fn (?array $x): bool => $x['ok'] ?? false)) === 1 && $one("SELECT COUNT(*) FROM `v4_harrow_plans` WHERE `kind` = 'gangs'") === 1 && harrow(true)['spent'] === 50000 * $heads && $adds(), 'four clicks are one', $r);
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 2', [$C]);                   // a player goes into one of them while he is on his way
$walk();
$now = $kitty();
check($now[$A] - $was[$A] === 50000 && $now[$B] - $was[$B] === 50000 && $now[$C] === $was[$C] && $now[$D] === $was[$D] && harrow(true)['spent'] === 50000 * ($heads - 1) && $adds(), 'two have theirs; the one that has a player by then has not, and its share is downstairs again', [$was, $now, harrow()]);
check($one("SELECT `seen` FROM `v4_harrow_payers` WHERE `kind` = 'gang' AND `id` = ?", [$A]) === $now[$A], 'and he does not ask for a tenth of his own present');
$db->exec('UPDATE `users` SET `gang` = 0 WHERE `userid` = 2');
$same('every gang');

echo "\n# every resident\n";
$him(50000000, 10, 80);
$cap = resident_pocket(45);
$db->exec("UPDATE `users` SET `money` = ? WHERE `user_level` = 0 AND {$theirs}", [$cap - 3000]);
$db->exec("UPDATE `users` SET `money` = 10 WHERE `userid` IN (?, ?)", [$ids[60], $ids[300]]);
$db->exec('UPDATE `v4_resident_means` SET `next` = ' . MCC_HANDS_NEVER . ' WHERE `userid` = ?', [$ids[62]]);
$before = $players();
$means = fn (int $id): array => array_map(intval(...), $db->row('SELECT `saved`, `worth` FROM `v4_resident_means` WHERE `userid` = ?', [$id]) ?? ['saved' => -1, 'worth' => -1]);
$had = [$means($ids[60]), $means($ids[61]), $means($ids[62])];
$all = harrow_plan_heads('people');
$r = $plan('people', ['sum' => 10000 * $all]);
$steps = $walk();
$money = fn (int $id): int => $one('SELECT `money` FROM `users` WHERE `userid` = ?', [$id]);
check($r['ok'] && $steps === (int)ceil($all / 150) && (int)$home()['n'] === $all && (int)$home()['paid'] === 10000 * $all && $adds(), 'everybody has been called on once, a few at a time', [$r, $steps, $home()]);
check($money($ids[60]) === 10010 && $means($ids[60]) === $had[0] && $money($ids[61]) === $cap && $means($ids[61]) === ['saved' => $had[1]['saved'] + 7000, 'worth' => $had[1]['worth'] + 7000], 'it fills a pocket to the top, and the rest is put by', [$money($ids[60]), $money($ids[61]), $means($ids[61]), $had]);
check($means($ids[62]) === ['saved' => $had[2]['saved'] + 7000, 'worth' => $had[2]['worth']] && $one("SELECT MAX(`money`) FROM `users` WHERE `user_level` = 0 AND {$theirs}") === $cap, 'also for somebody whose worth is nobody\'s business, and no pocket is fuller than full', $means($ids[62]));
$same('every resident');
$db->exec("UPDATE `users` SET `money` = 200 WHERE `userid` IN (?, ?, ?)", [$ids[70], $ids[71], $ids[72]]);
check(harrow_plan_heads('poor') >= 3 && harrow_plan_heads('poor') < 10, 'only a few have nothing', harrow_plan_heads('poor'));
$r = $plan('poor', ['sum' => 4000 * harrow_plan_heads('poor'), 'city' => 1]);
$walk();
check($r['ok'] && $money($ids[70]) === 4200 && $money($ids[80]) === $cap && $adds(), 'and it goes to them alone', [$r, $money($ids[70])]);

echo "\n# he can be called back\n";
$fresh();
$him(50000000, 10, 80);
$plan('people', ['sum' => 100 * $all]);
$id = (int)$home()['id'];
harrow_plan_round($id);
$r = harrow_plan_stop($id);
check($r['ok'] && !harrow_plan_stop($id)['ok'] && harrow_plan_round($id) === 0 && harrow(true)['vault'] === 50000000 - 15000 && harrow()['day_spent'] === 15000 && $adds(), 'half way, and what he still had is downstairs', [$r, harrow()]);

echo "\n# what cannot be\n";
$fresh();
$him(1000000, 10, 80);
$bad = [];
foreach ([['sofa', []], ['firms', []], ['firms', ['sum' => 5]], ['firms', ['sum' => 900000000]], ['people', ['sum' => -400]], ['people', ['sum' => 100000, 'city' => 999]], ['boys', []], ['wreck', ['city' => 999]], ['pot', ['sum' => 1]], ['pot', ['sum' => 1000001]], ['pot', ['sum' => 99000000]], ['war', ['a' => $A, 'b' => $D]], ['war', ['a' => $A, 'b' => $A]], ['crack', []], ['slump', ['city' => 999]], ['sick', ['city' => 1, 'strength' => 9]]] as [$k, $in]) {
    $r = $plan($k, $in);
    (!$r['ok'] && strlen($r['why']) > 10 && harrow()['vault'] === 1000000 && harrow()['heat'] === 80) || $bad[] = [$k, $in, $r, harrow()];
}
check($bad === [] && harrow_plans_on() === [] && $one('SELECT COUNT(*) FROM `v4_harrow_log`') === 0 && $one('SELECT COUNT(*) FROM `v4_strings`') === 0, 'nothing for nobody, nowhere, for nothing or for more than there is; and each no costs nothing', $bad);

echo "\n# beds, cells and hats\n";
$him(50000000, 10, 80);
$db->exec("UPDATE `users` SET `hospital` = 50, `hospreason` = 'x' WHERE `userid` IN (?, ?, 2)", [$ids[90], $ids[91]]);
$db->exec("UPDATE `users` SET `jail` = 50, `jail_reason` = 'x' WHERE `userid` IN (?, 3)", [$ids[92]]);
$db->exec('UPDATE `users` SET `hospital` = 50, `hospreason` = ? WHERE `userid` = ?', ["Hospitalized by <a href='viewuser.php?u=2'>player1</a>", $ids[93]]);
$before = $players();
[$w, $c] = [$plan('wards'), $plan('cells')];
check($w['ok'] && $c['ok'] && $one("SELECT COUNT(*) FROM `users` WHERE (`hospital` > 0 OR `jail` > 0) AND `user_level` = 0 AND {$theirs}") === 1 && $one('SELECT `hospital` FROM `users` WHERE `userid` = ?', [$ids[93]]) === 50 && harrow()['spent'] === 2 * 500 + 2000 && $adds(), 'the wards and the cells are empty, at so much a head, but for the one a player put there', [$w, $c, harrow()]);
check(!$plan('wards')['ok'], 'and not again today');
$sum = fn (): int => $one('SELECT SUM(`saved`) FROM `v4_resident_means`');
$was = $sum();
$r = $plan('pot', ['sum' => 2000000]);
check($r['ok'] && abs($sum() - $was - 2000000) < 5000 && $adds() && $one('SELECT COUNT(*) FROM `v4_harrow_payers` WHERE `favour` = 60') === 1, 'one of them has won all of it', [$r, $sum() - $was]);
$same('beds, cells and a sweepstake');

echo "\n# the bad ones\n";
$him(50000000, 10, 80);
$r = $plan('boys', ['city' => 1]);
$n = $one("SELECT COUNT(*) FROM `users` WHERE `hospital` BETWEEN 30 AND 90 AND `hospreason` = 'Answered the door' AND `user_level` = 0");
check($r['ok'] && $n >= 25 && $n <= (int)ceil(count($ids) / 10) && harrow()['spent'] === 1000 * $n && harrow()['heat'] === 140 && $adds(), 'one in ten has answered the door', [$r, $n, harrow()]);
$conds = fn (): array => array_map(intval(...), array_column($db->all('SELECT `id`, `cond` FROM `v4_firms`'), 'cond', 'id'));
$db->exec('UPDATE `v4_firms` SET `cond` = 900 WHERE `id` IN (?, ?)', [$F1, $F3]);
$was = $conds();
$r = $plan('wreck', ['city' => 1]);
$now = $conds();
check($r['ok'] && $now[$F1] === 680 && $now[$F3] === 680 && $now[$F2] === $was[$F2] && $now[$mine] === $was[$mine] && $adds(), 'no windows in the companies of residents, and every one in a player\'s', [$r, $was, $now]);
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = 2000000 WHERE `gang` IN (?, ?)', [$A, $B]);
$vault = harrow()['vault'];
$r = $plan('shake');
$now = $kitty();
check($r['ok'] && $now[$A] === 1500000 && $now[$B] === 1500000 && harrow()['vault'] - $vault >= 1000000 && $adds() && $one("SELECT `favour` FROM `v4_harrow_payers` WHERE `kind` = 'gang' AND `id` = ?", [$A]) === -25, 'a quarter of the kitties is his, and they know it', [$r, $now, harrow()]);
[$vault, $was] = [harrow()['vault'], $sum()];
$top = $means($rich = $ids[259]);
$r = $plan('soak');
check($r['ok'] && $was - $sum() === harrow()['vault'] - $vault && $was > $sum() && $means($rich)['saved'] === $top['saved'] - intdiv($top['saved'] * 16, 100) && $adds(), 'the richest have paid, and it adds up', [$r, $top, $means($rich)]);
$same('the bad ones');

echo "\n# what is somebody else's doing\n";
$him(50000000, 10, 80);
$db->exec('UPDATE `users` SET `location` = 1 WHERE `user_level` <> 0');
$before = $players();
$price = harrow_plan_price('boom');
$r = $plan('boom', ['city' => 1]);
check($r['ok'] && $price === 1500000 && harrow()['spent'] === $price && harrow()['heat'] === 60 && $one("SELECT `strength` FROM `v4_strings` WHERE `kind` = 'trade' AND `city` = 1") === 1 && $adds(), 'good times are a string, and he has paid for it', [$r, harrow()]);
$r2 = $plan('slump', ['city' => 1]);
check(!$r2['ok'] && harrow()['spent'] === $price && harrow()['heat'] === 60, 'and what the strings say no to costs nothing', $r2);
$db->exec('UPDATE `v4_resident_gangs` SET `feud` = 0');
$r = $plan('war', ['a' => $A, 'b' => $B]);
check($r['ok'] ? $one("SELECT COUNT(*) FROM `v4_strings` WHERE `kind` = 'war' AND `ended` = 0") === 1 && harrow()['spent'] > $price : harrow()['spent'] === $price, 'a war is bought, or it is not', $r);
$db->exec('UPDATE `v4_harrow` SET `vault` = 4000, `taken` = 4000, `spent` = 0 WHERE `id` = 1');
check(!$plan('sick', ['city' => 1, 'strength' => 1])['ok'] && $one("SELECT COUNT(*) FROM `v4_strings` WHERE `kind` = 'sick'") === 0 && harrow()['vault'] === 4000, 'and nobody poisons a well for less than it costs');
$same('strings');

echo "\n# what the city hears\n";
$words = require 'engine/harrow/plans.php';
$dull = [];
foreach ($words as $k => $lines) {
    foreach ($lines as $l) {
        (isset(MCC_HARROW_PLANS[$k]) && strlen($l) < 180 && preg_match('/^[\x20-\x7e]+$/', $l) && !preg_match('/harrow|\$|staff|player|game/i', $l)) || $dull[] = $l;
    }
}
foreach (MCC_HARROW_PLANS as $k => $p) {
    $p[3] === 'string' || isset($words[$k]) || $dull[] = $k;
}
check($dull === [] && $one("SELECT COUNT(*) FROM `v4_power_log` WHERE `kind` IN ('plan', 'luck')") > 8, 'something each time, and never who', $dull);
$m = [];
$fresh();
$him(50000000, 10, 80);
$plan('gangs', ['sum' => 1000 * harrow_plan_heads('gangs')]);
($GLOBALS['mcc_resident_steps']['harrowplans']['do'])($m);
check(harrow_plans_on() === [], 'the residents\' clock takes him round by itself');
check(trim((string)file_get_contents($errors)) === '', 'and nothing was complained of', substr((string)file_get_contents($errors), 0, 600));
unlink($errors);
echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
