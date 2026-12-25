<?php
/**
 * LMCodes: who came out on top among the residents, below the page. tests/v4/power.py runs this against a fresh game:  php tests/v4/power_engine.php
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
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : "\n      " . substr((string)json_encode($detail, JSON_PARTIAL_OUTPUT_ON_ERROR), 0, 500)) . "\n";
    $failed += $ok ? 0 : 1;
}
$one = fn (string $sql, array $p = []): int => (int)$db->value($sql, $p, 0);
$name = fn (int $id): string => (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$id]);

echo "An empty city\n";
foreach (['v4_resident_gangs', 'v4_resident_news', 'v4_resident_sway', 'v4_power_log', 'v4_firms'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}
check(power_people() === [] && power_gangs() === [] && power_firms() === [] && power_feuds([]) === [] && power_reckon() === '', 'nobody, and nothing to say about them');
check(power_count()['here'] === 0 && str_contains(power_split_html(power_count()), 'pw-split') && str_contains(power_steps_html([]), 'Give them a week'), 'and nothing is divided by them');

echo "Two hundred of them\n";
for ($n = 0; $n < 200; $n++) {
    resident_arrive($n);
}
$ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
check(count($ids) === 200, 'two hundred moved in', count($ids));
$db->exec('UPDATE `users` SET `gang` = 0, `money` = 100, `bankmoney` = -1, `cybermoney` = -1 WHERE `user_level` = 0');
$gang = function (string $title, int $boss, int $respect, array $in) use ($db): int {
    static $n = 0;
    $id = $db->insert('gangs', ['gangNAME' => $title, 'gangDESC' => '', 'gangAMENT' => '', 'gangPREF' => '', 'gangRESPECT' => $respect, 'gangPRESIDENT' => $boss, 'gangCAPACITY' => 40]);
    $db->insert('v4_resident_gangs', ['gang' => $id, 'charter' => 'test' . ++$n, 'city' => 1, 'made' => time()]);
    $db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` IN (' . implode(',', [$boss, ...$in]) . ')', [$id]);
    return $id;
};
$small = $gang('The Small Hours (residents)', $ids[0], 50, [$ids[1]]);
$large = $gang('O&#039;Hara &amp; Sons (residents)', $ids[2], 900, [$ids[3], $ids[4], $ids[5]]);
$firm = fn (int $owner, string $kind, int $size, string $title): int => $db->insert('v4_firms', ['owner' => $owner, 'class' => MCC_FIRMS[$kind]['class'], 'kind' => $kind, 'name' => $title, 'size' => $size, 'opened' => time(), 'day' => firm_today(), 'tended' => firm_today(), 'st' => '{}', 'npc' => 1]);
$stand = $firm($ids[6], 'stand', 1, 'Corner Papers (residents)');
$garage = $firm($ids[7], 'garage', 1, 'Cog & Sons (residents)');
$players = $firm(2, 'ships', 3, 'Mine');
$db->insert('v4_firm_staff', ['userid' => $ids[8], 'firm' => $garage, 'post' => 'desk', 'wage' => 10, 'since' => time()]);

$db->exec('INSERT INTO `v4_resident_hands` (`userid`, `firm`, `wage`, `since`) VALUES (?, ?, 5, 0), (?, ?, 5, 0)', [$ids[18], $garage, $ids[19], $garage]);
$g = power_gangs();
if (!function_exists('resident_gangs_top')) {
    check(array_keys($g) === [$large, $small], 'gangs by respect', $g);
}
check($g[$large]['members'] === 4 && $g[$large]['name'] === "O'Hara & Sons (residents)" && $g[$large]['boss'] === $ids[2] && $g[$large]['turf'] === 0, 'with their number and whoever is in charge', $g[$large]);
$f = power_firms();
check(array_keys($f) === [$garage, $stand], 'companies by what has gone into them, and no player\'s among them', $f);
check($f[$garage]['worth'] === firm_worth($db->row('SELECT * FROM `v4_firms` WHERE `id` = ?', [$garage])) && $f[$garage]['staff'] === 3, 'worth what the company itself says, with everybody counted who works there, at a post or on the payroll');
$db->exec('DELETE FROM `v4_resident_hands`');
$db->insert('v4_firms', ['owner' => $ids[9], 'class' => 1, 'kind' => 'stand', 'name' => 'Shut', 'state' => 'closed', 'opened' => 1, 'day' => 1, 'tended' => 1, 'st' => '{}']);
check(!in_array('Shut', array_column(power_firms(), 'name'), true) && power_holds([$ids[9]])[$ids[9]] === [], 'one that has closed counts for nobody');

echo "Whose word counts\n";
$p = power_people();
check(array_column($p, 'userid') === [...array_column(power_gangs(), 'boss'), $ids[7], $ids[6]], 'before anybody has clout it is whoever has a gang or a company', array_column($p, 'name'));
foreach ([$ids[20] => 500, $ids[21] => 400, $ids[2] => 300, $ids[22] => 200] as $id => $n) {
    sway_give($id, $n);
}
$p = power_people();
check(array_column($p, 'userid') === [$ids[20], $ids[21], $ids[2], $ids[22]] && array_column($p, 'place') === [1, 2, 3, 4], 'then it is clout', $p);
check($p[2]['holds'][0][0] === 'gang' && $p[2]['holds'][0][1] === "leads O'Hara & Sons", 'with what they run', $p[2]);
check(!in_array(2, array_column($p, 'userid'), true), 'a player has none, and is not on the steps');
check(power_of($ids[22])['place'] === 4 && power_of($ids[50]) === null && power_panel($ids[50]) === '', 'a profile says where they stand, and nothing of the many who do not');
check(str_contains(power_panel($ids[2]), 'O&#039;Hara &amp; Sons') && str_contains(power_panel($ids[2]), '300 clout, 3rd in'), 'and makes the name safe', power_panel($ids[2]));

echo "Monday\n";
check(power_reckon() === '' && $one('SELECT COUNT(*) FROM `v4_power_log`') === 0, 'the first Monday has nothing to compare with');
check($one('SELECT `place` FROM `v4_resident_sway` WHERE `userid` = ?', [$ids[21]]) === 2, 'but it writes the places down');
sway_give($ids[22], 1000);
sway_give($ids[20], -495);
sway_give($ids[23], 450);
$line = power_reckon();
check(str_starts_with($line, $name($ids[23]) . ' rose furthest this week, out of nowhere to 2nd.') && str_ends_with($line, $name($ids[20]) . ' fell furthest, from 1st to 5th.'), 'the next says who rose and who fell', $line);
$r = $db->row('SELECT * FROM `v4_power_log`');
check([(int)$r['weight'], $r['field'], (int)$r['who'], (int)$r['other']] === [3, 'city', $ids[23], $ids[20]], 'on the record, for good', $r);
check(array_column(power_people(), 'was') === [1, 2, 3, 4, 5], 'and starts again from there');
$db->exec('UPDATE `v4_resident_sway` SET `clout` = `clout` - CEIL(`clout` * 10 / 100)');
check(power_reckon() === '', 'when it only wears off nobody has moved');
$m = ['reckon' => turf_week()];
sway_give($ids[24], 9000);
($GLOBALS['mcc_resident_steps']['reckon']['do'])($m);
check($one("SELECT COUNT(*) FROM `v4_power_log` WHERE `kind` = 'reckoning'") === 1, 'once a week');
$m = ['reckon' => '2001-W01'];
($GLOBALS['mcc_resident_steps']['reckon']['do'])($m);
check($one("SELECT COUNT(*) FROM `v4_power_log` WHERE `kind` = 'reckoning'") === 2 && $m['reckon'] === turf_week(), 'and every week');

echo "The count\n";
$db->exec('UPDATE `users` SET `money` = 1000000 WHERE `userid` = ?', [$ids[60]]);
$c = power_count();
check([$c['here'], $c['heads'], $c['gang'], $c['staff'], $c['rest']] === [200, 4, 4, 1, 191], 'everybody is counted once', $c);
check($c['money'] === 199 * 100 + 1000000 && ($c['ten'] === 1000000 + 900 || function_exists('resident_richest')) && $c['rich'][0][0] === $ids[60], 'no account at the bank is not a debt', $c);
($GLOBALS['mcc_resident_steps']['power']['do'])($m);
($GLOBALS['mcc_resident_steps']['riches']['do'])($m);
$set = get_site_settings();
check(power_counted()['here'] === 200 && strlen((string)$set['resident_power']) < 2000, 'and is kept, small, where every page has it already', strlen((string)$set['resident_power']));
check(str_contains(power_teaser(), "O'Hara") || str_contains(power_teaser(), 'O&#039;Hara'), 'the line on other pages comes from it', power_teaser());

echo "The Wire\n";
$db->exec('DELETE FROM `v4_resident_news`');
$db->exec('DELETE FROM `v4_power_log`');
$m = [];
$a = $name($ids[30]);
power_note('gang', 'coup', "{$a} took the chair.", ['weight' => 3, 'who' => $ids[30], 'gang' => $small]);
power_note('gang', 'joined', "{$a} joined.", ['weight' => 2, 'who' => $ids[30]]);
power_note('hall', 'won', 'player1 won Harrow Cross.', ['weight' => 3, 'who' => 2]);
power_note('firm', 'sold', "The works went to {$a}.", ['weight' => 3, 'who' => $ids[31]]);
check(power_to_wire($m) && $db->value('SELECT `text` FROM `v4_resident_news`') === 'took the chair.' && $one('SELECT `a` FROM `v4_resident_news`') === $ids[30] && $one('SELECT `big` FROM `v4_resident_news`') === 3, 'history goes into the story book, after the name');
check(power_to_wire($m) && $db->value('SELECT `text` FROM `v4_resident_news` ORDER BY `id` DESC LIMIT 1') === "The works went to {$a}." && $one('SELECT `a` FROM `v4_resident_news` ORDER BY `id` DESC LIMIT 1') === 0, 'or by itself. What a player did, and what is only news, is passed over');
check(!power_to_wire($m) && $one('SELECT COUNT(*) FROM `v4_resident_news`') === 2, 'nothing twice');
resident_news('gang', $ids[32], 'has a new gang', 1, 3, 0, $large);
power_note('gang', 'made', $name($ids[33]) . ' has made a gang.', ['weight' => 3, 'who' => $ids[33], 'gang' => $large]);
check(!power_to_wire($m), 'nor what the book has been told of already');
for ($i = 40; $i < 45; $i++) {
    power_note('city', 'x', $name($ids[$i]) . ' did something large.', ['weight' => 3, 'who' => $ids[$i]]);
}
$n = 0;
while (power_to_wire($m)) {
    $n++;
}
check($n === MCC_POWER_WIRE - 2, 'and no more than a few a day', $n);

echo "The record\n";
$db->exec('DELETE FROM `v4_power_log`');
$got = power_record('', false, 1);
check($got['from'] === 'news' && count($got['rows']) === 3 && str_ends_with($got['rows'][1]['line'], 'has a new gang.'), 'while there is none it is read from the story book', $got);
for ($i = 0; $i < 60; $i++) {
    power_note(['hall', 'gang', 'firm'][$i % 3], 'x', "Line {$i} <b>", ['weight' => $i % 2 + 1]);
}
$got = power_record('', false, 1);
check($got['from'] === 'power' && $got['pages'] === 2 && count($got['rows']) === 25 && min(array_column($got['rows'], 'weight')) >= 2, 'news only, by the page', $got['pages']);
check(power_record('', true, 99)['page'] === 3 && count(power_record('', true, 99)['rows']) === 10, 'a page past the end is the last one, and small things are there for the asking');
check(array_unique(array_column(power_record('gang', true, 1)['rows'], 'field')) === ['gang'] && power_record('city', true, 1)['rows'] === [], 'by what it is about');
$x = power_lines([['line' => "{$a} beat {$name($ids[31])} of O'Hara & Sons <i>.", 'who' => $ids[30], 'other' => $ids[31], 'gang' => $large, 'firm' => 0]])[0]['html'];
check(substr_count($x, '<a ') === 3 && str_contains($x, "ID={$large}'>O&#039;Hara &amp; Sons</a>") && str_contains($x, '&lt;i&gt;'), 'names are links, and the rest is only words', $x);

echo "Why nobody comes\n";
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'engine_clock_at'");
$least = MCC_RESIDENT_MOST_ALONE;
check([resident_held_back(200, 100, false), resident_held_back(200, 300, true), resident_held_back($least - 1, 9000, false)] === ['', 'paused', ''], 'not when it is full, and never the first of them');
$set = get_site_settings();
check(resident_held_back($least, 9000, false) === 'timer', 'without a timer it says so');
$db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_clock_at'", [(string)time()]);
$set = get_site_settings();
$db->exec('UPDATE `v4_residents` SET `due` = ?', [time() + 900]);
check(resident_held_back($least, 9000, false) === '', 'with one they come');
$db->exec('UPDATE `v4_residents` SET `due` = ?', [time() - 900]);
check(resident_held_back($least, 9000, false) === 'late', 'but not when too many are waiting');

echo "\n" . ($failed ? "{$failed} failed\n" : "all good\n");
exit($failed ? 1 : 0);
