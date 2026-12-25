<?php
/**
 * LMCodes: residents' companies and stalls, below the pages. tests/v4/resident_firms.py runs this against a fresh game:  php tests/v4/resident_firms_engine.php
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

/** Writes down whatever is read out of the companies, so that two runs of the same work can be laid side by side. */
class Listener extends database
{
    public array $heard = [];

    public function all(string $sql, array $params = []): array
    {
        $r = parent::all($sql, $params);
        str_contains($sql, 'v4_firms') && ($this->heard[] = $r);
        return $r;
    }

    public function value(string $sql, array $params = [], mixed $default = null): mixed
    {
        $r = parent::value($sql, $params, $default);
        str_contains($sql, 'FROM `v4_firms`') && ($this->heard[] = $r);
        return $r;
    }
}
$db = new Listener();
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
$ask = function (int $id, int $firm, string $post, int $wage = 0) use ($db): array|string {
    $r = firm_ask($id, $firm, $post, $wage);
    $db->exec('UPDATE `v4_firm_asks` SET `at` = `at` - 3600');
    return $r;
};
$people = fn (int $firm): array => array_column(resident_firm_people($firm), 'post', 'userid');

$db->exec('UPDATE `users` SET `laston` = 0');
$db->exec("UPDATE `settings` SET `conf_value` = '60' WHERE `conf_name` = 'resident_target'");
check(resident_move_in(60) === 60, 'sixty move in');
$db->exec('UPDATE `v4_residents` SET `starts` = ?', [(int)date('G')]);
$db->exec('UPDATE `users` SET `level` = 40, `gang` = 0, `money` = 1000 WHERE `user_level` = 0');
$db->exec('DELETE FROM `gangs`');
$db->exec('UPDATE `users` SET `laston` = ?, `level` = 20, `money` = 0 WHERE `userid` IN (2, 3, 4)', [time()]);
$db->exec("UPDATE `users` SET `lastip` = CONCAT('10.0.', `userid`, '.1'), `lastip_login` = CONCAT('10.0.', `userid`, '.1'), `lastip_signup` = CONCAT('10.0.', `userid`, '.1') WHERE `userid` < 5");
$db->exec('DELETE FROM `v4_firms`');

// step 418, on a game that stopped half way through it
check($one("SELECT COUNT(*) FROM `information_schema`.`columns` WHERE `table_schema` = DATABASE() AND `table_name` = 'v4_firms' AND `column_name` = 'npc'") === 1, 'a company says whether residents run it');

// how many, and what they are
check(array_map('resident_stalls_want', [0, 19, 20, 1000, 5000, 10000, 90000]) === [0, 0, 1, 9, 41, 80, 80], 'as many stalls as there are residents for');
$ids = [];
for ($i = 0; $i < 20; $i++) {
    $db->exec('UPDATE `users` SET `level` = 40 WHERE `user_level` = 0');
    ($id = resident_firm_open()) && $ids[] = $id;
}
$all = $db->all('SELECT * FROM `v4_firms`');
$names = array_column($all, 'name');
$kinds = array_count_values(array_column($all, 'kind'));
check(count($all) === 20 && max($kinds) <= 5 && count($kinds) === 10, 'twenty open, in the trades with most room first, so there are some of each', $kinds);
check(count(array_unique($names)) === 20 && count(array_unique(array_column($all, 'owner'))) === 20, 'and no two of the same name or the same owner');
check(!array_filter($names, fn (string $n): bool => !resident_named($n) || strlen($n) > 30) && !array_filter($all, fn (array $f): bool => (int)$f['npc'] !== 1 || MCC_FIRMS[$f['kind']]['class'] !== 1 || (int)$f['size'] !== 1 || (int)$f['wash'] + (int)$f['rough'] + (int)$f['ask'] !== 0 || $f['hiring'] === ''), 'all of them marked, small, honest, not for sale, and hiring', $names);
check($one('SELECT MAX(`money`) FROM `users` WHERE `user_level` = 0') === 1000, 'what an opening costs is made for it and gone with it');
check($one("SELECT COUNT(*) FROM `v4_wire` WHERE `text` LIKE '%(residents)%'") === 0 && $one("SELECT COUNT(*) FROM `v4_resident_news` WHERE `kind` = 'firm'") === 20, 'it is in their story book');
foreach ($ids as $id) {
    $f = firm_get($id);
    $free = resident_firm_free($f['kind'], 1, []);
    foreach (firm_places($f['kind'], 1) as $post => $n) {
        $full = ($full ?? 0) + ($free[$post] < 1 ? 1 : 0);               // residents may hold every place: they give it up when somebody asks, further down
    }
}

check($full === 0, 'with a place for a player at every post');

// a company of a player's own is worth the same whether they are there or not
$sum = function () use ($db): array {
    $db->exec('DELETE FROM `v4_firm_market`');
    $db->exec('DELETE FROM `v4_firm_days` WHERE `day` > ?', [firm_today() - 8]);
    $db->heard = [];
    firm_days_make(firm_today());
    foreach (array_keys(MCC_FIRMS) as $kind) {
        $x[$kind] = firm_market(firm_today() - 1, $kind, 7);
    }
    $rows = $db->all('SELECT `day`, `kind`, `pulls` FROM `v4_firm_market` ORDER BY `kind`');
    firm_days(firm_today() - 1, firm_today());
    return [$db->heard, $x, $rows, firm_rich('garage')];
};
$db->exec('UPDATE `users` SET `money` = 90000000, `level` = 60, `location` = 1 WHERE `userid` IN (2, 3)');
$a = firm_open(2, 'garage', 'Two');
$b = firm_open(3, 'press', 'Three');
$db->exec('UPDATE `v4_firms` SET `pull` = 137 WHERE `npc` = 0');
$db->exec('UPDATE `v4_firms` SET `pull` = 90000, `stars` = 10 WHERE `npc` = 1');
foreach ($db->all("SELECT `id` FROM `v4_firms` WHERE `kind` = 'garage'") as $f) {
    firm_book((int)$f['id'], ['sales' => 5000], firm_today() - 2);
}
$with = $sum();
$trades = firm_trades();
$db->exec('UPDATE `v4_firms` SET `npc` = 0 WHERE `npc` = 1');
$counted = $sum();
$db->exec("UPDATE `v4_firms` SET `npc` = 1, `state` = 'closed' WHERE `id` IN (" . implode(',', $ids) . ')');
$without = $sum();
$db->exec("UPDATE `v4_firms` SET `state` = 'open', `pull` = 100, `stars` = 5 WHERE `npc` = 1");
check(is_array($a) && is_array($b) && $with[0] === $without[0] && count($with[0]) > 10, 'everything the prices and the trade are made from is the same with twenty of them there and with none', [$a, $b]);
check($with[1] === $without[1] && $with[2] === $without[2] && $with[1]['garage'] < 1.0 + 1e-9, 'and so is what each trade comes to', [$with[1], $without[1]]);
check($with[0] !== $counted[0] && $with[1]['garage'] > $counted[1]['garage'], 'though it would not be, if they were counted');
check($with[3] == $without[3] && $with[3] != $counted[3], 'nor are they on the list of who earned most');
check($trades['garage']['open'] === 1 && $trades['garage']['npc'] === 2 && $trades['cart']['open'] === 0 && $trades['cart']['npc'] === 2, 'the list of trades counts them by themselves', $trades['garage']);
$db->exec('DELETE FROM `v4_firm_market`');
$g = (int)$db->value("SELECT `id` FROM `v4_firms` WHERE `npc` = 1 AND `kind` = 'garage' LIMIT 1");
$db->exec('UPDATE `v4_firms` SET `day` = `day` - 3');
$shifts = $one("SELECT COALESCE(SUM(`amount`), 0) FROM `v3_progress` WHERE `stat` = 'shifts'");
check(firm_settle($g, 3) === 3 && $one('SELECT COUNT(*) FROM `v4_firm_market`') === 0, 'closing a day of theirs writes down nothing that a player would read');
check($one("SELECT COALESCE(SUM(`amount`), 0) FROM `v3_progress` WHERE `stat` = 'shifts'") === $shifts, 'and residents who worked it get no credit');
firm_settle((int)$a['id'], 3);
check($one('SELECT COUNT(*) FROM `v4_firm_market`') === 3, 'a player\'s does');

// nobody can trade with one, bid with one, buy one or lean on one
$n = $one('SELECT COUNT(*) FROM `v4_firm_deals`');
$db->exec('UPDATE `v4_firms` SET `ask` = 5000 WHERE `id` = ?', [$g]);
$garage = (int)$a['id'];
$owner = $db->value('SELECT `owner` FROM `v4_firms` WHERE `id` = ?', [$g]);
check(is_string(firm_offer(4, $g, 5000)) && $one('SELECT COUNT(*) FROM `v4_firm_offers`') === 0 && $db->value('SELECT `owner` FROM `v4_firms` WHERE `id` = ?', [$g]) === $owner, 'one cannot be bought, whatever is written on it');
$db->exec('UPDATE `v4_firms` SET `ask` = 0 WHERE `id` = ?', [$g]);
$db->exec('UPDATE `v4_firms` SET `rough` = 1 WHERE `kind` = ?', ['garage']);
$two = firm_get($garage);
check(str_contains((string)firm_hit($garage, 2, $two['ver'], $g), 'not a rival') && $one('SELECT `cond` FROM `v4_firms` WHERE `id` = ?', [$g]) > 0, 'nor visited at night', firm_hit($garage, 2, $two['ver'], $g));
check(str_contains((string)firm_guard_offer($two, $g, 5000), 'not a rival'), 'nor offered protection');
$db->exec('UPDATE `v4_firms` SET `rough` = 0');
$brew = (int)$db->value("SELECT `id` FROM `v4_firms` WHERE `npc` = 1 AND `kind` = 'brewery' LIMIT 1");
$db->exec("UPDATE `v4_firms` SET `npc` = 0 WHERE `id` = ?", [$brew]);
$could = firm_deal_offer($two, $brew, 1, 100);
$db->exec("UPDATE `v4_firms` SET `npc` = 1 WHERE `id` = ?", [$brew]);
check(firm_deal_offer($two, $brew, 1, 100) === 'There is no such company to deal with.', 'nor sold to by contract', $could);
$db->exec('UPDATE `v4_firms` SET `till` = 90000000, `opened` = 1 WHERE `id` = ?', [$garage]);
tender_fill();
$db->heard = [];
tender_fill();
check(array_column($db->heard[0], 'n', 'kind') == ['garage' => 1, 'press' => 1], 'the city writes its tenders for players\' companies alone', $db->heard[0]);
$t = $db->row("SELECT * FROM `v4_tenders` WHERE `state` = 'open' AND `grp` = ?", [tender_group('garage')]);
$bid = tender_bid(2, $garage, (int)$t['id'], (int)$t['worth'], array_key_first(MCC_TENDER_PACES), array_key_first(tender_words()['promises']), [$g]);
check(is_string($bid) && $one('SELECT COUNT(*) FROM `v4_tender_sides`') === 0 && str_contains($bid, 'other players'), 'and none of theirs can be a partner in one', $bid);
firm_sweep(50);
check($one('SELECT COUNT(*) FROM `v4_firms` WHERE `npc` = 1 AND `day` < ?', [firm_today() - 1]) >= 1, 'the nightly round leaves them to their own');
$step(120);
check($one("SELECT COUNT(*) FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open' AND `day` < ?", [firm_today() - 1]) === 0, 'which sees to every one of them');

// a post
$db->exec('DELETE `s` FROM `v4_firm_staff` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `u`.`user_level` = 0');
$db->exec('UPDATE `users` SET `level` = 20 WHERE `userid` IN (2, 3, 4)');
$most = resident_post_wage('garage', 'mechanic', 20);
check($most === min(MCC_FIRMS['garage']['posts']['mechanic'][4], (int)(ordinary_day(20) * 0.04)) && resident_post_wage('ships', 'captain', 20) === (int)(ordinary_day(20) * 0.04), 'a hired hand\'s wage, or 4% of an ordinary day at your level if that is less');
check(str_contains((string)firm_ask(2, $g, 'mechanic', $most + 1), 'no more') && str_contains((string)firm_ask(2, $g, 'mechanic', 9999999), 'no more') && is_string(firm_ask(2, $g, 'mechanic', -5)), 'asking for more than that gets nowhere');
check(is_string(firm_ask(2, $g, 'captain', 0)), 'nor does a post they do not have');
$db->exec('UPDATE `v4_firms` SET `till` = 10000000 WHERE `npc` = 1');
$r = firm_ask(2, $g, 'mechanic', 0);
$step();
check(is_array($r) && $people($g) === [], 'nobody is answered in the same breath', $r);
check(MCC_RESIDENT_ANSWER[0] + 60 * MCC_RESIDENT_ANSWER[1] <= 1200, 'but there are ten minutes to spare of the half hour');
$db->exec('UPDATE `v4_firm_asks` SET `at` = `at` - ?', [MCC_RESIDENT_ANSWER[0] + 60 * MCC_RESIDENT_ANSWER[1]]);
$step();
check(($people($g)[2] ?? '') === 'mechanic' && $one('SELECT `wage` FROM `v4_firm_staff` WHERE `userid` = 2') === $most && str_contains($said(2), 'You start at'), 'then they are taken on, at what the post pays', $said(2));
$db->exec('UPDATE `v4_firms` SET `day` = `day` - 1 WHERE `id` = ?', [$g]);
$db->exec('UPDATE `v4_firm_staff` SET `since` = `since` - 172800');
$cash = (int)$user(2)['money'];
$was = progress_get(2, 'shifts');
$step();
check((int)$user(2)['money'] === $cash + $most && progress_get(2, 'shifts') === $was + 1 && ($one("SELECT SUM(`money`) FROM `v4_resident_book` WHERE `kind` = 'posts'")) === $most, 'paid at midnight, credited with the day, and in the books', (int)$user(2)['money'] - $cash);

$end = firm_midnight(firm_today() - 1);
$rows = fn (int $since): array => resident_firm_hours([['userid' => 2, 'wage' => 1000, 'since' => $since]], $end);
check($rows($end - 43200)[0]['wage'] === 500 && $rows($end - 86400 * 9)[0]['wage'] === 1000 && $rows($end) === [] && $rows($end + 5) === [], 'by the hour on the first day, and not at all for a day that was over');
$db->exec('UPDATE `v4_firms` SET `day` = `day` - 1 WHERE `id` = ?', [$g]);
$db->exec('UPDATE `v4_firm_staff` SET `since` = ? WHERE `userid` = 2', [time()]);
$cash = (int)$user(2)['money'];
$step();
check((int)$user(2)['money'] === $cash && firm_get($g)['day'] === firm_today() - 1, 'somebody who starts after midnight is not paid for the day before');
$db->exec('UPDATE `v4_firm_staff` SET `since` = `since` - 172800');

// two players, and one of each person
$db->exec("UPDATE `users` SET `lastip` = '10.9.9.9' WHERE `userid` IN (2, 3)");
$c = (int)$db->value("SELECT `id` FROM `v4_firms` WHERE `npc` = 1 AND `kind` = 'press' LIMIT 1");
$r = $ask(3, $c, array_key_first(MCC_FIRMS['press']['posts']));
$step();
check(is_array($r) && !isset($people($c)[3]) && str_contains($said(3), 'shares your computer') && $one('SELECT COUNT(*) FROM `v4_firm_asks`') === 0, 'somebody on the same address as one who has a post, in any of their companies, is told why not', $said(3));
$db->exec("UPDATE `users` SET `lastip` = '10.0.3.1' WHERE `userid` = 3");
$ask(3, $g, 'mechanic');
$step();
check(($people($g)[3] ?? '') === 'mechanic' && isset($people($g)[2]), 'a stranger is taken on', $said(3));
check(str_contains((string)firm_ask(4, $g, 'desk', 0), 'as many as they take'), 'two is as many as they take');
check(firm_get($g)['hiring'] === '', 'and the card is out of the window');
check(resident_firm_places('garage')['garage'][$g]['free'] === 0, 'with no place shown as free');

// away
$db->exec('UPDATE `users` SET `laston` = ? WHERE `userid` = 3', [time() - MCC_RESIDENT_POST_AWAY + 600]);
$step(3);
check(isset($people($g)[3]), 'nearly two days away is no matter');
$db->exec('UPDATE `users` SET `laston` = `laston` - 1200 WHERE `userid` = 3');
$db->exec('UPDATE `v4_firm_staff` SET `since` = `since` - 864000');
$step(2);
check(!isset($people($g)[3]) && str_contains($said(3), 'two days') && firm_get($g)['hiring'] !== '', 'two days and the post is somebody else\'s to ask for', $said(3));

// residents make way
$press = array_keys(MCC_FIRMS['press']['posts']);
$free = array_map('intval', array_column($db->all('SELECT `r`.`userid` FROM `v4_residents` AS `r` WHERE `r`.`state` = 1 AND NOT EXISTS (SELECT 1 FROM `v4_firms` AS `f` WHERE `f`.`owner` = `r`.`userid`) LIMIT 2'), 'userid'));
foreach ($free as $id) {
    $db->exec('DELETE FROM `v4_firm_staff` WHERE `userid` = ?', [$id]);  // whatever they did before
    $db->run('INSERT INTO `v4_firm_staff` (`userid`, `firm`, `post`, `wage`, `since`) VALUES (?, ?, ?, 100, ?)', [$id, $c, $press[0], time()]);
}
check(resident_firm_places('press')['press'][$c]['posts'][$press[0]] === 2, 'places residents hold are places a player can have');
$db->exec('UPDATE `users` SET `laston` = ? WHERE `userid` = 4', [time()]);
$ask(4, $c, $press[0]);
$step();
$now = $people($c);
check(($now[4] ?? '') === $press[0] && count(array_intersect($free, array_keys($now, $press[0], true))) <= 1, 'one of them goes when a player asks', $now);
check(count(array_filter($now, fn (string $p): bool => $p === $press[0])) <= firm_places('press', 1)[$press[0]], 'and nobody is squeezed in');
for ($i = 0; $i < 30; $i++) {
    $db->transaction(function () use ($c): void {
        $f = firm_get($c, true);
        resident_firm_crew($f);
        firm_save($f);
    });
}
$held = array_count_values($people($c));
check($held == firm_places('press', 1), 'however long it goes on, every place is filled and none twice', $held);
// and with residents in every chair, a player who asks for any post has it with the answer. This is the promise that used to be kept by leaving a chair empty
foreach ($press as $post) {
    $db->exec('DELETE FROM `v4_firm_staff` WHERE `userid` = 4');
    $db->transaction(function () use ($c): void {
        $f = firm_get($c, true);
        resident_firm_crew($f);
        firm_save($f);
    });
    $packed = array_count_values($people($c)) == firm_places('press', 1);
    $shown = resident_firm_places('press')['press'][$c]['posts'][$post];
    $db->exec('UPDATE `users` SET `laston` = ? WHERE `userid` = 4', [time()]);
    $ask(4, $c, $post);
    $step();
    $now = $people($c);
    check($packed && $shown >= 1 && ($now[4] ?? '') === $post && array_count_values($now) == firm_places('press', 1), "full of residents, and a player who asks to be {$post} gets it with the answer", [$packed, $shown, $now, $said(4)]);
}

// nor do residents' wages stand in the way: with a till that could never carry all of them and one more, whoever it can carry alone gets any post, full or free
foreach ([true, false] as $packed) {
    foreach ($press as $post) {
        $db->exec('DELETE FROM `v4_firm_staff` WHERE `userid` = 4');
        $db->exec('UPDATE `v4_firms` SET `till` = 10000000 WHERE `id` = ?', [$c]);
        $db->transaction(function () use ($c): void {
            $f = firm_get($c, true);
            resident_firm_crew($f);
            firm_save($f);
        });
        $packed || $db->exec('DELETE FROM `v4_firm_staff` WHERE `firm` = ? AND `post` = ?', [$c, $post]);
        $db->exec('UPDATE `v4_firm_staff` SET `since` = ? WHERE `firm` = ?', [time(), $c]);
        $cheap = min(array_column(MCC_FIRMS['press']['posts'], 4));
        $pay = max($cheap, resident_post_wage('press', $post, (int)$user(4)['level']));
        $db->exec('UPDATE `v4_firms` SET `till` = ? WHERE `id` = ?', [3 * $pay + 200, $c]);
        $bill = firm_reserve($c);
        $db->transaction(function () use ($c): void {
            $f = firm_get($c, true);
            resident_firm_card($f);
            firm_save($f);
        });
        $shown = resident_firm_places('press')['press'][$c]['posts'][$post];
        $db->exec('UPDATE `users` SET `laston` = ? WHERE `userid` = 4', [time()]);
        $ask(4, $c, $post);
        $step();
        $now = $people($c);
        check(3 * $bill > 3 * $pay + 200 && $shown >= 1 && ($now[4] ?? '') === $post && 3 * firm_reserve($c) <= firm_get($c)['till'], ($packed ? 'full' : 'one chair empty') . " and little in the till, and a player who asks to be {$post} gets it, while residents the till cannot carry as well go", [$bill, $pay, $shown, $now, firm_get($c)['till'], $said(4)]);
    }
}
$db->exec('UPDATE `v4_firms` SET `till` = 10000000 WHERE `id` = ?', [$c]);

// an empty till promises nothing
$k = (int)$db->value("SELECT `id` FROM `v4_firms` WHERE `npc` = 1 AND `kind` = 'laundry' LIMIT 1");
$db->exec('UPDATE `v4_firms` SET `till` = 10 WHERE `id` = ?', [$k]);
$db->exec('UPDATE `users` SET `laston` = ? WHERE `userid` = 3', [time()]);
$ask(3, $k, array_key_first(MCC_FIRMS['laundry']['posts']));
$step();
check(!isset($people($k)[3]) && str_contains($said(3), 'not enough in the till'), 'a company that is short says so', $said(3));

// the owner's day
$db->exec('UPDATE `v4_firms` SET `till` = 5000000 WHERE `id` = ?', [$g]);
$f = firm_get($g);
$f['st']['look'] = 0;
$f['st']['slack'] = 0;
firm_save($f);
$db->exec('UPDATE `v4_firm_staff` SET `wage` = 90000 WHERE `userid` = 2');
resident_firm_look($g);
$f = firm_get($g);
$o = $user($f['owner']);
check($f['till'] < 5000000 && $f['till'] >= resident_firm_float($f, 0) && (int)$o['money'] <= resident_pocket((int)$o['level']), 'the owner takes out what is over, and has no more on them than anybody', [$f['till'], $o['money']]);
check($one('SELECT `wage` FROM `v4_firm_staff` WHERE `userid` = 2') === resident_post_wage('garage', 'mechanic', 20), 'a wage above what the level pays comes down');

// closing
$f['st']['arrears'] = 99999999;
$f['opened'] = time() - 30 * 86400;
$db->exec('UPDATE `v4_firms` SET `opened` = ? WHERE `id` = ?', [$f['opened'], $g]);
firm_save($f);
resident_firm_look($g);
$f = firm_get($g);
check(($f['st']['down'] ?? 0) === firm_today() + MCC_RESIDENT_FIRM_DOWN && $f['hiring'] === '' && str_contains($said(2), 'closes for good'), 'one that is behind with the rent gives notice, to whoever works there too', $said(2));
check(str_contains((string)firm_ask(3, $g, 'mechanic', 0), 'closing down') && $one("SELECT COUNT(*) FROM `v4_resident_news` WHERE `text` LIKE 'is closing%'") === 1, 'takes nobody on, and it is news once');
$f['st']['down'] = firm_today();
$f['till'] = 0;
firm_save($f);
$db->run('INSERT INTO `v4_firm_owed` (`firm`, `userid`, `amount`) VALUES (?, 2, 777)', [$g]);
$cash = (int)$user(2)['money'];
$rich = (int)$user((int)$f['owner'])['money'];
resident_firm_look($g);
$f = firm_get($g);
check($f['state'] === 'closed' && $f['owner'] === null && $f['till'] === 0 && $people($g) === [] && (int)$user(2)['money'] >= $cash + 777 && $one('SELECT COUNT(*) FROM `v4_firm_owed` WHERE `firm` = ?', [$g]) === 0, 'three days on it closes, and what it owed is paid', (int)$user(2)['money'] - $cash);
check($one("SELECT MAX(`money`) FROM `users` WHERE `user_level` = 0") <= resident_pocket(40), 'nobody is the richer for the rest');
$good = ['st' => ['arrears' => 0], 'kind' => 'press', 'size' => 1] + firm_get($c);
check(resident_firm_fails($good, 20, [1, 1], false) === '' && resident_firm_fails($good, 21, [1, 4], false) === '' && resident_firm_fails($good, 21, [3, 3], true) !== '' && resident_firm_fails($good, 400, [6, 6], true) === '', 'the rule for closing: three weeks old, and two bad weeks running');

// owners and workers who leave the city
$who = (int)firm_get($c)['owner'];
$db->exec('UPDATE `v4_firm_asks` SET `at` = 0');
$db->exec('UPDATE `v4_firm_staff` SET `wage` = 1000, `since` = ? WHERE `userid` = 4 AND `firm` = ?', [time() - 9 * 86400, $c]);
$was = [firm_get($c)['day'], (int)$user(4)['money']];
$db->exec('UPDATE `v4_firms` SET `day` = ? WHERE `id` = ?', [firm_today() - 3, $c]);
$hours = time() - firm_midnight(firm_today() - 3);
resident_quietly(fn () => resident_depart($who));
check(firm_get($c)['state'] === 'closed' && $people($c) === [] && (int)$db->value('SELECT `state` FROM `v4_residents` WHERE `userid` = ?', [$who]) === 0, 'an owner who leaves the city shuts up shop first', $people($c));
check($one('SELECT COUNT(*) FROM `v4_firm_staff` WHERE `userid` = 4') === 0, 'and the player who worked there is free to go elsewhere');
$got = (int)$user(4)['money'] - $was[1];
check(abs($got - intdiv(1000 * $hours, 86400)) <= 2 && $got >= 2000, 'with the wage of two days that had not been closed yet, and of today', [$got, $hours, $was]);
$s = $db->row('SELECT `s`.* FROM `v4_firm_staff` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` AND `u`.`user_level` = 0 LIMIT 1');
if ($s === null) {
    $id = (int)$db->value("SELECT `id` FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open' AND `kind` = 'brewery' LIMIT 1");
    $db->run('INSERT INTO `v4_firm_staff` (`userid`, `firm`, `post`, `wage`, `since`) VALUES (?, ?, ?, 100, ?)', [$free[1], $id, 'cellar', time()]);
    $s = ['userid' => $free[1]];
}
resident_quietly(fn () => resident_depart((int)$s['userid']));
check($one('SELECT COUNT(*) FROM `v4_firm_staff` WHERE `userid` = ?', [$s['userid']]) === 0, 'a worker who leaves gives up the post');

// fewer residents, less for each company, and nobody is told to close
$open = $one("SELECT COUNT(*) FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open' AND `st` NOT LIKE '%\"down\":%'");
$crowd = function (): float {
    unset($GLOBALS['mcc_resident_trades']);
    return resident_firm_crowd('garage');
};
$db->exec("UPDATE `v4_firms` SET `pull` = 300 WHERE `kind` = 'garage'");
$with = $crowd();
$db->exec('UPDATE `v4_residents` SET `state` = 2 WHERE `state` = 1 ORDER BY `userid` DESC LIMIT 40');
resident_here_new();                                                     // put aside by hand, so nobody has said that the number is another
$without = $crowd();
$db->exec('UPDATE `v4_residents` SET `state` = 1 WHERE `state` = 2');
resident_here_new();
$step();
check($without < $with && $with < 1 && $one("SELECT COUNT(*) FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open' AND `st` NOT LIKE '%\"down\":%'") === $open, 'fewer residents leave less for each of their companies, and it is up to the owners what they make of that', [$with, $without]);

// stalls
$db->exec('DELETE FROM `itemmarket`');
$db->exec('DELETE FROM `v3_stall_stock`');
$db->exec('DELETE FROM `v3_stalls`');
$rs = $db->all('SELECT * FROM `v4_residents` WHERE `state` = 1');
$db->exec("UPDATE `v4_residents` SET `trade` = 'pawn'");
$db->exec('UPDATE `users` SET `money` = 50000 WHERE `user_level` = 0');
resident_prices_keep();
$priced = $one('SELECT COUNT(*) FROM `v4_resident_prices` WHERE `ask` > 0');
check($priced > 0, 'they know what things are worth');
for ($i = 0; $i < 12 || ($i < 200 && $one('SELECT COUNT(*) FROM `v3_stall_stock`') === 0); $i++) {       // a turn may also take the last thing off again
    foreach (array_slice($rs, 0, 8) as $r) {
        $u = $user((int)$r['userid']);
        resident_as($u, fn (): bool => resident_stall(['trade' => 'pawn'] + $r, $u));
    }
}
$stalls = $db->all('SELECT * FROM `v3_stalls`');
check(count($stalls) === 1 && resident_marked($stalls[0]['name']) && strlen($stalls[0]['name']) <= 40, 'sixty residents keep one stall, and it is marked', $stalls);
$n = $one('SELECT COUNT(*) FROM `v3_stall_stock`');
check($n > 0 && $n <= MCC_RESIDENT_STALL_LINES && $one('SELECT COUNT(*) FROM `v3_stall_stock` AS `s` INNER JOIN `v4_resident_prices` AS `p` ON `p`.`item` = `s`.`item` WHERE `s`.`price` < `p`.`ask` OR `s`.`qty` > 4') === 0, 'a few things on it, none under what they would ask at the market', $n);
$db->exec('DELETE FROM `v3_stall_stock`');
$db->exec("INSERT INTO `itemmarket` (`imITEM`, `imADDER`, `imPRICE`, `imCURRENCY`, `imQTY`) SELECT `item`, 2, 5000000, 'money', 1 FROM `v4_resident_prices` WHERE `ask` > 0");
$r = $db->row('SELECT * FROM `v4_residents` WHERE `userid` = ?', [$stalls[0]['userid']]);
$db->exec('UPDATE `users` SET `money` = 500000 WHERE `user_level` = 0');
// now and then the only thing on it is taken off again
for ($i = 0; $i < 40 && ($i < 20 || $one('SELECT COUNT(*) FROM `v3_stall_stock`') === 0); $i++) {
    $u = $user((int)$r['userid']);
    resident_as($u, fn (): bool => resident_stall(['trade' => 'pawn'] + $r, $u));
}
check($one('SELECT COUNT(*) FROM `v3_stall_stock`') > 0 && $one('SELECT MIN(`price`) FROM `v3_stall_stock`') >= 5000000, 'and never under a player who sells the same thing');
$it = $db->row('SELECT * FROM `v3_stall_stock` LIMIT 1');
$db->insert('v3_stalls', ['userid' => 2, 'name' => 'Mine', 'opened' => 1]);
$db->insert('v3_stall_stock', ['userid' => 2, 'item' => $it['item'], 'qty' => 1, 'price' => $it['price']]);
check((int)stall_directory()[0]['userid'] === 2 && (int)stall_find((string)$db->value('SELECT `itmname` FROM `items` WHERE `itmid` = ?', [$it['item']]))[0]['userid'] === 2, 'players\' stalls stand first, and first at the same price');
check($one("SELECT COUNT(*) FROM `inventory` WHERE `inv_userid` = ?", [$r['userid']]) === 0, 'nothing is left in a resident\'s bag');

// one company that cannot be seen to, in front of the others
$db->exec("DELETE FROM `v4_firm_asks`");
$two = $db->all("SELECT `id` FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open' ORDER BY `id` LIMIT 2");
while (count($two) < 2) {
    resident_firm_open();
    $two = $db->all("SELECT `id` FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open' ORDER BY `id` LIMIT 2");
}
$db->exec("UPDATE `v4_firms` SET `day` = ? WHERE `npc` = 1", [firm_today() - 2]);
$db->exec("UPDATE `v4_firms` SET `kind` = 'nothing', `day` = `day` - 1 WHERE `id` = ?", [$two[0]['id']]);
$log = ini_set('error_log', $trouble = tempnam(sys_get_temp_dir(), 'mcc'));
$m = ['firm' => PHP_INT_MAX];
for ($i = 0; $i < 40; $i++) {
    resident_quietly(function () use (&$m): void {
        resident_firms_step($m);
    });
}
ini_set('error_log', (string)$log);
check($one("SELECT COUNT(*) FROM `v4_firms` WHERE `npc` = 1 AND `state` <> 'closed' AND `day` < ? AND `id` <> ?", [firm_today() - 1, $two[0]['id']]) === 0 && isset($m['stuck']['f' . $two[0]['id']]) && substr_count((string)file_get_contents($trouble), 'Residents: ') === 1, 'a company that cannot be seen to is said once, and holds up none of the others', [$m, file_get_contents($trouble)]);
unlink($trouble);
$db->exec('DELETE FROM `v4_firms` WHERE `id` = ?', [$two[0]['id']]);

// the day's prices, with a row of them held by somebody else
firm_days_make(firm_today());
$other = new mysqli($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->exec("UPDATE `v4_firm_days` SET `prices` = '' WHERE `day` = ?", [firm_today()]);
$other->query('START TRANSACTION');
$other->query('SELECT * FROM `v4_firm_days` FOR UPDATE')->fetch_all();
resident_quietly(fn () => firm_days_make(firm_today()));
check($db->value('SELECT `prices` FROM `v4_firm_days` WHERE `day` = ?', [firm_today()]) === '' && (int)$other->query("SELECT IS_FREE_LOCK(CONCAT('mcc_firm_day', '_', LEFT(MD5(DATABASE()), 16)))")->fetch_row()[0] === 1, 'a day that could not be written down leaves nobody waiting for it');
$other->close();
firm_days_make(firm_today());
check(count(array_unique(MCC_RESIDENT_FIRM_CARDS)) >= 12, 'a dozen companies have a dozen different cards in the window');
echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
