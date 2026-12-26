<?php
/**
 * LMCodes: Old Man Harrow, below his room (engine/mods/Harrow.php): what he asks, of whom, to the dollar, how it cools and heats, and that no player ever pays for him.
 * tests/v4/harrow.py runs this against a fresh game:  php tests/v4/harrow_engine.php
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
foreach (['version', 'helpers', 'Ui', 'StaffUi', 'Art', 'ItemArt', 'CityMap', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress'] as $f) {
    require_once "engine/{$f}.php";
}
foreach (glob('engine/mods/*.php') as $mod) {
    require_once $mod;
}
require 'global_func.php';
require 'class/class_db_mysqli.php';
require 'config.php';
/** The game's database, which can write down what it is asked, values and all. */
class Watched extends database
{
    public ?array $seen = null;
    public int $at_lock = 0;

    public function run(string $sql, array $params = []): mysqli_result|bool
    {
        if ($this->seen !== null) {
            $this->seen[$sql] = $params;
        }
        return parent::run($sql, $params);
    }
}
$db = new Watched();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
schema_upgrade();
$set = array_column($db->all('SELECT `conf_name`, `conf_value` FROM `settings`'), 'conf_value', 'conf_name');
$ir = $db->row('SELECT * FROM `users` WHERE `userid` = 1');
$userid = 1;
if (isset($argv[1])) {                                   // one of two at the same moment
    $GLOBALS['mcc_db_throw'] = true;
    echo json_encode(match ($argv[1]) { 'rate' => harrow_set_rate((int)$argv[2], 1), 'men' => harrow_men((int)$argv[2]), 'gang' => harrow_gang((int)$argv[2], (int)$argv[3]) });
    exit(0);
}
$failed = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $failed;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : "\n      " . substr((string)json_encode($detail, JSON_PARTIAL_OUTPUT_ON_ERROR), 0, 700)) . "\n";
    $failed += $ok ? 0 : 1;
}
$one = fn (string $sql, array $p = []): int => (int)$db->value($sql, $p, 0);
$errors = tempnam(sys_get_temp_dir(), 'har');
ini_set('error_log', $errors);
$GLOBALS['mcc_db_throw'] = true;                         // as in resident_quietly()

/** What he asks, as if he had always asked it. */
$rate = function (int $n, int $heat = 80) use ($db): void {
    $db->exec('UPDATE `v4_harrow` SET `rate` = ?, `rate_was` = ?, `rate_at` = 0, `heat` = ?, `strike` = 0, `cap` = 0, `cap_until` = 0 WHERE `id` = 1', [$n, $n, $heat]);
    harrow(true);
};
$vault = fn (): int => harrow(true)['vault'];
$in = fn (string $kind): int => $one('SELECT COALESCE(SUM(`money`), 0) FROM `v4_harrow_takes` WHERE `kind` = ?', [$kind]);
/** Do something, look at what came of it, and have it undone. */
$undone = function (callable $do) use ($db): mixed {
    $out = null;
    try {
        $db->transaction(function () use ($do, &$out): void {
            $out = $do();
            throw new DomainException('undone');
        });
    } catch (DomainException) {
    }
    harrow(true);
    return $out;
};
$payer = fn (string $kind, int $id): ?array => $db->row('SELECT * FROM `v4_harrow_payers` WHERE `kind` = ? AND `id` = ?', [$kind, $id]);
/** Somebody on his list, seen yesterday, who is due now and pays all of it. */
$due = function (string $kind, int $id, int $now, int $seen = -1) use ($db): void {
    $db->run('REPLACE INTO `v4_harrow_payers` (`kind`, `id`, `city`, `loyal`, `at`, `next`, `seen`) VALUES (?, ?, 1, 100, ?, ?, ?)', [$kind, $id, $now - 86400, $now - 5, $seen]);
};

echo "# the tables\n";
$steps = glob('engine/schema/46[0-4]-harrow*.php');
$db->exec('UPDATE `v4_harrow` SET `rate` = 17, `vault` = 5 WHERE `id` = 1');
foreach ([...$steps, ...$steps] as $f) {
    foreach (require $f as $sql) {
        $db->exec($sql);
    }
}
check(count($steps) === 5 && $db->row('SELECT COUNT(*) AS `n`, MAX(`rate`) AS `rate`, MAX(`vault`) AS `vault` FROM `v4_harrow`') == ['n' => 1, 'rate' => 17, 'vault' => 5], 'the steps can run again and again, and there is one of him, as he was');
$db->exec('UPDATE `v4_harrow` SET `rate` = 10, `vault` = 0 WHERE `id` = 1');

echo "\n# a city of our own\n";
$db->exec("UPDATE `settings` SET `conf_value` = '120' WHERE `conf_name` = 'resident_target'");
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
$set['resident_paused'] = '0';
resident_move_in(120);
$ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
$all = implode(', ', $ids);
$db->exec("UPDATE `users` SET `level` = 45, `money` = 40000, `jail` = 0, `hospital` = 0, `gang` = 0, `location` = 1, `maxhp` = 1000, `hp` = 1000, `energy` = `maxenergy` WHERE `userid` IN ({$all})");
$db->exec("UPDATE `v4_residents` SET `home` = 1, `rival` = 0, `temper` = 'kind'");
$db->exec('DELETE FROM `v4_resident_means`');
firm_world();
$now = time();
$club = function (string $n, int $from, int $size) use ($db, $ids, $now): int {
    $who = array_slice($ids, $from, $size);
    $g = $db->insert('gangs', ['gangNAME' => "The {$n} Boys (residents)", 'gangPREF' => $n[0], 'gangDESC' => '', 'gangRESPECT' => 200, 'gangPRESIDENT' => $who[0], 'gangVICEPRES' => $who[1], 'gangCAPACITY' => 20, 'gangAMENT' => '', 'gangMONEY' => 60000]);
    $db->insert('v4_gang', ['gang' => $g, 'week' => turf_week()]);
    $db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` IN (' . implode(',', $who) . ')', [$g]);
    $db->insert('v4_resident_gangs', ['gang' => $g, 'charter' => "test{$n}", 'city' => 1, 'made' => $now - 30 * 86400, 'feud' => $now + 9 * 86400, 'size' => 6, 'members' => $size, 'near' => 45, 'due' => $now + 9 * 86400, 'kitty' => 5000000]);
    return $g;
};
$A = $club('Alder', 0, 8);
$F = $club('Fir', 8, 8);
$heads = array_slice($ids, 20, 5);
$shop = function (int $owner, string $kind, string $name) use ($db, $now): int {
    $db->exec('UPDATE `users` SET `money` = 90000000 WHERE `userid` = ?', [$owner]);
    $f = firm_open($owner, $kind, $name);
    is_array($f) || throw new RuntimeException($f);
    $db->exec('UPDATE `users` SET `money` = 40000 WHERE `userid` = ?', [$owner]);
    $db->exec("UPDATE `v4_firms` SET `npc` = 1, `city` = 1, `till` = 3000000, `cond` = 1000, `opened` = ?, `name` = CONCAT(`name`, ' (resident)') WHERE `id` = ?", [$now - 3 * 86400, $f['id']]);      // three days old: none is built on to
    return (int)$f['id'];
};
$class = array_map(fn (array $k): int => $k['class'], MCC_FIRMS);
$big = (string)array_search(2, $class, true);
$free = $shop($heads[0], 'garage', 'Finch Garage');
$posted = $shop($heads[1], 'garage', 'Wren Garage');
$owed = $shop($heads[2], 'garage', 'Robin Garage');
$asked = $shop($heads[3], 'garage', 'Dunnock Garage');
$other = $shop($heads[4], 'garage', 'Lapwing Garage');
$second = $shop($heads[4], $big, 'Lapwing Works');       // the same owner's other company
$post = array_key_first(MCC_FIRMS['garage']['posts']);
$db->exec('UPDATE `users` SET `level` = 40, `money` = 9000000, `location` = 1, `energy` = `maxenergy`, `jail` = 0, `hospital` = 0, `gang` = 0 WHERE `userid` IN (1, 2, 3, 4)');
$db->insert('v4_firm_staff', ['firm' => $posted, 'userid' => 2, 'post' => $post, 'wage' => 500, 'since' => $now]);
$db->insert('v4_firm_owed', ['firm' => $owed, 'userid' => 3, 'amount' => 777]);
$db->insert('v4_firm_asks', ['firm' => $asked, 'userid' => 3, 'post' => $post, 'wage' => 400, 'side' => 'asks', 'at' => $now + 9 * 86400]);
$db->insert('v4_firm_asks', ['firm' => $second, 'userid' => 4, 'post' => array_key_first(MCC_FIRMS[$big]['posts']), 'wage' => 400, 'side' => 'asks', 'at' => $now + 9 * 86400]);
// what players have: a company with a resident on its books, a gang, a city, and a place in a gang of residents
$mine = firm_open(4, 'garage', 'Honest Motors');
$db->exec('UPDATE `v4_firms` SET `till` = 900000, `city` = 1 WHERE `id` = ?', [$mine['id']]);
$db->insert('v4_firm_staff', ['firm' => $mine['id'], 'userid' => $ids[18], 'post' => $post, 'wage' => 500, 'since' => $now]);
$ours = $db->insert('gangs', ['gangNAME' => 'The Real Ones', 'gangPREF' => 'R', 'gangDESC' => '', 'gangRESPECT' => 200, 'gangPRESIDENT' => 3, 'gangVICEPRES' => 3, 'gangCAPACITY' => 15, 'gangAMENT' => '', 'gangMONEY' => 777777]);
$db->insert('v4_gang', ['gang' => $ours, 'week' => turf_week()]);
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 3', [$ours]);
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 1', [$F]);
$don = fn (int $city, int $who, int $tax): int => $db->exec("INSERT INTO `v4_hall_terms` (`city`, `week`, `userid`, `promise`, `policy`, `soul`, `party`, `score`, `outof`, `tax`) VALUES (?, ?, ?, 'steady', 'steady', '', '', 50, 100, ?) ON DUPLICATE KEY UPDATE `userid` = VALUES(`userid`), `tax` = VALUES(`tax`), `ousted` = 0, `soul` = ''", [$city, turf_week(), $who, $tax]);
$don(1, $ids[19], 8);
$don(2, 4, 5);
hall_state(true);
$them = '(SELECT `userid` FROM `users` WHERE `user_level` <> 0)';
/** Everything players have, and everything they share, row by row. */
$players = function () use ($db, $them): array {
    $out = [];
    foreach (['users' => 'userid', 'userstats' => 'userid', 'inventory' => 'inv_userid', 'itemmarket' => 'imADDER', 'v3_ledger' => 'userid', 'events' => 'evUSER', 'v4_resident_sales' => 'userid', 'v4_firm_staff' => 'userid', 'v4_firm_owed' => 'userid', 'v4_firm_asks' => 'userid', 'v3_stock_holdings' => 'userid', 'v4_firms' => 'owner', 'gangs' => 'gangPRESIDENT', 'v4_hall_terms' => 'userid'] as $t => $who) {
        $out[$t] = $db->all("SELECT * FROM `{$t}` WHERE `{$who}` IN {$them}");
        sort($out[$t]);
    }
    foreach (array_merge(['v4_hall_fund', 'v4_hall_works'], array_filter(array_merge(...array_map('array_values', $db->all('SHOW TABLES'))), fn (string $t): bool => str_starts_with($t, 'v4_gang'))) as $t) {
        $out[$t] = $db->all("CHECKSUM TABLE `{$t}`")[0]['Checksum'];
    }
    return $out;
};
$before = $players();
$same = function (string $when) use ($players, &$before): void {
    $is = $players();
    check($is === $before, "{$when}: no player has lost or gained a thing", array_keys(array_filter($is, fn (mixed $v, string $k): bool => $v !== $before[$k], ARRAY_FILTER_USE_BOTH)));
};
check(count($ids) === 120 && string_players_in([$F]) && !string_players_in([$A]) && string_firm_free($free) && !string_firm_free($posted) && !string_firm_free($owed) && !string_firm_free($asked) && string_firm_free($other) && !string_firm_free($second) && count($before['users']) >= 4, 'residents, gangs, companies, and players among them', count($ids));

echo "\n# what a resident carries\n";
$r = $ids[30];
$pocket = resident_pocket(45);
$earns = function (int $percent, int $has, int $amount, int $heat = 80) use ($db, $undone, $rate, $r, $in, $one): array {
    return $undone(function () use ($db, $rate, $r, $in, $one, $percent, $has, $amount, $heat): array {
        $rate($percent, $heat);
        $db->exec('UPDATE `users` SET `money` = ? WHERE `userid` = ?', [$has, $r]);
        [$street, $hall] = [$in('street'), $in('hall')];
        resident_earns($r, 45, $amount, 'wages');
        return ['money' => $one('SELECT `money` FROM `users` WHERE `userid` = ?', [$r]), 'exp' => $db->value('SELECT `exp` FROM `users` WHERE `userid` = ?', [$r]), 'street' => $in('street') - $street, 'hall' => $in('hall') - $hall, 'vault' => harrow(true)['vault']];
    });
};
$bad = [];
foreach ([[$pocket - 5000, 3000], [$pocket, 9000], [$pocket + 3000, 9000], [$pocket + 50000, 9000], [0, 20000], [$pocket + 10, 9000]] as [$has, $amount]) {
    [$n0, $n10, $n30] = [$earns(0, $has, $amount), $earns(10, $has, $amount), $earns(30, $has, $amount)];
    $want = $has + $amount - max(0, $has - $pocket);
    if ([$n0['money'], $n10['money'], $n30['money']] !== [$want, $want, $want] || $n0['exp'] !== $n10['exp'] || $n0['exp'] !== $n30['exp']) {
        $bad[] = [$has - $pocket, $amount, $want, $n0, $n10, $n30];
    }
}
check($bad === [], 'is to the dollar the same whether he asks nothing, ten percent or thirty', $bad);
// 50,000 is gone on living. Of it ten percent, and of the 8 percent tax that would be 4,000, ten percent
check(array_slice($earns(0, $pocket + 50000, 9000), 2) === ['street' => 0, 'hall' => 0, 'vault' => 0], 'at nothing he gets nothing');
check(array_slice($earns(10, $pocket + 50000, 9000), 2) === ['street' => 5000, 'hall' => 400, 'vault' => 5400] && array_slice($earns(30, $pocket + 50000, 9000), 2) === ['street' => 15000, 'hall' => 1200, 'vault' => 16200], 'otherwise a share of what is gone on living, and of what the tax makes of it', [$earns(10, $pocket + 50000, 9000), $earns(30, $pocket + 50000, 9000)]);
check(array_slice($earns(30, $pocket, 9000), 2) === ['street' => 0, 'hall' => 0, 'vault' => 0], 'and nothing of what they still have room for');
check($earns(30, $pocket + 50000, 9000, 700)['street'] === 9000 && $earns(30, $pocket + 50000, 9000, 1000)['street'] === 6000, 'when the city is hot, less of it reaches him', [$earns(30, $pocket + 50000, 9000, 700), $earns(30, $pocket + 50000, 9000, 1000)]);
$caps = fn (): array => array_map(fn (int $l): array => [resident_cap($l), resident_pocket($l)], range(1, 100));
$rate(0);
$caps0 = $caps();
$rate(30);
check($caps0 === $caps() && resident_cap(40) === MCC_RESIDENT_CAP[0] + MCC_RESIDENT_CAP[1] * 1600, 'what they may pay a player in a day is what it was');
$item = $db->row("SELECT `p`.`item`, `p`.`bid` FROM `v4_resident_prices` AS `p` INNER JOIN `items` AS `i` ON `i`.`itmid` = `p`.`item` WHERE `p`.`bid` BETWEEN 200 AND 3000 ORDER BY `p`.`bid` DESC, `p`.`item` LIMIT 1");
if ($item === null) {
    resident_prices_keep();
    $item = $db->row("SELECT `p`.`item`, `p`.`bid` FROM `v4_resident_prices` AS `p` INNER JOIN `items` AS `i` ON `i`.`itmid` = `p`.`item` WHERE `p`.`bid` BETWEEN 200 AND 3000 ORDER BY `p`.`bid` DESC, `p`.`item` LIMIT 1");
}
$sale = fn (int $percent): array => $undone(function () use ($db, $rate, $r, $item, $one, $percent, $pocket): array {
    $rate($percent);
    $db->exec('UPDATE `users` SET `money` = ? WHERE `userid` = ?', [$pocket + 7000, $r]);
    resident_earns($r, 45, 5000, 'wages');
    $im = $db->insert('itemmarket', ['imITEM' => (int)$item['item'], 'imADDER' => 2, 'imPRICE' => (int)$item['bid'], 'imCURRENCY' => 'money', 'imQTY' => 5]);
    $u = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$r]);
    $was = $one('SELECT `money` FROM `users` WHERE `userid` = 2');
    $room = resident_room(2, 40, 0, false);
    $ok = resident_as($u, fn (): bool => resident_buys($u, ['imID' => $im, 'imITEM' => (int)$item['item'], 'imPRICE' => (int)$item['bid'], 'imQTY' => 5, 'imADDER' => 2, 'level' => 40]));
    return ['sold' => $ok, 'got' => $one('SELECT `money` FROM `users` WHERE `userid` = 2') - $was, 'room' => $room, 'left' => resident_room(2, 40, 0, false), 'spent' => $one('SELECT `spent` FROM `v4_resident_sales` WHERE `userid` = 2'), 'theirs' => $one('SELECT `money` FROM `users` WHERE `userid` = ?', [$r])];
});
[$s0, $s30] = [$sale(0), $sale(30)];
check($s0 === $s30 && $s0['sold'] && $s0['got'] > 0 && $s0['room'] === resident_cap(40) && $s0['left'] < $s0['room'], 'and a player who sells one of them something gets the same for it', [$s0, $s30, $item]);
$same('after a day on the street');

echo "\n# a city whose Don was told to ask for more\n";
$db->exec('INSERT INTO `v4_harrow_tax` (`city`, `week`, `own`) VALUES (1, ?, 3)', [turf_week()]);
$c = hall_state(true)[1];
$ir['location'] = 1;
check($c['tax'] === 8 && $c['own'] === 3 && hall_bonus(1, 'crime_pay') === (hall_policy('steady')['does']['crime_pay'] ?? 0) - 3, 'a player there pays the Don\'s own three percent, and not the eight', [$c['tax'], $c['own'], hall_bonus(1, 'crime_pay')]);
$fund = $undone(function () use ($db, $one): int {
    $db->run('INSERT IGNORE INTO `v4_hall_fund` (`city`) VALUES (1)');
    $db->exec('UPDATE `v4_hall_fund` SET `balance` = 0, `taxed` = 0 WHERE `city` = 1');
    hall_progress(1, 'crime_money', 10000, 10000);
    return $one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = 1');
});
check($fund === 300, 'and the city fund gets what they pay', $fund);
// 50,000 gone on living: ten percent of the three (150), and all of the other five (2,500)
check($earns(10, $pocket + 50000, 9000)['hall'] === 2650 && $earns(0, $pocket + 50000, 9000)['hall'] === 0, 'of residents he has a share of the three, and all of the five on top', $earns(10, $pocket + 50000, 9000));
$db->exec('DELETE FROM `v4_harrow_tax`');
check(hall_state(true)[1]['own'] === 8 && hall_bonus(1, 'crime_pay') === (hall_policy('steady')['does']['crime_pay'] ?? 0) - 8, 'without the order a player pays what the Don asks');

echo "\n# companies\n";
$tend = function (int $firm, int $percent, bool $listed = true) use ($db, $undone, $rate, $due, $in, $now, $payer): array {
    return $undone(function () use ($db, $rate, $due, $in, $now, $payer, $firm, $percent, $listed): array {
        $rate($percent);
        $f = firm_get($firm, true);
        $f['st']['head'] = 80;                                           // somebody who sets the dials the same every day
        $listed && $due('man', (int)$f['owner'], $now);
        $p = ['saved' => 1000000];
        $was = $in('firm');
        resident_firm_tend($f, $p);
        return ['f' => $f, 'saved' => $p['saved'], 'got' => $in('firm') - $was, 'paid' => (int)($payer('man', (int)$f['owner'])['paid'] ?? 0), 'book' => $db->all('SELECT * FROM `v4_firm_books` WHERE `firm` = ?', [$firm])];
    });
};
[$t0, $t10, $t30] = [$tend($free, 0), $tend($free, 10), $tend($free, 30)];
$drawn = $t0['saved'] - 1000000;
check($drawn > 1000000 && $t0['f']['till'] === 3000000 - $drawn && $t0['f'] === $t10['f'] && $t0['f'] === $t30['f'] && $t0['book'] === $t30['book'], 'after the owner\'s morning the till and everything else about a company is the same with him and without him', [$drawn, $t0['f']['till'], $t30['f']['till']]);
$bill = fn (int $over, int $percent): int => (int)(min($over, 500000) * $percent / 100 + (min($over, 2000000) - min($over, 500000)) * 2 * $percent / 100 + (min($over, 10000000) - min($over, 2000000)) * min(75, 3 * $percent) / 100);
check($t10['got'] === $bill($drawn, 10) && $t10['got'] === 1000000 + $drawn - $t10['saved'] && $t10['paid'] === $t10['got'] && $t30['got'] === $bill($drawn, 30) && $t30['got'] === 1000000 + $drawn - $t30['saved'] && $t0['got'] === 0, 'what he has of it comes off what the owner puts by, and no dollar of it twice', [$drawn, $t10['got'], $t30['got']]);
check(harrow_firm_bill(400000, 10) === 40000 && harrow_firm_bill(1000000, 10) === 50000 + 100000 && harrow_firm_bill(12000000, 10) === 50000 + 300000 + 2400000 + 800000 && harrow_firm_bill(12000000, 30) === 150000 + 900000 + 6000000 + 1500000, 'the more they draw in a day, the more of it, and never over three quarters of any of it', [harrow_firm_bill(12000000, 10), harrow_firm_bill(12000000, 30)]);
$bad = [];
foreach (['a player at a post' => $posted, 'a player who is owed a wage' => $owed, 'a player who has asked for a post' => $asked, 'an owner with a player in their other company' => $other] as $what => $firm) {
    $x = $tend($firm, 30);
    $y = $tend($firm, 0);
    if ($x['got'] !== 0 || $x['paid'] !== 0 || $x['f'] !== $y['f'] || $x['saved'] !== $y['saved']) {
        $bad[$what] = [$x['got'], $x['paid'], $x['saved'] - $y['saved']];
    }
}
check($bad === [] && $tend($posted, 30)['saved'] > 1000000, 'a company with a player at a post, owed a wage or asking for one gives him nothing, nor does the other one of the same owner', $bad);
check($tend($free, 30, false)['got'] === 0, 'nor does an owner nobody has called on yet');
$mc = firm_get((int)$mine['id']);
check(harrow_firm($mc, 5000000) === 5000000, 'nor any company of a player');
$late = fn (int $days): array => $undone(function () use ($db, $free, $tend, $days): array {
    $db->exec('UPDATE `v4_firms` SET `tended` = ? WHERE `id` = ?', [firm_today() - $days, $free]);
    return $tend($free, 10);
});
$x = array_map($late, [1, 2, 3, 30]);
$of = fn (array $r): int => 1000000 + $drawn - $r['saved'];
check($of($x[0]) === $bill($drawn, 10) && $of($x[1]) === 2 * $bill(intdiv($drawn, 2), 10) && $of($x[2]) === $bill(intdiv($drawn, 3), 10) && $of($x[3]) === $bill(intdiv($drawn, 30), 10) && $of($x[1]) < $of($x[0]), 'two days of takings at once are two days, and of more than that he has one: when the clock has stood still nobody is billed for it', array_map($of, $x));

echo "\n# people with money put by\n";
$put = function (int $id, int $saved, int $worth = -1) use ($db): void {
    $db->run('REPLACE INTO `v4_resident_means` (`userid`, `saved`, `worth`, `at`, `next`) VALUES (?, ?, ?, ?, 4000000000)', [$id, $saved, $worth < 0 ? $saved : $worth, time()]);
};
$saved = fn (int $id): int => $one('SELECT `saved` FROM `v4_resident_means` WHERE `userid` = ?', [$id]);
$x = $ids[40];
$day = resident_means_day($x, 45)[0];
// by hand: of 10 million, half a percent of the three over two and one percent of the five over five, and a tenth of a day
check(harrow_man_bill($x, 45, 10000000, 10) === (int)(20000 + 120000 + 120000 + $day * 10 / 100) && harrow_man_bill($x, 45, 100000000, 10) === (int)(20000 + 120000 + 720000 + 7200000 + $day * 10 / 100) && harrow_man_bill($x, 45, 10000000, 20) === (int)(40000 + 240000 + 240000 + $day * 20 / 100) && harrow_man_bill($x, 45, 10000000, 0) === 0, 'a day\'s bill, by hand', [$day, harrow_man_bill($x, 45, 10000000, 10)]);
$bad = [];
foreach ([5, 10, 20, 30] as $percent) {
    for ($s = 2500000; $s < 1500000000; $s *= 2) {
        $most = intdiv(2 * $s, 5);
        [$a, $b] = [harrow_man_bill($x, 45, $s, $percent), harrow_man_bill($x, 45, 2 * $s, $percent)];
        if ($b < $most ? $b <= ($s >= 5000000 ? 2 : 1) * $a : abs($b - $most) > 1) {
            $bad[] = [$percent, $s, $a, $b];
        }
    }
}
check($bad === [], 'whoever has twice as much pays more than twice as much, until it is a fifth of all they have', $bad);
$take = array_slice($ids, 40, 30);
$start = [];
foreach ($take as $i => $id) {
    $start[$id] = 1500000 + $i * 7654321;
    $put($id, $start[$id], $start[$id] + 1000);
    $due('man', $id, $now);
}
foreach ([$posted, $owed, $asked, $second] as $firm) {           // whoever has to be able to keep a player's place open
    $id = (int)firm_get($firm)['owner'];
    $put($id, 50000000);
    $due('man', $id, $now);
}
$rate(10);
[$v, $m0] = [$vault(), $in('means')];
$want = array_map(fn (int $id): int => harrow_man_bill($id, 45, $start[$id], 10), array_combine($take, $take));
$n = harrow_men($now);
$got = array_map(fn (int $id): int => $start[$id] - $saved($id), array_combine($take, $take));
check($n === 34 && $got === $want && array_sum($got) > 1000000, 'everybody pays their bill to the dollar', [$n, array_diff_assoc($got, $want)]);
check($vault() - $v === array_sum($got) && $in('means') - $m0 === array_sum($got) && $one('SELECT SUM(`paid`) FROM `v4_harrow_payers` WHERE `id` IN (' . implode(',', $take) . ')') === array_sum($got) && $one('SELECT SUM(`worth` - `saved` - 1000) FROM `v4_resident_means` WHERE `userid` IN (' . implode(',', $take) . ')') === 0, 'and all of it is in the vault, once', [$vault() - $v, array_sum($got)]);
check(array_map(fn (int $firm): int => $saved((int)firm_get($firm)['owner']), [$posted, $owed, $asked, $second]) === array_fill(0, 4, 50000000), 'nobody pays whose company has a player in it');
check(harrow_men($now) === 0 && $vault() - $v === array_sum($got), 'nobody is asked twice in a day');
$same('after companies and savings');

echo "\n# no bill for time nobody lived through\n";
$y = $ids[75];
$db->exec('DELETE FROM `v4_harrow_payers`');
$db->exec('DELETE FROM `v4_resident_means`');
$put($y, 80000000);
$marks = [];
$n = harrow_find($marks, $now);
$p = $payer('man', $y);
check($n === 3 && $p !== null && $payer('gang', $A) !== null && (int)$p['next'] >= $now && (int)$p['next'] < $now + 86400 && $saved($y) === 80000000 && harrow_find($marks, $now) === 0, 'whoever has come to money is written down, once', [$n, $p]);
$look = function (int $at) use ($payer, $db, $y): void {
    $db->exec("UPDATE `v4_harrow_payers` SET `loyal` = 100 WHERE `kind` = 'man'");
    harrow_men($at);
};
$t = (int)$p['next'];
$look($t);
check($saved($y) === 80000000 && (int)$payer('man', $y)['at'] === $t, 'the first time they are only looked at, however soon that is', 80000000 - $saved($y));
$t = (int)$payer('man', $y)['next'];
$bill = harrow_man_bill($y, 45, 80000000, 10);
$look($t);
check($saved($y) === 80000000 - $bill && $bill > 0, 'a day later they are asked for a day', [$bill, 80000000 - $saved($y)]);
$has = $saved($y);
$next = (int)$payer('man', $y)['next'];
check($next >= $t + 86400 - 1800 && $next < $t + 86400 + 1800, 'and again in a day, give or take half an hour');
$look($t + 40 * 86400);
check($saved($y) === $has, 'after forty days in which the city stood still nobody is sent a bill', $has - $saved($y));
$look($t + 41 * 86400 + 1800);
check($saved($y) === $has - harrow_man_bill($y, 45, $has, 10), 'and then a day costs a day', $has - $saved($y));
$rate(0);
$has = $saved($y);
$v = $vault();
$t += 42 * 86400 + 3600;
$db->exec("UPDATE `v4_resident_gangs` SET `kitty` = `kitty` + 4000000");
$db->exec("UPDATE `v4_harrow_payers` SET `at` = ?, `next` = ?, `seen` = IF(`kind` = 'gang', 1000000, -1)", [$t - 86400, $t]);
$look($t);
harrow_gangs($t);
check($saved($y) === $has && $vault() === $v && $one('SELECT MIN(`kitty`) FROM `v4_resident_gangs`') === 9000000 && $one('SELECT COUNT(*) FROM `v4_harrow_payers` WHERE `next` <= ?', [$t]) === 0, 'at nothing they are all looked at, and nothing is taken');

echo "\n# gangs\n";
$rate(20);
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = 5000000');
$due('gang', $A, $now, 4000000);
$due('gang', $F, $now, 4000000);
$boss = $one('SELECT SUM(`gangMONEY`) FROM `gangs`');
[$v, $g0] = [$vault(), $in('gang')];
$n = harrow_gangs($now);
$kitty = fn (int $g): int => $one('SELECT `kitty` FROM `v4_resident_gangs` WHERE `gang` = ?', [$g]);
check($n === 2 && $kitty($A) === 4800000 && $vault() - $v === 200000 && $in('gang') - $g0 === 200000 && (int)$payer('gang', $A)['seen'] === 4800000, 'of a million more in the kitty he has two hundred thousand', [$n, $kitty($A), $vault() - $v]);
check($kitty($F) === 5000000 && (int)$payer('gang', $F)['paid'] === 0, 'a gang with a player in it keeps all of its own');
check($one('SELECT SUM(`gangMONEY`) FROM `gangs`') === $boss, 'and no vault is touched');
$rent = resident_gang_ample(8, 45) + 1;
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = ? WHERE `gang` = ?', [$rent + 1000, $A]);
$due('gang', $A, $now, 0);
harrow_gangs($now);
check($kitty($A) === $rent && $rent > 30 * resident_gang_rent(8, 45), 'he leaves what it takes for a gang to ask nobody for dues, which come out of the pockets players are paid from', [$rent, $kitty($A)]);
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = 9000000 WHERE `gang` = ?', [$A]);
$due('gang', $A, $now);
harrow_gangs($now);
check($kitty($A) === 9000000 && (int)$payer('gang', $A)['seen'] === 9000000, 'the first time its money is only counted');
$due('gang', $A, $now, 9500000);
harrow_gangs($now);
check($kitty($A) === 9000000, 'and one that has less than yesterday is asked for nothing');
$db->run("INSERT INTO `v4_harrow_payers` (`kind`, `id`, `next`, `at`) VALUES ('gang', 99999, ?, ?)", [$now - 5, $now - 86400]);
harrow_gangs($now);
check($payer('gang', 99999) === null, 'one that is no more goes off the list');
$same('after the gangs');

echo "\n# the cut\n";
$rate(10);
$logged = $one("SELECT COUNT(*) FROM `v4_harrow_log` WHERE `kind` = 'rate'");
check(is_string(harrow_set_rate(31, 1)) && is_string(harrow_set_rate(-1, 1)) && is_string(harrow_set_rate(10, 1)) && is_string(harrow_set_rate(16, 1)) && harrow()['rate'] === 10, 'no more than thirty, no less than nothing, no more than five up at once');
check(harrow_set_rate(15, 1) === null && harrow_rate() === 15 && harrow()['rate_was'] === 10, 'five up will do');
check(is_string(harrow_set_rate(16, 1)) && harrow_rate() === 15, 'and then no more for twelve hours');
check(harrow_set_rate(4, 1) === null && harrow_set_rate(3, 1) === null && harrow_rate() === 3, 'down as far and as often as he likes');
check(is_string(harrow_set_rate(4, 1)), 'which does not open the way back up');
$db->exec('UPDATE `v4_harrow` SET `rate_at` = ? WHERE `id` = 1', [time() - MCC_HARROW_REST - 1]);
check(harrow_set_rate(8, 1) === null, 'twelve hours later up again');
$db->exec('UPDATE `v4_harrow` SET `rate` = 20, `rate_at` = 0, `cap` = 12, `cap_until` = ? WHERE `id` = 1', [time() + 86400]);
harrow(true);
check(harrow_rate() === 12 && harrow_rate(time() + 90000) === 20 && is_string(harrow_set_rate(21, 1)), 'while he has given his word it is what he gave his word for');
check($one("SELECT COUNT(*) FROM `v4_harrow_log` WHERE `kind` = 'rate'") === $logged + 4, 'and each of them is a line in his book, once');

echo "\n# two at the same moment\n";
/** Two processes that both wait for a row we hold, and are let go together. */
$both = function (string $hold, array $args) use ($db): array {
    $h = $pipes = [];
    $here = $db->value('SELECT DATABASE()');                 // other sets may be at it on the same server
    $db->transaction(function () use ($db, $hold, $args, $here, &$h, &$pipes): void {
        $db->all($hold);
        foreach ([0, 1] as $i) {
            $h[$i] = proc_open([PHP_BINARY, __FILE__, ...array_map('strval', $args)], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes[$i]);
        }
        for ($i = 0; $i < 200; $i++) {                       // until both are at the lock, or as good as
            usleep(50000);
            $wait = count(array_filter($db->all('SHOW FULL PROCESSLIST'), fn (array $p): bool => $p['db'] === $here && $p['Command'] !== 'Sleep' && str_contains((string)$p['Info'], 'FOR UPDATE')));
            if ($wait >= 2) {
                break;
            }
        }
        $db->at_lock = $wait;
    });
    $said = [];
    foreach ($h as $i => $p) {
        $said[] = trim((string)stream_get_contents($pipes[$i][1]));
        proc_close($p);
    }
    harrow(true);
    return [$said, $db->at_lock];
};
$rate(10);
[$said, $wait] = $both('SELECT * FROM `v4_harrow` WHERE `id` = 1 FOR UPDATE', ['rate', 15]);
check($wait === 2 && count(array_filter($said, fn (string $s): bool => $s === 'null')) === 1 && harrow_rate() === 15, 'two clicks on the cut are one', [$wait, $said]);
$rate(10);
$db->exec('DELETE FROM `v4_harrow_payers`');
$put($y, 80000000);
$due('man', $y, $now);
$v = $vault();
[$said, $wait] = $both("SELECT * FROM `v4_resident_means` WHERE `userid` = {$y} FOR UPDATE", ['men', $now]);
check($wait === 2 && $said === ['1', '1'] && $saved($y) === 80000000 - $bill && $vault() - $v === $bill, 'two rounds that meet at one door ask once', [$wait, $said, 80000000 - $saved($y), $bill]);
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = 5000000 WHERE `gang` = ?', [$A]);
$due('gang', $A, $now, 4000000);
$v = $vault();
[$said, $wait] = $both("SELECT * FROM `gangs` WHERE `gangID` = {$A} FOR UPDATE", ['gang', $A, $now]);
check($wait === 2 && $kitty($A) === 4900000 && $vault() - $v === 100000, 'and at a gang\'s', [$wait, $said, $kitty($A)]);

echo "\n# loyalty and heat\n";
$db->exec('DELETE FROM `v4_harrow_payers`');
$rate(30);
$heats = [];
$t = $now;
$db->exec('UPDATE `v4_harrow` SET `heat_at` = ? WHERE `id` = 1', [$t]);
for ($h = 0; $h < 72; $h++) {
    harrow_heat_step($t += 3600);
    $heats[] = harrow()['heat'];
}
$up = $heats;
sort($up);
check($up === $heats && $heats[0] === 126 && $heats[23] > 600 && $heats[71] > 950 && harrow_mood() === 'strike', 'at thirty percent it gets hot, by and by', $heats);
harrow_heat_step($t + 3599);
check(harrow()['heat'] === $heats[71], 'no faster than the hours go by');
$rate(10, 1000);
harrow_heat_step($t + 60 * 86400);
check(harrow()['heat'] === 1000 - 115 - 101, 'sixty days that nobody saw are two hours', harrow()['heat']);
$t += 60 * 86400;
for ($h = 0; $h < 48; $h++) {
    harrow_heat_step($t += 3600);
}
check(harrow()['heat'] === 80 && harrow_mood() === 'quiet', 'and in two days at ten percent it is quiet again', harrow()['heat']);
$db->exec('UPDATE `v4_harrow` SET `heat_at` = ? WHERE `id` = 1', [$now]);
$loyal = function (int $days) use ($db, $payer, $y, &$t): array {
    $out = [];
    for ($d = 0; $d < $days; $d++) {
        $db->exec("UPDATE `v4_harrow_payers` SET `next` = ?, `at` = ? WHERE `kind` = 'man'", [$t, $t - 86400]);
        harrow_men($t);
        $t += 86400;
        $out[] = (int)$payer('man', $y)['loyal'];
    }
    return $out;
};
$t = $now;
$put($y, 80000000);
$due('man', $y, $t);
$calm = harrow_leans($y, 'kind', 0, 0, 10);
$rate(10);
$l = $loyal(20);
check($calm > 40 && end($l) === $calm, 'at ten percent somebody kind settles where they belong', [$calm, $l]);
$rate(30);
$l = $loyal(20);
$low = harrow_leans($y, 'kind', 0, 0, 30);
$has = $saved($y);
$loyal(1);
check($low === max(0, $calm - 52) && end($l) === $low && $payer('man', $y)['state'] === ($low < 15 ? 'refuses' : 'hides') && ($low >= 15 || $saved($y) === $has), 'at thirty they hide it or refuse', [$low, $l, $payer('man', $y)]);
$owes = (int)$payer('man', $y)['due'];
check($owes > 0 && $owes <= MCC_HARROW_OWED * harrow_man_bill($y, 45, $has, 30), 'what they are behind with is never more than a week of it', $owes);
$rate(10);
$l = $loyal(20);
check(end($l) === $calm && $payer('man', $y)['state'] !== 'refuses' && $saved($y) < $has, 'and when he comes down they come back, and pay', [$l, $payer('man', $y)['state']]);
harrow_favour('man', $y, 40);
check((int)$payer('man', $y)['favour'] === 40 && (int)$payer('man', $y)['loyal'] === min(100, $calm + 20), 'a favour is remembered');
harrow_favour('man', $y, 40);
harrow_favour('man', 999999, 40);
check((int)$payer('man', $y)['favour'] === 60 && $payer('man', 999999) === null, 'up to a point, and not by whoever is not on his list');
$loyal(40);
check((int)$payer('man', $y)['favour'] === 0 && (int)$payer('man', $y)['loyal'] === $calm, 'and forgotten', $payer('man', $y));

echo "\n# days of it, at thirty percent\n";
$db->exec('DELETE FROM `v4_harrow_payers`');
$db->exec('DELETE FROM `v4_resident_means`');
$rate(30);
$floor = [];
foreach (array_slice($ids, 0, 100) as $i => $id) {
    $floor[$id] = harrow_floor($id, 45);
    $put($id, $i % 10 === 0 ? intdiv($floor[$id], 2) : $floor[$id] + 50000 + $i * $i * 40000);
}
$poor = $db->all('SELECT `userid`, `saved` FROM `v4_resident_means` ORDER BY `userid`');
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = 5000000');
$tables = fn (): array => array_column($db->all('CHECKSUM TABLE `' . implode('`, `', array_merge(...array_map('array_values', $db->all('SHOW TABLES')))) . '`'), 'Checksum', 'Table');
$before = $players();
$was = $tables();
$sum = fn (): int => $one('SELECT SUM(`saved`) FROM `v4_resident_means`') + $one('SELECT SUM(`kitty`) FROM `v4_resident_gangs`');
$b = harrow(true);
[$had, $grown, $marks, $t] = [$sum(), 0, [], $now];
$rounds = 0;
for ($d = 0; $d < 12; $d++) {
    harrow_find($marks, $t);
    for ($h = 0; $h < 24; $h++, $t += 3600) {
        harrow_heat_step($t);
        for ($i = 0; $i < 30 && harrow_men($t) + harrow_gangs($t) > 0; $i++) {
            $rounds++;
        }
    }
    $db->exec('UPDATE `v4_resident_gangs` SET `kitty` = `kitty` + 300000');
    $grown += 600000;
}
$h = harrow(true);
$owners = array_flip(array_map(fn (int $firm): int => (int)firm_get($firm)['owner'], [$posted, $owed, $asked, $second]));
$low = $lost = [];
foreach ($poor as $p) {
    [$id, $has] = [(int)$p['userid'], (int)$p['saved']];
    $is = $saved($id);
    if ($is < min($has, $floor[$id])) {
        $low[] = [$id, $has, $is, $floor[$id]];
    }
    if (isset($owners[$id]) && $is !== $has) {
        $lost[] = $id;
    }
}
check($low === [] && $h['taken'] - $b['taken'] > 10000000, 'nobody is taken under what a life like theirs needs, and whoever has less than that pays nothing', array_slice($low, 0, 4));
check($lost === [], 'an owner with a player in the company never paid');
check($had + $grown - $sum() === $h['vault'] - $b['vault'] && $h['taken'] - $b['taken'] === $h['vault'] - $b['vault'], 'what is gone from them is in the vault, to the dollar', [$had + $grown - $sum(), $h['vault'] - $b['vault']]);
check($one('SELECT SUM(`money`) FROM `v4_harrow_takes`') === $h['taken'] && $one('SELECT SUM(`paid`) FROM `v4_harrow_payers`') === $h['taken'] - $b['taken'], 'the lines of the days add up to what came in', [$one('SELECT SUM(`money`) FROM `v4_harrow_takes`'), $h['taken']]);
check($kitty($F) === 5000000 + 12 * 300000, 'the gang with a player in it has every dollar of its own', $kitty($F));
$is = $tables();
$changed = array_values(array_map(fn (string $t): string => substr($t, strpos($t, '.') + 1), array_keys(array_filter($is, fn (mixed $c, string $t): bool => $c !== $was[$t], ARRAY_FILTER_USE_BOTH))));
sort($changed);
check($changed === ['v4_harrow', 'v4_harrow_payers', 'v4_harrow_takes', 'v4_resident_gangs', 'v4_resident_means'], 'of all the tables in the game five have changed, and none of them is a player\'s', $changed);
check($db->all('SELECT `kind`, `id` FROM `v4_harrow_payers` WHERE `kind` = \'man\' AND `id` IN ' . $them) === [], 'and no player is on his list');
// and the whole step with everything that hangs on it, while the residents earn and their owners draw
$marks = [];
$kinds = [];
for ($q = 0; $q < 6 * 24; $q++, $t += 3600) {
    for ($i = 0; $i < 8 && ($did = harrow_step($marks, $t)) !== ''; $i++) {
        $kinds[$did] = ($kinds[$did] ?? 0) + 1;
    }
    if ($q % 6 === 0) {
        $db->transaction(function () use ($db, $ids, $q): void {
            $db->exec('UPDATE `users` SET `money` = 200000 WHERE `userid` = ?', [$ids[60 + $q % 40]]);
            resident_earns($ids[60 + $q % 40], 45, 9000, 'wages');
        });
    }
}
foreach ([$free, $posted, $owed, $asked, $other, $second] as $firm) {
    $db->exec('UPDATE `v4_firms` SET `till` = 9000000 WHERE `id` = ?', [$firm]);
    $db->transaction(function () use ($firm): void {
        $f = firm_get($firm, true);
        $p = ['saved' => 0];
        resident_firm_tend($f, $p);
        firm_save($f);
    });
}
$h = harrow(true);
check(($kinds['hour'] ?? 0) >= 140 && ($kinds['men'] ?? 0) > 5 && ($kinds['gangs'] ?? 0) > 3 && ($kinds['found'] ?? 0) > 3, 'the step sees to the hour, to whoever is new, to people and to gangs', $kinds);
check($h['vault'] === $h['taken'] - $h['spent'] - $h['lost'] && $h['taken'] === $one('SELECT SUM(`money`) FROM `v4_harrow_takes`'), 'and his books add up', $h);
$same('after eighteen days at thirty percent');

echo "\n# whoever goes away\n";
$gone = $ids[90];
$db->exec('DELETE FROM `v4_harrow_payers` WHERE `id` = ?', [$gone]);
$due('man', $gone, $now);
resident_depart($gone);
check($one('SELECT `state` FROM `v4_residents` WHERE `userid` = ?', [$gone]) === 0 && $payer('man', $gone) === null, 'is off his list');
$marks = [];
harrow_find($marks, $now);
check($payer('man', $gone) === null, 'and does not come back on it for having left money behind');
$due('man', $gone, $now);
$has = $saved($gone);
harrow_men($now);
check($payer('man', $gone) === null && $saved($gone) === $has, 'a line that was left over is dropped, and nothing taken');
$due('man', 2, $now);
$put(2, 90000000);
harrow_men($now);
check($payer('man', 2) === null && $saved(2) === 90000000, 'and so is one that has a player\'s number on it, however it came there');
$db->exec('DELETE FROM `v4_resident_means` WHERE `userid` = 2');

echo "\n# ten thousand of them\n";
$db->exec('DELETE FROM `v4_harrow_payers`');
$digits = '(SELECT 0 AS `n` UNION SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9)';
$from = "(SELECT 5000000 + `a`.`n` + 10 * `b`.`n` + 100 * `c`.`n` + 1000 * `d`.`n` AS `id` FROM {$digits} AS `a`, {$digits} AS `b`, {$digits} AS `c`, {$digits} AS `d`) AS `k`";
$copy = function (string $table, string $key, int $like, array $own = []) use ($db, $from): void {
    $cols = array_column(array_filter($db->all("SHOW COLUMNS FROM `{$table}`"), fn (array $c): bool => !str_contains((string)$c['Extra'], 'GENERATED')), 'Field');
    $db->exec("INSERT INTO `{$table}` (`" . implode('`, `', $cols) . '`) SELECT ' . implode(', ', array_map(fn (string $c): string => $c === $key ? '`k`.`id`' : ($own[$c] ?? "`t`.`{$c}`"), $cols)) . " FROM `{$table}` AS `t`, {$from} WHERE `t`.`{$key}` = {$like}");
};
$x = $ids[76];
$put($x, 30000000);
$copy('users', 'userid', $x, ['username' => "CONCAT('Crowd ', `k`.`id`)", 'login_name' => "CONCAT('crowd', `k`.`id`)", 'gang' => '0']);
$copy('v4_residents', 'userid', $x);
$copy('v4_resident_means', 'userid', $x);
$db->exec("INSERT INTO `v4_harrow_payers` (`kind`, `id`, `city`, `loyal`, `at`, `next`) SELECT 'man', `k`.`id`, 1, 90, ?, ? - `k`.`id` % 5000 FROM {$from}", [$now - 86400, $now]);
$db->all('ANALYZE TABLE `users`, `v4_residents`, `v4_resident_means`, `v4_harrow_payers`');
$rate(10);
$db->exec('UPDATE `v4_harrow` SET `heat_at` = ? WHERE `id` = 1', [$now]);
$marks = ['harrow_found' => $now, 'harrow_turn' => 1];
$read = fn (): array => array_map('intval', array_column($db->all("SHOW SESSION STATUS WHERE `Variable_name` IN ('Handler_read_rnd_next', 'Handler_read_next', 'Handler_read_key', 'Handler_read_first')"), 'Value', 'Variable_name'));
$paid = $one('SELECT `taken` FROM `v4_harrow`');
$a = $read();
$db->seen = [];
$did = harrow_step($marks, $now);
[$seen, $db->seen] = [$db->seen, null];
$b = $read();
$saw = $one('SELECT COUNT(*) FROM `v4_harrow_payers` WHERE `at` = ?', [$now]);
$left = $one('SELECT COUNT(*) FROM `v4_harrow_payers` WHERE `next` <= ?', [$now]);
check($did === 'men' && $saw === MCC_HARROW_BATCH && $left === 10000 - MCC_HARROW_BATCH && $one('SELECT `taken` FROM `v4_harrow`') > $paid, 'with ten thousand due a step sees forty, and asks them', [$did, $saw, $left]);
$rows = [];
foreach (array_keys($b) as $k) {
    $rows[$k] = $b[$k] - $a[$k];
}
check($rows['Handler_read_rnd_next'] < 1000 && $rows['Handler_read_next'] < 2000 && $rows['Handler_read_key'] < 3000, 'and goes to them directly, past nobody else', $rows);
check(count($seen) < 40, 'in few words', count($seen));
$bad = [];
foreach ($seen as $sql => $params) {
    if (!preg_match('/^\s*(SELECT|UPDATE|DELETE)/', $sql)) {
        continue;
    }
    foreach ($db->all('EXPLAIN ' . $sql, $params) as $e) {
        if (preg_match('/^(v4_harrow_payers|users|v4_residents|v4_resident_means|r|u|p)$/', (string)($e['table'] ?? '')) && (in_array($e['type'], ['ALL', 'index'], true) && (int)$e['rows'] > 100 || $e['key'] === null && $e['type'] !== null)) {
            $bad[] = [substr($sql, 0, 160), $e];
        }
    }
}
check($bad === [], 'every one of its questions has an index for it', $bad);
$db->exec("UPDATE `v4_harrow_payers` SET `kind` = 'gang'");
$a = $read();
$n = harrow_gangs($now);
$b = $read();
check($n === MCC_HARROW_GANGS && $b['Handler_read_rnd_next'] - $a['Handler_read_rnd_next'] < 300, 'nor does it look at more than six gangs', [$n, $b['Handler_read_rnd_next'] - $a['Handler_read_rnd_next']]);
$db->exec('DELETE FROM `v4_harrow_payers`');
$marks = [];
$a = $read();
$new = harrow_find($marks, $now);
$b = $read();
check($new <= 400 && ($marks['harrow_from'] ?? 0) > 0 && $b['Handler_read_rnd_next'] - $a['Handler_read_rnd_next'] < 1000 && $b['Handler_read_next'] - $a['Handler_read_next'] < 2000, 'and those who are new are written down four hundred at a time', [$new, $marks, $b['Handler_read_next'] - $a['Handler_read_next']]);
for ($i = 0; $i < 60 && $marks['harrow_from'] > 0; $i++) {
    $new += harrow_find($marks, $now);
}
check($new === $one("SELECT COUNT(*) FROM `v4_resident_means` AS `m` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `m`.`userid` AND `r`.`state` = 1") + $one('SELECT COUNT(*) FROM `v4_resident_gangs`') && $new > 10000, 'until they all are', $new);
$same('and at the end of it');
check(trim((string)file_get_contents($errors)) === '', 'and nothing went wrong that nobody was told about', file_get_contents($errors));
unlink($errors);
echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
