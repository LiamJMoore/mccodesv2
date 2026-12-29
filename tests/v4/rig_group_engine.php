<?php
/** LMCodes: the group (engine/mods/RigGroup.php): what it makes, who works there, and that no money comes from nowhere or goes there. tests/v4/rig_group.py runs this against a fresh game. */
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

$bad = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : "\n      " . substr(json_encode($detail, JSON_PARTIAL_OUTPUT_ON_ERROR) ?: '', 0, 2600)) . "\n";
    $bad += $ok ? 0 : 1;
}
$one = fn (string $q, array $v = []): int => (int)$db->value($q, $v, 0);
$money = fn (): int => $one('SELECT `money` + GREATEST(`bankmoney`, 0) FROM `users` WHERE `userid` = 1');
$do = fn (int $id, callable $work): array|string => firm_change($id, 1, 'build', firm_get($id)['ver'], $work);

$now = time();
$cities = array_map('intval', array_column($db->all('SELECT `cityid` FROM `cities` ORDER BY `cityid`'), 'cityid'));
$ten = '(SELECT ' . implode(' AS `n` UNION ALL SELECT ', range(0, 9)) . ')';
$db->exec("INSERT INTO `users` (`username`, `login_name`, `userpass`, `level`, `user_level`, `money`, `energy`, `maxenergy`, `will`, `maxwill`, `brave`, `maxbrave`, `hp`, `maxhp`, `location`, `gender`, `signedup`, `bankmoney`, `display_pic`, `staffnotes`, `voted`, `user_notepad`)
    SELECT CONCAT('Number ', `seq`, ' " . MCC_RESIDENT_MARK . "'), CONCAT('npc_e', `seq`), 'x', 1 + MOD(`seq`, 60), 0, 100, 50, 50, 100, 100, 50, 50, 1000, 1000, ELT(1 + MOD(`seq`, " . count($cities) . '), ' . implode(', ', $cities) . "), 'Male', {$now}, -1, '', '', '', '' FROM (SELECT `a`.`n` + 10 * `b`.`n` + 100 * `c`.`n` AS `seq` FROM {$ten} AS `a` CROSS JOIN {$ten} AS `b` CROSS JOIN {$ten} AS `c`) AS `s` WHERE `seq` < 600");
$db->exec("INSERT INTO `v4_residents` (`userid`, `state`, `due`, `trade`, `temper`, `ambition`, `goal`, `starts`, `home`, `rival`, `came`, `doing`, `did_at`) SELECT `userid`, 1, ?, 'boxer', 'patient', 'rich', 100, MOD(`userid`, 24), `location`, 0, ?, 'work', ? FROM `users` WHERE `login_name` LIKE 'npc\\_e%'", [$now + 5000, $now, $now]);
$db->exec("INSERT IGNORE INTO `userstats` (`userid`, `strength`, `agility`, `guard`, `labour`, `IQ`) SELECT `userid`, 100, 100, 100, 50 + MOD(`userid`, 900), 50 + MOD(`userid` * 7, 900) FROM `users` WHERE `login_name` LIKE 'npc\\_e%'");

echo "# what it comes to\n";
$g = fn (int $n, int $lv, int $xp, int $skill): array => ['n' => $n, 'up' => array_fill_keys(array_keys(MCC_GROUP_UPS), $lv), 'xp' => $xp, 'seats' => $skill ? array_fill_keys(array_keys(MCC_GROUP_SEATS), ['id' => 1, 'skill' => $skill, 'wage' => 12000]) : []] + group_new();
$all = $g(MCC_GROUP_MOST, 5, 540, 80);
$week = group_sum($all, group_crew($all), 0)['net'] * 7;
check($week > 950000000 && $week < 1250000000, 'all of it built and well run is about a billion a week', $week);
check(group_crew($all) === 800, 'with eight hundred people on the crews');
$small = $g(1, 0, 6, 80);
check(group_sum($small, 20, 0)['net'] > 1000000 && group_sum($g(1, 0, 6, 0), 20, 0)['net'] < group_sum($small, 20, 0)['net'] / 2, 'one platform pays for itself, and much better with somebody in charge');
check(group_sum($all, 0, 800)['net'] < group_sum($all, 800, 0)['net'] && group_sum($all, 0, 800)['net'] > 0, 'an agency is dearer than the residents are');
check(group_sum($all, 800, 0, 1.0, true)['sales'] < group_sum($all, 800, 0)['sales'] && group_sum(group_new(), 0, 0)['net'] === 0, 'a storm costs something, and nothing makes nothing');
check(group_stars(group_new()) === 1 && group_stars($g(1, 0, 850, 0)) === 10, 'stars from one to ten');

echo "\n# from a rig to a group\n";
$db->exec('UPDATE `users` SET `level` = 60, `money` = 18000000, `bankmoney` = 0 WHERE `userid` = 1');
$r = firm_open(1, 'rig', 'By Hand');
check(is_array($r), 'a rig', $r);
$id = $r['id'];
check(is_string($do($id, fn (array &$f) => group_found($f))) && group_of(firm_get($id)) === null, 'nobody signs without the money');
$db->exec('UPDATE `users` SET `money` = 30000000, `bankmoney` = 3000000000 WHERE `userid` = 1');
$till = firm_get($id)['till'];
$has = $money();
check(is_array($do($id, fn (array &$f) => group_found($f))), 'it is a group');
check($has + $till - $money() - firm_get($id)['till'] === MCC_GROUP_PRICE && firm_get($id)['till'] >= min($till, MCC_GROUP_FLOAT), 'which cost what it says, and left something in the till');
$has = $money() + firm_get($id)['till'];
$saved = $one('SELECT COALESCE(SUM(`saved`), 0) FROM `v4_resident_means`');
$b = $do($id, fn (array &$f) => group_board($f));
$f = firm_get($id);
$ids = array_column(group_of($f)['seats'], 'id');
check(is_array($b) && count(array_unique($ids)) === 7 && group_led($f), 'a board of seven, all different', $b);
check($one('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1 AND `userid` IN (' . implode(',', $ids) . ')') === 7 && $one('SELECT COUNT(*) FROM `v4_resident_hands` WHERE `firm` = ?', [$id]) === 7, 'residents, every one, and this is their job');
check($has - $money() - $f['till'] === $b['cost'] && $one('SELECT COALESCE(SUM(`saved`), 0) FROM `v4_resident_means`') - $saved > $b['cost'] * 0.9, 'and what they asked for went to them', [$b['cost'], $one('SELECT COALESCE(SUM(`saved`), 0) FROM `v4_resident_means`') - $saved]);
check(is_string($do($id, fn (array &$f) => group_board($f))), 'a full board takes nobody else');
$has = $money() + $f['till'];
$r = $do($id, fn (array &$f) => group_rigs($f, 5));
$f = firm_get($id);
check(is_array($r) && $r['cost'] === 360000000 && $has - $money() - $f['till'] === 360000000 && group_of($f)['n'] === 5, 'five platforms for what five cost', $r);
check(group_hands($f) + 0 === $r['came'] && $r['came'] > 0 && $r['came'] <= 100, 'and residents to work on them', $r);
$r = $do($id, fn (array &$f) => group_up($f, 'refine', 5));
check(is_array($r) && $r['at'] === 5 && $r['cost'] === 250000000 && is_string($do($id, fn (array &$f) => group_up($f, 'refine', 1))), 'an upgrade to the top, and no further');
check(firm_worth(firm_get($id)) - MCC_FIRMS['rig']['price'] === MCC_GROUP_PRICE + 360000000 + 250000000, 'it is worth what went into it');

echo "\n# it runs itself\n";
$days = function (int $n) use ($db, $id): void {          // so many days have gone by
    $db->exec('UPDATE `v4_firms` SET `day` = ?, `tended` = ?, `opened` = `opened` - ? WHERE `id` = ?', [firm_today() - $n - 1, firm_today() - $n - 60, $n * 86400, $id]);
    $db->exec('DELETE FROM `v4_firm_books` WHERE `firm` = ?', [$id]);
    $db->exec('DELETE FROM `v4_firm_weeks` WHERE `firm` = ?', [$id]);
};
$db->exec('UPDATE `users` SET `money` = 0, `bankmoney` = 0 WHERE `userid` = 1');
$db->exec('UPDATE `v4_firms` SET `till` = 8000000 WHERE `id` = ?', [$id]);
$days(7);
$life = group_of(firm_get($id))['life'];
check(firm_settle($id, 31) === 7 && firm_get($id)['state'] === 'open', 'nobody has looked in for two months, and it is open');
$f = firm_get($id);
$sum = $db->row('SELECT SUM(`sales` + `other` + `put` - `goods` - `wages` - `hands` - `running` - `fees` - `upkeep` - `losses` - `built`) AS `net`, SUM(`drawn`) AS `drawn` FROM `v4_firm_books` WHERE `firm` = ?', [$id]);
check($money() === (int)$sum['drawn'] && $money() > 50000000, 'the profit is in the bank', [$money(), $sum]);
check(abs(8000000 + (int)$sum['net'] - (int)$sum['drawn'] - $f['till']) < 100, 'and the books come to what is in the till', [$sum, $f['till']]);
check(group_of($f)['life'] > $life && (int)group_of($f)['last']['day'] === firm_today() - 1, 'the figures are kept');
check(firm_settle($id, 31) === 0 && $money() === (int)$sum['drawn'], 'and no day is paid twice');
check($one("SELECT COUNT(*) FROM `events` WHERE `evUSER` = 1 AND `evTEXT` LIKE '%your chief executive%'") >= 5, 'somebody says so each morning');
$db->exec("UPDATE `v4_firms` SET `till` = 9000000 WHERE `id` = ?", [$id]);
$db->run('UPDATE `v4_firms` SET `st` = ? WHERE `id` = ?', [firm_pack(['group' => ['look' => 0] + group_of($f), 'units' => array_map(fn (): array => ['s' => 'empty'], $f['st']['units'])] + $f['st']), $id]);
group_sweep();
$u = firm_get($id)['st']['units'];
check(count(array_filter($u, fn (array $w): bool => $w['s'] === 'drill' && $w['ready'] > 0)) > 0, 'the old rig is drilling without anybody asking', $u);
$ver = firm_get($id)['ver'];
group_sweep();
check(firm_get($id)['ver'] === $ver, 'and is not looked at again at once');
$f = firm_get($id);
$f['st']['units'][0] = ['s' => 'kick', 'ready' => time() + 40000] + $f['st']['units'][0];
$f['st']['units'][0]['s'] = 'kick';
$f['st']['group']['look'] = 0;
$db->run('UPDATE `v4_firms` SET `st` = ? WHERE `id` = ?', [firm_pack($f['st']), $id]);
group_look($id);
check(firm_get($id)['st']['units'][0]['s'] !== 'kick', 'a kick is answered', firm_get($id)['st']['units'][0]);

echo "\n# people come and go\n";
$ceo = (int)group_of(firm_get($id))['seats']['ceo']['id'];
resident_hands_leave($ceo);
$days(1);
firm_settle($id, 31);
$now = group_of(firm_get($id))['seats']['ceo']['id'];
check($now > 0 && $now !== $ceo, 'whoever leaves the chair is replaced the same night');
$do($id, fn (array &$f) => group_fire($f, 'safety'));
$days(1);
firm_settle($id, 31);
check(!isset(group_of(firm_get($id))['seats']['safety']), 'but not somebody the owner showed out');
$n = $one('SELECT COUNT(*) FROM `v4_resident_hands` WHERE `firm` = ?', [$id]);
for ($m = ['hands' => 1], $i = 0; $m['hands'] > 0 && $i < 40; $i++) {
    resident_hands_tidy($m);
}
check($n > 20 && $one('SELECT COUNT(*) FROM `v4_resident_hands` WHERE `firm` = ?', [$id]) === $n, 'and tidying up leaves them their jobs', $n);

echo "\n# where the profit goes\n";
$do($id, function (array &$f): array {
    $f['st']['group']['split'] = 0;
    $f['st']['group']['kit'] = 0;
    return [];
});
$has = $money();
$was = group_of(firm_get($id));
$days(8);
firm_settle($id, 31);
$g2 = group_of(firm_get($id));
check($money() - $has < 100000 && (int)$g2["last"]["paid"] === 0 && ($g2['n'] > $was['n'] || array_sum($g2['up']) > array_sum($was['up'])) && $g2['cost'] > $was['cost'] && $g2['kit'] >= 0 && $g2['kit'] <= firm_get($id)['till'], 'all of it into growing: the board builds, and the owner waits', [$was['n'], $g2['n'], $g2['kit'], $g2['last'], firm_get($id)['till'], $money() - $has, $db->all('SELECT * FROM `v4_firm_books` WHERE `firm` = ? ORDER BY `day`', [$id])]);

echo "\n# an end to it\n";
$f = firm_get($id);
$worth = firm_worth($f);
$has = $money();
$r = firm_close($id, 1, $f['ver']);
check(is_array($r) && $r['money'] >= intdiv($worth * MCC_FIRM_CLOSE_PERCENT, 100) && $money() - $has === $r['money'], 'closing it brings part of it back', $r);
check($one('SELECT COUNT(*) FROM `v4_resident_hands` WHERE `firm` = ?', [$id]) === 0 && group_of(firm_get($id)) === null, 'and everybody is free again');
$db->exec("UPDATE `v4_firms` SET `name` = 'The Old One' WHERE `id` = ?", [$id]);
$db->exec('UPDATE `users` SET `money` = 20000000 WHERE `userid` = 1');
$r = firm_open(1, 'rig', 'By Hand');
check(is_array($r), 'and another can be opened', $r);
echo $bad === 0 ? "group done\n" : "{$bad} FAIL\n";
exit($bad === 0 ? 0 : 1);
