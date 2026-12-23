<?php
/** The gyms: what each adds, under the ceiling, and what training before there was a ladder has earned. Run by tests/v4/gyms.py. */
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
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : ' ' . json_encode($detail)) . "\n";
    $bad += $ok ? 0 : 1;
}
schema_upgrade();

// the table itself
$ladder = array_filter(MCC_GYMS, fn (array $g): bool => !isset($g['lead']));
$rises = fn (string $what): bool => array_column($ladder, $what) === (function (array $a): array { sort($a); return $a; })(array_column($ladder, $what));
check(count($ladder) === 8 && count(MCC_GYMS) === 11 && $rises('train') && $rises('fee') && MCC_GYMS['cellar']['adds'] === [0, 0, 0, 0] && max(array_merge(...array_column(MCC_GYMS, 'adds'))) === 7, 'eight gyms up and three beside, each asks more than the last, and the first adds nothing');
check(array_filter(MCC_GYMS, fn (array $g): bool => gym_room((string)array_search($g, MCC_GYMS, true)) === '' || count($g['says']) !== count(MCC_GYM_KNOWN) || (isset($g['ask']) && (!isset(MCC_PROGRESS[$g['ask'][0]], MCC_GYM_ASKS[$g['ask'][0]])))) === [], 'every one is drawn, has something to say, and asks for things the game counts');
check(gym_percent(10, 7) === 17 && gym_percent(75, 7) === 75 && gym_percent(72, 7) === 75 && gym_percent(-25, -3) === -25 && gym_adds('', 'guard') === 0 && gym_adds('blind', 'guard') === 7 && gym_adds('blind', 'strength') === -3, 'the ceiling and the floor hold for the gym and the rest together');

// what training really gives
$GLOBALS['mcc_bonus_providers'] = [];
$db->exec("DELETE FROM `v3_progress` WHERE `userid` IN (2, 3)");
$db->exec('DELETE FROM `v4_gym_members`');
$db->exec("DELETE FROM `v3_missions` WHERE `userid` = 2");
$gain = function (string $stat, int $jail = 0) use ($db): float {
    $db->exec('UPDATE `users` SET `energy` = 30000, `will` = 2000000, `jail` = ? WHERE `userid` = 2', [$jail]);
    return (float)gym_train(2, $stat, 30000) / gym_expected(1970000, 30000);           // will wears off by two a session, so half of that on the way
};
$in = fn (string $gym) => $db->run('REPLACE INTO `v4_gym_members` (`userid`, `gym`, `joined`, `here`) VALUES (2, ?, 1, 1)', [$gym]);
$near = fn (float $got, float $want): bool => abs($got - $want) < .025;
$cellar = $gain('guard');
$in('blind');
$db->exec("UPDATE `v4_gym_members` SET `here` = 0 WHERE `gym` = 'cellar'");
[$guard, $strength, $inside] = [$gain('guard'), $gain('strength'), $gain('guard', 9)];
bonus_provide(fn (int $u, string $k): int => $k === 'gym_gain' ? 90 : 0);
$most = $gain('guard');
$base = $cellar;
check($near($cellar, 1.0) && $near($guard / $base, 1.07) && $near($strength / $base, .97) && $near($inside / $base, .5) && $near($most / $base, 1.75), 'the cellar is the game as it was; the wall gives seven on guard and takes three off strength; jail is half and no gym; and nothing goes over the ceiling', [$cellar, $guard, $strength, $inside, $most]);
check($db->value("SELECT `sessions` FROM `v4_gym_members` WHERE `userid` = 2 AND `gym` = 'blind'") == 90000, 'jail does not count as time in the gym outside');

// those who trained before there was a ladder
$db->exec('DELETE FROM `v4_gym_members`');
$db->exec("DELETE FROM `v3_progress` WHERE `stat` = 'gym'");
$db->exec("INSERT INTO `v3_progress` (`userid`, `stat`, `amount`) VALUES (2, 'gym', 2600), (3, 'gym', 249), (4, 'gym', 90000), (999999, 'gym', 90000)");
$money = $db->value('SELECT SUM(`money`) FROM `users`');
$earned = require 'engine/schema/153-gyms-earned.php';
foreach ([...$earned, ...$earned] as $sql) {               // twice: a step may be asked for again
    $db->exec($sql);
}
[$a, $b, $c] = [gym_mine(2), gym_mine(3), gym_mine(4)];
check($a['here'] === 'dockers' && array_keys($a['mine']) == ['cellar', 'boiler', 'church', 'dockers'] && $a['mine']['cellar'] === 2600 && $b === ['here' => 'cellar', 'mine' => ['cellar' => 249]] && $c['here'] === 'ormolu' && count($c['mine']) === 8
    && (int)$db->value('SELECT COUNT(*) FROM `v4_gym_members`') === 13 && (int)$db->value('SELECT COUNT(*) FROM `v4_gym_members` WHERE `here` = 1') === 3 && $money === $db->value('SELECT SUM(`money`) FROM `users`'), 'everybody starts with what their training has earned, and no more, and pays nothing', [$a, $b, $c]);
preg_match_all("/'(\w+)', UNIX_TIMESTAMP.*?>= (\d+)/s", implode("\n", $earned), $m);
check(array_slice(array_combine($m[1], array_map('intval', $m[2])), 1) === array_slice(array_map(fn (array $g): int => $g['train'], $ladder), 1), 'the same numbers as the ladder has');

// one of the city's own
$db->exec("DELETE FROM `v4_gym_members` WHERE `userid` = 3");
$db->exec("UPDATE `v3_progress` SET `amount` = 1000 WHERE `userid` = 3 AND `stat` = 'gym'");
$db->exec('UPDATE `users` SET `money` = 10499, `jail` = 0, `hospital` = 0 WHERE `userid` = 3');
gym_resident(3, 'labour', true);
$poor = gym_mine(3);
$db->exec('UPDATE `users` SET `money` = 100000 WHERE `userid` = 3');
gym_resident(3, 'labour', true);
gym_resident(3, 'agility', true);
$rich = gym_mine(3);
gym_resident(3, 'labour', false);
check($poor === ['here' => 'cellar', 'mine' => ['cellar' => 0]] && count($rich['mine']) === 3 && $rich['here'] === 'church' && gym_here(3) === 'boiler' && (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = 3') === 71500, 'a resident joins when the fee is small change, pays it, and goes where the stat does best', [$poor, $rich]);

echo $bad ? "{$bad} failed\n" : "gyms done\n";
exit($bad ? 1 : 0);
