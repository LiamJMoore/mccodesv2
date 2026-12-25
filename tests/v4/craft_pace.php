<?php
// Run by tests/v4/craft.py: what a day can teach (engine/mods/Pace.php), against a real game.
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
$user = fn (int $id): array => $db->row('SELECT * FROM users WHERE userid = ?', [$id]);

$need = level_need(30);
$check($need === (int)(31 ** 3 * 2.2), 'the experience a level takes is what it always was');
$full = pace_at(MCC_PACE_FULL, 30) / 100;
$check(abs(pace_sum($need * $full, 30, 0) - $need * $full) < 1, 'the first share of a day counts in full');
$last = 0.0;
$steady = true;
for ($i = 1; $i <= 60; $i++) {
    $now = pace_sum($need / 50, 30, $i * 10);
    $steady = $steady && $now > 0 && ($last === 0.0 || $now <= $last + 0.001);
    $last = $now;
}
$check($steady, 'every further bit of a day is worth the same or less, and always something');
// one lump, or the same in a hundred pieces: nobody gains by how it is cut up
$had = $sum = 0.0;
for ($i = 0; $i < 100; $i++) {
    $got = pace_sum($need * .002, 30, $had);
    $sum += $got;
    $had += $got * 1000 / $need;
}
$check(abs($sum - pace_sum($need * .2, 30, 0)) < $need * .002, 'a lump and the same thing in a hundred pieces come to the same', [$sum, pace_sum($need * .2, 30, 0)]);
$check(pace_sum(1e6, 5, 0) <= 1.01 * level_need(5), 'nothing that happens once is worth more than a level at level 5: not even beating somebody of level 100');
$check(pace_sum(level_need(1) * 2, 1, 0) == level_need(1) * 2, 'and the first evening is not held back');

$db->run('UPDATE users SET level = 30, exp = 100, pace_day = 0, pace_had = 0, pace_seen = 100 WHERE userid = 2');
$ir = null;
$check(bonus_apply(100, 2, 'exp_gain') === (int)round(100 * (100 + bonus_percent(2, 'exp_gain')) / 100), 'bonus_apply() gives a fresh player all of it');
$db->run('UPDATE users SET exp = 100 + ? WHERE userid = 2', [$need * .9]);
$check(bonus_apply(1000, 2, 'exp_gain') < 50, 'what has come in since their last page counts at once', bonus_apply(1000, 2, 'exp_gain'));
$check(bonus_apply(1, 2, 'exp_gain') === 1 && bonus_apply(0, 2, 'exp_gain') === 0, 'there is always something to learn, and nothing stays nothing');
$check(bonus_apply(1000, 2, 'crime_pay') === (int)round(1000 * (100 + bonus_percent(2, 'crime_pay')) / 100), 'money is not touched');
$ir = $user(2);
pace_mark($ir);
$one = $user(2);
$stale = ['pace_seen' => '100.0000', 'pace_had' => 0, 'pace_day' => 0] + $ir;
pace_mark($stale);
$check((int)$one['pace_had'] === 900 && (int)$user(2)['pace_had'] === 900 && (float)$one['pace_seen'] === (float)$one['exp'], 'the day is counted, once, however many pages ask', [$one['pace_had'], $user(2)['pace_had']]);
$check(str_contains(pace_line($user(2)), 'until midnight') && pace_line(['pace_day' => 20200101] + $user(2)) === '', 'the page says so, and says nothing the day after');
$db->run('UPDATE users SET pace_day = 20200101 WHERE userid = 2');
$ir = null;
$check(bonus_apply(100, 2, 'exp_gain') >= 100, 'at midnight it starts again');
$db->run('UPDATE users SET exp = 0 WHERE userid = 2');
$ir = $user(2);
pace_mark($ir);
$check((float)$user(2)['pace_seen'] === 0.0 && bonus_apply(100, 2, 'exp_gain') >= 100, 'losing experience is not counted as learning');
// a level gained through check_level() keeps the count
$db->run('UPDATE users SET level = 3, exp = ?, pace_seen = 0, pace_had = 0 WHERE userid = 2', [level_need(3) + 10]);
$ir = $user(2);
$userid = 2;
check_level();
$now = $user(2);
$check((int)$now['level'] === 4 && abs((float)$now['exp'] - 10) < .01 && abs((float)$now['pace_seen'] - 10) < .01 && (int)$now['pace_had'] > 1000, 'going up a level leaves the count right', [$now['level'], $now['exp'], $now['pace_seen'], $now['pace_had']]);
exec('php tools/dev/pace.php', $said, $code);
$check($code === 0, 'four kinds of player, a year each, stay inside the lines', implode("\n", $said));
exit($bad ? 1 : 0);
