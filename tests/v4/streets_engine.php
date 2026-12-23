<?php
/** The parts of crimes, the gym and work that no page shows directly. Run by tests/v4/streets.py. */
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
$set = [];
include 'config.php';
require "class/class_db_{$_CONFIG['driver']}.php";
$db = new database();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
$bad = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok ? '' : "\n      " . json_encode($detail)) . "\n";
    $bad += $ok ? 0 : 1;
}
$GLOBALS['mcc_bonus_providers'] = [];

check(crime_rank(9) === 0 && crime_rank(10) === 1 && crime_rank(999) === 4 && crime_rank(5000) === 5 && crime_mastery(0)['percent'] === 0 && crime_mastery(30) === ['rank' => 1, 'name' => 'Rookie', 'next' => 50, 'percent' => 50]
    && crime_mastery(1000)['next'] === null, 'mastery has five ranks and knows how far the next one is');
check(crime_extra(0, 0, 0, 0) === ['pay' => 0, 'chance' => 0] && crime_extra(5, 3, 1000, 99) === ['pay' => 25, 'chance' => 8] && crime_extra(99, 19, 1000, 99) === ['pay' => 100, 'chance' => 20],
    'mastery, the streak and other bonuses add up, and stay under the caps');
$who = ['level' => 8, 'crimexp' => 0, 'exp' => 0, 'will' => 100, 'IQ' => 10];
check(crime_chance('((WILL*0.8)/2.5)+(LEVEL/4)', $who) === 34 && crime_chance('500', $who, 5) === 100 && crime_chance('0-80', $who, 5) === 0 && crime_chance('32.9', $who) === 32 && crime_odds('10+rand(1,1)', $who) === ['chance' => 11, 'about' => true],
    'the chance is a whole percentage from 0 to 100, rounded down as it is rolled');

// the shown chance is the real one: 600 tries at 60%
$db->run("INSERT INTO `crimes` (`crimeID`, `crimeNAME`, `crimeBRAVE`, `crimePERCFORM`, `crimeSUCCESSMUNY`, `crimeGROUP`, `crimeITEXT`, `crimeSTEXT`, `crimeFTEXT`, `crimeJTEXT`, `crimeJAILTIME`) VALUES (900, 'Coin toss', 0, '60', 100, 1, '', '', '', '', 40)");
$tally = ['win' => 0, 'fail' => 0, 'jail' => 0];
bonus_provide(fn (int $u, string $k): int => ['jail_time' => 50, 'exp_gain' => 100][$k] ?? 0);
$db->exec('UPDATE `users` SET `jail` = 0, `hospital` = 0, `money` = 0 WHERE `userid` = 3');
$db->exec('DELETE FROM `v3_ledger` WHERE `userid` = 3');
$sum = 0;
$minutes = [];
for ($i = 0; $i < 300; $i++) {
    $db->exec('DELETE FROM `v4_crime_mastery`');
    $db->exec('UPDATE `users` SET `exp` = 0, `pace_seen` = 0, `pace_had` = 0 WHERE `userid` = 3');      // a fresh day each time: Pace.php has its own set
    $r = crime_commit(3, 900);
    $tally[$r['result']]++;
    $sum += $r['money'];
    if ($r['result'] === 'jail') {
        $minutes[$r['jail']] = true;
        $db->exec('UPDATE `users` SET `jail` = 0 WHERE `userid` = 3');
    } elseif ($r['result'] === 'win') {
        $exp = $r['exp'];
    }
}
check($tally['win'] > 140 && $tally['win'] < 220 && $tally['fail'] > 25 && $tally['jail'] > 25 && array_keys($minutes) === [20] && ($exp ?? 0) === 24, 'a 60% crime comes off about 60% of the time, failures split between escape and jail, and bonuses shorten jail and raise experience', [$tally, $minutes]);
// (achievements reached on the way pay too, so the pocket is compared with the whole ledger)
check((int)$db->value('SELECT `money` FROM `users` WHERE `userid` = 3') === (int)$db->value("SELECT SUM(`delta`) FROM `v3_ledger` WHERE `userid` = 3 AND `wallet` = 'money'") && (int)$db->value("SELECT SUM(`delta`) FROM `v3_ledger` WHERE `userid` = 3 AND `wallet` = 'money' AND `note` = 'Coin toss'") === $sum, 'every payout is in the pocket and in the ledger');
$db->exec('DELETE FROM `crimes` WHERE `crimeID` = 900');

// the gym: will is worn down where it is, never written back
$db->exec('UPDATE `users` SET `energy` = 30, `will` = 5, `jail` = 0 WHERE `userid` = 3');
check(gym_train(3, 'guard', 31) === null && gym_train(3, 'guard', 30) > 0 && $db->row('SELECT `energy`, `will` FROM `users` WHERE `userid` = 3') == ['energy' => 0, 'will' => 0], 'training wears will down to nothing and no further, and needs the energy');
$avg = fn (): float => (function () use ($db) { $db->exec('UPDATE `users` SET `energy` = 200, `will` = 1000 WHERE `userid` = 3'); return (float)gym_train(3, 'guard', 200); })();
$plain = $avg();
$GLOBALS['mcc_bonus_providers'] = [fn (int $u, string $k): int => $k === 'gym_gain' ? 50 : 0];
$more = $avg();
$db->exec('UPDATE `users` SET `jail` = 5 WHERE `userid` = 3');
$jailed = $avg();
check(abs($plain / gym_expected(1000, 200) - 1) < .15 && abs($more / $plain - 1.5) < .3 && abs($jailed / $more - .5) < .1, 'gains match the estimate shown, a gym bonus raises them, and jail halves them', [$plain, $more, $jailed]);
check(stat_text(10.0) === '10' && stat_text(11.6200008) === '11.62' && stat_text(1284.7) === '1,284', 'stats are written without noise');

// wages
$db->run("INSERT INTO `jobs` (`jID`, `jNAME`, `jFIRST`, `jDESC`, `jOWNER`) VALUES (90, 'Test firm', 90, '', '')");
$db->run("INSERT INTO `jobranks` (`jrID`, `jrNAME`, `jrJOB`, `jrPAY`, `jrIQG`, `jrLABOURG`, `jrSTRG`) VALUES (90, 'Clerk', 90, 205, 2, 0, 1)");
$db->exec('UPDATE `users` SET `job` = 0, `jobrank` = 0');
$db->exec('UPDATE `users` SET `job` = 90, `jobrank` = 90, `money` = 0, `exp` = 0 WHERE `userid` IN (2, 3)');
$db->exec('UPDATE `users` SET `job` = 90, `jobrank` = 777, `money` = 55 WHERE `userid` = 4');
$db->exec('UPDATE `userstats` SET `IQ` = 10, `strength` = 10 WHERE `userid` = 3');
$GLOBALS['mcc_bonus_providers'] = [fn (int $u, string $k): int => $k === 'job_pay' && $u === 3 ? 10 : 0];
$n = work_pay_wages(2);
$m = array_column($db->all('SELECT `userid`, `money` FROM `users` WHERE `userid` IN (2, 3, 4)'), 'money', 'userid');
check($n === 2 && $m == [2 => 410, 3 => 452, 4 => 55] && $db->row('SELECT `IQ`, `strength` FROM `userstats` WHERE `userid` = 3') == ['IQ' => 14, 'strength' => 12]
    && (int)$db->value("SELECT SUM(`delta`) FROM `v3_ledger` WHERE `page` = 'job.php' AND `userid` = 3") === 452, 'two days of wages: each paid with their own bonus, stats for each day, all in the ledger; a post that no longer exists pays nothing', [$n, $m]);
$db->exec('UPDATE `users` SET `job` = 0, `jobrank` = 0, `jail` = 0, `energy` = 12, `will` = 100');
$db->exec('DELETE FROM `jobs` WHERE `jID` = 90');
$db->exec('DELETE FROM `jobranks` WHERE `jrID` = 90');
exit($bad ? 1 : 0);
