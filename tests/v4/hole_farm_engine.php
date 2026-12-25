<?php
/**
 * LMCodes: what a counter is worth when it goes up by the armful or by somebody's own hand. tests/v4/hole_farm.py runs this against a fresh game:  php tests/v4/hole_farm_engine.php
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
$ir = [];
$me = function (int $id) use ($db, &$ir): void {
    $ir = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$id]);
};
$cash = fn (int $id): int => $one('SELECT `money` FROM `users` WHERE `userid` = ?', [$id]);
$xp = fn (int $id): int => $one('SELECT SUM(`xp`) FROM `v3_season` WHERE `userid` = ?', [$id]);
$has = fn (int $id, string $key): bool => isset(achievements_earned($id)[$key]);
$tomorrow = fn () => $db->exec('UPDATE `v3_perk_uses` SET `day` = `day` - INTERVAL 1 DAY ORDER BY `day`');
$left = strtotime('tomorrow') - time();
$left < 40 && sleep($left + 1);                             // a day must not end in the middle of this

$fresh = function () use ($db): void {
    foreach (['v3_progress', 'v3_achievements', 'v3_season', 'v3_perk_uses', 'v3_bounties', 'inventory', 'v3_missions', 'v4_marks'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    $db->exec("UPDATE `users` SET `level` = 1, `money` = 1000000000, `crystals` = 0, `energy` = 12, `signedup` = 1, `lastip` = '127.0.0.1', `lastip_login` = '127.0.0.1', `lastip_signup` = '127.0.0.1', `location` = 1, `crimexp` = 0, `jail` = 0, `hospital` = 0");
};

for ($id = 5; $id <= 7; $id++) {                            // a fresh game has three players, and this wants six
    if ($db->value('SELECT 1 FROM `users` WHERE `userid` = ?', [$id]) === null) {
        $row = $db->row('SELECT * FROM `users` WHERE `userid` = 4');
        $db->insert('users', ['userid' => $id, 'username' => "player{$id}", 'login_name' => "player{$id}", 'email' => "p{$id}@example.test"] + $row);
        $db->insert('userstats', ['userid' => $id] + $db->row('SELECT * FROM `userstats` WHERE `userid` = 4'));
    }
}

echo "Things bought by the armful\n";
$fresh();
$me(2);
$stock = $one('SELECT `sitemID` FROM `shopitems` WHERE `sitemITEMID` = 1 ORDER BY `sitemID` LIMIT 1');
$db->insert('v3_missions', ['userid' => 2, 'day' => date('Y-m-d'), 'slot' => 1, 'mission' => 'shop_buy', 'target' => 60, 'stat' => 'shop_buy', 'progress' => 0, 'reward' => 100]);
shop_buy(2, $stock, 600);
check(progress_get(2, 'shop_buy') === 600, 'the record says how many were bought', progress_get(2, 'shop_buy'));
check($one("SELECT `progress` FROM `v3_missions` WHERE `userid` = 2 AND `mission` = 'shop_buy'") === 60, 'and a mission takes them all');
check($has(2, 'shop_10'), 'ten things are ten things');
check(!$has(2, 'shop_500'), 'one purchase is not a year of shopping');
check($xp(2) === 25 * MCC_SEASON_POINTS['shop_buy'], 'the season counts the first of the day and no more', $xp(2));
shop_buy(2, $stock, 5);
check($xp(2) === 25 * MCC_SEASON_POINTS['shop_buy'], 'however often somebody goes back to the counter', $xp(2));
$tomorrow();
shop_buy(2, $stock, 20);
check($xp(2) === 45 * MCC_SEASON_POINTS['shop_buy'], 'tomorrow is another day', $xp(2));
shop_buy(2, $stock, 5);
for ($i = 0; $i < 18; $i++) {
    $tomorrow();
    shop_buy(2, $stock, 25);
}
check(!$has(2, 'shop_500'), 'twenty days of it at level 1 are still nobody');
$db->exec('UPDATE `users` SET `level` = 10 WHERE `userid` = 2');
progress_max(2, 'level', 10);
check($has(2, 'shop_500'), 'and at level 10 it is theirs, without buying another thing');
$fresh();
$db->exec('UPDATE `users` SET `level` = 12');
$db->run('INSERT INTO `v3_progress` (`userid`, `stat`, `amount`) VALUES (2, ?, 480)', ['shop_buy']);
$me(2);
shop_buy(2, $stock, 25);
check($has(2, 'shop_500'), 'what somebody had bought before the days were counted still stands');

echo "Things made by the armful\n";
$fresh();
$db->exec('DELETE FROM `v3_recipes`');
$db->exec('DELETE FROM `v3_recipe_parts`');
$recipe = (int)$db->insert('v3_recipes', ['name' => 'Bat', 'result_item' => 2, 'result_qty' => 1, 'min_level' => 1, 'cost' => 1, 'enabled' => 1]);
$db->run('INSERT INTO `v3_recipe_parts` (`recipe`, `item`, `qty`) VALUES (?, 1, 1)', [$recipe]);
item_add(2, 1, 1000);
$db->exec('UPDATE `users` SET `level` = 12');
$db->exec('DELETE FROM `v4_week_ladder`');
$was = craft_make(2, $recipe, 12, 100);
check($was === null && progress_get(2, 'crafted') === 100, 'a hundred made, and the record says so', $was);
check($has(2, 'crafted_1') && !$has(2, 'crafted_100'), 'the first is worth its medal, and a hundred in one go are not worth the other');
check($xp(2) === 10 * MCC_SEASON_POINTS['crafted'], 'the season counts ten of a day', $xp(2));
check($one('SELECT SUM(`points`) FROM `v4_week_ladder` WHERE `userid` = 2') === 10 * MCC_LADDER_POINTS['crafted'], 'and so does the week\'s ladder', $one('SELECT SUM(`points`) FROM `v4_week_ladder` WHERE `userid` = 2'));
for ($i = 0; $i < 9; $i++) {
    $tomorrow();
    craft_make(2, $recipe, 12, 10);
}
check($has(2, 'crafted_100') && $xp(2) === 100 * MCC_SEASON_POINTS['crafted'], 'ten a day for ten days are worth all of it', $xp(2));

echo "Several prices on one head\n";
$fresh();
$db->exec('UPDATE `users` SET `level` = 20');
$post = function (int $placer, int $target, int $amount = 10000): void {
    is_string($r = bounty_place($placer, $target, $amount)) && throw new Exception($r);
};
for ($i = 0; $i < 10; $i++) {
    $post(3, 5);
}
$post(4, 5, 20000);
$had = $cash(2);
$got = bounty_collect(2, 5, 'player1');
check($got['total'] === 120000 && $cash(2) - $had === 121000, 'every price on the head is paid, and the first medal', [$got, $cash(2) - $had]);
check(progress_get(2, 'bounties') === 1, 'and one head is one bounty', progress_get(2, 'bounties'));
$post(3, 6);
bounty_collect(2, 6, 'player1');
check(progress_get(2, 'bounties') === 2, 'the next head is the next one');
$db->exec("UPDATE `users` SET `lastip` = '198.51.100.7' WHERE `userid` IN (2, 3)");
$post(3, 6);
$had = $cash(2);
bounty_collect(2, 6, 'player1');
check($cash(2) - $had === 10000 && progress_get(2, 'bounties') === 2, 'a price of the hunter\'s own, under another name, is paid back and counts for nothing');
$post(3, 6);
$post(4, 6);
bounty_collect(2, 6, 'player1');
check(progress_get(2, 'bounties') === 3, 'with a stranger\'s beside it the head counts');
$post(4, 3);
bounty_collect(2, 3, 'player1');
check(progress_get(2, 'bounties') === 3, 'the hunter\'s own other head does not');
$db->exec('UPDATE `users` SET `user_level` = 0 WHERE `userid` = 7');
$post(4, 7);
$had = $cash(2);
bounty_collect(2, 7, 'player1');
check($cash(2) - $had === 10000 && progress_get(2, 'bounties') === 3, 'a fighter from the tent, who gets up again, is paid for and not counted');
$db->exec('DELETE FROM `v3_bounties`');
$post(4, 7);
check(mission_facts(2, 20)['bounties'] === 0, 'and nobody is sent after one for a mission', mission_facts(2, 20)['bounties']);
$db->exec('UPDATE `users` SET `user_level` = 1 WHERE `userid` = 7');
check(mission_facts(2, 20)['bounties'] === 1, 'as they are after a player');

echo "The cells\n";
$fresh();
$db->exec('UPDATE `users` SET `level` = 20, `crimexp` = 100000000, `maxenergy` = 1000, `energy` = 1000');
$me(2);
$bust = function (int $who) use ($db, $one): array {
    for ($i = 0; $i < 400; $i++) {                        // the lock gives way nineteen times in twenty
        $db->exec('UPDATE `users` SET `jail` = IF(`userid` = ?, 100, 0), `energy` = 1000', [$who]);
        $was = $one('SELECT `crimexp` FROM `users` WHERE `userid` = 2');
        $say = jail_bust(2, $who);
        if (str_contains($say, 'You successfully busted')) {
            return [$one('SELECT `crimexp` FROM `users` WHERE `userid` = 2') - $was, $say];
        }
    }
    return [-1, ''];
};
$all = [];
for ($i = 0; $i < 8; $i++) {
    $all[] = $bust(3 + $i % 4)[0];
}
check($all[0] === 100, 'a player let out teaches what they always did', $all);
check(array_sum($all) === 500, 'five times in a day', $all);
check(str_contains($bust(3)[1], 'You learned nothing new from it'), 'and after that they are only grateful');
$tomorrow();
check($bust(3)[0] === 100, 'until tomorrow');
$db->exec("UPDATE `users` SET `lastip` = '198.51.100.7' WHERE `userid` IN (2, 4)");
check($bust(4)[0] === 0, 'nobody learns from letting themselves out');
check($bust(3)[0] === 100, 'which does not spoil the day for anybody else');

echo "Contracts\n";
$fresh();
$db->exec('UPDATE `users` SET `level` = 40');
$firms = [];
foreach ([3 => 'press', 2 => 'stand'] as $who => $kind) {
    is_string($r = firm_open($who, $kind, 'Company ' . $who)) && throw new Exception($r);
    $f = firm_get($one('SELECT `id` FROM `v4_firms` WHERE `owner` = ?', [$who]));
    firm_save(['till' => 1000000] + $f);
    $firms[$who] = $f['id'];
}
$sign = function () use ($db, $firms): void {
    $id = (int)$db->insert('v4_firm_deals', ['seller' => $firms[3], 'buyer' => $firms[2], 'good' => 'papers', 'qty' => 1, 'total' => 100, 'by_seller' => 1, 'at' => time(), 'until' => time() + 3600]);
    is_string($r = firm_deal_take($id, 2, 100)) && throw new Exception($r);
};
$sign();
check(progress_get(2, 'contracts') === 1 && progress_get(3, 'contracts') === 1, 'a contract between two owners counts for both');
$db->exec("UPDATE `users` SET `lastip` = '198.51.100.7' WHERE `userid` IN (2, 3)");
$sign();
check(progress_get(2, 'contracts') === 1 && progress_get(3, 'contracts') === 1, 'one between two names of the same owner settles, and counts for neither', progress_all(2)['contracts']);

echo "Names on one envelope\n";
$fresh();
foreach (['v4_tenders', 'v4_tender_bids', 'v4_tender_sides', 'v4_marks'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}
$db->exec('DELETE FROM `v4_firms` WHERE `owner` > 0');
$db->exec("UPDATE `users` SET `level` = 40, `laston` = UNIX_TIMESTAMP(), `lastip` = CONCAT('192.0.2.', `userid`), `lasthome` = CONCAT('192.0.2.', `userid`)");
foreach ([2 => 'club', 3 => 'press', 4 => 'laundry'] as $who => $kind) {
    is_string($r = firm_open($who, $kind, 'Company ' . $who)) && throw new Exception($r);
    $f = firm_get($one('SELECT `id` FROM `v4_firms` WHERE `owner` = ?', [$who]));
    firm_save(['till' => 1000000] + $f);
    $firms[$who] = $f['id'];
}
$tender = tender_open(3, array_key_first(tender_words()['groups'][3]['works']), 'old', 1, time() + 86400);
$price = $one('SELECT `worth` FROM `v4_tenders` WHERE `id` = ?', [$tender]);
$offer = function (array $with) use ($db, $firms, $tender, $price): array|string {
    $db->exec('DELETE FROM `v4_tender_bids`');
    $db->exec('DELETE FROM `v4_tender_sides`');
    return tender_bid(2, $firms[2], $tender, $price, 'usual', 'sound', array_map(fn (int $who): int => $firms[$who], $with));
};
$till = fn (int $who): int => firm_get($firms[$who])['till'];
$at = fn (string $ip, int ...$who) => $db->exec('UPDATE `users` SET `lastip` = ?, `lasthome` = ? WHERE `userid` IN (' . implode(', ', $who) . ')', [$ip, $ip]);
$at('198.51.100.7', 2, 3);
$was = $till(2);
$r = $offer([3]);
check(is_string($r) && str_contains($r, 'somebody else') && $till(2) === $was && $one('SELECT COUNT(*) FROM `v4_tender_bids`') === 0, 'nobody bids beside themselves, and nothing is put down', $r);
$at('198.51.100.8', 2);
$at('198.51.100.7', 3, 4);
$r = $offer([3, 4]);
check(is_string($r) && $till(2) === $was, 'nor beside two names of somebody else', $r);
$at('198.51.100.9', 4);
$r = $offer([3, 4]);
check(is_array($r) && $r['waiting'] === 2, 'three people can share an offer', $r);
$at('198.51.100.8', 3);
$was = $till(3);
$r = tender_answer(3, $firms[3], $tender, true);
check(is_string($r) && str_contains($r, 'somebody else') && $till(3) === $was && $one('SELECT `said` FROM `v4_tender_sides` WHERE `userid` = 3') === 0, 'whoever turns out to be the one who asked cannot say yes', $r);
$r = tender_answer(4, $firms[4], $tender, true);
check(!is_string($r) || !str_contains($r, 'somebody else'), 'and the third, who is nobody else, can', $r);
foreach (['v4_tenders', 'v4_tender_bids', 'v4_tender_sides'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}

echo "A gang on a roll\n";
$fresh();
$db->exec('UPDATE `users` SET `level` = 20, `laston` = UNIX_TIMESTAMP(), `gang` = 0');
$row = $db->row('SELECT * FROM `users` WHERE `userid` = 4');
for ($id = 901; $id <= 960; $id++) {                        // ten players from elsewhere, and fifty residents
    $db->insert('users', ['userid' => $id, 'username' => "crowd{$id}", 'login_name' => "crowd{$id}", 'email' => "c{$id}@example.test", 'user_level' => (int)($id <= 910)] + $row);
}
$roll = function (array $wins) use ($db, $one): array {     // [how many full, how many over residents], ...: [count in quarters, paid up to, what each of the five was paid]
    foreach (['v4_rolls', 'v4_roll_hits', 'gangs'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    $db->run("INSERT INTO `gangs` (`gangID`, `gangNAME`, `gangDESC`, `gangRESPECT`, `gangPRESIDENT`, `gangVICEPRES`, `gangCAPACITY`, `gangAMENT`) VALUES (1, 'Reds', '', 100, 2, 2, 5, '')");
    $db->exec('UPDATE `users` SET `gang` = IF(`userid` BETWEEN 2 AND 6, 1, 0), `money` = 0, `crystals` = 0');
    [$player, $resident, $n] = [901, 911, 0];
    foreach ($wins as [$full, $part]) {
        for ($i = 0; $i < $full + $part; $i++) {
            gang_roll_win($db->row('SELECT * FROM `users` WHERE `userid` = ?', [2 + $n++ % 5]), $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$i < $full ? $player++ : $resident++]));
        }
    }
    return [$one('SELECT SUM(`quarters`) FROM `v4_rolls`'), $one('SELECT SUM(`paid`) FROM `v4_rolls`'), array_map('intval', array_column($db->all('SELECT `money` FROM `users` WHERE `gang` = 1 ORDER BY `userid`'), 'money')), $one('SELECT SUM(`crystals`) FROM `users`')];
};
$none = [0, 0, 0, 0, 0];
check(($r = $roll([[1, 40]])) === [8, 0, $none, 0], 'one player beaten and forty residents after them: the residents count for no more than the player', $r);
check(($r = $roll([[0, 40]])) === [0, 0, $none, 0], 'forty residents and nobody else are no roll at all', $r);
check(($r = $roll([[5, 0]])) === [20, 5, [500, 500, 500, 500, 500], 0], 'five players are paid for as ever', $r);
check(($r = $roll([[3, 8]])) === [20, 5, [500, 500, 500, 500, 500], 0], 'a small gang still has the quarters to help it along', $r);
check(($r = $roll([[8, 40]])) === [64, 10, [2000, 2000, 2000, 2000, 2000], 0], 'a day of eight players and any number of residents is worth two milestones', $r);
check(($r = $roll([[1, 40], [1, 9]]))[0] === 16, 'and one more player makes room for four more quarters', $r);
$db->exec('DELETE FROM `users` WHERE `userid` BETWEEN 901 AND 960');
$db->exec('UPDATE `users` SET `gang` = 0');
foreach (['v4_rolls', 'v4_roll_hits', 'gangs'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}

echo $failed ? "\n{$failed} failed.\n" : "\nEverything passed.\n";
exit($failed ? 1 : 0);
