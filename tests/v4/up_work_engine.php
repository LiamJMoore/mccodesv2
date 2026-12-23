<?php
/** Pets that differ, crimes with more than one ending, and an outfit with a day of its own: the rules. Run by tests/v4/up_work.py. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
foreach (['version', 'helpers', 'Ui', 'Art', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress'] as $f) {
    require "engine/{$f}.php";
}
foreach (glob('engine/mods/*.php') as $f) {
    require_once $f;
}
require 'global_func.php';
$set = $_SESSION = [];
include 'config.php';
require "class/class_db_{$_CONFIG['driver']}.php";
$db = new database();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
$bad = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : ' ' . json_encode($detail)) . "\n";
    $bad += $ok ? 0 : 1;
}
$ir = ['userid' => 2, 'location' => 1, 'username' => 'player1', 'lastip' => ''];
$_SERVER['SCRIPT_NAME'] ??= '/pet.php';

// ---- pets
$odd = [];
$seen = [];
for ($i = 0; $i < 300; $i++) {
    $card = pet_card("day-{$i}");
    $grounds = array_column($card, 'ground');
    sort($grounds);
    if (array_column($card, 'dist') !== ['short', 'middle', 'long'] || $grounds !== ['cinders', 'mud', 'yard'] || $card !== pet_card("day-{$i}") || count(array_unique(array_column(pet_field("day-{$i}", $i % 3, $i % 4), 'name'))) !== 5) {
        $odd[] = $i;
    }
    $seen[json_encode($card)] = true;
}
check(!$odd && count($seen) === 6, 'every day has three races, one of each distance on one of each ground, five rivals with names of their own, and all six pairings come round', [$odd, count($seen)]);
$likes = array_map(fn (array $n): string => implode(',', $n), MCC_PET_NATURE);
check(array_keys(MCC_PET_NATURE) == array_intersect(array_keys(MCC_PET_NATURE), array_keys(MCC_PET_TYPES)) && count(MCC_PET_NATURE) === count(MCC_PET_TYPES) && count(array_unique($likes)) === 6
    && array_count_values(array_column(MCC_PET_NATURE, 'ground')) == ['cinders' => 2, 'mud' => 2, 'yard' => 2] && array_count_values(array_column(MCC_PET_NATURE, 'dist')) == ['short' => 2, 'middle' => 2, 'long' => 2], 'six animals, no two alike, and none left out');
$harder = 0;
for ($l = 1; $l < 60; $l++) {
    foreach ([0.4, 0.8, 1.0, 1.3] as $of) {
        $n = (int)round((10 + 10 * $l) * $of);
        $harder += pet_class(['level' => $l, 'speed' => $n, 'stamina' => $n]) > 10 + 10 * $l ? 1 : 0;
    }
}
check($harder === 0 && pet_class(['level' => 9, 'speed' => 100, 'stamina' => 100]) === 100 && pet_class(['level' => 9, 'speed' => 50, 'stamina' => 50]) === 55, 'no pet meets harder rivals than its level always gave it, and one that raced past its training meets easier ones');
check(array_map(fn (string $w): array => array_map(fn (int $n): int => pet_pace($w, $n) <=> 0, [0, 1, 2, 4]), ['fast', 'sit', 'save']) === [[1, 0, -1, -1], [0, 1, 0, 0], [-1, 0, 1, 1]], 'each order is the best one for some field');
check(pet_lean(60, 20, 'short') > 0 && pet_lean(60, 20, 'long') < 0 && pet_lean(40, 40, 'middle') > 0 && pet_lean(100000, 1, 'short') <= MCC_PET_LEAN && pet_lean(1, 1, 'long') === -0.0 + 0.0, 'what it is trained for shows, and only so far');

// ---- endings of crimes
$ends = crime_endings();
$odd = [];
$made = 0;
foreach ($ends['crimes'] as $name => $three) {
    if (crime_ready_made($name) === null || count($three) !== 3) {
        $odd[] = $name;
    }
    foreach ($three as $n => $lines) {
        if (count(array_unique($lines)) < 4) {
            $odd[] = "{$name} {$n}: fewer than four";
        }
    }
}
$every = [...array_values($ends['crimes']), $ends['any'], ...array_values($ends['when'])];
$texts = [];
foreach ($every as $three) {
    foreach ($three as $n => $lines) {
        foreach ($lines as $x) {
            $made++;
            $texts[] = $x;
            if (substr_count($x, '${money}') !== ($n === 0 ? 1 : 0) || substr_count($x, '{money}') !== ($n === 0 ? 1 : 0) || preg_match('/[^\x20-\x7e]|<|--/', $x)) {
                $odd[] = $x;
            }
        }
    }
}
check(!$odd && count(array_unique($texts)) === $made && $made > 300 && count($ends['rank']) === count(MCC_MASTERY), "{$made} further endings, no two the same: each that works says once what it paid, and no other does", $odd);
$few = [];
$n = 0;
foreach ([require 'engine/world/crimes.php', (require 'engine/world/more/crimes.php')['crimes']] as $groups) {
    foreach (array_merge(...array_values($groups)) as $c) {
        $n++;
        $c = ['crimeNAME' => $c[0], 'crimeITEXT' => $c[6], 'crimeSTEXT' => $c[7], 'crimeFTEXT' => $c[8], 'crimeJTEXT' => $c[9]];
        if (min(array_map(fn (string $e): int => count(crime_tellings($c, $e)), ['win', 'fail', 'jail'])) < 5) {
            $few[] = $c['crimeNAME'];
        }
    }
}
check(!$few && $n >= 70, "every one of the {$n} crimes of the ready-made city can end in five ways or more, each way it can go", $few);
[$start, $works, $fails, $caught] = crime_ready_made('Empty the wishing well');
$c = ['crimeNAME' => 'Empty the wishing well', 'crimeITEXT' => $start . ' ', 'crimeSTEXT' => $works, 'crimeFTEXT' => $fails, 'crimeJTEXT' => $caught];
$row = ['life' => ['name' => ['kept' => 1]]];
$told = [];
$twice = 0;
for ($i = 0; $i < 400; $i++) {
    $now = crime_words($c, 'win', $row);
    $twice += $told && end($told) === $now ? 1 : 0;
    $told[] = $now;
}
check($twice === 0 && count(array_unique($told)) === 5 && count($row['life']['said']) <= MCC_CRIME_SAID && $row['life']['name'] === ['kept' => 1], 'four hundred times the same crime: all five endings, never one twice running, and little to remember', [$twice, count(array_unique($told))]);
$row = ['life' => []];
$first = [];
for ($i = 0; $i < 5; $i++) {
    $first[] = crime_words($c, 'fail', $row);
}
check(count(array_unique($first)) === 5, 'and all of them are heard before one comes round again');
check(crime_tellings(['crimeSTEXT' => 'Mine. ${money}.'] + $c, 'win') === ['Mine. ${money}.'] && count(crime_tellings(['crimeSTEXT' => 'Mine.'] + $c, 'jail')) === 5 && crime_tellings(['crimeITEXT' => 'You go in backwards.'] + $c, 'win') === [$works]
    && crime_tellings(['crimeNAME' => 'Rob a cloud'] + $c, 'win') === [$works], 'words staff have written stay their own');
$several = ['crimeSTEXT' => "One, {money}.\r\n---\r\nTwo,\r\n{money}.\n --- \nThree {money}."] + $c;
check(crime_tellings($several, 'win') === ['One, {money}.', "Two,\r\n{money}.", 'Three {money}.'] && crime_versions('') === [''] && crime_versions('a --- b') === ['a --- b'], 'staff can write several, with a line between them');
check(count(crime_tellings($c, 'win', MCC_STREAK_MAX)) === 5 + count($ends['when']['run'][0]) && count(crime_tellings($c, 'win', MCC_STREAK_MAX - 1)) === 5, 'a long clean run is told as one');
$set['engine_weather'] = 'rain:' . (time() + 3600);
$wet = weather_at(1);
check(array_diff($ends['when']['rain'][0], crime_tellings($c, 'win', 0, 1)) === [], 'and so is the rain', $wet['key']);
unset($set['engine_weather']);

// ---- the outfit
$db->exec('UPDATE `users` SET `level` = 42, `location` = 1, `jail` = 0, `hospital` = 0, `money` = 0 WHERE `userid` = 2');
$book = outfit_book();
$odd = [];
foreach ($book['jobs'] as $key => $j) {
    $j = outfit_job($key);
    if (strlen($key) > 16 || !isset(MCC_OUTFIT_ERRANDS[$j['kind']], MCC_OUTFIT_HOURS[$j['hours']], MCC_OUTFIT_STRENGTHS[$j['suits']], MCC_OUTFIT_FLAWS[$j['spoils']]) || !in_array($j['sky'], ['', 'wet'], true)) {
        $odd[] = $key;
    }
}
$people = array_merge(array_keys(MCC_OUTFIT_TRADES), array_keys(MCC_OUTFIT_STRENGTHS), array_keys(MCC_OUTFIT_FLAWS));
foreach ($book['asks'] as $key => $a) {
    if (strlen($key) > 16 || count($a['ways']) !== 2 || count($a['left']) !== 2 || array_diff($a['of'], array_keys(MCC_OUTFIT_ERRANDS)) || array_diff([...$a['ways'][0][4], ...$a['ways'][0][5], ...$a['ways'][1][4], ...$a['ways'][1][5]], $people)) {
        $odd[] = $key;
    }
}
check(!$odd && !array_filter(array_keys(MCC_OUTFIT_ERRANDS), fn (string $e): bool => outfit_ask_pick($e) === ''), 'the book of jobs and questions only names what there is, and there is a question for every errand', $odd);
$days = [];
for ($i = 0; $i < 60; $i++) {
    $jobs = outfit_jobs(1 + $i % 5, "d{$i}");
    $days[implode(',', array_column($jobs, 'key'))] = true;
    if (count(array_unique(array_column($jobs, 'kind'))) !== MCC_OUTFIT_JOBS || $jobs !== outfit_jobs(1 + $i % 5, "d{$i}")) {
        $odd[] = $i;
    }
}
check(!$odd && count($days) > 40, 'three jobs of three kinds in a city each day, and hardly ever the same three', [$odd, count($days)]);
$m = ['trade' => 'driver', 'strength' => 'quick', 'flaw' => 'loud', 'level' => 3, 'loyalty' => 70, 'name' => 'Birdie Malloy', 'ask' => 'police', 'answer' => 0, 'job_pay' => 0, 'job_risk' => 0];
$plain = outfit_odds(array_diff_key($m, ['job_pay' => 1, 'job_risk' => 1]), 'run', 4, 20);
check(outfit_odds($m, 'run', 4, 20) === $plain && str_contains(outfit_ask_told($m), 'Birdie asked him the time') && str_contains(outfit_ask_told(['flaw' => 'homebody'] + $m), 'waited in a doorway'), 'no answer changes nothing but the telling, which goes by who they are');
$bold = outfit_way($book['asks']['police'], 0, $m);
check($bold['bad'] && $bold['risk'] === 7 + MCC_OUTFIT_ASK_FIT[1] && outfit_way($book['asks']['police'], 1, $m)['good'], 'an answer suits some of them and not others');
$dry = outfit_job('dry');
$steady = ['strength' => 'steady', 'flaw' => 'proud'] + $m;
check(outfit_job_for($dry, $steady, false)['pay'] > outfit_job_for($dry, $m, false)['pay'] && outfit_job_for($dry, $m, false)['pay'] > outfit_job_for($dry, ['flaw' => 'sticky'] + $m, false)['pay'] && outfit_job_for($dry, $m, true)['risk'] === outfit_job_for($dry, $m, false)['risk'] + MCC_OUTFIT_JOB['wet'], 'a job wants one strength, is spoiled by one flaw, and a parcel that must not get wet minds the rain');
$now = strtotime('2027-03-10 12:00:00');
$db->exec('DELETE FROM `v4_outfit`');
$put = function (string $name, array $with) use ($db, $now): int {
    return $db->insert('v4_outfit', $with + ['userid' => 2, 'hired_from' => bin2hex(random_bytes(6)), 'face' => 500000001, 'name' => $name, 'trade' => 'driver', 'strength' => 'steady', 'flaw' => 'proud', 'level' => 3, 'loyalty' => 70, 'hired' => 1, 'paid_until' => $now + 90000, 'was' => 'run', 'was_hours' => 8, 'day' => '2027-03-10', 'day_hours' => 0]);
};
$ids = ['fit' => $put('Fit One', []), 'tired' => $put('Tired One', ['day_hours' => 11]), 'done' => $put('Done One', ['day_hours' => 16]), 'owed' => $put('Owed One', ['paid_until' => $now - 5]), 'cell' => $put('Cell One', ['cells_until' => $now + 500]),
    'cross' => $put('Cross One', ['loyalty' => 20]), 'new' => $put('New One', ['was' => '']), 'right' => $put('Right One', ['right_hand' => 1])];
$plan = outfit_again_plan(outfit_members(2), $now);
check(array_keys(array_filter($plan, fn (array $p): bool => $p['why'] === '')) === [$ids['fit'], $ids['tired']] && $plan[$ids['tired']]['hours'] === 4 && $plan[$ids['tired']]['less'] && !isset($plan[$ids['right']]) && count($plan) === 7,
    'the same again is for whoever is paid, free, loyal and not worn out, and the others are named with the reason', $plan);
$sent = outfit_again(2, $now);
$rows = array_column($db->all('SELECT * FROM `v4_outfit`'), null, 'id');
check(count($sent['sent']) === 2 && (int)$rows[$ids['fit']]['day_hours'] === 8 && (int)$rows[$ids['tired']]['ends'] === $now + 4 * 3600 && $rows[$ids['owed']]['errand'] === '' && $rows[$ids['right']]['errand'] === '' && is_string(outfit_again(2, $now)), 'and only they go');
$asked = 0;
for ($i = 0; $i < 400; $i++) {
    outfit_away($rows[$ids['new']], 'run', $i % 2 ? 4 : 1, $now);
    $r = $db->row('SELECT * FROM `v4_outfit` WHERE `id` = ?', [$ids['new']]);
    $asked += $r['ask'] !== '' ? 1 : 0;
    $odd = $r['ask'] !== '' && ($i % 2 === 0 || (int)$r['ask_at'] !== $now + 7200 || !in_array('run', $book['asks'][$r['ask']]['of'], true)) ? [...$odd, $i] : $odd;
}
check(!$odd && $asked > 20 && $asked < 110, 'word comes half way through some of the longer errands, never the short ones', [$asked, $odd]);
$db->exec("UPDATE `v4_outfit` SET `ask` = 'police', `ask_at` = ?, `ends` = ?, `hours` = 4, `errand` = 'run' WHERE `id` = ?", [$now + 7200, $now + 14400, $ids['new']]);
check(is_string(outfit_answer(2, $ids['new'], 1, $now + 7199)) && is_string(outfit_answer(2, $ids['new'], 3, $now + 7300)) && is_string(outfit_answer(3, $ids['new'], 1, $now + 7300)) && is_string(outfit_answer(2, $ids['new'], 1, $now + 14400))
    && (int)$db->value('SELECT `answer` FROM `v4_outfit` WHERE `id` = ?', [$ids['new']]) === 0, 'no answer before they ask, after they are back, from somebody else, or that was not offered');
$clocks = array_column($GLOBALS['mcc_swift_clocks'] ? array_merge(...array_map(fn (callable $f): array => $f(2, $now), array_values($GLOBALS['mcc_swift_clocks']))) : [], null, 'key');
check(($clocks["ask{$ids['new']}"]['kind'] ?? '') === 'people' && ($clocks['outfit']['at'] ?? 0) === $now + 8 * 3600, 'the phone is told when they ask, and when the last of them is back');
$db->exec('DELETE FROM `v4_outfit`');
$db->exec('UPDATE `users` SET `money` = 100, `level` = 1 WHERE `userid` = 2');
exit($bad ? 1 : 0);
