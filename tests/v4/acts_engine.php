<?php
/**
 * LMCodes: what comes over a city that nobody in it did, below the pages: each of the nine from its first hour to its last, that its money adds up, that it goes by the clock and not by how often it
 * is looked at, what a player can do about it, and that no player ever pays for one. Every time is given to act_step(), so it does not matter when or how fast this runs.
 * tests/v4/acts.py runs this against a fresh game:  php tests/v4/acts_engine.php   (it changes the game it is run in: never a game that anybody wants to keep)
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
if (!str_starts_with((string)$_CONFIG['database'], 'mcct_') && getenv('MCC_ACTS_ANYWHERE') === false) {
    fwrite(STDERR, "This makes a mess of the game it is run in. Run it with tests/run.py --only acts, or set MCC_ACTS_ANYWHERE.\n");
    exit(2);
}
$db = new database();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
schema_upgrade();
$set = array_column($db->all('SELECT `conf_name`, `conf_value` FROM `settings`'), 'conf_value', 'conf_name');
$ir = $db->row('SELECT * FROM `users` WHERE `userid` = 1');
$userid = 1;
if (($argv[1] ?? '') === 'send') {                       // one of several hands on the same button
    echo json_encode(act_send($argv[2], ['city' => $argv[3], 'strength' => $argv[4]], 1));
    exit(0);
}
if (($argv[1] ?? '') === 'work') {
    echo json_encode(act_work((int)$argv[2], (int)$argv[3], $argv[4], 0, (int)$argv[5]));
    exit(0);
}
if (($argv[1] ?? '') === 'sign') {
    echo json_encode([act_player_don((int)$argv[2], (int)$argv[3], 'open', 10)]);
    exit(0);
}
$failed = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $failed;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : "\n      " . substr((string)json_encode($detail, JSON_PARTIAL_OUTPUT_ON_ERROR), 0, 900)) . "\n";
    $failed += $ok ? 0 : 1;
}
$one = fn (string $sql, array $p = []): int => (int)$db->value($sql, $p, 0);
$col = fn (string $sql, array $p = []): array => array_map(fn (array $r): mixed => reset($r), $db->all($sql, $p));
/** The step at one moment, until it has nothing more to do. */
$turn = function (int $now, int $most = 600): int {
    $m = ['acts_tidy' => PHP_INT_MAX];
    for ($i = 0; $i < $most && act_step($m, $now, 100000.0) > 0; $i++);
    return $i;
};
$forget = fn (): int => $db->exec('UPDATE `v4_act` SET `ended` = `id` WHERE `ended` > 0');       // as if they had all been long ago
$errors = tempnam(sys_get_temp_dir(), 'act');
ini_set('error_log', $errors);
/** The same thing done by several at the same moment, each in a process of its own. */
$together = function (array ...$each): array {
    $run = $pipes = $said = [];
    foreach ($each as $i => $args) {
        $run[$i] = proc_open([PHP_BINARY, __FILE__, ...array_map(strval(...), $args)], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes[$i]);
    }
    foreach ($run as $i => $h) {
        $said[] = json_decode((string)stream_get_contents($pipes[$i][1]), true);
        proc_close($h);
    }
    return $said;
};

echo "# a world to put them in\n";
$db->exec("UPDATE `settings` SET `conf_value` = '480' WHERE `conf_name` = 'resident_target'");
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
$set['resident_target'] = '480';
$set['resident_paused'] = '0';
foreach (['engine_weather' => 'clear:4000000000', 'engine_weather_cities' => implode(',', range(1, 14))] as $k => $v) {       // a fire burns as the weather lets it: here it is always fair
    $db->run('REPLACE INTO `settings` (`conf_name`, `conf_value`, `data_type`) VALUES (?, ?, ?)', [$k, $v, 'string']);
    $set[$k] = $v;
}
for ($i = 0; $i < 6 && $one('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1') < 480; $i++) {
    resident_move_in(480);
}
$ids = array_map('intval', $col('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'));
$db->exec('UPDATE `users` SET `level` = 45, `money` = 40000 + `userid` % 97, `jail` = 0, `hospital` = 0, `gang` = 0, `maxhp` = 1000, `hp` = 1000, `energy` = `maxenergy` WHERE `user_level` = 0');
$db->exec("UPDATE `v4_residents` SET `rival` = 0, `temper` = ELT(1 + `userid` % 7, 'kind', 'proud', 'patient', 'nervy', 'hot', 'cold', 'sly')");
$live = [1 => array_slice($ids, 0, 280), 2 => array_slice($ids, 280, 80), 3 => array_slice($ids, 360, 60), 4 => array_slice($ids, 420)];
/** Everybody back to where they lived, out of bed and out of a cell. */
$home = function () use ($db, $live): void {
    $db->exec('UPDATE `users` SET `hospital` = 0, `jail` = 0, `energy` = `maxenergy`, `hp` = `maxhp` WHERE `user_level` = 0');
    foreach ($live as $city => $of) {
        $in = implode(', ', $of);
        $db->exec("UPDATE `v4_residents` SET `home` = {$city} WHERE `userid` IN ({$in})");
        $db->exec("UPDATE `users` SET `location` = {$city} WHERE `userid` IN ({$in})");
    }
};
$home();
firm_world();
$firm = function (int $owner, string $kind, string $name, int $city, bool $npc = true) use ($db): int {
    $db->exec('UPDATE `users` SET `money` = 20000000 WHERE `userid` = ?', [$owner]);
    $f = firm_open($owner, $kind, $name);
    is_array($f) || exit("no company: {$f}\n");
    $db->exec("UPDATE `v4_firms` SET `npc` = ?, `city` = ?, `till` = 4000000, `cond` = 1000, `opened` = ?, `name` = CONCAT(`name`, ?) WHERE `id` = ?", [$npc ? 1 : 0, $city, time() - 20 * 86400, $npc ? ' (resident)' : '', $f['id']]);
    $db->exec('UPDATE `users` SET `money` = 40000 WHERE `userid` = ?', [$owner]);
    return (int)$f['id'];
};
$shops = [];
foreach (['garage', 'laundry', 'press', 'stand', 'cart', 'brewery', 'club', 'trucks', 'studio', 'ships', 'garage', 'laundry', 'press', 'stand', 'cart'] as $i => $kind) {
    $shops[] = $firm($ids[40 + $i], $kind, ['Finch', 'Wren', 'Robin', 'Owl', 'Rook', 'Swift', 'Heron', 'Plover', 'Siskin', 'Dipper', 'Linnet', 'Martin', 'Pipit', 'Teal', 'Coot'][$i] . ' ' . ucfirst($kind), 1);
}
$firm($ids[290], 'trucks', 'Curlew Trucks', 2);
$post = fn (string $kind): string => (string)array_key_first(MCC_FIRMS[$kind]['posts']);
// players: 1 has a post in a company of residents and is in a gang of theirs, 2 has a company, a lodger, a block and a resident on the books, 3 has a gang, 4 is Don of the third city
[$atPost, $owes, $asked] = [$shops[0], $shops[1], $shops[2]];
$spared = [$atPost, $owes, $asked];
$db->exec('UPDATE `users` SET `level` = 40, `money` = 9000000, `location` = 1, `energy` = `maxenergy`, `jail` = 0, `hospital` = 0, `gang` = 0 WHERE `userid` IN (1, 2, 3, 4)');
$db->insert('v4_firm_staff', ['firm' => $atPost, 'userid' => 1, 'post' => $post('garage'), 'wage' => 500, 'since' => time() - 90000]);
$db->insert('v4_firm_owed', ['firm' => $owes, 'userid' => 1, 'amount' => 750]);
$db->insert('v4_firm_asks', ['firm' => $asked, 'userid' => 2, 'post' => $post('press'), 'wage' => 500, 'side' => 'asks', 'at' => time()]);
$mine = $firm(2, 'garage', 'Honest Motors', 1, false);
$db->exec('UPDATE `users` SET `money` = 9000000 WHERE `userid` = 2');
$db->insert('v4_firm_staff', ['firm' => $mine, 'userid' => $ids[60], 'post' => $post('garage'), 'wage' => 500, 'since' => time() - 90000]);
$db->insert('v4_firm_staff', ['firm' => $atPost, 'userid' => $ids[62], 'post' => $post('garage'), 'wage' => 500, 'since' => time() - 90000]);
$db->insert('v4_lodgings', ['deed' => 900001, 'owner' => 2, 'since' => time() - 90000, 'resident' => $ids[61], 'habit' => '', 'rent' => 100, 'began' => time() - 90000, 'paid' => time(), 'ends' => time() + 9 * 86400]);
$db->run("INSERT INTO `v4_blocks` (`id`, `city`, `userid`, `since`, `racket`, `till`, `good`, `memory`) VALUES (101, 1, 2, 1, 'numbers', 5000, 9000, '') ON DUPLICATE KEY UPDATE `userid` = 2, `till` = 5000, `good` = 9000");
$gang = function (string $n, int $boss, array $who) use ($db): int {
    $g = $db->insert('gangs', ['gangNAME' => $n, 'gangPREF' => $n[0], 'gangDESC' => '', 'gangRESPECT' => 200, 'gangPRESIDENT' => $boss, 'gangVICEPRES' => $boss, 'gangCAPACITY' => 20, 'gangAMENT' => '', 'gangMONEY' => 60000]);
    $db->insert('v4_gang', ['gang' => $g, 'week' => turf_week()]);
    $db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` IN (' . implode(', ', $who) . ')', [$g]);
    return $g;
};
$fir = $gang('The Fir Boys (residents)', $ids[20], array_slice($ids, 20, 8));
$db->insert('v4_resident_gangs', ['gang' => $fir, 'charter' => 'test1', 'city' => 1, 'made' => time() - 30 * 86400, 'feud' => time() + 9 * 86400, 'size' => 6, 'members' => 8, 'near' => 45, 'due' => time() + 9 * 86400]);
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 1', [$fir]);
$ours = $gang('The Real Ones', 3, [3]);
$beside = [...array_slice($ids, 20, 8), $ids[60], $ids[61], $ids[62]];          // residents a player is counting on: a gang, a payroll, a lodger, and somebody at the next bench
$don = function (int $city, int $who, string $party = '', string $policy = 'steady') use ($db): void {
    $db->run("INSERT INTO `v4_hall_terms` (`city`, `week`, `userid`, `promise`, `policy`, `soul`, `party`, `score`, `outof`) VALUES (?, ?, ?, ?, ?, '', ?, 50, 100) ON DUPLICATE KEY UPDATE `userid` = VALUES(`userid`), `policy` = VALUES(`policy`), `promise` = VALUES(`promise`), `party` = VALUES(`party`), `ousted` = 0, `soul` = ''",
        [$city, turf_week(), $who, $policy, $policy, $party]);
    hall_state(true);
};
[$head, $next] = [$ids[100], $ids[300]];
$db->exec("UPDATE `v4_residents` SET `temper` = 'kind' WHERE `userid` IN (?, ?)", [$head, $next]);
$don(1, $head, 'lamp');
$don(2, $next, 'lamp', 'amnesty');
$don(3, 4);
$purse = function () use ($db): void {                    // what the Halls have before each of them
    $db->exec('INSERT INTO `v4_hall_fund` (`city`, `balance`) SELECT `cityid`, 120000 FROM `cities` ON DUPLICATE KEY UPDATE `balance` = 120000');
    hall_state(true);
};
$purse();
$players = fn (): array => [
    'users' => $db->all('SELECT * FROM `users` WHERE `user_level` <> 0 ORDER BY `userid`'), 'bags' => $db->all('SELECT * FROM `inventory` WHERE `inv_userid` IN (SELECT `userid` FROM `users` WHERE `user_level` <> 0) ORDER BY `inv_id`'),
    'firm' => $db->all('SELECT * FROM `v4_firms` WHERE `npc` = 0 ORDER BY `id`'), 'posts' => $db->all('SELECT * FROM `v4_firm_staff` WHERE `firm` IN (?, ?) ORDER BY `firm`, `userid`', [$mine, $atPost]), 'owed' => $db->all('SELECT * FROM `v4_firm_owed`'),
    'gangs' => $db->all('SELECT * FROM `gangs` WHERE `gangID` IN (?, ?) ORDER BY `gangID`', [$ours, $fir]), 'crew' => $col('SELECT `userid` FROM `users` WHERE `gang` = ? ORDER BY `userid`', [$fir]),
    'don' => $db->row('SELECT `userid`, `policy`, `promise`, `ousted`, `closed`, `score` FROM `v4_hall_terms` WHERE `city` = 3 AND `week` = ?', [turf_week()]), 'lodger' => $db->all('SELECT * FROM `v4_lodgings`'), 'block' => $db->all('SELECT * FROM `v4_blocks` WHERE `userid` = 2'),
    'word' => $db->all('SELECT * FROM `v4_king_patrons` ORDER BY `userid`'), 'clout' => $db->all('SELECT * FROM `v4_resident_sway` WHERE `userid` < 5'), 'ledger' => $one('SELECT COUNT(*) FROM `v3_ledger` WHERE `userid` IN (SELECT `userid` FROM `users` WHERE `user_level` <> 0)'),
];
$unlike = fn (array $a, array $b): array => array_keys(array_filter($b, fn (mixed $v, string $k): bool => $v !== $a[$k], ARRAY_FILTER_USE_BOTH));
/** Every dollar anybody has: pockets, banks, tills, vaults, Halls and the relief. */
$dollars = fn (): int => $one('SELECT SUM(`money` + GREATEST(`bankmoney`, 0) + GREATEST(`cybermoney`, 0)) FROM `users`') + $one('SELECT SUM(`till`) FROM `v4_firms`') + $one('SELECT SUM(`balance`) FROM `v4_hall_fund`') + $one('SELECT SUM(`gangMONEY`) FROM `gangs`') + $one('SELECT SUM(`fund`) FROM `v4_act`');
/** ...and the only thing in all of this that money is gone for: what a company pays to be mended (firm_mend(), or half of it a grant). */
$mended = fn (): int => $one('SELECT SUM(`upkeep`) FROM `v4_firm_books`');
$book = fn (int $id): int => $one('SELECT SUM(`amount`) FROM `v4_act_money` WHERE `act` = ?', [$id]);
check(count($ids) === 480 && count(act_town_firms(1)) === 12 && !array_intersect_key(act_town_firms(1), array_flip($spared)), 'residents, companies and players, and three companies that may not be touched', [count($ids), count(act_town_firms(1))]);
$cells = act_cells(1);
check(count($cells) === 10 && act_cell_firm(1, 77) === act_cell_firm(1, 77) && isset($cells[act_cell_firm(1, 77)], $cells[act_cell_folk(1, $ids[5])]), 'a city has ten blocks, and everything in it is in one of them');

echo "\n# asking for what cannot be\n";
$before = $players();
$why = fn (string $kind, array $a, bool $sky = false): string => (string)act_bar($kind, $a, false, $sky);
check(array_filter(['x' => $why('flood', ['city' => 1, 'strength' => 1]), 'city' => $why('fire', ['city' => 999, 'strength' => 1]), 'words' => $why('fire', ['city' => '1 OR 1=1', 'strength' => 1]), 'list' => $why('fire', ['city' => [1], 'strength' => 1]), 'much' => $why('fire', ['city' => 1, 'strength' => 9]), 'none' => $why('fire', ['city' => 1])], fn (string $w): bool => $w === '') === [],
    'a kind, a city or a strength that is not there is refused');
check(str_contains($why('fire', ['city' => 14, 'strength' => 1]), 'Hardly anybody'), 'and so is a city that nobody lives in');
$db->exec("UPDATE `settings` SET `conf_value` = '1' WHERE `conf_name` = 'resident_paused'");
$set['resident_paused'] = '1';
check(str_contains((string)(act_send('fire', ['city' => 1, 'strength' => 1], 1)['why'] ?? ''), 'standing still'), 'and nothing is sent while the residents stand still');
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
$set['resident_paused'] = '0';
foreach (array_keys(MCC_ACTS) as $kind) {
    foreach ([1, 2, 3] as $n) {
        $plan = act_plan($kind, ['city' => 1, 'strength' => $n]);
        if ($plan['why'] !== null || count($plan['lines']) < 3 || !str_contains($plan['title'], 'Harrow Cross')) {
            check(false, "the second look says what {$kind} would come to", $plan);
        }
    }
}
check($one('SELECT COUNT(*) FROM `v4_act`') === 0 && $one('SELECT COUNT(*) FROM `stafflog`') === 0 && $unlike($before, $players()) === [], 'the second look says what each of them would come to, and none of this has done anything');

echo "\n# several hands on one button\n";
$said = $together(['send', 'quake', 1, 1], ['send', 'quake', 1, 1], ['send', 'quake', 1, 1]);
check(count(array_filter($said, fn (?array $r): bool => !empty($r['ok']))) === 1 && $one('SELECT COUNT(*) FROM `v4_act`') === 1, 'three clicks at once are one earthquake', $said);
check($one("SELECT COUNT(*) FROM `stafflog` WHERE `action` LIKE 'Sent an act of God:%'") === 1, 'and one line in the staff log');
$set['engine_acts'] = (string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_acts'");
$first = array_values(acts_on(true))[0];
check((acts_known()[1]['id'] ?? 0) === $first['id'] && act_here(1)['id'] === $first['id'] && act_here(2) === null, 'every page knows of it, for nothing');
check(str_contains($why('fire', ['city' => 1, 'strength' => 1]), 'hands full') && !string_pull('flood', ['city' => 1], 1)['ok'], 'a city has one thing at a time, and no flood on top of it');
$ok = act_send('gold', ['city' => 2, 'strength' => 1], 1)['ok'] && act_send('comet', ['city' => 3, 'strength' => 1], 1)['ok'];
check($ok && str_contains($why('good', ['city' => 4, 'strength' => 1]), 'three') || str_contains($why('good', ['city' => 4, 'strength' => 1]), '3 of these'), 'and there are three at the same time at most', $why('good', ['city' => 4, 'strength' => 1]));
$stops = array_map(act_stop(...), array_keys(acts_on(true)));
check($stops === [null, null, null] && act_stop($first['id']) !== null && acts_on(true) === [] && acts_known() === [], 'each is ended by a button, once', $stops);
check(str_contains($why('quake', ['city' => 1, 'strength' => 1]), 'only just') && $why('fire', ['city' => 1, 'strength' => 1]) === '', 'and the same one does not come back the next day');
$db->exec('UPDATE `v4_act` SET `ended` = ? WHERE `ended` > 0', [time() - 2 * 86400]);
check($why('quake', ['city' => 1, 'strength' => 1]) === '' && str_contains($why('quake', ['city' => 1, 'strength' => 1], true), 'only just'), 'two days later it can be sent again, but it would not come by itself');
foreach (['flood', 'sick'] as $kind) {
    $w = $db->insert('v4_strings', ['kind' => $kind, 'slot' => $kind, 'city' => 1, 'title' => 'x', 'began' => time(), 'next' => time() + 99999, 'ends' => time() + 99999, 'st' => '']);
    $no[$kind] = [$why('fire', ['city' => 1, 'strength' => 1]), $why('fire', ['city' => 2, 'strength' => 1])];
    $db->exec('DELETE FROM `v4_strings` WHERE `id` = ?', [$w]);
}
strings_on(true);
check($no['flood'][0] !== '' && $no['sick'][0] !== '' && $no['flood'][1] === '' && $no['sick'][1] === '', 'a city that is under water, or ill, is left alone', $no);
$home();
$purse();

/**
 * One of them from the first hour to the last, half an hour at a time. What was seen on the way: ['id', 'stages' => in the order they came, 'book' => how often the fund and its book did not agree,
 * 'lost' => dollars that went nowhere, 'most' => [short, blocks broken, people without a bed], 'firms' => companies that were damaged, 'act' => the row afterwards].
 */
$walk = function (string $kind, int $city, int $strength, ?callable $each = null) use ($db, $one, $col, $turn, $dollars, $mended, $book, $forget, $home, $purse): array {
    $forget();
    $home();
    $purse();
    $db->exec('UPDATE `v4_firms` SET `cond` = 1000, `till` = 4000000 WHERE `npc` = 1');
    [$had, $paid] = [$dollars(), $mended()];
    $r = act_send($kind, ['city' => $city, 'strength' => $strength], 1);
    if (!$r['ok']) {
        return ['why' => $r['why']];
    }
    $a = act_get($r['id']);
    $a['st']['seed'] = 1000 * $city + $strength;         // so that what is drawn for by number comes out the same each time
    act_keep($a);
    $out = ['id' => $a['id'], 'stages' => [], 'book' => 0, 'lost' => [], 'most' => [0, 0, 0], 'firms' => 0];
    for ($now = $a['began']; $now <= $a['ends'] + 1800; $now += 1800) {
        $each && $each($a['id'], $now);
        $turn($now);
        $x = act_get($a['id']);
        $x['ended'] === 0 && end($out['stages']) !== $x['stage'] && $out['stages'][] = $x['stage'];
        $out['book'] += $x['fund'] === $book($a['id']) && $x['fund'] >= 0 ? 0 : 1;
        $gone = $had - $dollars() - ($mended() - $paid);
        $gone === 0 || $out['lost'][] = [intdiv($now - $a['began'], 1800), $x['stage'], $gone];
        $n = $db->row('SELECT COALESCE(SUM(`harm` > 0), 0) AS `b` FROM `v4_act_blocks` WHERE `act` = ?', [$a['id']]);
        $out['most'] = array_map(max(...), $out['most'], [$x['short'], (int)$n['b'], $one('SELECT COUNT(*) FROM `v4_act_folk` WHERE `act` = ? AND `state` IN (1, 2)', [$a['id']])]);
    }
    $out['firms'] = $one("SELECT COUNT(DISTINCT `firm`) FROM `v4_firm_log` AS `l` INNER JOIN `v4_firms` AS `f` ON `f`.`id` = `l`.`firm` WHERE `f`.`cond` < 1000 AND `f`.`npc` = 1");
    $out['act'] = act_get($a['id']);
    return $out;
};

$db->exec('DELETE FROM `v4_act_money`');
$before = $players();
foreach (['fire' => 3, 'quake' => 3, 'storm' => 3, 'heat' => 3, 'cold' => 3, 'harvest' => 2, 'gold' => 2, 'comet' => 3, 'good' => 2] as $kind => $strength) {
    $k = MCC_ACTS[$kind];
    echo "\n# {$kind}\n";
    $log = $one('SELECT MAX(`id`) FROM `v4_power_log`');
    $notes = $one('SELECT COALESCE(MAX(`id`), 0) FROM `v4_firm_log`');
    $clout = $one('SELECT `clout` FROM `v4_resident_sway` WHERE `userid` = ?', [$head]);
    $spare = [];
    $w = $walk($kind, 1, $strength, function (int $id, int $now) use (&$spare, $db, $spared): void {
        foreach ($db->all('SELECT `id`, `cond`, `till` FROM `v4_firms` WHERE `id` IN (' . implode(', ', $spared) . ')') as $f) {
            ((int)$f['cond'] < 1000 || (int)$f['till'] < ($spare[$f['id']][0] ?? 4000000)) && $spare['bad'][] = $f;
            $spare[$f['id']] = [(int)$f['till']];
        }
    });
    if (isset($w['why'])) {
        check(false, 'it is sent', $w['why']);
        continue;
    }
    $a = $w['act'];
    check($w['stages'] === array_keys($k['stages']) && $a['ended'] > 0 && $a['how'] === 'over' && $one('SELECT COUNT(*) FROM `v4_act` WHERE `slot` IS NOT NULL') === 0 && acts_known() === [], 'it goes through every stage in its order, and is over by itself', [$w['stages'], $a['how']]);
    check($w['book'] === 0 && $a['fund'] === 0, 'the relief holds what its book says, at every look, and is empty at the end', [$w['book'], $a['fund']]);
    check($w['lost'] === [], 'no dollar has come from nowhere, and none has gone but to a mender', array_slice($w['lost'], 0, 5));
    $blocks = act_blocks($a['id']);
    check(count($blocks) === ($k['harm'] ? 10 : 0) && ($w['most'][1] > 0) === $k['harm'], $k['harm'] ? "blocks are broken, {$w['most'][1]} of ten at the worst" : 'nothing is broken', [$w['most'], count($blocks)]);
    if ($k['harm']) {
        $sum = [array_sum(array_column($blocks, 'harm')), array_sum(array_column($blocks, 'worst'))];
        check($sum[0] < $sum[1] / 2 && min(array_map(fn (array $b): int => min($b['harm'], 100 - $b['harm'], $b['worst'] - $b['harm'], $b['done']), $blocks)) >= 0 && max(array_column($blocks, 'fire')) !== 1, 'and most of it is put back by the end, with nothing still burning', $sum);
    }
    check($k['short'] === '' ? $w['most'][0] === 0 : $w['most'][0] >= 15, $k['short'] === '' ? 'nothing is short' : "{$k['short']} ran short ({$w['most'][0]} of a hundred at the worst)", $w['most']);
    check($one('SELECT COUNT(*) FROM `v4_act_folk` WHERE `act` = ? AND `state` NOT IN (4, 5)', [$a['id']]) === 0 && $one('SELECT COUNT(*) FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 AND `r`.`home` <> `u`.`location`') === 0,
        'everybody is home, or has stayed where they are and lives there', $db->all('SELECT `state`, COUNT(*) AS `n` FROM `v4_act_folk` WHERE `act` = ? GROUP BY `state`', [$a['id']]));
    check(empty($spare['bad']) && !$db->all('SELECT 1 FROM `v4_firm_log` WHERE `id` > ? AND `firm` = ?', [$notes, $mine]), 'the three companies with a player in them, and the one that is a player\'s, are none the worse', $spare['bad'] ?? '');
    $gone = $db->all('SELECT `r`.`userid`, `r`.`home`, `u`.`hospital`, `u`.`jail`, `u`.`location` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`userid` IN (' . implode(', ', $beside) . ') AND (`r`.`home` <> 1 OR `u`.`location` <> 1 OR `u`.`hospital` > 0 OR `u`.`jail` > 0)');
    check($gone === [] && $one('SELECT COUNT(*) FROM `v4_act_folk` WHERE `act` = ? AND `userid` IN (' . implode(', ', $beside) . ')', [$a['id']]) === 0, 'nobody a player is counting on was moved or hurt', $gone);
    check(($bad = $unlike($before, $players())) === [], 'no player has lost or gained a thing', $bad);
    check($a['don'] === $head && abs($a['verdict']) <= 10 && $one('SELECT `clout` FROM `v4_resident_sway` WHERE `userid` = ?', [$head]) - $clout === (int)round(1.5 * $a['verdict']) && ($a['st']['verdict']['why'] ?? []) !== [], "the Don is judged for it ({$a['verdict']}), with reasons, and it is in what they have to say", [$a['don'], $a['verdict'], $clout]);
    $lines = $col("SELECT `line` FROM `v4_power_log` WHERE `kind` = 'act' AND `id` > ?", [$log]);
    check(count($lines) >= 4 && !preg_grep('/[{}]/', $lines) && max(array_map(strlen(...), $lines)) < 200, 'the record has ' . count($lines) . ' lines of it, and all the names are in them', $lines);
    $towns = $db->all('SELECT * FROM `v4_act_towns` WHERE `act` = ?', [$a['id']]);
    if ($k['good'] && $k['short'] === '') {
        check($towns === [], 'no neighbour is asked for anything');
        continue;
    }
    check(count($towns) === 13 && !array_filter($towns, fn (array $t): bool => $t['answer'] === '') && array_column($towns, 'answer', 'city')[3] === 'take' && array_column($towns, 'gave', 'city')[3] + 0 === 0 && $one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = 3') === 120000,
        'every neighbour has answered, and nothing was taken from the Hall of the one whose Don is a player', array_column($towns, 'answer', 'city'));
    if (in_array($kind, ['fire', 'quake', 'storm'], true)) {
        check($w['firms'] > 0 && $w['most'][2] > 5 && $one('SELECT COUNT(*) FROM `v4_act_folk` WHERE `act` = ?', [$a['id']]) <= array_sum(act_town_most($strength, 280)), "{$w['firms']} companies were the worse for it, and {$w['most'][2]} people had no bed at one time", $w['most']);
        check($one("SELECT COUNT(*) FROM `v4_act_money` WHERE `act` = ? AND `way` = 'build'", [$a['id']]) > 0 && $one("SELECT COUNT(*) FROM `v4_act_money` WHERE `act` = ? AND `way` = 'hall' AND `amount` > 0", [$a['id']]) > 0, 'the Hall opened its fund, and hands were paid out of it');
    }
    if ($kind === 'quake') {
        check($one('SELECT COUNT(*) FROM `v4_act_folk` WHERE `act` = ? AND `to_city` > 0', [$a['id']]) > 0, 'some of them were put up in other cities');
    }
    if ($kind === 'gold') {
        check($one("SELECT COUNT(*) FROM `v4_act_folk` WHERE `act` = ? AND `from_city` <> 1", [$a['id']]) >= 10 && $one("SELECT SUM(`amount`) FROM `v4_act_money` WHERE `act` = ? AND `way` = 'claim'", [$a['id']]) > 0, 'people came for it from other cities, and paid for a claim');
        check(!preg_grep('/not come back/', $lines) && $one("SELECT COUNT(*) FROM `v4_act_folk` WHERE `act` = ? AND `from_city` <> 1 AND `state` = 4 AND `userid` IN (SELECT `userid` FROM `v4_residents` WHERE `home` = 1)", [$a['id']]) === 0, 'and those who went home are at home');
    }
}
$told = 0;
for ($i = 0; $i < 60 && act_paper_step(time()); $i++) {
    $told++;
}
$tales = $db->all("SELECT `head`, `body`, `line` FROM `v4_tales` WHERE `src` = 'e'");
check($told > 0 && count($tales) === $told && !array_filter($tales, fn (array $t): bool => preg_match('/[{}]/', implode(' ', $t)) === 1), "the paper has {$told} stories out of it, with the names in");

echo "\n# a city whose Don is a player\n";
$db->exec('UPDATE `users` SET `location` = 3 WHERE `userid` = 4');
$before = $players();
$signed = [];
$w = $walk('quake', 3, 2, function (int $id, int $now) use (&$signed, $one): void {
    if ($signed || $now < act_get($id)['began'] + 6 * 3600) {
        return;
    }
    $signed['had'] = $one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = 3');
    $signed['no'] = [act_player_don(1, 3, 'open', 25), act_player_don(4, 3, 'open', 100), act_player_don(4, 3, 'nonsense', 25), act_player_don(4, 1, 'open', 25)];
    $signed['yes'] = act_player_don(4, 3, 'blankets', 25);
    $signed['has'] = $one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = 3');
    $signed['twice'] = act_player_don(4, 3, 'open', 10);
});
check(($signed['had'] ?? 0) === 120000 && !in_array(null, $signed['no'], true), 'nothing leaves their Hall unasked, and nobody else can sign for it', $signed);
check($signed['yes'] === null && $signed['has'] === 90000 && $signed['twice'] !== null, 'they can open a quarter of it, once a day', $signed);
check($w['stages'] === array_keys(MCC_ACTS['quake']['stages']) && $w['act']['don'] === 0 && $w['act']['verdict'] === 0 && empty($w['act']['st']['verdict']) && $w['lost'] === [] && $w['book'] === 0, 'it runs its course, and nobody judges them for it', [$w['act']['don'], $w['lost']]);
check($unlike($before, $players()) === [] && $one("SELECT COUNT(*) FROM `v4_act_money` WHERE `act` = ? AND `way` = 'hall'", [$w['id']]) === 1, 'and they have lost nothing', $unlike($before, $players()));
$id = act_send('fire', ['city' => 3, 'strength' => 2], 1)['id'];
$db->exec('UPDATE `v4_hall_fund` SET `balance` = 100000 WHERE `city` = 3');
$said = $together(...array_fill(0, 5, ['sign', 4, 3]));
check(count(array_filter($said, fn (?array $r): bool => $r === [null])) === 1 && $one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = 3') === 90000, 'five signatures at the same moment are one', $said);
act_stop($id);
$db->exec('UPDATE `users` SET `location` = 1 WHERE `userid` = 4');
$forget();
$id = act_send('fire', ['city' => 3, 'strength' => 2], 1)['id'];
$a = act_get($id);
$a['st']['don'] = ['id' => 0, 'name' => '', 'player' => 0, 'times' => 0, 'at' => time() - 60, 'share' => 25] + $a['st']['don'];      // as if the caretaker had been about to open it when the player came in
$had = $one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = 3');
for ($i = 0; $i < 8; $i++) {
    act_relief_piece($a, time());
}
check($had > 0 && $one("SELECT COUNT(*) FROM `v4_act_money` WHERE `act` = ? AND `way` = 'hall'", [$id]) === 0 && $one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = 3') >= $had, 'and what the last one had in mind does not open the Hall of a player who has just come in');
act_stop($id);

echo "\n# a game that stood still\n";
$forget();
$home();
$purse();
$had = $dollars();
$paid = $mended();
$r = act_send('fire', ['city' => 1, 'strength' => 3], 1);
$a = act_get($r['id']);
$turn($a['began']);
$turn($a['began'] + 2 * 3600);
$half = act_get($r['id']);
$lines = $one('SELECT COUNT(*) FROM `v4_act_money` WHERE `act` = ?', [$r['id']]);
$turn($a['began'] + 8 * 3600);
$x = act_get($r['id']);
check($half['stage'] === 'burning' && $x['stage'] === 'burning' && min($x['st']['fire']['lit']) === 12 - MCC_FIRE_LATE && $one('SELECT COUNT(*) FROM `v4_act_money` WHERE `act` = ?', [$r['id']]) - $lines < 80, 'six hours that nobody looked at are not made up for all at once', [$x['stage'], $x['st']['tick'], $x['st']['fire'], $half['st']['fire']]);
$seen = [];
$m = ['acts_tidy' => PHP_INT_MAX];
for ($i = 0; $i < 900 && act_step($m, $a['began'] + 30 * 3600, 100000.0) > 0; $i++) {
    $seen[act_get($r['id'])['stage']] = 1;
}
check(act_get($r['id'])['stage'] === 'building' && !array_filter(act_blocks($r['id']), fn (array $b): bool => $b['fire'] === 1), 'it goes on where it ought to be by now, with the ashes on the way', array_keys($seen));
$log = $one('SELECT MAX(`id`) FROM `v4_power_log`');
$turn($a['ends'] + 40 * 86400);
check(act_get($r['id'])['how'] === 'over' && $dollars() + $mended() - $paid === $had && $one('SELECT COUNT(*) FROM `v4_act_folk` WHERE `act` = ? AND `state` NOT IN (4, 5)', [$r['id']]) === 0, 'and a month later it is over at the first look, with nobody left in a school hall');
check($turn($a['ends'] + 40 * 86400) === 0, 'and once');
$forget();
$r = act_send('storm', ['city' => 1, 'strength' => 2], 1);
$a = act_get($r['id']);
$turn($a['began'] + 20 * 3600);
check(!array_filter(act_blocks($r['id']), fn (array $b): bool => $b['worst'] === 0) && act_get($r['id'])['stage'] === 'after', 'a storm that was slept through has been everywhere all the same');

echo "\n# held, and stopped\n";
$other = new mysqli($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$other->begin_transaction();
$other->query('SELECT * FROM `v4_firms` WHERE `npc` = 1 FOR UPDATE')->fetch_all();
$at = $a['began'] + 26 * 3600;
resident_quietly(fn () => $turn($at));                  // as the residents' round does it: nobody is waited for
$then = act_get($r['id']);
$other->rollback();
$log = trim((string)file_get_contents($errors));
check($then['next'] > $at && $then['next'] <= $at + 90 && $then['fund'] === $book($r['id']) && $log === '', 'a row that somebody holds puts it off for a moment, and is no fault', [$then['next'] - $at, $log]);
$turn($at + 100);
check(act_get($r['id'])['next'] > $at + 100, 'and it goes on afterwards');
$n = $one('SELECT COUNT(*) FROM `v4_act_folk` WHERE `act` = ? AND `state` IN (1, 2, 3)', [$r['id']]);
$left = act_get($r['id'])['fund'];
$had = $one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = 1');
check($n > 0 && $left > 0 && act_stop($r['id']) === null && $one('SELECT COUNT(*) FROM `v4_act_folk` WHERE `act` = ? AND `state` IN (1, 2, 3)', [$r['id']]) === 0, "one that is ended early leaves nobody in between ({$n} were)");
$x = act_get($r['id']);
check($x['how'] === 'stopped' && $x['fund'] === 0 && $one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = 1') === $had + $left && $book($r['id']) === 0 && $x['don'] === 0, 'what was in the fund is in the Hall, and nobody is judged for the first half of something', [$x['how'], $x['fund'], $x['don']]);
check($one("SELECT COUNT(*) FROM `stafflog` WHERE `action` LIKE 'Ended an act of God:%'") === 6 && $turn($a['ends'] + 99) === 0, 'the staff log has it, and the step has nothing more to do');
check($one('SELECT COUNT(*) FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 AND `r`.`home` <> `u`.`location`') === 0, 'and everybody is where they live');

echo "\n# what a player can do\n";
$fresh = function (int $u = 2) use ($db): void {          // a day later, and well
    $db->exec('UPDATE `users` SET `energy` = `maxenergy`, `jail` = 0, `hospital` = 0, `location` = 1 WHERE `userid` = ?', [$u]);
    $db->exec('DELETE FROM `v4_act_hands` WHERE `userid` = ?', [$u]);
    $db->exec('DELETE FROM `v4_heat` WHERE `userid` = ?', [$u]);
};
$pocket = fn (int $u = 2): int => $one('SELECT `money` FROM `users` WHERE `userid` = ?', [$u]);
$place = function (int $id, string $stage, array $more = []) use ($db): void {
    foreach (['stage' => $stage] + $more as $k => $v) {
        $db->exec("UPDATE `v4_act` SET `{$k}` = ? WHERE `id` = ?", [$v, $id]);
    }
    acts_known_keep();
};
$fill = function (int $id, int $most) use ($db, $book): void {              // exactly so much in the fund, and in its book
    act_fund($id, $most - act_get($id)['fund'], 'gift', 'For a test');
};
$medal = fn (int $turn): int => array_sum(array_map(fn (array $m): int => $m['stat'] === 'relief' && $m['target'] === $turn ? $m['money'] : 0, MCC_ACHIEVEMENTS));
$db->exec("DELETE FROM `v3_progress` WHERE `stat` = 'relief'");
$bad = [];
$jobs = 0;
foreach (MCC_ACTS as $kind => $k) {
    $forget();
    $home();
    $r = act_send($kind, ['city' => 1, 'strength' => 2], 1);
    $id = $r['id'];
    $turn(time());
    if ($k['harm']) {
        $a = act_get($id);
        foreach (array_slice(array_keys(act_blocks($id)), 0, 5) as $c) {
            act_harm($a, $c, 40, time());
        }
        $db->exec('UPDATE `v4_act_blocks` SET `fire` = 0 WHERE `act` = ?', [$id]);
    }
    foreach ($k['stages'] as $stage => [, , $list]) {
        $place($id, $stage, ['short' => 30, 'watch' => 0]);
        foreach (array_keys(MCC_ACT_JOBS) as $job) {
            $fresh();
            $fill($id, 50000);
            $a = act_get($id);
            $blocks = act_blocks($id);
            $cell = match ($job) { 'build' => (int)array_key_first(act_wants_work($a, $blocks)), 'loot' => (int)array_key_first(act_unlit($a, $blocks)), default => 0 };
            if ($job === 'loot') {                       // a block with a full till that nobody but residents works at
                $db->exec("UPDATE `v4_firms` SET `till` = 5000000 WHERE `npc` = 1 AND `state` = 'open' AND `city` = 1");
                $cell = (int)(array_values(array_filter(array_keys(act_unlit($a, $blocks)), fn (int $c): bool => array_filter(act_tills($a, $c), fn (int $f): bool => string_firm_free($f)) !== []))[0] ?? $cell);
            }
            $done = $one("SELECT `amount` FROM `v3_progress` WHERE `userid` = 2 AND `stat` = 'relief'");
            [$had, $all] = [$pocket(), $dollars()];
            $did = act_work(2, $id, $job, $cell, 0);
            $b = act_get($id);
            $got = $pocket() - $had - ($did['ok'] && $job !== 'loot' ? $medal($done + 1) : 0);
            if (!in_array($job, $list, true)) {
                ($did['ok'] || $got !== 0 || act_turns_today(2) !== [] || $b['fund'] !== $a['fund']) && $bad[] = [$kind, $stage, $job, 'done though it is not called for', $did];
                continue;
            }
            $jobs++;
            $right = $did['ok'] && $got === ($did['gains']['money'] ?? -1) && act_turns_today(2) === [$job => 1] && $b['fund'] === $book($id) && $dollars() - $all === ($job === 'loot' ? 0 : $medal($done + 1))
                && $one('SELECT `maxenergy` - `energy` FROM `users` WHERE `userid` = 2') === act_tires($one('SELECT `maxenergy` FROM `users` WHERE `userid` = 2')) && match ($job) {
                    'haul' => $b['short'] === 27 && $b['carried'] === $a['carried'] + 1 && $got === act_pay(40, $a['fund']), 'guard' => $b['watch'] === 1 && $got === act_pay(40, $a['fund']), 'rescue' => $b['found'] <= $a['found'] + 1 && $got === act_pay(40, $a['fund']),
                    'build' => $got === act_pay(40, $a['fund']) && (act_boards($a) || act_blocks($id)[$cell]['done'] > $blocks[$cell]['done'] && act_blocks($id)[$cell]['harm'] < $blocks[$cell]['harm']), 'dig' => $got >= 0 && $a['fund'] - $b['fund'] === $got, 'loot' => $b['fund'] === $a['fund'],
                };
            $right || $bad[] = [$kind, $stage, $job, $did, $got, act_pay(40), $a['short'], $b['short']];
        }
    }
    act_stop($id);
}
check($bad === [] && $jobs === array_sum(array_map(fn (array $k): int => count(array_merge(...array_column($k['stages'], 2))), MCC_ACTS)), "every job in every stage of all nine does what it says, pays what it says, once, and no other can be done ({$jobs} of them)", array_slice($bad, 0, 3));

$forget();
$home();
$id = act_send('fire', ['city' => 1, 'strength' => 2], 1)['id'];
$turn(time());
$a = act_get($id);
foreach (array_keys(act_blocks($id)) as $c) {
    act_harm($a, $c, 60, time());
}
$db->exec('UPDATE `v4_act_blocks` SET `fire` = 0 WHERE `act` = ?', [$id]);
$place($id, 'ashes');
$no = function (string $what, array $r, string $says = '') use ($pocket, &$cash): void {
    check(!$r['ok'] && $pocket() === $cash && ($says === '' || str_contains($r['text'], $says)), $what, $r);
};
$fresh();
$fill($id, 50000);
act_work(2, $id, 'guard', 0, 0);
$cash = $pocket();
$no('the same form sent twice is one turn', act_work(2, $id, 'guard', 0, 0), 'in the book already');
for ($i = 1; $i < MCC_ACT_TURNS; $i++) {
    $last = act_work(2, $id, 'guard', 0, $i);
}
$cash = $pocket();
check($last['ok'] && act_get($id)['watch'] === MCC_ACT_TURNS && act_mine($id, 2)['turns'] === MCC_ACT_TURNS, 'so many turns in a day');
$db->exec('UPDATE `users` SET `energy` = `maxenergy` WHERE `userid` = 2');
$no('and no more than that', act_work(2, $id, 'guard', 0, MCC_ACT_TURNS), 'for today');
$fresh();
foreach (['hospital = 5' => 'hospital', 'jail = 5' => 'cell', 'location = 2' => 'have to be in', 'energy = 0' => 'energy'] as $how => $says) {
    $fresh();
    $db->exec("UPDATE `users` SET {$how} WHERE `userid` = 2");
    $no("not with {$how}", act_work(2, $id, 'guard', 0, 0), $says);
}
$fresh();
$db->exec("INSERT INTO `v3_travel` (`userid`, `dest`, `left_at`, `arrives`, `way`, `event`, `choice`, `note`) VALUES (2, 3, ?, ?, 'rail', '', '', '')", [time(), time() + 900]);
$no('nor from a train', act_work(2, $id, 'guard', 0, 0), 'have to be in');
$db->exec('DELETE FROM `v3_travel` WHERE `userid` = 2');
$no('nor at a job there is not in this stage', act_work(2, $id, 'dig', 0, 0));
$no('nor at one there never was', act_work(2, $id, 'x', 0, 0));
$no('nor in something that is not there', act_work(2, 999999, 'guard', 0, 0));
$no('nor on a block that is not there', act_work(2, $id, 'build', 99, 0));
$no('nor in a shop on one', act_work(2, $id, 'loot', 99, 0));
$fill($id, 0);
$db->exec("INSERT INTO `v3_progress` (`userid`, `stat`, `amount`) VALUES (2, 'relief', 5) ON DUPLICATE KEY UPDATE `amount` = 5");
$r = act_work(2, $id, 'haul', 0, 0);
check($r['ok'] && $pocket() === $cash && $r['gains']['money'] === 0 && act_turns_today(2) === ['haul' => 1] && str_contains($r['text'], 'wrote it down') && act_get($id)['fund'] === 0, 'when the relief is empty a turn counts and is not paid', $r);
check(act_pay(1) > 0 && act_pay(100) > act_pay(50) && act_pay(1000) === act_pay(100), 'what a turn pays goes by level, up to a point');

$fill($id, 50000);
$fresh();
$db->exec("UPDATE `v3_progress` SET `amount` = 5 WHERE `userid` = 2 AND `stat` = 'relief'");
$said = $together(...array_fill(0, 4, ['work', 2, $id, 'guard', 0]));
check(count(array_filter($said, fn (?array $r): bool => !empty($r['ok']))) === 1 && act_turns_today(2) === ['guard' => 1] && $pocket() === $cash + act_pay(40, 50000) && act_get($id)['fund'] === $book($id), 'four presses at once are one turn, and one wage', $said);

$tills = fn (): int => $one('SELECT SUM(`till`) FROM `v4_firms`');
$cond = $db->all('SELECT `id`, `till` FROM `v4_firms` WHERE `npc` = 0 OR `id` IN (' . implode(', ', $spared) . ') ORDER BY `id`');
$kinds = [];
$rich = 0;
$place($id, 'ashes', ['watch' => 25]);
for ($i = 0; $i < 400 && count($kinds) < 2; $i++) {        // until it has gone well once and badly once
    $fresh();
    $a = act_get($id);
    $dark = array_keys(act_unlit($a, act_blocks($id)));
    [$had, $all] = [$pocket(), $tills()];
    $r = act_work(2, $id, 'loot', $dark[$i % count($dark)], 0);
    if (!$r['ok']) {
        continue;                                        // nobody trades on that block
    }
    $rich = $dark[$i % count($dark)];
    $caught = $r['gains']['jail'] > 0;
    $kinds[$caught ? 'caught' : 'not'] ??= [$pocket() - $had, $all - $tills(), $one('SELECT `jail` FROM `users` WHERE `userid` = 2'), $one("SELECT `amount` FROM `v3_progress` WHERE `userid` = 2 AND `stat` = 'relief'"), $r['gains']['money']];
}
check(($kinds['not'][0] ?? 0) > 0 && $kinds['not'][0] === $kinds['not'][1] && $kinds['not'][0] === $kinds['not'][4] && $kinds['not'][0] <= act_pay(40) * 2.5 && $kinds['not'][2] === 0, 'whoever helps themselves has what left the till, to the dollar', $kinds);
check(isset($kinds['caught']) && $kinds['caught'][0] === 0 && $kinds['caught'][1] === 0 && $kinds['caught'][2] > 0, 'and whoever is caught has nothing and a cell', $kinds);
check(($kinds['not'][3] ?? 0) === 6 && ($kinds['caught'][3] ?? 0) === 6, 'neither is what a medal is for');
check(act_risk(['watch' => 0], 0) < act_risk(['watch' => 25], 0) && act_risk(['watch' => 25], 0) < act_risk(['watch' => 25], 2) && act_risk(['watch' => 9999], 99) === MCC_ACT_RISK[4], 'the more people stand about, and the oftener, the likelier it is');
$fresh();
$place($id, 'ashes', ['watch' => 400]);
$cash = $pocket();
$no('a chance that has got worse since the page was drawn is told and not taken', act_work(2, $id, 'loot', $rich, 0, 15), 'in 100');
check($cond === $db->all('SELECT `id`, `till` FROM `v4_firms` WHERE `npc` = 0 OR `id` IN (' . implode(', ', $spared) . ') ORDER BY `id`'), 'no till of a player, or where one works, was ever open');
$dug = [];
for ($i = 1; $i <= 100; $i++) {
    $dug[] = act_dug(1000, $i, 50);
}
check(min($dug) === 0 && max($dug) === 2000 && array_sum($dug) / 100 < 800, 'digging pays less than a day of anything else, and sometimes twice as much', array_sum($dug) / 100);

echo "\n# giving\n";
$a = act_get($id);
[$had, $all] = [$pocket(3), $dollars()];
check(act_give(3, $id, 1) !== null && act_give(3, $id, -500) !== null && act_give(3, $id, 999000000) !== null && act_give(3, 999999, 5000) !== null && $pocket(3) === $had, 'not too little, not less than nothing, and not what one has not got');
check(act_give(3, $id, 5000) === null && $pocket(3) === $had - 5000 && act_get($id)['fund'] === $a['fund'] + 5000 && $dollars() === $all && $book($id) === act_get($id)['fund'], 'what a player gives is in the fund');
$fund = $one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = 3');
check(act_player_town(1, $id, 'help') !== null && act_player_town(4, $id, 'sell') !== null, 'a neighbour is spoken for by nobody but its Don, and a player does not sell');
check(act_player_town(4, $id, 'help') === null && $one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = 3') === $fund - intdiv($fund, 10) && act_player_town(4, $id, 'help') === null && $one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = 3') === $fund - intdiv($fund, 10), 'who can send a tenth of the Hall, and once');
$g = $db->row('SELECT `answer`, `player`, `room` FROM `v4_act_towns` WHERE `act` = ? AND `city` = 3', [$id]);
check($g['answer'] === 'help' && (int)$g['player'] === 2 && (int)$g['room'] > 0, 'and the others can see what they said', $g);
act_stop($id);
check(act_give(3, $id, 5000) !== null && !act_work(2, $id, 'guard', 0, 1)['ok'] && act_player_town(4, $id, 'none') !== null, 'when it is over the book is closed');

echo "\n# what voters make of it\n";
$forget();
$db->exec('UPDATE `v4_act` SET `don` = 0');
$week = hall_next_week(time());
$db->exec('DELETE FROM `v4_hall_candidates` WHERE `city` = 2');
foreach ([$next, $ids[301]] as $i => $who) {
    $db->insert('v4_hall_candidates', ['week' => $week, 'userid' => $who, 'city' => 2, 'pledge' => "x{$i}", 'policy' => 'steady', 'deposit' => 1, 'at' => time() - 9 * 86400, 'party' => '']);
}
$row = $one('SELECT MAX(`id`) FROM `v4_act`');
$poll = [];
foreach ([0, 9, -9] as $i => $score) {
    $at = time() + 1000 * ($i + 1);                      // what is known of it is kept for some minutes
    $db->exec('UPDATE `v4_act` SET `don` = ?, `verdict` = ?, `ended` = ?, `city` = 2 WHERE `id` = ?', [$score === 0 ? 0 : $next, $score, time(), $row]);
    $poll[$score] = [array_sum(act_votes($next, $at)), $one('SELECT 1')];
}
check($poll[0][0] === 0 && $poll[9][0] > 0 && $poll[-9][0] < 0 && act_votes($ids[301], $at) === [], 'a verdict is remembered when they stand again, both ways, and of nobody else', $poll);
check(act_votes($next, $at + 8 * 86400) === [], 'for a week');
$db->exec('DELETE FROM `v4_hall_candidates` WHERE `city` = 2');
$db->exec('UPDATE `v4_act` SET `don` = 0, `verdict` = 0, `ended` = 1 WHERE `id` = ?', [$row]);

echo "\n# trade\n";
$home();
$id = act_send('good', ['city' => 1, 'strength' => 3], 1)['id'];
$here = array_sum(array_column(act_reasons(1), 1));
check($here > 10 && array_sum(array_column(act_reasons(2), 1)) < $here && act_spares(1, $atPost) && !act_spares(1, $shops[5]), 'a good year is good for trade there, and a little next door', act_reasons(1));
act_stop($id);
$id = act_send('cold', ['city' => 1, 'strength' => 3], 1)['id'];
check(array_sum(array_column(act_reasons(1), 1)) < -10 && act_spares(1, $atPost) && !act_spares(1, $shops[5]), 'a hard winter is not, and passes over the company where a player works');
check(array_sum(array_column(act_reasons(1), 1)) < 0 && act_spares(2, $atPost), 'nor next door, where it takes from trade as well');
act_stop($id);
check(act_reasons(1) === [], 'and when it is over so is that');

echo "\n# with a flood, a sickness and each other\n";
$forget();
$home();
$string = function (string $kind, int $city, array $st = []) use ($db): int {
    $w = $db->insert('v4_strings', ['kind' => $kind, 'slot' => $kind, 'city' => $city, 'title' => 'x', 'began' => time(), 'next' => time() + 99999, 'ends' => time() + 99999, 'st' => firm_pack($st)]);
    strings_on(true);
    return $w;
};
$dry = function () use ($db): void {
    $db->exec('DELETE FROM `v4_strings`');
    strings_on(true);
};
$id = act_send('fire', ['city' => 1, 'strength' => 1], 1)['id'];
$a = act_get($id);
$free = act_town_folk($a, 0, 400, true);
sort($free);
[$one1, $one2, $one3, $plain] = array_slice($free, 0, 4);
$db->exec("INSERT INTO `v4_act_folk` (`act`, `userid`, `cell`, `state`, `from_city`, `to_city`) VALUES (999999, {$one1}, 1, 2, 2, 1), (999999, {$one2}, 1, 6, 2, 1), (999999, {$plain}, 1, 5, 2, 1)");
$db->insert('v4_string_people', ['string' => 999999, 'userid' => $one3, 'from_city' => 2, 'to_city' => 1, 'state' => 1]);
$left = act_town_folk($a, 0, 400, true);
check(array_values(array_intersect([$one1, $one2, $one3, $plain], $left)) === [$plain] && array_intersect([$one1, $one2, $one3], act_town_folk($a, 0, 400, false)) === [], 'whoever another act or a flood has moved is left alone, until they have settled');
$db->exec("INSERT INTO `v4_act_folk` (`act`, `userid`, `cell`, `state`, `from_city`, `next`) VALUES ({$id}, {$one1}, 1, 1, 1, 1), ({$id}, {$one3}, 1, 1, 1, 1), ({$id}, {$plain}, 1, 1, 1, 1)");
$db->exec("UPDATE `v4_act_towns` SET `answer` = IF(`city` IN (2, 3), 'take', 'none'), `room` = IF(`city` = 2, 50, IF(`city` = 3, 40, 0)), `took` = 0 WHERE `act` = {$id}");
$db->exec('UPDATE `users` SET `level` = 60 WHERE `userid` = ?', [$plain]);
$string('flood', 2);
$db->exec("UPDATE `v4_act_towns` SET `room` = 0 WHERE `act` = {$id} AND `city` = 3");
act_town_off($a, time());
check($one('SELECT COUNT(*) FROM `v4_act_folk` WHERE `act` = ? AND `state` = 2', [$id]) === 0, 'nobody is sent to a city under water, whatever it said before');
$dry();
$string('sick', 5, ['part' => [2 => 9]]);
check(act_trouble(2) && act_trouble(5) && !act_trouble(3) && act_trouble(1) && !act_trouble(1, $id), 'a sickness is trouble wherever it has got to');
$dry();
$db->exec("UPDATE `v4_act_folk` SET `next` = 1 WHERE `act` = {$id}");
act_town_off($a, time());
check($col('SELECT `userid` FROM `v4_act_folk` WHERE `act` = ? AND `state` = 2', [$id]) == [$plain] && $one('SELECT `home` FROM `v4_residents` WHERE `userid` = ?', [$plain]) === 2, 'when it is dry they go, and those who belong to somebody else stay');
// they find a gang there
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = ?', [$rook = $gang('The Rook Lane (residents)', $ids[310], [$ids[310]]), $plain]);
$db->insert('v4_resident_gangs', ['gang' => $rook, 'charter' => 'test2', 'city' => 2, 'made' => time() - 30 * 86400, 'feud' => time() + 9 * 86400, 'size' => 6, 'members' => 2, 'near' => 45, 'due' => time() + 9 * 86400]);
$with = $a;                                              // a seed under which they would not have stayed anyway
$db->exec('UPDATE `users` SET `hospital` = 0, `jail` = 0 WHERE `userid` = ?', [$plain]);
act_town_return($with, $db->all('SELECT `userid`, `state`, `to_city` FROM `v4_act_folk` WHERE `act` = ? AND `userid` = ?', [$id, $plain]), time(), true);
check($one('SELECT `state` FROM `v4_act_folk` WHERE `act` = ? AND `userid` = ?', [$id, $plain]) === 5 && $one('SELECT `home` FROM `v4_residents` WHERE `userid` = ?', [$plain]) === 2, 'whoever has joined a gang there stays with it');
$db->exec('UPDATE `users` SET `gang` = 0 WHERE `gang` = ?', [$rook]);
$db->exec('DELETE FROM `v4_resident_gangs` WHERE `gang` = ?', [$rook]);
$db->exec('DELETE FROM `gangs` WHERE `gangID` = ?', [$rook]);
$db->exec('DELETE FROM `v4_act_folk` WHERE `act` = 999999');
$db->exec('DELETE FROM `v4_string_people`');
$away = array_slice($live[4], 0, 30);
$db->exec('INSERT INTO `v4_act_folk` (`act`, `userid`, `cell`, `state`, `from_city`, `to_city`) VALUES ' . implode(', ', array_map(fn (int $i, int $k): string => "(999999, {$i}, 1, " . [1, 2, 6][$k % 3] . ', 2, 4)', $away, array_keys($away))));
$db->transaction(fn (): array => string_flood_go(999998, ['city' => 4], time()));
$fled = array_map(intval(...), $col('SELECT `userid` FROM `v4_string_people` WHERE `string` = 999998'));
check($fled !== [] && array_intersect($fled, $away) === [], 'and a flood leaves alone whom an act has moved', [count($fled), array_intersect($fled, $away)]);
$db->exec('DELETE FROM `v4_act_folk` WHERE `act` = 999999');
$db->exec('DELETE FROM `v4_string_people`');
$db->exec('DELETE FROM `v4_string_gates` WHERE `string` = 999998');
// a player is Don of the third city
$string('flood', 3);
$db->exec("UPDATE `v4_act_towns` SET `answer` = '', `player` = 1, `room` = 0 WHERE `act` = {$id} AND `city` = 3");
act_relief_town($a, 3, time());
$wet = $db->row('SELECT `answer`, `room` FROM `v4_act_towns` WHERE `act` = ? AND `city` = 3', [$id]);
$dry();
act_relief_town($a, 3, time());
$then = $db->row('SELECT `answer`, `room` FROM `v4_act_towns` WHERE `act` = ? AND `city` = 3', [$id]);
check($wet['answer'] === 'none' && (int)$wet['room'] === 0 && $then['answer'] === 'take' && (int)$then['room'] > 0, 'the clerks of a player who is Don find no beds while their own city is under water, and some afterwards', [$wet, $then]);
act_stop($id);
$forget();
$home();
$db->exec('UPDATE `v4_act_folk` SET `state` = 4');
$id = act_send('gold', ['city' => 3, 'strength' => 3], 1)['id'];
$a = act_get($id);
$fill($id, 9000);
act_relief_do($a, fn (array &$a): bool => true);
check($a['st']['r']['top'] === 9000 && act_relief_spare($a, 'blankets') === 4500, 'half of what is in a gold fund is for those who dig, whoever put it there', [$a['st']['r'], $a['fund']]);
$db->exec('UPDATE `users` SET `money` = 40000 WHERE `user_level` = 0');
act_own_do($a, function (array &$a): void {
    act_gold_come($a, null, time());
});
$came = array_map(intval(...), $col('SELECT `userid` FROM `v4_act_folk` WHERE `act` = ? AND `state` = 6 ORDER BY `userid`', [$id]));
check($came !== [] && $a['fund'] > 9000 && $a['st']['r']['top'] === $a['fund'], 'and what is paid for claims counts', [$came, $a['fund'], $a['st']['r']]);
$from = array_map(intval(...), $col('SELECT DISTINCT `from_city` FROM `v4_act_folk` WHERE `act` = ?', [$id]));
$string('sick', $from[0], ['part' => array_fill_keys($from, 5)]);
$db->transaction(function () use (&$a, $came): void { act_gold_back($a, $came, time()); });
$wait = $one('SELECT COUNT(*) FROM `v4_act_folk` WHERE `act` = ? AND `state` = 6 AND `next` > ?', [$id, time()]);
$db->transaction(function () use (&$a, $came): void { act_gold_back($a, $came, time(), true); });
check($wait === count($came) && $one('SELECT COUNT(*) FROM `v4_act_folk` WHERE `act` = ? AND `state` = 5', [$id]) === count($came), 'nobody goes home from the gold into a sickness: they wait, and at the end they stay', [$wait, $came]);
$dry();
act_stop($id);
$home();
$forget();

echo "\n# a boom, and a slump, and an act\n";
$id = act_send('cold', ['city' => 1, 'strength' => 3], 1)['id'];
$neg = -array_sum(array_map(fn (array $w): int => min(0, $w[1]), act_reasons(1)));
$bare = array_sum(array_column(big_reasons(1), 1)) + $neg;
$pulse = function (string $state, int $mood) use ($db): string {
    $db->exec("UPDATE `v4_big_pulse` SET `state` = ?, `mood` = ?, `crack` = 0, `why` = '[]' WHERE `city` = 1", [$state, $mood]);
    $db->transaction(fn () => big_pulse_take(1));
    return big_pulse(1)['state'];
};
$db->exec("INSERT IGNORE INTO `v4_big_pulse` (`city`, `since`, `at`, `why`) VALUES (1, 1, 0, '[]')");
$up = (int)ceil((25 - $bare) / 0.3);                     // yesterday's mood that would keep a boom, without the frost
$down = (int)ceil((5 - $bare) / 0.3);                    // and one that would not
check($neg > 10 && abs($up) < 300 && $pulse('boom', $up) === 'boom' && $pulse('boom', $down) !== 'boom' && $pulse('even', $up) !== 'boom', 'a boom that only a hard winter would end goes on, one that was ending anyway ends, and none begins', [$neg, $bare, $up, $down, big_pulse(1)]);
$pulse('boom', $up);
$hold = [];
foreach ([1, 2, 3, 4] as $_) {                           // what the frost took yesterday is not held against the boom either
    $db->transaction(fn () => big_pulse_take(1));
    $hold[] = [big_pulse(1)['mood'], array_column(big_pulse(1)['why'], 3)[0] ?? 0];
}
check(count(array_unique(array_column($hold, 1))) <= 3 && min(array_column($hold, 1)) >= $neg && max(array_column($hold, 1)) <= $neg / 0.7 + 1, 'and what it is remembered to have taken does not grow without end', $hold);
$db->exec("UPDATE `v4_big_pulse` SET `state` = 'slump', `since` = ? WHERE `city` = 1", [time() - 3600]);
big_pulses(true);
act_stop($id);
$after = [act_spares(1, $atPost), act_spares(1, $shops[5])];
$db->exec("UPDATE `v4_big_pulse` SET `state` = 'even' WHERE `city` = 1");
big_pulses(true);
$out = act_spares(1, $atPost);
$db->exec("UPDATE `v4_big_pulse` SET `state` = 'slump', `since` = ? WHERE `city` = 1", [time() + 9 * 86400]);
big_pulses(true);
check($after === [true, false] && !$out && !act_spares(1, $atPost), 'a company where a player works is spared until the slump is over, and not in the next one', [$after, $out]);
$db->exec("UPDATE `v4_big_pulse` SET `state` = 'even', `mood` = 0 WHERE `city` = 1");
big_pulses(true);
$forget();

echo "\n# one that is cut short, and one that goes wrong\n";
$forget();
$id = act_send('gold', ['city' => 1, 'strength' => 1], 1)['id'];
$whole = substr_count(acts_stages_html(act_get($id)), '<li');
act_stop($id);
$cut = acts_stages_html(act_get($id));
check($whole === count(MCC_ACTS['gold']['stages']) && substr_count($cut, '<li') <= 1 && !str_contains($cut, 'never'), 'what never came is not listed', $cut);
$a = ['kind' => 'broken', 'st' => []];
if (!function_exists('act_broken_over')) {
    function act_broken_over(array &$a, string $how): void
    {
        $a['st']['half'] = 1;
        $GLOBALS['db']->exec("UPDATE `settings` SET `conf_value` = 'half' WHERE `conf_name` = 'resident_target'");
        throw new RuntimeException('meant to');
    }
}
ini_set('error_log', '/dev/null');
$target = $db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'resident_target'");
act_each($a, 'over', 'over');
ini_set('error_log', $errors);
check(empty($a['st']['half']) && $db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'resident_target'") === $target, 'a part that goes wrong is undone, and the rest goes on', $a);
check(act_pay(50, 1000000) === act_pay(50) && act_pay(50, 10000) === 500 && act_pay(50, 0) === act_pay(5) && act_pay(1, 0) === act_pay(1), 'nobody takes more than a twentieth of the relief for one turn, and a newcomer has a newcomer\'s wage');

echo "\n# what comes by itself\n";
$fits = [];
$from = intdiv(time(), 3600) * 3600;
$wrong = [];
for ($h = 0; $h < 8760; $h += 5) {
    $now = $from + 3600 * $h;
    $over = act_sky_over($now);
    [$season, $month] = [weather_season($now), (int)date('n', $now)];
    foreach (['heat' => $season === 2, 'cold' => $season === 0, 'harvest' => $season === 3, 'good' => $month >= 8 && $month <= 11] as $kind => $may) {
        isset($over[$kind]) && !$may && $wrong[] = [$kind, date('c', $now)];
    }
    count($over['quake'] ?? []) === 14 && count($over['gold'] ?? []) === 14 || $wrong[] = ['quake', date('c', $now)];
}
check($wrong === [], 'a heatwave wants a summer, a hard winter a winter, a harvest an autumn, and an earthquake nothing at all', array_slice($wrong, 0, 4));
$over = ['fire' => [1 => 3, 2 => 3], 'quake' => [1 => 3, 5 => 2], 'gold' => [2 => 3]];
$past = [['kind' => 'gold', 'city' => 1, 'ended' => $from - 40 * 86400], ['kind' => 'fire', 'city' => 2, 'ended' => $from - 10 * 86400]];
check(act_sky_left($over, $past, $from) === ['quake' => [5 => 2]], 'not the same kind twice running, nor the same city, nor before a city has had its rest from it', act_sky_left($over, $past, $from));
$odds = act_sky_odds($from);
check(count($odds) === 9 && $odds['quake']['day'] > 0 && $odds['quake']['day'] < 5 && !array_filter($odds, fn (array $o): bool => $o['day'] < 0 || $o['day'] > 60), 'the staff page is told how likely each is', array_column($odds, 'day', 'name'));
$sent = [];
$stub = function (string $kind, array $args) use (&$sent): array {
    $sent[] = [$kind, $args];
    return ['ok' => true, 'id' => 0, 'title' => 'x'];
};
$draws = function (int $n, int $now) use ($stub, &$sent): int {
    $sent = [];
    for ($i = 0; $i < $n && !$sent; $i++) {
        $m = ['actsky_at' => $now - 9 * 3600];
        act_sky_step($m, $now, $stub);
    }
    return count($sent);
};
$forget();
check(act_alone() && act_sky_shut($from) === null && $draws(6000, $from) === 1 && isset(MCC_ACTS[$sent[0][0]], MCC_ACT_STRENGTHS[$sent[0][1]['strength']]) && $sent[0][1]['city'] >= 1, 'one comes sooner or later, when nothing stands in the way', [act_sky_shut($from), $sent]);
act_alone_set(false);
check(!act_alone() && act_sky_shut($from) !== null && !act_sky_due([], $from) && $draws(1500, $from) === 0, 'none when it is switched off');
act_alone_set(true);
$db->exec('UPDATE `v4_act` SET `ended` = ? ORDER BY `id` DESC LIMIT 1', [$from - 5 * 86400]);
check(act_sky_shut($from) !== null && $draws(1500, $from) === 0 && act_sky_shut($from + 2 * 86400) === null, 'none within six days of the last one');
$forget();
$id = act_send('comet', ['city' => 2, 'strength' => 1], 0)['id'];
check($id > 0 && act_sky_shut($from) !== null && !act_sky_due([], $from) && $one("SELECT COUNT(*) FROM `stafflog` WHERE `action` LIKE '%A comet in Saltgate%'") === 0, 'none while one is on; and one that came by itself is nobody\'s, and not in the staff log', $col("SELECT `action` FROM `stafflog`"));
act_close($id, 'over');

echo "\n# by the clock\n";
$id = act_send('comet', ['city' => 4, 'strength' => 1], 0)['id'];
$db->exec('UPDATE `v4_act` SET `next` = 1 WHERE `id` = ?', [$id]);
$did = [];
for ($i = 0; $i < 120 && !isset($did['acts']); $i++) {
    $did[resident_steps()] = true;
}
check(isset($did['acts']) && act_get($id)['next'] > 1, 'the residents\' own round comes to it', array_keys($did));
act_close($id, 'over');
$m = [];
act_step($m, time());
check(!act_due(['acts_tidy' => time()]) && act_due([]) && ($m['acts_tidy'] ?? 0) > 0, 'with nothing on it wants nothing, but to tidy up now and then');
$q0 = $db->num_queries;
$none = [act_home(['location' => 1]), acts_on(), act_here(1), act_spares(1, $atPost)];
check($none === ['', [], null, false] && $db->num_queries === $q0, 'and it costs a page nothing');
$forget();
act_tidy(time() + 90 * 86400);
$db->exec('UPDATE `v4_act` SET `ended` = 5 WHERE `ended` > 0');
$db->exec('INSERT INTO `v4_act_money` (`act`, `way`, `amount`, `at`) VALUES (1, \'gift\', 1, 5)');
act_tidy(time());
check($one('SELECT COUNT(*) FROM `v4_act_money` WHERE `act` = 1') === 0, 'also when nothing has happened for a long time');
check($one('SELECT COUNT(*) FROM `v4_act_folk`') === 0 && $one('SELECT COUNT(*) FROM `v4_act`') > 10, 'the small print of what is long over goes, and the thing itself stays', $one('SELECT COUNT(*) FROM `v4_act_folk`'));

$door = $GLOBALS['mcc_god_doors']['acts'] ?? [];
$quiet = $door['now']();
$id = act_send('comet', ['city' => 1, 'strength' => 1], 1)['id'];
$loud = $door['now']();
act_stop($id);
check(isset($door['name'], $door['line'], $door['icon']) && is_file($door['page']) && str_contains($quiet, 'Nothing is on') && str_contains($loud, 'On now: a comet'), 'the door to it says what is behind it', [$quiet, $loud]);

echo "\n# to end with\n";
$log = trim((string)file_get_contents($errors));
unlink($errors);
check($log === '', 'nothing went wrong on the way that only the log knows of', $log);
$loud = [];
foreach (['v4_power_log' => 'line', 'v4_wire' => 'text', 'v4_resident_news' => 'text', 'v4_tales' => 'body', 'v4_firm_log' => 'text'] as $t => $c) {
    array_push($loud, ...$col("SELECT `{$c}` FROM `{$t}` WHERE CONCAT(' ', `{$c}`) REGEXP '[^a-z](staff|administrators?|admin|act of god|acts of god)[^a-z]'"));
}
check($loud === [], 'and nothing that anybody can read says who asked for any of it', $loud);
check($one('SELECT COUNT(*) FROM `users` WHERE `money` < 0') === 0 && $one('SELECT COUNT(*) FROM `v4_firms` WHERE `till` < 0') === 0 && $one('SELECT COUNT(*) FROM `v4_hall_fund` WHERE `balance` < 0') === 0 && $one('SELECT COUNT(*) FROM `v4_act` WHERE `fund` <> 0') === 0, 'nothing is below nothing, and no fund was left behind');

echo "\n" . ($failed === 0 ? 'all good' : "{$failed} failed") . "\n";
exit($failed === 0 ? 0 : 1);
