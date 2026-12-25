<?php
/**
 * LMCodes: residents, below the pages: crimes, cells and prices on heads. tests/v4/resident_crime.py runs this against a fresh game:  php tests/v4/resident_crime_engine.php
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

$db->exec('UPDATE `users` SET `laston` = 0');
$db->exec("UPDATE `settings` SET `conf_value` = '30' WHERE `conf_name` = 'resident_target'");
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
$db->exec('DELETE FROM `v3_perk_uses`');
resident_move_in(30);
check($here() === 30, 'thirty live here');
$db->exec('UPDATE `v4_residents` SET `home` = 1, `starts` = ?', [(int)date('G')]);
$db->exec('UPDATE `users` SET `location` = 1, `level` = 10, `maxhp` = 550, `hp` = 550, `exp` = 0, `energy` = `maxenergy` WHERE `user_level` = 0');
$db->exec('UPDATE `users` SET `laston` = 0');
$db->exec("UPDATE `settings` SET `conf_value` = '30' WHERE `conf_name` = 'resident_target'");
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
$db->exec('DELETE FROM `v3_perk_uses`');
resident_move_in(30);
check($here() === 30, 'thirty live here');
$fresh = function () use ($db): void {
    $db->exec('UPDATE `v4_residents` SET `home` = 1, `starts` = ?, `rival` = 0, `doing` = \'\', `did_at` = 0', [(int)date('G')]);
    $db->exec('UPDATE `users` SET `location` = 1, `level` = 10, `maxhp` = 550, `hp` = 550, `exp` = 0, `crimexp` = 0, `gang` = 0, `jail` = 0, `jail_reason` = \'\', `hospital` = 0, `money` = 8000, `crystals` = 0, `maxbrave` = 23, `brave` = 23, `maxenergy` = 30, `energy` = 30 WHERE `user_level` = 0');
};
$fresh();
$ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
$booked = fn (string $kind, string $what = 'n'): int => $one("SELECT `{$what}` FROM `v4_resident_book` WHERE `day` = ? AND `kind` = ?", [date('Y-m-d'), $kind]);
$crimes = $db->all('SELECT `crimeID`, `crimePERCFORM`, `crimeJAILTIME` FROM `crimes`');
$odds = fn (string $f) => $db->exec('UPDATE `crimes` SET `crimePERCFORM` = ?', [$f]);
$crime = fn (int $id): bool => resident_as($user($id), fn () => $db->transaction(fn () => resident_crime($user($id))));

// ---- crimes
$quiet = ['v4_heat', 'v4_crime_streak', 'v4_crime_mastery', 'v3_progress', 'v4_wire', 'events', 'v4_cases', 'v4_bests', 'inventory'];
$count = function () use ($db, $quiet): array {
    $out = [];
    foreach ($quiet as $t) {
        if ($db->value('SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$t]) !== null) {
            $out[$t] = (int)$db->value("SELECT COUNT(*) FROM `{$t}`");
        }
    }
    return $out + ['first' => (int)$db->value('SELECT COUNT(*) FROM `v4_first_arrest`')];
};
$before = $count();
$odds('100');
$a = $ids[0];
$db->exec('UPDATE `users` SET `money` = 1000 WHERE `userid` = ?', [$a]);
$did = $crime($a);
$u = $user($a);
$paid = (int)$u['money'] - 1000;
check($did && $paid > 0 && $paid <= intdiv(resident_pocket(10), 6) && (int)$u['brave'] < 23 && (int)$u['crimexp'] > 0, 'a crime costs brave and pays no more than a shift does', [$paid, $u['brave']]);
check(abs((float)$u['exp'] - resident_exp_turn(10)) < 1 && (int)$u['crystals'] === 0 && (int)$u['jail'] === 0, 'teaches what a shift does, and brings no gold', $u['exp']);
check($booked('crimes', 'money') === $paid, 'and is in the book');
$most = 0;
for ($i = 0; $i < 25; $i++) {
    $db->exec('UPDATE `users` SET `brave` = 23 WHERE `userid` = ?', [$a]);
    $crime($a);
    resident_as($user($a), fn () => resident_shift($user($a)));
    $most = max($most, (int)$user($a)['money']);
}
check($most <= resident_pocket(10) + 2 * intdiv(resident_pocket(10), 6) + 2, 'crimes and wages together do not fill more than their pocket', $most);
$db->exec('UPDATE `users` SET `brave` = 0 WHERE `userid` = ?', [$a]);
check(!$crime($a), 'without brave there is no crime');
foreach (['0' => 'a crime with no chance', 'LEVEL +* 2' => 'a sum that cannot be worked out'] as $f => $what) {
    $odds((string)$f);
    $db->exec('UPDATE `users` SET `brave` = 23 WHERE `userid` = ?', [$a]);
    check(!$crime($a) && (int)$user($a)['brave'] === 23, "{$what} is left alone, and costs nothing");
}
$odds('1');
$stay = [];
$in = 0;
foreach ([1, 10, 35, 60, 100] as $level) {
    $db->exec('UPDATE `users` SET `level` = ?, `brave` = 3 + 2 * ? WHERE `userid` = ?', [$level, $level, $a]);
    for ($i = 0; $i < 16; $i++) {
        $db->exec('UPDATE `users` SET `jail` = 0, `brave` = 3 + 2 * `level` WHERE `userid` = ?', [$a]);
        $crime($a);
        if (($j = (int)$user($a)['jail']) > 0) {
            $stay[] = $j;
            $in++;
        }
    }
}
check($in > 15 && $in < 65 && min($stay) >= 15 && max($stay) <= 120, 'half of those who are caught go inside, for between a quarter of an hour and two hours', [$in, $stay]);
check($booked('jailed') === $in && $one("SELECT COUNT(*) FROM `v4_resident_news` WHERE `kind` = 'jail' AND `a` = ?", [$a]) === $in, 'which is in the book, and in the story book');
$after = $count();
check($before === $after, 'and none of it is on the Wire, or adds heat, a case, a first arrest, a record or a thing in a pocket', [$before, $after]);
$db->insert('v4_fights', ['attacker' => 2, 'defender' => $a, 'state' => 'on', 'a_hp' => 1, 'a_max' => 1, 'd_hp' => 1, 'd_max' => 1, 'tell' => '', 'kit' => '{}', 'log' => '[]', 'started' => time(), 'acted' => time()]);
$jailed = 0;
for ($i = 0; $i < 20; $i++) {
    $db->exec('UPDATE `users` SET `jail` = 0, `brave` = 200 WHERE `userid` = ?', [$a]);
    $crime($a);
    $jailed += (int)$user($a)['jail'];
}
check($jailed === 0, 'nobody is taken away in the middle of a fight with a player');
$db->exec('DELETE FROM `v4_fights`');

resident_jailed(3, 50, 'Never');
check((int)$user(3)['jail'] === 0, 'and nothing here can put a player away');
$db->exec("DELETE FROM `v4_resident_book` WHERE `kind` = 'jailed'");

// a whole turn of it
$fresh();
$odds('100');
$was = $GLOBALS['mcc_resident_does'];
$GLOBALS['mcc_resident_does'] = ['crime' => ['odds' => 1000000] + $was['crime']];
$db->exec('UPDATE `users` SET `brave` = 23, `energy` = 0 WHERE `userid` = ?', [$a]);
resident_turn($a);
$r = $db->row('SELECT * FROM `v4_residents` WHERE `userid` = ?', [$a]);
check($r['doing'] === 'crime' && resident_doing($r) === 'Out on a job', 'it is something they do with a turn, and their profile says so', $r);
$GLOBALS['mcc_resident_does'] = $was;
check($was['crime']['odds']['nurse'] === 0 && $was['crime']['odds']['organ'] === 0 && $was['crime']['odds']['cards'] > $was['crime']['odds'][''], 'the card player more than most, and the night nurse never');

// ---- friends
$fresh();
$gang = $db->insert('gangs', ['gangNAME' => 'The Testers (residents)', 'gangDESC' => '', 'gangPREF' => 'T', 'gangSUFF' => '', 'gangRESPECT' => 100, 'gangPRESIDENT' => $ids[1], 'gangVICEPRES' => $ids[1], 'gangCAPACITY' => 9]);
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` IN (?, ?, 2)', [$gang, $ids[1], $ids[2]]);
$spring = fn (): bool => resident_as($user($ids[1]), fn () => $db->transaction(fn () => resident_spring($user($ids[1]))));
$db->exec('UPDATE `users` SET `jail` = 60 WHERE `userid` = 2');
check(!$spring() && (int)$user(2)['jail'] === 60, 'they do not try for a player');
$db->exec('UPDATE `users` SET `jail` = 60 WHERE `userid` = ?', [$ids[2]]);
$db->exec('UPDATE `v4_residents` SET `did_at` = ? WHERE `userid` = ?', [time() - 1100, $ids[2]]);
check(!$spring() && (int)$user($ids[1])['energy'] === 30, 'nor for a friend in the first twenty minutes, which are for players');
$db->exec('UPDATE `v4_residents` SET `did_at` = ? WHERE `userid` = ?', [time() - 1300, $ids[2]]);
[$out, $caught, $odd] = [0, 0, 0];
for ($i = 0; $i < 60; $i++) {
    $db->exec('UPDATE `users` SET `jail` = IF(`userid` = ?, 60, 0), `energy` = 30 WHERE `userid` IN (?, ?)', [$ids[2], $ids[1], $ids[2]]);
    $spring();
    [$me, $them] = [$user($ids[1]), $user($ids[2])];
    if ((int)$them['jail'] === 0 && (int)$me['jail'] === 0) {
        $out++;
    } elseif ((int)$them['jail'] === 60 && (int)$me['jail'] >= 15 && (int)$me['jail'] <= 45 && str_starts_with($me['jail_reason'], 'Caught trying to bust out')) {
        $caught++;
    } else {
        $odd++;
    }
    $odd += (int)$me['energy'] === 30 - MCC_BUST_ENERGY ? 0 : 1;
}
check($out > 10 && $caught > 15 && $odd === 0, 'after that it works some of the time, and the rest of the time there are two of them inside', [$out, $caught, $odd]);
check($booked('sprung') === $out && (int)$user(2)['jail'] === 60, 'and is in the book');
$db->exec('DELETE FROM `gangs` WHERE `gangID` = ?', [$gang]);
$db->exec('UPDATE `users` SET `gang` = 0, `jail` = 0');

// ---- busting them
$GLOBALS['userid'] = 2;
$bust = function (int $who, int $crimexp = 100000000) use ($db, $user): array {
    $db->exec('UPDATE `users` SET `jail` = 30 WHERE `userid` = ?', [$who]);
    for ($i = 0; $i < 60; $i++) {                                        // a certain bust is 94 in a hundred
        $db->exec('UPDATE `users` SET `jail` = 0, `energy` = 100, `crimexp` = ? WHERE `userid` = 2', [$crimexp]);
        $GLOBALS['ir'] = $user(2);
        $said = jail_bust(2, $who);
        if ((int)$user($who)['jail'] === 0) {
            break;
        }
    }
    return [(int)$user(2)['crimexp'] - $crimexp, $said];
};
$db->exec('UPDATE `users` SET `level` = 3 WHERE `userid` = 2');
$db->exec('UPDATE `users` SET `level` = 100 WHERE `userid` = ?', [$ids[3]]);
$db->exec('UPDATE `users` SET `level` = 2 WHERE `userid` = ?', [$ids[4]]);
$got = [$bust($ids[3])[0], $bust($ids[4])[0]];
check($got === [15, 10], 'busting a resident is worth their level or your own, whichever is the lower', $got);
// failing uses none of the day's three
$db->exec('UPDATE `users` SET `jail` = 30 WHERE `userid` = ?', [$ids[3]]);
for ($i = 0; $i < 10; $i++) {
    $db->exec('UPDATE `users` SET `jail` = 0, `energy` = 100, `crimexp` = 1, `level` = 3 WHERE `userid` = 2');
    $GLOBALS['ir'] = $user(2);
    $db->exec('UPDATE `users` SET `jail` = 30 WHERE `userid` = ?', [$ids[3]]);
    jail_bust(2, $ids[3]);
}
check(perk_used_today(2, 'bust_resident') <= 3, 'and failing does not use up the day', perk_used_today(2, 'bust_resident'));
$db->exec("UPDATE `v3_perk_uses` SET `uses` = 2 WHERE `userid` = 2 AND `perk` = 'bust_resident'");
[$third] = $bust($ids[3]);
[$fourth, $said] = $bust($ids[3]);
$more = array_sum(array_map(fn (int $i): int => $bust($ids[$i])[0], range(3, 12)));
check($third === 15 && $fourth === 0 && $more === 0 && str_contains($said, 'You have learned all'), 'after three in a day it teaches nothing more, and says so', [$third, $fourth, $more]);
check((int)$user($ids[3])['jail'] === 0, 'though they do get out');
$db->exec('UPDATE `users` SET `level` = 40 WHERE `userid` = 3');
check($bust(3)[0] === 200, 'a real prisoner is worth what they always were');
$db->exec('UPDATE `users` SET `jail` = 30 WHERE `userid` = ?', [$ids[3]]);
$db->exec('UPDATE `users` SET `jail` = 0, `energy` = 100, `crimexp` = 0 WHERE `userid` = 2');
$GLOBALS['ir'] = $user(2);
$said = jail_bust(2, $ids[3]);
check(str_contains($said, 'Not a chance') && (int)$user(2)['energy'] === 100 && (int)$user(2)['jail'] === 0 && (int)$user($ids[3])['jail'] === 30, 'with no chance at all it is refused, before it costs any energy or a night in the cells');
$db->exec('DELETE FROM `events`');
event_add($ids[5], "<a href='viewuser.php?u=2'>player1</a> signed for you, and the clerk has opened the door. You owe nobody anything.");
resident_remember($db->row('SELECT * FROM `v4_residents` WHERE `userid` = ?', [$ids[5]]), $user($ids[5]));
$bond = resident_bond_of($ids[5], 2);
check($bond['note'] === 'freed' && (int)$bond['standing'] === 2, 'they remember who signed for them at midwinter', $bond);

// ---- prices
$fresh();
$db->exec('DELETE FROM `attacklogs`');
$db->exec('DELETE FROM `v3_bounties`');
$beat = fn (int $by, int $who, int $ago = 60): int => $db->insert('attacklogs', ['attacker' => $by, 'attacked' => $who, 'result' => 'won', 'time' => time() - $ago, 'stole' => -1, 'attacklog' => '']);
$open = fn (): int => $one("SELECT COUNT(*) FROM `v3_bounties` WHERE `status` = 'open'");
$db->exec("UPDATE `v4_residents` SET `temper` = 'hot'");
check(resident_price() === 0 && $open() === 0, 'nobody puts up a price without a reason');
$db->exec('UPDATE `v4_residents` SET `rival` = 2 WHERE `userid` = ?', [$ids[0]]);
$db->exec('UPDATE `users` SET `level` = 20 WHERE `userid` = 2');
$beat(2, $ids[0]);
check(resident_price() === 0 && $open() === 0, 'and never on a player, whatever the player did');
$db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` = ?', [$ids[1], $ids[0]]);
$beat($ids[1], $ids[0], 5 * 86400);
check(resident_price() === 0, 'nor over something that was a week ago');
$beat($ids[1], $ids[0]);
$db->exec('UPDATE `users` SET `level` = 9 WHERE `userid` = ?', [$ids[1]]);
check(resident_price() === 0, 'nor on anybody below level ten');
$db->exec('UPDATE `users` SET `level` = 10 WHERE `userid` = ?', [$ids[1]]);
$db->exec("UPDATE `v4_residents` SET `temper` = 'kind' WHERE `userid` = ?", [$ids[0]]);
check(resident_price() === 0, 'and the good-natured let it go');
$db->exec("UPDATE `v4_residents` SET `temper` = 'proud' WHERE `userid` = ?", [$ids[0]]);
$db->exec('UPDATE `users` SET `money` = 1099 WHERE `userid` = ?', [$ids[0]]);
check(resident_price() === 0 && (int)$user($ids[0])['money'] === 1099, 'as do those who cannot pay for it');
$db->exec('UPDATE `users` SET `money` = 8000 WHERE `userid` = ?', [$ids[0]]);
$b = resident_price() === $ids[0] ? $db->row("SELECT * FROM `v3_bounties` WHERE `status` = 'open'") : null;
check($b !== null && (int)$b['target'] === $ids[1] && (int)$b['amount'] === 1000 && $b['reason'] === 'beat' && (int)$b['anonymous'] === 0 && (int)$user($ids[0])['money'] === 6900 && (int)$b['ends'] <= time() + 4 * 86400, 'a price goes up in their own name, with the reason, and out of their own pocket', $b);
check($booked('prices', 'money') === -100 && $one("SELECT COUNT(*) FROM `v4_resident_news` WHERE `kind` = 'price' AND `big` = 2 AND `b` = ?", [$ids[1]]) === 1, 'the fee is in the book, and the story in the other one');
check(resident_price() === 0, 'one each');
for ($i = 2; $i < 24; $i += 2) {
    $db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` = ?', [$ids[$i + 1], $ids[$i]]);
    $beat($ids[$i + 1], $ids[$i]);
}
for ($i = 0; $i < 12; $i++) {
    resident_price();
}
check($open() === MCC_RESIDENT_PRICES && $one("SELECT COUNT(DISTINCT `target`) FROM `v3_bounties` WHERE `status` = 'open'") === MCC_RESIDENT_PRICES && $one("SELECT COUNT(*) FROM `v3_bounties` AS `b` INNER JOIN `users` AS `u` ON `u`.`userid` = `b`.`target` WHERE `u`.`user_level` <> 0") === 0, 'never more than six in the game, on six residents', $open());
$say = array_map(fn (string $n): string => bounty_quote(['reason' => 'beat', 'reason_n' => 1, 'anonymous' => 0, 'username' => $n]), ['Ann (resident)', 'Bob (resident)', 'Cy (resident)', 'Di (resident)', 'Ed (resident)', 'Flo (resident)', 'player']);
$words = array_map(fn (string $s): string => explode('&#8221;', $s)[0], $say);
check(count(array_unique(array_slice($words, 0, 6))) >= 3 && str_contains($words[6], 'They put me in hospital once.'), 'they do not all give the reason in the same words', $say);
$m = [];
check(isset($GLOBALS['mcc_resident_steps']['price']), 'and it is part of the residents\' own minute');

// being paid for one
check(resident_price_amount(10) === 1000 && resident_price_amount(100) === intdiv(resident_cap(100), 6), 'the price goes by the level of the hunted');
$db->exec('DELETE FROM `v3_bounties`');
$db->exec('DELETE FROM `v3_progress`');
$db->exec('DELETE FROM `v4_resident_sales`');
$db->exec('UPDATE `users` SET `level` = 20, `money` = 0, `hospital` = 0, `jail` = 0 WHERE `userid` = 2');       // residents pay them 10,500 a day at most
$price = fn (int $target, int $placer, int $amount): int => $db->insert('v3_bounties', ['target' => $target, 'placer' => $placer, 'amount' => $amount, 'anonymous' => 0, 'placed' => time(), 'status' => 'open', 'ends' => time() + 9999]);
$row = fn (int $id): array => $db->row('SELECT * FROM `v3_bounties` WHERE `id` = ?', [$id]);
$score = fn (): int => $one("SELECT COALESCE(SUM(`amount`), 0) FROM `v3_progress` WHERE `userid` = 2 AND `stat` = 'bounties'");
$GLOBALS['ir'] = $user(2);
fight_win($user(2), $ids[20], 'leave');                                   // the first win of all has a reward of its own
$db->exec('UPDATE `users` SET `money` = 0 WHERE `userid` = 2');
$p1 = $price($ids[1], $ids[0], 2000);
$db->exec('UPDATE `users` SET `hp` = 550 WHERE `userid` = ?', [$ids[1]]);
$GLOBALS['ir'] = $user(2);
$did = fight_win($user(2), $ids[1], 'hospitalise');
check($row($p1)['status'] === 'collected' && (int)$user(2)['money'] === 2000 && str_contains(implode(' ', $did['notes']), 'you are paid $2,000'), 'a player who puts them in hospital is paid', $did['notes'] ?? $did);
check($one('SELECT `spent` FROM `v4_resident_sales` WHERE `userid` = 2') === 6000 && $booked('bounties', 'money') === 2000, 'three times over out of what residents pay them in a day');
check($score() === 0, 'and it counts towards nothing');
$p2 = $price($ids[3], $ids[0], 2000);
$db->exec('UPDATE `users` SET `hp` = 550 WHERE `userid` = ?', [$ids[3]]);
$did = fight_win($user(2), $ids[3], 'hospitalise');
check($row($p2)['status'] === 'open' && (int)$user(2)['money'] === 2000 && str_contains(implode(' ', $did['notes']), 'The poster stays up'), 'more than is left of it is not paid, the poster stays up, and they are told', $did['notes'] ?? $did);
$p3 = $price($ids[3], 3, 5000);
$got = bounty_collect(2, $ids[3], 'player1');
check($got === ['count' => 1, 'total' => 5000, 'left' => 1] && $row($p3)['status'] === 'collected' && $row($p2)['status'] === 'open' && $score() === 1, 'what a player put up on the same head is paid all the same, and counts', [$got, $score()]);
$db->exec('DELETE FROM `v4_resident_sales`');
$db->exec('UPDATE `users` SET `money` = 0 WHERE `userid` = 2');
for ($i = 0; $i < 40; $i++) {
    $price($ids[4], $ids[5], 1000);
    bounty_collect(2, $ids[4], 'player1');
}
check((int)$user(2)['money'] === 3000 && (int)$user(2)['money'] <= intdiv(resident_cap(20), 3), 'however many there are, it is never more than a third of what residents pay for goods', $user(2)['money']);
$db->exec("DELETE FROM `v3_bounties`");
$db->exec('UPDATE `users` SET `location` = 1');
$price($ids[4], $ids[5], 9000);
check(mission_facts(2, 20)['bounties'] === 0, 'nobody is sent on a mission for one of these');
$price($ids[6], 3, 1000);
check(mission_facts(2, 20)['bounties'] === 1, 'only for one that will count');
$list = bounty_hitlist();
check(count($list) === 2 && (int)$list[0]['target'] === $ids[6] && (int)$list[1]['total'] === 9000, 'those a player wants found come first on the board', array_column($list, 'target'));

// seen off by other residents: a story, but not one straight onto the Wire
$wire = $one('SELECT COUNT(*) FROM `v4_wire`');
$db->exec('UPDATE `users` SET `level` = 10, `money` = 0 WHERE `userid` IN (?, ?)', [$ids[5], $ids[4]]);
for ($i = 10; $i < 15; $i++) {
    $db->transaction(fn () => bounty_seen_off($user($ids[$i]), $user($ids[4])));
}
check($one("SELECT COUNT(*) FROM `v3_bounties` WHERE `status` = 'outlived'") === 1 && (int)$user($ids[5])['money'] === 9000 && $one('SELECT COUNT(*) FROM `v4_wire`') === $wire && $one("SELECT COUNT(*) FROM `v4_resident_news` WHERE `text` LIKE 'has outlived%'") === 1, 'a price that is outlived goes back to whoever put it up');
$mine = $price($ids[4], 3, 5000);
$db->exec('UPDATE `v3_bounties` SET `purse` = 250, `purse_all` = 250 WHERE `id` = ?', [$mine]);
for ($i = 10; $i < 16; $i++) {
    $db->transaction(fn () => bounty_seen_off($user($ids[$i]), $user($ids[4])));
}
check($row($mine)['status'] === 'open' && (int)$row($mine)['purse'] === 250 && (int)$row($mine)['seen_off'] === 0, 'but residents who lose to one another do not wear down a price a player has paid for', $row($mine));
$db->exec("DELETE FROM `v3_bounties`");
$db->exec('UPDATE `users` SET `money` = 100 WHERE `userid` = ?', [$ids[5]]);
$price($ids[4], $ids[5], 1000);
resident_depart($ids[4]);
check($open() === 0 && (int)$user($ids[5])['money'] === 1100, 'and one on somebody who leaves the city comes down');
$db->exec('UPDATE `users` SET `money` = 50000 WHERE `userid` = 3');
check(str_contains((string)bounty_place(3, $ids[4], 5000), 'has left the city') && $open() === 0 && (int)$user(3)['money'] === 50000, 'nor does a new one go up on them, at any price', $user(3)['money']);
foreach ($ids as $i => $id) {
    $i !== 7 && $price($id, 3, 1000);
}
check(resident_depart() === $ids[7], 'and whoever a player has paid to have found is the last to be sent away');
$db->exec('DELETE FROM `v3_bounties`');

// everything together, by the clock
foreach ($crimes as $c) {
    $db->exec('UPDATE `crimes` SET `crimePERCFORM` = ? WHERE `crimeID` = ?', [$c['crimePERCFORM'], (int)$c['crimeID']]);
}
$fresh();
$log = tempnam(sys_get_temp_dir(), 'kg');
$to = ini_set('error_log', $log);
$db->exec("DELETE FROM `v4_resident_book`");
for ($i = 0; $i < 14 || ($i < 60 && $booked('crimes') + $booked('jailed') <= 10); $i++) {       // a slow machine gets fewer turns into each go
    $db->exec('UPDATE `v4_residents` SET `due` = 1, `starts` = ?', [(int)date('G')]);
    $db->exec('UPDATE `users` SET `brave` = `maxbrave`, `hospital` = 0, `jail` = GREATEST(0, `jail` - 45), `hp` = `maxhp`, `energy` = `maxenergy` WHERE `user_level` = 0');
    resident_tick(4000.0);
}
ini_set('error_log', (string)$to);
$rough = $booked('crimes') + $booked('jailed');
check($rough > 10 && trim((string)file_get_contents($log)) === '', "left to themselves they do their share of it, and nothing breaks ({$rough})", file_get_contents($log));
unlink($log);
check($one('SELECT COUNT(*) FROM `users` WHERE `user_level` = 0 AND (`money` < 0 OR `brave` < 0 OR `energy` < 0 OR `crystals` <> 0)') === 0, 'nobody is below nothing, and nobody has gold');

echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
