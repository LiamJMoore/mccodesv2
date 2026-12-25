<?php
/**
 * LMCodes: work going today, below the pages. tests/v4/res2_work.py runs this against a fresh game:  php tests/v4/res2_work_engine.php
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
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : "\n      " . substr((string)json_encode($detail, JSON_PARTIAL_OUTPUT_ON_ERROR), 0, 400)) . "\n";
    $failed += $ok ? 0 : 1;
}
$one = fn (string $sql, array $p = []): int => (int)$db->value($sql, $p, 0);

// a city with sixty more residents, all of them up, and one more recipe than it had: two things from a shop in the first city, and a bench that costs 50
for ($n = 0; $n < 60; $n++) {
    resident_arrive($n);
}
$hour = (int)date('G');
$db->exec("UPDATE `v4_residents` SET `starts` = ? WHERE `state` = 1", [$hour]);
$db->exec("UPDATE `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` SET `u`.`location` = 1, `u`.`hospital` = 0, `u`.`jail` = 0");
resident_prices_keep();
$thing = fn (string $name, int $buy, int $sell): int => $db->insert('items', ['itmtype' => 1, 'itmname' => $name, 'itmdesc' => 'x', 'itmbuyprice' => $buy, 'itmsellprice' => $sell, 'itmbuyable' => (int)($buy > 0)]);
$first = $one('SELECT `shopID` FROM `shops` WHERE `shopLOCATION` = 1 ORDER BY `shopID` LIMIT 1') ?: $db->insert('shops', ['shopLOCATION' => 1, 'shopNAME' => 'Corner shop', 'shopDESCRIPTION' => '']);
$part = $thing('Test Spring', 100, 60);
$db->insert('shopitems', ['sitemSHOP' => $first, 'sitemITEMID' => $part]);
$unsold = $thing('Test Relay', 100, 60);                    // no shop has it
$made = $thing('Test Mousetrap', 0, 90);
$cheap = $thing('Test Kettle', 120, 60);                    // a shop would sell this for less than it costs to make
$recipe = function (int $gives, int $of, array $more = []) use ($db): int {
    $id = $db->insert('v3_recipes', $more + ['name' => 'Test', 'result_item' => $gives, 'result_qty' => 1, 'min_level' => 1, 'cost' => 50, 'enabled' => 1]);
    $db->insert('v3_recipe_parts', ['recipe' => $id, 'item' => $of, 'qty' => 2]);
    return $id;
};
$good = $recipe($made, $part);
$bad = ['a part no shop has' => $recipe($made, $unsold), 'a thing a shop has for less' => $recipe($cheap, $part), 'a recipe that is switched off' => $recipe($made, $part, ['enabled' => 0]), 'a dozen at a time' => $recipe($made, $part, ['result_qty' => 12]),
    'too high a level' => $recipe($made, $part, ['min_level' => 101]), 'too dear' => $recipe($made, $part, ['cost' => 90000000])];

// what is asked for
$all = $db->all('SELECT `r`.*, `u`.`location` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1');
$offers = fn (array $me): array => array_values(array_filter(array_map(fn (array $r): ?array => resident_offer($r, $r, $me), $all)));
check(count(array_keys(MCC_RESIDENT_WORK_KINDS, 'fetch', true)) * 3 >= count(MCC_RESIDENT_WORK_KINDS), 'one job in three or more is fetching something');
$sold = fn (int $item, int $level): bool => $db->value('SELECT 1 FROM `shopitems` AS `k` INNER JOIN `shops` AS `s` ON `s`.`shopID` = `k`.`sitemSHOP` INNER JOIN `cities` AS `c` ON `c`.`cityid` = `s`.`shopLOCATION` INNER JOIN `items` AS `i` ON `i`.`itmid` = `k`.`sitemITEMID` WHERE `k`.`sitemITEMID` = ? AND `c`.`cityminlevel` <= ? AND `i`.`itmbuyable` = 1 LIMIT 1', [$item, $level]) !== null;
$seen = $wrong = [];
foreach (array_merge(...array_fill(0, 20, [1, 3, 4, 10, 30, 100])) as $n => $level) {
    // many players, so that the day's draw does not matter. Those of the higher levels have a car
    $me = ['userid' => 900000 + $level * 100 + $n, 'level' => $level, 'location' => 1];
    $level < 10 || $db->insert('v4_motor_cars', ['userid' => $me['userid'], 'model' => array_key_first(MCC_MOTORS_MODELS), 'paint' => 'black', 'cond' => 90, 'taken' => time()]);
    foreach ($offers($me) as $o) {
        $seen[$level][$o['kind']] = ($seen[$level][$o['kind']] ?? 0) + 1;
        $cost = match ($o['kind']) {
            'fetch' => $o['qty'] * $one('SELECT `itmbuyprice` FROM `items` WHERE `itmid` = ?', [$o['ref']]),
            'make' => array_column(resident_work_makes($level), 'making', 'item')[$o['ref']] ?? -1,
            'carry' => $level > 2 ? MCC_TRAVEL_FARE : 0,
            default => 0,
        };
        if ($o['pay'] - $cost !== (int)round(phone_day($level) * MCC_RESIDENT_JOB_PAY / 100 / 5) * 5 || ($o['kind'] === 'fetch' && !$sold($o['ref'], $level)) || ($o['kind'] === 'make' && $cost > phone_day($level) * 0.06) || ($o['kind'] === 'carry' && $o['ref'] === 1) || str_contains(resident_offer_text($o), '{')) {
            $wrong[] = [$level, $o];
        }
    }
}
check($wrong === [], 'every job pays the same share of a day and what it costs, and can be done by whoever is asked', array_slice($wrong, 0, 2));
check(array_diff(array_keys(array_merge(...array_values($seen))), ['fetch', 'settle', 'carry', 'make', 'race', 'house']) === [], 'and there are six kinds of job', $seen);
check(!isset($seen[4]['race']) && !isset($seen[3]['race']) && !isset($seen[3]['house']) && !isset($seen[1]['race']), 'nobody without a car is asked to race, and nobody too new to break in', $seen);
check(isset($seen[30]['race'], $seen[30]['house'], $seen[30]['make'], $seen[10]['race'], $seen[4]['house']), 'and those who can are', $seen);
check(min(array_map(fn (array $k): float => ($k['fetch'] ?? 0) / array_sum($k), $seen)) >= 0.28, 'about a third of what anybody hears is still fetching', $seen);
$makes = [...array_column(resident_work_makes(7), 'id'), ...array_column(resident_work_makes(30), 'id')];
check(array_filter($bad, fn (int $id): bool => in_array($id, $makes)) === [], 'nothing is asked for that cannot be made for what is paid: ' . implode(', ', array_keys($bad)));
check((int)(array_column(resident_work_makes(7), 'making', 'id')[$good] ?? 0) === 250, 'what is asked for costs its parts and the bench', resident_work_makes(7));

// each of them, taken, tried too soon, done and paid
$db->exec('UPDATE `users` SET `level` = 30, `location` = 1, `jail` = 0, `hospital` = 0, `money` = 0 WHERE `userid` = 2');
$giver = (int)$all[0]['userid'];
$put = function (string $kind, int $ref) use ($db, $giver): array {
    $db->exec('DELETE FROM `v4_resident_jobs` WHERE `userid` = 2');
    $db->insert('v4_resident_jobs', ['userid' => 2, 'day' => date('Y-m-d'), 'resident' => $giver, 'kind' => $kind, 'ref' => $ref, 'qty' => 1, 'pay' => 500, 'taken' => time(), 'ends' => time() + 9999]);
    return resident_job(2);
};
$ago = time() - 60;
$race = fn (int $at, int $course) => $db->insert('v4_motor_races', ['userid' => 2, 'day' => date('Y-m-d'), 'course' => $course, 'week' => turf_week(), 'place' => 4, 'run' => '', 'at' => $at]);
$night = fn (int $at, string $state, int $ended) => $db->insert('v4_prowl_jobs', ['userid' => 2, 'city' => 1, 'door' => 1, 'stay' => 1, 'at' => $at, 'ended' => $ended, 'state' => $state, 'scene' => '{}']);
$fight = resident_job_missing(['kind' => 'settle', 'userid' => 2, 'ref' => $giver, 'taken' => time()]);
$steps = [
    'make' => [$made, fn () => null, fn () => item_add(2, $made, 1)],
    'race' => [0, fn () => $race($ago, 1), fn () => $race(time(), 2)],
    'house' => [0, function () use ($night, $ago): void {
        $night($ago, 'clear', $ago + 5);
        $night($ago, 'clear', time());                      // begun before the job was taken
        $night(time(), 'law', time());
        $night(time(), 'empty', time());
        $night(time(), 'on', 0);
    }, fn () => $night(time(), 'clear', time())],
];
foreach ($steps as $kind => [$ref, $before, $do]) {
    $before();
    $j = $put($kind, $ref);
    $why = resident_job_done(2);
    $card = resident_job_card($j, 'x');
    check(is_string($why) && $why !== $fight && $one('SELECT `money` FROM `users` WHERE `userid` = 2') === 0 && !str_contains($card, 'Win a fight'), "{$kind}: what was done before it was taken does not count, and it says what is missing", $why);
    $do();
    $paid = resident_job_done(2);
    $again = resident_job_done(2);
    check($paid === 500 && is_string($again) && $one('SELECT `money` FROM `users` WHERE `userid` = 2') === 500, "{$kind}: done, it is paid for, once", [$paid, $again]);
    $db->exec('UPDATE `users` SET `money` = 0 WHERE `userid` = 2');
}
check($one('SELECT COALESCE(SUM(`inv_qty`), 0) FROM `inventory` WHERE `inv_userid` = 2 AND `inv_itemid` = ?', [$made]) === 0, 'what was made is handed over');

// who is shown
$db->exec('DELETE FROM `v4_resident_jobs` WHERE `userid` = 2');
$me = $db->row('SELECT * FROM `users` WHERE `userid` = 2');
$home = function () use ($db, $me): int {
    [$sql, $with] = resident_work_home_sql($me);
    return (int)$db->value("SELECT {$sql}", $with);
};
$ids = fn (array $w): array => array_map(fn (array $r): int => (int)$r['userid'], $w);
$asked = $db->num_queries;
$work = resident_work($me);
check($db->num_queries - $asked <= 6, 'the whole list asks the database six things at most', $db->num_queries - $asked);
check(count($work) === 3 && $ids($work) === $ids(resident_work($me)) && $home() === -1, 'three have work, and looking again does not change who');
$one_by_one = array_map(fn (array $r): array => resident_offer(array_diff_key($r, ['standing' => 1, 'rival_name' => 1, 'rival_level' => 1]), $r, $me), $work);
check($one_by_one === array_column($work, 'offer'), 'each asks for what their own page says');
$gap = fn (int $level): int => abs($level - 30);
check(max(array_map(fn (array $r): int => $gap((int)$r['level']), $work)) <= $one('SELECT ABS(CAST(`u`.`level` AS SIGNED) - 30) AS `g` FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` WHERE `r`.`state` = 1 ORDER BY `g` LIMIT 1 OFFSET 4'), 'they are the ones nearest the player\'s level');
foreach (['in hospital' => ['UPDATE `users` SET `hospital` = 9 WHERE `userid` = ?', 'UPDATE `users` SET `hospital` = 0 WHERE `userid` = ?'],
    'in jail' => ['UPDATE `users` SET `jail` = 9 WHERE `userid` = ?', 'UPDATE `users` SET `jail` = 0 WHERE `userid` = ?'],
    'in another city' => ['UPDATE `users` SET `location` = 2 WHERE `userid` = ?', 'UPDATE `users` SET `location` = 1 WHERE `userid` = ?'],
    'asleep' => ['UPDATE `v4_residents` SET `starts` = ' . ($hour + 2) % 24 . ' WHERE `userid` = ?', "UPDATE `v4_residents` SET `starts` = {$hour} WHERE `userid` = ?"],
    'sore about you' => ["INSERT INTO `v4_resident_bonds` (`resident`, `userid`, `standing`) VALUES (?, 2, -3)", 'DELETE FROM `v4_resident_bonds` WHERE `resident` = ?'],
    'with a price on them' => ["INSERT INTO `v3_bounties` (`target`, `placer`, `amount`, `placed`, `ends`, `status`) VALUES (?, 1, 5000, 1, 2000000000, 'open')", 'DELETE FROM `v3_bounties` WHERE `target` = ?'],
    'on a train' => ['INSERT INTO `v3_travel` (`userid`, `origin`, `dest`, `left_at`, `arrives`) VALUES (?, 1, 2, 1, 2000000000)', 'DELETE FROM `v3_travel` WHERE `userid` = ?']] as $what => [$on, $off]) {
    $who = $ids($work)[0];
    $db->exec($on, [$who]);
    check(!in_array($who, $ids(resident_work($me)), true), "nobody {$what} is offered");
    $db->exec($off, [$who]);
}
$db->exec('UPDATE `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` SET `u`.`location` = 2');
check(resident_work($me) === [] && $home() === 0, 'with nobody in the city there is nothing to say');
$db->exec('UPDATE `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` SET `u`.`location` = 1');
$j = $put('race', 0);
check(resident_work($me) === [] && $home() === (int)$j['ends'], 'nor for somebody with a job on, and home knows until when');
$db->exec("UPDATE `v4_resident_jobs` SET `state` = 'done' WHERE `userid` = 2");
check(resident_work($me) === [] && $home() === 1, 'nor for somebody who has had today\'s');
$db->exec("UPDATE `v4_resident_jobs` SET `day` = '2020-01-01', `state` = 'open' WHERE `userid` = 2");
check(resident_work($me) === [], 'nor with one from yesterday still on');
$db->exec("UPDATE `v4_resident_jobs` SET `ends` = 5 WHERE `userid` = 2");
check(count(resident_work($me)) === 3 && $home() === -1, 'yesterday\'s, forgotten, is in nobody\'s way');
echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
