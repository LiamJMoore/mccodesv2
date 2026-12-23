<?php
/**
 * LMCodes: bodyguards, below the pages. tests/v4/minders.py runs this against a fresh game:  php tests/v4/minders_engine.php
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
$user = fn (int $id): array => $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$id]);

$guard = function (int $boss, array $more = []) use ($db): int {
    static $n = 0;
    $now = time();
    return $db->insert('v4_guard_men', $more + ['userid' => $boss, 'born' => ++$n, 'seed' => 1000 + $n, 'name' => "Guard {$n}", 'trade' => 'copper', 'temper' => 'warm', 'flaw' => 'vain', 'against' => 'nurse', 'grade' => 3, 'top' => 4, 'wage' => 1000,
        'post' => 'house', 'shift' => minder_shift($now)[1], 'loyal' => 50, 'hired' => $now - 86400, 'paid_until' => $now + 5 * 86400, 'settled' => intdiv($now, 86400)]);
};
$man = fn (int $id): array => $db->row('SELECT * FROM `v4_guard_men` WHERE `id` = ?', [$id]);
$clear = fn () => $db->exec('DELETE FROM `v4_guard_men`');
$db->exec("UPDATE `users` SET `money` = 100000, `level` = 30, `hp` = `maxhp`, `hospital` = 0, `jail` = 0, `gang` = 0, `location` = 1 WHERE `userid` IN (2, 3)");
$now = time();
$other = minder_shift($now)[1] === 'day' ? 'night' : 'day';

// the hours
$eight = strtotime('2026-03-10 08:00:00');
[$n, $a, $in] = minder_shift($eight);
check([$a, $in] === ['day', 0] && minder_shift($eight - 1)[1] === 'night' && minder_shift($eight + 43199)[1] === 'day' && minder_shift($eight + 43200) === [$n + 1, 'night', 0] && minder_shift($eight + 86400) === [$n + 2, 'day', 0], 'the day shift is from eight to eight, and the night the rest', minder_shift($eight));
$row = ['id' => 5, 'post' => 'street', 'shift' => 'day', 'flaw' => 'late', 'hurt_until' => 0, 'train_until' => 0, 'paid_until' => $eight + 9e5, 'busy_until' => 0];
check(minder_state($row, $eight + 60) === 'late' && minder_state($row, $eight + 7300) === 'on' && minder_state($row, $eight + 50000) === 'asleep', 'somebody late is late, and nobody is awake all day');
$drunk = count(array_filter(range(0, 399), fn (int $d): bool => minder_state(['flaw' => 'drink', 'paid_until' => $eight * 2] + $row, $eight + $d * 86400) === 'drunk'));
check($drunk > 70 && $drunk < 130, 'somebody who drinks is no use about one shift in four', $drunk);
check(minder_state(['paid_until' => $eight - 70000] + $row, $eight + 7300) === 'on', 'a day late is a day late');
check(minder_state(['paid_until' => $eight - 86400] + $row, $eight + 7300) === 'unpaid', 'and after that they stay at home');

// who is in the hall
$seen = $flaws = $names = [];
for ($d = 0; $d < 300; $d++) {
    for ($p = 0; $p < 5; $p++) {
        $m = minder_person(2, $d, $p, 34);
        $seen[$m['grade']] = ($seen[$m['grade']] ?? 0) + 1;
        $flaws[$m['flaw']] = $flaws[$m['trade']] = $flaws[$m['temper']] = 1;
        $names[$m['name']] = 1;
        if ($m['against'] === $m['trade'] || strlen($m['name']) > 40 || $m['top'] > 5) {
            $names = [];
        }
        foreach (array_keys(MCC_MINDER_ASKS) as $q) {
            minder_answer($m, $q) !== '' || check(false, "{$m['trade']} has something to say to {$q}");
        }
    }
}
check(array_keys($seen + [2 => 0]) !== [] && max(array_keys($seen)) === 4 && min(array_keys($seen)) === 2, 'at level 34 the hall has grades two to four', $seen);
check(count($flaws) === count(MCC_MINDER_FLAWS) + count(MCC_MINDER_TRADES) + count(MCC_MINDER_TEMPERS) && count($names) > 900, 'every trade, temper and flaw turns up, and hardly a name twice', [count($flaws), count($names)]);
check(minder_person(2, 9, 1, 34) === minder_person(2, 9, 1, 34) && minder_person(3, 9, 1, 34) !== minder_person(2, 9, 1, 34) && minder_person(2, 9, 0, 1)['grade'] === 1, 'the same card is the same person, and each player has a hall of their own');
check(str_contains(minder_figure($m), '<svg') && count(array_filter(array_keys(MCC_MINDER_TRADES), fn ($t) => count(MCC_MINDER_PAST[$t]) !== 4 || count(MCC_MINDER_PLAIN[$t]) !== 4)) === 0, 'they can be drawn, and each trade has a past');

// for the house
$clear();
$a1 = $guard(2);
$a2 = $guard(2, ['shift' => $other]);
$guard(2, ['hurt_until' => $now + 999]);
$guard(2, ['paid_until' => $now - 90000]);
$guard(2, ['post' => 'street']);
$guard(3);
$at = minders_at_house(2);
check(array_column($at, 'id') === [$a1, $a2] && array_column($at, 'awake') === [true, false] && array_keys($at[0]) === ['id', 'name', 'grade', 'loyal', 'awake'] && $at[0]['grade'] === 3 && $at[0]['loyal'] === 50, 'the house has whoever is posted there and fit, awake or asleep', $at);
minders_house_hit(2, [$a1, $a1, 999999], true);
check((int)$man($a1)['saves'] === 1 && in_array((int)$man($a1)['loyal'], [52, 49], true) && (int)$man($a2)['loyal'] === 50, 'keeping somebody out is remembered, once', $man($a1));
minders_house_hit(3, [$a2], false);
check((int)$man($a2)['loyal'] === 50, 'nobody else can have your guards hurt');
$h = [0, 0];
for ($i = 0; $i < 400; $i++) {
    foreach ([1, 0] as $held) {
        $db->exec('UPDATE `v4_guard_men` SET `hurt_until` = 0, `loyal` = 50 WHERE `id` = ?', [$a1]);
        minders_house_hit(2, [$a1], (bool)$held);
        $h[$held] += (int)$man($a1)['hurt_until'] > 0 ? 1 : 0;
    }
}
check($h[1] > 68 && $h[1] < 135 && $h[0] > 200 && $h[0] < 280, 'about one in four is hurt when it is held, and three in five when it is not', $h);

// the profile
$with = minders_with(2);
check($with !== null && $with['days'] === 2 && $with['grade'] === 3 && $with['on'] === true && minders_with(3) === null, 'the profile hears who walks with them', $with);

// the days
$clear();
$db->exec('UPDATE `users` SET `money` = 5000 WHERE `userid` = 2');
$today = intdiv($now, 86400);
$good = $guard(2, ['settled' => $today - 3, 'loyal' => 50]);
$bad = $guard(2, ['settled' => $today - 3, 'paid_until' => $now - 3 * 86400 - 60, 'temper' => 'proud']);
$self = $guard(2, ['paid_until' => $now - 60, 'auto' => 1]);
$lost = $guard(2, ['paid_until' => $now - 7 * 86400 - 60]);
$left = minder_settle(2);
check((int)$man($good)['loyal'] === 53 && (int)$man($bad)['loyal'] <= 50 - 18, 'paid, they come round a little each day; unpaid, they do not', [$man($good)['loyal'], $man($bad)['loyal']]);
check((int)$man($self)['paid_until'] === $now - 60 + 7 * 86400 && $one('SELECT `money` FROM `users` WHERE `userid` = 2') === 4000, 'one that pays by itself takes its wage once', $man($self)['paid_until']);
check(count($left) === 1 && (int)$man($lost)['gone'] > 0 && $man($lost)['why'] === 'money', 'a week without wages, and they are gone', $left);
$was = json_encode($db->all('SELECT * FROM `v4_guard_men` ORDER BY `id`'));
check(minder_settle(2) === [] && json_encode($db->all('SELECT * FROM `v4_guard_men` ORDER BY `id`')) === $was, 'the same day does not happen twice');
$sour = [];
for ($i = 0; $i < 40; $i++) {
    $sour[] = $guard(3, ['loyal' => 0, 'temper' => 'proud', 'paid_until' => $now - 5 * 86400, 'settled' => $today - 5]);
}
minders_daily();
$walked = $one("SELECT COUNT(*) FROM `v4_guard_men` WHERE `userid` = 3 AND `why` = 'enough'");
check($walked > 20, 'those who cannot stand it any longer walk out', $walked);
$clear();
$b = $guard(2, ['bought_by' => 3, 'bought_until' => $now - 5]);
$events = $one('SELECT COUNT(*) FROM `events` WHERE `evUSER` = 2');
minder_settle(2);
check((int)$man($b)['bought_by'] === 0 && $one('SELECT COUNT(*) FROM `events` WHERE `evUSER` = 2') === $events + 1, 'you hear about the new shoes the day after');

// on the street: who steps up
$clear();
$s = $guard(2, ['post' => 'street', 'grade' => 5]);
$k = minder_claim(2, 3, $now, false);
check(is_array($k) && $k['id'] === $s && minder_claim(2, 3, $now, false) === null, 'one attacker at a time: a second finds nobody free');
$db->exec('UPDATE `v4_guard_men` SET `busy_until` = 0, `bought_by` = 3, `bought_until` = ? WHERE `id` = ?', [$now + 600, $s]);
check(minder_claim(2, 3, $now, false) === null && is_array(minder_claim(2, 1, $now, false)), 'one who has been bought looks away from whoever paid, and nobody else');
$off = 0;
for ($i = 100; $i < 3100; $i++) {
    $db->exec('UPDATE `v4_guard_men` SET `busy_until` = 0, `bought_by` = 0 WHERE `id` = ?', [$s]);
    $off += is_string($x = minder_claim(2, $i, $now)) ? 1 : 0;
    if (is_string($x) && !is_string(minder_claim(2, $i, $now))) {
        $off = -9999;
    }
}
check($off > 100 && $off < 200, 'one in twenty thinks better of it, and asking again changes nothing', $off);

// a resident who comes for a player meets the same guard
$r = $db->insert('users', ['username' => 'Test Resident', 'login_name' => 'x', 'userpass' => '', 'email' => '', 'level' => 30, 'user_level' => 0, 'energy' => 100, 'maxenergy' => 100, 'hp' => 100, 'maxhp' => 100, 'location' => 1, 'display_pic' => '', 'staffnotes' => '', 'user_notepad' => '', 'signedup' => 0]);
$db->insert('userstats', ['userid' => $r, 'strength' => 100, 'agility' => 100, 'guard' => 100, 'labour' => 10, 'IQ' => 10]);
$db->exec('UPDATE `userstats` SET `strength` = 100, `agility` = 100, `guard` = 100 WHERE `userid` = 2');
$got = ['won' => 0, 'lost' => 0, 'drawn' => 0, '' => 0];
$blows = 0;
for ($i = 0; $i < 60; $i++) {
    $db->exec('DELETE FROM `v4_fair`');            // sixty fights in a row: nobody gets the rest a beating buys (engine/mods/Fair.php)
    $db->exec('UPDATE `users` SET `hp` = 100, `maxhp` = 100, `energy` = 100, `hospital` = 0, `equip_primary` = 0, `equip_secondary` = 0, `equip_armor` = 0 WHERE `userid` IN (2, ?)', [$r]);
    $db->exec('UPDATE `v4_guard_men` SET `busy_until` = 0, `hurt_until` = 0, `loyal` = 100, `blows` = 0 WHERE `id` = ?', [$s]);
    $GLOBALS['ir'] = $user($r);
    $got[resident_fight($r, 2, 'leave')]++;
    $m = $man($s);
    $blows += (int)$m['blows'];
    if ((int)$m['blows'] > 3 || ((int)$m['blows'] > 0 && (int)$m['busy_until'] < $now + 3000) || ((int)$m['blows'] === 0 && (int)$m['saves'] === 0 && (int)$m['busy_until'] > time())) {
        check(false, 'the guard is left as the fight left them', $m);
        break;
    }
}
check($got[''] === 0 && $got['won'] > 5 && $got['lost'] > 5 && $blows > 10, 'residents and guards meet, and either can come out on top', $got + ['blows' => $blows]);
echo $failed ? "\n{$failed} check(s) FAILED\n" : "\nAll of it holds.\n";
exit($failed ? 1 : 0);
