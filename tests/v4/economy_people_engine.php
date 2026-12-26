<?php
/**
 * LMCodes: what residents do about the economy, and what the rest of the engine asks of it (engine/mods/EconomyPeople.php): nothing at all while there is nothing to go by; moving, strikes, raises, freight; and a
 * month of it with every lever of the Reserve's pulled, in which no player has a dollar more or less. tests/v4/economy.py runs this against a fresh game with fourteen cities:  php tests/v4/economy_people_engine.php
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
$_SERVER += ['REMOTE_ADDR' => '127.0.0.1'];
foreach (['version', 'helpers', 'Ui', 'StaffUi', 'Art', 'ItemArt', 'CityMap', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress'] as $f) {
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
$ir = $db->row('SELECT * FROM `users` WHERE `userid` = 1');
$userid = 1;
$GLOBALS['mcc_db_throw'] = true;                         // as in resident_quietly()
$failed = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $failed;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : "\n      " . substr((string)json_encode($detail, JSON_PARTIAL_OUTPUT_ON_ERROR), 0, 900)) . "\n";
    $failed += $ok ? 0 : 1;
}
$one = fn (string $sql, array $p = []): int => (int)$db->value($sql, $p, 0);
$errors = tempnam(sys_get_temp_dir(), 'eco');
ini_set('error_log', $errors);
$today = econ_day();
$cities = array_keys(city_names());
/** What is so today, as the day's work would leave it. $c: city => [cost, wage, trade, fees, bread, fuel, medicine]. */
$so = function (array $c, array $s = [], int $save = 1000) use ($today): void {
    econ_keep(['day' => $today, 'on' => 1, 'c' => $c, 'save' => $save, 's' => $s]);
};
$nothing = function () use ($db): void {
    $db->exec("DELETE FROM `settings` WHERE `conf_name` IN ('engine_econ', 'engine_econ_out')");
    unset($GLOBALS['set']['engine_econ'], $GLOBALS['set']['engine_econ_out']);
};

$set['resident_target'] = '600';
echo "# nothing to go by\n";
$nothing();
$firm = ['id' => 0, 'npc' => 1, 'kind' => 'mine', 'city' => $cities[0], 'size' => 1];
$env = ['day' => $today, 'price' => array_fill_keys(array_filter(array_column(MCC_FIRMS, 'makes')), 100.0), 'crowd' => 1.0];
$odd = [];
foreach ($cities as $c) {
    foreach (['econ_cost', 'econ_wage', 'econ_trade', 'econ_fees', 'econ_living'] as $f) {
        $f($c) === 1.0 || $odd[] = [$f, $c];
    }
    foreach (array_keys(MCC_FIRMS) as $kind) {
        $crowd = resident_firm_crowd($kind);
        $is = resident_firm_env($kind, $env, $c);
        ($is === resident_firm_env($kind, $env) && $is['crowd'] === $crowd && !isset($is['fees']) && econ_hand_wage(['kind' => $kind, 'city' => $c], 97) === max(1, intdiv(MCC_HANDS[$kind][1] * 97, 100))) || $odd[] = [$kind, $c];
    }
    foreach (array_keys(MCC_TRADE_GOODS) as $good) {
        trade_sell_price($good, $cities[0], $c, 1700000000, 3.0, econ_crate($good, $c)) === trade_sell_price($good, $cities[0], $c, 1700000000, 3.0) || $odd[] = [$good, $c];
    }
    econ_reasons($c) === [] || $odd[] = ['reasons', $c];
}
foreach (['food', 'fuel', 'medicine'] as $good) {
    convoy_price($good, 1, true) === convoy_price($good, 1) || $odd[] = $good;
}
check($odd === [] && econ_thrift() === 1.0 && econ_living_of(1) === 1.0 && !econ_striking($firm) && econ_strikes() === [], 'every factor is exactly 1.0, and every sum what it was', $odd);
$so([$cities[0] => [1500, 900, 930, 500, 1500, 1500, 1500]]);
econ_keep(['day' => $today - MCC_ECON_OLD - 1] + econ_now());
check(econ_now() === [] && econ_cost($cities[0]) === 1.0 && econ_freight('food', $cities[0]) === 1.0, 'and so it is again when nobody has worked a day out for a while');
$so([$cities[0] => [1500, 900, 930, 500, 1500, 1500, 1500]]);
$set['resident_target'] = '0';
check(econ_now() === [] && econ_cost($cities[0]) === 1.0 && econ_freight('food', $cities[0]) === 1.0 && econ_fees($cities[0]) === 1.0, 'and from the moment residents are switched off');
$set['resident_target'] = '600';

echo "\n# dear times\n";
$so([$cities[0] => [99999, -5, 5, 99999, 99999, -1, 1200], $cities[1] => [900, 1100, 1040, 500, 800, 800, 800]]);
check([econ_cost($cities[0]), econ_wage($cities[0]), econ_trade($cities[0]), econ_fees($cities[0])] === [MCC_ECON_HIGH / 1000, MCC_ECON_WAGE[0] / 1000, MCC_ECON_TRADE[0] / 1000, MCC_ECON_FEES[1] / 1000], 'whatever is written down, nothing goes past its ends');
$least = INF;
foreach ($cities as $c) {
    foreach (array_keys(MCC_TRADE_GOODS) as $good) {
        foreach ([0.0, 10.0, 400.0] as $glut) {
            $least = min($least, trade_sell_price($good, $cities[2], $c, 1700000000, $glut, econ_crate($good, $c)) - trade_sell_price($good, $cities[2], $c, 1700000000, $glut));
        }
    }
}
check($least >= 0 && econ_freight('food', $cities[0]) === 1 + MCC_ECON_FREIGHT / 1000 && econ_freight('fuel', $cities[0]) === 1.0 && econ_freight('food', $cities[1]) === 1.0 && trade_sell_price('sardines', $cities[2], $cities[0], 1700000000, 0.0, 9.0) === trade_sell_price('sardines', $cities[2], $cities[0], 1700000000, 0.0, MCC_TRADE_WANT),
    'a short city pays a player a little more for a load, up to a limit, and no city ever pays less', $least);
$so(array_fill_keys($cities, [1200, 1000, 1000, 1000, 1400, 1400, 1400]));
$odd = [];
foreach (trade_homes() as $good => $home) {
    foreach ($cities as $c) {
        $tip = among_name_price($good, $c, 1700000000);
        $c === $home || $tip['sell'] === trade_sell_price($good, $home, $c, 1700000000, 0.0, econ_crate($good, $c)) || $odd[] = [$good, $c];
        $c === $home && in_array(strtolower(MCC_TRADE_GOODS[$good][0]), array_merge([], ...array_column(econ_view_freight([$c => 'here'], 100), 2)), true) && $odd[] = ['home', $good, $c];
    }
}
check($odd === [], 'a friend\'s tip names the price the market pays, and no crate is praised in the city it comes from', $odd);
$so([$cities[0] => [99999, -5, 5, 99999, 99999, -1, 1200], $cities[1] => [900, 1100, 1040, 500, 800, 800, 800]]);
$sad = resident_firm_env('mine', $env, $cities[0]);
$with = resident_firm_env('mine', $env, $cities[0], false);
$best = resident_firm_env('mine', $env, $cities[1], false);
check($sad['crowd'] < resident_firm_crowd('mine') && $sad['fees'] === 1.15 && $with === resident_firm_env('mine', $env) && $best['crowd'] > resident_firm_crowd('mine') && $best['fees'] === 0.5, 'bad times reach a company of residents, and pass by one with a player in it. Good ones reach both');
check(econ_reasons($cities[0])[0][1] < 0 && econ_reasons($cities[1])[0][1] > 0 && array_sum(array_map(fn (array $w): int => abs($w[1]), econ_reasons($cities[0]))) <= 20, 'and the city page can say why', [econ_reasons($cities[0]), econ_reasons($cities[1])]);

echo "\n# a crowd\n";
$nothing();
$many = 700;
$db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'resident_target'", [(string)$many]);
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
$db->exec("UPDATE `settings` SET `conf_value` = '4000000000' WHERE `conf_name` = 'engine_resident_due'");
$set['resident_target'] = (string)$many;
for ($i = 0; $i < 20 && $one('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1') < $many; $i++) {
    resident_move_in($many);
}
$ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
[$first, $bad, $good, $far] = $cities;
$db->exec('UPDATE `cities` SET `cityminlevel` = 1');
$db->exec('UPDATE `v4_residents` SET `home` = ELT(1 + MOD(`userid`, 4), ?, ?, ?, ?)', [$first, $bad, $bad, $good]);
$db->exec('UPDATE `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` SET `u`.`location` = `r`.`home`, `u`.`level` = 40, `u`.`money` = 90000000, `u`.`gang` = 0, `u`.`hospital` = 0, `u`.`jail` = 0');
foreach (['v3_travel', 'v4_firms', 'v4_firm_staff', 'v4_resident_hands', 'v4_resident_means', 'v4_great'] as $t) {
    $db->exec("DELETE FROM `{$t}`" . ($t === 'v4_firms' ? ' WHERE `npc` = 1' : ''));
}
$db->exec('UPDATE `gangs` SET `gangPRESIDENT` = 1 WHERE `gangPRESIDENT` IN (SELECT `userid` FROM `v4_residents`)');
$player = $one('SELECT `userid` FROM `users` WHERE `user_level` <> 0 AND `userid` <> 1 ORDER BY `userid` LIMIT 1');
$home = fn (): array => array_map('intval', array_column($db->all('SELECT `userid`, `home` FROM `v4_residents` ORDER BY `userid`'), 'home', 'userid'));
/** All that is a player's: themselves, what they carry, their companies, their posts and what they are owed, their gangs. */
$theirs = fn (): string => md5(serialize([$db->all('SELECT * FROM `users` WHERE `user_level` <> 0 ORDER BY `userid`'), $db->all('SELECT `i`.* FROM `inventory` AS `i` INNER JOIN `users` AS `u` ON `u`.`userid` = `i`.`inv_userid` AND `u`.`user_level` <> 0 ORDER BY `i`.`inv_id`'),
    $db->all('SELECT `s`.* FROM `userstats` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` AND `u`.`user_level` <> 0 ORDER BY `s`.`userid`'), $db->all('SELECT * FROM `v4_firms` WHERE `npc` = 0 ORDER BY `id`'),
    $db->all('SELECT `s`.* FROM `v4_firm_staff` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` AND `u`.`user_level` <> 0 ORDER BY `s`.`userid`'), $db->all('SELECT `s`.* FROM `v4_firm_owed` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` AND `u`.`user_level` <> 0 ORDER BY `s`.`userid`'),
    $db->all('SELECT * FROM `gangs` ORDER BY `gangID`'), $db->all('SELECT * FROM `v4_harrow`')]));
$pockets = fn (): array => $db->row('SELECT SUM(`money`) AS `m`, SUM(`bankmoney`) AS `b`, SUM(`cybermoney`) AS `c`, SUM(`crystals`) AS `g` FROM `users`');
/** Two or more lines of a day: city => what is not as usual. */
$lines = function (int $day, array $rows) use ($db): void {
    $folk = array_map('intval', array_column($db->all('SELECT `home`, COUNT(*) AS `n` FROM `v4_residents` WHERE `state` = 1 GROUP BY `home`'), 'n', 'home'));
    foreach ($rows as $city => $r) {
        $db->exec('DELETE FROM `v4_econ_days` WHERE `city` = ? AND `day` = ?', [$city, $day]);
        $n = $city === 0 ? array_sum($folk) : ($folk[$city] ?? 0);
        $db->insert('v4_econ_days', $r + ['city' => $city, 'day' => $day, 'folk' => $n, 'able' => intdiv($n, 3), 'jobs' => intdiv($n, 4), 'homes' => $n + 50, 'st' => '{}']);
    }
};
$people = function (int $day): int {
    $p = [];
    for ($n = 1; !econ_people_piece($day, $p); $n++) {
        if ($n > 900) {
            throw new RuntimeException('it goes on for ever');
        }
    }
    return $n;
};

echo "\n# moving\n";
$so([]);
$hard = ['cost' => 1400, 'wage' => 900, 'rent' => 1400, 'jobs' => 5];
$nice = ['cost' => 850, 'wage' => 1100, 'rent' => 850];
$from = array_keys(array_filter($home(), fn (int $h): bool => $h === $bad));
// everybody but twelve is kept by something; and these are the things
$free = array_slice($from, 0, 12);
[$married, $spouse, $apart, $stays] = [$free[0], $free[1], $free[2], $from[12]];
$kept = array_slice($from, 13);
$db->exec('DELETE FROM `v4_lives`');
$wed = fn (int $a, int $b) => array_map(fn (array $x) => $db->insert('v4_lives', ['userid' => $x[0], 'spouse' => $x[1]]), [[$a, $b], [$b, $a]]);
$wed($married, $spouse);
$wed($apart, $stays);
$db->exec('UPDATE `users` SET `hospital` = 30 WHERE `userid` = ?', [$stays]);
foreach ($kept as $i => $id) {
    match ($i % 4) {
        0 => $db->exec('UPDATE `users` SET `hospital` = 30 WHERE `userid` = ?', [$id]),
        1 => $db->exec('UPDATE `users` SET `jail` = 30 WHERE `userid` = ?', [$id]),
        2 => $db->insert('v4_firm_staff', ['firm' => 999999, 'userid' => $id, 'post' => 'x', 'wage' => 1, 'since' => time()]),
        default => $db->exec('UPDATE `users` SET `gang` = 999999 WHERE `userid` = ?', [$id]),
    };
}
$with = [$married, ...array_slice($free, 4, 4)];
foreach ($with as $id) {
    $db->insert('v4_resident_hands', ['userid' => $id, 'firm' => 999998, 'wage' => 500, 'since' => time()]);
}
$db->insert('v4_firms', ['id' => 999998, 'owner' => $ids[0], 'npc' => 1, 'class' => MCC_FIRMS['mine']['class'], 'kind' => 'mine', 'name' => 'A hole', 'city' => $bad, 'state' => 'closed', 'st' => '{}', 'day' => $today, 'opened' => time(), 'tended' => $today]);
[$was, $all, $purse] = [$home(), $theirs(), $pockets()];
$went = [];
for ($d = 0; $d < 60; $d++) {
    $lines($today + $d, [0 => [], $first => ['jobs' => 0] + $hard, $bad => $hard, $good => $nice]);        // a hair worse there, so that it is nobody's better place
    econ_keep(['day' => $today, 'on' => 1, 'c' => [], 'save' => 1000, 's' => []]);
    $people($today + $d);
    $r = $db->row('SELECT `folk`, `went` FROM `v4_econ_days` WHERE `day` = ? AND `city` = ?', [$today + $d, $bad]);
    $went[] = [(int)$r['went'], (int)$r['folk']];
}
$now = $home();
$gone = array_keys(array_filter($now, fn (int $h, int $id): bool => $h !== $was[$id], ARRAY_FILTER_USE_BOTH));
check(count($gone) >= 8 && array_diff($gone, $free) === [] && !array_filter($gone, fn (int $id): bool => $now[$id] !== $good), 'those with nothing to keep them go where it is better, and nobody in a bed, a cell, a gang or a post does', [count($gone), array_diff($gone, $free)]);
check(!in_array($apart, $gone, true) && in_array($married, $gone, true) === in_array($spouse, $gone, true), 'the married go together or not at all');
$left = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_resident_hands` ORDER BY `userid`'), 'userid'));
check(array_intersect($with, $gone) !== [] && array_intersect($left, $gone) === [] && count($left) === count($with) - count(array_intersect($with, $gone)), 'and the old job is over for whoever goes, and for nobody else', [$with, $gone, $left]);
check(!array_filter($went, fn (array $w): bool => $w[0] > ceil($w[1] * MCC_ECON_MOVES / 1000) + 1), 'never more than a few of a city in a day', array_slice($went, 0, 9));
check(!array_filter($gone, fn (int $id): bool => $was[$id] === $first) && $one('SELECT COUNT(*) FROM `v4_econ_days` WHERE `city` = ? AND `went` > 0', [$first]) === 0, 'nobody leaves the first city, however bad it is there');
$n = $one('SELECT SUM(`went`) FROM `v4_econ_days` WHERE `city` > 0');
check($n === count($gone) && $n === $one('SELECT SUM(`came`) FROM `v4_econ_days` WHERE `city` > 0') && $n === $one('SELECT SUM(`went`) FROM `v4_econ_days` WHERE `city` = 0'), 'as many arrive as leave, and the lines say so', $n);
$lines($today, [0 => [], $bad => $hard + ['went' => 99], $good => $nice]);
$people($today);
check($home() === $now, 'a day that had its movers has no more of them');
check($theirs() === $all && $pockets() == $purse, 'no player is touched by it, and nobody\'s pocket');
$db->exec('UPDATE `users` SET `hospital` = 0, `jail` = 0, `gang` = 0 WHERE `user_level` = 0');
$db->exec('DELETE FROM `v4_firm_staff` WHERE `firm` = 999999');
$db->exec('DELETE FROM `v4_firms` WHERE `id` = 999998');
$db->exec('DELETE FROM `v4_resident_hands`');
$other = new database();
$other->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$other->connect();
$other->query('START TRANSACTION');
$other->all('SELECT `userid` FROM `users` WHERE `user_level` = 0 FOR UPDATE');
$db->run('SET SESSION innodb_lock_wait_timeout = 0');
$lines($today, [0 => [], $bad => $hard, $good => $nice]);
$n = $people($today);
check($home() === $now && $n < 100, 'when somebody holds them all nobody goes, and it does not wait', $n);
$other->query('ROLLBACK');
$db->run('SET SESSION innodb_lock_wait_timeout = ' . MCC_DB_WAIT);

echo "\n# strikes\n";
$db->exec('DELETE FROM `v4_econ_days`');
firm_world();
$own = array_values(array_diff(array_keys(array_filter($home(), fn (int $h): bool => $h === $bad)), $free));
$shop = function (int $owner, string $kind, string $name, int $city, int $till) use ($db): int {
    $f = firm_open($owner, $kind, $name);
    is_array($f) || throw new RuntimeException($f);
    $db->exec("UPDATE `v4_firms` SET `npc` = 1, `city` = ?, `till` = ?, `opened` = ?, `day` = ?, `tended` = ? WHERE `id` = ?", [$city, $till, time() - 9 * 86400, firm_today() - 1, firm_today(), $f['id']]);
    return (int)$f['id'];
};
$db->exec('UPDATE `users` SET `cybermoney` = 90000000 WHERE `user_level` = 0');
[$a, $b, $posted] = [$shop($own[0], 'laundry', 'Finch Linen', $bad, 90000000), $shop($own[1], 'laundry', 'Wren Linen', $bad, 90000000), $shop($own[2], 'laundry', 'Robin Linen', $bad, 90000000)];
$db->insert('v4_firm_staff', ['firm' => $posted, 'userid' => $player, 'post' => array_key_first(MCC_FIRMS['laundry']['posts']), 'wage' => 500, 'since' => time() - 90000]);
$hire = function (int $firm, int $at, int $n) use ($db, $own): void {
    foreach (array_slice($own, 10 + $at, $n) as $id) {
        $db->insert('v4_resident_hands', ['userid' => $id, 'firm' => $firm, 'wage' => 500, 'since' => time() - 9 * 86400]);
    }
};
$hire($a, 0, 7);
$hire($b, 7, 7);
$hire($posted, 14, 7);
$poor = ['cost' => 1500, 'wage' => 800];
$lines($today - 1, [0 => [], $bad => $poor]);
$lines($today, [0 => [], $bad => $poor]);
$so([$bad => [1500, 800, 1000, 1000, 1000, 1000, 1000]]);
$people($today);
check(econ_strikes() === [], 'two bad days are only two bad days');
$lines($today - 2, [0 => [], $bad => $poor]);
$people($today);
$s = econ_strikes($bad)[0] ?? ['id' => 0, 'state' => '', 'kind' => '', 'until' => 0, 'from' => 0, 'asked' => 0, 'hands' => 0, 'firms' => 0];
check($s['state'] === 'on' && $s['kind'] === 'laundry' && $s['hands'] === 14 && $s['firms'] === 2 && $s['until'] - $s['from'] >= 1 && $s['until'] - $s['from'] <= 3 && $s['asked'] === MCC_ECON_ASK[1], 'three of them, with a wage that buys next to nothing, and the laundry hands walk out. Whoever works beside a player is not counted', $s);
$people($today);
check(count(econ_strikes()) === 1, 'once');
$row = fn (int $f): array => $db->row('SELECT * FROM `v4_firms` WHERE `id` = ?', [$f]);
check(econ_striking($row($a)) && econ_out($row($a)) && !econ_out($row($posted)) && !econ_striking(['npc' => 0] + $row($a)) && !econ_striking(['city' => $good] + $row($a)) && !econ_striking(['kind' => 'mine'] + $row($a)), 'that trade, in that city, and never a player\'s company nor one with a player in it');
$db->exec('UPDATE `v4_econ_strikes` SET `from` = ?', [$today - 1]);                // so that yesterday, which is still to be closed, was a day of it
$people($today);
foreach ([$a, $posted] as $f) {
    $db->exec('UPDATE `v4_firms` SET `day` = `day` - 1 WHERE `id` = ?', [$f]);
    $db->exec('DELETE FROM `v4_firm_books` WHERE `firm` = ?', [$f]);
}
$db->exec('DELETE FROM `v4_resident_means`');
firm_settle($a);
firm_settle($posted);
$has = fn (int $f): int => $one('SELECT COALESCE(SUM(`m`.`saved`), 0) FROM `v4_resident_means` AS `m` INNER JOIN `v4_resident_hands` AS `h` ON `h`.`userid` = `m`.`userid` WHERE `h`.`firm` = ?', [$f]);
$hands = fn (int $f): int => $one('SELECT COUNT(*) FROM `v4_resident_hands` WHERE `firm` = ?', [$f]);
check($has($a) === 0 && $has($posted) > 0 && $hands($a) === 7 && (int)(firm_get($a)['st']['roll']['short'] ?? 0) === 0, 'a day out brings nobody a wage, and nobody leaves for good over it. Where a player works it is a day like any other', [$has($a), $has($posted), $hands($a)]);
$db->transaction(function () use ($a): void {
    $f = firm_get($a, true);
    resident_hands_look($f);
    firm_save($f);
});
check($hands($a) === 7, 'nobody is taken on or let go meanwhile');
$db->exec('UPDATE `v4_econ_strikes` SET `until` = ?', [$today - 1]);
$db->exec('DELETE FROM `v4_econ_days`');
$p = ['day' => $today, 'at' => 'ends'];
econ_people_piece($today, $p);
$s = econ_strikes($bad)[0];
check(in_array($s['state'], ['ends', 'lost'], true) && in_array($s['got'], [0, intdiv($s['asked'], 2), $s['asked']], true) && ($s['got'] > 0) === ($s['state'] === 'ends'), 'it ends with all of it, half of it, or nothing', $s);
$db->exec("UPDATE `v4_econ_strikes` SET `state` = 'ends', `got` = 10");
$wages = fn (int $f): array => array_map('intval', array_column($db->all('SELECT `wage` FROM `v4_resident_hands` WHERE `firm` = ? ORDER BY `userid`', [$f]), 'wage'));
$db->exec('UPDATE `v4_resident_hands` SET `wage` = 100');
$people($today);
$db->exec("UPDATE `v4_econ_strikes` SET `state` = 'ends'");
$people($today);
check($wages($a) === array_fill(0, 7, 110) && $wages($b) === array_fill(0, 7, 110) && $wages($posted) === array_fill(0, 7, 100) && econ_strikes()[0]['state'] === 'won' && !econ_striking($row($a)), 'the raise is paid once, however often it is asked for, and then it is over', [$wages($a), $wages($b), $wages($posted)]);

$db->exec('DELETE FROM `v4_econ_strikes`');
$db->exec('UPDATE `v4_resident_hands` SET `wage` = 100');
$db->exec('DELETE FROM `v4_resident_hands` WHERE `firm` = ?', [$posted]);
$p = ['day' => $today, 'at' => 'begin'];
econ_strike_less($today, $p);
check(econ_strikes() === [], 'where a trade is in one city only there is nothing to compare');
$far = $shop($own[3], 'laundry', 'Linnet Linen', $good, 90000000);
foreach (array_slice($own, 31, 9) as $id) {
    $db->insert('v4_resident_hands', ['userid' => $id, 'firm' => $far, 'wage' => 104, 'since' => time() - 9 * 86400]);
}
econ_strike_less($today, $p);
check(econ_strikes() === [], 'four percent is not worth getting cold for');
$db->exec('UPDATE `v4_resident_hands` SET `wage` = 115 WHERE `firm` = ?', [$far]);
econ_strike_less($today, $p);
econ_strike_less($today, $p);
$s = econ_strikes();
check(count($s) === 1 && $s[0]['city'] === $bad && $s[0]['kind'] === 'laundry' && $s[0]['asked'] === 15 && $s[0]['hands'] === 14 && $s[0]['state'] === 'on', 'fifteen is, and that is what they ask for, once', $s);
$db->exec('DELETE FROM `v4_econ_strikes`');

echo "\n# bad times that outlast what brought them, and wages after dear times\n";
$slump = function (bool $poor, array $why) use ($db, $so, $bad): array {
    $so($poor ? [$bad => [1500, 800, 1000, 1000, 1000, 1000, 1000]] : []);
    $db->exec('DELETE FROM `v4_big_pulse` WHERE `city` = ?', [$bad]);
    $db->insert('v4_big_pulse', ['city' => $bad, 'mood' => -100, 'state' => 'slump', 'since' => time() - 90000, 'at' => 1, 'crack' => time() + 9000, 'why' => firm_pack($why)]);
    $db->transaction(fn () => big_pulse_take($bad));
    return [big_pulse($bad)['state'], econ_slump($bad)];
};
$is = [$slump(false, []), $slump(true, []), $slump(false, [['x', -5, 4 => 1]])];
check($is === [['slump', false], ['slump', true], ['slump', true]], 'a slump that a wage had a part in is known as one until it is over, and any other is not', $is);
check(econ_reasons($bad) === [] && string_spares($bad, $posted) && !string_spares($bad, $a), 'so a company with a player in it is spared to the end of it, and no other');
$crew = $one('SELECT `gang` FROM `users` WHERE `userid` = ?', [$player]);
$db->exec('UPDATE `users` SET `gang` = 999997 WHERE `userid` = ?', [$player]);
$air = fn (int $gang): string => big_job_air(['city' => $bad, 'kind' => 'till', 'target' => $a, 'gang' => $gang], 0)[0]['state'];
check($air(999997) === 'even' && $air(999996) === 'slump', 'nor is a robbery any easier or harder for it where a player is in the gang');
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = ?', [$crew, $player]);
$db->exec('DELETE FROM `v4_big_pulse` WHERE `city` = ?', [$bad]);
$db->exec('DELETE FROM `v4_resident_hands` WHERE `firm` IN (?, ?)', [$a, $posted]);
$hire($a, 0, 7);
$hire($posted, 14, 7);
$look = function (int $wage) use ($db, $so, $bad, $a, $posted, $wages): array {
    $so([$bad => [1000, $wage, 1000, 1000, 1000, 1000, 1000]]);
    foreach ([$a, $posted] as $id) {
        $db->transaction(function () use ($id): void {
            $f = firm_get($id, true);
            $f['st']['roll'] = ['trade' => 0.8, 'pay' => 100, 'short' => 0] + ($f['st']['roll'] ?? []);
            resident_hands_look($f);
            firm_save($f);
        });
    }
    return [max($wages($a)), max($wages($posted))];
};
$is = [$look(1000), $look(1300), $look(1000)];
check(min($is[1]) > max($is[0]) && $is[2][0] >= $is[1][0] * 0.9 && $is[2][1] <= $is[1][1] / 1.15, 'where a player works, the raise for dear times goes again with them. Elsewhere what was promised stays', $is);
$db->insert('v4_chapels', ['city' => $bad, 'preacher' => $own[45], 'faith' => 1, 'name' => 'Tin Chapel']);
$frees = fn (): bool => $db->value('SELECT 1 FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`userid` = ? AND ' . econ_free_sql([]), [$own[45]]) !== null;
$is = [$frees()];
$db->exec('UPDATE `v4_chapels` SET `ended` = 1 WHERE `preacher` = ?', [$own[45]]);
check([...$is, $frees()] === [false, true], 'nobody leaves a pulpit for a better wage', $is);
$db->exec('DELETE FROM `v4_chapels`');

echo "\n# a month of it, and every lever\n";
$nothing();
foreach (['v4_econ_days', 'v4_econ_strikes', 'v4_econ_log', 'v4_econ_acts', 'v4_resident_hands', 'v4_resident_means', 'v4_firm_books'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}
$db->exec('UPDATE `v4_residents` SET `home` = ELT(1 + MOD(`userid`, 4), ?, ?, ?, ?)', [$first, $bad, $good, $far]);
$db->exec('UPDATE `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` SET `u`.`location` = `r`.`home`');
$left = array_values(array_diff($ids, $own));
$firms = [];
foreach (['cart', 'brewery', 'garage', 'laundry', 'trucks', 'mine', 'cart', 'laundry', 'garage'] as $i => $kind) {
    $firms[] = $shop($left[$i], $kind, 'Number ' . ['One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine'][$i], $cities[$i % 4], 9000000);
}
$db->exec('UPDATE `users` SET `money` = 2000, `cybermoney` = -1 WHERE `user_level` = 0');
$i = 40;
foreach ($firms as $f) {
    foreach (array_slice($ids, $i, 14) as $id) {
        in_array($id, array_slice($left, 0, 9), true) || in_array($id, array_slice($own, 0, 3), true) || $db->insert('v4_resident_hands', ['userid' => $id, 'firm' => $f, 'wage' => 400, 'since' => time() - 9 * 86400]);
    }
    $i += 14;
}
foreach ($ids as $i => $id) {
    $db->insert('v4_resident_means', ['userid' => $id, 'saved' => 150000 + 311 * $i, 'worth' => 150000 + 311 * $i, 'at' => time(), 'next' => $i % 2 ? MCC_HANDS_NEVER : time() + 90 * 86400]);
}
$db->exec('UPDATE `v4_econ` SET `rate` = 50, `want` = 50, `calm` = 70, `anchor` = 0, `printed` = 0, `burnt` = 0, `day` = 0');
foreach (MCC_RESERVE_HOUSE as $id => $n) {
    $db->exec("UPDATE `v4_econ_banks` SET `health` = ?, `state` = 'open', `since` = 0, `deposits` = 0, `savers` = 0, `cut` = 0, `lost` = 0, `rescued` = 0 WHERE `id` = ?", [$n, $id]);
}
/** Everything the economy and the residents' companies know of is a day older, so that today is a new one. No clock is touched. */
$night = function () use ($db): void {
    $db->exec('UPDATE `v4_econ_days` SET `day` = `day` - 1 ORDER BY `day`');
    $db->exec('UPDATE `v4_econ_strikes` SET `from` = `from` - 1, `until` = `until` - 1');
    $db->exec('UPDATE `v4_econ` SET `day` = `day` - 1 WHERE `day` > 0');
    $db->exec('UPDATE `v4_econ_banks` SET `since` = `since` - 1 WHERE `since` > 0');
    $db->exec("UPDATE `v4_econ_banks` SET `health` = GREATEST(`health`, 60) WHERE `state` <> 'failed'");      // none of them goes under by itself, which is for economy_bank_engine.php
    $db->exec('UPDATE `v4_econ_log` SET `at` = `at` - 86400');
    $db->exec('DELETE FROM `v4_string_eco`');
    foreach ($db->all('SELECT * FROM `v4_econ_acts`') as $a) {
        $st = (array)json_decode((string)$a['st'], true);
        foreach (['back', 'run', 'fell', 'd'] as $k) {
            !empty($st[$k]) && $st[$k]--;
        }
        $db->exec('UPDATE `v4_econ_acts` SET `from` = `from` - 1, `until` = `until` - 1, `last` = IF(`last` > 0, `last` - 1, 0), `at` = `at` - 86400, `st` = ? WHERE `id` = ?', [json_encode($st), $a['id']]);
    }
    $db->exec('UPDATE `v4_firms` SET `day` = `day` - 1, `opened` = `opened` - 86400 WHERE `npc` = 1');
    $db->exec('UPDATE `v4_firm_books` SET `day` = `day` - 1 ORDER BY `day`');
    $db->exec('UPDATE `v4_resident_hands` SET `since` = `since` - 86400');
    $db->exec('UPDATE `v4_resident_means` SET `at` = `at` - 86400');
    foreach (['engine_econ', 'engine_econ_out'] as $k) {
        $v = json_decode((string)($GLOBALS['set'][$k] ?? ''), true);
        if (!is_array($v)) {
            continue;
        }
        if ($k === 'engine_econ') {
            $v['day']--;
            $v['s'] = array_map(fn (int $d): int => $d - 1, $v['s']);
        } else {
            $v = array_map(fn (array $d): array => [$d[0] - 1, $d[1] - 1], $v);
        }
        setting_put($k, (string)json_encode($v));
        $GLOBALS['set'][$k] = (string)json_encode($v);
    }
    $GLOBALS['mcc_econ_rows'] = [];
};
$pull = [
    1 => ['rate', ['rate' => 80]], 2 => ['print', ['percent' => 10]], 3 => ['cap', ['good' => 'bread', 'city' => 0, 'max' => 75, 'days' => 5]], 4 => ['holiday', ['city' => $bad, 'days' => 4]],
    6 => ['bailout', ['whom' => 'firms', 'city' => $cities[2]]], 13 => ['fail', ['bank' => 1]], 14 => ['burn', ['percent' => 5]], 19 => ['bailout', ['whom' => 'house', 'bank' => 3]],
];
$all = $theirs();
$seat = $row($posted);
$did = $moved = $wide = [];
$trouble = $firms[2];
$steps = 0;
for ($d = 0; $d <= 30; $d++) {
    $d > 0 && $night();
    foreach ($firms as $f) {
        firm_settle($f);
    }
    for ($part = 0; !string_eco_part(intdiv(time(), 3600), $part) && $part < 40; $part++) {
    }
    if ($d === 6) {
        $db->exec('UPDATE `v4_firms` SET `till` = 40 WHERE `id` = ?', [$trouble]);
    }
    $d === 19 && $db->exec('UPDATE `v4_econ_banks` SET `health` = 30 WHERE `id` = 3');
    if (isset($pull[$d])) {
        $plan = econ_bank_plan(...$pull[$d]);
        $x = econ_bank_pull($pull[$d][0], $pull[$d][1], 1);
        $did[$d] = [$x['ok'], $x['why'], count($plan['bill'])];
    }
    $purse = $pockets();
    $m = [];
    for ($n = 0; $n < 600 && !econ_step($m); $n++) {
    }
    $steps = max($steps, $n);
    $pockets() == $purse || $moved[] = $d;
    foreach (econ_rows() as $c => $r) {
        foreach (['cost', 'wage', 'trade', 'bread', 'rent'] as $k) {
            $wide[$k] = [min($wide[$k][0] ?? 9999, $r[$k]), max($wide[$k][1] ?? 0, $r[$k])];
        }
    }
    (int)(econ_rows()[0]['day'] ?? 0) === $today || $moved[] = "no day {$d}";
}
check(econ_day() === $today, 'it is still the day it was when this began (if not, run it again: midnight went by)');
check(array_column($did, 0) === array_fill(0, 8, true) && min(array_column($did, 2)) > 0, 'eight pulls, all seven levers, each with a bill', $did);
check(count($db->all('SELECT DISTINCT `day` FROM `v4_econ_days`')) === 31 && $steps < 600, 'thirty-one days were worked out', $steps);
check($theirs() === $all && array_diff_key($row($posted), ['day' => 1, 'opened' => 1]) == array_diff_key($seat, ['day' => 1, 'opened' => 1]), 'no player has a dollar, a thing, a point or a post more or less than when it began');
check($moved === [], 'and none of the days touched anybody\'s pocket, a resident\'s either', $moved);
$acts = $db->all('SELECT * FROM `v4_econ_acts` ORDER BY `id`');
check(!array_filter($acts, fn (array $a): bool => $a['bill'] === '' || (in_array($a['lever'], ['print', 'burn', 'bailout', 'fail'], true) && (int)$a['staff'] > 0 && (int)$a['done'] < 1)), 'each of them did something, and has its bill beside it', array_map(fn (array $a): array => [$a['lever'], $a['state'], $a['done'], $a['bill']], $acts));
check($one("SELECT COALESCE(SUM(`done`), 0) FROM `v4_econ_acts` WHERE `lever` IN ('print', 'bailout')") === econ_bank()['printed'] && $one("SELECT COALESCE(SUM(`done`), 0) FROM `v4_econ_acts` WHERE `lever` IN ('burn', 'fail')") === econ_bank()['burnt'], 'the ledger is what the levers did, to the dollar', econ_bank());
$bread = array_map('intval', array_column($db->all('SELECT `day`, `bread` FROM `v4_econ_days` WHERE `city` = 0'), 'bread', 'day'));
$rate = array_map('intval', array_column($db->all('SELECT `day`, `rate` FROM `v4_econ_days` WHERE `city` = 0'), 'rate', 'day'));
$after = array_filter($bread, fn (int $day): bool => $day > (int)array_search(min($bread), $bread, true), ARRAY_FILTER_USE_KEY);
check($rate[$today - 29] <= 55 && $rate[$today - 20] === 80 && min($bread) < 850 && max($after) > min($bread) + 100, 'the rate took its days, and bread was held down and then was not', [$rate, $bread]);
check($wide['cost'][0] >= MCC_ECON_LOW && $wide['cost'][1] <= MCC_ECON_HIGH && $wide['wage'][0] > MCC_ECON_WAGE[0] && $wide['wage'][1] < MCC_ECON_WAGE[1], 'every figure kept between its ends', $wide);
$heard = [...array_column($db->all('SELECT `line` FROM `v4_econ_log`'), 'line'), ...array_column($db->all("SELECT `line` FROM `v4_power_log` WHERE `kind` = 'econ'"), 'line')];
$names = array_column($db->all('SELECT `username` FROM `users` WHERE `user_level` <> 0'), 'username');
$odd = array_filter($heard, fn (string $l): bool => preg_match('/\b(staff|admin\w*|moderator|lever|pulled|player)\b|[^\x20-\x7e]/i', $l) === 1 || array_filter($names, fn (string $n): bool => stripos($l, $n) !== false) !== []);
check(count($heard) > 12 && $odd === [], 'and the public heard of it in ' . count($heard) . ' lines, none of which says that anybody had it done', array_values($odd));
ini_set('error_log', '');
$log = (string)file_get_contents($errors);
unlink($errors);
check($log === '', 'nothing went wrong on the way that only the log knows of', $log);
echo $failed ? "\n{$failed} failed\n" : "\npeople done\n";
exit($failed ? 1 : 0);
