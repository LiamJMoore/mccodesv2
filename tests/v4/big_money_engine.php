<?php
/**
 * LMCodes: big money among the residents, below the page: envelopes, robberies, the Hall, how trade stands, and what a player can have of it.
 * tests/v4/big_money.py runs this against a fresh game:  php tests/v4/big_money_engine.php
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
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : "\n      " . substr((string)json_encode($detail, JSON_PARTIAL_OUTPUT_ON_ERROR), 0, 500)) . "\n";
    $failed += $ok ? 0 : 1;
}
$one = fn (string $sql, array $p = []): int => (int)$db->value($sql, $p, 0);
$firm = fn (int $id): array => firm_get($id);
$vault = fn (int $g): int => $one('SELECT `gangMONEY` FROM `gangs` WHERE `gangID` = ?', [$g]);
$in = fn (callable $do): mixed => $db->transaction($do);
$flows = fn (string $kind): array => $db->all('SELECT * FROM `v4_big_flows` WHERE `kind` = ? ORDER BY `id`', [$kind]);
$policy = function (int $city, string $policy, int $don = 0) use ($db): void {
    $db->run("INSERT INTO `v4_hall_terms` (`city`, `week`, `userid`, `promise`, `policy`, `soul`) VALUES (?, ?, ?, ?, ?, '') ON DUPLICATE KEY UPDATE `userid` = VALUES(`userid`), `policy` = VALUES(`policy`)", [$city, turf_week(), $don, $policy, $policy]);
    hall_state(true);
};

echo "# a small city of our own\n";
$db->exec("UPDATE `settings` SET `conf_value` = '60' WHERE `conf_name` = 'resident_target'");
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
resident_move_in(60);
$ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
$db->exec('UPDATE `users` SET `level` = 30, `money` = 40000, `jail` = 0, `hospital` = 0, `gang` = 0, `location` = 1 WHERE `user_level` = 0 AND `userid` IN (SELECT `userid` FROM `v4_residents`)');
$gangs = [];
foreach ([['Alder', 1], ['Birch', 1], ['Cedar', 2]] as $i => [$n, $city]) {
    $who = array_slice($ids, 6 * $i, 6);
    $g = $db->insert('gangs', ['gangNAME' => "The {$n} Boys (residents)", 'gangPREF' => $n[0], 'gangDESC' => '', 'gangRESPECT' => 100, 'gangPRESIDENT' => $who[0], 'gangVICEPRES' => $who[1], 'gangCAPACITY' => 15, 'gangAMENT' => '', 'gangMONEY' => 60000]);
    $db->insert('v4_gang', ['gang' => $g, 'week' => turf_week()]);
    $db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` IN (' . implode(',', $who) . ')', [$g]);
    $db->insert('v4_resident_gangs', ['gang' => $g, 'charter' => 'test' . $i, 'city' => $city, 'made' => time() - 30 * 86400, 'feud' => time() + 9 * 86400, 'size' => 6, 'due' => time() + 9 * 86400]);
    $gangs[] = $g;
}
[$A, $B, $C] = $gangs;
$shops = [];
firm_world();
foreach (['garage', 'laundry', 'press'] as $i => $kind) {
    $owner = $ids[30 + $i];
    $db->exec('UPDATE `users` SET `money` = 5000000 WHERE `userid` = ?', [$owner]);
    $f = firm_open($owner, $kind, ['Finch', 'Wren', 'Robin'][$i] . ' ' . ucfirst($kind));
    $db->exec("UPDATE `v4_firms` SET `npc` = 1, `city` = 1, `till` = 900000, `opened` = ?, `name` = CONCAT(`name`, ' (resident)') WHERE `id` = ?", [time() - 20 * 86400, $f['id']]);
    $db->exec('UPDATE `users` SET `money` = 200000 WHERE `userid` = ?', [$owner]);
    $shops[] = (int)$f['id'];
}
[$F, $W, $R] = $shops;
// a player's own company in the same city, and a player's own gang: neither may ever move
$db->exec('UPDATE `users` SET `level` = 40, `money` = 9000000, `location` = 1, `energy` = `maxenergy`, `jail` = 0, `hospital` = 0, `gang` = 0 WHERE `userid` IN (2, 3, 4)');
$mine = firm_open(2, 'garage', 'Honest Motors');
$db->exec('UPDATE `v4_firms` SET `till` = 900000, `city` = 1, `opened` = ? WHERE `id` = ?', [time() - 20 * 86400, $mine['id']]);
$ours = $db->insert('gangs', ['gangNAME' => 'The Real Ones', 'gangPREF' => 'R', 'gangDESC' => '', 'gangRESPECT' => 100, 'gangPRESIDENT' => 3, 'gangVICEPRES' => 3, 'gangCAPACITY' => 15, 'gangAMENT' => '', 'gangMONEY' => 777777]);
$kept = fn (): array => [$db->row('SELECT * FROM `v4_firms` WHERE `id` = ?', [$mine['id']]), $vault($ours), $one('SELECT `gangRESPECT` FROM `gangs` WHERE `gangID` = ?', [$ours]), $one('SELECT COALESCE(SUM(`balance`), 0) FROM `v4_hall_fund`'), $one('SELECT COALESCE(SUM(`points`), 0) FROM `v3_turf`')];
$before = $kept();
check(count($gangs) === 3 && count($shops) === 3, 'three gangs, three companies, and one of each that belongs to a player');

echo "\n# the envelope\n";
check($in(fn () => big_cover_new(1)) && $in(fn () => big_cover_new(1)) && $in(fn () => big_cover_new(1)), 'every company of theirs has a caller');
check(!$in(fn () => big_cover_new(1)), 'and then there is nobody left to call on: not the player');
$c = $db->all('SELECT * FROM `v4_big_covers` ORDER BY `firm`');
check(array_map('intval', array_column($c, 'firm')) === $shops && !array_diff(array_map('intval', array_column($c, 'gang')), [$A, $B]), 'by the gangs at home there', $c);
$db->exec('UPDATE `v4_big_covers` SET `gang` = ?, `rate` = 5 WHERE `firm` = ?', [$A, $F]);
[$till, $v] = [$firm($F)['till'], $vault($A)];
$in(fn () => big_cover_day($F));
$sum = (int)(firm_gross($firm($F)) * 0.05);
check($firm($F)['till'] === $till - $sum && $vault($A) === $v + $sum, 'what leaves the till is what comes to the vault, to the dollar', [$sum, $till, $firm($F)['till'], $v, $vault($A)]);
check($one("SELECT COUNT(*) FROM `v4_gang_book` WHERE `gang` = ? AND `kind` = 'cover'", [$A]) === 1, 'the vault\'s own book says what it was');
check($one('SELECT `next` FROM `v4_big_covers` WHERE `firm` = ?', [$F]) > time() + 80000, 'and nobody comes again before tomorrow');
$poor = big_floor($firm($F)) + $sum - 1;
$db->exec('UPDATE `v4_firms` SET `till` = ? WHERE `id` = ?', [$poor, $F]);
$db->exec('UPDATE `v4_big_covers` SET `rate` = 5 WHERE `firm` = ?', [$F]);
$in(fn () => big_cover_day($F));
check($firm($F)['till'] === $poor && $one('SELECT `missed` FROM `v4_big_covers` WHERE `firm` = ?', [$F]) === 1, 'one short of the floor pays nothing: wages and rent come first');
$cond = $firm($F)['cond'];
$in(fn () => big_cover_day($F));
check($firm($F)['cond'] < $cond && $firm($F)['till'] === $poor, 'the second time it loses a window, and still no money');
$in(fn () => big_cover_day($F));
$in(fn () => big_cover_day($F));
check($one('SELECT COUNT(*) FROM `v4_big_covers` WHERE `firm` = ?', [$F]) === 0, 'the fourth time they give it up');
$db->exec('UPDATE `v4_firms` SET `till` = 900000 WHERE `id` = ?', [$F]);
$db->exec('UPDATE `gangs` SET `gangMONEY` = ? WHERE `gangID` = ?', [MCC_BIG_VAULT - 10, $A]);
$in(function () use ($A): void {
    big_vault_in(big_gangs($A)[$A], 5000, 'cover');
});
check($vault($A) === MCC_BIG_VAULT, 'a vault holds so much of it and no more');
$db->exec('UPDATE `gangs` SET `gangMONEY` = 60000 WHERE `gangID` = ?', [$A]);
check($in(fn () => big_firm((int)$mine['id'])) === null && $in(fn () => big_gangs($ours)) === [], 'a player\'s company and a player\'s gang cannot even be asked for');

echo "\n# a robbery\n";
$db->exec('DELETE FROM `v4_big_covers`');
$row = fn (int $g): array => $db->row('SELECT `x`.`gang`, `g`.`gangNAME` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` WHERE `x`.`gang` = ?', [$g]);
$plan = fn (string $kind, int $by, int $target, string $name, int $wait = 7200): int => $in(fn () => big_job_put($kind, 1, $row($by), $target, $name, (int)big_leader($by)['userid'], time() + $wait));
$job = fn (int $id): array => $db->row('SELECT * FROM `v4_big_jobs` WHERE `id` = ?', [$id]);
$id = $plan('till', $A, $F, 'Finch Garage (resident)');
check($job($id)['name'] === 'Finch Garage' && $one('SELECT COUNT(*) FROM `gangs` WHERE `gangPRESIDENT` = ?', [(int)$job($id)['leader']]) === 0, 'somebody leads it, and not from the chair');
[$till, $v, $floor] = [$firm($F)['till'], $vault($A), big_floor($firm($F))];
$in(fn () => big_job_end($id, [100, 1]));
$took = (int)$job($id)['took'];
check($job($id)['state'] === 'won' && $took > 0 && $firm($F)['till'] === $till - $took && $firm($F)['till'] >= $floor, 'the till is emptied down to the floor at most', [$till, $took, $floor]);
check($took <= MCC_BIG_TILL * firm_gross($firm($F)) && $vault($A) === min(max($v, MCC_BIG_VAULT), $v + $took), 'and it goes to the vault, as far as the vault may hold it', [$took, $vault($A)]);
$b = $db->row("SELECT * FROM `v3_bounties` WHERE `status` = 'open'");
check($b !== null && (int)$b['target'] === (int)$job($id)['leader'] && (int)$b['placer'] === $firm($F)['owner'] && (int)$b['amount'] === resident_price_amount(30), 'the owner puts an ordinary price on the leader\'s head', $b);
check($one("SELECT COUNT(*) FROM `v4_resident_news` WHERE `kind` = 'robbery'") === 1, 'and it is a story');
$in(fn () => big_job_end($id, [100, 1]));
check($firm($F)['till'] === $till - $took, 'the same night does not happen twice');
$id = $plan('till', $B, $W, 'Wren Laundry (resident)');
[$till, $lead] = [$firm($W)['till'], (int)$job($id)['leader']];
$in(fn () => big_job_end($id, [100, 100]));
check($job($id)['state'] === 'lost' && $firm($W)['till'] === $till && $one('SELECT `jail` FROM `users` WHERE `userid` = ?', [$lead]) >= MCC_BIG_CELL[0], 'one that goes wrong takes nothing, and the leader is in a cell');
$db->exec("INSERT INTO `v4_gang_tally` (`gang`, `userid`, `stat`, `amount`) VALUES (?, 4, 'vault', 55000)", [$B]);
$db->exec('UPDATE `gangs` SET `gangMONEY` = 75000 WHERE `gangID` = ?', [$B]);
check(big_spare($db->row('SELECT * FROM `gangs` WHERE `gangID` = ?', [$B])) === 20000, 'what a player has put into a vault of theirs is not counted');
$id = $plan('vault', $C, $B, 'The Birch Boys (residents)');
$in(fn () => big_job_end($id, [100, 1]));
$took = (int)$job($id)['took'];
check($job($id)['state'] === 'won' && $took >= 5000 && $took <= 9000 && $vault($B) === 75000 - $took, 'a vault is robbed, and the player\'s money is not in it', [$took, $vault($B)]);
check($one('SELECT `against` FROM `v4_big_grudges` WHERE `gang` = ? AND `due` < ?', [$B, time() + 86400]) > 0 && $one('SELECT `feud` FROM `v4_resident_gangs` WHERE `gang` = ?', [$B]) > time() + 8 * 86400, 'they want a war over it, with whoever did it: their ordinary wars, which may be with players, come no sooner');
$db->exec('UPDATE `gangs` SET `gangMONEY` = 55000 WHERE `gangID` = ?', [$B]);
$id = $plan('vault', $C, $B, 'The Birch Boys (residents)');
$in(fn () => big_job_end($id, [100, 1]));
check($vault($B) === 55000 && (int)$job($id)['took'] === 0, 'with only the player\'s money in it there is a sandwich');

echo "\n# paying to be left alone\n";
$db->exec('UPDATE `v4_firms` SET `till` = 900000 WHERE `id` = ?', [$R]);
$db->exec('UPDATE `gangs` SET `gangMONEY` = 1000 WHERE `gangID` <> ?', [$ours]);
$db->exec('UPDATE `v4_resident_gangs` SET `feud` = ?', [time() + 9 * 86400]);
$in(function () use ($firm, $R, $A): void {
    big_cover_put($firm($R), big_gangs($A)[$A], 6, 30);
});
$id = $plan('till', $C, $R, 'Robin Press (resident)');
$db->exec("INSERT INTO `v4_big_sides` (`userid`, `day`, `job`, `side`) VALUES (4, ?, ?, 'crew')", [date('Y-m-d'), $id]);
$in(fn () => big_job_end($id, [1, 1]));
$paid = (int)(firm_gross($firm($R)) * MCC_BIG_BUY_OFF[1] / 100);
check($job($id)['state'] === 'off' && $firm($R)['till'] === 900000 - $paid && $vault($C) === 1000 + $paid && $vault($A) === 1000, 'a company pays the other gang to stay away', [$paid, $vault($C)]);
check($one('SELECT `rate` FROM `v4_big_covers` WHERE `firm` = ?', [$R]) === 7 && $one('SELECT `against` FROM `v4_big_grudges` WHERE `gang` = ?', [$A]) === $C, 'its own gang hears of it: dearer, and looking for a fight');
check($db->value('SELECT `state` FROM `v4_big_sides` WHERE `userid` = 4') === 'owed', 'a player who took a side in it is not out of pocket');

$db->exec('UPDATE `gangs` SET `gangRESPECT` = 100 WHERE `gangID` IN (?, ?)', [$A, $C]);
$db->exec('UPDATE `v4_big_grudges` SET `due` = 1 WHERE `gang` = ?', [$A]);
check(big_grudge_step() && $one('SELECT COUNT(*) FROM `gangwars`') === $one('SELECT COUNT(*) FROM `gangwars` WHERE `warDECLARER` = ? AND `warDECLARED` = ?', [$A, $C]) && $one('SELECT COUNT(*) FROM `v4_big_grudges` WHERE `gang` = ?', [$A]) === 0, 'and when its time comes there is a war with that gang and no other, or none', $db->all('SELECT * FROM `gangwars`'));
$db->exec('DELETE FROM `gangwars`');
$db->exec('DELETE FROM `v4_wars`');
check(!big_grudge($A, $ours) && !big_grudge($ours, $A), 'a player\'s gang is no party to a grudge, on either side of it');

echo "\n# money put in at the wrong moment\n";
$db->exec('UPDATE `gangs` SET `gangMONEY` = 1000 WHERE `gangID` = ?', [$A]);
$two = new database();
$two->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$two->connect();
$spare = $in(function () use ($db, $two, $A): int {
    $db->value('SELECT COUNT(*) FROM `v4_gang_deeds`');  // the transaction has begun, and sees the world as it is now
    $two->exec('UPDATE `gangs` SET `gangMONEY` = `gangMONEY` + 500000 WHERE `gangID` = ?', [$A]);
    $two->run("INSERT INTO `v4_gang_deeds` (`gang`, `userid`, `week`, `stat`, `amount`) VALUES (?, 2, ?, 'vault', 500000)", [$A, turf_week()]);
    return big_spare(big_gangs($A)[$A]);
});
check($spare === 1000, 'what a player puts in a moment before is a player\'s all the same', $spare);
$db->exec("DELETE FROM `v4_gang_deeds` WHERE `gang` = ? AND `userid` = 2", [$A]);
$db->exec('UPDATE `gangs` SET `gangMONEY` = 60000 WHERE `gangID` = ?', [$A]);

echo "\n# the Hall\n";
$give = function (string $how) use ($db, $in): array {
    $db->exec('DELETE FROM `v4_big_contracts`');
    $in(fn () => big_contract_new(1));
    $id = (int)$db->value('SELECT MAX(`id`) FROM `v4_big_contracts`');
    $in(fn () => big_contract_end($id));
    return $db->row('SELECT * FROM `v4_big_contracts` WHERE `id` = ?', [$id]);
};
$policy(1, 'blind', 3);
$db->exec('UPDATE `v4_firms` SET `stars` = 9 WHERE `id` = ?', [$F]);
$db->exec('UPDATE `v4_firms` SET `stars` = 2 WHERE `id` = ?', [$R]);
$v = $vault($A);
$c = $give('soft');
$gross = firm_gross($firm($R));
check((int)$c['firm'] === $R && (int)$c['bent'] === 1 && (int)$c['gang'] === $A && $c['loser'] === 'Finch Garage', 'under a friendly policy the worst company with a friend beats the best without', $c);
check((int)$c['price'] >= 1.39 * $gross && (int)$c['price'] <= 1.71 * $gross && $vault($A) === $v + (int)$c['cut'], 'at a friend\'s price, with a fifth of it for the friends', $c);
check(!str_contains(implode(' ', array_column($db->all('SELECT `text` FROM `v4_big_flows`'), 'text')), 'player2') && $one('SELECT COUNT(*) FROM `v4_resident_news` WHERE `a` = 3 OR `b` = 3') === 0, 'the player who is Don is not named in any of it');
check(!$in(fn () => big_contract_new(1)), 'there is no second contract for days');
check(!$in(fn () => big_crackdown(1)), 'and no policeman under that policy');
$policy(1, 'curfew', 3);
$c = $give('hard');
check((int)$c['firm'] === $F && (int)$c['bent'] === 0 && (int)$c['price'] <= 1.06 * firm_gross($firm($F)) && (int)$c['cut'] === 0, 'under a hard one the best company has it, for what it is worth', $c);
check(big_don_gang(1) === 0, 'a player in the office has no gang of theirs behind them');
$policy(1, 'steady', $ids[2]);
$c = $give('theirs');
check(big_don_gang(1) === $A && (int)$c['gang'] === $A && (int)$c['bent'] === 1, 'a resident in the office gives it to whoever pays their own gang, with no policy to hide behind', $c);
$policy(1, 'curfew', $ids[2]);
$in(fn () => big_pulse_take(1));
$v = $vault($A);
check(!in_array('fine', array_column($db->all('SELECT `kind` FROM `v4_big_flows` WHERE `a_id` = ?', [$A]), 'kind'), true) && ($in(fn () => big_crackdown(1)) || true) && $vault($A) === $v, 'and the police cannot find that gang\'s address');
$policy(1, 'curfew', 3);
$db->exec("UPDATE `v4_big_pulse` SET `crack` = 0");
big_pulses(true);
$in(fn () => big_pulse_take(1));
check($in(fn () => big_crackdown(1)) && $vault($A) === $v - intdiv($v * MCC_BIG_CRACK_FINE, 100), 'the police come, and take a fifth of the vault', [$v, $vault($A)]);
check(!$in(fn () => big_crackdown(1)), 'not twice in a week');
$till = $firm($R)['till'];
$in(fn () => big_cover_day($R, 100));
check($firm($R)['till'] === $till && $one('SELECT `missed` FROM `v4_big_covers` WHERE `firm` = ?', [$R]) === 0, 'while they are about nobody collects, and nobody is blamed for it');
$c = $db->row('SELECT * FROM `v4_big_covers` WHERE `firm` = ?', [$R]);
$in(fn () => big_cover_day($R, 1));
check($one('SELECT COUNT(*) FROM `v4_big_covers` WHERE `firm` = ?', [$R]) === 0 && $firm($R)['till'] === $till, 'and some find that they can do without');
$db->insert('v4_big_covers', $c);
check(!$in(fn () => big_job_new(1)), 'nor plans anything');
$o = big_job_odds(['kind' => 'till', 'gang' => $C, 'due' => time() + 60], big_pulse(1), big_hall(1)['lean'], $A, ['crew' => 40, 'law' => 0]);
check(array_sum(array_column($o['why'], 1)) + MCC_BIG_ODDS['base'] === $o['odds'] && max(array_column($o['why'], 1)) === MCC_BIG_SIDE_ODDS[1], 'forty players on one side count for eight points, and the reasons add up', $o);

echo "\n# how trade stands\n";
check([big_times('even', 34), big_times('even', 35), big_times('boom', 16), big_times('boom', 15), big_times('slump', -16), big_times('boom', -40)] === ['even', 'boom', 'boom', 'even', 'slump', 'slump'], 'good times begin at 35 and end at 15');
$db->exec('DELETE FROM `v4_big_flows`');
$db->exec("UPDATE `v4_big_pulse` SET `crack` = 0, `mood` = 0, `state` = 'even', `fed` = 0");
$db->exec('UPDATE `v4_firms` SET `opened` = ? WHERE `npc` = 1', [time() - 3 * 86400]);
$db->exec('UPDATE `v4_big_covers` SET `rate` = 5');
$in(fn () => big_flow(1, 'work', ['hall', 1, 'The Hall'], ['firm', $F, 'x'], 100, 0, 'x'));
$in(fn () => big_pulse_take(1));
$p = big_pulse(1);
check($p['state'] === 'boom' && array_sum(array_column($p['why'], 1)) === $p['mood'], 'new doors, work from the Hall and quiet nights make a boom, and the reasons add up to it', $p);
$db->exec('UPDATE `v4_big_pulse` SET `upto` = 0');
check(!big_feed_step() || $in(fn () => big_feed(1)), 'it reaches the companies a few at a time');
$boost = fn (int $id): array => $firm($id)['st']['boost'] ?? [];
check(end($firm($F)['st']['boost']) === [MCC_BIG_BOOST, 1] && ($db->value('SELECT `st` FROM `v4_firms` WHERE `id` = ?', [$mine['id']]) === $before[0]['st']), 'their companies have a better day of it. The player\'s has the day it had', $boost($F));
$n = count($boost($F));
$in(fn () => big_pulse_take(1));
$in(fn () => big_feed(1));
check(count($boost($F)) === $n, 'once a day, however often it is looked at');
$GLOBALS['ir'] = $db->row('SELECT * FROM `users` WHERE `userid` = 2');
check(big_boom_bonus(2, 'job_pay') === MCC_BIG_BOOM_PAY && big_boom_bonus(2, 'crime_pay') === 0, 'a player there has a little more for a shift');
$GLOBALS['ir']['location'] = 2;
check(big_boom_bonus(2, 'job_pay') === 0, 'and one in another city has not');
$GLOBALS['ir']['location'] = 1;
$set['engine_big_pulse'] = json_encode([1 => time() - 1]);
check(big_boom_bonus(2, 'job_pay') === 0, 'it runs out when nobody looks after it');
$db->exec('UPDATE `v4_firms` SET `opened` = ? WHERE `npc` = 1', [time() - 20 * 86400]);
$db->exec('DELETE FROM `v4_big_flows`');
$db->exec('UPDATE `v4_big_pulse` SET `mood` = 0, `fed` = 0');
foreach ([1, 2, 3] as $_) {
    $in(fn () => big_flow(1, 'robbed', ['firm', $F, 'x'], ['gang', $A, 'y'], 100, 80, 'x'));
}
$in(fn () => big_pulse_take(1));
check(big_pulse(1)['state'] === 'slump' && big_boom_bonus(2, 'job_pay') === 0 && ($set['engine_big_pulse'] ?? '') === '', 'three robberies make a slump, and it costs a player nothing', big_pulse(1));
check(big_cover_sum($firm($F), 5, 'slump') < big_cover_sum($firm($F), 5, 'even') && big_cover_sum($firm($F), 5, 'boom') > big_cover_sum($firm($F), 5, 'even'), 'the envelope is lighter in bad times and heavier in good');

echo "\n# a player's side\n";
$db->exec('DELETE FROM `v4_big_sides`');
$db->exec('DELETE FROM `v4_resident_sales`');
$db->exec('DELETE FROM `v4_marks`');
$db->exec("UPDATE `users` SET `lastip` = CONCAT('10.0.0.', `userid`), `lastip_login` = CONCAT('10.0.0.', `userid`) WHERE `userid` IN (2, 3, 4)");
$db->exec('UPDATE `users` SET `jail` = 0, `hospital` = 0 WHERE `user_level` = 0');
$db->exec("UPDATE `v3_bounties` SET `status` = 'expired'");
$db->exec("UPDATE `v4_firms` SET `till` = 900000 WHERE `npc` = 1");
$has = fn (int $u): int => $one('SELECT `money` FROM `users` WHERE `userid` = ?', [$u]);
$id = $plan('till', $A, $F, 'Finch Garage (resident)');
$other = $plan('till', $B, $W, 'Wren Laundry (resident)');
$soon = $plan('till', $C, $R, 'Robin Press (resident)', 600);
$energy = $one('SELECT `energy` FROM `users` WHERE `userid` = 2');
check(big_side_take(2, $id, 'crew') === null && $one('SELECT `energy` FROM `users` WHERE `userid` = 2') === $energy - MCC_BIG_SIDE_ENERGY, 'a player keeps watch, for ten energy');
check(heat_facts(2)['points'] > 0, 'and a little heat');
check(big_side_take(2, $other, 'law') !== null && big_side_take(2, $id, 'law') !== null && $one('SELECT `energy` FROM `users` WHERE `userid` = 2') === $energy - MCC_BIG_SIDE_ENERGY, 'one side a day, and trying again costs nothing');
check(big_side_take(3, $soon, 'law') !== null && big_side_take(3, 99999, 'law') !== null && big_side_take(3, $id, 'both') !== null, 'not at the last minute, not in nothing, and not on both');
$db->exec('UPDATE `users` SET `location` = 2 WHERE `userid` = 3');
check(big_side_take(3, $id, 'law') !== null, 'not from another city');
$db->exec('UPDATE `users` SET `location` = 1, `gang` = ? WHERE `userid` = 3', [$A]);
check(big_side_take(3, $id, 'law') !== null, 'not about their own gang');
$db->exec("UPDATE `users` SET `gang` = 0, `lastip` = '10.0.0.2', `lastip_login` = '10.0.0.2' WHERE `userid` = 3");
check(str_contains((string)big_side_take(3, $id, 'law'), 'shares your computer'), 'not two accounts of one person on one robbery');
$db->exec("UPDATE `users` SET `lastip` = '10.0.0.3', `lastip_login` = '10.0.0.3' WHERE `userid` = 3");
check(big_side_take(3, $id, 'law') === null, 'somebody else has a word with the garage');
$m = [$has(2), $has(3)];
$in(fn () => big_job_end($id, [100, 1]));
check($has(2) === $m[0], 'nobody is paid in the night itself');
$in(fn () => big_side_pay(2, date('Y-m-d')));
$in(fn () => big_side_pay(2, date('Y-m-d')));
$in(fn () => big_side_pay(3, date('Y-m-d')));
$worth = big_side_worth(40, 'crew');
check($has(2) === $m[0] + $worth && $has(3) === $m[1], 'then the right side is paid, once, and the wrong one is not', [$has(2) - $m[0], $worth]);
check($one('SELECT `spent` FROM `v4_resident_sales` WHERE `userid` = 2') === 3 * $worth, 'three times over out of what residents pay them in a day');
check($one("SELECT COUNT(*) FROM `events` WHERE `evUSER` = 3 AND `evTEXT` LIKE '%they came all the same%'") === 1, 'and is told so');
$db->exec("DELETE FROM `v4_big_sides` WHERE `userid` = 4");
$other2 = $plan('till', $A, $W, 'Wren Laundry (resident)');
check(big_side_take(4, $other2, 'law') === null, 'another player has a word with the laundry');
$db->run('INSERT INTO `v4_resident_sales` (`userid`, `day`, `spent`) VALUES (4, ?, ?) ON DUPLICATE KEY UPDATE `spent` = VALUES(`spent`)', [date('Y-m-d'), resident_cap(40)]);
$in(fn () => big_job_end($other2, [100, 100]));
$m = $has(4);
$in(fn () => big_side_pay(4, date('Y-m-d')));
check($has(4) === $m && $one("SELECT `next` FROM `v4_big_sides` WHERE `userid` = 4 AND `state` = 'owed'") > time(), 'with no room left in the day it waits for the next one');
$db->exec('DELETE FROM `v4_resident_sales` WHERE `userid` = 4');
$in(fn () => big_side_pay(4, date('Y-m-d')));
check($has(4) === $m + big_side_worth(40, 'law'), 'and is paid then');
$bad = array_filter(range(1, 150), fn (int $l): bool => 3 * big_side_worth($l, 'crew') > resident_cap($l) || big_side_worth($l, 'crew') > 0.021 * ordinary_day($l));
check($bad === [], 'at every level it fits in what residents may pay, and is two percent of a day at most', $bad);

echo "\n# the step\n";
$db->exec('DELETE FROM `v4_big_sides`');
$db->exec("UPDATE `v4_big_jobs` SET `due` = 1 WHERE `state` = 'plan'");
$db->exec('UPDATE `v4_big_covers` SET `next` = 1');
$db->exec('UPDATE `v4_big_pulse` SET `at` = 1');
$m = ['other' => 7];
$took = [];
for ($i = 0; $i < 14; $i++) {
    $at = hrtime(true);
    $m['big'] = 0;
    resident_quietly(function () use (&$m): void {
        big_step($m);
    });
    $took[] = (hrtime(true) - $at) / 1e6;
}
check($one("SELECT COUNT(*) FROM `v4_big_jobs` WHERE `state` = 'plan' AND `due` <= ?", [time()]) === 0 && $one('SELECT COUNT(*) FROM `v4_big_covers` WHERE `next` <= ?', [time()]) === 0 && $one('SELECT COUNT(*) FROM `v4_big_pulse` WHERE `at` < 100') === 0, 'a few rounds see to everything that was due');
sort($took);
check($took[7] < 40, 'in under 40 milliseconds each', array_map(fn (float $t): float => round($t, 1), $took));
check($m['other'] === 7 && $m['big'] > time(), 'the marks of others are left alone');
$was = $one('SELECT COUNT(*) FROM `v4_big_flows`');
$set['city_off'] = 'bigmoney';
$m['big'] = 0;
big_step($m);
check($m['big'] === 0 && $one('SELECT COUNT(*) FROM `v4_big_flows`') === $was && big_boom_bonus(2, 'job_pay') === 0, 'shut from the switchboard, it stands still');
$set['city_off'] = '';
$db->exec("UPDATE `v4_firms` SET `state` = 'closed' WHERE `id` = ?", [$R]);
$db->run('INSERT IGNORE INTO `v4_big_covers` (`firm`, `gang`, `city`, `rate`, `since`, `next`) VALUES (?, ?, 1, 5, 1, 1)', [$R, $A]);
$in(fn () => big_cover_day($R));
check($one('SELECT COUNT(*) FROM `v4_big_covers` WHERE `firm` = ?', [$R]) === 0, 'an arrangement with a company that is gone goes too');

echo "\n# gangs and companies that come and go\n";
$db->exec('DELETE FROM `v4_big_covers`');
$db->exec('DELETE FROM `v4_big_grudges`');
$db->exec("DELETE FROM `v4_big_jobs` WHERE `state` = 'plan'");
$db->exec('DELETE FROM `gangwars`');
$db->exec("UPDATE `v4_firms` SET `state` = 'open', `till` = 900000 WHERE `id` = ?", [$R]);
$x = fn (int $g): ?array => $db->row('SELECT `x`.*, `g`.`gangPRESIDENT`, `g`.`gangRESPECT`, `g`.`gangPRESIDENT` AS `boss` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` WHERE `x`.`gang` = ?', [$g]);
$row = fn (int $g): array => $in(fn () => big_gangs($g))[$g];
$put = fn (int $f, int $g): mixed => $in(fn () => big_cover_put($firm($f), $row($g), 5, 40));
$pays = fn (int $f): int => $one('SELECT `gang` FROM `v4_big_covers` WHERE `firm` = ?', [$f]);
$calm = function () use ($db): void {                    // no police about, and everybody on their feet
    $db->exec('UPDATE `v4_big_pulse` SET `crack` = 0');
    $db->exec('UPDATE `users` SET `jail` = 0, `hospital` = 0 WHERE `user_level` = 0');
    big_pulses(true);
};
$calm();
foreach ([$F, $W, $R] as $f) {
    $put($f, $A);
}
// a walk-out, by the way they do it
$walker = $one('SELECT `userid` FROM `users` WHERE `gang` = ? AND `userid` NOT IN (SELECT `gangPRESIDENT` FROM `gangs`) ORDER BY `userid` DESC LIMIT 1', [$A]);
$db->exec('UPDATE `users` SET `jail` = 0, `hospital` = 0, `money` = 300000 WHERE `userid` = ?', [$walker]);
resident_club_set($walker, ['saved' => 2 * MCC_GANG_PRICE]);
$u = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$walker]);
$r = $db->row('SELECT * FROM `v4_residents` WHERE `userid` = ?', [$walker]);
$out = resident_as($u, fn (): bool => resident_gang_walk($r, $u, $x($A), [], 'vote'));
$new = $one('SELECT `gang` FROM `users` WHERE `userid` = ?', [$walker]);
$round = array_count_values(array_map($pays, [$F, $W, $R]));
ksort($round);
check($out && $new > $A && $round === [$A => 2, $new => 1], 'somebody walks out with a gang of their own, and a third of the round goes with them', [$out, $new, $round]);
// and back in again with somebody bigger
[$stay, $sure] = array_values(array_filter([$F, $W, $R], fn (int $f): bool => $pays($f) === $A));
$planned = $in(fn () => big_job_put('till', 1, ['gang' => $new, 'gangNAME' => 'New'], $stay, 'Finch Garage (resident)', $walker, time() + 7200));
$silly = $in(fn () => big_job_put('vault', 1, ['gang' => $new, 'gangNAME' => 'New'], $B, 'The Birch Boys (residents)', $walker, time() + 7200));
$db->run('REPLACE INTO `v4_big_grudges` (`gang`, `against`, `due`) VALUES (?, ?, 4000000000), (?, ?, 4000000000)', [$new, $A, $B, $new]);
$db->run('REPLACE INTO `v4_big_sides` (`userid`, `day`, `job`, `side`) VALUES (4, ?, ?, ?)', [date('Y-m-d'), $silly, 'law']);
$own = $in(fn () => big_job_put('till', 1, ['gang' => $new, 'gangNAME' => 'New'], $sure, 'Wren Laundry (resident)', $walker, time() + 7200));
$put($sure, $B);
$db->exec('UPDATE `gangs` SET `gangMONEY` = 90000 WHERE `gangID` = ?', [$new]);
$db->exec('UPDATE `gangs` SET `gangCAPACITY` = 40 WHERE `gangID` = ?', [$B]);
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = 1000 WHERE `gang` = ?', [$new]);
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = 0 WHERE `gang` = ?', [$B]);
$db->exec("UPDATE `v4_resident_gangs` SET `members` = 1, `made` = 1, `near` = 30, `charter` = '+zz' WHERE `gang` = ?", [$new]);
$db->exec('UPDATE `v4_resident_gangs` SET `members` = 6, `near` = 30, `broke` = 0, `foe` = 0 WHERE `gang` = ?', [$B]);
$db->exec('UPDATE `v4_resident_gangs` SET `broke` = 1 WHERE `gang` NOT IN (?, ?)', [$new, $B]);
for ($i = 0; $i < 400 && !resident_gang_merge($new); $i++);
$round = array_count_values(array_map($pays, [$F, $W, $R]));
ksort($round);
check($x($new) === null && $round === [$A => 1, $B => 2], 'it goes in with another, and the company pays that one now', $round);
check($job($own)['state'] === 'off', 'which does not rob a company that pays it');
check((int)$x($B)['kitty'] === 91000, 'and its vault goes across with its kitty', $x($B)['kitty']);
check((int)$job($planned)['gang'] === $B && $job($planned)['state'] === 'plan' && $job($silly)['state'] === 'off', 'so does what it had planned, and nobody robs their own vault');
check($one("SELECT COUNT(*) FROM `v4_big_sides` WHERE `userid` = 4 AND `job` = ? AND `state` = 'owed'", [$silly]) === 1, 'whoever had a side in that is to hear');
check($db->all('SELECT `gang`, `against` FROM `v4_big_grudges`') == [['gang' => $B, 'against' => $A]], 'a grudge goes across too, and nobody has one against themselves', $db->all('SELECT * FROM `v4_big_grudges`'));
// a gang that takes on a company it meant to rob
$own = $plan('till', $A, $F, 'Finch Garage (resident)');
$put($F, $A);
check($job($own)['state'] === 'off', 'a gang that is paid by a company does not rob it, whichever came first');
// one that gives up, and one that players are left with
$put($F, $C);
$mine = $plan('till', $C, $W, 'Wren Laundry (resident)');
$safe = $plan('vault', $B, $C, 'The Cedar Boys');
resident_gang_fold($C, true);
check($x($C) === null && $pays($F) === 0, 'a gang that gives up is paid by nobody');
check($job($mine)['state'] === 'off' && $job($safe)['state'] === 'off', 'and what it had planned is off, and so is what was planned for its vault');
check($in(fn () => big_cover_new(1)) && $pays($F) > 0, 'and it is not long before somebody else has seen the windows');
$put($F, $A);
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 4', [$A]);
$till = $firm($F)['till'];
$night = $plan('till', $A, $W, 'Wren Laundry (resident)');
resident_gang_fold($A, true);
$left = $in(fn () => big_job_put('till', 1, ['gang' => $A, 'gangNAME' => 'The Alder Boys'], $W, 'Wren Laundry (resident)', 1, time() + 7200));         // as if one had been missed
$energy = $one('SELECT `energy` FROM `users` WHERE `userid` = 3');
check($job($night)['state'] === 'off' && str_contains((string)big_side_take(3, $left, 'law'), 'not what it was') && $one('SELECT `energy` FROM `users` WHERE `userid` = 3') === $energy, 'nobody takes a side with a gang that a player has now');
$db->exec("UPDATE `v4_big_jobs` SET `state` = 'off' WHERE `id` = ?", [$left]);
[$had, $theirs] = [$vault($A), $one('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$A])];
$in(fn () => big_cover_day($F));
$late = $plan('vault', $B, $A, 'The Alder Boys');
$in(fn () => big_job_end($late, [100, 1]));
$in(fn () => big_crackdown(1));
check($theirs === 4 && $x($A) === null && $pays($F) === 0 && $firm($F)['till'] === $till && $vault($A) === $had && $job($late)['state'] === 'off', 'and one that is a player\'s now takes no envelope, and cannot be robbed', [$theirs, $pays($F), $vault($A), $had]);
$db->exec('UPDATE `users` SET `gang` = 0 WHERE `userid` = 4');
$calm();
// companies: sold, on notice, and shut
$put($F, $B);
$buyer = (int)$ids[40];
$in(function () use ($db, $F, $buyer): void {
    $f = firm_get($F, true);
    resident_firm_down($f, '');
    firm_save($f);
    $db->exec('DELETE FROM `v4_firms` WHERE `owner` = ? AND `npc` = 1', [$buyer]);
});
$till = $firm($F)['till'];
$in(fn () => big_cover_day($F));
check($pays($F) === $B && $firm($F)['till'] === $till, 'a company under notice pays nothing, and is not forgotten');
$sold = null;
$in(function () use ($db, $F, $buyer, &$sold): void {
    $u = $db->row('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`location`, `r`.`home`, `r`.`trade`, `r`.`starts` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`userid` = ?', [$buyer]);
    $p = ['saved' => 9000000] + resident_means($buyer, 30);
    $sold = resident_firm_buy($u, $p, $F, 10000);
});
$db->exec('UPDATE `v4_firms` SET `till` = 900000 WHERE `id` = ?', [$F]);
$db->exec('UPDATE `v4_resident_gangs` SET `broke` = 0 WHERE `gang` = ?', [$B]);
$db->exec('UPDATE `gangs` SET `gangMONEY` = 0 WHERE `gangID` = ?', [$B]);
$in(fn () => big_cover_day($F));
check($sold !== null && $firm($F)['owner'] === $buyer && $pays($F) === $B && $vault($B) > 0, 'a company that is sold goes on paying: the envelope goes with the premises', [$vault($B)]);
$db->exec('UPDATE `v4_resident_gangs` SET `broke` = 2, `kitty` = 100 WHERE `gang` = ?', [$B]);
[$till, $v] = [$firm($F)['till'], $vault($B)];
$in(fn () => big_cover_day($F));
check($vault($B) === $v && (int)$x($B)['kitty'] - 100 === $till - $firm($F)['till'] && $firm($F)['till'] < $till, 'a gang that is behind with its rent has it all in the kitty', [$x($B)['kitty'], $till - $firm($F)['till']]);
$db->exec('UPDATE `v4_resident_gangs` SET `broke` = 0, `kitty` = 0 WHERE `gang` = ?', [$B]);
$db->exec('UPDATE `gangs` SET `gangMONEY` = 900000 WHERE `gangID` = ?', [$B]);
$players = 900000 - big_spare($row($B));             // somebody put money in, further up, and it does not count
$db->exec('UPDATE `gangs` SET `gangMONEY` = ? WHERE `gangID` = ?', [$players + MCC_BIG_VAULT - 10, $B]);
$till = $firm($F)['till'];
$in(fn () => big_cover_day($F));
check($vault($B) === $players + MCC_BIG_VAULT && (int)$x($B)['kitty'] === $till - $firm($F)['till'] - 10, 'what the vault may not hold goes there too, and none of it is lost', [$vault($B), $x($B)['kitty'], $till - $firm($F)['till'], big_spare($row($B))]);
$late = $plan('till', $B, $F, 'Finch Garage (resident)');
resident_firm_shut($F);
$in(fn () => big_job_end($late, [100, 1]));
$in(fn () => big_cover_day($F));
check($job($late)['state'] === 'off' && $pays($F) === 0 && $firm($F)['till'] === 0, 'one that has shut is neither robbed nor called on');

echo "\n# two companies as good as each other\n";
$policy(1, 'steady');
$db->exec("UPDATE `v4_firms` SET `stars` = 9, `city` = 1, `till` = 900000 WHERE `id` IN (?, ?)", [$W, $R]);
$db->exec('DELETE FROM `v4_big_contracts`');
$gave = [];
for ($i = 0; $i < 4; $i++) {
    $n = $db->insert('v4_big_contracts', ['city' => 1, 'work' => 1, 'at' => time() - 100 + $i, 'due' => 1]);
    $in(fn () => big_contract_end($n));
    $gave[] = $one('SELECT `firm` FROM `v4_big_contracts` WHERE `id` = ?', [$n]);
}
check($gave[0] === $gave[2] && $gave[1] === $gave[3] && $gave[0] !== $gave[1] && !array_diff($gave, [$W, $R]), 'take the city\'s work by turns', $gave);

// and one whose friends are no more
$db->exec("UPDATE `v4_firms` SET `stars` = 1 WHERE `id` = ?", [$R]);
$db->exec('DELETE FROM `v4_big_covers`');
$db->insert('v4_big_covers', ['firm' => $R, 'gang' => 987654, 'city' => 1, 'rate' => 5, 'fear' => 40, 'since' => 1, 'next' => 4000000000]);
$policy(1, 'blind');
$n = $db->insert('v4_big_contracts', ['city' => 1, 'work' => 1, 'at' => time(), 'due' => 1]);
$in(fn () => big_contract_end($n));
check($one('SELECT `firm` FROM `v4_big_contracts` WHERE `id` = ?', [$n]) === $W, 'an envelope to a gang that is no more speaks for nobody');
$policy(1, 'steady');

echo "\n# whose shop it is\n";
$lead = big_leader($B);
$found = [];
for ($i = 0; $i < 40; $i++) {
    $found[] = (int)(big_leader($B, (int)$lead['userid'])['userid'] ?? 0);
}
check(!in_array((int)$lead['userid'], $found, true), 'whoever owns a company does not lead the way into it');
$db->exec('UPDATE `v4_firms` SET `owner` = ?, `till` = 900000 WHERE `id` = ?', [(int)$lead['userid'], $W]);
$n = $plan('till', $B, $W, 'Wren Laundry (resident)');
$db->exec('UPDATE `v4_big_jobs` SET `leader` = ? WHERE `id` = ?', [(int)$lead['userid'], $n]);
$db->exec('DELETE FROM `v4_resident_news`');
$in(fn () => big_job_end($n, [100, 1]));
check($job($n)['state'] === 'won' && $one("SELECT COUNT(*) FROM `v4_resident_news` WHERE `kind` = 'robbery' AND `a` = ?", [(int)$lead['userid']]) === 0, 'not even when it was theirs to lead', $job($n));

echo "\n# one of the family\n";
$same = fn (int $u, array $o): bool => accounts_shares($u, $o);
$db->exec('DELETE FROM `v4_marks`');
$db->exec('DELETE FROM `v4_household_members`');
$ip = fn (int $u, string $a, string $b): mixed => $db->exec('UPDATE `users` SET `lastip` = ?, `lastip_login` = ?, `last_login` = UNIX_TIMESTAMP() WHERE `userid` = ?', [$a, $b, $u]);
$ip(2, '10.1.0.2', '10.1.0.9');
$ip(3, '10.1.0.3', '10.1.0.9');
$ip(4, '10.1.0.4', '127.0.0.1');
check($same(2, [3, 4]) && $same(3, [2]) && !$same(4, [2, 3]) && !$same(2, []) && !$same(2, [2]), 'an address that two share, and not one everybody has');
$db->run('INSERT INTO `v4_household_members` (`house`, `userid`) VALUES (77, 2), (77, 3)');
check(!$same(2, [3, 4]), 'nor one that staff know to be a household');
$db->run("INSERT INTO `v4_marks` (`mark`, `userid`, `first_at`, `last_at`) VALUES (REPEAT('b', 32), 2, 1, ?), (REPEAT('b', 32), 3, 1, ?), (REPEAT('c', 32), 2, 1, 1), (REPEAT('c', 32), 4, 1, 1)", [time(), time()]);
check($same(2, [3]) && !$same(2, [4]), 'a computer is a computer, household or not, unless it was long ago');
$db->exec('DELETE FROM `v4_marks`');
$db->exec('DELETE FROM `v4_household_members`');
$db->exec("UPDATE `users` SET `lastip` = '10.1.0.9', `lasthome` = '10.1.0.9', `level` = GREATEST(`level`, 5), `laston` = UNIX_TIMESTAMP() WHERE `user_level` = 0 ORDER BY `userid` LIMIT 15");
check(!$same(2, [3, 4]), 'and an address that a crowd has says nothing');
foreach ([2, 3, 4] as $u) {
    $ip($u, "10.0.0.{$u}", "10.0.0.{$u}");
}

echo "\n# taking a side asks for little\n";
$db->exec('DELETE FROM `v4_big_sides`');
$late = $plan('till', $B, $W, 'Wren Laundry (resident)');
$db->exec("UPDATE `users` SET `level` = 40, `energy` = `maxenergy`, `location` = 1, `gang` = 0 WHERE `userid` IN (2, 3)");
big_side_take(3, $late, 'law');
$asked = $db->num_queries;
$why = big_side_take(2, $late, 'crew');
$asked = $db->num_queries - $asked;
check($why === null && $asked <= 14, 'with the eleven questions every page asks, a side stays about where a page may be', $asked);

echo "\n# the player's own\n";
$after = $kept();
check($after === $before, 'after all of that the player\'s company, their gang, the city funds and the turf are as they were', array_diff_assoc(array_map('json_encode', $after), array_map('json_encode', $before)));
check($one('SELECT COUNT(*) FROM `gangs` WHERE `gangMONEY` < 0') === 0 && $one('SELECT COUNT(*) FROM `v4_firms` WHERE `till` < 0') === 0, 'and nothing is below nothing');

echo "\n" . ($failed === 0 ? 'all good' : "{$failed} failed") . "\n";
exit($failed === 0 ? 0 : 1);
