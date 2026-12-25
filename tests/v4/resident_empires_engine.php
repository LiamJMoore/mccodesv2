<?php
/**
 * LMCodes: how residents come by companies, and lose them, below the pages. tests/v4/resident_empires.py runs this against a fresh game:  php tests/v4/resident_empires_engine.php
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
$said = fn (int $id): string => (string)$db->value('SELECT `evTEXT` FROM `events` WHERE `evUSER` = ? ORDER BY `evID` DESC LIMIT 1', [$id], '');
$step = function (int $times = 1): void {
    for ($m = ['firm' => PHP_INT_MAX]; $times-- > 0;) {
        resident_firms_step($m);
    }
};
$purse = fn (int $id): int => $one('SELECT `saved` FROM `v4_resident_means` WHERE `userid` = ?', [$id]);
$due = fn () => $db->exec('UPDATE `v4_resident_means` SET `next` = 0');
$db->exec('UPDATE `users` SET `laston` = 0');
$db->exec("UPDATE `settings` SET `conf_value` = '200' WHERE `conf_name` = 'resident_target'");
for ($i = 0; $i < 5 && $one('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1') < 200; $i++) {
    resident_move_in(200);
}
$db->exec('UPDATE `v4_residents` SET `starts` = ?', [(int)date('G')]);
$db->exec('UPDATE `users` SET `level` = 60, `gang` = 0, `money` = 1000, `hospital` = 0, `jail` = 0 WHERE `user_level` = 0');
foreach (['gangs', 'v4_firms', 'v4_firm_staff', 'v4_resident_means', 'v4_firm_sales', 'v4_power_log', 'v4_resident_sway', 'v4_wire'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}
$db->exec('UPDATE `users` SET `laston` = ?, `level` = 20, `money` = 0 WHERE `userid` IN (2, 3, 4)', [time()]);
$all = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
check(count($all) === 200, 'two hundred live here', count($all));

// who puts money by
$m = ['firm' => PHP_INT_MAX];
$step(1);
resident_means_seed($m);
$keen = array_values(array_filter($all, fn (int $id): bool => resident_drive($id) >= MCC_RESIDENT_MEANS_DRIVE));
check(array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_resident_means` ORDER BY `userid`'), 'userid')) === $keen && count($keen) > 20, 'the driven ones put money by for a company, and nobody else', count($keen));
check($one('SELECT MAX(`money`) FROM `users` WHERE `user_level` = 0') === 1000, 'none of it is in their pockets, where a player could get at it');
[$in, $out] = resident_means_day($keen[0], 60);
$lives = function (int $saved, array $days) use ($db, $keen): int {
    $db->exec('UPDATE `v4_resident_means` SET `saved` = ?, `at` = ? WHERE `userid` = ?', [$saved, time(), $keen[0]]);
    foreach ($days as $n) {
        $db->exec('UPDATE `v4_resident_means` SET `at` = ? WHERE `userid` = ?', [time() - $n * 86400, $keen[0]]);
        resident_means_keep(resident_means($keen[0], 60));
    }
    return (int)$db->value('SELECT `saved` FROM `v4_resident_means` WHERE `userid` = ?', [$keen[0]]);
};
check(abs($lives(0, [30]) - $lives(0, [10, 10, 10])) <= 100 && $lives(0, [1]) > 0, 'a month is worth the same however often it is looked at');
check($lives(0, [2000]) <= $in / $out && $lives((int)($in / $out * 100), [2000]) < $in / $out * 1.01, 'and what they have finds its own level, from below and from above', [$in / $out]);
check(resident_head(7) === resident_head(7) && resident_head(7, 'garage', 'grease') === min(100, resident_head(7) + MCC_RESIDENT_HEAD_TRADE) && resident_head(7, 'garage', 'tailor') === resident_head(7), 'a head for business is born with, and better in a trade they know');

// what somebody goes in for
$who = fn (int $id): array => $db->row('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`location`, `u`.`maxwill`, `r`.`home`, `r`.`trade`, `r`.`starts` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`userid` = ?', [$id]);
$fresh = function (): void {
    unset($GLOBALS['mcc_resident_trades']);
};
$picks = function (int $id, int $saved, int $class, int $level = 60) use ($who, $fresh): array {
    $fresh();
    $out = [];
    for ($i = 0; $i < 60; $i++) {
        ($k = resident_firm_choose(['level' => $level] + $who($id), $saved, $class)) !== '' && $out[$k] = MCC_FIRMS[$k]['price'];
    }
    return $out;
};
$db->exec('UPDATE `v4_residents` SET `state` = 2 WHERE `state` <> 1');
$sharp = $keen;
usort($sharp, fn (int $a, int $b): int => resident_head($b) <=> resident_head($a));
[$best, $worst] = [$sharp[0], end($sharp)];
$got = $picks($best, 200000, 1);
check($got && max($got) * 1.2 <= 200000 && $picks($best, 1000, 1) === [], 'they go in for what they can pay for', $got);
check(!array_filter(array_keys($picks($best, 900000000, 1, 5)), fn (string $k): bool => MCC_FIRMS[$k]['level'] > 5), 'and at the level players need for it');
for ($i = 0; $i < 6; $i++) {
    resident_firm_open('garage');
}
$fresh();
check($one("SELECT COUNT(*) FROM `v4_firms` WHERE `kind` = 'garage' AND `npc` = 1") === 6 && !isset($picks($best, 900000000, 1)['garage']) && resident_firm_crowd('garage') < 0.6, 'nobody with sense goes into a full trade', resident_firm_crowd('garage'));
$db->exec("DELETE FROM `v4_firms`");
$db->exec("DELETE FROM `v4_firm_staff`");
$db->exec("DELETE FROM `v4_power_log`");
$db->exec("DELETE FROM `v4_wire`");

// opening one
$open = function (int $id, string $kind, int $saved) use ($db, $who, $fresh): int {
    $fresh();
    $firm = 0;
    firm_world();
    $db->transaction(function () use ($db, $id, $kind, $saved, $who, &$firm): void {
        $u = $who($id);
        $p = ['saved' => $saved] + resident_means($id, 60);
        $firm = resident_firm_found($u, $p, $kind);
        resident_means_keep(['next' => time() + 86400] + $p);
    });
    return $firm;
};
[$a, $b, $c, $d] = array_slice($sharp, 0, 4);
check($open($a, 'garage', 50000) === 0 && $purse($a) === 50000, 'without the price there is no company');
$g = $open($a, 'garage', 1000000);
check($g > 0 && $purse($a) === 1000000 - MCC_FIRMS['garage']['price'] && firm_get($g)['till'] === intdiv(MCC_FIRMS['garage']['price'] * MCC_FIRMS['garage']['float'], 100), 'it costs what it costs a player, with the same in the till');
check($open($a, 'press', 9000000) === 0 && $purse($a) === 9000000, 'one company to an owner');
$x = $open($a, 'casino', 90000000);
check($x > 0 && firm_get($x)['class'] === 2, 'and a giant beside it');
check($one("SELECT COUNT(*) FROM `v4_wire`") === 0 && $one("SELECT COUNT(*) FROM `v4_power_log` WHERE `field` = 'firm' AND `kind` = 'opened'") === 2 && $one("SELECT `weight` FROM `v4_power_log` WHERE `firm` = ?", [$x]) === 3 && sway_of($a) > 40, 'who has it is on record, the giant as history, and it counts for something', sway_of($a));
check((int)$user($a)['money'] === 1000, 'through nobody\'s pocket');

// money does not come from nowhere in the owner's morning
$books = fn (int $f): int => $one('SELECT SUM(`put` - `drawn` - `running` - `upkeep` - `built` - `losses` + `other`) FROM `v4_firm_books` WHERE `firm` = ?', [$f]);
$db->exec('UPDATE `v4_firms` SET `till` = 3000000, `stars` = 8, `opened` = `opened` - 2592000 WHERE `id` = ?', [$g]);
$have = $purse($a) + 3000000;
$was = $books($g);
$worth = firm_worth(firm_get($g));
resident_firm_look($g);
$f = firm_get($g);
check($f['till'] < 3000000 && $f['till'] - 3000000 === $books($g) - $was, 'every dollar out of the till is in its books', [$f['till'], $books($g) - $was]);
check(abs($purse($a) + $f['till'] + (firm_worth($f) - $worth) - $have) <= max(20000, $have / 1000), 'and is in the owner\'s purse, or built into the place', [$purse($a), $f['till'], firm_worth($f), $have]);

// building
$grown = 0;
for ($i = 0; $i < 400 && $f['size'] < 3; $i++) {
    $fresh();
    $db->transaction(function () use (&$f, $g, $a): void {
        $f = ['stars' => 8] + firm_get($g, true);
        $p = ['saved' => 50000000] + resident_means($a, 60);
        $price = firm_build_price($f, 'size');
        $was = [$f['size'], $f['wa'], $f['wb'], $f['till'] + $p['saved']];
        if (resident_firm_grow($f, $p, $f['till'])) {
            $f['size'] > $was[0] && $was[3] - $f['till'] - $p['saved'] !== $price && throw new RuntimeException('the wrong price');
        }
        firm_save($f);
    });
}
check($f['size'] === 3 && resident_firm_posts(1) === MCC_RESIDENT_POSTS && resident_firm_posts(3) === MCC_RESIDENT_POSTS + 2, 'a good one is built on, size by size, at the price players pay, and has more places for players', $f['size']);
$f['stars'] = 4;
$p = ['saved' => 900000000] + resident_means($a, 60);
check(!array_filter(range(1, 200), function () use ($f, $p): bool {
    return resident_firm_grow($f, $p, 0);
}), 'one that does badly is not');

// selling up
$pr = $open($b, 'press', 9000000);
$db->run('INSERT INTO `v4_firm_staff` (`userid`, `firm`, `post`, `wage`, `since`) VALUES (4, ?, ?, 100, ?)', [$pr, array_key_first(MCC_FIRMS['press']['posts']), time()]);
$db->exec("DELETE FROM `v4_firm_staff` WHERE `userid` <> 4");
$db->transaction(function () use ($pr): void {
    $f = firm_get($pr, true);
    resident_firm_down($f, ', for a rest', 1);
    firm_save($f);
});
$s = $db->row('SELECT * FROM `v4_firm_sales`');
check((int)$s['firm'] === $pr && (int)$s['price'] === intdiv(firm_worth(firm_get($pr)) * MCC_RESIDENT_FIRM_SALE[1], 100) && $s['price'] > firm_worth(firm_get($pr)) * MCC_FIRM_CLOSE_PERCENT / 100, 'who gives notice puts the place up for sale, for more than closing it would fetch', $s);
$db->exec('UPDATE `users` SET `money` = 90000000, `level` = 60 WHERE `userid` = 4');
check(is_string(firm_offer(4, $pr, 9000000)) && firm_get($pr)['owner'] === $b, 'not to a player');
$sale = [$purse($b), firm_get($pr)['till'], (int)$s['price']];
$bought = null;
$db->transaction(function () use ($who, $c, $pr, $s, &$bought): void {
    $p = ['saved' => 9000000] + resident_means($c, 60);
    $bought = resident_firm_buy($who($c), $p, $pr, (int)$s['price']);
    resident_means_keep(['next' => time() + 86400] + $p);
});
$f = firm_get($pr);
check($bought !== null && $f['owner'] === $c && empty($f['st']['down']) && $one('SELECT COUNT(*) FROM `v4_firm_sales`') === 0 && abs($purse($b) - $sale[0] - $sale[1] - $sale[2]) <= 100, 'another resident has it, and the seller has the price and the till', [$purse($b), $sale]);
check($purse($c) + $f['till'] <= 9000000 - $sale[2] + 100 && $one("SELECT COUNT(*) FROM `v4_firm_staff` WHERE `userid` = 4 AND `firm` = ?", [$pr]) === 1 && str_contains($said(4), 'your post is safe'), 'who paid for it, and the player who works there still does', $said(4));

// a rival gives up a smaller one for it, but not over a player's head
$db->exec('UPDATE `v4_firms` SET `size` = 6, `pull` = 50 WHERE `id` = ?', [$pr]);       // with room in the trade, or it would not be worth having
$st = $open($d, 'stand', 90000000);
$shop = function () use ($db, $who, $d, $pr, $fresh): bool {
    $r = false;
    for ($i = 0; $i < 60 && !$r; $i++) {
        $fresh();
        $db->transaction(function () use ($db, $who, $d, $pr, &$r): void {
            $f = firm_get($pr, true);
            resident_firm_down($f, ', for a rest');
            firm_save($f);
            $p = ['saved' => 90000000] + resident_means($d, 60);
            $own = [1 => firm_get((int)$db->value("SELECT `id` FROM `v4_firms` WHERE `owner` = ? AND `state` = 'open'", [$d]), true)];
            $r = resident_firm_shop($who($d), $p, $own);
            resident_means_keep($p);
        });
    }
    return $r;
};
$db->exec('UPDATE `v4_firm_staff` SET `firm` = ? WHERE `userid` = 4', [$st]);
check(!$shop() && firm_get($st)['state'] === 'open', 'nobody shuts a shop a player works in to buy a bigger one');
$db->exec('DELETE FROM `v4_firm_staff` WHERE `userid` = 4');
check($shop() && firm_get($st)['state'] === 'closed' && firm_get($pr)['owner'] === $d, 'otherwise the small one goes and the big one is theirs', firm_get($pr)['owner']);

// bankrupt
$f = firm_get($pr);
$f['st']['arrears'] = 99999999;
$f['st']['from'] = 0;
$f['opened'] = time() - 40 * 86400;
$db->exec('UPDATE `v4_firms` SET `opened` = ? WHERE `id` = ?', [$f['opened'], $pr]);
$f['stars'] = 2;
firm_save($f);
$sway = sway_of($d);
resident_firm_look($pr);
$f = firm_get($pr);
check(!empty($f['st']['down']) && !empty($f['st']['bust']), 'who cannot pay the rent gives notice');
$f['st']['down'] = firm_today();
firm_save($f);
$had = $purse($d);
resident_firm_look($pr);
check(firm_get($pr)['state'] === 'closed' && abs($purse($d) - intdiv($had, 2)) <= 100 && $one('SELECT `failed` FROM `v4_resident_means` WHERE `userid` = ?', [$d]) === 1 && $one("SELECT COUNT(*) FROM `v4_power_log` WHERE `kind` = 'bankrupt' AND `who` = ?", [$d]) === 1 && sway_of($d) < $sway, 'and goes bankrupt, with half the savings and some of the name', [$had, $purse($d)]);

// the whole of it, by itself
$db->exec("DELETE FROM `v4_firms`");
$db->exec("DELETE FROM `v4_firm_staff`");
$db->exec('UPDATE `v4_resident_means` SET `saved` = 60000000, `opened` = 0');
$m = [];
$due();
for ($i = 0; $i < 40 && $one('SELECT COUNT(*) FROM `v4_resident_means` WHERE `next` <= ?', [time()]) > 0; $i++) {
    resident_firms_step($m, 5000);
}
$have = $db->all("SELECT * FROM `v4_firms` WHERE `state` = 'open'");
check(count($have) >= 5 && count($have) < count($keen) && count(array_unique(array_column($have, 'kind'))) >= 4, 'left to themselves they open several, in several trades, and stop when there is no room for more', array_count_values(array_column($have, 'kind')));
check(!isset($m['stuck']) || $m['stuck'] === [], 'and nothing goes wrong', $m);

// a night's work is done a piece at a time
$db->exec("UPDATE `v4_firms` SET `day` = `day` - 1");
$n = count($have);
$m = ['firm' => PHP_INT_MAX];
resident_firms_step($m, 0);
check($one("SELECT COUNT(*) FROM `v4_firms` WHERE `state` = 'open' AND `day` < ?", [firm_today() - 1]) === $n - 1, 'a step with no time at all still closes one day');
resident_firms_step($m, 20000);
check($one("SELECT COUNT(*) FROM `v4_firms` WHERE `state` = 'open' AND `day` < ?", [firm_today() - 1]) === 0, 'and one with time closes them all');

// what a player's trade does to theirs
$kind = $have[0]['kind'];
$env = firm_world()[firm_today()] + ['active' => 10];
$fresh();
$alone = resident_firm_env($kind, $env)['crowd'];
$db->exec('UPDATE `users` SET `level` = 60, `money` = 900000000, `location` = 1 WHERE `userid` = 2');
$mine = firm_open(2, $kind, 'Mine');
$db->exec('UPDATE `v4_firms` SET `pull` = 900 WHERE `npc` = 0');
$fresh();
check(is_array($mine) && resident_firm_env($kind, $env)['crowd'] < $alone, 'a player who opens takes trade from them', [$mine, $alone]);
$brew = resident_firm_env('brewery', $env);
$db->exec("UPDATE `v4_firms` SET `kind` = 'brewery' WHERE `npc` = 0");
$fresh();
check(resident_firm_env('brewery', $env)['price'][MCC_FIRMS['brewery']['makes']] < $brew['price'][MCC_FIRMS['brewery']['makes']], 'and a maker gets less for the goods in a full trade');
$db->exec('UPDATE `v4_firms` SET `kind` = ? WHERE `npc` = 0', [$kind]);

// who has what
$top = resident_firms_top(3);
$w = array_column($top, 'worth');
$sorted = $w;
rsort($sorted);
check(count($top) === 3 && $w === $sorted && array_diff(['id', 'name', 'kind', 'trade', 'size', 'city', 'owner', 'username', 'staff', 'worth', 'week', 'stars', 'since'], array_keys($top[0])) === [] && !in_array('Mine', array_column($top, 'name'), true) && resident_firms_top(0) === [], 'the biggest of theirs, biggest first', $top);
$rich = resident_richest(5);
check(count($rich) === 5 && $rich[0]['worth'] >= $rich[4]['worth'] && resident_named($rich[0]['username']), 'and who owns most', $rich);

// a better address
$db->exec('UPDATE `users` SET `maxwill` = 100 WHERE `userid` = ?', [$a]);
$before = $after = ['saved' => 0];
for ($i = 0; $i < 60 && (int)$user($a)['maxwill'] === 100; $i++) {
    $before = $after = ['saved' => 30000000] + resident_means($a, 60);
    resident_firm_flaunt($who($a), $after);
}
$house = $db->row('SELECT * FROM `houses` WHERE `hWILL` = ?', [(int)$user($a)['maxwill']]);
check($house !== null && $before['saved'] - $after['saved'] === (int)$house['hPRICE'] && $house['hPRICE'] * 6 <= 30000000, 'money shows: they move into a house and pay for it', $house);

// names
$names = [];
$db->exec("DELETE FROM `v4_firms` WHERE `npc` = 1");
foreach (range(1, 420) as $i) {
    $k = array_keys(MCC_RESIDENT_FIRM_TRADE)[$i % 14];
    $u = $db->row('SELECT `userid`, `username` FROM `users` WHERE `userid` = ?', [$all[$i % 200]]);
    $names[] = $n = resident_firm_name($k, $u['username']);
    $n !== '' && $db->run("INSERT INTO `v4_firms` (`owner`, `class`, `kind`, `name`, `city`, `opened`, `till`, `day`, `tended`, `st`, `npc`, `state`) VALUES (NULL, 1, ?, ?, 1, 1, 0, 1, 1, '[]', 1, 'closed')", [$k, $n]);
}
$some = array_filter($names);
check(count($some) >= 415 && count(array_unique($some)) === count($some) && !array_filter($some, fn (string $n): bool => strlen($n) > 30 || !resident_named($n)), 'four hundred companies, four hundred names, all of them marked', [count($some), array_slice($some, 0, 8)]);

// leaving the city
$id = $open($b, 'cart', 9000000);
resident_quietly(fn () => resident_depart($b));
check(firm_get($id)['state'] === 'closed' && $one('SELECT COUNT(*) FROM `v4_resident_means` WHERE `userid` = ?', [$b]) === 0, 'who leaves the city takes it with them');
echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
