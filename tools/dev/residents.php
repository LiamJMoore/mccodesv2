<?php
/**
 * LMCodes: are residents safe to trade with, and what do they do all day?
 *
 *   php tools/dev/residents.php              every item and recipe of the game in config.php, checked for a way to make money out of residents
 *   php tools/dev/residents.php --days=3     then let them live that long at once, and print what they did. FOR A DEVELOPMENT GAME ONLY: it moves clocks
 *
 * The check, for every item a resident deals in: a shop gives less than a resident bids; a resident bids less than any
 * way of getting the thing (a shop, a resident's ask, the cheapest recipe at the lower of the two for each part, made
 * from parts that are themselves made, if that is cheaper); and nothing made from what residents sell is worth more at
 * a shop than it cost, unless it already was without them. And of what counts against the day's limit, no more is gained than a third, or
 * what the whole sum would leave on that thing; and what is made at the bench for them never earns more than a third either.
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
$set = array_column($db->all('SELECT `conf_name`, `conf_value` FROM `settings`'), 'conf_value', 'conf_name');
$o = getopt('', ['days::']);

$bad = 0;
$fail = function (string $why) use (&$bad): void {
    $bad++;
    echo "FAIL  {$why}\n";
};
$prices = resident_prices();
$items = array_column($db->all('SELECT `i`.*, EXISTS (SELECT 1 FROM `shopitems` AS `s` WHERE `s`.`sitemITEMID` = `i`.`itmid`) AS `shop` FROM `items` AS `i`'), null, 'itmid');
$recipes = $db->all('SELECT * FROM `v3_recipes`');
$parts = [];
foreach ($db->all('SELECT * FROM `v3_recipe_parts`') as $p) {
    $parts[$p['recipe']][$p['item']] = (int)$p['qty'];
}
// the least money that gets a player one of each thing, with and without residents. INF: cannot be bought or made
$least = [];
foreach (['without' => false, 'with' => true] as $k => $with) {
    foreach ($items as $id => $i) {
        $shop = (int)$i['itmbuyable'] === 1 && (int)$i['shop'] === 1 ? (int)$i['itmbuyprice'] : INF;
        $least[$k][$id] = $with && $prices[$id]['ask'] > 0 ? min($shop, $prices[$id]['ask']) : $shop;
    }
    for ($n = 0; $n < 6; $n++) {
        foreach ($recipes as $r) {
            $cost = (float)$r['cost'];
            foreach ($parts[$r['id']] ?? [] as $id => $q) {
                $cost += $q * ($least[$k][$id] ?? INF);
            }
            $least[$k][$r['result_item']] = min($least[$k][$r['result_item']] ?? INF, $cost / max(1, (int)$r['result_qty']));
        }
    }
}
$deals = ['bid' => 0, 'ask' => 0, 'made' => 0];
foreach ($prices as $id => $p) {
    $name = $items[$id]['itmname'];
    $sell = (int)$items[$id]['itmsellprice'];
    $deals['bid'] += (int)($p['bid'] > 0);
    $deals['ask'] += (int)($p['ask'] > 0);
    if ($p['bid'] > 0 && $p['bid'] <= $sell) {
        $fail("{$name}: they bid {$p['bid']}, a shop gives {$sell}");
    }
    if ($p['bid'] > 0 && $p['bid'] >= $least['with'][$id]) {
        $fail("{$name}: they bid {$p['bid']}, and it can be had for {$least['with'][$id]}");
    }
    foreach (array_filter([$p['bid'], $p['made']]) as $each) {
        foreach ([1, 7] as $n) {
            $counts = resident_charge($each, $sell, $n);
            if ($counts > $n * $each || $counts < 1 || ($each - $sell) * $n > max($counts / 3, $counts * ($each - $sell) / $each) + 0.01 || resident_takes($counts, $each, $sell) < $n || resident_takes($counts - 1, $each, $sell) >= $n) {
                $fail("{$name}: {$n} at {$each} count for {$counts}, and a shop gives {$sell}");
            }
        }
    }
    if ($p['made'] > 0) {
        $deals['made']++;
        if ($p['ask'] > 0 || $p['bid'] < 1 || (int)$items[$id]['shop'] === 1 || $p['made'] > MCC_RESIDENT_MADE_TIMES * $sell) {
            $fail("{$name}: they pay {$p['made']} to have it made, and it is not a thing for that");
        }
        if ($least['with'][$id] < INF && 3 * ($p['made'] - $least['with'][$id]) > resident_charge($p['made'], $sell, 1)) {
            $fail("{$name}: they pay {$p['made']} to have it made, and it costs {$least['with'][$id]}");
        }
    }
    if ($p['ask'] > 0 && ($p['ask'] <= $sell || $p['ask'] <= $p['bid'])) {
        $fail("{$name}: they ask {$p['ask']}, a shop gives {$sell}, they bid {$p['bid']}");
    }
    if ($p['ask'] > 0 && (int)$items[$id]['itmbuyable'] === 1 && $p['ask'] > (int)$items[$id]['itmbuyprice']) {
        $fail("{$name}: they ask {$p['ask']}, a shop asks {$items[$id]['itmbuyprice']}");
    }
    if ($least['with'][$id] < $sell && $least['without'][$id] >= $sell) {
        $fail("{$name}: with residents it costs {$least['with'][$id]} and a shop gives {$sell}");
    }
}
echo ($bad ? '' : 'ok    ') . count($items) . ' items and ' . count($recipes) . " recipes: residents buy {$deals['bid']} and sell {$deals['ask']}, and have {$deals['made']} made" . ($bad ? '' : ', and no way round makes money') . "\n";
if (!isset($o['days']) || $bad) {
    exit($bad ? 1 : 0);
}

$rounds = (int)ceil((float)$o['days'] * 32);              // three quarters of an hour each
$turns = 0;
$took = [];
while (resident_move_in(MCC_RESIDENT_MOST) > 0);          // it stops after twenty seconds, and a busy machine wants longer
resident_prices_keep();
for ($n = 0; $n < $rounds; $n++) {
    $db->exec('UPDATE `v4_residents` SET `due` = GREATEST(1, `due` - 2700)' . ($n % 4 ? ', `starts` = (`starts` + 23) % 24' : ''));
    $db->exec('UPDATE `users` SET `energy` = LEAST(`maxenergy`, `energy` + `maxenergy` * 0.6), `will` = LEAST(`maxwill`, `will` + 90), `hp` = LEAST(`maxhp`, `hp` + `maxhp` / 2), `hospital` = GREATEST(0, `hospital` - 45), `jail` = GREATEST(0, `jail` - 45) WHERE `user_level` = 0');
    $db->exec('UPDATE `v3_travel` SET `arrives` = `arrives` - 2700');
    $db->exec('UPDATE `v3_auctions` SET `ends` = `ends` - 2700 WHERE `status` = \'open\'');
    $db->exec('UPDATE `v4_resident_bonds` SET `revenge` = GREATEST(1, `revenge` - 2700) WHERE `revenge` > 0');
    $db->exec('UPDATE `v4_resident_gangs` SET `feud` = GREATEST(1, `feud` - 2700), `due` = GREATEST(1, `due` - 2700), `made` = GREATEST(1, `made` - 2700), `rent_at` = GREATEST(1, `rent_at` - 2700), `chair_at` = GREATEST(1, `chair_at` - 2700)');
    $db->exec('UPDATE `v4_resident_club` SET `rest` = GREATEST(1, `rest` - 2700) WHERE `rest` > 0');
    $db->exec("UPDATE `v4_wars` SET `started` = `started` - 2700, `ended` = IF(`ended` > 0, `ended` - 2700, 0), `ends` = IF(`ends` > 0, `ends` - 2700, 0)");
    $db->exec('UPDATE `v4_war_hits` SET `at` = `at` - 2700');
    $db->exec('UPDATE `v4_resident_charters` SET `rest` = GREATEST(1, `rest` - 2700)');
    auction_settle();
    stocks_tick(time() + $n * 2700);
    $m = resident_settings()['marks'];
    $m['seen'] = [$m['seen'][1] ?? 0, (int)$db->value('SELECT COALESCE(MAX(`imID`), 0) FROM `itemmarket`'), time()];
    $m['news'] = 0;
    $m['fell'] = max(0, ($m['fell'] ?? 0) - 2700);
    $m['form'] = max(0, ($m['form'] ?? 0) - 2700);
    resident_marks_keep(['move' => 0] + $m);
    unset($GLOBALS['mcc_resident_fighting']);            // who is at war is read once a request, and this is a long one
    for ($i = 0; $i < 12; $i++) {                        // their gangs' round, once a minute at best
        $m = resident_settings()['marks'];
        resident_quietly(function () use (&$m): void {
            resident_gangs_round($m);
        });
        resident_marks_keep($m);
    }
    foreach ($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 AND `due` <= ? ORDER BY `due`', [time()]) as $r) {
        $at = hrtime(true);
        resident_quietly(fn () => resident_turn((int)$r['userid']));
        $what = (string)$db->value('SELECT `doing` FROM `v4_residents` WHERE `userid` = ?', [(int)$r['userid']]);
        $took[$what][] = (hrtime(true) - $at) / 1e6;
        $turns++;
    }
}
echo "\n{$turns} turns. Milliseconds a turn:\n";
foreach ($took as $what => $all) {
    sort($all);
    printf("  %-8s %5d   middle %5.1f   one in twenty over %5.1f   worst %6.1f\n", $what ?: '-', count($all), $all[intdiv(count($all), 2)], $all[(int)(count($all) * 0.95)], end($all));
}
echo "\nThe book:\n";
foreach ($db->all('SELECT `kind`, SUM(`n`) AS `n`, SUM(`money`) AS `m` FROM `v4_resident_book` GROUP BY `kind` ORDER BY `kind`') as $r) {
    printf("  %-10s %6d %14s\n", $r['kind'], $r['n'], number_format((float)$r['m']));
}
$one = fn (string $sql): string => (string)$db->value($sql);
echo "\nOn the market now: ", $one("SELECT COUNT(*) FROM `itemmarket`"), ' listings, ', $one("SELECT COUNT(*) FROM `v3_auctions` WHERE `status` = 'open'"), ' open lots (', $one("SELECT COUNT(*) FROM `v3_auctions` WHERE `status` = 'sold'"), " sold), ",
    $one('SELECT COUNT(DISTINCT `userid`) FROM `v3_stock_holdings` WHERE `shares` > 0'), ' hold shares, ', $one('SELECT COUNT(*) FROM `v4_resident_gangs`'), ' gangs, ', $one('SELECT COUNT(*) FROM `gangwars`'), " wars.\nLevels ",
    $one('SELECT CONCAT(MIN(`level`), " to ", MAX(`level`), ", ", ROUND(AVG(`level`), 1), " on average") FROM `users` WHERE `userid` IN (SELECT `userid` FROM `v4_residents`)'), '; cash in all their pockets ', number_format((float)$one('SELECT SUM(`money`) FROM `users` WHERE `userid` IN (SELECT `userid` FROM `v4_residents`)')), ".\n";
echo "\nTheir gangs, now:\n";
foreach ($db->all('SELECT `g`.`gangNAME`, `g`.`gangRESPECT`, `c`.`cityname`, COUNT(`u`.`userid`) AS `n`, ROUND(AVG(`u`.`level`)) AS `level` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `x`.`city` LEFT JOIN `users` AS `u` ON `u`.`gang` = `x`.`gang`
    GROUP BY `x`.`gang`, `g`.`gangNAME`, `g`.`gangRESPECT`, `c`.`cityname` ORDER BY `x`.`gang`') as $r) {
    printf("  %-38s %-15s %2d people around level %3d, respect %4d\n", $r['gangNAME'], $r['cityname'], $r['n'], $r['level'], $r['gangRESPECT']);
}
echo "Their wars:\n";
foreach ($db->all('SELECT `w`.*, (SELECT COUNT(*) FROM `v4_war_hits` AS `h` WHERE `h`.`war` = `w`.`id`) AS `hits` FROM `v4_wars` AS `w` ORDER BY `w`.`id`') as $r) {
    printf("  %-36s %-36s %4d to %-4d %4d fights   %s %s\n", $r['a_name'], $r['b_name'], $r['a_score'], $r['b_score'], $r['hits'], $r['state'], $r['how']);
}
echo 'Names at rest: ', implode(', ', array_map(fn (array $r): string => "{$r['charter']} ({$r['how']}, {$r['times']})", $db->all('SELECT * FROM `v4_resident_charters` WHERE `rest` > ?', [time()]))) ?: 'none', ".\n";
