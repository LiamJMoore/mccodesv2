<?php
/** Deeds, leases and rents, with the clock in our own hands. Run by tests/v4/letting.py. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
foreach (['version', 'helpers', 'Ui', 'Art', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress'] as $f) {
    require "engine/{$f}.php";
}
foreach (glob('engine/mods/*.php') as $f) {
    require_once $f;
}
require 'global_func.php';
$set = [];
include 'config.php';
require "class/class_db_{$_CONFIG['driver']}.php";
$db = new database();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
$bad = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok ? '' : "\n      " . json_encode($detail)) . "\n";
    $bad += $ok ? 0 : 1;
}
$price = fn (int $will): int => deed_houses()[$will]['price'];
$money = fn (int $u): int => (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = ?', [$u]);
$will = fn (int $u): int => (int)$db->value('SELECT `maxwill` FROM `users` WHERE `userid` = ?', [$u]);
$deed = fn (int $id): ?array => ($d = $db->row('SELECT * FROM `v4_deeds` WHERE `id` = ?', [$id])) === null ? null : deed_ints($d);
$told = fn (int $u): string => implode(' | ', array_column($db->all('SELECT `evTEXT` FROM `events` WHERE `evUSER` = ? ORDER BY `evID`', [$u]), 'evTEXT'));
// the houses the tests need, whatever the installer left
$db->exec('DELETE FROM `houses`');
foreach ([[100, 0, 'Room'], [150, 12000, 'Bedsit'], [220, 40000, 'Flat'], [320, 110000, 'Terrace'], [450, 280000, 'Lifeboat'], [1000, 2700000, 'Lock House'], [2500, 26000000, 'Crane Estate']] as [$w, $p, $n]) {
    $db->insert('houses', ['hWILL' => $w, 'hPRICE' => $p, 'hNAME' => $n]);
}
$clear = function () use ($db): void {
    foreach (['v4_deeds', 'v4_mortgages', 'v3_spouses', 'v4_home', 'v4_home_fittings', 'events', 'v3_ledger', 'v3_loans'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    $db->exec("UPDATE `users` SET `level` = 20, `money` = 1000000, `bankmoney` = 0, `maxwill` = 100, `will` = 100, `jail` = 0, `hospital` = 0, `lastip` = CONCAT('10.9.', `userid`, '.1'), `lastip_login` = CONCAT('10.9.', `userid`, '.1'), `lastip_signup` = CONCAT('10.9.', `userid`, '.1') WHERE `userid` IN (2, 3, 4)");
};
$day = 86400;
$t = time();

// ---- owning
$clear();
check(deed_buy(2, 220) === null && $money(2) === 1000000 - $price(220) && deed_count(2) === 1 && $will(2) === 100, 'a house can be bought and not lived in');
check(deed_buy(2, 100) !== null && deed_buy(2, 2500) !== null && deed_buy(2, 7) !== null && deed_count(2) === 1, 'not the shed, not one that is out of reach, and not one that is not there');
$id = deeds_of(2)[0]['id'];
check(deed_sell(3, $id) !== null && deed_move(3, $id) !== null && deed_list(3, $id, 200, 7) !== null, 'somebody else can do nothing with it');
$db->exec('UPDATE `users` SET `maxwill` = 320, `will` = 200 WHERE `userid` = 2');
check(deed_move(2, $id) === null && $will(2) === 220 && $deed($id)['will'] === 320 && (int)$db->value('SELECT `will` FROM `users` WHERE `userid` = 2') === 0, 'moving swaps the two houses, and takes the will');
$db->exec('UPDATE `users` SET `maxwill` = 100 WHERE `userid` = 2');
check(deed_move(2, $id) === null && $will(2) === 320 && deed_count(2) === 0, 'nobody keeps the deed to a room over a pub');
$clear();
for ($i = 0; $i < 9; $i++) {
    deed_buy(2, 150);
}
check(deed_count(2) === MCC_DEEDS_MAX && $money(2) === 1000000 - MCC_DEEDS_MAX * 12000, 'there is an end to it, and nothing is paid for the one too many');
$m = $money(2);
check(deed_sell(2, deeds_of(2)[0]['id']) === null && $money(2) === $m + 12000, 'a deed sells for what the house costs');

// ---- the terms
$clear();
$db->exec('UPDATE `users` SET `money` = 5000000 WHERE `userid` = 2');
deed_buy(2, 450);
$id = deeds_of(2)[0]['id'];
[$low, $fair, $high] = deed_rents($price(450));
check([$low, $fair, $high] === [840, 1680, 3360], 'the board has its limits', [$low, $fair, $high]);
check(deed_list(2, $id, $low - 1, 7) !== null && deed_list(2, $id, $high + 1, 7) !== null && deed_list(2, $id, $fair, 5) !== null && deed_list(2, $id, $fair, 7) === null, 'and nothing outside them is taken');
check(deed_rent(2, $id, 0, $fair, 7, false) !== null, 'nobody rents from themselves');
$db->exec("UPDATE `users` SET `lastip` = '10.9.2.1' WHERE `userid` = 3");
check(deed_rent(3, $id, 0, $fair, 7, false) !== null, 'or from their own other name');
$db->exec("UPDATE `users` SET `lastip` = '10.9.3.1', `level` = 19 WHERE `userid` = 3");
check(deed_rent(3, $id, 0, $fair, 7, false) !== null && $will(3) === 100, 'a level 19 cannot have what a level 20 can');
$db->exec('UPDATE `users` SET `level` = 20 WHERE `userid` = 3');
check(deed_rent(3, $id, 0, $fair - 1, 7, false) !== null && $money(3) === 1000000, 'the terms are the ones on the page');
$db->exec('UPDATE `users` SET `maxwill` = 450 WHERE `userid` = 3');
check(deed_rent(3, $id, 0, $fair, 7, false) !== null, 'nobody rents what they have');
$db->exec('UPDATE `users` SET `maxwill` = 150, `will` = 150 WHERE `userid` = 3');

// ---- day by day
$was = $money(2);
check(deed_rent(3, $id, 0, $fair, 7, false, $t) === null && $will(3) === 450 && $money(3) === 1000000 - $fair && $money(2) === $was + 1512, 'a day at the door: the tenant has the will bar, the owner nine tenths of the rent', [$money(3), $money(2) - $was]);
check(deed_home(3) === 150 && deed_rent(4, $id, 0, $fair, 7, false, $t) !== null && deed_sell(2, $id) !== null && deed_move(2, $id) !== null && deed_list(2, $id, $low, 3) !== null, 'while they are there nobody else can have it, and it is not sold over their head');
check(deed_rent(3, 0, 320, deed_rents($price(320))[2], 7, false, $t) !== null, 'one lease at a time');
deeds_tick($t + $day - 10);
check($money(3) === 1000000 - $fair, 'nothing is taken before it is due');
deeds_tick($t + $day + 10);
deeds_tick($t + $day + 20);
check($money(3) === 1000000 - 2 * $fair, 'a day is taken once');
deeds_tick($t + 3 * $day + 10);
check($money(3) === 1000000 - 4 * $fair && $money(2) === $was + 4 * 1512, 'and a night when the clock stood still is caught up');
$db->exec('UPDATE `users` SET `money` = 100, `bankmoney` = 5000 WHERE `userid` = 3');
deeds_tick($t + 4 * $day + 10);
check($money(3) === 0 && (int)$db->value('SELECT `bankmoney` FROM `users` WHERE `userid` = 3') === 5100 - $fair, 'an empty pocket is made up from the bank');
$db->exec('UPDATE `users` SET `money` = 5, `bankmoney` = 5 WHERE `userid` = 3');
deeds_tick($t + 5 * $day + 10);
check($deed($id)['late'] > 0 && $will(3) === 450 && $money(3) === 5 && str_contains($told(3), 'two days'), 'a rent that is not there is late, and said so');
$db->exec('UPDATE `users` SET `money` = 50000 WHERE `userid` = 3');
deeds_tick($t + 5 * $day + 4000);
check($deed($id)['late'] === 0 && $money(3) === 50000 - $fair, 'and can be made good');
deeds_tick($t + 7 * $day + 10);
check($will(3) === 150 && $deed($id)['tenant'] === null && $deed($id)['listed'] === 1 && $money(3) === 50000 - 2 * $fair, 'after seven days they are home, seven days are paid, and it is on the board', [$will(3), $deed($id), $money(3)]);
check((int)$db->value('SELECT `will` FROM `users` WHERE `userid` = 3') <= 150, 'with no more will than their own house holds');

// ---- all at once, and leaving
$db->exec('UPDATE `users` SET `money` = 1000000 WHERE `userid` = 3');
deed_rent(3, $id, 0, $fair, 7, true, $t);
check($money(3) === 1000000 - 7 * $fair && $deed($id)['held'] === 6 * $fair, 'all of it can be paid now, and is kept until it is earned');
deeds_tick($t + $day + 1);
check(deed_notice(3, $id, $t + $day + 2) === null && $deed($id)['ends'] === $t + 2 * $day + 2, 'a tenant gives a day');
deeds_tick($t + 2 * $day + 3);
check($money(3) === 1000000 - 3 * $fair && $will(3) === 150, 'and has back what they did not live', [$money(3), $fair]);
deed_rent(3, $id, 0, $fair, 7, true, $t);
check(deed_notice(4, $id, $t) !== null && deed_notice(2, $id, $t) === null && $deed($id)['ends'] === $t + 3 * $day && $will(3) === 450, 'an owner gives three, and nobody is put out before that');
deeds_tick($t + 3 * $day);
check($will(3) === 150 && $deed($id)['listed'] === 0, 'then it is empty, and not on the board');
$db->exec('UPDATE `users` SET `money` = ? WHERE `userid` = 3', [$fair]);
deed_list(2, $id, $fair, 7);
deed_rent(3, $id, 0, $fair, 7, false, $t);
deeds_tick($t + $day + 1);
deeds_tick($t + 2 * $day);
check($will(3) === 450, 'late is not out');
deeds_tick($t + 3 * $day + 2);
check($will(3) === 150 && str_contains($told(3), 'lock has been changed'), 'two days late is');

// ---- fittings, spouses, the city's own, and the house coming down
$db->exec('UPDATE `users` SET `money` = 1000000 WHERE `userid` = 3');
deed_rent(3, 0, 320, deed_rents($price(320))[2], 3, true, $t);
$l = deed_lease(3);
check($will(3) === 320 && $l['owner'] === 0, 'the city lets too', $l);
hide_place(3);
$db->exec('UPDATE `v4_home` SET `will` = 320 WHERE `userid` = 3');
foreach ([[1, 'safe'], [2, 'garden'], [3, 'door'], [4, 'bed']] as [$room, $kind]) {
    $db->run('INSERT INTO `v4_home_fittings` (`userid`, `kind`, `level`, `room`) VALUES (3, ?, 1, ?)', [$kind, $room]);
}
$db->exec('INSERT INTO `v3_spouses` (`userid`, `spouse`, `since`) VALUES (3, 4, 1), (4, 3, 1)');
$db->exec('UPDATE `users` SET `maxwill` = 450 WHERE `userid` = 4');
check(marriage_move_in(3) !== null && $will(3) === 320, 'nobody moves in with their spouse on somebody else\'s lease');
deeds_tick($t + 3 * $day + 1);
hide_place(3);
check(deed_lease(3) === null && (int)$db->value('SELECT COUNT(*) FROM `v4_deeds` WHERE `owner` = 0') === 0 && (int)$db->value('SELECT COUNT(*) FROM `v4_home_fittings` WHERE `userid` = 3') === 4, 'the city keeps no empty houses, and every fitting is still the tenant\'s');
check(marriage_move_in(3) === null && deed_rent(3, $id, 0, $fair, 7, false, $t) !== null && deed_move(3, $id) !== null, 'and somebody who lives with their spouse takes no lease');
marriage_move_out(3);
$db->exec('DELETE FROM `v3_spouses`');
deed_list(2, $id, $fair, 7);
deed_rent(3, $id, 0, $fair, 7, true, $t);
[$a, $b] = [$money(2), $money(3)];
deeds_torn_down(450, $price(450), 'Lifeboat');
check($will(3) === 150 && $money(3) === $b + 6 * $fair && $money(2) === $a + $price(450) && $deed($id) === null, 'when a house comes down the tenant is home, and the owner is paid for it');
$in = (int)$db->value("SELECT COALESCE(SUM(`delta`), 0) FROM `v3_ledger` WHERE `userid` IN (2, 3) AND `wallet` = 'money'");
check((int)$db->value('SELECT COUNT(*) FROM `v3_ledger` WHERE `userid` = 3') > 5, 'every rent is in the ledger', $in);

// ---- the gym
$rows = [];
foreach ([1, 5, 10, 15, 20, 30, 50] as $level) {
    $rows[$level] = deed_reach($level);
}
check($rows[1] === 100 && $rows[10] === 220 && $rows[20] === 450 && $rows[50] === 1000, 'what can be rented goes up with the level, as an heir\'s house does', $rows);

// ---- mortgages
$clear();
$loan = fn (int $u): array => mortgages_of($u, $GLOBALS['t'])[0] ?? [];
$m450 = mortgage_terms($price(450));
check($m450 === ['down' => 84000, 'loan' => 196000, 'week' => 24500 + 8820], 'three tenths at the desk, the rest over eight weeks', $m450);
$db->exec('UPDATE `users` SET `level` = 4 WHERE `userid` = 2');
check(mortgage_buy(2, 150, $t) !== null, 'the bank does not know somebody of level 4');
$db->exec('UPDATE `users` SET `level` = 15 WHERE `userid` = 2');
check(mortgage_buy(2, 450, $t) !== null && $money(2) === 1000000, 'it does not lend on a house that belongs to a higher level, whatever is in the pocket');
$db->exec('UPDATE `users` SET `level` = 55, `money` = 90000000 WHERE `userid` = 2');
check(mortgage_buy(2, 2500, $t) !== null && $money(2) === 90000000, 'or more than their pay could carry');
$db->exec('UPDATE `users` SET `level` = 20, `money` = 83999 WHERE `userid` = 2');
check(mortgage_buy(2, 450, $t) !== null && deed_count(2) === 0, 'or without the deposit');
$db->exec('UPDATE `users` SET `money` = 1000000 WHERE `userid` = 2');
check(mortgage_buy(2, 450, $t) === null && $money(2) === 916000 && deed_count(2) === 1 && $loan(2)['owed'] === 196000, 'then the house is theirs, as a deed');
$id = deeds_of(2)[0]['id'];
check(deed_sell(2, $id) !== null, 'it cannot be sold while the bank has the paper');
$db->exec('UPDATE `users` SET `maxwill` = 320 WHERE `userid` = 2');
check(deed_move(2, $id) === null && $will(2) === 450 && $loan(2)['deed'] === 0 && $loan(2)['will'] === 450 && deed_sell(2, $id) === null, 'moving in takes the mortgage along, and the old house can be sold', $loan(2));
$db->exec('UPDATE `users` SET `money` = 300000, `bankmoney` = 10000 WHERE `userid` = 2');
mortgages_tick($t + 7 * $day - 5);
check($money(2) === 300000, 'nothing is taken early');
mortgages_tick($t + 7 * $day);
mortgages_tick($t + 7 * $day + 60);
check($money(2) === 300000 - 33320 && $loan(2)['owed'] === 171500, 'a week is a week, once', [$money(2), $loan(2)]);
$took = 0;
check(mortgage_pay(2, $loan(2)['id'], 100, $took, $t + 8 * $day) !== null && mortgage_pay(3, $loan(2)['id'], 50000, $took, $t + 8 * $day) !== null, 'less than the interest is nothing, and nobody pays for somebody else');
$m = $money(2);
check(mortgage_pay(2, $loan(2)['id'], 99999999, $took, $t + 7 * $day) === null && $took === 171500 && $money(2) === $m - 171500 && mortgages_of(2) === [], 'it can be paid off any day, for what is owed and the days it was owed', $took);
check($will(2) === 450, 'and the house stays');

// the whole of it, week by week
$db->exec('UPDATE `users` SET `money` = 1000000, `maxwill` = 100 WHERE `userid` = 2');
$db->exec('DELETE FROM `v4_deeds`');
mortgage_buy(2, 450, $t);
$m = $money(2);
for ($i = 1; $i <= 9; $i++) {
    mortgages_tick($t + $i * 7 * $day);
}
check(mortgages_of(2) === [] && $m - $money(2) > 196000 * 1.18 && $m - $money(2) < 196000 * 1.22, 'eight weeks and a fifth more than was lent', $m - $money(2));

// not paying
$db->exec('DELETE FROM `v4_deeds`');
$db->exec('UPDATE `users` SET `money` = 1000000, `level` = 20 WHERE `userid` IN (2, 3)');
mortgage_buy(2, 450, $t);
$id = deeds_of(2)[0]['id'];
deed_list(2, $id, $fair, 30);
check(deed_rent(3, $id, 0, $fair, 30, true, $t) === null, 'a mortgaged house can be let');
$db->exec('UPDATE `users` SET `money` = 0, `bankmoney` = 0 WHERE `userid` = 2');
mortgages_tick($t + 7 * $day);
$one = $loan(2);
check($one['missed'] === 1 && $one['owed'] === 196000 + 8820 + 1960 && $one['due'] === $t + 10 * $day && $deed($id)['ends'] === $t + 30 * $day, 'the first time is a warning and one percent', $one);
mortgages_tick($t + 10 * $day);
check($loan(2)['missed'] === 2 && $deed($id)['ends'] === $t + 13 * $day && str_contains($told(3), 'three days'), 'the second is a last letter, and the tenant is told');
$db->exec('UPDATE `users` SET `money` = 100000 WHERE `userid` = 2');
mortgage_pay(2, $loan(2)['id'], 60000, $took, $t + 11 * $day);
check($loan(2)['missed'] === 0 && $loan(2)['due'] === $t + 18 * $day, 'a week paid puts it right', $loan(2));
$db->exec('UPDATE `users` SET `money` = 0 WHERE `userid` = 2');
$db->exec('UPDATE `v4_deeds` SET `ends` = ? WHERE `id` = ?', [$t + 30 * $day, $id]);
mortgages_tick($t + 18 * $day);
mortgages_tick($t + 21 * $day);
$db->exec('UPDATE `v4_deeds` SET `ends` = ? WHERE `id` = ?', [$t + 30 * $day, $id]);
$last = mortgages_of(2, $t + 24 * $day)[0];
$held = $deed($id)['held'];
$b = $money(3);
mortgages_tick($t + 24 * $day);
check(mortgages_of(2) === [] && $deed($id) === null && $money(2) === 252000 - $last['all'], 'the third time it is sold, and what is over is theirs', [$money(2), $last]);
check($will(3) === 100 && $money(3) === $b + $held, 'the tenant is home with what they paid ahead');
$db->exec('UPDATE `users` SET `money` = 1000000 WHERE `userid` = 2');
check(mortgage_buy(2, 150, $t + 30 * $day) !== null && mortgage_buy(2, 150, $t + 60 * $day) === null, 'the bank remembers for a month');
check(mortgage_buy(2, 220, $t + 61 * $day) === null && mortgage_buy(2, 150, $t + 61 * $day) !== null, 'two at a time');
$db->exec('DELETE FROM `v4_mortgages`');
$db->exec('DELETE FROM `v4_deeds`');
mortgage_buy(2, 320, $t);
deed_move(2, deeds_of(2)[0]['id']);
$db->exec('UPDATE `users` SET `money` = 0, `will` = 300 WHERE `userid` = 2');
foreach ([7, 10, 13] as $n) {
    mortgages_tick($t + $n * $day);
}
check($will(2) === 100 && (int)$db->value('SELECT `will` FROM `users` WHERE `userid` = 2') === 100 && $money(2) > 0, 'and when it is the house they live in, they are back over the pub', [$will(2), $money(2)]);
check(array_filter(range(1, 100), fn (int $l): bool => mortgage_limit($l) > 0 && mortgage_limit($l) * (1 / MCC_MORTGAGE_WEEKS + MCC_MORTGAGE_RATE / 1000) > ordinary_day($l) * 7 * 0.36) === [], 'at no level does the first week take more than a third or so of what they earn');
$best = max(array_map(fn (int $days, int $rate): float => $rate * 7 / $days, array_keys(MCC_INVEST_TERMS), MCC_INVEST_TERMS));
check(MCC_MORTGAGE_RATE > $best && MCC_MORTGAGE_RATE > MCC_RENT_FAIR * 7 * (100 - MCC_RENT_TAX) / 1000, 'and borrowed money costs more than it brings, invested or let at a fair rent', $best);

exit($bad > 0 ? 1 : 0);
