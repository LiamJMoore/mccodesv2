<?php
/**
 * LMCodes: the Kingmakers' rules, below the page. tests/v4/kingmaker.py runs this against a fresh game:  php tests/v4/kingmaker_engine.php
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$MCC_BOOT = 'public';
require 'engine/boot.php';
while (ob_get_level()) {
    ob_end_clean();
}
$failed = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $failed;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : "\n      " . substr((string)json_encode($detail, JSON_PARTIAL_OUTPUT_ON_ERROR), 0, 500)) . "\n";
    $failed += $ok ? 0 : 1;
}
$one = fn (string $sql, array $p = []): int => (int)$db->value($sql, $p, 0);
$user = fn (int $id): array => $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$id]);
$acts = fn (int $who): array => $db->all('SELECT * FROM `v4_king_acts` WHERE `resident` = ? ORDER BY `id`', [$who]);
$said = fn (int $id): string => (string)$db->value('SELECT `evTEXT` FROM `events` WHERE `evUSER` = ? ORDER BY `evID` DESC LIMIT 1', [$id], '');
/** The night passes: what was said is a day older, and lands. */
$night = function () use ($db): int {
    foreach ($db->all('SELECT `id` FROM `v4_king_acts` ORDER BY `id`') as $a) {
        $db->exec('UPDATE `v4_king_acts` SET `day` = `day` - INTERVAL 1 DAY, `lands` = `lands` - 86400, `at` = `at` - 86400 WHERE `id` = ?', [(int)$a['id']]);
    }
    $db->exec('DELETE FROM `v4_king_heard`');
    $db->exec('UPDATE `v4_king_patrons` SET `since` = `since` - 86400 WHERE `since` > 0');
    return king_land();
};
$blank = function () use ($db): void {
    foreach (['v4_king_patrons', 'v4_king_acts', 'v4_king_heard', 'v4_king_owed', 'v4_king_past', 'v4_resident_news', 'v4_resident_bonds', 'v4_resident_sway', 'v4_power_log', 'events', 'v4_marks'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    $db->exec('INSERT INTO `v4_resident_sway` (`userid`, `clout`, `peak`) SELECT `userid`, 40, 40 FROM `v4_residents`');
    $db->exec('UPDATE `users` SET `level` = 5, `signedup` = ?, `laston` = ?, `maxenergy` = 50, `energy` = 50, `jail` = 0, `hospital` = 0, `lastip` = \'127.0.0.1\', `lastip_login` = \'127.0.0.1\' WHERE `userid` IN (2, 3, 4)', [time() - 30 * 86400, time()]);
};
$db->exec("UPDATE `settings` SET `conf_value` = '30' WHERE `conf_name` = 'resident_target'");
resident_move_in(30);
$db->exec("UPDATE `v4_residents` SET `home` = 1, `temper` = 'kind'");
$ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
[$a, $b, $c, $d, $f] = $ids;
$db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` = ?', [$b, $a]);
$blank();

echo "Who may\n";
check(king_shut(['level' => 2, 'signedup' => 1]) !== '' && king_shut(['level' => 3, 'signedup' => time()]) !== '' && king_shut(['level' => 3, 'signedup' => 1]) === '', 'level three and two days, and nothing about money');
check(king_back($user(2), $a) === null && king_of(2)['climber'] === $a, 'a player stands behind a resident');
check(king_back($user(2), $a) !== null && king_back($user(2), $b) !== null && king_back($user(2), 2) !== null, 'one at a time, not somebody else the same day, and never a player');

echo "What is done lands later\n";
$money = $user(2);
check(king_act($user(2), 'endorse', $a) === null && king_act($user(2), 'favour', $c) === null, 'two things in a day');
$row = $acts($a)[0];
check((int)$row['state'] === 0 && $row['lands'] - $row['at'] >= 8 * 3600 && $row['lands'] - $row['at'] <= 20 * 3600 && king_land() === 0 && king_owed(2, $c) === 0, 'nothing has happened yet', $row);
check(king_act($user(2), 'endorse', $d) !== null, 'and not a third');
$was = sway_of($a);
check($night() === 2 && king_land() === 0, 'by the next day both have landed, once');
$row = $acts($a)[0];
check((int)$row['state'] === 1 && (int)$row['moved'] === MCC_KING_PUSH['endorse'] && sway_of($a) === $was + 3, 'the city thinks more of them', [$row, $was, sway_of($a)]);
check(king_owed(2, $c) === 1 && king_of(2)['done'] === 1 && (int)$user(2)['energy'] === 45, 'one favour owed, one thing done for the climber, and a tenth of the energy gone', [king_of(2), $user(2)['energy']]);
check((int)$user(2)['money'] === (int)$money['money'] && (int)$user(2)['crystals'] === (int)$money['crystals'] && (float)$user(2)['exp'] === (float)$money['exp'], 'no money, no gold, no EXP');
check($one("SELECT COUNT(*) FROM `events` WHERE `evUSER` = 2") === 2 && $one("SELECT COUNT(*) FROM `v4_resident_news` WHERE `kind` = 'king' AND `a` = ?", [$a]) === 1, 'the player hears of it, and so does their story book');

echo "The city hears it once a day\n";
$blank();
$was = sway_of($d);
foreach ([2, 3, 4] as $p) {
    king_act($user($p), 'endorse', $d);
}
$night();
$one_push = sway_of($d) - $was;
$rows = $acts($d);
check(count($rows) === 3 && array_sum(array_column($rows, 'moved')) === MCC_KING_PUSH['endorse'] && $one_push === 3, 'three people say it and it counts as one', [array_column($rows, 'moved'), $one_push]);
check(array_map('intval', array_column($rows, 'moved')) === [3, 0, 0], 'and it is whoever said it first, not whoever lands first', array_column($rows, 'moved'));
check(str_contains(implode(' ', array_column($db->all('SELECT `evTEXT` FROM `events`'), 'evTEXT')), 'moved nothing'), 'and those it did not count for are told so');

echo "One person with two accounts\n";
$blank();
$db->exec("UPDATE `users` SET `lastip` = '198.51.100.7' WHERE `userid` IN (2, 3)");
king_act($user(2), 'endorse', $a);
check(king_act($user(3), 'endorse', $a) !== null && king_act($user(3), 'endorse', $b) === null && king_act($user(3), 'endorse', $c) !== null && king_act($user(2), 'endorse', $c) !== null, 'have two things to say between them, and one about each');
check(king_act($user(4), 'endorse', $c) === null, 'and somebody else has two of their own');
check(king_back($user(2), $f) === null && king_back($user(3), $f) !== null && king_back($user(4), $f) === null, 'and cannot both stand behind the same resident');
$blank();
$db->exec("INSERT INTO `v4_marks` (`mark`, `userid`, `first_at`, `last_at`) VALUES ('aa', 2, ?, ?), ('aa', 4, ?, ?)", array_fill(0, 4, time()));
king_act($user(2), 'endorse', $a);
king_act($user(4), 'endorse', $b);
check(king_act($user(2), 'endorse', $c) !== null && king_act($user(4), 'endorse', $d) !== null, 'one device counts the same');

$blank();
$db->exec("UPDATE `users` SET `lastip` = '198.51.100.9', `lastip_login` = '198.51.100.9', `lastip_signup` = '198.51.100.9' WHERE `userid` IN (2, 3)");
$db->exec("UPDATE `users` SET `lastip` = '198.51.100.9', `lastip_login` = '198.51.100.9' WHERE `userid` = 4 OR `userid` IN (" . implode(', ', array_slice($ids, 5, 14)) . ')');
accounts_homes_fill();
$db->exec("UPDATE `users` SET `level` = GREATEST(`level`, 5), `laston` = UNIX_TIMESTAMP() WHERE `lasthome` = '198.51.100.9'");
$kin = [accounts_kin(2, [3, 4]), accounts_kin(4, [2, 3])];
check($kin === [[3], []], 'an address full of people hides nobody who signed up there too, and accuses nobody else', $kin);
$db->exec('UPDATE `users` SET `signedup` = `signedup` - 9 * 86400 WHERE `userid` = 3');
check(accounts_kin(2, [3, 4]) === [], 'nor somebody who signed up there another week');
$db->exec("UPDATE `users` SET `lastip` = '127.0.0.1', `lastip_login` = '127.0.0.1', `lastip_signup` = '127.0.0.1'");
$db->exec("UPDATE `users` SET `lastip` = '198.51.100.9' WHERE `userid` IN (2, 3)");
accounts_homes_fill();
$few = accounts_kin(2, [3, 4]);
$db->exec('INSERT INTO `v4_household_members` (`house`, `userid`) VALUES (77, 2), (77, 3)');
check($few === [3] && accounts_kin(2, [3, 4]) === [] && accounts_kin(2, [2]) === [] && array_keys(accounts_shared([2, 3])) === [], 'two at one address are one, unless staff know the household', $few);
$db->exec('DELETE FROM `v4_household_members`');

echo "Against somebody\n";
$blank();
king_back($user(2), $a);
$energy = (int)$user(2)['energy'];
check(king_act($user(2), 'quiet', $b) !== null && king_act($user(2), 'leak', $b) !== null && $one('SELECT COUNT(*) FROM `v4_king_acts`') === 0, 'not without a favour owed, and not without something true');
king_owe(2, $a, 2);
check(king_act($user(2), 'quiet', $a) !== null && king_owed(2, $a) === 2, 'not against your own, and asking has cost nothing');
check(king_act($user(2), 'quiet', $b) === null && king_owed(2, $a) === 1 && king_of(2)['called'] === 1, 'a quiet word costs a favour');
resident_news('jail', $c, 'is in a cell for 30 minutes', 1, 2);
resident_news('want', $c, 'has a shop of their own', 1, 2);
$tale = king_stories($c);
check(count($tale) === 1 && str_contains($tale[0]['text'], 'in a cell'), 'only what they would rather forget is a story', $tale);
check(king_act($user(2), 'leak', $c, 999999) !== null && king_act($user(2), 'leak', $d, $tale[0]['id']) !== null && king_act($user(2), 'leak', $c, $tale[0]['id']) === null, 'a story is about the one it is about');
check(king_stories($c) === [] && king_act($user(3), 'leak', $c, $tale[0]['id']) !== null, 'and is told once');
check(king_act($user(4), 'endorse', $f) === null, 'somebody else speaks');
$db->exec("UPDATE `v4_king_acts` SET `traced` = (`kind` = 'leak')");
$db->exec('UPDATE `v4_king_patrons` SET `word` = 5 WHERE `userid` = 2');
$was = [sway_of($b), sway_of($c)];
$night();
check(sway_of($b) === $was[0] - 2 && sway_of($c) === $was[1] - 3, 'the rival is thought less of', [$was, sway_of($b)]);
check((int)$acts($c)[0]['moved'] === MCC_KING_PUSH['leak'] && king_of(2)['word'] === 3 && resident_bond_of($c, 2)['standing'] < 0 && resident_bond_of($b, 2)['standing'] == 0, 'found out, it costs, and they hold it against you; the other one does not know', king_of(2));
check(king_of(2)['done'] === 1, 'a quiet word was something done for the climber');

resident_news('jail', $f, 'is in a cell for 9 minutes', 1, 2);
resident_news('jail', $f, 'is in a cell for 19 minutes', 1, 2);
$tale = array_column(king_stories($f), 'id');
king_act($user(3), 'leak', $f, $tale[0]);
king_act($user(4), 'leak', $f, $tale[1]);
$night();
check(array_column(king_stories($f), 'id') === [$tale[1]], 'a story the city did not hear can be told another day', [$tale, king_stories($f)]);
king_owe(2, $a);
king_act($user(2), 'quiet', $d);
$db->exec('UPDATE `v4_king_patrons` SET `since` = 1 WHERE `userid` = 2');
king_back($user(2), $c) === null || resident_bond($c, 2, 9, 'spoken');
king_back($user(2), $c);
$db->exec('UPDATE `v4_king_acts` SET `lands` = 1, `at` = `at` - 50 WHERE `state` = 0');
king_land();
check(king_of(2)['climber'] === $c && king_of(2)['done'] === 0, 'what was done for the last climber is not done for this one', king_of(2));
$db->exec('UPDATE `v4_king_patrons` SET `climber` = ?, `done` = 1 WHERE `userid` = 2', [$a]);

$db->exec('DELETE FROM `v4_king_acts`');
$db->exec('DELETE FROM `v4_king_owed`');
king_owe(4, $f, 2);
$db->insert('v4_king_acts', ['userid' => 4, 'resident' => $f, 'kind' => 'favour', 'day' => date('Y-m-d', time() - 86400), 'at' => time(), 'lands' => time() + 9999, 'push' => 2]);
check(king_act($user(4), 'favour', $f) !== null, 'what is on its way counts towards the three');
$db->exec('DELETE FROM `v4_king_acts`');

echo "What is owed\n";
$db->exec("DELETE FROM `v4_king_owed`");
$db->exec('UPDATE `v4_king_patrons` SET `called` = 0 WHERE `userid` = 2');
check(!king_call($user(2), 'desk', $c)['ok'], 'nothing owed, nothing given');
king_owe(2, $c, 9);
check(king_owed(2, $c) === 3 && king_act($user(2), 'favour', $c) !== null && (int)$user(2)['energy'] === $energy, 'three at the most, and no errand after that');
check(!king_call($user(2), 'desk', $c)['ok'] && king_owed(2, $c) === 3, 'a word at the desk is not spent on somebody nobody is looking for');
heat_change(2, fn (array $r): array => ['points' => 40]);
heat_forget(2);
$got = king_call($user(2), 'desk', $c);
heat_forget(2);
check($got['ok'] && king_owed(2, $c) === 2 && (float)$db->value('SELECT `points` FROM `v4_heat` WHERE `userid` = 2') <= 3001, 'it takes ten points off', $got);
$db->exec('UPDATE `v4_king_patrons` SET `desk_at` = 0 WHERE `userid` = 2');
heat_change(2, fn (array $r): array => ['points' => 4]);
king_owe(2, $c);
$got = king_call($user(2), 'desk', $c);
check($got['ok'] && str_contains($got['text'], '4 points cooler'), 'or as many as there were', $got);
check(!king_call($user(2), 'desk', $c)['ok'] && king_owed(2, $c) === 2, 'once a week');
king_act($user(4), 'endorse', $d);
$early = $db->insert('v4_king_acts', ['userid' => 3, 'resident' => $a, 'kind' => 'leak', 'day' => date('Y-m-d', time() - 2 * 86400), 'at' => time(), 'lands' => time() + 9999, 'push' => -3]);
$got = king_call($user(2), 'ear', $c);
check(!$got['ok'] && str_contains($got['text'], 'too soon'), 'what is still going round is not denied, and costs nothing', $got);
$db->exec('DELETE FROM `v4_king_acts` WHERE `id` = ?', [$early]);
$db->insert('v4_king_acts', ['userid' => 4, 'resident' => $a, 'kind' => 'leak', 'day' => date('Y-m-d', time() - 86400), 'at' => time() - 86400, 'lands' => time() - 100, 'state' => 1, 'push' => -3, 'moved' => -3]);
$got = king_call($user(2), 'ear', $c);
check($got['ok'] && str_contains($got['text'], 'player3'), 'they find out who talks against your climber', $got);
king_owe(2, $a);
check(!king_call($user(2), 'point', $a, $d)['ok'] && king_owed(2, $a) === 1, 'only the power behind somebody points them at anybody');

echo "A seat\n";
$db->exec("INSERT INTO `gangs` (`gangNAME`, `gangDESC`, `gangPREF`, `gangSUFF`, `gangMONEY`, `gangCRYSTALS`, `gangRESPECT`, `gangPRESIDENT`, `gangVICEPRES`, `gangCAPACITY`, `gangCRIME`, `gangCHOURS`, `gangAMENT`) VALUES ('The Lamps (residents)', '', '', '', 0, 0, 100, ?, ?, 15, 0, 0, '')", [$a, $a]);
check((king_seats([$a, $b])[$a]['kind'] ?? '') === 'gang' && !isset(king_seats([$a, $b])[$b]), 'whoever runs a gang has a seat');
$db->exec("INSERT INTO `v4_hall_terms` (`city`, `week`, `userid`, `policy`) VALUES (1, ?, ?, 'blind') ON DUPLICATE KEY UPDATE `userid` = VALUES(`userid`), `ousted` = 0", [turf_week(), $a]);
check(king_seats([$a])[$a]['kind'] === 'don', 'a city comes before a gang');
$db->exec('DELETE FROM `v4_hall_terms`');
$look = function (int $roll = 100) use ($db): int {
    $db->exec('UPDATE `v4_king_patrons` SET `looked` = 0');
    return king_look(null, $roll);
};
$db->exec("DELETE FROM `v4_king_owed`");
$db->exec('UPDATE `v4_king_patrons` SET `done` = 2, `word` = 0, `since` = ? WHERE `userid` = 2', [time() - 5 * 86400]);
$look();
check(king_of(2)['seat'] !== '' && king_of(2)['word'] === 0 && king_owed(2, $a) === 0, 'somebody who had done next to nothing has not carried anybody', king_of(2));
check(str_contains($said(2), 'not done enough'), 'and is told so', $said(2));
$db->exec("UPDATE `v4_king_patrons` SET `done` = 7, `seat` = '' WHERE `userid` = 2");
$look();
check(king_of(2)['word'] === 10 && king_owed(2, $a) === 1 && king_behind(king_of(2)) && str_contains($said(2), 'has not forgotten'), 'somebody who had is the power behind them, and is owed', [king_of(2), $said(2)]);
$look();
check(king_of(2)['word'] === 10, 'and looking again changes nothing');
check(king_call($user(2), 'point', $a, $d)['ok'] && $one('SELECT `rival` FROM `v4_residents` WHERE `userid` = ?', [$a]) === $d, 'they can be pointed at somebody');
king_owe(2, $a);
check(!king_call($user(2), 'point', $a, $c)['ok'] && king_owed(2, $a) === 1, 'once a week');
$db->exec('UPDATE `v4_king_patrons` SET `seat_at` = ? WHERE `userid` = 2', [time() - 8 * 86400]);
$look();
check(king_of(2)['word'] === 12 && king_owed(2, $a) === 2, 'a week in it is worth a little more');
$db->exec("UPDATE `gangs` SET `gangPRESIDENT` = 0 WHERE `gangNAME` LIKE 'The Lamps%'");
$look();
check(king_of(2)['word'] === 9 && king_of(2)['seat'] === '' && king_of(2)['climber'] === $a, 'when they lose it that is remembered too');
$db->exec("UPDATE `gangs` SET `gangPRESIDENT` = ? WHERE `gangNAME` LIKE 'The Lamps%'", [$a]);
$look();
check(king_of(2)['word'] === 9 && $one("SELECT COUNT(*) FROM `v4_king_past` WHERE `userid` = 2 AND `how` = 'rose'") === 2 && !str_contains($said(2), 'owe you'), 'up and down and up again is one rise in a month, and nobody says it is owed for', $said(2));
$was = king_of(2);
$db->exec("UPDATE `v4_king_patrons` SET `seat` = 'don:1' WHERE `userid` = 2");
$owed = king_owed(2, $a);
$look();
check(king_of(2)['word'] === $was['word'] - 3 && king_owed(2, $a) === $owed && king_of(2)['seat'] === $was['seat'] && str_contains($said(2), 'come down in the world'), 'from a city to a gang is a fall, and not a rise', [king_of(2), $said(2)]);

echo "Being forgotten\n";
$k = ['called' => 0, 'done' => 7] + king_of(2);
check(king_risk('sly', $k, 0) > king_risk('kind', $k, 0) && king_risk('sly', $k, 5) < king_risk('sly', $k, 0) && king_risk('sly', ['called' => 2] + $k, 0) > king_risk('sly', $k, 0) && king_risk('sly', ['called' => 99] + $k, -10) === 70 && king_risk('kind', $k, 10) === 3, 'it goes by temper, by treatment and by how much was asked, and is never certain');
$db->exec("UPDATE `v4_king_patrons` SET `seat` = '' WHERE `userid` = 2");
$look(1);
check(king_of(2)['climber'] === 0 && king_owed(2, $a) === 0 && $one("SELECT COUNT(*) FROM `v4_king_past` WHERE `userid` = 2 AND `how` = 'forgot'") === 1 && str_contains($said(2), 'forgotten who carried them'), 'they got there and have forgotten', [king_of(2), $said(2)]);
$db->exec('DELETE FROM `v4_king_acts`');
check(king_act($user(3), 'leak', $a, 0) !== null && king_act($user(2), 'leak', $a, 0) === null, 'and whoever carried them, and nobody else, has something to tell');
$db->exec('DELETE FROM `v4_king_acts`');
check(king_act($user(2), 'leak', $a, 0) !== null, 'once');
king_act($user(2), 'endorse', $d);
$db->exec('DELETE FROM `v4_king_acts`');
$db->exec('UPDATE `v4_king_patrons` SET `grudge` = ? WHERE `userid` = 2', [$a]);
$db->insert('v4_king_acts', ['userid' => 4, 'resident' => $a, 'kind' => 'quiet', 'day' => date('Y-m-d'), 'at' => time(), 'lands' => time() + 9999, 'push' => -2]);
king_act($user(2), 'leak', $a, 0);
$night();
check(king_grudge(king_of(2), $a), 'but if the city did not hear it they still have it', king_of(2));

echo "Selling somebody\n";
$blank();
$db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` = ?', [$b, $a]);
king_back($user(2), $a);
check(king_sell($user(2)) !== null && king_of(2)['climber'] === $a, 'not on the first day');
$db->exec('UPDATE `v4_king_patrons` SET `since` = ?, `done` = 5, `word` = 20 WHERE `userid` = 2', [time() - 4 * 86400]);
check(king_sell($user(2)) === null && king_of(2)['climber'] === 0 && king_of(2)['word'] === 12 && king_title(12, king_turned(king_of(2))) === 'Turncoat' && king_owed(2, $b) === 2, 'the rival owes for it, and everybody knows what you are', king_of(2));
check(king_act($user(2), 'endorse', $b) === 'You have done something about them today. Leave it a night.' && king_act($user(2), 'endorse', $a) !== null && king_act($user(2), 'endorse', $d) === null && king_act($user(2), 'endorse', $f) === null, 'nothing more about either of them today, and the two acts are still there');
check((int)resident_bond_of($a, 2)['standing'] === -8 && (int)resident_bond_of($a, 2)['revenge'] > time(), 'and the one you sold will be looking for you');
$night();
check((int)$acts($a)[0]['moved'] === -3 && (int)$acts($b)[0]['moved'] === 3, 'one goes down and the other up');
check(king_back($user(2), $a) !== null, 'they will not have you back');
king_back($user(2), $c);
$db->exec('UPDATE `v4_king_patrons` SET `since` = ?, `done` = 5 WHERE `userid` = 2', [time() - 4 * 86400]);
$db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` = ?', [$d, $c]);
check(king_sell($user(2)) !== null && king_of(2)['climber'] === $c, 'and nobody buys from you again for a fortnight');

$db->exec("UPDATE `users` SET `lastip` = '198.51.100.7' WHERE `userid` IN (2, 3)");
king_back($user(3), $d);
$db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` = ?', [$b, $d]);
$db->exec('UPDATE `v4_king_patrons` SET `since` = 1, `done` = 5 WHERE `userid` = 3');
check(king_sell($user(3)) !== null && king_of(3)['climber'] === $d, 'nor from your other account');

check($one("SELECT COUNT(*) FROM `v4_power_log` WHERE `kind` = 'sold' AND `who` = ? AND `other` = 2 AND `line` LIKE '%has been sold by player1%'", [$a]) === 1, 'and it is on the record of who has power', $db->all('SELECT * FROM `v4_power_log`'));

echo "What clout is good for\n";
$blank();
$db->exec('UPDATE `v4_resident_sway` SET `clout` = 0');
sway_give($c, 5);
sway_give($d, 9);
sway_give($f, 2);
check(king_first([$a, $f, $b, $c, $d]) === [$d, $c, $f, $a, $b], 'the most first, and the others as they were', king_first([$a, $f, $b, $c, $d]));
check(array_map('intval', array_column(king_climbers(1, 3), 'userid')) === [$d, $c, $f] && king_places([$c, $a, $d]) == [$c => [2, 3, 5], $d => [1, 3, 9]], 'the ladder and the places go by it', king_places([$c, $a, $d]));
$drive = array_map(fn (array $r): bool => resident_drive((int)$r['userid']) > 90, array_slice(king_climbers(1, 99), 3));
$sorted = $drive;
rsort($sorted);
check($drive === $sorted && count($drive) > 20, 'and after them come those who want it most, by the same sum as resident_drive()', $drive);
sway_give($f, -2);
king_act($user(2), 'quiet', $f) === null || $db->insert('v4_king_acts', ['userid' => 2, 'resident' => $f, 'kind' => 'quiet', 'day' => date('Y-m-d'), 'at' => time(), 'lands' => time() - 10, 'push' => -2]);
$night();
check((int)$acts($f)[array_key_last($acts($f))]['moved'] === 0 && (int)$acts($f)[array_key_last($acts($f))]['heard'] === 1 && str_contains($said(2), 'nothing to lose'), 'somebody with none has none to lose', [$acts($f), $said(2)]);
$db->exec("DELETE FROM `gangs` WHERE `gangNAME` LIKE '%(residents)'");
$db->exec('UPDATE `users` INNER JOIN `v4_residents` USING (`userid`) SET `users`.`gang` = 0, `users`.`level` = 10');
$city = $db->row('SELECT * FROM `cities` WHERE `cityid` = 1');
$drawn = array_map(fn (int $i): array => resident_gang_pool($city, 10, 3), range(1, 30));
check(resident_gang_pool($city, 10, 1, true) === [$d] && count(array_unique(array_merge(...$drawn))) > 10, 'clout has one place in a new gang, and chance has the rest', $drawn);
$db->exec('UPDATE `users` INNER JOIN `v4_residents` USING (`userid`) SET `users`.`gang` = 0, `users`.`level` = 10');
$db->exec('UPDATE `v4_resident_sway` SET `clout` = 0');
sway_give($c, 60);
$gang = $db->insert('gangs', ['gangNAME' => 'The Lamps (residents)', 'gangDESC' => '', 'gangPREF' => 'L', 'gangSUFF' => '', 'gangPRESIDENT' => $b, 'gangVICEPRES' => $b, 'gangCAPACITY' => 15, 'gangAMENT' => '']);
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` IN (?, ?, ?)', [$gang, $a, $b, $c]);
$db->insert('v4_resident_gangs', ['gang' => $gang, 'charter' => 'test', 'city' => 1, 'made' => 1, 'feud' => 1, 'size' => 3, 'due' => 1]);
resident_gang_fold($gang);
check($one('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$gang]) === $c, 'when a chair is free, clout gets it for somebody who is otherwise no better than the next', $db->row('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$gang]));
$weighs = fn (int $clout): int => resident_gang_weight($a, 10, $clout);
check($weighs(3 * 7) >= $weighs(0) + 10 && $weighs(1000) === $weighs(MCC_KING_EAR), 'a week of being spoken for is felt in a vote, and there is an end to it', array_map($weighs, [0, 21, 80, 1000]));
$db->exec('UPDATE `v4_resident_sway` SET `clout` = 0');
$ears = [king_ear($a)];
foreach ([40, 40, 500] as $n) {
    sway_give($a, $n);
    $ears[] = king_ear($a);
}
check($ears === [1.0, 1.5, 2.0, 2.0] || $ears == [1, 1.5, 2, 2], 'and hears of a company up to twice as soon', $ears);
$looks = function (int $clout) use ($db, $a, $one): float {          // the mean of many: the days between two looks are drawn, and the shortest is one
    $db->exec('UPDATE `v4_resident_sway` SET `clout` = ? WHERE `userid` = ?', [$clout, $a]);
    $days = [];
    for ($i = 0; $i < 120; $i++) {
        $db->exec('DELETE FROM `v4_resident_means`');
        resident_firm_think($a, false);
        $days[] = ($one('SELECT `next` FROM `v4_resident_means` WHERE `userid` = ?', [$a]) - time()) / 86400;
    }
    return array_sum($days) / count($days);
};
$without = $looks(0);
$with = $looks(MCC_KING_EAR);
check($with < $without * 0.8 && $with > 0, 'so somebody with clout looks round for one more often', [$without, $with]);
$db->exec('DELETE FROM `v4_resident_means`');
$db->exec('DELETE FROM `v4_resident_gangs`');

echo "Endorsed, and gone\n";
$blank();
king_act($user(3), 'endorse', $d);
$night();
king_act($user(3), 'endorse', $d);
$night();
$db->exec('UPDATE `gangs` SET `gangPRESIDENT` = ? WHERE `gangNAME` LIKE \'The Lamps%\'', [$d]);
king_look();
check(king_of(3)['word'] === 0, 'five days, and not before');
$db->exec('UPDATE `v4_king_acts` SET `lands` = `lands` - ?', [6 * 86400]);
king_look();
king_look();
check(king_of(3)['word'] === 3, 'you said so twice, and you were right once', king_of(3));
king_back($user(3), $f);
king_owe(3, $f);
king_act($user(3), 'endorse', $f);
$db->exec('DELETE FROM `gangs` WHERE `gangNAME` LIKE \'The Lamps%\'');
resident_depart($f);
$night();
$look();
check((int)$acts($f)[0]['state'] === 2 && king_of(3)['climber'] === 0 && king_owed(3, $f) === 0, 'whoever leaves the city takes nothing with them and leaves nothing owed', [$acts($f), king_of(3)]);
check($one("SELECT COUNT(*) FROM `events` WHERE `evUSER` = 3 AND `evTEXT` LIKE '%came to nothing%'") === 1, 'and the player hears that it came to nothing');
king_forget(3);
check($one('SELECT (SELECT COUNT(*) FROM `v4_king_patrons` WHERE `userid` = 3) + (SELECT COUNT(*) FROM `v4_king_acts` WHERE `userid` = 3)') === 0, 'and a deleted account is forgotten');
king_back($user(4), $c);
king_owe(4, $c);
king_forget($c);
check(king_of(4)['climber'] === 0 && king_owed(4, $c) === 0, 'and so is a resident whose account is deleted, by whoever was behind them');
king_tidy(time() + 90 * 86400);
check($one('SELECT COUNT(*) FROM `v4_king_acts` WHERE `state` > 0') === 0 && $one('SELECT COUNT(*) FROM `v4_king_heard`') === 0, 'what is old is cleared away');
echo "\n" . ($failed ? "{$failed} failed" : 'all good') . "\n";
exit($failed ? 1 : 0);
