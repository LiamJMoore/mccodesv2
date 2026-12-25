<?php
/**
 * LMCodes: a name in each city, below the pages (engine/mods/AmongName.php). tests/v4/among_name.py runs this against a fresh game:  php tests/v4/among_name_engine.php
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
$now = time();
[$me, $twin, $other] = [2, 3, 4];
$log = ini_set('error_log', $trouble = tempnam(sys_get_temp_dir(), 'mcc'));
resident_set('resident_target', '40');
for ($n = 0; $n < 40; $n++) {
    resident_arrive($n);
}
$ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
$in = implode(', ', $ids);
$db->exec("UPDATE `users` SET `location` = 1, `jail` = 0, `hospital` = 0, `gang` = 0, `level` = 10, `money` = 5000 WHERE `userid` IN ({$in})");
$db->exec('UPDATE `v4_residents` SET `home` = 1, `trade` = IF(`userid` = ?, \'bar\', \'docks\')', [$ids[7]]);
$db->exec("UPDATE `users` SET `location` = 1, `laston` = ?, `signedup` = 1000, `level` = 30, `gang` = 0, `jail` = 0, `hospital` = 0, `will` = 10, `maxwill` = 100, `lastip` = CONCAT('10.9.', `userid`, '.1'), `lastip_login` = '', `last_login` = 0 WHERE `userid` IN (2, 3, 4)", [$now]);
$db->exec("DELETE FROM `v4_firm_staff`");
$db->exec("UPDATE `v4_firms` SET `state` = 'closed'");
$db->exec("DELETE FROM `v4_big_jobs`");
$w = among_name_words();
$name = function (int $who, int $city, float $trust, float $fear) use ($db, $now): void {
    $db->run("REPLACE INTO `v4_among_name` (`userid`, `city`, `trust`, `fear`, `since`, `at`, `today`) VALUES (?, ?, ?, ?, ?, ?, '')", [$who, $city, $trust, $fear, $now, $now]);
};
$doors = fn (string $state = 'open', int $who = 2): array => $db->all('SELECT * FROM `v4_among_doors` WHERE `userid` = ? AND `state` = ? ORDER BY `id`', [$who, $state]);
$clean = function () use ($db): void {
    $db->exec('DELETE FROM `v4_among_doors`');
    $db->exec("DELETE FROM `v4_among_kept` WHERE `why` = 'door'");
    $db->exec('DELETE FROM `v4_among_hand`');
    $db->exec('DELETE FROM `events` WHERE `evUSER` IN (2, 3, 4)');
};
$row = fn (int $id): array => $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$id]);

echo "The words\n";
$flat = [];
array_walk_recursive($w, function (string $s) use (&$flat): void {
    $flat[] = $s;
});
check(!preg_grep('/[^\x20-\x7e]/', $flat) && count(array_unique(array_filter($flat, fn (string $s): bool => strlen($s) > 30))) === count(array_filter($flat, fn (string $s): bool => strlen($s) > 30)), 'are plain, and none is said twice');
check(!array_diff_key(MCC_AMONG_DEEDS, $w['deeds']) && !array_diff_key($w['deeds'], MCC_AMONG_DEEDS), 'there is one for every deed that counts, and for no other');
$bare = [];
foreach ([[0, 0], [60, 5], [5, 60], [60, 60], [200, 10], [10, 200], [200, 200], [400, 10], [10, 400], [400, 400], [800, 10], [10, 800], [800, 800]] as [$t, $f]) {
    $n = among_name_read($t, $f, $now, $now);
    isset($w['bands'][$n['key']][$n['lean']], $w['trust'][$n['key']], $w['fear'][$n['key']]) || $bare[] = [$t, $f];
    foreach (array_keys(resident_words()['tempers']) as $temper) {
        foreach (['', 'wages', 'heists', 'crimes', 'nonsense'] as $deed) {
            for ($i = 0; $i < 36; $i++) {
                $said = among_name_line($n, $temper, 'Marnie', 'Saltgate', $deed, $i);
                if (($said === '') !== ($n['band'] === 0) || preg_match('/[{}]|  /', $said)) {
                    $bare[] = [$t, $f, $temper, $deed, $i, $said];
                }
            }
        }
    }
}
check($bare === [], 'whatever a name is, everybody has something whole to say of it, and nothing to a stranger', array_slice($bare, 0, 3));
$lines = array_map(fn (int $i): string => among_name_line(among_name_read(400, 10, $now, $now), 'cold', 'Marnie', 'Saltgate', 'wages', $i), range(0, 40));
check((bool)preg_grep('/paid everybody their wages, in full, on the night/', $lines) && (bool)preg_grep('/Marnie/', $lines), 'what was really done is told, and by name');
check(!preg_grep('/wages/', array_map(fn (int $i): string => among_name_line(among_name_read(10, 400, $now, $now), 'cold', 'Marnie', 'Saltgate', 'wages', $i), range(0, 40))), 'but wages are not what anybody is feared for');

echo "On a profile\n";
$name(2, 1, 400, 20);
$me = 2;
$view = fn (int $id): array => $db->row('SELECT `r`.*, ' . among_view_sql(2) . ' FROM `v4_residents` AS `r` WHERE `r`.`userid` = ?', [$id]);
$mine = $row(2);
$rows = array_map($view, $ids);
$asked = $db->num_queries;
$said = [];
foreach ($rows as $r) {
    $said[(int)$r['userid']] = among_name_say($r, among_view($r), $mine, 'OLD') . (among_name_panel($r, among_view($r), $mine) === '' ? 'no panel' : '');
}
$all = $db->num_queries - $asked;
$speak = array_keys(array_filter($said, fn (string $s): bool => $s !== 'OLD'));
$should = array_values(array_filter($ids, fn (int $id): bool => among_name_dice($id, 2) % MCC_NAME_SAYS === 0));
check($speak === $should && $all === 0, 'it is brought up by those whose day it is and by nobody else, and nothing is asked for it', [$speak, $should, $all]);
$r = $rows[0];
foreach (range(1, 500) as $id) {                                   // somebody whose day it is, whoever that may be today
    if (among_name_dice($id, 2) % MCC_NAME_SAYS === 0) {
        $r['userid'] = $id;
        break;
    }
}
check(among_name_say($r, among_view($r), $mine, 'OLD') !== 'OLD' && among_name_say($r, among_view($r), $mine, 'OLD') === among_name_say($r, among_view($r), $mine, 'OLD'), 'and they say the same all day');
check(among_name_say(['b_standing' => -3] + $r, among_view($r), $mine, 'OLD') === 'OLD' && among_name_say(['b_revenge' => 5] + $r, among_view($r), $mine, 'OLD') === 'OLD', 'somebody who has been hurt says that instead');
$told = function (array $r, string $deeds) use ($mine): string {
    return implode(' ', array_map(fn (int $id): string => among_name_say(['userid' => $id] + $r, among_view(['a_deeds' => $deeds] + $r), $mine, 'OLD'), range(1, 400)));
};
$with = $told($r, 'wages,freed,mug');
check(str_contains($with, 'paid everybody their wages') && str_contains($with, 'got somebody out of a cell') && !str_contains($with, 'pockets while') && !str_contains($told($r, ''), 'paid everybody'), 'what they really did there is brought up, more than one thing of it, and nothing that does not go with the name');
$db->run("INSERT INTO `v4_among_deeds` (`userid`, `city`, `deed`, `n`, `at`) VALUES (2, 1, 'freed', 1, ?), (2, 1, 'wages', 1, ?), (2, 2, 'cases', 1, ?), (3, 1, 'mug', 1, ?)", [$now - 50, $now, $now, $now]);
$db->run("INSERT INTO `v4_among_doors` (`userid`, `city`, `kind`, `resident`, `facts`, `made`, `ends`) VALUES (2, 1, 'tip', ?, '{}', ?, ?), (3, 1, 'job', ?, '{}', ?, ?), (2, 1, 'table', ?, '{}', ?, ?)", [$ids[0], $now, $now + 900, $ids[1], $now, $now + 900, $ids[2], 1, 5]);
$is = array_map(fn (int $i): array => $view($ids[$i]), [0, 1, 2]);
check(among_view($is[0])['deeds'] === ['wages', 'freed'], 'the row of a profile has them, the latest first, of this player in this city', among_view($is[0])['deeds']);
check(str_contains(among_name_panel($is[0], among_view($is[0]), $mine), 'a tip for you') && $is[1]['a_door'] === null && $is[2]['a_door'] === null, 'and the door this one has opened, but not somebody else\'s, nor one that has shut', array_column($is, 'a_door'));
$day = among_today(2, $now);
check(count($day) === 1 && str_contains($day[0]['t'], ' has a tip for you') && $day[0]['h'] === 'known.php?city=1', 'it is a line on the city\'s day as well', $day);
$db->exec('DELETE FROM `v4_among_deeds`');
$db->exec('DELETE FROM `v4_among_doors`');
$blank = ['a_name' => null] + $r;
check(among_name_say($blank, among_view($blank), $mine, 'OLD') === 'OLD' && among_name_panel($blank, among_view($blank), $mine) === '', 'and a stranger hears what they always heard');
$rude = ['username' => '<b>x'] + $mine;
$bold = array_map(function (int $id) use ($r, $rude): string {
    return among_name_say(['userid' => $id] + $r, among_view($r), $rude, 'OLD');
}, range(1, 90));
check((bool)preg_grep('/&lt;b&gt;x/', $bold) && !preg_grep('/<b>x/', $bold), 'names are made safe');
check(str_contains(among_name_panel($r, among_view($r), $mine), 'known.php?city=1') && str_contains(among_name_panel(['a_door' => 'table'] + $r, among_view($r), $mine), 'keep a table for you'), 'a profile says what they call you there, and which door this one keeps');

echo "Elsewhere\n";
$db->run("INSERT INTO `v4_among_deeds` (`userid`, `city`, `deed`, `n`, `at`) VALUES (2, 1, 'wages', 3, ?), (2, 1, 'mug', 2, ?)", [$now, $now]);
city_names();                                                      // read once a page, and not this function's question
$asked = $db->num_queries;
$h = among_name_heard(2, 1, 'Marnie', 'x');
check($h !== null && in_array($h['id'], $ids, true) && $h['says'] !== '' && $db->num_queries - $asked <= 2, 'a page with a resident to spare finds one with a question or two', $h);
$least = 9;
$most = 0;
foreach (range(0, 59) as $n) {                                     // wherever in the street the day's number makes it look first: at somebody, or past the last of them
    $asked = $db->num_queries;
    $h = among_name_heard(2, 1, 'Marnie', "x{$n}");
    [$least, $most] = $h === null ? [0, 9] : [min($least, $db->num_queries - $asked), max($most, $db->num_queries - $asked)];
}
check([$least, $most] === [1, 2], 'on whatever day it is', [$least, $most]);
check(among_name_heard(3, 1, 'Tobias', 'x') === null && among_name_heard(2, 5, 'Marnie', 'x') === null, 'but none for a stranger, or in a city that has not heard');
$street = array_map(fn (string $at): string => among_name_street(2, 1, $at, 'Marnie'), array_map(fn (int $n): string => "d{$n}", range(0, 59)));
$heard = count(array_filter($street));
check($heard > 5 && $heard < 40 && str_contains(implode('', $street), 'viewuser.php?u='), 'on the streets now and then', $heard);
$db->exec('UPDATE `users` SET `location` = 2 WHERE `user_level` = 0');
check(among_name_heard(2, 1, 'Marnie', 'x') === null, 'and by nobody who is out of town');
$db->exec("UPDATE `users` SET `location` = 1 WHERE `userid` IN ({$in})");
$plan = $db->row('EXPLAIN SELECT `r`.`userid` FROM `v4_residents` AS `r` WHERE `r`.`home` = 1 AND `r`.`lot` >= 5 AND `r`.`state` = 1 ORDER BY `r`.`lot` LIMIT 12');
check($plan['type'] !== 'ALL', 'by an index', $plan);

echo "The doors\n";
$clean();
$name(2, 1, 100, 100);
among_name_turn(2, $now);
check($doors() === [], 'none for somebody who is only a face');
$name(2, 1, 20, 200);
among_name_turn(2, $now);
$d = $doors()[0] ?? null;
check(count($doors()) === 1 && $d['kind'] === 'table' && (int)$d['resident'] === $ids[7] && (int)$d['ends'] === $now + MCC_NAME_STANDS['table'], 'whoever is feared has a table, and with no club in town it is the barman who keeps it', $d);
check($one("SELECT COUNT(*) FROM `v4_among_kept` WHERE `resident` = ? AND `userid` = 2 AND `why` = 'door'", [$ids[7]]) === 1 && $one('SELECT COUNT(*) FROM `events` WHERE `evUSER` = 2') === 1, 'he does not leave town meanwhile, and they hear of it once');
among_name_turn(2, $now);
$name(2, 2, 20, 200);
among_name_turn(2, $now);
check(count($doors()) === 1, 'one in a city, and none of a kind twice in a day', $doors());

$out = among_name_post($mine, ['do' => 'sit', 'd' => (string)$d['id']]);
check(str_contains($out, 'You sat down') && $one('SELECT `will` FROM `users` WHERE `userid` = 2') === 10 + MCC_NAME_WILL && $doors() === [] && count($doors('used')) === 1, 'they sit down, and it does them good', $out);
check($one("SELECT COUNT(*) FROM `v4_among_kept` WHERE `why` = 'door'") === 0, 'and he may go where he likes again');
$out = among_name_post($mine, ['do' => 'sit', 'd' => (string)$d['id']]);
check(str_contains($out, 'It has shut') && $one('SELECT `will` FROM `users` WHERE `userid` = 2') === 10 + MCC_NAME_WILL, 'the same chair once');
$table = fn (int $who, int $city = 1): int => among_name_opens($who, ['kind' => 'table', 'city' => $city, 'resident' => $ids[7], 'ref' => 0, 'facts' => []], $now, false);
$db->exec("UPDATE `users` SET `lastip` = '10.9.2.1' WHERE `userid` = 3");
$id = $table(3);
$out = among_name_post($row(3), ['do' => 'sit', 'd' => (string)$id]);
check(str_contains($out, 'once today') && $one('SELECT `will` FROM `users` WHERE `userid` = 3') === 10 && count($doors('open', 3)) === 1, 'one a day for one pair of hands, whichever account it is', $out);
$id = $table(4);
foreach ([['`jail` = 5', 'cell'], ['`hospital` = 5', 'ward'], ['`location` = 2', 'you are not'], ['`will` = 100', 'As rested|as rested']] as [$is, $why]) {
    $db->exec("UPDATE `users` SET `jail` = 0, `hospital` = 0, `location` = 1, `will` = 10, {$is} WHERE `userid` = 4");
    check(preg_match("/{$why}/", $out = among_name_post($row(4), ['do' => 'sit', 'd' => (string)$id])) === 1 && count($doors('open', 4)) === 1, "not with {$is}, and it is still kept", $out);
}
$db->exec('UPDATE `users` SET `will` = 95 WHERE `userid` = 4');
check(str_contains(among_name_post($mine, ['do' => 'sit', 'd' => (string)$id]), 'It has shut') && count($doors('open', 4)) === 1, 'nobody sits at somebody else\'s table');
among_name_post($row(4), ['do' => 'sit', 'd' => (string)$id]);
check($one('SELECT `will` FROM `users` WHERE `userid` = 4') === 100, 'and never more rested than they can be');

echo "A tip\n";
$clean();
$db->exec('DELETE FROM `v4_among_name`');
$name(2, 1, 200, 10);
$tip = among_name_find_tip(['userid' => 2, 'level' => 30, 'gang' => 0, 'post' => 9], 1, $now);
$p = $tip === null ? [] : among_name_price($tip['facts']['good'], 1, $now);
check($tip !== null && $tip['facts']['what'] === 'price' && $p['gain'] > 0 && $p['sell'] === trade_sell_price($tip['facts']['good'], $p['home'], 1, $now) && $p['home'] !== 1, 'what is dear here is what the trading post says', [$tip, $p]);
$db->exec('UPDATE `cities` SET `cityminlevel` = 20 WHERE `cityid` > 1');
$low = array_map(fn (int $l): ?array => among_name_find_tip(['userid' => 2, 'level' => $l, 'gang' => 0, 'post' => 9], 1, $now), [19, 20]);
check($low[0] === null && $low[1] !== null, 'and comes from a city they can get to', $low);
$db->insert('v4_resident_gangs', ['gang' => 77, 'charter' => 'test77', 'city' => 1, 'made' => $now]);
$job = $db->insert('v4_big_jobs', ['kind' => 'till', 'city' => 1, 'gang' => 77, 'gang_name' => 'The Honest Glaziers', 'target' => 5, 'name' => 'Pontoon Suds', 'leader' => $ids[0], 'at' => $now, 'due' => $now + 30000]);
$mark = fn (): string => json_encode(array_column(array_filter(array_map(fn (int $day): ?array => among_name_find_tip(['userid' => $day, 'level' => 30, 'gang' => 0, 'post' => 9], 1, $now), range(100, 160))), 'facts'));
check(!str_contains($mark(), '"rob"'), 'nobody is told of a robbery at a player\'s company');
$db->insert('v4_firms', ['id' => 5, 'owner' => $ids[2], 'npc' => 1, 'class' => 1, 'kind' => 'garage', 'name' => 'Pontoon Suds', 'city' => 1, 'opened' => $now, 'st' => '{}']);
check(str_contains($mark(), '"rob"'), 'but of one at a residents\' they are');
$rob = ['kind' => 'tip', 'city' => 1, 'resident' => $ids[3], 'ref' => $job, 'facts' => ['what' => 'rob'], 'ends' => $now + 28000];
among_name_opens(2, $rob, $now, false);
$page = among_name_page($mine, 1, 'tok');
check(str_contains($page, 'The Honest Glaziers') && str_contains($page, 'Pontoon Suds') && str_contains($page, 'follow.php?city=1'), 'a robbery that is being talked about');
$db->exec("UPDATE `v4_big_jobs` SET `state` = 'off'");
check(!str_contains(among_name_page($mine, 1, 'tok'), 'Pontoon Suds'), 'and no word of it once it is off');
among_name_turn(2, $now);
check(count($doors('gone')) === 1, 'the next turn shuts it', $doors('gone'));

echo "A job\n";
$clean();
$db->exec("DELETE FROM `v4_firms`");
$firm = $db->insert('v4_firms', ['owner' => $ids[1], 'npc' => 1, 'class' => 1, 'kind' => 'garage', 'name' => 'Magpie Motors', 'city' => 1, 'opened' => $now - 864000, 'till' => 900000, 'day' => firm_today() - 1, 'tended' => firm_today(), 'hiring' => 'Ask inside.', 'size' => 2, 'st' => '{}']);
$staff = 0;
foreach (firm_places('garage', 2) as $post => $n) {               // every place is held by a resident, as it mostly is
    for ($i = 0; $i < $n; $i++) {
        $db->insert('v4_firm_staff', ['userid' => $ids[10 + $staff++], 'firm' => $firm, 'post' => $post, 'wage' => 500, 'since' => $now - 864000]);
    }
}
$name(2, 1, 200, 10);
$u = ['userid' => 2, 'level' => 30, 'gang' => 0, 'post' => 0, 'signedup' => 1000];
$db->exec("UPDATE `v4_among_name` SET `trust` = 340 WHERE `userid` = 2");
among_name_turn(2, $now);
check(($doors()[0]['kind'] ?? '') !== 'job', 'not for somebody who is only known');
$clean();
$name(2, 1, 10, 700);
among_name_turn(2, $now);
check(($doors()[0]['kind'] ?? '') === 'table', 'nor for being feared, however much');
$clean();
$name(2, 1, 400, 10);
$asked = $db->num_queries;
among_name_turn(2, $now);
$cost = $db->num_queries - $asked;
$d = $doors()[0] ?? null;
$post = json_decode((string)($d['facts'] ?? ''), true)['post'] ?? '';
check($d !== null && $d['kind'] === 'job' && (int)$d['ref'] === $firm && in_array((int)$d['resident'], array_slice($ids, 10, $staff), true) && $post === 'mechanic', 'somebody who works there speaks for a name they trust, for the best post there is', $d);
check($cost <= 20, 'and the turn is a short one', $cost);
$page = among_name_page($mine, 1, 'tok');
$wage = resident_post_wage('garage', $post, 30);
check(str_contains($page, 'Magpie Motors') && str_contains($page, money_formatter($wage)) && str_contains($page, 'Say yes'), 'the wage is on the page');
$out = among_name_post($mine, ['do' => 'work', 'd' => (string)$d['id']]);
$has = $db->row('SELECT * FROM `v4_firm_staff` WHERE `userid` = 2');
check(str_contains($out, 'You start now') && $has !== null && (int)$has['firm'] === $firm && (int)$has['wage'] === $wage && $one('SELECT COUNT(*) FROM `v4_firm_staff` WHERE `firm` = ?', [$firm]) <= $staff, 'they start at once, at what anybody is paid, and a resident makes way', [$out, $has]);
check(count($doors('used')) === 1 && $one('SELECT COUNT(*) FROM `v4_firm_asks` WHERE `userid` = 2') === 0, 'and that door is done with');
check(among_name_find_post(['userid' => 2, 'level' => 30, 'post' => $firm], 1, $now) === null, 'nobody is offered a second post');
$name(3, 1, 400, 10);
among_name_turn(3, $now);
check(($doors('open', 3)[0]['kind'] ?? '') !== 'job', 'nor is a second account of the same person', $doors('open', 3));
$db->exec("DELETE FROM `v4_among_doors` WHERE `userid` = 3");
$id = among_name_opens(3, ['kind' => 'job', 'city' => 1, 'resident' => $ids[10], 'ref' => $firm, 'facts' => ['post' => 'desk']], $now, false);
$out = among_name_post($row(3), ['do' => 'work', 'd' => (string)$id]);
check(!str_contains($out, 'You start now') && $one('SELECT COUNT(*) FROM `v4_firm_staff` WHERE `userid` = 3') === 0, 'and one who had it open is told no by the company\'s own rules', $out);
$h = among_name_work(2, $firm, 1, 'Marnie');
$awake = array_filter(array_slice($ids, 10, $staff), fn (int $id): bool => resident_awake($one('SELECT `starts` FROM `v4_residents` WHERE `userid` = ?', [$id])) && $one('SELECT COUNT(*) FROM `v4_firm_staff` WHERE `userid` = ?', [$id]) === 1);
check(($h !== '') === ($awake !== []), 'at work, somebody who is up says it', [$h, $awake]);
$clean();
$db->exec('DELETE FROM `v4_firm_staff` WHERE `userid` = 2');
$name(2, 1, 400, 10);
among_name_turn(2, $now);
$d = $doors()[0];
among_name_post($mine, ['do' => 'shut', 'd' => (string)$d['id']]);
$db->exec('UPDATE `v4_among_doors` SET `made` = `made` - 90000');
$was = $d['kind'];
among_name_turn(2, $now);
check($was === 'job' && !in_array('job', array_column($doors(), 'kind'), true), 'whoever says no is not asked again the next day', $doors());
$clean();
among_name_opens(2, ['kind' => 'job', 'city' => 1, 'resident' => $ids[12], 'ref' => $firm, 'facts' => ['post' => 'desk']], $now, false);
$db->exec("UPDATE `v4_firms` SET `hiring` = ''");
check(!str_contains(among_name_page($mine, 1, 'tok'), 'Magpie Motors'), 'a company that is full now has no offer on the page');

echo "A warning\n";
$clean();
$db->exec('DELETE FROM `v4_resident_bonds`');
[$foe, $friend] = [$ids[20], $ids[21]];
$name(2, 1, 20, 200);
resident_bond($friend, 2, 4, 'job');
among_name_turn(2, $now);
check(!in_array('warning', array_column($doors(), 'kind'), true), 'none when nobody is coming');
$clean();
resident_bond($foe, 2, -3, 'beat', ['revenge' => $now + 100000]);
$db->exec('UPDATE `v4_resident_bonds` SET `standing` = 2 WHERE `resident` = ?', [$friend]);
among_name_turn(2, $now);
check(!in_array('warning', array_column($doors(), 'kind'), true), 'none without a friend to give it');
$clean();
$db->exec('UPDATE `v4_resident_bonds` SET `standing` = 4 WHERE `resident` = ?', [$friend]);
among_name_turn(2, $now);
$d = $doors()[0] ?? null;
$foe_name = resident_plain((string)$row($foe)['username']);
check($d !== null && $d['kind'] === 'warning' && (int)$d['resident'] === $friend && (int)$d['ref'] === $foe, 'a friend says who, when it is true', $d);
$page = among_name_page($mine, 1, 'tok');
check(str_contains($page, e($foe_name)) && str_contains($page, 'In a day or two') && str_contains($page, 'stance.php'), 'and roughly when, and where to get ready');
$db->exec('UPDATE `v4_resident_bonds` SET `revenge` = 0 WHERE `resident` = ?', [$foe]);
check(!str_contains(among_name_page($mine, 1, 'tok'), 'In a day or two') && among_name_door(2, (int)$d['id'], $now) === null, 'it goes when they have thought better of it');
$clean();
$db->exec('UPDATE `v4_resident_bonds` SET `revenge` = ? WHERE `resident` = ?', [$now + 100000, $foe]);
$db->exec('UPDATE `users` SET `signedup` = ? WHERE `userid` = 2', [$now]);
among_name_turn(2, $now);
check(!in_array('warning', array_column($doors(), 'kind'), true), 'somebody new has nothing to be warned of: nobody may come for them');
$db->exec('UPDATE `users` SET `signedup` = 1000 WHERE `userid` = 2');

echo "Three in all\n";
$clean();
foreach ([1, 2, 3, 4, 5] as $c) {
    $name(2, $c, 20, 300);
}
foreach ([1, 2, 3] as $c) {
    $table(2, $c);
}
$db->exec('UPDATE `v4_among_doors` SET `made` = 5');
$db->run("UPDATE `v4_residents` SET `home` = 4, `trade` = 'bar' WHERE `userid` = ?", [$ids[8]]);        // there is somebody to keep a fourth
among_name_turn(2, $now);
check(count($doors()) === 3, 'and no fourth', array_column($doors(), 'city'));
$db->exec('UPDATE `v4_among_doors` SET `ends` = ? WHERE `city` = 2', [$now - 5]);
among_name_turn(2, $now);
check(count($doors('gone')) === 1 && (int)$doors('gone')[0]['city'] === 2, 'one that is over is shut', $doors('gone'));

echo "The page\n";
$db->exec('UPDATE `v4_among_name` SET `trust` = 300, `fear` = 20 WHERE `userid` = 2 AND `city` = 1');
$asked = $db->num_queries;
$page = among_name_page($mine, 1, 'tok');
$cost = $db->num_queries - $asked;
check($cost <= 6, 'takes no more than its six questions', $cost);
check(substr_count($page, "<li class='none'><a href='known.php?city=") + substr_count($page, "<li class='l-") === count(city_names()) && substr_count($page, 'k=city') === count(city_names()), 'every city is on it with its picture');
check(str_contains($page, $w['deeds']['wages'][0]) && str_contains($page, '3 times') && !str_contains($page, 'NaN'), 'and what it is for');
$n = among_name_read(300, 20, $now, $now);
$days = among_name_fades($n);
check(among_name_read(300, 20, $now, $now + $days * 86400)['band'] === 1 && among_name_read(300, 20, $now, $now + ($days - 1) * 86400)['band'] === 2, 'in how many days they will have half forgotten is what it says', $days);
$db->exec('UPDATE `v4_among_deeds` SET `at` = ? WHERE `userid` = 2', [$now - 40 * 86400]);
check(str_contains(among_name_page($mine, 1, 'tok'), 'They are forgetting'), 'and that they are at it');
$none = among_name_page($row(4), 3, 'tok');
check(!str_contains($none, 'Doors that are open') && substr_count($none, 'Nobody yet') > count(city_names()) && !str_contains($none, 'Marnie'), 'whoever has done nothing sees that, and nothing about anybody else');
foreach (array_keys(city_names()) as $c) {
    foreach ([[0, 0], [700, 10], [10, 700], [200, 200]] as [$t, $f]) {
        $s = among_name_scene($c, among_name_read($t, $f, $now, $now), true, "It's <here>");
        if (!@simplexml_load_string(str_replace('<svg ', "<svg xmlns='http://www.w3.org/2000/svg' ", $s))) {
            check(false, "the picture of city {$c} is a whole one");
            break 2;
        }
    }
}
check(true, 'and every picture is a whole one');
among_gone($ids[7]);
check(!in_array($ids[7], array_map('intval', array_column($doors(), 'resident')), true), 'a table goes with whoever kept it');
ini_set('error_log', (string)$log);
$said = (string)file_get_contents($trouble);
unlink($trouble);
check($said === '', 'and nothing went wrong on the way', $said);
echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
