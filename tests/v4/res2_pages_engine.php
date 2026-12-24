<?php
/**
 * LMCodes: what the pages say of residents, below the pages. tests/v4/res2_pages.py runs this against a fresh game.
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
$bodies = fn (int $id): array => array_column($db->all('SELECT `evTEXT` FROM `events` WHERE `evUSER` = ? ORDER BY `evID`', [$id]), 'evTEXT');

// the gang that takes anybody
$db->exec("UPDATE `settings` SET `conf_value` = '120' WHERE `conf_name` = 'resident_target'");
resident_move_in(500);
$db->exec('DELETE FROM `v4_wire`');
$ever = 0;
for ($i = 0; $i < 8; $i++) {                             // eight new cities, and the first gang in each
    foreach (['v4_resident_gangs', 'v4_resident_charters', 'gangs', 'v4_gang'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    $db->exec('UPDATE `users` SET `gang` = 0');
    resident_gangs_form(120);
    $ever += $one("SELECT COUNT(*) FROM `v4_resident_gangs` WHERE `charter` = 'lamps'");
}
check($ever === 8, 'the first gang residents found is always one that takes anybody', $ever);
for ($i = 0; $i < 12; $i++) {
    resident_gangs_form(120);
}
check($one('SELECT COUNT(*) FROM `v4_resident_gangs`') >= 2, 'and others come after it', $one('SELECT COUNT(*) FROM `v4_resident_gangs`'));
$lamps = $one("SELECT `gang` FROM `v4_resident_gangs` WHERE `charter` = 'lamps'");
$got = kin_gangs(3, 1);
check($got && $got[0]['id'] === $lamps && $got[0]['active'] === null && str_contains($got[0]['where'], 'Run by residents'), 'somebody at level 1 is offered it, and told who runs it', $got);
$db->exec("UPDATE `v4_resident_gangs` SET `charter` = 'choir' WHERE `charter` <> 'lamps' LIMIT 1");
check(!array_filter(kin_gangs(9, 50), fn (array $g): bool => $g['id'] === $one("SELECT `gang` FROM `v4_resident_gangs` WHERE `charter` = 'choir'")), 'nobody is sent to one that wants a good turn first');
$made = [];
foreach ([0, 0, 0, 30] as $n => $want) {
    $made[$n] = $db->insert('gangs', ['gangNAME' => "Players {$n}", 'gangPREF' => "P{$n}", 'gangDESC' => 'x', 'gangRESPECT' => 100, 'gangPRESIDENT' => 3, 'gangVICEPRES' => 3, 'gangCAPACITY' => 5, 'gangAMENT' => '']);
    $db->insert('v4_gang', ['gang' => $made[$n], 'week' => turf_week(), 'open' => 1, 'pitch' => 'Come in.', 'want_level' => $want]);
}
$ids = fn (int $level): array => array_column(kin_gangs(3, $level), 'id');
$sit = function (int $gang) use ($db): void {
    $db->exec('UPDATE `users` SET `gang` = ?, `laston` = ? WHERE `userid` = 3', [$gang, time()]);
};
$sit($made[3]);
check(!in_array($made[3], $ids(1), true) && $ids(1)[0] === $lamps && $ids(30)[0] === $made[3], 'a players\' gang that wants level 30 is not offered to somebody at level 1, and comes first for somebody who will do');
$folk = array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 AND `userid` NOT IN (SELECT `gangPRESIDENT` FROM `gangs`) LIMIT 2'), 'userid');
$sit($made[0]);
foreach ([1, 2] as $k) {                                 // stand-ins for two more players
    $db->exec('UPDATE `users` SET `gang` = ?, `laston` = ? WHERE `userid` = ?', [$made[$k], time(), [1, 4][$k - 1]]);
}
sort($made);
$three = $ids(1);
sort($three);
check($three === array_slice($made, 0, 3), 'three players\' gangs with room leave the residents\' out', $three);
$db->exec('DELETE FROM `gangs` WHERE `gangNAME` LIKE \'Players %\'');
$db->exec('UPDATE `users` SET `gang` = 0 WHERE `user_level` <> 0');

// the day in one line
$db->exec('DELETE FROM `v4_resident_book`');
resident_book('arrived', 90000);
check(resident_today_line() === '', 'nothing done yet is nothing said, and what they arrived with is not earned');
$db->insert('v4_resident_book', ['day' => date('Y-m-d', time() - 86400), 'kind' => 'wages', 'n' => 500, 'money' => 777777]);
resident_book('wages', 1200);
check(str_contains(resident_today_line(), '1 shift worked for $1,200.') && !str_contains(resident_today_line(), '777'), 'one shift is one shift, and yesterday is over', resident_today_line());
resident_book('wages', 800);
resident_book('bought', 300, 2);
resident_book('listed', 0, 4);
resident_book('stall', 0, 3);
resident_book('fights');
resident_book('jailed');
$line = strip_tags(resident_today_line());
check($line === 'Residents today, all over: 2 shifts worked for $2,000, 2 things bought from players, 7 things put up for sale, 1 fight.', 'and four things at the most', $line);

// a word about you
$who = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid` LIMIT 6'), 'userid'));
$clean = function () use ($db): void {
    foreach (['events', 'v4_resident_bonds', 'v3_perk_uses'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    $db->exec("UPDATE `v4_residents` SET `temper` = 'hot', `starts` = ?", [(int)date('G')]);
    $db->exec('UPDATE `users` SET `level` = 20, `signedup` = ?, `new_events` = 0, `laston` = 0 WHERE `userid` IN (2, 3)', [time() - 90 * 86400]);
};
$beat = function (int $id, int $by, string $what = 'mugged you and stole $5.') use ($user): void {
    event_add($id, "<a href='viewuser.php?u={$by}'>" . $user($by)['username'] . "</a> {$what}");
};
$turn = function (int $id): void {                      // as the city's round does it
    try {
        resident_quietly(fn () => resident_turn($id));
    } catch (Throwable $e) {
        echo '      ', $e->getMessage(), "\n";
    }
};
$sore = function (int $id, int $by) use ($db, $beat, $turn, $one): void {            // a hot temper keeps 95 grudges in 100: go on until this one does
    for ($i = 0; $i < 20 && $one('SELECT `revenge` FROM `v4_resident_bonds` WHERE `resident` = ? AND `userid` = ?', [$id, $by]) === 0; $i++) {
        $beat($id, $by);
        $turn($id);
    }
};
$clean();
$sore($who[0], 2);
$sore($who[1], 2);
$said = $bodies(2);
check(count($said) === 1 && str_contains($said[0], "viewuser.php?u={$who[0]}'") && str_contains($said[0], '(resident)') && str_contains($said[0], 'Keep an eye on the door'), 'two residents beaten in a day are one line, with the name marked', $said);
check((int)$user(2)['new_events'] === 1, 'counted once');
$db->exec("UPDATE `v3_perk_uses` SET `day` = '2020-01-01'");
$sore($who[2], 2);
check(count($bodies(2)) === 2, 'the next day there may be another');
$clean();
$db->exec("UPDATE `v4_residents` SET `temper` = 'kind'");
$beat($who[0], 2, 'attacked you and lost.');
$turn($who[0]);
check($bodies(2) === [], 'nothing is said of somebody who has no plans');
$clean();
$db->exec('UPDATE `users` SET `signedup` = ?, `level` = 6 WHERE `userid` = 2', [time() - 86400]);
$sore($who[0], 2);
check(str_contains($bodies(2)[0] ?? '', 'no resident will start on you for another 4 days.') || str_contains($bodies(2)[0] ?? '', 'another 3 days and 23 hours'), 'a newcomer is told for how long nobody will come', $bodies(2));
check(!str_contains($bodies(2)[0] ?? '', 'on the door'), 'and not to watch the door');
check(resident_covered(['signedup' => time() - 90 * 86400, 'level' => 4]) !== '' && resident_covered(['signedup' => time() - 90 * 86400, 'level' => 5]) === '' && resident_covered(['signedup' => time() - 5 * 86400 - 1, 'level' => 50]) === ''
    && resident_covered(['signedup' => time() - 5 * 86400 + 60, 'level' => 50]) !== '' && resident_fair_bounds()[1] === time() - 5 * 86400, 'the sentence and the rule are the same rule');
$panel = fn (): string => resident_panel($user($who[0]) + ['cityname' => 'x'], $user(2));
$GLOBALS['ir'] = $user(2);
$GLOBALS['userid'] = 2;
$new = $panel();
$db->exec('UPDATE `users` SET `signedup` = ? WHERE `userid` = 2', [time() - 90 * 86400]);
check(!str_contains($new, 'Keep an eye on the door') && str_contains($panel(), 'Keep an eye on the door'), 'nor does the profile say it until it is so');

// a turn that is undone
$clean();
$GLOBALS['mcc_resident_does'] = ['boom' => ['odds' => 1000000, 'do' => function (): bool {
    throw new RuntimeException('A turn that goes wrong, on purpose');
}, 'words' => 'x']] + $GLOBALS['mcc_resident_does'];
$db->exec('UPDATE `users` SET `hospital` = 0, `jail` = 0 WHERE `userid` = ?', [$who[3]]);
$db->exec('DELETE FROM `v3_travel` WHERE `userid` = ?', [$who[3]]);
$beat($who[3], 2);
$turn($who[3]);
check($bodies(2) === [] && $one("SELECT COUNT(*) FROM `v3_perk_uses` WHERE `perk` = 'resident_word'") === 0 && count($bodies($who[3])) === 1 && resident_bond_of($who[3], 2)['note'] === '', 'a turn that is undone has said nothing, used nothing and forgotten nothing', [$bodies(2), $bodies($who[3])]);
unset($GLOBALS['mcc_resident_does']['boom']);
resident_word($who[3], 2, 'sore');
$turn($who[4]);
check($bodies(2) === [], 'and what it meant to say is not said by the next one');

// a good word
$clean();
resident_bond($who[0], 2, 3, 'gift');
$beat($who[0], 2, 'signed for you.');
$turn($who[0]);
$said = $bodies(2);
check(count($said) === 1 && str_contains($said[0], "u={$who[0]}'") && !str_contains($said[0], 'door'), 'somebody whose opinion goes past 3 is heard to say so', $said);
$db->exec("DELETE FROM `v3_perk_uses`");
$beat($who[0], 2, 'signed for you.');
$turn($who[0]);
check(count($bodies(2)) === 1, 'once: thinking even better of you is not news');
$job = function (int $was) use ($db, $who, $clean): int|string {
    $clean();
    $db->exec('DELETE FROM `v4_resident_jobs`');
    resident_bond($who[0], 2, $was, 'job');
    $db->insert('v4_resident_jobs', ['userid' => 2, 'day' => date('Y-m-d'), 'resident' => $who[0], 'kind' => 'carry', 'ref' => (int)$db->value('SELECT `location` FROM `users` WHERE `userid` = 2'), 'qty' => 1, 'pay' => 500, 'state' => 'open', 'taken' => time() - 60, 'ends' => time() + 600]);
    return resident_job_done(2);
};
check($job(3) === 500 && count($bodies(2)) === 1 && $job(0) === 500 && $bodies(2) === [], 'the same after a job, when it is the job that did it');
check(is_string(resident_job_done(2)) && $bodies(2) === [], 'and nothing for a job that is not on');
$clean();
$db->transaction(fn () => check(!resident_word_out($who[0], $who[1], 'sore') && !resident_word_out($who[0], 99999999, 'sore'), 'residents, and players who are gone, are told nothing'));

// players' money
$db->exec('DELETE FROM `v3_ledger`');
$put = fn (int $id, int $n, string $page, int $ago = 0) => $db->insert('v3_ledger', ['userid' => $id, 'wallet' => 'money', 'delta' => $n, 'at' => strtotime('today 12:00') - $ago * 86400, 'page' => $page, 'note' => '']);
$put($who[0], -1000, 'residents', 1);                    // a resident buys from a player
$put(2, 1000, 'residents', 1);
$put($who[1], 5000, 'residents', 1);                     // and another is paid a wage
$put(2, 400, 'docrime.php', 1);
$put(3, -200, 'itembuy.php', 1);
$put(99999999, 60, 'docrime.php', 1);                    // somebody who has been deleted since
$db->exec("DELETE FROM `settings` WHERE `conf_name` LIKE 'engine_money%'");
$db->insert('settings', ['conf_name' => 'engine_money_days', 'conf_value' => json_encode([date('Y-m-d', time() - 86400) => ['made' => 9999999, 'spent' => 1]]), 'data_type' => 'string']);
unset($set['engine_money_days'], $set['engine_money_players'], $set['engine_money_facts']);
$noon = strtotime('today 12:00');
$y = date('Y-m-d', strtotime('yesterday'));
$days = city_money(14, $noon);
check($days[$y] === ['made' => 1460, 'spent' => 200], 'a thousand from a resident is a thousand made, their wages are nowhere, and somebody since deleted still counts', $days[$y]);
check($one("SELECT COUNT(*) FROM `settings` WHERE `conf_name` = 'engine_money_days'") === 0 && city_money(14, $noon)[$y] === $days[$y], 'the old sums are gone and the new ones kept');

$db->exec('DELETE FROM `v4_resident_book`');
$db->exec('DELETE FROM `v4_resident_sales`');
foreach (['bought' => 100, 'jobs' => 46, 'wages' => 99999] as $kind => $sum) {
    $db->insert('v4_resident_book', ['day' => $y, 'kind' => $kind, 'n' => 1, 'money' => $sum]);
}
$db->exec('UPDATE `users` SET `laston` = 0');
foreach ([[1, 1.0], [2, 3.0], [3, 9.0]] as [$id, $worth]) {
    $db->exec('UPDATE `users` SET `level` = 20, `laston` = ?, `money` = ?, `bankmoney` = -1, `cybermoney` = -1 WHERE `userid` = ?', [time(), (int)round(ordinary_day(20) * $worth), $id]);
}
$db->insert('v4_resident_sales', ['userid' => 2, 'day' => $y, 'spent' => (int)(resident_cap(20) * 0.95)]);
$db->insert('v4_resident_sales', ['userid' => 3, 'day' => $y, 'spent' => intdiv(resident_cap(20), 2)]);
$f = city_money_facts($noon);
check([$f['made'], $f['spent'], $f['paid'], $f['median'], $f['seen'], $f['full'], $f['sold']] === [1460, 200, 146, 3.0, 3, 1, 2] && city_money_share($f) === 10.0, 'four figures: made and spent, a tenth of it from residents, three days\' work put by, one sold out of two', $f);
check(str_contains(city_money_panel(), '7.30 to 1') && str_contains(city_money_panel(), '10%') && !str_contains(city_money_panel(), 'Too much'), 'and words for them', strip_tags(city_money_panel()));
$db->exec('UPDATE `v4_resident_book` SET `money` = 900');
check(city_money_facts($noon) == $f, 'worked out once a day');
unset($set['engine_money_facts']);
check(str_contains(city_money_panel(), 'Too much'), 'over fifteen in a hundred is pointed out');
$db->exec('DELETE FROM `v3_ledger`');
$db->exec('DELETE FROM `v4_resident_book`');
$db->exec('UPDATE `users` SET `laston` = 0');
unset($set['engine_money_facts'], $set['engine_money_players']);
check(str_contains(city_money_panel(), 'No day yet') && str_contains(city_money_panel(), 'Nobody'), 'a new game has nothing to say and nothing breaks', strip_tags(city_money_panel()));
echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
