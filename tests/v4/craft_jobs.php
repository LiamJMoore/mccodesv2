<?php
// Run by tests/v4/craft.py: the trades and a job done properly (engine/mods/Caper.php, CaperScene.php), against a real game.
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$MCC_BOOT = 'public';
$_SERVER += ['REMOTE_ADDR' => '127.0.0.1', 'SCRIPT_NAME' => '/index.php', 'REQUEST_METHOD' => 'GET'];
chdir(dirname(__DIR__, 2));
require 'engine/boot.php';
$bad = 0;
$check = function (bool $ok, string $what, mixed $more = '') use (&$bad): void {
    echo $ok ? 'ok    ' : 'FAIL  ', $what, $ok ? '' : "\n      " . json_encode($more), "\n";
    $bad += $ok ? 0 : 1;
};
$user = fn (string $cols): array => $db->row("SELECT {$cols} FROM users INNER JOIN userstats USING (userid) WHERE userid = 2");
$fresh = function () use ($db): void {
    $db->run('UPDATE users SET level = 10, exp = 0, pace_seen = 0, pace_had = 0, brave = 100, maxbrave = 100, money = 0, crystals = 0, crimexp = 0, jail = 0, hospital = 0, hp = 1000, maxhp = 1000, location = 1 WHERE userid = 2');
    foreach (['v4_craft', 'v4_heat', 'v4_chases', 'v4_crime_streak', 'v4_crime_mastery', 'v3_ledger', 'v3_achievements', 'v3_progress'] as $t) {
        $db->exec("DELETE FROM {$t} WHERE userid = 2");
    }
    heat_forget(2);
};
$usual = fn (int $level, float $times = 1): array => ['level' => $level] + array_map(fn (string $s): float => caper_usual($s, $level) * $times, array_combine($k = ['strength', 'agility', 'guard', 'labour', 'IQ'], $k));

// the book
$wrong = [];
foreach (caper_book() as $trade => $b) {
    $ways = $b['in'];
    if ($trade !== 'any' && (count($b['in']) !== 3 || !isset(MCC_CAPER_TRADES[$trade]))) {
        $wrong[] = $trade;
    }
    foreach ($b['moments'] as $id => $m) {
        array_push($ways, ...$m['ways']);
        if (count($m['ways']) !== 2 || $m['text'] === '' || ($m['fig'] !== 'nobody' && street_figure($m['fig']) === '')) {
            $wrong[] = $id;
        }
    }
    foreach ($ways as $w) {
        if (!in_array($w['stat'], ['strength', 'agility', 'guard', 'labour', 'IQ'], true) || !isset(MCC_CAPER_KEEP[$w['risk']]) || $w['good'] === '' || $w['bad'] === '' || abs($w['odds']) > 10 || $w['pay'] < 0 || $w['pay'] > 15) {
            $wrong[] = $w['label'];
        }
    }
}
$check($wrong === [] && array_keys(MCC_CAPER_TRADES) == array_values(array_diff(array_keys(caper_book()), ['any'])) || $wrong === [] && !array_diff(array_keys(MCC_CAPER_TRADES), array_keys(caper_book())), 'every page of the book is whole, and every trade has one', $wrong);
$names = ['Loose Change' => 'odd', 'Light Fingers' => 'touch', 'Street Hustle' => 'talk', 'After Hours' => 'locks', 'Motor Trade' => 'wheels', 'Paper' => 'pen', 'Protection' => 'muscle', 'Contraband' => 'sea', 'High Society' => 'talk', 'The Big Board' => 'pen', 'Salt Water' => 'sea',
    'Higher Learning' => 'pen', 'Heavy Industry' => 'wheels', 'Taking the Cure' => 'talk', 'Affairs of State' => 'pen', 'Navy Property' => 'sea', 'Old Families' => 'locks', 'Off the Map' => 'sea', 'Things the owner made up' => 'odd'];
$got = array_map(fn (string $n): string => caper_of(['cgNAME' => $n, 'craft' => '']), array_combine(array_keys($names), array_keys($names)));
$check($got === $names && caper_of(['cgNAME' => 'Paper', 'craft' => 'sea']) === 'sea' && caper_of(['cgNAME' => null, 'craft' => null]) === 'odd', 'each kind of crime finds its trade, and what staff chose comes first', array_diff_assoc($got, $names));

// what moves the chance
$row = ['skill' => [], 'kit' => [], 'finds' => []];
$who = $usual(30) + ['location' => 1, 'crimexp' => 0, 'exp' => 0, 'will' => 100];
$strong = ['strength' => $who['strength'] * 5] + $who;
$check(caper_stats('muscle', $who) === 0 && caper_stats('muscle', $strong) >= 3 && caper_stats('pen', $strong) === 0 && caper_stats('muscle', $usual(30, .1)) === -5 && caper_stats('odd', $strong) === 0,
    'the usual stats change nothing; strength helps somebody who leans on people, and not a forger');
$check(array_sum(caper_points('locks', $who, ['skill' => ['locks' => caper_need(100)], 'kit' => ['locks' => 1], 'finds' => ['bird' => 1, 'photo' => 1, 'pick' => 1]])) === 9 && array_sum(caper_points('locks', $who, $row)) === 0, 'skill 5, a kit 3, a full set 1');
$check(crime_chance('90', $who, 0, 20) === MCC_CAPER_TOP && crime_chance('100', $who, 0, -5) === 100 && crime_chance('0-50', $who, 0, 20) === 0 && crime_chance('60', $who, 5, -4) === 61, 'points stop at ' . MCC_CAPER_TOP . ', a sure thing stays sure, and a hopeless one hopeless');
$check(caper_level(0) === 0 && caper_level(caper_need(10)) === 10 && caper_level(caper_need(10) - 1) === 9 && caper_level(caper_need(100)) === 100 && caper_level(9 ** 9) === 100, 'levels start where they say');
$ends = true;
foreach ([95, 70, 40, 15] as $p) {
    foreach ([2, 3, 4] as $k) {
        $q = (caper_step_chance($p, $k) - MCC_SCENE_CARE) / 100;
        $ends = $ends && abs((1 - (1 - $q) / 2) ** $k - $p / 100) < 1e-9;
    }
}
$check($ends, 'going through all of the decisions is as likely as one press, before the care');

// one press: a near thing, and everything it leaves behind
$fresh();
$db->run('UPDATE userstats SET strength = 230, agility = 230, guard = 230, labour = 150, IQ = 45 WHERE userid = 2');
$db->run("INSERT INTO crimegroups (cgID, cgNAME, cgORDER) VALUES (90, 'After Hours', 90)");
$crime = fn (int $id, string $sum, int $brave = 10): int => $db->run("INSERT INTO crimes (crimeID, crimeNAME, crimeBRAVE, crimePERCFORM, crimeSUCCESSMUNY, crimeSUCCESSCRYS, crimeSUCCESSITEM, crimeGROUP, crimeITEXT, crimeSTEXT, crimeFTEXT, crimeJTEXT, crimeJAILTIME, crimeJREASON, crimeXP, crimeHOURS)
    VALUES (?, 'Job', ?, ?, 1000, 1, 4, 90, 'In.', 'You take {money}.', 'Out.', 'Cuffs.', 7, 'Caught', 1, '')", [$id, $brave, $sum]) ? $id : 0;
$crime(901, '40');
$n = ['win' => 0, 'jail' => 0, 'part' => 0, 'none' => 0];
$odd = [];
for ($i = 0; $i < 400; $i++) {
    $db->run("UPDATE users SET brave = 100, jail = 0, hp = 1000, money = 0, crystals = 0 WHERE userid = 2");
    $db->run("UPDATE v4_craft SET skill = '{}' WHERE userid = 2");
    $db->exec('DELETE FROM v4_crime_streak WHERE userid = 2');
    $db->exec('DELETE FROM v4_crime_mastery WHERE userid = 2');
    $db->exec('DELETE FROM v4_heat WHERE userid = 2');
    $db->exec('DELETE FROM v4_chases WHERE userid = 2');
    $db->exec('DELETE FROM v3_progress WHERE userid = 2');              // or achievements pay as well
    $r = crime_commit(2, 901);
    $n[$r['part'] !== '' ? 'part' : ($r['result'] === 'fail' ? 'none' : $r['result'])]++;
    $u = $user('money, crystals, hp, jail');
    $paid = ['' => $r['result'] === 'win' ? 1000 : 0] + array_map(fn (int $k): int => 10 * $k, MCC_CAPER_KEEP);
    if ($r['money'] !== $paid[$r['part']] || (int)$u['crystals'] !== ($r['result'] === 'win' ? 1 : 0) || (int)$u['hp'] !== 1000 - $r['hurt'] || ($r['part'] === 'hurt') !== ($r['hurt'] > 0) || ($r['result'] === 'jail') !== ((int)$u['jail'] > 0)) {
        $odd[] = [$r['result'], $r['part'], $r['money'], $u];
    }
}
$check(abs($n['win'] - 160) < 45 && abs($n['jail'] - 120) < 42 && abs($n['part'] - 40) < 28 && abs($n['none'] - 80) < 37 && $odd === [], 'at 40%: 30% end in a cell, 10% come away with part of it, and each is paid as it says', [$n, array_slice($odd, 0, 3)]);

// a job done properly
$crime(902, '70', 24);
$fresh();
$state = fn (): array => caper_row(2);
$check(caper_open(2, 1) !== null && $state()['job'] === null && caper_open(2, 902) === null && (int)$user('brave')['brave'] === 100 && $state()['job']['steps'] === 3 && count($state()['job']['ahead']) === 3, 'small crimes have nothing to plan; a bigger one is set up and costs nothing yet');
$r = caper_choose(2, $state()['seq'], 'leave');
$check($r['end'] === 'off' && $state()['job'] === null && (int)$user('brave')['brave'] === 100, 'not tonight costs nothing');
caper_open(2, 902);
$at = $state()['seq'];
$r = caper_choose(2, $at, 'look');
$check(isset($r['on']) && (int)$user('brave')['brave'] === 98 && $state()['job']['look'] && isset(caper_choose(2, $at, 'look')['why']) && isset(caper_choose(2, $state()['seq'], 'look')['why']) && (int)$user('brave')['brave'] === 98, 'a look costs a tenth of the job, once');
$check(isset(caper_choose(2, $state()['seq'], '7')['why']) && isset(caper_choose(2, $state()['seq'], 'pass')['why']) && isset(caper_choose(2, $state()['seq'], '-1')['why']) && $state()['job']['step'] === 0 && (int)$user('brave')['brave'] === 98, 'only what is on the page can be done');
$db->run('UPDATE users SET brave = 23 WHERE userid = 2');
$check(str_contains(caper_choose(2, $state()['seq'], '0')['why'] ?? '', 'brave') && (int)$user('brave')['brave'] === 23 && $state()['job']['step'] === 0, 'without the brave nobody goes in');
$crime(903, '4', 24);
$check(str_contains((string)(function () use ($fresh) { $fresh(); return caper_open(2, 903); })(), 'beyond you'), 'a hopeless crime cannot be done properly either');

// many of them: pay, skill, the tallies and the ends all add up, and the odds are the ones on the buttons
$sum = ['win' => 0, 'leave' => 0, 'run' => 0, 'jail' => 0];
$odd = [];
$tries = $hits = 0;
$want = 0.0;
$risks = [];
for ($i = 0; $i < 260 || (count($risks) < 4 && $i < 2000); $i++) {     // a dropped bag comes some seven times in 260
    $fresh();
    caper_open(2, 902);
    for ($turn = 0; $turn < 6; $turn++) {
        $s = $state();
        $job = $s['job'];
        $me = caper_player(2);
        $key = $job['step'] === 2 && $i % 4 === 0 ? 'leave' : (string)random_int(0, count(caper_ways($job)) - 1);
        $hand = caper_hand($job);
        $ways = caper_ways($job);
        if ($key !== 'leave') {
            $want += caper_way_odds($ways[(int)$key], caper_step_chance(caper_press_chance(caper_crime(902), $me, $s, 0), 3), $job, $me, heat_facts(2)['level'])['chance'] / 100;
            $tries++;
        }
        $r = caper_choose(2, $s['seq'], $key);
        if (isset($r['why'])) {
            $odd[] = $r;
            break;
        }
        if (isset($r['on'])) {
            $hits += $r['ok'] ? 1 : 0;
            $risks[$r['risk']] = ($risks[$r['risk']] ?? 0) + 1;
            continue;
        }
        $sum[$r['end']]++;
        $hits += $r['end'] === 'win' && $r['text'] === $ways[(int)$key]['good'] ? 1 : 0;
        $u = $user('money, crystals, jail, brave, hp, exp');
        $tally = [(int)$db->value('SELECT done FROM v4_crime_mastery WHERE userid = 2', [], 0), crime_streak(2)['streak'], progress_get(2, 'crimes'), progress_get(2, 'capers')];
        $is = ['win' => [1, 1, 1, 1], 'leave' => [0, 0, 1, 0], 'run' => [0, 0, 0, 0], 'jail' => [0, 0, 0, 0]][$r['end']];
        $paid = $r['money'] === (int)$u['money'] && (in_array($r['end'], ['win', 'leave'], true) ? $r['money'] === 10 * $r['share'] : $r['money'] === 0) && ($r['end'] !== 'leave' || $r['share'] === $hand);
        if (!$paid || $tally !== $is || (int)$u['crystals'] !== ($r['end'] === 'win' ? 1 : 0) || (int)$u['jail'] !== $r['jail'] || ($r['jail'] > 0) !== ($r['end'] === 'jail') || (int)$u['brave'] !== 76 || (int)$u['hp'] !== 1000 - $r['hurt'] || $state()['job'] !== null || ($state()['skill']['locks'] ?? 0) !== ['win' => 36, 'leave' => 24, 'run' => 17, 'jail' => 17][$r['end']]) {
            $odd[] = [$r['end'], $r['money'], $r['share'], $u, $tally, $state()['skill']];
        }
        break;
    }
}
$check($odd === [] && min($sum) > 0, 'however it ends, pay, brave, health, skill and the tallies are right', [$sum, array_slice($odd, 0, 3)]);
$check(abs($hits - $want) < 4 * sqrt($tries * .2), 'the chance on a button is the one that is rolled', [$hits, $want, $tries]);
$check(count($risks) === 4, 'trouble comes in all three kinds, and the job goes on', $risks);

// letting one pass, from level 25
$fresh();
caper_open(2, 902);
$db->run("UPDATE v4_craft SET skill = ? WHERE userid = 2", [json_encode(['locks' => caper_need(25)])]);
do {
    if ($state()['job'] === null) {
        $db->run('UPDATE users SET brave = 100, jail = 0 WHERE userid = 2');
        caper_open(2, 902);
    }
    caper_choose(2, $state()['seq'], '2');
} while ($state()['job'] === null);
$a = $state()['job'];
caper_choose(2, $state()['seq'], 'pass');
$b = $state()['job'];
$check($a['step'] === 1 && $b['step'] === 1 && $b['ahead'][0] === $a['ahead'][2] && $b['ahead'][1] === $a['ahead'][1] && isset(caper_choose(2, $state()['seq'], 'pass')['why']), 'at level 25 one moment can be let go, once');
$db->run("UPDATE users SET jail = 3 WHERE userid = 2");
$check(isset(caper_choose(2, $state()['seq'], '0')['why']) && $state()['job'] !== null, 'nothing is done from a cell, and the job waits');
$db->run('UPDATE users SET jail = 0 WHERE userid = 2');
$db->exec('DELETE FROM crimes WHERE crimeID IN (901, 902, 903)');
$check(str_contains(caper_choose(2, $state()['seq'], '0')['why'] ?? '', 'fell through') && $state()['job'] === null, 'a crime staff have since deleted lets the player go');

// kits and finds
$fresh();
$price = caper_kit_price(10);
$check(caper_buy(2, 'nonsense') !== null && caper_buy(2, 'locks') !== null && $state()['kit'] === [], 'no kit without the money');
$db->run('UPDATE users SET money = ? WHERE userid = 2', [$price * 2]);
$check(caper_buy(2, 'locks') === null && caper_buy(2, 'locks') !== null && (int)$user('money')['money'] === $price && $state()['kit'] === ['locks' => 400], 'a kit is bought once, and not again while it is good');
$row = $state();
$l = caper_learn($row, 'locks', .5, 'win', 1000);
$check($row['kit']['locks'] === 350 && $row['skill']['locks'] === 50 && $l['find'] !== '' && isset($row['finds'][$l['find']]) && $l['up'] === 2, 'a job wears it, teaches, and may turn something up', [$row, $l]);
caper_learn($row, 'locks', .5, 'win', 1000);
caper_learn($row, 'locks', .5, 'win', 1000);
$check(count($row['finds']) === 3 && caper_learn($row, 'locks', 9, 'win', 1000)['find'] === '' && $row['kit']['locks'] === 0, 'nothing is found twice, and a kit wears out');
$check(strlen(json_encode(array_fill_keys(array_merge(...array_map('array_keys', array_values(MCC_CAPER_FINDS))), time()))) < 1000 && strlen(json_encode(array_fill_keys(array_keys(MCC_CAPER_TRADES), 120000))) < 300, 'and all of it fits in its row');
$check(strlen(json_encode(array_slice(array_keys(caper_book()['wheels']['moments'] + caper_book()['any']['moments']), -7))) < 400, 'what was met lately fits too');
$db->exec('DELETE FROM crimegroups WHERE cgID = 90');
$fresh();
exec('php tools/dev/capers.php', $said, $code);
$check($code === 0, 'doing it properly is worth a little more than a press, and never a lot', implode("\n", array_slice($said, -6)));
exit($bad ? 1 : 0);
