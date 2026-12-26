<?php
/**
 * LMCodes: the chapels of what residents believe (engine/mods/FaithChapels.php), below the page: rooms, preachers, the plate to the dollar, sermons, feasts, partings, feuds, a poster at City Hall, and that no
 * player ever pays for any of it.
 * tests/v4/faith.py runs this against a fresh game:  php tests/v4/faith_chapels.php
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
$db = new database();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
schema_upgrade();
$set = array_column($db->all('SELECT `conf_name`, `conf_value` FROM `settings`'), 'conf_value', 'conf_name');
$ir = $db->row('SELECT * FROM `users` WHERE `userid` = 1');
$userid = 1;
$failed = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $failed;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : "\n      " . substr((string)json_encode($detail, JSON_PARTIAL_OUTPUT_ON_ERROR), 0, 700)) . "\n";
    $failed += $ok ? 0 : 1;
}
$one = fn (string $sql, array $p = []): int => (int)$db->value($sql, $p, 0);
$errors = tempnam(sys_get_temp_dir(), 'chap');
ini_set('error_log', $errors);
$GLOBALS['mcc_db_throw'] = true;                         // as in resident_quietly()
$now = strtotime('tomorrow 10:00');                      // never near midnight, whenever this is run

echo "# a city of our own\n";
$db->exec("UPDATE `settings` SET `conf_value` = '401' WHERE `conf_name` = 'resident_target'");
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
$set['resident_paused'] = '0';
$db->exec("DELETE FROM `v4_firms` WHERE `npc` = 1");
$db->exec('DELETE FROM `v4_firm_staff`');
resident_move_in(401 - $one('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1'));
$ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
$all = implode(', ', $ids);
$wipe = function () use ($db, $all): void {
    foreach (['v4_chapels', 'v4_believers', 'v4_faith_events', 'v4_faith_log', 'v4_faith_players', 'v4_prayers', 'v4_resident_means', 'v4_resident_sway', 'v4_resident_hands', 'v4_hall_candidates', 'v4_hall_terms', 'v4_harrow_takes'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    $db->exec('DELETE FROM `v4_faiths` WHERE `id` > 3');
    $db->exec('UPDATE `v4_faiths` SET `ended` = 0, `prophet` = 0, `strain` = 0, `souls` = 0, `was` = 0');
    $db->exec("UPDATE `users` SET `level` = 45, `money` = 40000, `jail` = 0, `hospital` = 0, `gang` = 0, `location` = 1, `signedup` = 1000, `maxhp` = 1000, `hp` = 1000 WHERE `userid` IN ({$all})");
    $db->exec("UPDATE `v4_residents` SET `home` = 1, `rival` = 0, `temper` = 'nervy', `trade` = 'cab'");
    hall_state(true);
    faiths(true);
    faith_chapels(true);
};
$wipe();
/** These hold with that faith, so firmly, and are in no pew yet. */
$hold = function (array $who, int $faith, int $belief = 70) use ($db, $now): void {
    foreach (array_chunk($who, 200) as $some) {
        $db->exec('INSERT INTO `v4_believers` (`userid`, `faith`, `belief`, `since`, `seen`) VALUES ' . implode(', ', array_map(fn (int $id): string => "({$id}, {$faith}, {$belief}, {$now}, {$now})", $some)) . ' ON DUPLICATE KEY UPDATE `faith` = VALUES(`faith`), `belief` = VALUES(`belief`), `chapel` = 0');
    }
};
/** What somebody has put by. $hand: wages, which living eats, or money that is reckoned when they look round. */
$put = function (int $id, int $money, bool $hand = false, int $at = 0) use ($db, $now): void {
    $db->run('REPLACE INTO `v4_resident_means` (`userid`, `saved`, `worth`, `at`, `next`) VALUES (?, ?, ?, ?, ?)', [$id, $money, $money, $at ?: $now, $hand ? MCC_HANDS_NEVER : $now + 86400]);
};
$saved = fn (): int => $one('SELECT COALESCE(SUM(`saved`), 0) FROM `v4_resident_means`');
$of = fn (int $id): int => $one('SELECT `saved` FROM `v4_resident_means` WHERE `userid` = ?', [$id]);
$chapel = fn (int $id): ?array => faith_chapel_get($id, false);
$say = fn (int $id, string $kind): array => array_column($db->all('SELECT `line` FROM `v4_faith_log` WHERE `chapel` = ? AND `kind` = ? ORDER BY `id`', [$id, $kind]), 'line');
$move = function (array $who, int $city) use ($db): void {
    $db->exec('UPDATE `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` SET `r`.`home` = ?, `u`.`location` = ? WHERE `r`.`userid` IN (' . implode(', ', $who) . ')', [$city, $city]);
};
$has = function (int $id, array $row) use ($db): void {
    $db->exec('UPDATE `v4_chapels` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", array_keys($row))) . ' WHERE `id` = ?', [...array_values($row), $id]);
    faith_chapels(true);
};
/** Every chapel there has been: what came in is what went out and what is there. */
$books = fn (): array => $db->all('SELECT `id`, `taken`, `given`, `plate` FROM `v4_chapels` WHERE `taken` <> `given` + `plate` OR `plate` < 0');
$drive = fn (int $id): int => resident_drive($id);
$shop = function (int $owner, string $kind, string $name, int $till) use ($db, $now): int {
    $db->exec('UPDATE `users` SET `money` = 90000000 WHERE `userid` = ?', [$owner]);
    $f = firm_open($owner, $kind, $name);
    is_array($f) || throw new RuntimeException($f);
    $db->exec('UPDATE `users` SET `money` = 40000 WHERE `userid` = ?', [$owner]);
    $db->exec("UPDATE `v4_firms` SET `npc` = 1, `city` = 1, `till` = ?, `cond` = 1000, `opened` = ?, `name` = CONCAT(`name`, ' (resident)') WHERE `id` = ?", [$till, $now - 3 * 86400, $f['id']]);
    return (int)$f['id'];
};
firm_world();
[$rich, $boss, $host] = [$ids[0], $ids[1], $ids[2]];
$free = $shop($rich, 'garage', 'Finch Garage', 9000);
$posted = $shop($boss, 'garage', 'Wren Garage', 100);     // emptier, and a player works there
$club = $shop($host, 'club', 'The Finch Club', 50000);
$db->insert('v4_firm_staff', ['firm' => $posted, 'userid' => 2, 'post' => array_key_first(MCC_FIRMS['garage']['posts']), 'wage' => 500, 'since' => $now]);
$them = '(SELECT `userid` FROM `users` WHERE `user_level` <> 0)';
/** Everything players have, row by row. */
$players = function () use ($db, $them): array {
    $out = [];
    foreach (['users' => 'userid', 'userstats' => 'userid', 'inventory' => 'inv_userid', 'itemmarket' => 'imADDER', 'v3_ledger' => 'userid', 'events' => 'evUSER', 'v4_firm_staff' => 'userid', 'v4_firm_owed' => 'userid', 'v4_firm_asks' => 'userid', 'v3_stock_holdings' => 'userid', 'v4_firms' => 'owner', 'gangs' => 'gangPRESIDENT'] as $t => $who) {
        $out[$t] = $db->all("SELECT * FROM `{$t}` WHERE `{$who}` IN {$them}");
        sort($out[$t]);
    }
    $out['shops'] = $db->all("SELECT * FROM `v4_firms` WHERE `npc` = 0 OR `id` IN (SELECT `firm` FROM `v4_firm_staff` WHERE `userid` IN {$them})");
    return $out;
};
$db->exec('UPDATE `users` SET `level` = 40, `money` = 9000000, `location` = 1, `jail` = 0, `hospital` = 0 WHERE `userid` IN (1, 2, 3)');
$before = $players();
$same = function (string $when) use ($players, &$before): void {
    $is = $players();
    check($is === $before, "{$when}: no player has lost or gained a thing", array_keys(array_filter($is, fn (mixed $v, string $k): bool => $v !== $before[$k], ARRAY_FILTER_USE_BOTH)));
};
check(count($ids) === 401 && string_firm_free($free) && !string_firm_free($posted) && count($before['users']) >= 3 && count(faiths()) === 3, 'four hundred residents and one more, companies, players, and three faiths');

echo "\n# a room\n";
$tens = array_slice($ids, 100, 11);
$hold($tens, 1);
$who = $tens[3];
check(faith_chapel_wanted(1, 1, $who) === 0 && faith_chapels(true) === [], 'eleven of them have to go on meeting in a kitchen');
$hold([$ids[111]], 1);
check(faith_chapel_wanted(1, 0, $who) === 0 && faith_chapel_wanted(999, 1, $who) === 0 && faith_chapel_open(1, 9999) === 0, 'and there is none without a city, or without a faith');
$A = faith_chapel_wanted(1, 1, $who);
$c = faith_chapel_get($A);
check($A > 0 && $c['preacher'] === $who && $c['souls'] === 12 && $one('SELECT COUNT(*) FROM `v4_believers` WHERE `chapel` = ?', [$A]) === 12 && $c['day'] > 0 && $c['next'] > time() && $c['feast'] > time() + 8 * 86400, 'twelve open one: whoever wanted it preaches, and everybody has a pew at once', $c);
check(count($say($A, 'opens')) === 1 && str_contains($say($A, 'opens')[0], $c['name']) && !str_contains($say($A, 'opens')[0], '{') && $one('SELECT COUNT(*) FROM `v4_resident_news` WHERE `kind` = \'faith\'') > 0, 'the city hears of it, by name', $say($A, 'opens'));
check(sway_of($who) === MCC_CHAPEL_SWAY['rises'], 'and it is worth something to be the one who does', sway_of($who));
check(faith_chapel_wanted(1, 1, $tens[4]) === 0 && faith_chapel_open(1, 1) === 0, 'one faith has one room in a city');
$extra = [];
foreach ([['The Late Wick', 'lamp', 130], ['The Early Wick', 'lamp', 150]] as [$name, $creed, $from]) {
    $db->transaction(function () use ($name, $creed, &$extra): void { $extra[] = faith_new($name, $creed, 'A line.', '#aaaaaa'); });
    $hold(array_slice($ids, $from, 15), end($extra));
}
$hold(array_slice($ids, 170, 30), 2);
$hold(array_slice($ids, 200, 30), 3);
$B = faith_chapel_open(2, 1, 0, 'The Test Room', $now);
$C = faith_chapel_open(3, 1, 0, '', $now);
$D = faith_chapel_open($extra[0], 1, 0, '', $now);
check($B > 0 && $C > 0 && $D > 0 && !faith_chapel_room($extra[1], 1) && faith_chapel_open($extra[1], 1) === 0, 'there is room for four in one city, and not for five');
$b = $chapel($B);
$flock = array_slice($ids, 170, 30);
$top = max(array_map($drive, $flock));
check($b['name'] === 'The Test Room' && in_array($b['preacher'], $flock, true) && $drive($b['preacher']) >= $top - 20, 'without a preacher somebody rises out of the flock, and it is one who wants to', [$b['preacher'], $drive($b['preacher']), $top]);
check(count(array_unique(array_column(faith_chapels(true), 'name'))) === 4, 'no two have the same name');

echo "\n# whoever stands in the pulpit\n";
$next = $flock[5] === $b['preacher'] ? $flock[6] : $flock[5];
check(!faith_chapel_pulpit($B, 2) && !faith_chapel_pulpit($B, 0) && !faith_chapel_pulpit(99999, $next), 'no player, and nobody at all, is put into one');
$move([$ids[399]], 2);
check(!faith_chapel_pulpit($B, $ids[399]), 'nor anybody who lives somewhere else');
check(faith_chapel_pulpit($B, $next, $now) && $chapel($B)['preacher'] === $next && $one('SELECT `belief` FROM `v4_believers` WHERE `userid` = ?', [$next]) === 95 && count($say($B, 'rises')) === 1, 'a resident is, and believes it from then on');
check(faith_chapel_pulpit($B, $chapel($C)['preacher'], $now) && $chapel($C)['preacher'] === 0 && $one('SELECT `faith` FROM `v4_believers` WHERE `userid` = ?', [$chapel($B)['preacher']]) === 2, 'one who preached elsewhere leaves that one, and what they believed there');
$w = faith_chapel_turn($C, $now + 100);
check(str_starts_with($w, 'rises') && $chapel($C)['preacher'] > 0, 'which finds itself another at its next turn', $w);
$gone = $chapel($C)['preacher'];
$q = $db->num_queries;
faith_chapel_left($ids[300]);
check($db->num_queries - $q <= 1, 'for nearly everybody who leaves town that is one question');
resident_depart($gone);
$ids = array_values(array_diff($ids, [$gone]));               // four hundred from here on
$c = $chapel($C);
check($c['preacher'] === 0 && $c['next'] <= time() && count(preg_grep('/moved on|pulpit/', $say($C, 'falls'))) === 1 && !preg_match('/\(resident\)|\{/', $say($C, 'falls')[0]), 'a preacher who leaves for good leaves it empty, and it is that chapel\'s turn', $say($C, 'falls'));
check(str_starts_with(faith_chapel_turn($C, $now + 200), 'rises'), 'and somebody else rises');
$db->exec('UPDATE `v4_faiths` SET `prophet` = ? WHERE `id` = 3', [$seer = $one('SELECT `userid` FROM `v4_believers` WHERE `chapel` = ? AND `userid` <> ? ORDER BY `belief`, `userid` LIMIT 1', [$C, $chapel($C)['preacher']])]);
faiths(true);
$has($C, ['preacher' => 0]);
faith_chapel_turn($C, $now + 300);
check($chapel($C)['preacher'] === $seer, 'where a prophet lives nobody else stands up first');
$same('after all of that');

echo "\n# the plate, to the dollar\n";
$wipe();
$flock = array_slice($ids, 0, 90);                       // the three with companies are among them
$hold($flock, 2);
$P = faith_chapel_open(2, 1, $ids[50], 'The Plate Room', $now);
foreach ($flock as $i => $id) {
    $i < 30 || $i === 50 || $put($id, 400000 + 1000 * $i, $i % 2 === 1, $now - 2 * 86400);
}
$put($rich, 50000000);
$put($boss, 50000000);
$put($ids[10], 1500);                                    // less than anybody is asked of
$put($ids[11], 2100);                                    // under what a life like theirs needs
$keep = fn (int $id): int => harrow_floor($id, 45);
$hands = $db->all('SELECT * FROM `v4_resident_means`');
$gave = 0;
$short = $odd = [];
$c = $chapel($P);
$in = faith_plate_round($c, $now);
foreach ($hands as $r) {
    $id = (int)$r['userid'];
    $stood = (int)((int)$r['saved'] * ((int)$r['next'] === MCC_HANDS_NEVER && $of($id) !== (int)$r['saved'] ? exp(-MCC_HANDS_LIVING / 100 * ($now - (int)$r['at']) / 86400) : 1));
    $n = $stood - $of($id);
    $gave += $n;
    if ($n > 0 && $of($id) < $keep($id)) {
        $short[] = [$id, $of($id), $keep($id)];
    }
    if ($n < 0 || $n > MCC_CHAPEL_GIVE[1] || $n > $stood * 0.0076) {
        $odd[] = [$id, $stood, $n];
    }
}
$c = $chapel($P);
check($in > 20000 && $c['plate'] === $in && $c['taken'] === $in && $c['given'] === 0, 'it goes round, and what is on it is in the book', [$in, $c]);
check($gave === $in, 'and is what has gone from what they had put by, once living has had its part of wages', [$gave, $in]);
check($odd === [] && $short === [], 'nobody gave more than a very small part, or went under what a life like theirs needs', [$odd, $short]);
check($of($boss) === 50000000 && $of($ids[10]) === 1500 && $of($ids[11]) === 2100, 'whoever has a player in their company is not asked, and nor is anybody who has next to nothing');
check($one('SELECT COUNT(*) FROM `v4_resident_means` WHERE `userid` IN ' . $them) === 0, 'and no player is on the list at all');
$hand = $db->row('SELECT * FROM `v4_resident_means` WHERE `next` = ? AND `at` = ? LIMIT 1', [MCC_HANDS_NEVER, $now]);
check($hand !== null && $hand['saved'] === $hand['worth'], 'the row of a hand is written as their wages are: as of now');
/** Put so much on the plate, for that, spend it, and see where it went: [what it said, by how much savings grew, tills, his vault, pockets, and what is left]. */
$spend = function (string $goes, int $money, array $more = []) use ($db, $has, $chapel, $P, $saved, $one, $now, $all): array {
    $has($P, ['plate' => $money, 'taken' => $money, 'given' => 0, 'goes' => $goes] + $more);
    $db->exec('UPDATE `v4_resident_means` SET `at` = ? WHERE `next` = ?', [time() + 5, MCC_HANDS_NEVER]);      // nothing wears off in the middle of this
    $was = [$saved(), $one('SELECT SUM(`till`) FROM `v4_firms`'), harrow(true)['vault'], $one("SELECT SUM(`money`) FROM `users` WHERE `userid` IN ({$all})")];
    $c = $chapel($P);
    $w = faith_plate_spend($c, faith_chapel_soul($c['preacher']), $now);
    $is = [$saved(), $one('SELECT SUM(`till`) FROM `v4_firms`'), harrow(true)['vault'], $one("SELECT SUM(`money`) FROM `users` WHERE `userid` IN ({$all})")];
    return [$w, ...array_map(fn (int $a, int $b): int => $a - $b, $is, $was), $chapel($P)['plate']];
};
$db->exec('UPDATE `users` SET `hospital` = 40 WHERE `userid` = ?', [$ids[60]]);
$were = $of($ids[60]);
check(($x = $spend('poor', 100001)) === ['poor', 100001, 0, 0, 0, 0], 'to the poor: every dollar, and the odd one too', $x);
check($of($ids[60]) > $were && $of($rich) < 50000001 && $of($boss) === 50000000 && $of($ids[13]) > 0, 'whoever is in hospital first, then those with least, and nobody who owns a company');
check(($x = $spend('poor', 4)) === ['poor', 4, 0, 0, 0, 0], 'four dollars are four people\'s', $x);
$till = $one('SELECT `till` FROM `v4_firms` WHERE `id` = ?', [$free]);
$book = $one('SELECT COALESCE(SUM(`put`), 0) FROM `v4_firm_books` WHERE `firm` = ?', [$free]);
check(($x = $spend('roof', 7777)) === ['roof', 0, 7777, 0, 0, 0] && $one('SELECT `till` FROM `v4_firms` WHERE `id` = ?', [$free]) === $till + 7777 && $one('SELECT `till` FROM `v4_firms` WHERE `id` = ?', [$posted]) === 100, 'to a business: into the till that needs it, and not into one a player works for', $x);
check($one('SELECT COALESCE(SUM(`put`), 0) FROM `v4_firm_books` WHERE `firm` = ?', [$free]) === $book + 7777, 'and it is in the books of the company');
$db->exec("UPDATE `v4_firms` SET `city` = 2 WHERE `id` IN (?, ?)", [$free, $club]);
check(($x = $spend('roof', 5000)) === ['poor', 5000, 0, 0, 0, 0], 'where there is no such business the poor have it', $x);
$db->exec("UPDATE `v4_firms` SET `city` = 1 WHERE `id` IN (?, ?)", [$free, $club]);
check(($x = $spend('owed', 5000)) === ['poor', 5000, 0, 0, 0, 0], 'the Tenants do not give it to a landlord', $x);
$db->exec("UPDATE `v4_faiths` SET `creed` = 'owed' WHERE `id` = 2");
faiths(true);
check(($x = $spend('owed', 5000)) === ['owed', 0, 0, 5000, 0, 0] && $one("SELECT SUM(`money`) FROM `v4_harrow_takes` WHERE `kind` = 'chapel'") === 5000 && isset(MCC_HARROW_KINDS['chapel']), 'the Rent Book do, and he has it in his book under chapels', $x);
$db->exec("UPDATE `v4_faiths` SET `creed` = 'landlord' WHERE `id` = 2");
faiths(true);
check(($x = $spend('feast', 5000)) === ['feast', 0, 0, 0, 0, 5000], 'what is for the feast is kept', $x);
check(($x = $spend('hall', 30000)) === ['hall', 0, 0, 0, 0, 30000] && ($x = $spend('hall', 80000)) === ['hall', 30000, 0, 0, 0, 50000], 'and what is for a poster, up to two of them', $x);
$p = $chapel($P)['preacher'];
$were = $of($p);
check(($x = $spend('purse', 6000)) === ['purse', 6000, 0, 0, 0, 0] && $of($p) === $were + 6000, 'a preacher who helps themselves has all of it', $x);
check(($x = $spend('purse', 6000, ['keeper' => 1])) === ['poor', 6000, 0, 0, 0, 0], 'but not with a player holding the keys', $x);
$has($P, ['keeper' => 0, 'plate' => 0]);
check($spend('poor', 0)[0] === '' && $books() === [], 'an empty plate goes nowhere, and every book adds up', $books());
$stop = '';
try {
    $db->transaction(fn () => faith_plate_out($P, 1));
} catch (RuntimeException $e) {
    $stop = $e->getMessage();
}
check($stop !== '' && $chapel($P)['plate'] === 0 && $chapel($P)['given'] === $chapel($P)['taken'], 'and nothing can be spent that is not on it', $stop);
$same('after the plate');

echo "\n# a day\n";
$has($P, ['day' => 20200101, 'goes' => 'poor', 'plate' => 0, 'taken' => 0, 'given' => 0, 'theme' => '', 'strain' => 0, 'fervour' => 50]);
$db->exec("DELETE FROM `v4_faith_log`");
$w = faith_chapel_turn($P, $now);
$c = $chapel($P);
check(preg_match('/^plate:poor sermon:(\w+)$/', $w, $m) === 1 && $c['theme'] === $m[1] && isset(MCC_CHAPEL_THEMES[$m[1]]) && isset(MCC_CHAPEL_GOES[$c['goes']]) && $c['taken'] > 0 && $c['plate'] === 0 && $c['given'] === $c['taken'], 'the plate goes round, and there is a sermon', [$w, $c]);
check(count($say($P, 'plate')) === 1 && count($say($P, 'sermon')) === 1 && $c['next'] === $now + MCC_CHAPEL_SOON && $c['day'] === faith_chapel_day($now), 'both are talked about, and the rest of it comes a little later', $say($P, 'sermon'));
$w = faith_chapel_turn($P, $now + 900);
check(!str_contains($w, 'sermon') && $chapel($P)['taken'] === $c['taken'] && $chapel($P)['next'] === $now + 900 + MCC_CHAPEL_EVERY, 'once a day', $w);
$w = faith_chapel_turn($P, $now + 86400);
check(str_contains($w, 'sermon') && $chapel($P)['theme'] !== $c['theme'], 'and tomorrow it is about something else', [$w, $c['theme']]);
$p = faith_chapel_soul($c['preacher']);
check(faith_sermon_pick($c, $p, $now) === faith_sermon_pick($c, $p, $now) && faith_plate_idea($c, $p, $now) === faith_plate_idea($c, $p, $now), 'asked twice, they say the same');
check(faith_sermon_pick(['keeper' => 1, 'theme' => 'river'] + $c, $p, $now) === 'river', 'a player with the keys says what it is about');
$db->exec('DELETE FROM `v4_faith_players`');
$db->insert('v4_faith_players', ['userid' => 2, 'faith' => 2, 'chapel' => $P, 'standing' => MCC_PEW_KEEPER, 'lit' => living_day($now), 'joined' => $now]);
$has($P, ['keeper' => 2, 'theme' => 'river', 'goes' => 'feast', 'day' => 20200101]);
$w = faith_chapel_turn($P, $now + 600);
$x = $chapel($P);
check($w === 'plate:feast sermon:river' && $x['keeper'] === 2 && $x['theme'] === 'river' && $x['goes'] === 'feast' && $x['plate'] > 0, 'and where the plate goes, and the turn leaves it at that', [$w, $x]);
$has($P, ['day' => 20200101]);
faith_chapel_turn($P, $now + 20 * 86400);
check($chapel($P)['keeper'] === 0, 'keys that nobody uses are handed in');
$db->exec('DELETE FROM `v4_faith_players`');
$creeds = $many = [];
foreach (array_keys(faith_creeds()) as $i => $creed) {
    $db->exec('UPDATE `v4_faiths` SET `creed` = ? WHERE `id` = 2', [$creed]);
    faiths(true);
    $k = '';
    for ($d = 0; $d < 120; $d++) {
        $k = faith_sermon_pick(['theme' => $k] + $c, $p, $now + $d * 86400);
        $many[$k] = true;
        $creeds[$creed][$k] = ($creeds[$creed][$k] ?? 0) + 1;
    }
    arsort($creeds[$creed]);
}
$db->exec("UPDATE `v4_faiths` SET `creed` = 'landlord' WHERE `id` = 2");
faiths(true);
check(count($many) >= 10 && !array_filter($creeds, fn (array $t, string $k): bool => (MCC_CHAPEL_THEMES[array_key_first($t)][3][$k] ?? 0) < 4, ARRAY_FILTER_USE_BOTH) && min(array_map('count', $creeds)) >= 4, 'every creed has what it likes best to hear, and none hears nothing else', $creeds);
$goes = [];
foreach (['sly', 'kind'] as $temper) {
    foreach (array_slice($ids, 0, 400) as $id) {
        $k = faith_plate_idea(['id' => $id] + $c, ['userid' => $id, 'temper' => $temper], $now);
        $goes[$temper][$k] = ($goes[$temper][$k] ?? 0) + 1;
    }
}
check($goes['sly']['purse'] > 100 && ($goes['kind']['purse'] ?? 0) < 30 && $goes['kind']['poor'] > 80 && isset($goes['kind']['hall'], $goes['kind']['roof'], $goes['kind']['feast']) && !isset($goes['kind']['owed']), 'somebody sly helps themselves, and somebody kind hardly ever', $goes);

echo "\n# how full of themselves\n";
$mood = fn (array $x, int $n = 90, int $felt = 0): array => faith_chapel_mood($x + ['fervour' => 50, 'theme' => 'train', 'foe' => 0, 'goes' => 'poor'], $p, $n, $felt);
check($mood([], 90, 40)[0] > $mood([], 90, -40)[0] && $mood([], 400)[0] >= $mood([], 9)[0] && $mood(['theme' => 'foe'])[0] > $mood(['theme' => 'plate'])[0], 'good news, a full room and a sermon on people who are wrong are all good for it');
check($mood(['theme' => 'foe'])[1] > $mood(['theme' => 'kettle'])[1] && $mood([], 400)[1] > $mood([], 90)[1] && $mood(['goes' => 'purse'])[1] > $mood([])[1], 'a crowd, a hand in the plate and a hot sermon are not good for the peace, and a cup of tea is');
$f = 100;
for ($i = 0; $i < 40; $i++) {
    $f = $mood(['fervour' => $f])[0];
}
$g = 0;
for ($i = 0; $i < 40; $i++) {
    $g = $mood(['fervour' => $g])[0];
}
check($f === $g && $f > 20 && $f < 80, 'left alone it settles, and in the same place from above and from below', [$f, $g]);

echo "\n# a feast\n";
$has($P, ['feast' => $now, 'plate' => 9000, 'taken' => 9000, 'given' => 0, 'goes' => 'feast', 'fervour' => 50, 'strain' => 20, 'day' => faith_chapel_day($now)]);
$till = $one('SELECT `till` FROM `v4_firms` WHERE `id` = ?', [$club]);
$w = faith_chapel_turn($P, $now + 1800);
$c = $chapel($P);
check($w === 'feast' && $c['plate'] === 0 && $c['given'] === 9000 && $one('SELECT `till` FROM `v4_firms` WHERE `id` = ?', [$club]) === $till + 9000, 'the plate is spent on it, with whoever in the city can cook', [$w, $c]);
check($c['feast'] >= $now + 9 * 86400 && $c['feast'] <= $now + 17 * 86400 && $c['fervour'] > 52 && $c['strain'] < 16 && $one("SELECT COUNT(*) FROM `v4_faith_events` WHERE `kind` = 'feast' AND `chapel` = ?", [$P]) === 1, 'everybody feels better for it, and the next is in a week or two', $c);
check(count($say($P, 'feast')) === 1 && stripos($say($P, 'feast')[0], faith_feast_name($c)) !== false, 'and it has a name', $say($P, 'feast'));
$days = [];
for ($i = 0; $i < 60; $i++) {
    $days[(faith_feast_next($i, $now) - $now) / 86400] = true;
}
ksort($days);
check(array_keys($days) === range(MCC_CHAPEL_FEAST[0], MCC_CHAPEL_FEAST[1]), 'nine to sixteen days, whichever chapel it is', array_keys($days));

echo "\n# a parting\n";
$wipe();
$hold($ids, 1);
$db->exec("UPDATE `v4_residents` SET `temper` = 'proud' WHERE `userid` IN (" . implode(', ', array_slice($ids, 20, 40)) . ')');
$S = faith_chapel_open(1, 1, $ids[5], 'The Big Room', $now);
$has($S, ['foe' => 0, 'strain' => 89, 'day' => faith_chapel_day($now), 'feast' => $now + 9 * 86400]);
faith_chapel_turn($S, $now + 60);
check(count(faiths(true)) === 3, 'up to a point they put up with each other');
$has($S, ['foe' => 0, 'strain' => 95]);
$n = $one('SELECT COUNT(*) FROM `v4_believers` WHERE `chapel` = ?', [$S]);
$w = faith_chapel_turn($S, $now + 120);
$new = array_values(array_filter(faiths(true), fn (array $f): bool => $f['id'] > 3))[0] ?? null;
$N = array_values(array_filter(faith_chapels(true), fn (array $c): bool => $c['faith'] === ($new['id'] ?? 0)))[0] ?? null;
$left = $one('SELECT COUNT(*) FROM `v4_believers` WHERE `chapel` = ?', [$S]);
check($w === 'splits' && $new !== null && $new['parent'] === 1 && $N !== null && $N['city'] === 1 && $N['preacher'] === $new['prophet'] && in_array($new['prophet'], array_slice($ids, 20, 40), true), 'then somebody proud walks out, begins a faith and has a room by the evening', [$w, $new, $N]);
check($left + $N['souls'] === $n && $N['souls'] >= $n * 0.19 && $N['souls'] <= $n * 0.41 && $new['souls'] === $N['souls'], 'with a fifth to two fifths of them, and nobody is lost on the way', [$n, $left, $N['souls']]);
check($chapel($S)['strain'] < 40 && $chapel($S)['preacher'] === $ids[5] && $one("SELECT `weight` FROM `v4_faith_log` WHERE `kind` = 'splits'") === 3 && str_contains($say($S, 'splits')[0], $new['name']), 'the old one is quieter for it, and the whole country hears', $say($S, 'splits'));
check(isset(faith_creeds()[$new['creed']]) && strlen($new['line']) > 10 && preg_match('/^The [A-Z][A-Za-z -]+$/', $new['name']) === 1 && $new['colour'] !== faiths()[1]['colour'], 'it has a name, a line and a colour of its own', $new);
$hold(array_slice($ids, 300, 30), 2);
$hold(array_slice($ids, 330, 30), 3);
faith_chapel_open(2, 1, 0, '', $now);
faith_chapel_open(3, 1, 0, '', $now);
$has($S, ['foe' => 0, 'strain' => 95]);
$db->exec('DELETE FROM `v4_resident_sway`');
sway_give($ids[5], 50);
$w = faith_chapel_turn($S, $now + 180);
check($w === 'falls:strain' && count(faiths(true)) === 4 && $chapel($S)['preacher'] !== $ids[5] && $chapel($S)['preacher'] > 0 && $chapel($S)['strain'] < 40 && sway_of($ids[5]) === 50 - MCC_CHAPEL_SWAY['falls'], 'where there is no room to walk out to, the preacher goes instead', [$w, sway_of($ids[5])]);

echo "\n# a preacher who falls\n";
$who = $chapel($S)['preacher'];
$has($S, ['foe' => 0, 'strain' => 0, 'fervour' => 10, 'pulpit_at' => $now - 9 * 86400]);
$w = faith_chapel_turn($S, $now + 240);
check($w === 'falls:deaf' && $chapel($S)['preacher'] !== $who, 'one nobody listens to is asked to stop', $w);
$who = $chapel($S)['preacher'];
$at = 0;
for ($t = $now + 3600; $t < $now + 40 * 3600 && $at === 0; $t += 3600) {      // some hour of these somebody counts it
    $at = faith_pick("found/{$S}/{$who}/" . intdiv($t, 3600), 100) < 5 ? $t : 0;
}
for (; $at === 0; $t += 3600) {
    $at = faith_pick("found/{$S}/{$who}/" . intdiv($t, 3600), 100) < 5 ? $t : 0;
}
$db->exec('DELETE FROM `v4_resident_sway`');
sway_give($who, 50);
$row = ['strain' => 0, 'fervour' => 60, 'pulpit_at' => $now - 9 * 86400, 'goes' => 'purse', 'given' => 5000, 'taken' => 5000, 'day' => faith_chapel_day($at), 'feast' => $at + 9 * 86400];
$has($S, ['foe' => 0, 'keeper' => 1] + $row);
faith_chapel_rest($chapel($S), faith_chapel_soul($who), 200, $at);
check($chapel($S)['preacher'] === $who, 'whoever only has the plate while a player has the keys has nothing to be found out about');
$has($S, ['foe' => 0, 'keeper' => 0] + $row);
$w = implode(' ', faith_chapel_rest($chapel($S), faith_chapel_soul($who), 200, $at));
check($w === 'falls:shame' && $chapel($S)['preacher'] !== $who && $chapel($S)['goes'] !== '' && sway_of($who) === 50 - MCC_CHAPEL_SWAY['shame'] && $one("SELECT COUNT(*) FROM `v4_faith_events` WHERE `kind` = 'shame' AND `chapel` = ?", [$S]) === 1 && $one("SELECT MAX(`weight`) FROM `v4_faith_log` WHERE `kind` = 'shame'") === 3, 'one with a hand in the plate is found out, and it is all over the country', [$w, sway_of($who)]);
$who = $chapel($S)['preacher'];
$db->exec('DELETE FROM `v4_resident_sway`');
sway_give($who, 50);
$db->exec('DELETE FROM `v4_king_patrons`');
$db->insert('v4_king_patrons', ['userid' => 2, 'climber' => $who, 'since' => time()]);
$backed = (bool)string_backed([$who]);
faith_chapel_falls($chapel($S), faith_chapel_soul($who), 'shame', $now + 9000);
check($backed && sway_of($who) === 50 && $chapel($S)['preacher'] !== $who, 'one a player stands behind loses the pulpit, and not a point of what that player has paid for', [$backed, sway_of($who)]);
$db->exec('DELETE FROM `v4_king_patrons`');

echo "\n# a feud\n";
$wipe();
$hold(array_slice($ids, 0, 100), 1, 60);
$hold(array_slice($ids, 100, 100), 2, 60);
$hold(array_slice($ids, 90, 10), 1, 30);                 // who never minded much
$hold(array_slice($ids, 190, 10), 2, 30);
$X = faith_chapel_open(1, 1, $ids[5], 'The North Room', $now);
$Y = faith_chapel_open(2, 1, $ids[105], 'The South Room', $now);
$move(array_slice($ids, 300, 20), 2);
$hold(array_slice($ids, 300, 20), 1);
$Z = faith_chapel_open(1, 2, 0, 'The Far Room', $now);
check(!faith_feud_start($X, $Z, 'hymns', $now) && !faith_feud_start($X, $X, 'hymns', $now), 'nobody falls out with a chapel in another city, or with their own');
check(faith_feud_start($Y, $X, 'bench', $now) && $chapel($X)['foe'] === $Y && $chapel($Y)['foe'] === $X && !faith_feud_start($X, $Y, 'hymns', $now) && $one("SELECT COUNT(*) FROM `v4_faith_events` WHERE `kind` = 'feud'") === 2, 'two in one city do, once, and both of them feel it');
check(count($say($Y, 'feud')) === 1 && str_contains($say($Y, 'feud')[0], 'The South Room') && str_contains($say($Y, 'feud')[0], 'The North Room'), 'and the city knows what over', $say($Y, 'feud'));
$over = faith_feud_ends($X, $Y, $now);
check($over === faith_feud_ends($Y, $X, $now) && $over >= $now + 3 * 86400 && $over <= $now + 6 * 86400, 'for three to six days');
$money = [$saved(), $one("SELECT SUM(`money`) FROM `users` WHERE `userid` IN ({$all})"), $one('SELECT SUM(`plate`) FROM `v4_chapels`')];
$score = [$X => 0, $Y => 0];
for ($t = $now + 21600; $t < $over; $t += 21600) {
    foreach ([$X, $Y] as $id) {
        $score[$id] += faith_feud_turn($chapel($id), $t) === 'scores' ? 1 : 0;
    }
}
check($score[$X] + $score[$Y] > 4 && $chapel($X)['score'] === $score[$X] && $chapel($Y)['score'] === $score[$Y] && count($say($X, 'scores')) === $score[$X], 'one of them has the better of it nearly every time', $score);
$has($X, ['score' => 9, 'strain' => 30, 'fervour' => 50]);
$has($Y, ['score' => 3, 'strain' => 30, 'fervour' => 50]);
$db->exec('DELETE FROM `v4_resident_sway`');
sway_give($ids[105], 50);
check(faith_feud_turn($chapel($Y), $over) === 'ends' && $chapel($X)['foe'] === 0 && $chapel($Y)['foe'] === 0 && $chapel($Y)['foe_why'] === '', 'when its time is up it is over for both');
check($one('SELECT COUNT(*) FROM `v4_believers` WHERE `chapel` = ?', [$X]) === 110 && $one('SELECT COUNT(*) FROM `v4_believers` WHERE `chapel` = ? AND `belief` < 50', [$Y]) === 0 && $one('SELECT COUNT(*) FROM `v4_believers` WHERE `faith` = 1 AND `chapel` = ?', [$X]) === 110, 'those of the other side who never minded much go over to whoever won', $one('SELECT COUNT(*) FROM `v4_believers` WHERE `chapel` = ?', [$X]));
check(sway_of($ids[5]) === MCC_CHAPEL_SWAY['won'] && sway_of($ids[105]) === 50 - MCC_CHAPEL_SWAY['lost'] && str_contains($say($X, 'peace')[0], 'North'), 'one preacher is somebody for it, and the other is less of one', [sway_of($ids[5]), sway_of($ids[105])]);
check($money === [$saved(), $one("SELECT SUM(`money`) FROM `users` WHERE `userid` IN ({$all})"), $one('SELECT SUM(`plate`) FROM `v4_chapels`')] && $one("SELECT COUNT(*) FROM `users` WHERE `hospital` > 0 AND `userid` IN ({$all})") === 0, 'not a dollar has moved, and nobody is hurt');
check(!faith_feud_look($chapel($X), $over + 3600), 'they are tired of it for a while');
$t = $over + MCC_CHAPEL_PEACE + 3600;
$has($X, ['strain' => 60, 'theme' => 'foe']);
for ($i = 0; $i < 100 && !faith_feud_look($chapel($X), $t + $i * 21600); $i++);
check($i < 100 && $chapel($X)['foe'] === $Y && $chapel($X)['foe_why'] === 'words', 'and then somebody says something in a sermon', $i);
faith_chapel_close($Y, 'sent', $t);
check($chapel($X)['foe'] === 0 && count($say($X, 'peace')) === 2, 'when one of the two shuts, that is the end of it');
$same('after feuds and partings');

echo "\n# the doors shut\n";
$db->exec("INSERT INTO `v4_faith_players` (`userid`, `faith`, `chapel`, `standing`) VALUES (2, 1, {$X}, 9)");
$put($ids[5], 100);
$has($X, ['plate' => 12345, 'taken' => 12345, 'given' => 0]);
$db->exec('UPDATE `v4_resident_means` SET `at` = ?', [time() + 5]);
$was = $saved();
faith_chapel_close($X, 'sent', $t);
$c = $chapel($X);
check($c['ended'] === $t && $c['plate'] === 0 && $c['given'] === 12345 && $saved() === $was + 12345 && $c['preacher'] === 0 && $c['foe'] === 0, 'what is on the plate goes to the poor first', $c);
check($one('SELECT COUNT(*) FROM `v4_believers` WHERE `chapel` = ?', [$X]) === 0 && $one('SELECT COUNT(*) FROM `v4_believers` WHERE `faith` = 1') >= 110, 'they believe what they believed, and have nowhere to sit');
check($db->row('SELECT `faith`, `chapel`, `standing` FROM `v4_faith_players` WHERE `userid` = 2') == ['faith' => 1, 'chapel' => 0, 'standing' => 9], 'and so does a player');
faith_chapel_close($X, 'sent', $t);
check(count($say($X, 'shuts')) === 1 && faith_chapel_turn($X, $t) === '' && faith_chapel_turn(99999, $t) === '', 'it shuts once, and has no more turns');
$db->exec('UPDATE `v4_believers` SET `chapel` = 0 WHERE `chapel` = ? AND `userid` NOT IN (?, ?)', [$Z, $ids[300], $ids[301]]);
check(faith_chapel_turn($Z, $now + 86400) !== 'shuts' && faith_chapel_turn($Z, $now + 4 * 86400) === 'shuts', 'one with hardly anybody in it shuts by itself, once it has had a few days');
$W = faith_chapel_open(1, 3, 0, 'The Empty Room', $now);
$has($W, ['plate' => 700, 'taken' => 700]);
$was = harrow(true)['vault'];
faith_chapel_close($W, 'over', $now);
check($W > 0 && $chapel($W)['plate'] === 0 && harrow(true)['vault'] === $was + 700 && $books() === [], 'in a city without a soul in it there is still a landlord', $books());
$db->exec('DELETE FROM `v4_faith_players`');

echo "\n# a city with no more rooms\n";
$wipe();
$pews = [];
foreach ([1, 2, 3] as $i => $f) {
    $hold(array_slice($ids, 100 * $i, 100), $f);
    $pews[$f] = faith_chapel_open($f, 1, $ids[100 * $i], '', $now);
}
$sect = faith_new('The Late Kettle', 'waits', 'It boils when it boils.', '#c96f4a', 3, 0);
$hold(array_slice($ids, 300, 20), $sect);
$late = faith_chapel_open($sect, 1, $ids[300], '', $now);
$db->exec('INSERT INTO `v4_faith_players` (`userid`, `faith`, `chapel`, `standing`) VALUES (2, ?, ?, 9)', [$sect, $late]);
faith_chapels(true);
check($late > 0 && faith_chapel_home(faith_chapel_get($pews[1]), $now) === 0 && $chapel($late)['ended'] === 0, 'somebody who walked out this month is not going back');
$has($late, ['began' => $now - 30 * 86400, 'keeper' => 2]);
faith_chapels(true);
check(faith_chapel_home(faith_chapel_get($pews[1]), $now) === 0, 'nor while a player has the keys');
$has($late, ['keeper' => 0, 'plate' => 600, 'taken' => 600, 'given' => 0]);
$poor = array_slice($ids, 301, 19);
foreach ($ids as $id) {
    $put($id, in_array($id, $poor, true) ? 100 : 5000);
}
faith_chapels(true);
$was = array_sum(array_map($of, $poor));
check(faith_chapel_home(faith_chapel_get($pews[1]), $now) === $late && $one('SELECT COUNT(*) FROM `v4_believers` WHERE `faith` = 3 AND `chapel` = ?', [$pews[3]]) === 120 && $one('SELECT COUNT(*) FROM `v4_believers` WHERE `faith` = ?', [$sect]) === 0
    && $one('SELECT `ended` FROM `v4_faiths` WHERE `id` = ?', [$sect]) === $now && !isset(faiths()[$sect]) && $books() === [], 'an old one goes home, every one of them, and there is a room to let', $db->all('SELECT `faith`, `chapel`, COUNT(*) AS `n` FROM `v4_believers` GROUP BY `faith`, `chapel`'));
check($db->row('SELECT `faith`, `chapel`, `standing` FROM `v4_faith_players` WHERE `userid` = 2') == ['faith' => 3, 'chapel' => 0, 'standing' => 9] && faith_chapel_home(faith_chapel_get($pews[1]), $now) === 0, 'a player keeps their standing, with those they went home to, and nobody else is sent home while there is room');
check(array_sum(array_map($of, $poor)) === $was + 600 && $chapel($late)['plate'] === 0, 'and what was on the plate went to their own poor', array_sum(array_map($of, $poor)) - $was);
$has($pews[2], ['goes' => 'purse']);
$db->exec('UPDATE `v4_faith_players` SET `faith` = 2, `chapel` = ?, `standing` = ?, `lit` = ? WHERE `userid` = 2', [$pews[2], MCC_PEW_KEEPER, living_day($now)]);
$why = pew_keep(2, $now);
$who = $chapel($pews[2])['preacher'];
check($why === null && $chapel($pews[2])['keeper'] === 2 && $chapel($pews[2])['goes'] === 'poor', 'whoever takes the keys does not take over where the preacher was sending the plate', [$why, $chapel($pews[2])]);
$has($pews[2], ['goes' => 'feast']);
$new = current(array_filter(array_slice($ids, 201, 60), fn (int $id): bool => faith_plate_idea($chapel($pews[2]), faith_chapel_soul($id), $now) !== 'feast'));
check($new > 0 && faith_chapel_pulpit($pews[2], $new, $now) && $chapel($pews[2])['goes'] === 'feast', 'and a new preacher leaves the plate where the keeper has it', $chapel($pews[2]));
$db->exec('DELETE FROM `v4_faith_players`');
$has($pews[2], ['keeper' => 0]);

echo "\n# a preacher who is only away\n";
$who = $chapel($pews[1])['preacher'];
$turn = function (int $at) use ($pews, $has): string { $has($pews[1], ['next' => 0, 'feast' => $at + 9 * 86400, 'strain' => 0]); return faith_chapel_turn($pews[1], $at); };
$db->exec("INSERT INTO `v4_nation_war_people` (`war`, `userid`, `kind`, `side`, `from_city`, `state`, `at`) VALUES (99999, ?, 'v', 'a', 1, 0, ?)", [$who, $now]);
$did = $turn($now + 86400);
check($chapel($pews[1])['preacher'] === $who && !str_contains($did, 'sermon') && !str_contains($did, 'rises'), 'one who is called up keeps the pulpit, and there is no sermon', $did);
$db->exec('DELETE FROM `v4_nation_war_people` WHERE `war` = 99999');
$db->exec('INSERT INTO `v4_act_folk` (`act`, `userid`, `state`, `from_city`, `to_city`) VALUES (99999, ?, 2, 1, 2)', [$who]);
$move([$who], 2);
$did = $turn($now + 2 * 86400);
check($chapel($pews[1])['preacher'] === $who && !str_contains($did, 'sermon'), 'nor from one who has been taken to another city for the time being', $did);
$db->exec('DELETE FROM `v4_act_folk` WHERE `act` = 99999');
$move([$who], 1);
check(str_contains($did = $turn($now + 3 * 86400), 'sermon') && $chapel($pews[1])['preacher'] === $who, 'who has a good deal to say on coming back', $did);
$move([$who], 2);
check(str_contains($did = $turn($now + 4 * 86400), 'rises') && $chapel($pews[1])['preacher'] !== $who, 'and one who has moved has moved', $did);
$move([$who], 1);

echo "\n# clout, and a ballot\n";
[$who, $foe, $lead] = [$ids[150], $ids[390], $ids[151]];
$db->exec('DELETE FROM `v4_resident_sway`');
$ballot = fn (int $id): int => $db->exec("INSERT INTO `v4_hall_candidates` (`week`, `userid`, `city`, `pledge`, `policy`, `deposit`, `at`, `party`) VALUES (?, ?, 1, 'A pledge.', 'steady', 0, ?, '')", [hall_next_week($now), $id, $now]);
$ballot($who);
$ballot($foe);
faith_chapel_pulpit($pews[1], $who, $now);
check(sway_of($who) === MCC_CHAPEL_SWAY['rises'], 'a pulpit is worth something against residents');
$db->exec('INSERT INTO `v4_king_patrons` (`userid`, `climber`, `since`) VALUES (2, ?, ?)', [$foe, $now]);
faith_chapel_pulpit($pews[1], $lead, $now);
faith_chapel_pulpit($pews[1], $who, $now);
$has($pews[1], ['day' => 0, 'foe' => 0, 'goes' => 'poor']);
faith_chapel_morning($chapel($pews[1]), faith_chapel_soul($who), 100, $now);
check(sway_of($who) === MCC_CHAPEL_SWAY['rises'], 'and nothing, with a full room, against somebody a player stands behind', sway_of($who));
faith_feud_start($pews[1], $pews[2], 'hymns', $now - 30 * 86400);
$has($pews[1], ['score' => 9]);
faith_chapels(true);
$over = faith_feud_turn($chapel($pews[1]), $now);
check($over === 'ends' && sway_of($who) === MCC_CHAPEL_SWAY['rises'], 'nor for having won a feud', [$over, sway_of($who)]);
check(faith_sides([$who, $foe], false) === [], 'and what people believe does not count on that ballot either');
$db->exec('DELETE FROM `v4_king_patrons`');
check(count(faith_sides([$who, $foe], false)) > 0, 'as it does on any other');
$db->exec('DELETE FROM `v4_hall_candidates`');

echo "\n# City Hall\n";
$wipe();
$wed = strtotime('wednesday 12:00', strtotime('next monday'));
$week = hall_next_week($wed);
$set['engine_hall_residents'] = '2000-W01';
$hopes = array_values(array_filter($ids, fn (int $id): bool => $drive($id) >= 70));
$dull = array_values(array_filter($ids, fn (int $id): bool => $drive($id) < 40));
$who = $hopes[0];
$flock = [$who, ...array_slice(array_values(array_diff($ids, [$who])), 0, 99)];
$hold($flock, 1);
$H = faith_chapel_open(1, 1, $who, 'The Hall Room', $wed);
$don = function (int $id) use ($db, $wed): void {
    $db->exec('DELETE FROM `v4_hall_terms`');
    if ($id > 0) {
        $db->exec("INSERT INTO `v4_hall_terms` (`city`, `week`, `userid`, `promise`, `policy`, `soul`, `party`, `score`, `outof`, `tax`) VALUES (1, ?, ?, 'steady', 'steady', '', '', 50, 100, 5)", [turf_week(), $id]);
    }
    hall_state(true);
};
$poster = fn (int $id, string $party = '', int $city = 1): int => $db->exec("INSERT INTO `v4_hall_candidates` (`week`, `userid`, `city`, `pledge`, `policy`, `deposit`, `at`, `party`) VALUES (?, ?, ?, 'A pledge.', 'steady', 0, ?, ?)", [$week, $id, $city, $wed, $party]);
$up = fn (int $id): ?array => $db->row('SELECT * FROM `v4_hall_candidates` WHERE `week` = ? AND `userid` = ?', [$week, $id]);
$stand = function (int $n = 100, ?int $at = null) use ($chapel, $H, $wed): bool {
    $c = $chapel($H);
    return faith_hall_stand($c, faith_chapel_soul($c['preacher']), $n, $at ?? $wed);
};
$has($H, ['goes' => 'hall']);
$db->exec('UPDATE `users` SET `money` = 40000 WHERE `userid` = ?', [$who]);
check(!$stand(39), 'a chapel of thirty-nine does not think so');
$don(2);
check(!$stand() && $up($who) === null, 'nobody preaches their way into an office a player has');
$don(0);
$poster(3);
check(!$stand() && $up($who) === null, 'or stands against a player');
$db->exec('DELETE FROM `v4_hall_candidates`');
$db->exec("INSERT INTO `v4_king_patrons` (`userid`, `climber`, `since`) VALUES (2, ?, ?)", [$ids[398], $wed]);
$poster($ids[398]);
check(!$stand() && $up($who) === null, 'or against somebody a player stands behind');
$db->exec('DELETE FROM `v4_hall_candidates`');
$don($ids[398]);
check(!$stand() && $up($who) === null, 'who may be Don already');
$db->exec('DELETE FROM `v4_king_patrons`');
$don(0);
// an election called for today: the poster is for that one, by its own hours, and a player on either ballot is a player
$db->exec("INSERT INTO `v4_strings` (`id`, `kind`, `phase`, `began`, `next`, `ends`) VALUES (77, 'snap', 'polls', ?, ?, ?)", [$wed - 60, $wed, $wed + 3600]);
$set['engine_hall_snap'] = '77:' . ($wed - 60) . ':' . ($wed + 1800) . ':' . ($wed + 3600) . ':1,2';
$poster(3);
check(!$stand(), 'nor today, with a player up for next week');
$db->exec('DELETE FROM `v4_hall_candidates`');
$db->exec("INSERT INTO `v4_hall_candidates` (`week`, `userid`, `city`, `pledge`, `policy`, `deposit`, `at`, `party`) VALUES ('S0000077', 3, 1, 'A pledge.', 'steady', 0, ?, '')", [$wed]);
check(!$stand(), 'nor against one who is up today');
$db->exec('DELETE FROM `v4_hall_candidates`');
check(!$stand(100, $wed + 1801), 'nor when the posters for today are all up');
check($stand() && $db->value('SELECT `week` FROM `v4_hall_candidates` WHERE `userid` = ?', [$who]) === 'S0000077', 'otherwise it is today that they stand', $db->all('SELECT * FROM `v4_hall_candidates`'));
$set['engine_hall_snap'] = '';
$db->exec('DELETE FROM `v4_strings` WHERE `id` = 77');
$db->exec("DELETE FROM `v4_faith_log` WHERE `kind` = 'stands'");
$db->exec('UPDATE `users` SET `money` = 40000 WHERE `userid` = ?', [$who]);
$db->exec('DELETE FROM `v4_hall_candidates`');
check(!$stand(100, strtotime('sunday 12:00', $wed)), 'or puts one up when they are all up');
$db->exec('UPDATE `users` SET `level` = 4 WHERE `userid` = ?', [$who]);
check(!$stand(), 'and the rules for anybody are the rules for them');
$db->exec('UPDATE `users` SET `level` = 45, `jail` = 30 WHERE `userid` = ?', [$who]);
check(!$stand(), 'nobody stands from a cell');
$db->exec('UPDATE `users` SET `jail` = 0 WHERE `userid` = ?', [$who]);
$don($ids[399]);
check($stand() && ($row = $up($who)) !== null && (int)$row['deposit'] === MCC_HALL_DEPOSIT && $one('SELECT `money` FROM `users` WHERE `userid` = ?', [$who]) === 40000 - MCC_HALL_DEPOSIT, 'otherwise there is a poster, and the deposit is their own', $up($who));
check(count($say($H, 'stands')) === 1 && !$stand(), 'the flock are told, and there is one poster', $say($H, 'stands'));
$db->exec('DELETE FROM `v4_hall_candidates`');
$db->exec('UPDATE `users` SET `money` = 5000 WHERE `userid` = ?', [$who]);
$has($H, ['goes' => 'hall', 'plate' => 19999, 'taken' => 19999, 'given' => 0]);
check(!$stand() && $chapel($H)['plate'] === 19999 && $one('SELECT `money` FROM `users` WHERE `userid` = ?', [$who]) === 5000, 'a dollar short is short, and nothing is spent');
$has($H, ['goes' => 'hall', 'plate' => 21000, 'taken' => 21000, 'given' => 0]);
check($stand() && $chapel($H)['plate'] === 1000 && $chapel($H)['given'] === 20000 && $one('SELECT `money` FROM `users` WHERE `userid` = ?', [$who]) === 0 && $books() === [], 'a chapel that has saved for it makes up what is missing, and only that', $chapel($H));
$db->exec('DELETE FROM `v4_hall_candidates`');
$has($H, ['goes' => 'poor', 'plate' => 21000, 'taken' => 21000, 'given' => 0]);
$db->exec('UPDATE `users` SET `money` = 5000 WHERE `userid` = ?', [$who]);
check(!$stand() && $chapel($H)['plate'] === 21000, 'and one that has saved for something else does not');
$has($H, ['preacher' => $dull[0]]);
$move([$dull[0]], 1);
$hold([$dull[0]], 1);
$db->exec('UPDATE `users` SET `money` = 40000 WHERE `userid` = ?', [$dull[0]]);
$has($H, ['goes' => 'hall']);
check(!$stand() && !faith_hall_wants(faith_chapel_soul($dull[0])), 'somebody who does not want to be anybody does not stand');

echo "\n# what a pew is worth at the ballot\n";
$has($H, ['preacher' => $who]);
$hold($flock, 1);
$db->exec("UPDATE `v4_believers` SET `chapel` = {$H} WHERE `faith` = 1");
$rest = array_values(array_diff($ids, $flock));
$hold(array_slice($rest, 0, 100), 2);
$J = faith_chapel_open(2, 1, $rest[0], 'The Other Room', $wed);
$move(array_slice($rest, 100, 50), 1);
$hold(array_slice($rest, 100, 50), 1);                   // the same faith, and no pew
faith_feud_start($H, $J, 'hymns', $wed);
$q = $db->num_queries;
$s = faith_sides([$who, $rest[0], $rest[160]], false);
check($db->num_queries - $q === 2 && array_keys($s) == array_intersect(array_keys($s), [$who, $rest[0]]) && count($s) === 2, 'two questions, one of them whether a player stands behind any of them, and nothing for a candidate who holds with nothing', $s);
check(faith_sides([$who, 2], true) === [] && faith_sides([], false) === [], 'with a player on the ballot there is none of it');
$sums = fn (int $id): array => array_map('intval', $db->row("SELECT SUM({$s[$id]}) AS `n`, MAX({$s[$id]}) AS `most`, MIN({$s[$id]}) AS `least` FROM `v4_residents` AS `r` LEFT JOIN `v4_believers` AS `fb` ON `fb`.`userid` = `r`.`userid` WHERE `r`.`state` = 1"));
check(($x = $sums($who)) === ['n' => 100 * 6 + 50 * 3 - 100 * 4, 'most' => 6, 'least' => -4], 'their own chapel is worth six to them, their faith three, and the one across the road minus four', $x);
$poster($who);
$poster($rest[0]);
$db->exec("UPDATE `v4_believers` SET `faith` = 1, `chapel` = {$H} WHERE `userid` <> ?", [$rest[0]]);      // a town with one chapel in it, and one man from the other
$votes = function () use ($db, $week, $wed): array {
    $db->exec('DELETE FROM `v4_hall_votes` WHERE `week` = ?', [$week]);
    $race = hall_poll_city(1, $wed + 3 * 86400);
    return $race;
};
$with = $votes();
$db->exec('UPDATE `v4_believers` SET `faith` = 0, `chapel` = 0');
$without = $votes();
check(($with[$who] ?? 0) > ($without[$who] ?? 0) + 10 && array_sum($without) > 50, 'and the count at the Hall comes out differently for it', [$with, $without]);
$same('after an election');

echo "\n# an ordinary crowd\n";
$wipe();
[$trades, $tempers] = [array_keys(resident_words()['trades']), array_keys(resident_words()['tempers'])];
/** Six thousand of every kind, who look round so many times with this happening each time: how many in a hundred hold with what. */
$crowd = function (array $was, int $rounds, array $news = []) use ($trades, $tempers): array {
    $n = [];
    for ($k = 0; $k < $rounds; $k++) {
        $all = faiths();
        foreach ($all as $f => $row) {
            $all[$f]['souls'] = count(array_keys(array_column($was, 0), $f, true));
        }
        $doubt = faith_doubt($all, count(array_keys(array_column($was, 0), 0, true)));
        $e = array_map(fn (string $kind): array => ['kind' => $kind, 'at' => 5, 'city' => 0, 'faith' => 0, 'chapel' => 0, 'size' => $kind === 'flood' ? 200 : 80], $news);
        $pull = array_map(fn (array $f): int => faith_felt($e, $f['creed'], 1, 0, 0), $all);
        for ($i = 0; $i < 6000; $i++) {
            [$has, $lean] = $was[$i] ?? [0, 0];
            $lean = $has > 0 ? max(-40, min(40, $lean - (int)round($lean / 5) + $pull[$has])) : 0;
            $r = ['userid' => 7000 + $i, 'trade' => $trades[$i % count($trades)], 'temper' => $tempers[crc32("t{$i}") % count($tempers)], 'faith' => $has, 'lean' => $lean, 'with' => 0, 'brought' => 0];
            $to = faith_choice(faith_scores($r, $all, $pull, [1 => 55, 2 => 55, 3 => 55], $doubt), $has)[0];
            $was[$i] = [$to, $to === $has ? $lean : 0];
        }
    }
    foreach ([0, 1, 2, 3] as $f) {
        $n[$f] = (int)round(count(array_keys(array_column($was, 0), $f, true)) / 60);
    }
    return [$n, $was];
};
[$calm, $was] = $crowd([], 8);
check($calm[0] >= 20 && $calm[0] <= 35 && min($calm[1], $calm[2], $calm[3]) >= 12 && max($calm[1], $calm[2], $calm[3]) <= 40, 'a fifth to a third of them hold with nothing, and no faith has next to nobody or nearly everybody', $calm);
[$cut] = $crowd($was, 4, ['squeezed']);
check($cut[2] >= $calm[2] + 6 && $cut[1] <= $calm[1] - 6, 'a high cut moves them, away from the Rent Book and to the Tenants', [$calm, $cut]);
[$wet, $was] = $crowd($was, 2, ['flood']);
check($wet[0] <= $calm[0] - 3, 'a flood has people believing who did not', [$calm, $wet]);
[$dry] = $crowd($was, 30);
check($dry[0] >= $wet[0] && $dry[0] >= 18, 'and when it is over, doubt comes back', [$wet, $dry]);

echo "\n# a month\n";
$wipe();
$set['engine_hall_residents'] = '9999-W01';              // no posters: what is counted here is the plate
foreach ([1, 2, 3] as $city) {
    $move(array_slice($ids, ($city - 1) * 130, 130), $city);
}
foreach ($ids as $i => $id) {
    $i % 4 === 3 || $hold([$id], $i % 4 + 1, 55 + $i % 40);
    $i % 3 === 0 && $put($id, 300000 + 777 * $i);
}
$put($boss, 50000000);
$db->exec("UPDATE `v4_residents` SET `temper` = ELT(1 + `userid` % 6, 'sly', 'cold', 'proud', 'hot', 'nervy', 'kind')");
$db->exec('UPDATE `v4_harrow` SET `vault` = 0 WHERE `id` = 1');
$db->exec('UPDATE `v4_firms` SET `till` = 0 WHERE `id` IN (?, ?)', [$free, $club]);
foreach ([1, 2, 3] as $city) {
    foreach ([1, 2, 3] as $faith) {
        faith_chapel_open($faith, $city, 0, '', $now);
    }
}
/** Every dollar any of this can touch: what they have put by, their pockets, the tills, his vault, and the plates. */
$every = fn (): int => $saved() + $one("SELECT SUM(`money`) FROM `users` WHERE `userid` IN ({$all})") + $one('SELECT SUM(`till`) FROM `v4_firms`') + harrow(true)['vault'] + $one('SELECT SUM(`plate`) FROM `v4_chapels`');
$had = $every();
$did = $lost = [];
$bad = [];
$most = 0;
for ($t = $now; $t < $now + 30 * 86400; $t += 900) {
    foreach ($db->all('SELECT `id` FROM `v4_chapels` WHERE `ended` = 0 AND `next` <= ? ORDER BY `next`, `id`', [$t]) as $r) {
        $db->exec('UPDATE `v4_resident_means` SET `at` = ? WHERE `next` = ?', [$now + 90 * 86400, MCC_HANDS_NEVER]);      // living costs nothing for a month, so that every dollar can be counted
        $q = $db->num_queries;
        foreach (explode(' ', $said = faith_chapel_turn((int)$r['id'], $t)) as $w) {
            $k = strtok($w, ':') === 'sermon' ? 'sermon' : $w;
            $did[$k] = ($did[$k] ?? 0) + 1;
        }
        $most = max($most, $db->num_queries - $q);
        $bad = $bad ?: $books();
        if ($lost === [] && ($is = $every()) !== $had) {
            $lost = [$r['id'], $said, $is - $had];
        }
    }
}
check(($did['sermon'] ?? 0) >= 250 && ($did['feast'] ?? 0) >= 9 && ($did['feud:scores'] ?? 0) > 0 && ($did['plate:poor'] ?? 0) > 0, 'there is something on every week', $did);
check($bad === [], 'and after every single turn what came in was what went out and what was there', $bad);
check($most <= 60, 'no turn asks for more than sixty things', $most);
$in = $one('SELECT SUM(`taken`) FROM `v4_chapels`');
check($lost === [] && $in > 100000, 'and not a dollar has come from nowhere or gone there: savings, pockets, tills, his vault and the plates make the same sum all month', [$lost, $in]);
check($of($boss) === 50000000, 'and the owner with a player in the company has every dollar, after a month of it', $of($boss));
$same('after a month');

echo "\n# the words\n";
$words = require 'engine/faith/pulpit.php';
$need = ['street', 'opens', 'opens_none', 'shut_empty', 'shut_over', 'shut_sent', 'shut_home', 'rises', 'fall_deaf', 'fall_strain', 'fall_shame', 'fall_left', 'life_rises', 'life_shame', 'life_falls', 'life_splits', 'feasts', 'splits', 'sect', 'feud', 'feud_ends', 'feud_ends_none', 'feud_off', 'stands'];
foreach (array_keys(faith_creeds()) as $k) {
    array_push($need, "name_{$k}", "feast_{$k}", "sect_{$k}", "twist_{$k}", "pledge_{$k}");
}
array_push($need, ...array_map(fn (string $k): string => "sermon_{$k}", array_keys(MCC_CHAPEL_THEMES)), ...array_map(fn (string $k): string => "plate_{$k}", array_keys(MCC_CHAPEL_GOES)));
foreach (array_keys(MCC_CHAPEL_WHYS) as $k) {
    array_push($need, "why_{$k}", "score_{$k}");
}
check(array_values(array_diff($need, array_keys($words))) === [] && array_values(array_diff(array_keys($words), $need)) === [], 'there is a line for everything a chapel can do, and none that is never said', [array_diff($need, array_keys($words)), array_diff(array_keys($words), $need)]);
$long = $odd = [];
$fill = ['{chapel}' => str_repeat('c', 34), '{foe}' => str_repeat('f', 34), '{who}' => str_repeat('w', 22), '{city}' => str_repeat('t', 14), '{faith}' => str_repeat('h', 22), '{new}' => str_repeat('n', 22), '{feast}' => str_repeat('x', 28), '{why}' => str_repeat('y', 80), '{n}' => '400', '{street}' => 'Lower Nettle Street', '{old}' => str_repeat('o', 22)];
foreach ($words as $k => $lines) {
    foreach ($lines as $l) {
        $full = strtr($l, $fill);
        strlen($full) > 255 && $long[] = [$k, strlen($full)];
        if (preg_match('/[^\x20-\x7e]|[{}]|--/', $full) || trim($l) !== $l || preg_match('/\b(god|lord|saint|amen|bible|church|mosque|temple|gospel|baptis\w+|crucif\w+|heaven|hell|priest|angel|administrator|staff|player)\b/i', $l)) {
            $odd[] = [$k, $l];
        }
    }
}
check($long === [], 'every line fits where it is kept, with the longest of names', $long);
check($odd === [], 'and is plain letters, nobody\'s real religion, and nobody\'s doing', $odd);
$holes = $db->all("SELECT `line` FROM `v4_faith_log` WHERE `line` LIKE '%{%' OR `line` LIKE '%(resident)%' LIMIT 5");
check($holes === [] && $one('SELECT COUNT(*) FROM `v4_faith_log`') > 400, 'nothing was said in a month with a hole in it', $holes);
check(max(array_map(fn (array $x): int => strlen($x['name']), $db->all('SELECT `name` FROM `v4_chapels`'))) <= 40, 'and no room has a name longer than its door');

$log = trim((string)@file_get_contents($errors));
@unlink($errors);
check($log === '', 'nothing was written to the error log', $log);
echo $failed === 0 ? "\nall good\n" : "\n{$failed} failed\n";
exit($failed === 0 ? 0 : 1);
