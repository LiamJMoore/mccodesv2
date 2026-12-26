<?php
/**
 * LMCodes: how residents found gangs, join them, take them from each other, walk out, merge and fight for a reason. tests/v4/resident_rise.py runs this against a game with 600 residents:  php tests/v4/resident_rise_engine.php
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
$res = fn (int $id): array => $db->row('SELECT * FROM `v4_residents` WHERE `userid` = ?', [$id]);
$x = fn (int $gang): ?array => $db->row('SELECT `x`.*, `g`.`gangPRESIDENT`, `g`.`gangVICEPRES`, `g`.`gangRESPECT`, `g`.`gangNAME`, `g`.`gangMONEY`, `g`.`gangCAPACITY`, `g`.`gangPRESIDENT` AS `boss` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` WHERE `x`.`gang` = ?', [$gang]);
$in = fn (int $gang): array => array_map('intval', array_column($db->all('SELECT `userid` FROM `users` WHERE `gang` = ? ORDER BY `userid`', [$gang]), 'userid'));
$noted = fn (string $kind, int $gang): int => $one("SELECT COUNT(*) FROM `v4_power_log` WHERE `field` = 'gang' AND `kind` = ? AND `gang` = ?", [$kind, $gang]);
$as = fn (int $id, callable $do): mixed => resident_as($user($id), $do);
/** Do it until it happens: what they decide has luck in it, whether they may does not. */
$until = function (callable $do, callable $done, int $most = 400): bool {
    for ($i = 0; $i < $most && !$done(); $i++) {
        $do();
    }
    return $done();
};

/* what they call themselves */
$bank = resident_gang_bank();
$flat = json_encode($bank);
check(mb_check_encoding($flat, 'ASCII') && !str_contains(implode('', array_merge(...array_map('array_values', array_values($bank)))), '('), 'the names are plain, and none carries a mark of its own');
$names = [];
for ($i = 0; $i < 400; $i++) {
    $n = resident_gang_name('Blackwood', 'Teague');
    $names[] = $n;
    $db->insert('v4_resident_names', ['name' => $n, 'gang' => 1, 'at' => 1]);
}
check(!in_array('', $names, true) && count(array_unique($names)) === 400 && max(array_map('strlen', $names)) <= MCC_GANG_NAME[1] && !preg_grep('/[{}]/', $names), 'four hundred gangs, and no name twice', array_slice($names, 0, 5));
$tags = array_map('resident_gang_tag', $names);
check(!preg_grep('/^[A-Z]{2,8}$/', $tags, PREG_GREP_INVERT), 'each with a tag', preg_grep('/^[A-Z]{2,8}$/', $tags, PREG_GREP_INVERT));
$db->exec('DELETE FROM `v4_resident_names`');
$ok = true;
foreach (['hot', 'cold', 'sly', 'proud', 'kind', 'nervy'] as $temper) {
    $c = resident_charter(resident_charter_make($temper, 44, 7) . '0000zz');
    $ok = $ok && $c !== null && $c[4] === 14 && $c[7] === 44 && $c[6] === resident_club_manner($temper) && isset(MCC_PACT_MANNERS[$c[6]]) && $c[3] !== '';
}
check($ok && resident_charter('+9') === null && resident_charter('lost') === null, 'the charter says who they take and how they deal, and rubbish says nothing');

/* everybody out, and a clean street */
$db->exec('UPDATE `users` SET `gang` = 0, `hospital` = 0, `jail` = 0');
foreach (['gangs', 'v4_gang', 'v4_resident_gangs', 'v4_resident_charters', 'gangwars', 'v4_wars', 'v4_power_log', 'v4_resident_club', 'v4_resident_sway', 'applications', 'v4_pacts', 'v3_turf'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}
$db->exec('UPDATE `v4_residents` SET `rival` = 0');
$all = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
$wants = array_fill_keys($all, '');
foreach ($all as $id) {
    $wants[$id] = resident_club_wants($id);
}
$share = array_count_values($wants);
check(count($all) >= 600 && $share['own'] > count($all) * 0.02 && $share['own'] < count($all) * 0.12 && $share['join'] > count($all) * 0.35 && $share[''] > count($all) * 0.25, 'a few want a gang of their own, many would join one, and many want to be left alone', $share);
$money = $one('SELECT SUM(`money`) FROM `users` WHERE `user_level` <> 0');
$gold = $one('SELECT SUM(`crystals`) FROM `users` WHERE `user_level` <> 0');

/* a gang of their own, at the price of a gang */
$own = array_keys($wants, 'own', true);
$plain = array_keys($wants, 'join', true);
[$a, $b, $c] = $own;
$db->exec("UPDATE `users` SET `level` = 60, `money` = 200000 WHERE `userid` IN ({$a}, {$b}, {$c})");
$turn = fn (int $id): mixed => $as($id, fn (): bool => resident_club_turn($res($id), $user($id)));
$turn($a);
check(resident_club($a)['saved'] === 100000 && (int)$user($a)['money'] === 100000, 'somebody who wants a gang puts half of what they have in a tin', resident_club($a));
resident_club_set($a, ['saved' => MCC_GANG_PRICE - 1]);
$db->exec("UPDATE `users` SET `money` = 0 WHERE `userid` = {$a}");
$turn($a);
check((int)$user($a)['gang'] === 0, 'a dollar short is not a gang');
$db->exec("UPDATE `users` SET `money` = 10 WHERE `userid` = {$a}");
$until(fn () => $turn($a), fn (): bool => (int)$user($a)['gang'] > 0);
$ga = (int)$user($a)['gang'];
$g = $x($ga);
check($g !== null && (int)$g['gangPRESIDENT'] === $a && resident_marked(gang_plain($g['gangNAME'])) && (int)$g['gangCAPACITY'] === MCC_GANG_START_ROOM && (int)$g['kitty'] === 0 && (int)$g['gangMONEY'] === 0 && resident_club($a)['saved'] === 0, 'the whole price buys one, no bigger than anybody\'s', $g);
check($noted('founded', $ga) === 1 && sway_of($a) >= 15 && $one('SELECT COUNT(*) FROM `v4_resident_names` WHERE `gang` = ?', [$ga]) === 1 && $one("SELECT COUNT(*) FROM `v4_resident_news` WHERE `gang` = ? AND `kind` = 'gang'", [$ga]) === 1, 'it is on the record, in the paper, and in what people think of them');
$cities = array_map('intval', array_column($db->all('SELECT `cityid` FROM `cities` ORDER BY `cityminlevel`, `cityid`'), 'cityid'));
for ($i = 0; $i < 40; $i++) {
    $base = resident_gang_base(100, $cities[$i % count($cities)]);
    $one('SELECT 1 FROM `v4_resident_gangs` WHERE `city` = ?', [(int)$base['cityid']]) || $db->insert('v4_resident_gangs', ['gang' => 70000 + $i, 'charter' => "t{$i}", 'city' => (int)$base['cityid'], 'made' => 1]);
}
$taken = array_map('intval', array_column($db->all('SELECT DISTINCT `city` FROM `v4_resident_gangs`'), 'city'));
check(count(array_diff($cities, $taken)) === MCC_RESIDENT_GANG_EMPTY && array_diff(array_slice($cities, 0, 3), $taken) !== [], 'however many are founded, four cities are left to players, one of them where newcomers go', $taken);
$db->exec('DELETE FROM `v4_resident_gangs` WHERE `gang` >= 70000');

/* a border that is shut, and a gang with a player in it */
$pg = (int)$db->value('SELECT `gang` FROM `users` WHERE `userid` = 2');
$sh = nation_deal_make('shut', $cities[1], $cities[0], 0, 4.0, 'A rope across the road.', time());
nation_fresh();
$open = [['gang' => $ga, 'city' => $cities[1]], ['gang' => 81234, 'city' => $cities[0]]];
$far = [resident_club_far($cities[0], $open)];
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 2', [$ga]);
$far[] = resident_club_far($cities[0], $open);
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 2', [$pg]);
$db->exec('DELETE FROM `v4_nation_deals`');
$db->exec('DELETE FROM `v4_nation_marks`');
nation_fresh();
check($sh > 0 && $far === [[$ga => 30, 81234 => 0], [$ga => 0, 81234 => 0]], 'a shut border counts against a gang behind it, and never against one with a player in it', $far);

/* joining */
$home = (int)$g['city'];
$db->exec('UPDATE `v4_resident_gangs` SET `near` = 60, `city` = 1 WHERE `gang` = ?', [$ga]);
$db->exec('UPDATE `users` SET `level` = 60, `money` = 200000 WHERE `userid` IN (' . implode(', ', array_slice($plain, 0, 60)) . ')');
$db->exec('UPDATE `v4_residents` SET `home` = 1 WHERE `userid` IN (' . implode(', ', array_slice($plain, 0, 60)) . ')');
$j = $plain[0];
$db->exec("UPDATE `v4_residents` SET `rival` = {$a} WHERE `userid` = {$j}");
for ($i = 0; $i < 30; $i++) {
    $turn($j);
}
check((int)$user($j)['gang'] === 0, 'nobody joins a gang their rival runs');
$db->exec("UPDATE `v4_residents` SET `rival` = 0 WHERE `userid` = {$j}");
$db->exec("UPDATE `users` SET `level` = 3 WHERE `userid` = {$j}");
for ($i = 0; $i < 30; $i++) {
    $turn($j);
}
check((int)$user($j)['gang'] === 0, 'nor one that does not take their level');
$db->exec("UPDATE `users` SET `level` = 60 WHERE `userid` = {$j}");
$db->exec('UPDATE `gangs` SET `gangRESPECT` = 400 WHERE `gangID` = ?', [$ga]);
$until(function () use ($turn, $plain): void {
    foreach (array_slice($plain, 0, 20) as $id) {
        $turn($id);
    }
}, fn (): bool => count($in($ga)) >= 3, 40);
for ($i = 0; $i < 5; $i++) {
    foreach (array_slice($plain, 0, 40) as $id) {
        (int)$user($id)['gang'] === 0 && $turn($id);
    }
}
check(count($in($ga)) <= MCC_GANG_START_ROOM - MCC_RESIDENT_GANG_KEEP && count($in($ga)) >= 2, 'they come by themselves, and leave two chairs for players', count($in($ga)));
$ids = $in($ga);
check((int)$x($ga)['members'] === count($ids) && $one('SELECT COUNT(*) FROM `v4_residents` WHERE `home` <> 1 AND `userid` IN (' . implode(', ', array_diff($ids, [$a])) . ')') === 0, 'the count is right, and they live where the hall is');

/* the books */
$j = array_values(array_diff($ids, [$a]))[0];
$db->exec("UPDATE `users` SET `money` = 200000 WHERE `userid` = {$j}");
$before = (int)$x($ga)['kitty'];
resident_club_pay($user($j));
$due = intdiv(resident_pocket(60), MCC_CLUB_DUES);
check((int)$x($ga)['kitty'] === $before + $due && (int)$user($j)['money'] === 200000 - $due && (int)$x($ga)['gangMONEY'] === 0, 'dues come out of a pocket and go to the kitty, never to the vault');
$keep = fn (int $gang): bool => $db->transaction(fn (): bool => $as((int)$x($gang)['gangPRESIDENT'], fn (): bool => resident_gang_keep($x($gang))));
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = ?, `rent_at` = ?, `broke` = 0 WHERE `gang` = ?', [2000, time() - 86400 - 10, $ga]);
check($keep($ga) && (int)$x($ga)['kitty'] === 0 && (int)$x($ga)['broke'] === 1 && !$keep($ga), 'a rent they cannot pay is remembered, and is asked for once a day', $x($ga));
$rent = resident_gang_rent(count($ids), 60);
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = ?, `rent_at` = ?, `near` = 60 WHERE `gang` = ?', [4 * $rent + 2 * MCC_GANG_ROOM_PRICE, time() - 86400 - 10, $ga]);
$db->exec('UPDATE `users` SET `level` = 60 WHERE `gang` = ?', [$ga]);
$keep($ga);
$g = $x($ga);
check((int)$g['gangCAPACITY'] === MCC_GANG_START_ROOM + 2 && (int)$g['kitty'] === 3 * $rent && (int)$g['gangMONEY'] === 0 && (int)$g['broke'] === 0, 'two more chairs cost what two chairs cost a player, and the vault is as empty as it was', $g);
// and players who fill it do not have their chairs bought for them
$full = (int)$x($ga)['gangCAPACITY'];
$guests = array_map('intval', array_column($db->all('SELECT `userid` FROM `users` WHERE `gang` = ? AND `userid` <> ? ORDER BY `userid`', [$ga, (int)$x($ga)['gangPRESIDENT']]), 'userid'));
$db->exec('UPDATE `users` SET `user_level` = 1 WHERE `userid` IN (' . implode(', ', $guests) . ')');
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = 5000000 WHERE `gang` = ?', [$ga]);
$db->exec('UPDATE `gangs` SET `gangCAPACITY` = ? WHERE `gangID` = ?', [count($guests) + 1, $ga]);
$keep($ga);
check(count($guests) >= 2 && (int)$x($ga)['gangCAPACITY'] === count($guests) + 1, 'their kitty buys no chairs for a crowd of players', $x($ga));
$db->exec('UPDATE `users` SET `user_level` = 0 WHERE `userid` IN (' . implode(', ', $guests) . ')');
$db->exec('UPDATE `gangs` SET `gangCAPACITY` = ? WHERE `gangID` = ?', [$full, $ga]);
$most = 1;
while (resident_gang_rent($most, 60) < $most * $due && $most < 5000) {
    $most++;
}
check($most > 30 && $most < 1000, 'the rent stops them somewhere, and not early', $most);
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = 0 WHERE `gang` = ?', [$ga]);

/* a vote */
$fill = function (int $gang, int $n) use ($db, $plain, $user, $in): array {
    $free = array_slice(array_values(array_filter($plain, fn (int $id): bool => (int)$user($id)['gang'] === 0)), 0, $n);
    $db->exec('UPDATE `gangs` SET `gangCAPACITY` = 40 WHERE `gangID` = ?', [$gang]);
    $db->exec('UPDATE `users` SET `gang` = ?, `level` = 60, `money` = 200000, `daysingang` = 20 WHERE `userid` IN (' . implode(', ', $free) . ')', [$gang]);
    $db->exec('UPDATE `v4_resident_gangs` SET `members` = ? WHERE `gang` = ?', [count($in($gang)), $gang]);
    return $free;
};
$crew = $fill($ga, 12);
$db->exec('UPDATE `users` SET `gang` = ?, `level` = 60, `daysingang` = 90 WHERE `userid` IN (2, 3)', [$ga]);
$db->exec('UPDATE `gangs` SET `gangVICEPRES` = 2 WHERE `gangID` = ?', [$ga]);
usort($crew, fn (int $m, int $n): int => resident_drive($n) <=> resident_drive($m));
$up = $crew[0];
$db->exec("UPDATE `users` SET `level` = 100 WHERE `userid` = {$up}");
sway_give($up, 200);
sway_give($a, -1000);
$db->exec("UPDATE `users` SET `level` = 1 WHERE `userid` = {$a}");
$db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` IN (' . implode(', ', array_slice($crew, 1)) . ')', [$a]);
$had = $one('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$ga]);
check($as($up, fn (): bool => resident_gang_vote($res($up), $user($up), $x($ga))) && (int)$x($ga)['gangPRESIDENT'] === $up && (int)$user($a)['gang'] === $ga, 'whoever has the people has the chair, and the one before them is still in the room', $x($ga));
check((int)$x($ga)['gangVICEPRES'] === 2 && (int)$user(2)['gang'] === $ga && (int)$user(3)['gang'] === $ga && $one('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$ga]) === $had, 'a player who holds an office keeps it, and nobody is put out');
check($noted('coup', $ga) === 1 && (int)$res($a)['rival'] === $up && abs((int)$x($ga)['chair_at'] - time()) < 60 && $x($ga)['charter'][1] === resident_charter_make((string)$res($up)['temper'], 1, 1)[1], 'it is on the record, it is not forgiven, and the gang deals the way its new president does');
$w = $crew[1];
$db->exec("UPDATE `v4_residents` SET `rival` = 0");
$db->exec("UPDATE `users` SET `level` = 1 WHERE `userid` = {$w}");
check(!$as($w, fn (): bool => resident_gang_vote($res($w), $user($w), $x($ga))) && $noted('vote', $ga) === 0, 'nobody calls a vote they are sure to lose');
$db->exec("UPDATE `users` SET `level` = 100 WHERE `userid` = {$w}");
sway_give($w, 200);
$db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` IN (' . implode(', ', array_diff($crew, [$w, $up])) . ')', [$w]);
$db->exec('UPDATE `users` SET `money` = 0 WHERE `gang` = ? AND `user_level` = 0', [$ga]);
check($as($w, fn (): bool => resident_gang_vote($res($w), $user($w), $x($ga))) && (int)$x($ga)['gangPRESIDENT'] === $up && $noted('vote', $ga) === 1 && $noted('split', $ga) === 0, 'and whoever is not liked does not get it');

/* walking out */
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = ?', [$ga, $w]);
$with = array_slice(array_values(array_diff($crew, [$w, $up])), 0, 6);
check(!$as($w, fn (): bool => resident_gang_walk($res($w), $user($w), $x($ga), $with, 'vote')) && (int)$user($w)['gang'] === $ga && count(array_intersect($with, $in($ga))) === 6, 'without the price of a gang between them nobody goes anywhere');
$db->exec('UPDATE `users` SET `money` = 200000 WHERE `userid` IN (' . implode(', ', [$w, ...$with]) . ')');
resident_club_set($w, ['saved' => MCC_GANG_PRICE]);
$ok = $as($w, fn (): bool => resident_gang_walk($res($w), $user($w), $x($ga), $with, 'vote'));
$gw = (int)$user($w)['gang'];
$n = count($in($gw));
check($ok && $gw !== $ga && $gw > 0 && $n === 7 && (int)$x($gw)['gangPRESIDENT'] === $w && (int)$x($gw)['gangCAPACITY'] >= $n, 'with it, six go along', [$gw, $n]);
check((int)$x($gw)['kitty'] === MCC_GANG_PRICE + 7 * 100000 - MCC_GANG_PRICE - ((int)$x($gw)['gangCAPACITY'] - MCC_GANG_START_ROOM) * MCC_GANG_ROOM_PRICE && (int)$x($gw)['gangMONEY'] === 0, 'for the price of a gang and of every chair over five, out of their own pockets', $x($gw));
check((int)$x($ga)['foe'] === $gw && (int)$x($gw)['foe'] === $ga && $noted('split', $gw) === 1 && (int)$user(2)['gang'] === $ga, 'the two gangs have something to settle, and the players stay where they are');

/* wars for a reason */
$third = [];
foreach ([$b, $c] as $id) {
    resident_club_set($id, ['saved' => MCC_GANG_PRICE]);
    $until(fn () => $turn($id), fn (): bool => (int)$user($id)['gang'] > 0 && (int)$x((int)$user($id)['gang'])['gangPRESIDENT'] === $id);
    $third[] = (int)$user($id)['gang'];
    $fill(end($third), 6);
}
check((int)$x($third[0])['gangPRESIDENT'] === $b && (int)$x($third[1])['gangPRESIDENT'] === $c, 'two more open their doors');
$db->exec('UPDATE `gangs` SET `gangRESPECT` = 100');
$db->exec('UPDATE `users` SET `level` = 60 WHERE `gang` > 0 AND `user_level` = 0');
$db->exec('UPDATE `v4_resident_gangs` SET `near` = 60, `members` = 7');
$db->exec('UPDATE `users` SET `gang` = 0 WHERE `userid` IN (2, 3)');
$db->exec('DELETE FROM `v4_gang_left`');
check($as($w, fn (): bool => resident_gang_feud($gw, $w)) && $one('SELECT COUNT(*) FROM `gangwars` WHERE `warDECLARER` = ? AND `warDECLARED` = ?', [$gw, $ga]) === 1, 'those who walked out go for those they walked out on', $db->all('SELECT * FROM `gangwars`'));
check(str_contains((string)$db->value("SELECT `line` FROM `v4_power_log` WHERE `kind` = 'war' ORDER BY `id` DESC LIMIT 1"), 'walked out') && isset(resident_gangs_fighting()[$gw], resident_gangs_fighting()[$ga]) && count(resident_gangs_fighting()) === 2, 'and everybody knows why');
$war = $one('SELECT MAX(`warID`) FROM `gangwars`');
$db->exec('UPDATE `v4_wars` SET `b_score` = 40, `a_score` = 10, `ends` = 1 WHERE `id` = ?', [$war]);
gang_wars_settle([$gw]);
$was = sway_of($w);
$keep($gw);
$keep($ga);
$keep($gw);
check((int)$x($gw)['form'] === -1 && (int)$x($ga)['form'] === 1 && (int)$x($gw)['foe'] === $ga && $x($gw)['foe_why'] === 'lost' && (int)$x($ga)['foe'] === 0 && sway_of($w) === max(0, $was - 10), 'losing is remembered once, winning settles it', [$x($gw), $x($ga)]);
check($noted('won', $ga) === 1 && $noted('won', $gw) === 0, 'and the record has it once');
$db->transaction(function () use ($db): void {
    for ($i = 0; $i < 150; $i++) {
        $db->insert('v4_resident_gangs', ['gang' => 80000 + $i, 'charter' => "f{$i}", 'city' => 1, 'made' => 1]);
    }
    check(resident_wars_most() >= 30, 'a hundred and fifty gangs may have thirty wars', resident_wars_most());
    $db->exec('DELETE FROM `v4_resident_gangs` WHERE `gang` >= 80000');
});
$src = (string)file_get_contents('engine/mods/ResidentWars.php');
check(str_contains($src, 'resident_wars() < $most - intdiv($most, 10)'), 'of which three are kept for whoever has a reason (UnderworldAims.php)');
check(resident_wars_most() === MCC_RESIDENT_WARS, 'and a handful three');

/* one goes in with another */
$small = $third[0];
[$big, $sb] = [$third[1], $b];
$db->exec('UPDATE `users` SET `gang` = 0 WHERE `gang` = ? AND `userid` NOT IN (?)', [$small, $sb]);
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 3', [$small]);
$db->exec("UPDATE `v4_resident_gangs` SET `members` = 1, `made` = 1, `kitty` = 4321, `near` = 60 WHERE `gang` = ?", [$small]);
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = 1000, `broke` = 0, `foe` = 0 WHERE `gang` <> ?', [$small]);
for ($i = 0; $i < 60; $i++) {
    resident_gang_merge($small);
}
check($x($small) !== null, 'never with a player in it');
$db->exec('UPDATE `users` SET `gang` = 0 WHERE `userid` = 3');
$were = array_column($db->all('SELECT `gang`, `members` FROM `v4_resident_gangs`'), 'members', 'gang');
$db->exec('UPDATE `v4_resident_gangs` SET `members` = IF(`gang` = ?, 2, ?)', [$small, MCC_CLUB_FULL]);          // two, for the last one of all may turn out the light instead
for ($i = 0; $i < 60; $i++) {
    resident_gang_merge($small);
}
check($x($small) !== null, 'nor with one that has all the people it can know');
foreach ($were as $id => $n) {
    $db->exec('UPDATE `v4_resident_gangs` SET `members` = ? WHERE `gang` = ?', [$n, $id]);
}
$until(function () use ($db, $small): void {                 // on a round of its own, the way it happens
    $db->exec('UPDATE `v4_resident_gangs` SET `due` = IF(`gang` = ?, 1, ?), `feud` = ?, `rent_at` = ?', [$small, time() + 9999, time() + 9999, time() - 86400 - 5]);
    $m = ['form' => time(), 'fell' => time()];
    resident_gangs_round($m);
}, fn (): bool => $x($small) === null);
$into = (int)$user($sb)['gang'];
check($x($small) === null && $into > 0 && (int)$x($into)['kitty'] >= 1000 && (int)$x($into)['kitty'] <= 5321 && $noted('merged', $into) === 1 && $one('SELECT COUNT(*) FROM `gangs` WHERE `gangID` = ?', [$small]) === 0 && resident_club($sb)['rest'] > time() + 29 * 86400, 'by itself it goes in with a bigger one, kitty and all', [$into, $x($into)]);

/* a player inherits a gang, not its money */
$db->exec('UPDATE `users` SET `gang` = 0 WHERE `gang` = ? AND `userid` <> ?', [$gw, $w]);
$db->exec('UPDATE `users` SET `gang` = ?, `daysingang` = 50, `laston` = ? WHERE `userid` = 2', [$gw, time()]);
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = 9000000 WHERE `gang` = ?', [$gw]);
resident_gang_fold($gw, true);
$left = $db->row('SELECT * FROM `gangs` WHERE `gangID` = ?', [$gw]);
check((int)$left['gangPRESIDENT'] === 2 && (int)$left['gangMONEY'] === 0 && $x($gw) === null && !resident_marked(gang_plain($left['gangNAME'])) && $noted('left', $gw) === 1, 'the player who is left has the gang, and the kitty has gone with the residents', $left);
$db->exec('UPDATE `users` SET `gang` = 0 WHERE `userid` = 2');
$db->exec('DELETE FROM `gangs` WHERE `gangID` = ?', [$gw]);

/* influence */
$big = ['gang' => $ga, 'city' => 1, 'members' => 40];
check(resident_turf_most($big) === MCC_RESIDENT_TURF_BIG[1] && resident_turf_most(['members' => 9] + $big) === MCC_RESIDENT_TURF && resident_turf_most(['members' => 15] + $big) === MCC_RESIDENT_TURF + 10, 'a big gang is felt more in a city of its own');
$db->run('INSERT INTO `v3_turf` (`city`, `gang`, `week`, `points`) VALUES (1, 55555, ?, ?)', [turf_week(), MCC_TURF_MIN_POINTS]);
check(resident_turf_most($big) === MCC_RESIDENT_TURF_BIG[1], 'what a gang that has closed had gathered is in nobody\'s way');
$db->insert('gangs', ['gangID' => 55555, 'gangNAME' => 'The Foothold', 'gangDESC' => '', 'gangPREF' => '', 'gangSUFF' => '', 'gangAMENT' => '', 'gangPRESIDENT' => 2, 'gangVICEPRES' => 2, 'gangCAPACITY' => 5]);
check(resident_turf_most($big) === MCC_RESIDENT_TURF, 'and no more than a small one where players have a foothold');
$db->exec('DELETE FROM `gangs` WHERE `gangID` = 55555');

/* how much of it at once */
$db->exec('UPDATE `v4_resident_gangs` SET `feud` = ?, `due` = 1', [time() + 86400]);
$left = $one('SELECT COUNT(*) FROM `v4_resident_gangs`');
$m = ['form' => time(), 'fell' => time()];
for ($i = 0; $i < $left; $i++) {                         // one a round at the very least, however slow the machine
    resident_gangs_round($m);
}
check($left > 0 && $one('SELECT COUNT(*) FROM `v4_resident_gangs` WHERE `due` = 1') === 0, 'everybody who is due has their turn');
$db->transaction(function () use ($db, $ga, $one): void {
    $g = $db->row('SELECT * FROM `gangs` WHERE `gangID` = ?', [$ga]);
    $db->exec('UPDATE `v4_resident_gangs` SET `due` = ?', [time() + 9999]);
    for ($i = 0; $i < 30; $i++) {
        $id = $db->insert('gangs', ['gangID' => null, 'gangNAME' => "Extra {$i} (residents)"] + $g);
        $db->insert('v4_resident_gangs', ['gang' => $id, 'charter' => "e{$i}", 'city' => 1, 'made' => 1, 'due' => 1]);
    }
    $m = ['form' => time(), 'fell' => time()];
    resident_gangs_round($m);
    $did = 30 - $one('SELECT COUNT(*) FROM `v4_resident_gangs` WHERE `due` = 1');
    check($did >= 1 && $did <= MCC_RESIDENT_GANG_BATCH, 'and never more than its share, when they are many', $did);
    $db->exec('DELETE FROM `gangs` WHERE `gangNAME` LIKE \'Extra %\'');
    $db->exec("DELETE FROM `v4_resident_gangs` WHERE `charter` LIKE 'e%' AND `charter` <> 'eels'");
});

/* the list for other pages, and going away */
$top = resident_gangs_top(3);
check(count($top) >= 1 && array_keys($top[0]) === ['gang', 'name', 'members', 'respect', 'president', 'president_name', 'city', 'city_name', 'money', 'won', 'since', 'chair_since'] && $top[0]['respect'] + 4 * $top[0]['members'] >= end($top)['respect'] + 4 * end($top)['members'], 'the strongest, strongest first', $top[0] ?? null);
resident_club_set($a, ['saved' => 5]);
resident_depart($a);
check($one('SELECT COUNT(*) FROM `v4_resident_club` WHERE `userid` = ?', [$a]) === 0, 'somebody who leaves the city leaves no tin behind');
check($one('SELECT SUM(`money`) FROM `users` WHERE `user_level` <> 0') === $money && $one('SELECT SUM(`crystals`) FROM `users` WHERE `user_level` <> 0') === $gold, 'and in all this no player is a dollar richer or poorer');

/* the upgrade, again */
$n = $one('SELECT COUNT(*) FROM `v4_resident_gangs`');
foreach (require 'engine/schema/424-gangs-rise.php' as $sql) {
    preg_match('/^(ALTER|CREATE)/', $sql) ? $db->change_table($sql) : $db->run($sql);
}
check($one('SELECT COUNT(*) FROM `v4_resident_gangs`') === $n, 'the upgrade can be run twice');

echo $failed === 0 ? "\nall good\n" : "\n{$failed} failed\n";
exit($failed === 0 ? 0 : 1);
