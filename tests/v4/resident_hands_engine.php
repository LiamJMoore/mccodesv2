<?php
/**
 * LMCodes: the ordinary hands of residents' companies. tests/v4/resident_hands.py runs this against a fresh game:  php tests/v4/resident_hands_engine.php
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
$hands = fn (int $f): array => array_map('intval', array_column($db->all('SELECT `userid`, `wage` FROM `v4_resident_hands` WHERE `firm` = ? ORDER BY `userid`', [$f]), 'wage', 'userid'));
$cash = fn (): string => (string)json_encode($db->all('SELECT `userid`, `money`, `bankmoney`, `cybermoney` FROM `users` ORDER BY `userid`'));
/** What the owner does about the payroll, by itself. */
$look = function (int $id) use ($db): void {
    $db->transaction(function () use ($id): void {
        $f = firm_get($id, true);
        resident_hands_look($f);
        firm_save($f);
    });
};
$change = function (int $id, Closure $do) use ($db): void {
    $db->transaction(function () use ($id, $do): void {
        $f = firm_get($id, true);
        $do($f);
        firm_save($f);
    });
};
/** Books of a fortnight that made so much a day. */
$books = function (int $id, int $net) use ($db): void {
    $db->exec('DELETE FROM `v4_firm_books` WHERE `firm` = ?', [$id]);
    $db->exec('UPDATE `v4_firms` SET `opened` = ? WHERE `id` = ?', [time() - 30 * 86400, $id]);
    for ($d = 1; $d <= 14; $d++) {
        $db->exec('INSERT INTO `v4_firm_books` (`firm`, `day`, `sales`, `goods`) VALUES (?, ?, ?, ?)', [$id, firm_today() - $d, 200000 + $net, 200000]);
    }
};
/** One more day to close. Everybody on the payroll came before it. */
$back = function (int $id, int $days = 1) use ($db): void {
    $db->exec('UPDATE `v4_firms` SET `day` = `day` - ? WHERE `id` = ?', [$days, $id]);
    $db->exec('UPDATE `v4_resident_hands` SET `since` = ? WHERE `firm` = ?', [time() - 30 * 86400, $id]);
    $db->exec('UPDATE `v4_firm_staff` SET `since` = ? WHERE `firm` = ?', [time() - 30 * 86400, $id]);
    $db->exec('DELETE FROM `v4_firm_books` WHERE `firm` = ? AND `day` >= ?', [$id, firm_today() - $days]);
};
$book = fn (int $id): array => array_map('intval', $db->row('SELECT * FROM `v4_firm_books` WHERE `firm` = ? AND `day` = ?', [$id, firm_today() - 1]) ?? []);

/** The hands' share of a day, worked back from the books: they have it before the books are closed. */
$share = function (int $id, int $day) use ($db): int {
    $b = $db->row('SELECT * FROM `v4_firm_books` WHERE `firm` = ? AND `day` = ?', [$id, $day]);
    return (int)max(0, (firm_net($b) - MCC_RESIDENT_FIRM_GAIN * firm_gross(firm_get($id))) * MCC_HANDS_SHARE / (100 - MCC_HANDS_SHARE));
};

$db->exec('UPDATE `users` SET `laston` = 0');
$db->exec("UPDATE `settings` SET `conf_value` = '150' WHERE `conf_name` = 'resident_target'");
check(resident_move_in(150) === 150, 'a hundred and fifty move in');
$db->exec('UPDATE `v4_residents` SET `starts` = ?', [(int)date('G')]);
$db->exec('UPDATE `users` SET `level` = 40, `gang` = 0, `money` = 1000, `hospital` = 0, `jail` = 0 WHERE `user_level` = 0');
$db->exec('DELETE FROM `gangs`');
foreach (['v4_firms', 'v4_firm_staff', 'v4_resident_hands', 'v4_resident_means'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}

// the table by itself
check(count(MCC_HANDS) === count(MCC_FIRMS) && !array_diff_key(MCC_FIRMS, MCC_HANDS), 'every trade has work for hands');
$odd = [];
foreach (MCC_HANDS as $k => [$n, $wage]) {
    $good = resident_hands_bring($k, 1, $n, 1.0);
    $bill = $n * $wage;
    if ($good < $bill || $good > 2 * $bill || resident_hands_bring($k, 1, $n, 0.3) > $bill || $bill > 0.35 * MCC_FIRMS[$k]['gross'] || resident_hands_full($k, 6) <= $n || $wage > min(array_column(MCC_FIRMS[$k]['posts'], 4))) {
        $odd[$k] = [$good, $bill, MCC_FIRMS[$k]['gross']];
    }
}
check($odd === [], 'they are worth their wage when trade is good, not worth it when it is poor, and earn no more than anybody at a post', $odd);
check(resident_hands_bring('mine', 1, 10, 1.0) * 2 > resident_hands_bring('mine', 1, 20, 1.0), 'and each one more brings less than the last');

// taking on
$c = resident_firm_open('trucks');
$db->exec('UPDATE `v4_firms` SET `till` = 9000000 WHERE `id` = ?', [$c]);
$change($c, function (array &$f): void {
    $f['st']['slack'] = 0;
    $f['st']['roll'] = ['trade' => 1.0, 'pay' => 100, 'short' => 0];
});
$books($c, 20000);
$had = count($hands($c));
$look($c);
$n = count($hands($c));
check($n > $had && $n - $had <= max(8, (int)ceil(MCC_HANDS['trucks'][0] / 3) + 2), 'a company with trade takes some on, not all in a day', [$had, $n]);
for ($i = 0; $i < 8; $i++) {
    $look($c);
}
$all = $hands($c);
check(count($all) >= 8 && count($all) <= MCC_HANDS['trucks'][0] + 3, 'until it has as many as pay for themselves', count($all));
$both = $one('SELECT COUNT(*) FROM `v4_resident_hands` AS `h` WHERE EXISTS (SELECT 1 FROM `v4_firms` AS `f` WHERE `f`.`owner` = `h`.`userid`) OR EXISTS (SELECT 1 FROM `v4_firm_staff` AS `s` WHERE `s`.`userid` = `h`.`userid`) OR EXISTS (SELECT 1 FROM `users` AS `u` WHERE `u`.`userid` = `h`.`userid` AND `u`.`user_level` <> 0)');
check($both === 0, 'residents, and nobody who owns something or has a post');

// a day
$pockets = $cash();
$back($c);
$db->exec('DELETE FROM `v4_resident_means` WHERE `userid` IN (SELECT `userid` FROM `v4_resident_hands`)');
[$ill, $cell] = array_keys($all);
$db->exec('UPDATE `users` SET `hospital` = 900 WHERE `userid` = ?', [$ill]);
$db->exec('UPDATE `users` SET `jail` = 900 WHERE `userid` = ?', [$cell]);
$late = array_key_last($all);
$db->exec('UPDATE `v4_resident_hands` SET `since` = ? WHERE `userid` = ?', [firm_midnight(firm_today() - 1) + 3600, $late]);
$posts = $one('SELECT COALESCE(SUM(`wage`), 0) FROM `v4_firm_staff` WHERE `firm` = ?', [$c]);
$till = firm_get($c)['till'];
firm_settle($c);
$b = $book($c);
$now = $hands($c);
$due = array_sum(array_diff_key($now, [$ill => 1, $cell => 1, $late => 1]));
$got = $one('SELECT COALESCE(SUM(`m`.`saved`), 0) FROM `v4_resident_means` AS `m` INNER JOIN `v4_resident_hands` AS `h` ON `h`.`userid` = `m`.`userid`');
$more = $share($c, firm_today() - 1);
$odd = $b['losses'] > 0 && $got > $due + $more;                          // something that happened that evening is written down after they were paid
check($due > 0 && ($odd || abs($got - $due - $more) <= 2 * count($now) + 5), 'at the end of the day each has what they were promised, and their share of a good one', [$got, $due, $more]);
check($one('SELECT COUNT(*) FROM `v4_resident_means` WHERE `userid` IN (?, ?, ?)', [$ill, $cell, $late]) === 0, 'and nothing for one in bed, one in a cell, and one who came in the middle of it');
check($b['wages'] >= $got && $b['wages'] <= $got + $posts, 'the books say so', [$b['wages'], $got, $posts]);
check(firm_get($c)['till'] === $till + $b['sales'] + $b['other'] - $b['goods'] - $b['wages'] - $b['hands'] - $b['running'] - $b['fees'] - $b['upkeep'] - $b['losses'], 'and the till agrees with the books', [$till, firm_get($c)['till'], $b]);
$at = $db->all('SELECT `s`.`wage`, COALESCE(`m`.`saved`, 0) AS `saved` FROM `v4_firm_staff` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` AND `u`.`hospital` = 0 AND `u`.`jail` = 0 LEFT JOIN `v4_resident_means` AS `m` ON `m`.`userid` = `s`.`userid` WHERE `s`.`firm` = ?', [$c]);
check(count($at) > 0 && !array_filter($at, fn (array $r): bool => (int)$r['saved'] <= 0 || (int)$r['saved'] > (int)$r['wage']), 'residents at a post put theirs by in the same way', $at);
check($cash() === $pockets, 'and nobody has a cent more in a pocket or a bank, where a player could get at it');
$db->exec('UPDATE `users` SET `hospital` = 0, `jail` = 0 WHERE `userid` IN (?, ?)', [$ill, $cell]);

// a purse
$who = array_key_first($now);
$db->exec('REPLACE INTO `v4_resident_means` (`userid`, `saved`, `worth`, `at`, `next`) VALUES (?, 10000, 10000, ?, ?)', [$who, time() - 10 * 86400, MCC_HANDS_NEVER]);
resident_purses([$who => 500]);
$p = $db->row('SELECT * FROM `v4_resident_means` WHERE `userid` = ?', [$who]);
check(abs((int)$p['saved'] - (int)(10000 * exp(-0.3)) - 500) <= 2 && $p['saved'] === $p['worth'], 'what they put by is less what they lived on', $p);
check(!in_array($who, array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_resident_means` WHERE `next` <= ?', [time() + 3650 * 86400]), 'userid')), true), 'and they are never asked to look round for a company with it');
$db->exec('UPDATE `v4_resident_means` SET `saved` = 5000, `worth` = 90000, `at` = ?, `next` = ? WHERE `userid` = ?', [time() - 86400, time() + 86400, $who]);
resident_purses([$who => 500]);
$p = array_map('intval', $db->row('SELECT * FROM `v4_resident_means` WHERE `userid` = ?', [$who]));
check($p['saved'] === 5500 && $p['worth'] === 90500 && $p['next'] < MCC_HANDS_NEVER, 'one who saves for a company of their own has it on top of the rest', $p);

// standing still: a week is a week of days, each paid out of its own takings, one after another, and nothing is owed at the end
$back($c, 7);
$n = count($hands($c));
$till = firm_get($c)['till'];
firm_settle($c, 1);
check(firm_get($c)['day'] === firm_today() - 7, 'after a week of nothing the days are closed one at a time');
firm_settle($c, 9);
$w = $one('SELECT SUM(`wages`) FROM `v4_firm_books` WHERE `firm` = ? AND `day` >= ?', [$c, firm_today() - 7]);
check(firm_get($c)['day'] === firm_today() - 1 && $w <= 7 * (array_sum($hands($c)) + $posts) + intdiv(MCC_HANDS_SHARE * $one('SELECT SUM(`sales` + `other`) FROM `v4_firm_books` WHERE `firm` = ? AND `day` >= ?', [$c, firm_today() - 7]), 100) && count($hands($c)) === $n, 'and what seven days cost is what seven days cost, no more', [$w, array_sum($hands($c)), $posts, $n, count($hands($c)), firm_today() - firm_get($c)['day']]);
check($one('SELECT COUNT(*) FROM `v4_firm_owed`') === 0, 'with nobody owed anything');

// closed by order
$back($c);
$db->exec('DELETE FROM `v4_resident_means`');
$change($c, function (array &$f): void {
    $f['st']['shut'] = 1;
});
$bill = array_sum($hands($c));
firm_settle($c);
$got = $one('SELECT COALESCE(SUM(`m`.`saved`), 0) FROM `v4_resident_means` AS `m` INNER JOIN `v4_resident_hands` AS `h` ON `h`.`userid` = `m`.`userid`');
check($got > 0 && $got <= $bill / 2 && $got > $bill / 2 - 40, 'behind a locked door they have half of it', [$got, $bill]);

// no money
$short = function (int $id) use ($back, $change): void {
    $back($id);
    $change($id, function (array &$f): void {
        $f['till'] = 0;
        $f['pull'] = 1;
        $f['st']['shut'] = 1;
    });
    firm_settle($id);
};
$n = count($hands($c));
$short($c);
check(count($hands($c)) === $n, 'one day without all of it and they grumble');
$short($c);
check(count($hands($c)) === $n - (int)ceil($n / 2) && str_contains((string)$db->value('SELECT GROUP_CONCAT(`text`) FROM `v4_firm_log` WHERE `firm` = ?', [$c], ''), 'stopped coming in'), 'two and half of them walk', [count($hands($c)), $n]);
check(firm_get($c)['till'] >= 0, 'the till never goes under nothing for them');

// a bad week
$db->exec('UPDATE `v4_firms` SET `till` = 9000000, `pull` = 100 WHERE `id` = ?', [$c]);
$change($c, function (array &$f): void {
    $f['st']['roll'] = ['trade' => 1.0, 'pay' => 100, 'short' => 0];
});
$books($c, 20000);
for ($i = 0; $i < 6; $i++) {
    $look($c);
}
$n = count($hands($c));
$db->exec('UPDATE `v4_firms` SET `till` = 100 WHERE `id` = ?', [$c]);
$books($c, -20000);
$look($c);
$less = count($hands($c));
check($less < $n && $less > 0, 'a bad week and an empty till, and some are let go', [$n, $less]);
$db->exec('UPDATE `v4_firms` SET `till` = 9000000 WHERE `id` = ?', [$c]);
$change($c, function (array &$f): void {
    $f['st']['roll']['trade'] = 0.2;
});
$look($c);
check(count($hands($c)) < $less, 'with no trade most of them have nothing to do, and go', [$less, count($hands($c))]);

// a rival who pays more
$d = resident_firm_open('ships');
$city = firm_get($c)['city'];
$db->exec('UPDATE `v4_firms` SET `till` = 9000000, `city` = ? WHERE `id` = ?', [$city, $d]);
$db->exec('DELETE FROM `v4_resident_hands`');
$spare = resident_hands_find($city, 12);
check(count($spare) === 12 && count(array_unique($spare)) === 12, 'there are people to be had');
foreach ($spare as $id) {
    $db->exec('INSERT INTO `v4_resident_hands` (`userid`, `firm`, `wage`, `since`) VALUES (?, ?, 1000, 0)', [$id, $c]);
}
$db->exec("UPDATE `v4_residents` SET `state` = 0 WHERE `userid` NOT IN (" . implode(', ', $spare) . ')');         // and nobody else is
$came = 0;
$db->transaction(function () use ($d, &$came): void {
    $came = resident_hands_hire(firm_get($d, true), 5, 1700);
});
check($came === 2 && array_values($hands($d)) === [1700, 1700] && count($hands($c)) === 10, 'when nobody is free a few come over from a rival who pays a good deal less', [$came, $hands($d)]);
$db->transaction(function () use ($d, &$came): void {
    $came = resident_hands_hire(firm_get($d, true), 5, 1100);
});
check($came === 0, 'and not from one who pays much the same');
$db->exec('UPDATE `v4_residents` SET `state` = 1');

// something better to do
$id = array_key_first($hands($c));
$u = $db->row('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`location`, `r`.`home`, `r`.`trade`, `r`.`starts` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`userid` = ?', [$id]);
$own = 0;
$db->transaction(function () use ($id, $u, &$own): void {
    $p = resident_means($id, 40);
    $p['saved'] += MCC_FIRMS['stand']['price'];
    $own = resident_firm_found($u, $p, 'stand');
    resident_means_keep($p);
});
check($own > 0 && !isset($hands($c)[$id]) && $one('SELECT COUNT(*) FROM `v4_resident_hands` WHERE `userid` = ?', [$id]) === 0, 'one who opens a company of their own is nobody\'s hand');
$db->exec('UPDATE `v4_firms` SET `till` = 9000000 WHERE `id` = ?', [$c]);
$db->exec('DELETE FROM `v4_firm_staff` WHERE `firm` = ?', [$c]);
$n = count($hands($c));
$change($c, function (array &$f): void {
    resident_firm_crew($f);
});
$staff = array_map('intval', array_column(resident_firm_people($c), 'userid'));
check(count($staff) === array_sum(firm_places('trucks', 1)) && !array_intersect($staff, array_keys($hands($c))) && count($hands($c)) === max(0, $n - count($staff)), 'a post goes to one of the hands first, who has one job afterwards', [$staff, $n, count($hands($c))]);

// leaving, moving, closing
$left = array_keys($hands($c));
resident_quietly(fn () => resident_depart($left[0]));
check(!isset($hands($c)[$left[0]]) && $one('SELECT COUNT(*) FROM `v4_resident_means` WHERE `userid` = ?', [$left[0]]) === 0, 'one who leaves the city is off the payroll, purse and all');
$db->exec('UPDATE `v4_residents` SET `home` = ? WHERE `userid` = ?', [$city === 1 ? 2 : 1, $left[1]]);
resident_hands_moved($left[1]);
check(!isset($hands($c)[$left[1]]), 'so is one the water has moved to another');
$n = count($hands($d)) + count($hands($c));
$db->transaction(function () use ($c): void {
    resident_firm_shut($c, false);
});
check(firm_get($c)['state'] === 'closed' && $hands($c) === [] && count($hands($d)) > 0, 'a company that shuts has nobody on its payroll, and the others keep theirs', [$n, $hands($c)]);
$db->exec('INSERT INTO `v4_resident_hands` (`userid`, `firm`, `wage`, `since`) VALUES (?, ?, 100, 0), (?, ?, 100, 0)', [$left[2], $c, (int)firm_get($d)['owner'], $d]);
$db->exec('UPDATE `v4_resident_means` SET `at` = 1 WHERE `next` = ?', [MCC_HANDS_NEVER]);
$rest = count($hands($d));
$m = ['hands' => 1];
$other = new mysqli($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$other->query('SET innodb_lock_wait_timeout = 1');
/** Whether somebody else can write this now. */
$free = function (string $sql) use ($other): bool {
    try {
        return (bool)$other->query($sql);
    } catch (mysqli_sql_exception $e) {
        return $e->getCode() === 1205 ? false : throw $e;
    }
};
$went = 0;
$db->transaction(function () use (&$m, &$went, $free, $hands, $d): void {
    $went = resident_hands_tidy($m);
    $who = array_key_first($hands($d));
    check($free("UPDATE `v4_residents` SET `wins` = `wins` + 1 WHERE `userid` = {$who}") && $free("UPDATE `v4_firms` SET `ver` = `ver` + 1 WHERE `id` = {$d}"), 'looking over the payrolls holds up nobody who is on one, nor the company');
});
check($went === 2 && count($hands($d)) === $rest - 1 && $m['hands'] === 0, 'and once a day whoever was missed is found', [$went, $m]);
$db->run('UPDATE `v4_resident_hands` SET `userid` = 900000 + `userid` WHERE `firm` = ?', [$d]);
$m = ['hands' => 1];
$n = [resident_hands_tidy($m), $m['hands']];
for ($i = 0; $i < 2000 && $m['hands'] > 0; $i++) {
    $n[0] += resident_hands_tidy($m);
}
check($n[0] === $rest - 1 && $n[1] === MCC_HANDS_LOOK + 1 && $m['hands'] === 0, 'a part of them at a time, and all of them in the end', $n);
foreach (resident_hands_find($city, $rest) as $id) {
    $db->exec('INSERT INTO `v4_resident_hands` (`userid`, `firm`, `wage`, `since`) VALUES (?, ?, 1700, 0)', [$id, $d]);
}

// the water takes one away, and the company is not held by whoever writes that down
$id = array_key_last($hands($d));
$home = (int)$db->value('SELECT `home` FROM `v4_residents` WHERE `userid` = ?', [$id]);
$db->exec('UPDATE `v4_firms` SET `city` = ? WHERE `id` = ?', [$home, $d]);
resident_hands_moved($id);
check(isset($hands($d)[$id]), 'one who has not moved stays');
$db->transaction(function () use ($db, $id, $home, $d, $free): void {
    $db->exec('UPDATE `v4_residents` SET `home` = ? WHERE `userid` = ?', [$home === 1 ? 2 : 1, $id]);
    resident_hands_moved($id);
    check($free("UPDATE `v4_firms` SET `ver` = `ver` + 1 WHERE `id` = {$d}"), 'a move leaves the company to whoever wants it');
});
check(!isset($hands($d)[$id]), 'and takes the hand off its payroll');
$db->exec('UPDATE `v4_residents` SET `home` = ? WHERE `userid` = ?', [$home, $id]);

// pay that comes in while what somebody has put by is in hand
$id = array_key_first($hands($d));
$db->exec('REPLACE INTO `v4_resident_means` (`userid`, `saved`, `worth`, `at`, `next`) VALUES (?, 50000000, 0, ?, 1)', [$id, time()]);
$db->transaction(function () use ($id, $free): void {
    resident_means($id, 40);
    check(!$free("UPDATE `v4_resident_means` SET `saved` = `saved` + 77777 WHERE `userid` = {$id}"), 'a wage waits while the owner of the purse is counting it, and is not written over');
});
$db->exec('DELETE FROM `v4_resident_hands` WHERE `userid` = ?', [$id]);
$at = firm_get($d);
$db->exec('DELETE FROM `v4_firm_staff` WHERE `firm` = ?', [$d]);
$db->exec('INSERT INTO `v4_firm_staff` (`userid`, `firm`, `post`, `wage`, `since`) VALUES (?, ?, ?, 40000, ?)', [$id, $d, array_key_first(MCC_FIRMS['ships']['posts']), time() - 9 * 86400]);
$db->exec('UPDATE `v4_firms` SET `till` = 9000000, `day` = ? WHERE `id` = ?', [firm_today() - 2, $d]);
$u = $db->row('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`location`, `r`.`home`, `r`.`trade`, `r`.`starts` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`userid` = ?', [$id]);
$was = $left = 0;
$db->transaction(function () use ($id, $u, &$own, &$was, &$left): void {
    $p = resident_means($id, 40);
    $was = $p['saved'];
    $own = resident_firm_found($u, $p, 'stand');
    resident_means_keep($p);
    $left = $p['saved'];
});
$paid = 9000000 - firm_get($d)['till'];
check($own > 0 && $paid >= 40000 && $left === $was - MCC_FIRMS['stand']['price'] + $paid && $one('SELECT `saved` FROM `v4_resident_means` WHERE `userid` = ?', [$id]) === $left, 'one who gives up a post to open a company has the last of the pay', [$was, $paid, $left]);

// a till that cannot pay the last of it
$id = resident_hands_find($city, 1)[0];
$db->exec('INSERT INTO `v4_firm_staff` (`userid`, `firm`, `post`, `wage`, `since`) VALUES (?, ?, ?, 40000, ?)', [$id, $d, array_key_first(MCC_FIRMS['ships']['posts']), time() - 9 * 86400]);
$db->exec('UPDATE `v4_firms` SET `till` = 939 WHERE `id` = ?', [$d]);
$db->exec('DELETE FROM `v4_firm_owed`');
$pockets = $cash();
$change($d, function (array &$f) use ($db, $id): void {
    firm_part($f, $db->row('SELECT * FROM `v4_firm_staff` WHERE `userid` = ?', [$id]));
});
check($one('SELECT COUNT(*) FROM `v4_firm_owed`') === 0 && firm_get($d)['till'] === 0, 'a resident who goes has what there is, and nothing is owed');
$db->exec('INSERT INTO `v4_firm_owed` (`firm`, `userid`, `amount`) VALUES (?, ?, 939)', [$d, $id]);
$had = $one('SELECT `saved` FROM `v4_resident_means` WHERE `userid` = ?', [$id]);
$change($d, function (array &$f): void {
    $f['till'] = 5000;
    firm_pay_owed($f);
});
check($cash() === $pockets && abs($one('SELECT `saved` FROM `v4_resident_means` WHERE `userid` = ?', [$id]) - $had - 939) <= 1 && $one('SELECT COUNT(*) FROM `v4_firm_owed`') === 0, 'and what was owed from before goes where their wages go, not into a pocket');

// who has been here since before there were hands
$db->exec('UPDATE `v4_firms` SET `pull` = 30, `size` = 1, `opened` = ?, `till` = 9000000 WHERE `id` = ?', [time() - 60 * 86400, $d]);
$change($d, function (array &$f): void {
    unset($f['st']['roll']);
});
$look($d);
check(firm_get($d)['st']['roll']['trade'] <= 0.3, 'a company that was here before anybody had hands takes on as many as its own trade is worth', firm_get($d)['st']['roll']);

// bad days before good ones
$ids = resident_hands_find($city, 5);
$db->exec('DELETE FROM `v4_resident_hands` WHERE `firm` = ?', [$d]);
foreach ($ids as $id) {
    $db->exec('INSERT INTO `v4_resident_hands` (`userid`, `firm`, `wage`, `since`) VALUES (?, ?, 1000, 0)', [$id, $d]);
}
$day = function (int $sales, int $losses, int $behind) use ($db, $d): array {
    $out = [];
    $db->transaction(function () use ($d, $sales, $losses, $behind, &$out): void {
        $f = ['till' => 90000000] + firm_get($d, true);
        $f['st']['roll'] = ['trade' => 0.5, 'pay' => 100, 'short' => 0, 'behind' => $behind];
        $r = ['sales' => $sales, 'losses' => $losses, 'keep' => 0, 'notes' => []] + array_fill_keys(['other', 'goods', 'wages', 'hands', 'running', 'fees', 'upkeep'], 0);
        resident_hands_day($f, $r, 0.5, firm_midnight(firm_today() - 1), true);
        $out = [$r['wages'], $f['st']['roll']['behind']];
    });
    return $out;
};
$gross = firm_gross(firm_get($d));
[$bad, $good, $after] = [$day(0, 2 * $gross, 0), $day(3 * $gross, 0, 0), $day(3 * $gross, 0, -2 * $gross)];
check($bad[0] === 5000 && $bad[1] < -$gross && $good[0] > 5000 + $gross && $good[1] === 0, 'a bad day is the owner\'s, and of a good one they have their share', [$bad, $good, $gross]);
check(abs(($good[0] - $after[0]) - 2 * $gross * MCC_HANDS_SHARE / 100) < 0.05 * $gross && $day(0, 90 * $gross, 0)[1] === -MCC_HANDS_BEHIND * $gross, 'once the bad ones before it are made good, as far back as that goes', [$good, $after]);
$db->exec('UPDATE `v4_firms` SET `city` = ? WHERE `id` = ?', [$city, $d]);

// building goes by results
$heir = array_key_first($hands($d));
$own = (int)firm_get($d)['owner'];
$db->exec('INSERT INTO `v4_lives` (`userid`, `heir`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `heir` = VALUES(`heir`)', [$own, $heir]);
$db->exec('UPDATE `users` SET `level` = 90 WHERE `userid` = ?', [$heir]);
$went = life_hand_over($own, 'firm');
check($went !== [] && firm_get($d)['owner'] === $heir && $one('SELECT COUNT(*) FROM `v4_resident_hands` WHERE `userid` = ?', [$heir]) === 0, 'a hand who is left the company works for nobody', $went);
$keen = 0;
foreach ($db->all('SELECT `r`.`userid` FROM `v4_residents` AS `r` WHERE `r`.`state` = 1 AND NOT EXISTS (SELECT 1 FROM `v4_firms` AS `f` WHERE `f`.`owner` = `r`.`userid`)
    AND NOT EXISTS (SELECT 1 FROM `v4_firm_staff` AS `s` WHERE `s`.`userid` = `r`.`userid`) AND NOT EXISTS (SELECT 1 FROM `v4_resident_hands` AS `h` WHERE `h`.`userid` = `r`.`userid`)') as $r) {
    $keen = resident_drive((int)$r['userid']) > resident_drive($keen) || $keen === 0 ? (int)$r['userid'] : $keen;
}
$db->exec('UPDATE `v4_firms` SET `owner` = ? WHERE `id` = ?', [$keen, $d]);
$grow = function (int $stars, int $net) use ($db, $d, $books): bool {
    $db->exec('UPDATE `v4_firms` SET `size` = 1, `stars` = ?, `till` = 30000000 WHERE `id` = ?', [$stars, $d]);
    $books($d, $net);
    $did = false;
    for ($i = 0; $i < 40 && !$did; $i++) {
        $db->transaction(function () use ($d, &$did): void {
            $f = firm_get($d, true);
            $p = ['saved' => 0] + resident_means((int)$f['owner'], 40);
            $did = resident_firm_grow($f, $p, 1000);
            firm_save($f);
        });
    }
    return $did;
};
check($grow(4, 150000), 'a company that makes money builds, whatever the stars say of the paint');
check(!$grow(8, 0), 'one that makes none does not, for all its stars');
check(!$grow(8, -50000) && !$grow(1, 150000), 'nor one that loses it, nor one with no name at all');

echo $failed ? "\n{$failed} FAILED\n" : "\nall good\n";
exit($failed ? 1 : 0);
