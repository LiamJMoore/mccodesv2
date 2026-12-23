<?php
/** The sums behind the job page: chances rolled against chances shown, promotions, offers, absence, perks. Run by tests/v4/careers.py. */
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
include 'config.php';
require 'class/class_db_mysqli.php';
$db = new database();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
if (in_array('--city', $argv, true)) {                 // the ready-made jobs, for the pages to be tried on
    require 'engine/world/World.php';
    $db->exec('DELETE FROM `jobs`');
    $db->exec('DELETE FROM `jobranks`');
    echo json_encode(world_topup(['jobs']));
    exit;
}
$bad = 0;
function check(bool $ok, string $what, mixed $more = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $more === '' ? '' : "\n      " . json_encode($more)) . "\n";
    $bad += $ok ? 0 : 1;
}
/** Out of work, with these stats and nothing remembered. */
function fresh(array $stats = []): void
{
    global $db;
    $db->exec('DELETE FROM `v4_career`');
    $db->exec('DELETE FROM `v4_career_known`');
    $db->exec('UPDATE `users` SET `job` = 0, `jobrank` = 0, `jail` = 0, `hospital` = 0, `money` = 0, `exp` = 0 WHERE `userid` IN (2, 3, 4)');
    $s = $stats + ['strength' => 10, 'agility' => 10, 'guard' => 10, 'labour' => 10, 'IQ' => 10];
    $db->run('UPDATE `userstats` SET `strength` = ?, `agility` = ?, `guard` = ?, `labour` = ?, `IQ` = ? WHERE `userid` IN (2, 3, 4)', [$s['strength'], $s['agility'], $s['guard'], $s['labour'], $s['IQ']]);
    $GLOBALS['mcc_career_perks'] = [];
}
$row = fn (): array => $db->row('SELECT * FROM `v4_career` WHERE `userid` = 2');
$day = career_day();
$yard = (int)$db->value("SELECT `jID` FROM `jobs` WHERE `jNAME` = 'Harbour Yard'");

// ---- the book
$stats = ['strength', 'agility', 'guard', 'labour', 'IQ'];
$wrong = [];
foreach (MCC_CAREERS as $t => $c) {
    $b = career_book()[$t] ?? ['happens' => [], 'offers' => []];
    if (count($b['happens']) < 5 || count($b['offers']) !== 2 || !isset(MCC_BONUS_KINDS[$c['perk'][0]])) {
        $wrong[] = $t;
    }
    foreach ($b['happens'] as $h) {
        foreach ($h[1] as $w) {
            if (count($h[1]) !== 3 || count($w) !== 4 || !in_array($w[1], $stats, true)) {
                $wrong[] = $w[0];
            }
        }
    }
}
check(!$wrong && count(career_book()) === 9, 'nine trades, each with five things that happen, three ways to deal with each, two offers and a real perk', $wrong);
$trades = [];
foreach ($db->all('SELECT * FROM `jobs`') as $j) {
    $trades[career_trade($j, career_rungs((int)$j['jID']))] = 1;
}
check(count($trades) === 9, 'the ready-made city has work in all nine', $trades);
$mk = fn (array $r): array => $r + ['jrSTRN' => 0, 'jrLABOURN' => 0, 'jrIQN' => 0, 'jrSTRG' => 0, 'jrLABOURG' => 0, 'jrIQG' => 0];
$new = ['jNAME' => 'New firm', 'jID' => 9, 'jTRADE' => ''];
check(career_trade($new, [$mk(['jrIQN' => 60, 'jrIQG' => 2])]) === 'office' && career_trade($new, [$mk(['jrSTRN' => 400, 'jrSTRG' => 9])]) === 'docks' && career_trade(['jTRADE' => 'pit'] + $new, []) === 'pit', 'a job staff made up gets a trade from its ranks, or the one they chose');

// ---- the first day
$days = 0.0;                                     // one day can be an unlucky one: what a first day teaches is judged over sixty
for ($d = 0; $d < 60; $d++) {
    fresh();
    job_join(2, $yard);
    for ($i = 0; $i < 3; $i++) {
        career_start(2);
        $days += career_act(2, 0, 1)['gain'] + career_act(2, 1, 1)['gain'];
    }
}
$days /= 60;
fresh();
check(job_join(2, $yard) !== null && job_join(2, $yard) === null && (int)$row()['standing'] === 30, 'taken on once, with thirty standing');
$gym = 0.0;
for ($i = 0; $i < 12; $i++) {
    $gym += 2 * (120 - 2 * $i) / 150;
}
$got = $done = 0;
for ($i = 0; $i < 5; $i++) {
    if (is_array(career_start(2))) {
        $done++;
        foreach ([0, 1] as $step) {
            $r = career_act(2, $step, 1);
            $got += $r['gain'];
        }
    }
}
check($done === 3 && $days > 1.2 * $gym, 'three shifts on the first day and no more, worth more than a bar of energy in the gym', [$done, $days, $gym]);
check((int)$row()['here'] === 3 && (int)$row()['total'] === 3 && (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = 2') > 0
    && abs((float)$db->value('SELECT `strength` + `agility` + `guard` + `labour` + `IQ` FROM `userstats` WHERE `userid` = 2') - 50 - $got) < .01, 'shifts are counted and paid, and the stats said are the stats given');
check(career_learn(10, 'strength', 1, true, 0) > 15 * career_learn(5000, 'strength', 1, true, 0), 'what a shift teaches fades');
$db->exec('UPDATE `users` SET `jail` = 3 WHERE `userid` = 2');
$db->exec('UPDATE `v4_career` SET `shift_day` = 0');
check(is_string(career_start(2)) && !career_waiting(2), 'no shift from a cell');
$db->exec('UPDATE `users` SET `jail` = 0 WHERE `userid` = 2');
check(career_waiting(2), 'and one is waiting outside');

// ---- the chance shown is the chance rolled
foreach ([[30, 0], [30, 1], [30, 2], [600, 2]] as [$stat, $way]) {
    fresh(['strength' => $stat, 'agility' => $stat, 'guard' => $stat, 'labour' => $stat, 'IQ' => $stat]);
    job_join(2, $yard);
    $won = 0;
    for ($i = 0; $i < 400; $i++) {
        $db->run('UPDATE `v4_career` SET `shift` = ? WHERE `userid` = 2', [json_encode(['step' => 0, 'what' => [0, 1], 'offer' => -1, 'sum' => 0, 'learned' => []])]);
        $db->run('UPDATE `userstats` SET `strength` = ?, `agility` = ?, `guard` = ?, `labour` = ?, `IQ` = ? WHERE `userid` = 2', array_fill(0, 5, $stat));
        $said = career_scene(career_of(2))['ways'][$way]['chance'];
        $won += career_act(2, 0, $way)['won'] ? 1 : 0;
    }
    check(abs($won / 4 - $said) < 9, "shown {$said}%, came off " . $won / 4 . '%');
}

// ---- asking to go up
fresh(['strength' => 5000, 'labour' => 5000, 'IQ' => 500]);
job_join(2, $yard);
$first = (int)$row()['post'];
check(is_string(career_ask(2, 'record')), 'nobody goes up on the first morning');
$db->exec('UPDATE `v4_career` SET `here` = 2, `standing` = 39');
check(career_next(career_of(2))['why'] === 'standing', 'nor without standing');
$ups = 0;
$db->exec('UPDATE `v4_career` SET `standing` = 50');
$said = career_next(career_of(2))['ways'];
for ($i = 0; $i < 400; $i++) {
    $db->run('UPDATE `users` SET `jobrank` = ? WHERE `userid` = 2', [$first]);
    $db->run('UPDATE `v4_career` SET `post` = ?, `here` = 2, `standing` = 50, `asked` = 0, `perk` = 0', [$first]);
    $ups += career_ask(2, 'bluff')['up'] ? 1 : 0;
}
check(abs($ups / 4 - $said['bluff']) < 9 && $said['record'] > $said['bluff'], "a bluff was said to work {$said['bluff']}% of the time and did " . $ups / 4 . '%, and a strict boss prefers a record', $said);
$db->run('UPDATE `users` SET `jobrank` = ? WHERE `userid` = 2', [$first]);
$db->run('UPDATE `v4_career` SET `post` = ?, `here` = 2, `standing` = 50, `asked` = ?', [$first, $day]);
check(career_ask(2, 'record') === 'You asked today. Ask again after midnight.', 'one ask a day');

// ---- the top, its perk, and leaving
$rungs = career_rungs($yard);
$db->run('UPDATE `users` SET `jobrank` = ? WHERE `userid` = 2', [(int)$rungs[5]['jrID']]);
career_of(2);
check(career_bonus(2, 'fight_damage') === 4 && career_bonus(2, 'gym_gain') === 0 && career_next(career_of(2))['why'] === 'top', 'the top rung lends the whole perk, and only that one');
check(career_card(2) === ['rank' => $rungs[5]['jrNAME'], 'firm' => 'Harbour Yard', 'trade' => 'docks', 'at' => 6, 'of' => 6, 'boss' => 'Lorna Pike'] && career_card(3) === null, 'a profile can say what somebody does for a living');
job_quit(2);
check(career_bonus(2, 'fight_damage') === 2, 'half of it stays after leaving');
check((int)job_join(2, $yard)['jrID'] === (int)$rungs[4]['jrID'] && career_bonus(2, 'fight_damage') === 2, 'back at the same firm: one rung below the best, and the two do not add up', $row());
check((int)$row()['total'] === 0 || (int)$row()['standing'] >= 30, 'and a little standing from shifts worked before');

// ---- an offer
$offer = json_encode(['step' => 2, 'what' => [0, 1], 'offer' => 1, 'sum' => 3, 'learned' => []]);
$n = ['paid' => 0, 'caught' => 0];
for ($i = 0; $i < 300; $i++) {
    $db->run('UPDATE `v4_career` SET `shift` = ?, `standing` = 60', [$offer]);
    $risk = career_scene(career_of(2))['risk'];
    $n[career_offered(2, true)['how']]++;
}
check(abs($n['caught'] / 3 - $risk) < 11, "an offer was said to come out {$risk}% of the time and did " . round($n['caught'] / 3) . '%');
for ($i = 0; $i < 200; $i++) {
    $db->run('UPDATE `v4_career` SET `shift` = ?, `standing` = 10', [$offer]);
    if (career_offered(2, true)['how'] === 'sacked') {
        break;
    }
}
check((int)$db->value('SELECT `job` FROM `users` WHERE `userid` = 2') === 0 && job_join(2, $yard) === null && (int)$row()['barred_till'] === $day + 7, 'caught with no standing: sacked, and barred for a week');
$db->run('UPDATE `v4_career` SET `barred_till` = ?', [$day]);
check(job_join(2, $yard) !== null, 'and then not');

// ---- being away. The wage of whoever joined on the day `seen`, paid just after midnight today
$GLOBALS['mcc_bonus_providers'] = [];
$db->run('UPDATE `users` SET `jobrank` = ? WHERE `userid` = 2', [(int)$rungs[1]['jrID']]);
$pay = (int)$rungs[1]['jrPAY'];
career_of(2);
$out = [];
foreach ([1 => 60, 2 => 60, 3 => 60, 10 => 60, 11 => 60, 0 => 85] as $away => $standing) {
    $db->run('UPDATE `v4_career` SET `seen` = ?, `standing` = ?', [$day - $away, $standing]);
    $db->exec('UPDATE `users` SET `money` = 0 WHERE `userid` = 2');
    $labour = (float)$db->value('SELECT `labour` FROM `userstats` WHERE `userid` = 2');
    work_pay_wages(1);
    $out[$away] = [(int)$db->value('SELECT `money` FROM `users` WHERE `userid` = 2') / $pay, (int)$row()['standing'], round((float)$db->value('SELECT `labour` FROM `userstats` WHERE `userid` = 2') - $labour, 2)];
}
$l = (float)$rungs[1]['jrLABOURG'];
check($out == [1 => [1, 60, $l], 2 => [1, 60, $l], 3 => [.5, 58, $l / 2], 10 => [.5, 58, $l / 2], 11 => [0, 58, 0], 0 => [1.1, 85, $l]], 'a wage is whole up to a day missed, half after, nothing past ten; and a tenth more for the well liked', $out);
$db->exec('DELETE FROM `v4_career` WHERE `userid` = 2');
$db->exec('UPDATE `users` SET `money` = 0 WHERE `userid` = 2');
work_pay_wages(1);
check((int)$db->value('SELECT `money` FROM `users` WHERE `userid` = 2') === $pay && (int)career_of(2)['c']['standing'] === 55, 'somebody hired before there were shifts is paid in full and is thought well of');
fresh();
exit($bad ? 1 : 0);
