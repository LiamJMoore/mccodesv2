<?php
/**
 * LMCodes: the residents' gangs and their wars, below the pages. tests/v4/resident_gangs.py runs this against a game with 1000 residents:  php tests/v4/resident_gangs_engine.php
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
$here = fn (): int => $one('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1');
$anyone = fn (string $more = '1 = 1'): int => $one("SELECT `u`.`userid` FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` WHERE `r`.`state` = 1 AND `u`.`gang` = 0 AND `u`.`hospital` = 0 AND {$more} ORDER BY `u`.`userid` LIMIT 1");

$marks = fn (): array => resident_settings()['marks'];
$round = function () use ($db): array {
    static $m = ['fell' => 0];
    resident_gangs_round($m);
    return $m;
};
$quiet = fn (): int => $db->exec('UPDATE `v4_resident_gangs` SET `due` = ?, `feud` = ?', [time() + 86400, time() + 86400]);       // nobody has business of their own
$now = fn (int $gang): int => $db->exec('UPDATE `v4_resident_gangs` SET `due` = 1 WHERE `gang` = ?', [$gang]);
$of = fn (string $charter): array => $db->row('SELECT * FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` WHERE `x`.`charter` = ?', [$charter]) ?? [];
$gangs = fn (): int => $one('SELECT COUNT(*) FROM `v4_resident_gangs`');

/* the charters */
$words = resident_words()['gangs'];
check(count($words) === 10, 'ten charters');
$bad = [];
foreach ($words as $key => $w) {
    $ok = count($w) === 8 && strlen($key) <= 12 && isset(MCC_PACT_MANNERS[$w[6]]) && strlen($w[1]) <= 12 && mb_check_encoding(implode('', array_slice($w, 0, 4)), 'ASCII') && !str_contains($w[0], '(') && resident_manner($key) === $w[6];
    $ok || $bad[] = $key;
}
check(!$bad && count(array_unique(array_column($words, 0))) === 10 && count(array_unique(array_column($words, 1))) === 10, 'each with a name, a tag, a way of dealing and plain words', $bad);
check(count(array_filter($words, fn (array $w): bool => $w[4] <= 1 && $w[5] <= 0)) >= 1, 'and one at least takes anybody');

/* a thousand residents, and their gangs */
$db->exec('UPDATE `users` SET `laston` = 0');
check($here() === 1000, 'a thousand residents live here', $here());
for ($i = 0; $i < 400 && $gangs() < 10; $i++) {
    $quiet();
    $round();
}
check($gangs() === 10, 'they have ten gangs', $gangs());
$quiet();
for ($i = 0; $i < 60; $i++) {
    $round();
}
$rows = $db->all('SELECT `x`.*, `g`.`gangCAPACITY`, `g`.`gangPRESIDENT`, (SELECT COUNT(*) FROM `users` AS `u` WHERE `u`.`gang` = `x`.`gang`) AS `n`, (SELECT COUNT(*) FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` INNER JOIN `cities` AS `c` ON `c`.`cityid` = `x`.`city`
    WHERE `u`.`gang` = `x`.`gang` AND (`r`.`home` <> `x`.`city` OR `u`.`level` < `c`.`cityminlevel`)) AS `stray` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang`');
// they begin with five or more. After that one may have had enough of it and walked out (resident_club_leave()), which is written in the gang's own book
$began = array_map(fn (array $r): int => (int)$r['n'] + $one("SELECT COUNT(*) FROM `gangevents` WHERE `gevGANG` = ? AND `gevTEXT` LIKE '%left the gang.%'", [(int)$r['gang']]), $rows);
check(count($rows) === 10 && min($began) >= 5 && !array_filter($rows, fn (array $r): bool => (int)$r['n'] > (int)$r['gangCAPACITY'] - MCC_RESIDENT_GANG_KEEP), 'of five residents or more, with two chairs left for players, and never an eleventh old name', [array_column($rows, 'n'), $began]);
check(count(array_unique(array_column($rows, 'gangCAPACITY'))) === 1 && (int)$rows[0]['gangCAPACITY'] === 15, 'with fifteen chairs in each');
check(count(array_unique(array_column($rows, 'city'))) === 10 && array_sum(array_column($rows, 'stray')) === 0, 'one to a city, and all of them live there and may');
$cities = array_map('intval', array_column($db->all('SELECT `cityid` FROM `cities` ORDER BY `cityminlevel`, `cityid`'), 'cityid'));
$taken = array_map('intval', array_column($rows, 'city'));
check(count(array_diff($cities, $taken)) >= 4 && count(array_diff(array_slice($cities, 0, 3), $taken)) >= 1, 'four cities have none, one of them where newcomers go');
$full = true;
for ($i = 0; $i < 200; $i++) {                            // whatever order they come in, the same holds
    $had = [];
    while (($c = resident_gang_city(random_int(1, 90), $had)) !== null) {
        $had[] = (int)$c['cityid'];
    }
    $full = $full && count($had) === count($cities) - 4 && count($had) === count(array_unique($had)) && count(array_diff(array_slice($cities, 0, 3), $had)) >= 1;
}
check($full, 'in whatever order the cities are taken');
$db->transaction(function () use ($gangs, $here): void {
    resident_gangs_form(249);
    check($gangs() === 10, 'fewer residents do not close a gang by themselves, nor start one');
});

/* the upgrade, again */
$db->exec('UPDATE `gangs` SET `gangCAPACITY` = 8 WHERE `gangID` = ?', [(int)$rows[0]['gang']]);
foreach (require 'engine/schema/417-resident-gangs.php' as $sql) {
    preg_match('/^(ALTER|CREATE)/', $sql) ? $db->change_table($sql) : $db->run($sql);
}
check($one('SELECT `gangCAPACITY` FROM `gangs` WHERE `gangID` = ?', [(int)$rows[0]['gang']]) === 15 && $gangs() === 10, 'the upgrade can be run twice, and makes room in the gangs there were');

/* somebody asks to join */
$ask = function (int $who, int $gang) use ($db): array {
    $db->exec('DELETE FROM `v4_gang_letters` WHERE `userid` = ?', [$who]);
    return crew_ask($who, $gang, 'I can hold a ladder.');
};
$said = fn (int $who): string => (string)$db->value('SELECT `evTEXT` FROM `events` WHERE `evUSER` = ? ORDER BY `evID` DESC LIMIT 1', [$who], '');
$waits = fn (int $who): int => $one('SELECT COUNT(*) FROM `applications` WHERE `appUSER` = ?', [$who]);
$db->exec('UPDATE `users` SET `level` = 2, `gang` = 0, `money` = 5000 WHERE `userid` IN (2, 3, 4)');
$lamps = (int)$of('lamps')['gang'];
$choir = (int)$of('choir')['gang'];
$quiet();
$db->exec('UPDATE `users` SET `hospital` = 60 WHERE `userid` = ?', [(int)$of('lamps')['gangPRESIDENT']]);      // whoever has the chair need not be about
$r = $ask(2, $lamps);
$due = $one('SELECT `due` FROM `v4_resident_gangs` WHERE `gang` = ?', [$lamps]) - time();
check($r['ok'] && $r['residents'] === true && $due > 60 && $due <= 600, 'a letter is read within ten minutes', [$r, $due]);
$round();
check($waits(2) === 1, 'not at once');
$now($lamps);
$round();
check((int)$user(2)['gang'] === $lamps && $waits(2) === 0 && str_contains($said(2), 'accepted'), 'and the answer is yes, with a line to say so', $said(2));
$db->exec('UPDATE `users` SET `level` = 2 WHERE `userid` = 3');
$ask(3, $choir);
$quiet();
$now($choir);
$round();
check((int)$user(3)['gang'] === 0 && ($waits(3) === 0), 'somebody below their level is not taken');
// ten, or what the city they meet in asks for: that has to let the player in as well
$db->exec('UPDATE `users` SET `level` = GREATEST(10, (SELECT `cityminlevel` FROM `cities` WHERE `cityid` = ?)) WHERE `userid` = 3', [(int)$of('choir')['city']]);
$db->exec('DELETE FROM `v4_resident_bonds` WHERE `userid` = 3');
$no = $words['choir'][5];
check($no > 0 && resident_gang_likes($choir, 3) === 0, 'the choir wants to know people first', $no);
$ask(3, $choir);
$quiet();
$now($choir);
$round();
check((int)$user(3)['gang'] === 0 && $db->value('SELECT `why` FROM `v4_gang_letters` WHERE `userid` = 3 ORDER BY `id` DESC LIMIT 1') === 'turn', 'and says so', $db->row('SELECT * FROM `v4_gang_letters` WHERE `userid` = 3 ORDER BY `id` DESC LIMIT 1'));
$db->run('INSERT INTO `v4_resident_bonds` (`resident`, `userid`, `standing`) VALUES (?, 3, ?)', [(int)$of('choir')['gangPRESIDENT'], $no]);
$ask(3, $choir);
$quiet();
$now($choir);
$round();
check((int)$user(3)['gang'] === $choir, 'a good turn for one of them gets you in');
$db->exec('UPDATE `users` SET `gang` = 0 WHERE `userid` = 3');
$db->exec('UPDATE `gangs` SET `gangCAPACITY` = 1 WHERE `gangID` = ?', [$lamps]);
$db->run('INSERT INTO `applications` (`appUSER`, `appGANG`, `appTEXT`) VALUES (4, ?, ?)', [$lamps, 'Hello.']);
$quiet();
$now($lamps);
$round();
check((int)$user(4)['gang'] === 0 && $waits(4) === 0, 'and with no chair left the answer is no, not silence');
$db->exec('UPDATE `gangs` SET `gangCAPACITY` = 15 WHERE `gangID` = ?', [$lamps]);

/* what players make of the lists */
$real = $db->insert('gangs', ['gangNAME' => 'The Real People', 'gangPREF' => 'REAL', 'gangDESC' => 'x', 'gangRESPECT' => 1, 'gangPRESIDENT' => 1, 'gangVICEPRES' => 1, 'gangCAPACITY' => 10, 'gangAMENT' => '']);
$db->exec('UPDATE `users` SET `gang` = ?, `level` = 40, `laston` = ? WHERE `userid` IN (1, 3, 4)', [$real, time()]);
$first = true;
foreach (array_keys(MCC_CREW_SORTS) as $sort) {
    $first = $first && (int)crew_gangs(['sort' => $sort], 1)[0][0]['gangID'] === $real;
}
check($first, 'a players\' gang is first in every order, with the least respect of all');

/* wars between them */
$fresh = function () use ($db, $quiet): void {
    foreach (['gangwars', 'v4_wars', 'v4_pacts', 'v4_pact_calls', 'v4_war_hits'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    $db->exec('UPDATE `gangs` AS `g` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `g`.`gangID` SET `g`.`gangRESPECT` = 100');
    $quiet();
};
$fresh();
$db->exec('UPDATE `gangs` SET `gangRESPECT` = 0 WHERE `gangID` = ?', [$real]);      // of no interest to them yet
$all = $db->all('SELECT `x`.`gang`, `g`.`gangPRESIDENT` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang`');
for ($i = 0; $i < 6; $i++) {
    foreach ($all as $g) {
        resident_as($user((int)$g['gangPRESIDENT']), fn () => resident_gang_feud((int)$g['gang'], (int)$g['gangPRESIDENT']));
    }
}
$wars = $db->all('SELECT * FROM `gangwars`');
$in = array_merge(array_column($wars, 'warDECLARER'), array_column($wars, 'warDECLARED'));
check(count($wars) === 3 && count(array_unique($in)) === 6 && resident_wars() === 3, 'three wars between them at once and no more, and nobody in two', count($wars));
$w = $wars[0];
[$a, $b] = [(int)$w['warDECLARER'], (int)$w['warDECLARED']];
$db->exec('UPDATE `gangwars` SET `warTIME` = `warTIME` - 86400');
$db->exec('UPDATE `v4_wars` SET `started` = `started` - 86400');
$people = fn (int $g): array => array_map('intval', array_column($db->all('SELECT `userid` FROM `users` WHERE `gang` = ? AND `user_level` = 0', [$g]), 'userid'));
$fought = $trips = 0;
$db->exec('UPDATE `v4_residents` SET `state` = 1');
for ($i = 0; $i < 400 && $fought < 2; $i++) {
    $db->exec('UPDATE `users` SET `hp` = `maxhp`, `energy` = `maxenergy`, `hospital` = 0, `jail` = 0, `location` = 1 WHERE `gang` IN (?, ?) AND `user_level` = 0', [$a, $b]);
    $db->exec('DELETE FROM `v3_travel`');
    foreach ([...$people($a), ...$people($b)] as $id) {
        if (resident_as($user($id), fn () => resident_war_turn($user($id)))) {
            $db->value('SELECT 1 FROM `v3_travel` WHERE `userid` = ?', [$id]) !== null ? $trips++ : $fought++;
        }
    }
}
$t = $db->row('SELECT * FROM `v4_wars` WHERE `id` = ?', [(int)$w['warID']]);
check($fought >= 2 && (int)$t['a_score'] + (int)$t['b_score'] > 0, 'they fight, and it counts', [$fought, $trips, $t['a_score'], $t['b_score']]);
$db->exec('UPDATE `users` SET `location` = 3 WHERE `gang` = ?', [$b]);
$db->exec('UPDATE `users` SET `location` = 1, `hp` = `maxhp`, `energy` = `maxenergy`, `hospital` = 0, `jail` = 0 WHERE `gang` = ?', [$a]);
$hit = $one('SELECT COUNT(*) FROM `users` WHERE `user_level` <> 0 AND `hospital` > 0');
check($hit === 0, 'and no player was hurt by it');
$db->exec('UPDATE `v4_wars` SET `a_score` = 40, `b_score` = 10, `ends` = 1 WHERE `id` = ?', [(int)$w['warID']]);
gang_wars_settle([$a, $b]);
check($one('SELECT COUNT(*) FROM `gangwars` WHERE `warID` = ?', [(int)$w['warID']]) === 0 && $db->value('SELECT `state` FROM `v4_wars` WHERE `id` = ?', [(int)$w['warID']]) === 'a', 'when the time is up it is over, and somebody has won');

$fresh();
$g = $all[3];
$h = $all[4];
gang_declare((int)$g['gang'], (int)$g['gangPRESIDENT'], (int)$h['gang'], 0, true);
$war = $one('SELECT MAX(`warID`) FROM `gangwars`');
$db->exec('UPDATE `gangs` SET `gangRESPECT` = 50 WHERE `gangID` = ?', [(int)$h['gang']]);
$db->exec('UPDATE `v4_resident_gangs` SET `week` = ?', [turf_week()]);
$now((int)$h['gang']);
$round();
check($war > 0 && $one('SELECT COUNT(*) FROM `surrenders` WHERE `surWAR` = ?', [$war]) === 1, 'one that is nearly beaten offers to give in');
$now((int)$g['gang']);
$round();
check($one('SELECT COUNT(*) FROM `gangwars`') === 0 && $db->value('SELECT `state` FROM `v4_wars` WHERE `id` = ?', [$war]) === 'a', 'and the other takes it, and has won');
$db->exec("UPDATE `v4_resident_gangs` SET `week` = '' WHERE `gang` = ?", [(int)$h['gang']]);
$now((int)$h['gang']);
$round();
check($one('SELECT `gangRESPECT` FROM `gangs` WHERE `gangID` = ?', [(int)$h['gang']]) === 63, 'a week later it is a little better thought of');
$db->run('INSERT INTO `gangwars` (`warDECLARER`, `warDECLARED`, `warTIME`) VALUES (?, ?, ?)', [$real, (int)$h['gang'], time()]);
$db->exec('UPDATE `gangs` SET `gangRESPECT` = 50 WHERE `gangID` = ?', [(int)$h['gang']]);
$now((int)$h['gang']);
$round();
check($one('SELECT COUNT(*) FROM `surrenders`') === 0 && $one('SELECT COUNT(*) FROM `gangwars`') === 1, 'but to players nobody gives in');

/* the rest a players' gang gets */
$fresh();
$db->exec('UPDATE `gangs` SET `gangRESPECT` = 200 WHERE `gangID` = ?', [$real]);
$began = 0;
for ($i = 0; $i < 900 && $began === 0; $i++) {                   // it is a matter of luck which of them they pick, not whether they may
    $g = $all[$i % 10];
    $db->exec('DELETE FROM `gangwars`');
    $db->exec('DELETE FROM `v4_wars`');
    resident_as($user((int)$g['gangPRESIDENT']), fn () => resident_gang_feud((int)$g['gang'], (int)$g['gangPRESIDENT']));
    $began = $one('SELECT COUNT(*) FROM `gangwars` WHERE `warDECLARED` = ?', [$real]);
}
check($began === 1 && resident_war_rest($real), 'now and then one of them starts on a players\' gang');
$db->exec('DELETE FROM `gangwars`');                      // over and done with
$again = 0;
for ($i = 0; $i < 60; $i++) {
    $g = $all[$i % 10];
    resident_as($user((int)$g['gangPRESIDENT']), fn () => resident_gang_feud((int)$g['gang'], (int)$g['gangPRESIDENT']));
    $again += $one('SELECT COUNT(*) FROM `gangwars` WHERE `warDECLARED` = ?', [$real]);
    $db->exec('DELETE FROM `gangwars`');
}
check($again === 0, 'and then none of the ten does, for a fortnight');
$db->exec("DELETE FROM `v4_wars` WHERE `b` <> ?", [$real]);
$r = gang_declare((int)$all[1]['gang'], (int)$all[1]['gangPRESIDENT'], $real, 0, true);
check(!$r['ok'] && $one('SELECT COUNT(*) FROM `gangwars`') === 0, 'not even one that is called in by a friend', $r);
$quiet();
$p = $db->insert('v4_pacts', ['a' => (int)$all[2]['gang'], 'b' => (int)$all[1]['gang'], 'a_name' => 'x', 'b_name' => 'y', 'by_a' => 1, 'by_b' => 1, 'state' => 'on', 'terms' => json_encode(['arms' => 1]), 'length' => 14, 'offered' => time() - 5 * 86400, 'signed' => time() - 5 * 86400, 'ends' => time() + 9 * 86400]);
$db->run('INSERT INTO `gangwars` (`warDECLARER`, `warDECLARED`, `warTIME`) VALUES (?, ?, ?)', [$real, (int)$all[2]['gang'], time() - 3 * 3600]);
$war = $one('SELECT MAX(`warID`) FROM `gangwars`');
$r = resident_as($user((int)$all[2]['gangPRESIDENT']), fn () => pact_call((int)$all[2]['gang'], (int)$all[2]['gangPRESIDENT'], $p, $war));
check(!$r['ok'] && $one('SELECT COUNT(*) FROM `v4_pact_calls`') === 0 && $db->value('SELECT `state` FROM `v4_pacts` WHERE `id` = ?', [$p]) === 'on', 'nobody is asked to, so nobody has broken a word', $r);
$db->exec('UPDATE `v4_wars` SET `started` = ?', [time() - 15 * 86400]);
check(!resident_war_rest($real), 'after the fortnight they may');
$db->exec('DELETE FROM `gangwars`');
$mine = $db->insert('gangs', ['gangNAME' => 'Another Lot', 'gangPREF' => 'LOT', 'gangDESC' => 'x', 'gangRESPECT' => 150, 'gangPRESIDENT' => 4, 'gangVICEPRES' => 4, 'gangCAPACITY' => 10, 'gangAMENT' => '']);
$db->exec('UPDATE `v4_wars` SET `started` = ?', [time()]);
$r = gang_declare($mine, 4, $real, 0);
check(!str_contains(json_encode($r), 'Residents have'), 'players are not held to it', $r);
$db->exec('DELETE FROM `gangs` WHERE `gangID` = ?', [$mine]);

/* the end of one, and its name */
$fresh();
$few = ['gangRESPECT' => 30, 'members' => 5, 'broke' => 0, 'feud' => time() + 60] + $of('eels');
check(resident_gang_done($few) && !resident_gang_done(['members' => 10] + $few) && resident_gang_done(['members' => 10, 'gangRESPECT' => 19] + $few), 'a big gang bears more shame than a small one');
$db->exec('UPDATE `gangs` SET `gangRESPECT` = 1 WHERE `gangID` IN (?, ?)', [(int)$of('eels')['gang'], (int)$of('widow')['gang']]);
[$eels, $widow] = [(int)$of('eels')['gang'], (int)$of('widow')['gang']];
$db->run('INSERT INTO `gangwars` (`warDECLARER`, `warDECLARED`, `warTIME`) VALUES (?, ?, ?)', [$eels, $widow, time()]);
$now($eels);
$round();
check($of('eels') !== [], 'a gang with no respect left does not give up in the middle of a war');
$db->exec('DELETE FROM `gangwars`');
$quiet();
$money = $one('SELECT SUM(`money`) FROM `users` WHERE `user_level` <> 0');
$now($eels);
$m = $round();
check($of('eels') === [] && $one('SELECT COUNT(*) FROM `gangs` WHERE `gangID` = ?', [$eels]) === 0 && $one('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$eels]) === 0 && $m['fell'] > 0, 'after it, it does, and holds nobody');
$rest = $db->row("SELECT * FROM `v4_resident_charters` WHERE `charter` = 'eels'");
check($rest !== null && $rest['how'] === 'fell' && abs((int)$rest['rest'] - time() - 14 * 86400) < 60, 'its name rests for a fortnight', $rest);
$now($widow);
$round();
check($of('widow') !== [], 'and no other gives up on the same day');
$m = ['fell' => 0];
$now($widow);
resident_gangs_round($m);
check($of('widow') === [], 'the next day it may');
$quiet();
for ($i = 0; $i < 80; $i++) {
    $round();
}
check($of('eels') === [] && $of('widow') === [] && $gangs() === 8, 'nobody puts either name up while it rests', $gangs());
$db->exec("UPDATE `v4_resident_charters` SET `rest` = 1 WHERE `charter` = 'eels'");
$db->transaction(function () use ($db, $of, $one): void {
    resident_charter_rest((int)$of('lamps')['gang'], 'fell');
    check(abs($one("SELECT `rest` FROM `v4_resident_charters` WHERE `charter` = 'lamps'") - time() - 2 * 86400) < 60, 'but one that takes anybody is back in two days');
    $db->exec("DELETE FROM `v4_resident_charters` WHERE `charter` = 'lamps'");
});
for ($i = 0; $i < 80 && $of('eels') === []; $i++) {
    $round();
}
check($of('eels') !== [] && $gangs() === 9, 'and then somebody does');
$tally = (int)$of('tally')['gang'];
foreach ([1, 2, 3] as $i) {
    $db->insert('v4_wars', ['id' => 90000 + $i, 'a' => $tally, 'b' => $choir, 'a_name' => 'x', 'b_name' => 'y', 'state' => $i === 1 ? 'a' : 'b', 'started' => $i, 'ends' => $i, 'ended' => $i]);
}
$x = fn (): array => ['feud' => 1] + $of('tally');
check(!resident_gang_done($x()), 'two wars lost in three is only bad luck');
$db->exec("UPDATE `v4_wars` SET `state` = 'b'");
check(resident_gang_done($x()) && !resident_gang_done(['feud' => time() + 60] + $x()), 'three is enough');
$t = $of('tally');
gang_close($t);
check($one("SELECT COUNT(*) FROM `v4_resident_charters` WHERE `charter` = 'tally' AND `how` = 'broken' AND `rest` > ?", [time() + 13 * 86400]) === 1, 'a gang broken in a war leaves its name to rest as well');

/* left to a player: nothing worth having but the gang */
$db->exec('UPDATE `users` SET `laston` = ? WHERE `userid` = 2', [time()]);
$db->exec('UPDATE `gangs` SET `gangRESPECT` = 900, `gangMONEY` = 700000, `gangCRYSTALS` = 40 WHERE `gangID` = ?', [$lamps]);
$city = (int)$of('lamps')['city'];
$db->exec('DELETE FROM `v3_turf` WHERE `gang` = ?', [$lamps]);
$db->exec('UPDATE `v4_resident_gangs` SET `week` = ?, `turf` = 20 WHERE `gang` = ?', [turf_week(), $lamps]);
$db->transaction(fn () => turf_add($city, $lamps, 23));
$db->exec("DELETE FROM `v4_pacts`");
$p = $db->insert('v4_pacts', ['a' => $real, 'b' => $lamps, 'a_name' => 'x', 'b_name' => 'y', 'by_a' => 1, 'by_b' => 1, 'state' => 'on', 'terms' => json_encode(['war' => 1]), 'length' => 14, 'bond' => 5000, 'penalty' => 100, 'held_a' => 5000, 'held_b' => 5000, 'offered' => time(), 'signed' => time(), 'ends' => time() + 9 * 86400]);
$theirs = $one('SELECT `gangMONEY` FROM `gangs` WHERE `gangID` = ?', [$real]);
$db->run('INSERT INTO `gangwars` (`warDECLARER`, `warDECLARED`, `warTIME`) VALUES (?, ?, ?)', [$real, $lamps, time()]);
$w = $one('SELECT MAX(`warID`) FROM `gangwars`');
$db->insert('v4_wars', ['id' => $w, 'a' => $real, 'b' => $lamps, 'a_name' => 'x', 'b_name' => 'y', 'stake' => 20000, 'met' => 1, 'a_score' => 3, 'b_score' => 40, 'state' => 'on', 'started' => time(), 'ends' => time() + 86400, 'ended' => 0]);
$before = $user(2);
resident_gang_fold($lamps, true);
$g = $db->row('SELECT * FROM `gangs` WHERE `gangID` = ?', [$lamps]);
check((int)$g['gangPRESIDENT'] === 2 && !resident_named($g['gangNAME']) && $one('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$lamps]) === 1, 'a gang with a player in it is theirs when the residents go', [$g['gangPRESIDENT'], $g['gangNAME'], $db->all('SELECT `userid`, `username`, `user_level` FROM `users` WHERE `gang` = ?', [$lamps])]);
check((int)$g['gangRESPECT'] === 100 && (int)$g['gangMONEY'] === 0 && (int)$g['gangCRYSTALS'] === 0 && (int)$g['gangCAPACITY'] === 5, 'with the respect, the room and the vault of a new one', [$g['gangRESPECT'], $g['gangMONEY'], $g['gangCRYSTALS'], $g['gangCAPACITY']]);
check($one('SELECT `points` FROM `v3_turf` WHERE `gang` = ? AND `city` = ?', [$lamps, $city]) === 3, 'and only the turf that is not the residents\' doing');
$after = $user(2);
check([$before['money'], $before['crystals'], $before['exp'], $before['level']] === [$after['money'], $after['crystals'], $after['exp'], $after['level']], 'the player has not a dollar more for it');

check($db->value('SELECT `how` FROM `v4_pacts` WHERE `id` = ?', [$p]) === 'folded' && $one('SELECT `gangMONEY` FROM `gangs` WHERE `gangID` = ?', [$real]) === $theirs + 25000, 'nor will have: a treaty the residents signed ends with them, and the other side has its bond back', $db->row('SELECT * FROM `v4_pacts` WHERE `id` = ?', [$p]));

check($one('SELECT COUNT(*) FROM `gangwars` WHERE `warID` = ?', [$w]) === 0 && $db->value('SELECT `state` FROM `v4_wars` WHERE `id` = ?', [$w]) === 'draw', 'nor is the residents\' war theirs to finish: it is called off, and each side\'s stake went back where it came from', $db->row('SELECT * FROM `v4_wars` WHERE `id` = ?', [$w]));

/* odds and ends */
$choir = (int)$of('choir')['gang'];
$db->exec('UPDATE `gangs` SET `gangCRYSTALS` = 30 WHERE `gangID` = ?', [$choir]);
$db->exec('DELETE FROM `v4_gang_book` WHERE `gang` = ?', [$choir]);
foreach (['in' => 30, 'pay' => 5] as $kind => $n) {
    $db->insert('v4_gang_book', ['gang' => $choir, 'userid' => 3, 'kind' => $kind, 'crystals' => $n, 'at' => time() - 200 * 86400]);
}
for ($i = 0; $i < 400 && $one("SELECT COUNT(*) FROM `v4_gang_book` WHERE `gang` = ? AND `kind` = 'pay'", [$choir]) > 0; $i++) {
    $set['engine_syn_due'] = '1';
    resident_set('engine_syn_due', '1');
    syn_tick();
}
resident_gang_vault_trim($choir);
check($i < 400 && $one('SELECT `gangCRYSTALS` FROM `gangs` WHERE `gangID` = ?', [$choir]) === 30, 'gold a player put in is still there when the rest of the book has been thrown away', [$i, $one('SELECT `gangCRYSTALS` FROM `gangs` WHERE `gangID` = ?', [$choir])]);
$ferry = $of('ferry');
$db->exec('UPDATE `users` SET `gang` = 0 WHERE `userid` = ?', [(int)$ferry['gangPRESIDENT']]);
$quiet();
$now((int)$ferry['gang']);
$round();
$new = $of('ferry');
check($new !== [] && (int)$new['gangPRESIDENT'] !== (int)$ferry['gangPRESIDENT'] && $one('SELECT `gang` FROM `users` WHERE `userid` = ?', [(int)$new['gangPRESIDENT']]) === (int)$ferry['gang'], 'an empty chair is taken by another of them');
check($one('SELECT COUNT(*) FROM `users` WHERE `user_level` = 0 AND `laston` > 0') === 0, 'and none of it makes a resident look like somebody who logs in');

echo $failed === 0 ? "\nall good\n" : "\n{$failed} failed\n";
exit($failed === 0 ? 0 : 1);
