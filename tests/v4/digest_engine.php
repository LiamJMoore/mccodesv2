<?php
/**
 * LMCodes: what the city did while a player was out, and feuds and retirements, below the pages. tests/v4/digest.py runs this against a fresh game:  php tests/v4/digest_engine.php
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
$one = fn (string $sql, array $p = []): int => (int)$db->value($sql, $p, 0);
$user = fn (int $id): array => $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$id]);
$row = fn (int $id): array => $db->row('SELECT * FROM `v4_residents` WHERE `userid` = ?', [$id]);
$now = time();
$db->exec('UPDATE `users` SET `laston` = 0');
$db->exec("UPDATE `settings` SET `conf_value` = '24' WHERE `conf_name` = 'resident_target'");
check(resident_move_in(24) === 24, 'two dozen move in');
$db->exec('UPDATE `v4_residents` SET `home` = 1, `starts` = ?, `rival` = 0', [(int)date('G')]);
$db->exec('UPDATE `users` SET `location` = 1, `level` = 10, `maxhp` = 550, `hp` = 550, `exp` = 0, `energy` = `maxenergy` WHERE `user_level` = 0');
$ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
$name = fn (int $id): string => (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$id]);
foreach ([1, 2] as $_) {
    foreach (require 'engine/schema/419-resident-ties.php' as $sql) {
        preg_match('/^(ALTER|CREATE)/', $sql) ? $db->change_table($sql) : $db->run($sql);
    }
}

// ---- feuds
$db->exec('DELETE FROM `v4_resident_news`');
$tie = fn (int $a, int $b): ?array => $db->row('SELECT * FROM `v4_resident_ties` WHERE `a` = ? AND `b` = ?', [min($a, $b), max($a, $b)]);
$beats = fn (int $w, int $l) => resident_ties_fought($w, $l, $name($l), 1);
$told = fn (): array => array_column($db->all("SELECT `text` FROM `v4_resident_news` WHERE `kind` = 'feud' ORDER BY `id`"), 'text');
[$a, $b, $c] = [$ids[0], $ids[1], $ids[2]];
$beats($b, $a);
check([(int)$row($a)['rival'], (int)$row($b)['rival']] === [$b, $a], 'somebody with nobody to dislike dislikes whoever they fight next');
$beats($a, $b);
$beats($c, $a);
check((int)$row($a)['rival'] === $b && (int)$row($c)['rival'] === $a, 'and keeps to that');
$beats($a, $b);
$beats($a, $b);
$beats($b, $a);
$beats($a, $b);
$beats($a, $b);
check($told() === [], 'seven fights are not a feud', $told());
$beats($b, $a);
check($tie($a, $b)['kind'] === 'feud' && $told() === ["and {$name($a)} have a feud on. 8 fights so far, and it stands at 3 to 5"], 'eight are, when both have won three', [$told(), $tie($a, $b)]);
for ($i = 0; $i < 3; $i++) {
    $beats($a, $b);
}
check(array_slice($told(), 1) === ["has beaten {$name($b)} for the third time running. It stands at 8 to 3"], 'three in a row is told once', $told());
$beats($a, $b);
check(($told()[2] ?? '') === "has settled things with {$name($b)}, by 9 fights to 3", 'and six ahead settles it', $told());
check($tie($a, $b) === null && (int)$row($a)['rival'] === 0 && (int)$row($b)['rival'] === 0 && (int)$row($c)['rival'] === $a, 'they are done with each other, and nobody else is');
for ($i = 0; $i < 12; $i++) {
    $beats($ids[3], $ids[4]);
}
check($tie($ids[3], $ids[4])['kind'] === '', 'always the same winner is no feud');
$db->exec('DELETE FROM `v4_resident_ties`');
for ($i = 1; $i <= MCC_TIES_FEUDS; $i++) {
    $db->insert('v4_resident_ties', ['a' => 900000 + $i, 'b' => 910000, 'kind' => 'feud', 'at' => $now - ($i > 1 ? 0 : 31 * 86400)]);
}
foreach ([1, 0, 1, 0, 1, 0, 1, 0, 1, 0] as $w) {
    $w ? $beats($a, $b) : $beats($b, $a);
}
check($tie($a, $b)['kind'] === '' && count($told()) === 3, 'there are only so many feuds in a city');
$db->insert('v4_resident_ties', ['a' => 1, 'b' => 900000, 'at' => $now - 15 * 86400]);
resident_ties_cool();
check($one('SELECT COUNT(*) FROM `v4_resident_ties`') === MCC_TIES_FEUDS, 'what nobody has kept up is forgotten');
$beats($a, $b);
check($tie($a, $b)['kind'] === 'feud', 'and makes room for another');

// a real fight, on the books and off them
$db->exec('DELETE FROM `v4_resident_ties`');
$db->exec('DELETE FROM `v4_resident_news`');
$ends = [];
for ($i = 0; $i < 12; $i++) {
    $db->exec('UPDATE `users` SET `hp` = 550, `hospital` = 0, `energy` = `maxenergy` WHERE `user_level` = 0');
    $ends[] = resident_as($user($a), fn () => resident_fight($a, $b, 'leave'));
}
$n = array_count_values($ends) + ['won' => 0, 'lost' => 0, 'drawn' => 0];
$t = $tie($a, $b) ?? ['won_a' => 0, 'won_b' => 0];
check($one("SELECT COUNT(*) FROM `v4_resident_news` WHERE `kind` = 'fight' AND `a` = ?", [$a]) === $n['won'] && $one("SELECT COUNT(*) FROM `v4_resident_news` WHERE `kind` = 'fight' AND `a` = ?", [$b]) === $n['lost'], 'each fight somebody won is in the book under who won it, and a draw is not', $n);
check($one("SELECT COUNT(*) FROM `v4_resident_news` WHERE `text` LIKE 'has settled%'") > 0 || [(int)$t['won_a'], (int)$t['won_b']] === [$n['won'], $n['lost']], 'and the score is kept', [$n, $t]);

// ---- hanging up the coat
$db->exec('DELETE FROM `v4_resident_ties`');
$db->exec('DELETE FROM `v4_resident_news`');
$old = fn (int $id, int $level, int $days): int => $db->exec('UPDATE `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` SET `u`.`level` = ?, `r`.`came` = ? WHERE `u`.`userid` = ?', [$level, $now - $days * 86400 - 60, $id]);
$old($a, 95, 10);
$old($b, 89, 119);
check(resident_retire() === 0, 'nobody new and nobody young retires');
$old($a, 95, 31);
$stay = function (string $what, string $table, array $new, string $undo) use ($db, $a, $row): void {
    $db->insert($table, $new);
    check(resident_retire() === 0 && (int)$row($a)['state'] === 1, "not {$what}");
    $db->exec($undo);
};
$stay('with a bid on a lot', 'v3_auctions', ['seller' => 2, 'item' => 1, 'qty' => 1, 'start_bid' => 1, 'bid' => 5, 'bidder' => $a, 'ends' => $now + 999, 'created' => $now], 'DELETE FROM `v3_auctions`');
$stay('with a player\'s bid on theirs', 'v3_auctions', ['seller' => $a, 'item' => 1, 'qty' => 1, 'start_bid' => 1, 'bid' => 5, 'bidder' => 2, 'ends' => $now + 999, 'created' => $now], 'DELETE FROM `v3_auctions`');
$stay('while a player has a job on for them', 'v4_resident_jobs', ['userid' => 2, 'day' => date('Y-m-d'), 'resident' => $a, 'kind' => 'fetch', 'ref' => 1, 'pay' => 1, 'taken' => $now, 'ends' => $now + 999], 'DELETE FROM `v4_resident_jobs`');
$stay('or one about them', 'v4_resident_jobs', ['userid' => 2, 'day' => date('Y-m-d'), 'resident' => $c, 'kind' => 'settle', 'ref' => $a, 'pay' => 1, 'taken' => $now, 'ends' => $now + 999], 'DELETE FROM `v4_resident_jobs`');
$stay('with a price on them', 'v3_bounties', ['target' => $a, 'placer' => 2, 'amount' => 5, 'placed' => $now, 'ends' => $now + 999], 'DELETE FROM `v3_bounties`');
$stay('in the middle of a feud', 'v4_resident_ties', ['a' => $a, 'b' => 900000, 'kind' => 'feud', 'at' => $now], 'DELETE FROM `v4_resident_ties`');
$stay('while they run a gang', 'gangs', ['gangNAME' => 'X (residents)', 'gangPREF' => 'X', 'gangDESC' => '', 'gangPRESIDENT' => $a, 'gangAMENT' => ''], 'DELETE FROM `gangs`');
$db->insert('v4_firms', ['id' => 900001, 'owner' => $a, 'npc' => 1, 'name' => 'X', 'kind' => 'garage', 'state' => 'open', 'st' => '{}']);
$stay('with a player at work for them, who has three days\' notice to come', 'v4_firm_staff', ['userid' => 2, 'firm' => 900001, 'post' => 'mechanic', 'wage' => 100, 'since' => $now], 'DELETE FROM `v4_firm_staff` WHERE `firm` = 900001');
$db->exec('DELETE FROM `v4_firms` WHERE `id` = 900001');
$db->exec('UPDATE `users` SET `jail` = 5 WHERE `userid` = ?', [$a]);
check(resident_retire() === 0, 'nor from jail');
$db->exec('UPDATE `users` SET `jail` = 0 WHERE `userid` = ?', [$a]);
$db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` = ?', [$a, $c]);
$old($b, 94, 200);
resident_bond($b, 2, 3, 'job');
check(resident_retire() === $a && (int)$row($a)['state'] === 2 && (int)$row($b)['state'] === 1, 'one retires, and rather somebody no player knows');
check($one('SELECT COUNT(*) FROM `v4_resident_news` WHERE `big` = 3 AND `a` = ?', [$a]) === 1 && $db->value('SELECT `text` FROM `v4_resident_news`') === 'has hung up their coat at level 95, 31 days after getting off the train, and will not be back', 'and it is a story', $db->all('SELECT * FROM `v4_resident_news`'));
check((int)$row($c)['rival'] === 0 && (int)$user($a)['location'] === 0, 'nobody is left with a rival who is gone');
$back = resident_arrive(23);
check($back > 0 && $back !== $a && (int)$row($a)['state'] === 2, 'somebody new has the room, and they stay gone', $back);
$db->exec('UPDATE `v4_residents` SET `state` = 2 WHERE `userid` = ?', [$a]);
check(str_contains(resident_panel($user($a), $user(2)), 'They hung up their coat on ' . date('j F Y')), 'their profile says when');
$db->insert('v4_resident_ties', ['a' => min($b, $c), 'b' => max($b, $c), 'kind' => 'feud', 'won_a' => 4, 'won_b' => 2, 'at' => $now]);
$db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` = ?', [$c, $b]);
check(str_contains(resident_panel($user($b), $user(2)), 'Feud with') && str_contains(resident_panel($user($b), $user(2)), '4 won, 2 lost'), 'and one with a feud says how it stands');
$old($ids[5], 95, 200);
$old($ids[6], 95, 200);
$m = resident_settings()['marks'];
$m['step'] = array_fill_keys(array_keys($GLOBALS['mcc_resident_steps']), $now);
$m['step']['retire'] = 0;
resident_marks_keep($m);
check(resident_steps() === 'retire' && resident_steps() !== 'retire' && $one('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 2') === 2, 'one at a time, and not again for hours');

// ---- short lists
$db->exec('DELETE FROM `v4_wire`');
$say = function (int $who, string $text, string $kind = 'event', int $ago = 600) use ($db, $now): int {
    return $db->insert('v4_wire', ['kind' => $kind, 'userid' => $who, 'city' => 0, 'text' => $text, 'at' => $now - $ago]);
};
$who = fn (array $lines): string => implode('', array_map(fn (array $w): string => wire_npc($w) ? 'r' : 'p', $lines));
for ($i = 0; $i < 5; $i++) {
    $say(2, "did thing {$i}", 'event', 9000);
}
for ($i = 0; $i < 20; $i++) {
    $last = $say($c, "resident thing {$i}");
}
$mixed = wire_mixed(6, 2, null, $top);
check($who($mixed) === 'rrpppp' && $top === $last, 'two of the six lines are residents\' at the most', [$who($mixed), $top, $last]);
check(str_contains(wire_home(6), "data-after='{$last}'"), 'and the live feed starts from the newest there is, so that nothing left out comes back');
check($who(wire_mixed(10, 1)) === 'rrrrrppppp', 'they fill what players leave');
$db->exec('UPDATE `v4_wire` SET `at` = ? WHERE `userid` = ?', [$now - 90000, $c]);
check($who(wire_mixed(10, 1)) === 'rppppp', 'but not with old news');
check($who([['username' => null, 'userid' => 0, 'text' => 'The Eel Pie Regulars (residents) tried to rob the 9.15'], ['username' => $name($c), 'userid' => $c, 'text' => 'led A (residents) to war with B (residents)'], ['username' => $name($c), 'userid' => $c, 'text' => 'led A (residents) to war with The Testers'],
    ['username' => $name($c), 'userid' => $c, 'text' => 'led A (residents) to win the war with The Testers'], ['username' => 'player1', 'userid' => 2, 'text' => 'led The Testers to war with A (residents)'], ['username' => null, 'userid' => 0, 'text' => 'Rain.']]) === 'rrpppp', 'a war with players is players\' news');
$db->exec('DELETE FROM `v4_wire`');
$say($c, 'reached level 10', 'level');
$say(0, 'The Eel Pie Regulars (residents) had it off', 'heist');
$say(2, 'reached level 5', 'level');
$changes = implode(' ', array_column(kin_changes($user(3), $now - 86400), 1));
check(str_contains($changes, '<b>1</b> player making a name') && !str_contains($changes, 'heist'), 'only players are counted as players', $changes);
check(!str_contains(implode(' ', array_column(kin_changes($user(3), $now - 86400, false), 1)), 'player making'), 'and not where the news is beside it');
$db->exec('UPDATE `v4_wire` SET `at` = ?', [paper_week_start(turf_week()) - 86400]);
check(str_contains($col = implode(' ', paper_column(turf_week())), 'talking about 1 name ') && !str_contains($col, 'insurers'), 'nor in the paper', $col);

// ---- while you were out
$db->exec('DELETE FROM `v4_wire`');
$db->exec('DELETE FROM `v4_resident_news`');
$since = $now - 9 * 3600;
$quiet = city_digest($since, 2, 'While you were out');
check(str_contains($quiet, 'Nobody did anything worth writing down.') && !str_contains($quiet, '<li') && !str_contains($quiet, 'managed'), 'a quiet day is called one', $quiet);
$book = function (int $who, string $text, int $big = 2, string $kind = 'want', int $ago = 600, int $b = 0) use ($db, $now): void {
    $db->insert('v4_resident_news', ['at' => $now - $ago, 'kind' => $kind, 'a' => $who, 'b' => $b, 'big' => $big, 'text' => $text]);
};
$book($b, 'got the better of somebody', 1, 'fight');
check(str_contains(city_digest($since, 2, ''), 'worth writing down. The residents managed 1 fight.'), 'a scuffle is only counted');
$say(3, 'took the <b>biscuit</b>');
$say(3, 'reached level 5', 'level');
$say(2, 'did it alone');
$say(4, 'is new in town', 'arrival');
$say(4, 'was in court for something');
$say(4, 'walked through last week', 'event', 9 * 86400);
$say($c, 'did a resident thing');
$book($b, "has settled things with {$name($c)}, by 9 fights to 4", 3, 'feud', 7000, $c);
$book($b, 'did another thing');
foreach ([7, 8, 9, 10, 11, 12] as $i) {
    $book($ids[$i], "wanted thing {$i}");
}
$book($c, 'is somebody to step aside for now: level 20', 2, 'rose', 100);
$book($c, 'long ago', 3, 'gone', 10 * 86400);
$d = city_digest($since, 2, 'While you were out');
check(str_contains($d, 'took the &lt;b&gt;biscuit&lt;/b&gt;') && !str_contains($d, 'reached level 5') && str_contains($d, "<a href='viewuser.php?u=3'>"), 'what a player did, once each, by name', $d);
check(str_contains($d, "<a href='viewuser.php?u=4'>{$name(4)}</a> has got off the train. <a href='mailbox.php?with=4'>Say hello</a>") && strpos($d, 'off the train') < strpos($d, 'biscuit'), 'whoever is new is named before anything else', $d);
check(!str_contains($d, 'did it alone') && !str_contains($d, 'new in town') && !str_contains($d, 'in court') && !str_contains($d, 'last week') && !str_contains($d, 'resident thing') && !str_contains($d, 'long ago'), 'nothing of their own, from before, or that is not gossip', $d);
check(str_contains($d, "has settled things with <a href='viewuser.php?u={$c}'>" . e($name($c)) . '</a>, by 9 fights') && substr_count(explode('Among the residents', $d)[1], '<li ') === 2 && !str_contains($d, 'another thing'), 'residents: both names, one each, and two of them at the most', $d);
check(strpos($d, 'biscuit') < strpos($d, 'Among the residents') && strpos($d, 'Among the residents') < strpos($d, 'settled things') && strpos($d, 'step aside') < strpos($d, 'settled things'), 'players first, and newest first');
$long = city_digest($since, 2, '', true);
check(str_contains($long, 'The residents came to 1 fight, 1 turn in a feud, 1 promotion and 7 ambitions reached in all.') && !str_contains($d, 'The residents came to') && str_contains($d, "wire.php?since={$since}"), 'and the rest is counted, on the page that has all of it', $long);
check(substr_count($long, 'wanted thing') === 2, 'the long one has more, but no more than two alike', $long);
$db->run("INSERT INTO `v3_perks` (`userid`, `perk`, `value`, `bought`) VALUES (3, 'unnamed', '1', ?)", [$now]);
$db->exec("DELETE FROM `v4_wire` WHERE `kind` = 'arrival'");
check(str_contains(city_digest($since, 2, ''), 'No other player made the news') && !str_contains(city_digest($since, 2, ''), 'biscuit'), 'nobody is named who has asked not to be');
$db->exec("DELETE FROM `v3_perks` WHERE `perk` = 'unnamed'");
foreach (['Rain.', 'More rain.', 'Fog.'] as $text) {
    $say(0, $text, 'event', 30);
}
check(substr_count(city_digest($since, 2, ''), 'ain.</span>') + substr_count(city_digest($since, 2, ''), 'Fog.') === 2 && str_contains(city_digest($since, 2, ''), 'biscuit'), 'the weather does not crowd players out', city_digest($since, 2, ''));
$say(3, 'did it last month', 'event', 20 * 86400);
check(!str_contains(city_digest(1, 2, '', true), 'last month') && str_contains(city_digest(1, 2, '', true), 'last week'), 'it goes back a fortnight, whatever it is asked');
$db->exec('DELETE FROM `v4_resident_news`');
$db->insert('v4_resident_news', ['id' => 50000, 'at' => $now - 60, 'kind' => 'fight', 'a' => $b, 'text' => 'x']);
check(digest_residents($since, 4, 1, 2)[1] === 'over 1 fight', 'when some have been cleared away it does not pretend to know the number');
$db->insert('v4_resident_news', ['id' => 40000, 'at' => $since - 60, 'kind' => 'fight', 'a' => $b, 'text' => 'x']);
check(digest_residents($since, 4, 1, 2)[1] === '1 fight', 'and when none have, it does');
$before = $db->num_queries;
city_digest($since, 2, '');
check($db->num_queries - $before === 2, 'two questions of the database', $db->num_queries - $before);
$db->exec('DELETE FROM `v4_resident_news`');
$db->exec('DELETE FROM `v4_wire`');
echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
