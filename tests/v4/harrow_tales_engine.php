<?php
/**
 * LMCodes: what the city hears of Old Man Harrow: how often, of what, that it is never the same twice, that it never says who he is before he does, and what happens on the day he does.
 * tests/v4/harrow_tales.py runs this against a fresh game:  php tests/v4/harrow_tales_engine.php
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
if (($argv[1] ?? '') === 'name') {                       // one of two hands on the same button
    echo json_encode(harrow_reveal(1, 'HARROW', 1));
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
$errors = tempnam(sys_get_temp_dir(), 'ht_');
ini_set('error_log', $errors);
$now = time();
$him = function (array $set) use ($db): void {           // the row, as it is to be, and everything else forgotten
    $set += ['rate' => 10, 'rate_was' => 10, 'rate_at' => 0, 'strike' => 0, 'cap' => 0, 'cap_until' => 0, 'shown' => 0, 'shown_as' => 0];
    $db->exec('UPDATE `v4_harrow` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", array_keys($set))) . ' WHERE `id` = 1', array_values($set));
    foreach (['v4_harrow_plots', 'v4_harrow_orders', 'v4_harrow_payers', 'v4_resident_news', 'v4_wire'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    harrow(true);
};
$last = fn (): string => (string)$db->value("SELECT `text` FROM `v4_resident_news` WHERE `kind` = 'harrow' ORDER BY `id` DESC LIMIT 1", [], '');
$bare = fn (array $lines): array => array_map(fn (string $l): string => ltrim($l, '~'), $lines);
$w = harrow_words();

echo "# the words\n";
$all = [];
array_walk_recursive($w, function (string $l) use (&$all): void {
    $all[] = $l;
});
check(count($all) >= 100 && count(array_unique($bare($all))) === count($all), 'over a hundred lines, and no two the same', count($all));
check(!array_filter($all, fn (string $l): bool => strlen(str_replace('{him}', str_repeat('x', 25), ltrim($l, '~'))) >= 190), 'all of them short enough to print');
check(!array_filter($all, fn (string $l): bool => preg_match('/\bstaff\b|admin|moderator|\bowner\b|the game|\bplayers?\b|computer|vault|\$|\d|\x{2014}|--/iu', $l) === 1), 'no figure, no vault, and nothing about who sits where', array_values(array_filter($all, fn (string $l): bool => preg_match('/\bstaff\b|admin|moderator|\bowner\b|the game|\bplayers?\b|computer|vault|\$|\d|--/i', $l) === 1)));
check(!array_filter(array_merge(...array_values($w['wire'])), fn (string $l): bool => !str_contains($l, 'Harrow') || str_contains($l, '(resident') || str_contains($l, '{') || courier_tell(ltrim($l, '~')) !== null), 'every line for the Wire has his name in it, is of nobody\'s, and is mistaken for no other news');
$marks = array_map(harrow_mark(...), array_merge(...array_values($w['wire'])));
check(count(array_unique($marks)) === count($marks), 'and can be told from the others by its mark');
$unseen = '/(nobody|never|no one).{0,30}\bseen\b.{0,20}(him|harrow)|who he is|empty chair|photograph/i';
foreach (['wire', 'says', 'cab'] as $part) {
    $flat = [];
    $w[$part] === array_values($w[$part]) ? $flat = $w[$part] : array_walk_recursive($w[$part], function (string $l) use (&$flat): void { $flat[] = $l; });
    check(!preg_grep($unseen, harrow_true($flat, true)), "once he is known nothing says that nobody knows him: {$part}", array_values(preg_grep($unseen, harrow_true($flat, true))));
}
$paper = courier_words('stories');
$feed = feed_book('events');
$rest = json_encode([$paper['harrow'], $paper['harrowname'], $paper['harrowafter'], $feed['harrow'], $feed['harrowname'], $feed['harrowafter'], MCC_HARROW_IS]);
check(!preg_match('/\bstaff\b|admin|moderator|\bowner\b|\bplayers?\b|vault/i', $rest), 'nor do the paper and Earwig say more');
check(count($feed['harrow']) >= 10 && count($feed['harrowname']) >= 4 && !array_diff(array_column([...$feed['harrow'], ...$feed['harrowname']], 'voice'), array_keys(feed_cast())), 'and those who talk of him on Earwig are people the city knows');

$known = [];
array_walk_recursive($paper['harrowafter'], function (mixed $l) use (&$known): void { $known[] = (string)$l; });
array_walk_recursive($feed['harrowafter'], function (mixed $l) use (&$known): void { $known[] = (string)$l; });
check(count($feed['harrowafter']) >= 8 && !array_diff(array_column($feed['harrowafter'], 'voice'), array_keys(feed_cast())) && !preg_grep($unseen, str_replace('There is a photograph now', '', $known)), 'what the paper and Earwig have for the time after he is known does not wonder who he is', array_values(preg_grep($unseen, $known)));

echo "# whose name it is\n";
$bad = array_filter(['Old Man Harrow', 'old  man harrow', 'OldManHarrow', '01d Man Harr0w', 'Old Man Harow', 'Harrow', 'Mr Harrow', 'Old-Man_Harrow'], fn (string $n): bool => !staff_name_harrow($n) || firm_name($n) !== null || staff_name_taken($n) === '');
check(!$bad && !preg_match('/staff|admin/i', staff_name_taken('Old Man Harrow') . firm_name_wrong('Old Man Harrow')), 'nobody can call themselves by his name, or a company, and it is not said why', [$bad, staff_name_taken('Old Man Harrow')]);
$bad = array_filter(['Harrow Cross Garage', 'Harrowgate', 'Harold', 'Old Man River', 'Sam Harrow'], fn (string $n): bool => staff_name_harrow($n) || firm_name($n) !== $n || staff_name_taken($n) !== '');
check(!$bad, 'the name of the city, and what only sounds like him, are anybody\'s', $bad);

echo "# what is told\n";
$h = 3600;
$d = 86400;
$plot = fn (int $ended, int $took = 0) => $db->insert('v4_harrow_plots', ['began' => $now - 5 * $d, 'due' => $now, 'ended' => $ended, 'took' => $took, 'st' => '[]']);
$order = fn (string $state, int $player = 0) => $db->insert('v4_harrow_orders', ['city' => 1, 'don' => 5, 'player' => $player, 'kind' => 'tax', 'state' => $state, 'at' => $now - $d, 'due' => $now - $h, 'done' => $now - $h]);
$cases = [
    'up' => [['rate' => 15, 'rate_at' => $now - $h], null],
    'down' => [['rate' => 5, 'rate_at' => $now - $h], null],
    'plot' => [[], fn () => $plot(0)],
    'over' => [[], fn () => $plot($now - $h)],
    'robbed' => [['cap' => 10, 'cap_until' => $now + $d], fn () => $plot($now - $h, 90000)],
    'terms' => [['cap' => 10, 'cap_until' => $now + $d], fn () => $plot($now - $h)],
    'refuse' => [['strike' => $now + $d], null],
    'no' => [[], fn () => $order('refused')],
    'signed' => [[], fn () => $order('obeyed')],
];
foreach ($cases as $kind => [$set, $also]) {
    $him($set);
    $also && $also();
    $m = ['harrow_told' => $now - 4 * $d];
    harrow_tale_hour($m, $now);
    check(in_array($last(), $bare($w['wire'][$kind]), true) && $m['harrow_told'] === $now, "it is told as what it was: {$kind}", [$last(), $m]);
}
$him([]);
$db->insert('v4_harrow_payers', ['kind' => 'man', 'id' => 9999, 'state' => 'refuses']);
$m = ['harrow_told' => $now - 4 * $d];
harrow_tale_hour($m, $now);
check(in_array($last(), $w['wire']['refuse'], true), 'one resident who does not pay is a story as well');
$him([]);
$order('refused', 1);
$m = ['harrow_told' => $now - 4 * $d];
harrow_tale_hour($m, $now);
check($last() === '', 'what a Don who is a player said is not');
$him(['rate' => 15, 'rate_at' => $now - 5 * $d]);
$plot($now - 5 * $d);
$m = ['harrow_told' => $now - 6 * $d];
harrow_tale_hour($m, $now);
check($last() === '', 'and what happened while nobody was about is not told as if it were new');
$him(['rate' => 15, 'rate_at' => $now - $h]);
$m = ['harrow_told' => $now - 3 * $d + 60];
harrow_tale_hour($m, $now);
check($last() === '' && $m['harrow_says'] === 'high', 'three days between two of them, whatever has happened');
$m = ['harrow_told' => $now - 4 * $d];
for ($i = 0; $i < MCC_RESIDENT_LINES_BUSY[0]; $i++) {
    wire_post('crime', 1, "did something {$i}");
}
harrow_tale_hour($m, $now);
check($last() === '', 'longer when players have made the news');
$m = ['harrow_told' => $now - 5 * $d];
harrow_tale_hour($m, $now);
check($last() !== '', 'but not for ever');
$him(['rate' => 15, 'rate_at' => $now - $h]);
string_tell('refusal', harrow_plot_words('lines', 'struck', 'x', ['cap' => 12]), 0);
$db->exec('UPDATE `v4_resident_news` SET `at` = ?', [$now - 2 * $d]);
$m = ['harrow_told' => $now - 4 * $d];
harrow_tale_hour($m, $now);
$was = $last();
harrow_tale_hour($m, $now + $d);
check($was === '' && $last() !== '', 'and when the city has been told of a strike, or of the end of one, that has to go quiet first');
$him(['rate' => 0]);
$m = ['harrow_told' => $now - 30 * $d];
harrow_tale_hour($m, $now);
check($last() === '' && $m['harrow_says'] === 'low', 'when he asks for nothing there is nothing to say');
$m = [];
$him([]);
harrow_tale_hour($m, $now);
$first = $last();
harrow_tale_hour($m, $now + $d);
check($first === '' && in_array($last(), $bare($w['wire']['quiet']), true), 'a city that has only just heard of him hears of him within a day or so');

echo "# a season of it\n";
$him([]);
$m = [];
$when = [];
for ($t = $now; $t < $now + 200 * $d; $t += $h) {
    $day = intdiv($t - $now, $d);
    if (($t - $now) % $d === 0 && $day % 9 === 4) {          // he changes his mind every nine days
        $db->exec('UPDATE `v4_harrow` SET `rate_was` = `rate`, `rate` = IF(`rate` = 10, 14, 10), `rate_at` = ? WHERE `id` = 1', [$t]);
        harrow(true);
    }
    $had = $m['harrow_told'] ?? 0;
    harrow_tale_hour($m, $t);
    $m['harrow_told'] !== $had && $had > 0 ? $when[] = [$t, $last(), $one('SELECT `big` FROM `v4_resident_news` ORDER BY `id` DESC LIMIT 1')] : null;
}
$gaps = $again = $print = [];
foreach ($when as $i => [$t, $line, $big]) {
    $gaps[] = $i > 0 ? $t - $when[$i - 1][0] : MCC_HARROW_TALE[0];
    foreach (array_slice($when, 0, $i) as [$was, $old]) {
        $old === $line && $t - $was < 55 * $d ? $again[] = $line : null;
    }
    $big > MCC_HARROW_HEARD ? $print[] = $t : null;
}
check(count($when) >= 20 && count($when) <= 67 && min($gaps) >= 3 * $d, 'two hundred days: never two inside three days', [count($when), min($gaps) / $d]);
check(!$again, 'and none twice in two months', $again);
$apart = array_map(fn (int $a, int $b): int => $b - $a, array_slice($print, 0, -1), array_slice($print, 1));
check(count($print) >= 10 && min($apart) >= 7 * $d, 'the paper has one a week at most', array_map(fn (int $s): float => $s / $d, $apart));
check(strlen((string)json_encode(array_filter($m, fn (string $k): bool => str_starts_with($k, 'harrow_'), ARRAY_FILTER_USE_KEY))) < 600, 'what is remembered of it is short', strlen((string)json_encode($m)));
$was = $one("SELECT COUNT(*) FROM `v4_resident_news`");
$from = $db->num_queries;
harrow_tale_hour($m, $t);
check($db->num_queries - $from <= 8, 'an hour of it is a handful of questions', $db->num_queries - $from);

echo "# where it goes\n";
$him(['rate' => 15, 'rate_at' => $now - $h]);
$m = ['harrow_told' => $now - 4 * $d];
harrow_tale_hour($m, $now);
$line = $last();
check(harrow_whispers() === [], 'what is written is not said yet');
$x = ['news' => 0];
check(resident_news_out($x) && ($r = $db->row('SELECT `w`.*, NULL AS `username` FROM `v4_wire` AS `w` ORDER BY `id` DESC LIMIT 1')) !== null && $r['text'] === $line && (int)$r['userid'] === 0 && $r['kind'] === 'event', 'the Wire has it, from nobody', $r ?? null);
check(!wire_npc($r) && !array_filter([...wire_lines(20, 0, '', 0, 'players'), ...wire_lines(20, 0, '', 0, 'residents')], fn (array $l): bool => $l['text'] === $line) && str_contains(wire_html(wire_lines(5)), e($line)), 'it is the city\'s own: in the news, and on neither the players\' list nor the residents\'');
check(array_column(harrow_whispers(), 'text') === [$line] && count(harrow_whispers(1)) === 1, 'and his room can read what was said');
[$from, $to] = [$now - $d, $now + $h];
$kinds = fn (array $news): array => array_count_values(array_column($news['stories'], 't'));
$news = courier_gather($from, $to);
check(($kinds($news)['harrow'] ?? 0) === 1 && !str_contains((string)json_encode($news['lines']), 'Harrow wants') && !in_array($line, array_column($news['lines'], 1), true), 'the paper has it as an item, once', $kinds($news));
$sheet = courier_compose($news, [], 5, 20600, $to)['data'];
$text = (string)json_encode([$sheet['lead'], $sheet['seconds'], $sheet['brief']]);
check($sheet['lead']['t'] !== 'harrow' && str_contains(stripslashes($text), substr($line, 0, 40)), 'somewhere, and never first', $sheet['lead']['h']);
$db->exec("UPDATE `v4_resident_news` SET `big` = ?", [MCC_HARROW_HEARD]);
$news = courier_gather($from, $to);
check(!isset($kinds($news)['harrow']) && !in_array($line, array_column($news['lines'], 1), true), 'and the rest of the week leaves it to the Wire');
$s = [];
$n = array_values(array_filter(feed_news($now - $d, $now + 60, $s), fn (array $n): bool => $n['kind'] === 'harrow'));
$picked = feed_choose($feed['harrow'], $n[0]['f'] ?? ['x' => 1], strtotime('today 14:00', $now), [], []);
check(count($n) === 1 && $n[0]['by'] === 0 && $picked !== null, 'and Earwig has something to say about it', [$n, $picked]);
wire_post('gang', 1, 'founded a gang: Old Man Harrow');
$news = courier_gather($from, $to);
check(!isset($kinds($news)['harrow']) && ($kinds($news)['gang'] ?? 0) === 1, 'a player who borrows the name is still a player');

echo "# what residents say\n";
$him([]);
$tempers = ['hot', 'cold', 'sly', 'proud', 'kind', 'nervy'];
$say = function (array $marks) use ($tempers): array {
    $GLOBALS['set']['resident_marks'] = json_encode($marks);
    $out = [];
    for ($i = 0; $i < 30000; $i++) {
        $t = $tempers[$i % 6];
        $l = harrow_says(['userid' => 100 + $i % 3000, 'temper' => $t], 2 + intdiv($i, 3000), 'as it was');
        $l === 'as it was' ? null : $out[] = [$t, html_entity_decode($l, ENT_QUOTES), $i];
    }
    return $out;
};
$usual = $say([]);
check(count($usual) > 400 && count($usual) < 800, 'one time in fifty or so it is about him', count($usual));
check(!array_filter($usual, fn (array $s): bool => !in_array($s[1], $bare($w['says'][$s[0]]), true)), 'each in their own way');
check($say([]) === $usual, 'and the same all day');
$high = $say(['harrow_says' => 'high']);
check(count($high) === count($usual) && count(array_filter($high, fn (array $s): bool => in_array($s[1], $w['high'][$s[0]], true))) > count($high) / 4 && !array_filter($high, fn (array $s): bool => !in_array($s[1], [...$bare($w['says'][$s[0]]), ...$w['high'][$s[0]]], true)), 'when he asks for a lot they say that');
$low = $say(['harrow_says' => 'low']);
check(count(array_filter($low, fn (array $s): bool => in_array($s[1], $w['low'][$s[0]], true))) > count($low) / 10, 'and when he asks for little');
$GLOBALS['set']['resident_marks'] = '{}';
$from = $db->num_queries;
$n = 0;
for ($i = 0; $i < 4000; $i++) {
    $l = resident_line(['userid' => 100 + $i, 'temper' => 'kind'], ['userid' => 2, 'standing' => 0, 'note' => ''], 'Ann Marrow', '', 'Harrow Cross');
    $n += in_array(html_entity_decode($l, ENT_QUOTES), $bare($w['says']['kind']), true) ? 1 : 0;
}
check($n > 30 && $n < 150 && $db->num_queries === $from, 'on their own page, and it asks the database nothing', [$n, $db->num_queries - $from]);
$cabs = array_filter(array_map(fn (int $i): string => harrow_cab('Norman', "2026-01-01/x/{$i}"), range(1, 5000)));
check(count($cabs) > 100 && count($cabs) < 320 && !preg_grep('/\{|^[^ ]|~/', $cabs) && harrow_cab('Norman', 'a') === harrow_cab('Norman', 'a'), 'a cab driver has something to say of him one time in twenty-five', count($cabs));

echo "# who he is\n";
$db->exec("UPDATE `users` SET `username` = 'Tom <b>&' WHERE `userid` = 1");
$him(['rate' => 15, 'rate_at' => $now - $h]);
$m = ['harrow_told' => $now - 4 * $d];
harrow_tale_hour($m, $now);
check(harrow_shown() === null && harrow_reveal(1, 'harrow', 1) !== null && harrow_reveal(1, '', 1) !== null && harrow_reveal(1, 'HARROW', 2) !== null && harrow_reveal(0, 'HARROW', 0) !== null && harrow_shown() === null && $one('SELECT COUNT(*) FROM `v4_wire`') === 0, 'not without the word, and nobody can say it for somebody else');
$npc = $one('SELECT `userid` FROM `users` WHERE `user_level` = 0 LIMIT 1') ?: (int)$db->insert('users', ['username' => 'Nobody Much (resident)', 'user_level' => 0]);
check(harrow_reveal($npc, 'HARROW', $npc) !== null && harrow_shown() === null, 'and he is not one of the residents');
$logs = $one('SELECT COUNT(*) FROM `stafflog`');
check(harrow_reveal(1, 'HARROW', 1) === null && ($who = harrow_shown()) !== null && $who['userid'] === 1 && $who['name'] === 'Tom <b>&' && $who['at'] >= $now, 'he says it', harrow_shown());
check(harrow_reveal(1, 'HARROW', 1) !== null && $one('SELECT COUNT(*) FROM `v4_wire`') === 1 && $one("SELECT COUNT(*) FROM `v4_harrow_log` WHERE `kind` = 'name'") === 1 && $one('SELECT COUNT(*) FROM `stafflog`') === $logs + 1, 'once and for all: a line on the Wire, one in his book, and one in the log');
$html = wire_html(wire_lines(5));
check(str_contains($html, "<a href='viewuser.php?u=1'>Tom &lt;b&gt;&amp;</a> is Old Man Harrow") && !str_contains($html, '<b>') && !preg_match('/\bstaff\b|admin/i', $html), 'with his name, made safe, and nothing about where he sits', $html);
foreach ([['old', -7200], ['new', 60]] as [$name, $at]) {  // one of the day before, and one of after
    $heard[$name] = $bare($w['wire'][$name === 'old' ? 'up' : 'down'])[0];
    $db->insert('v4_wire', ['at' => $who['at'] + $at, 'kind' => 'event', 'userid' => 0, 'text' => $heard[$name]]);
    $db->insert('v4_resident_news', ['at' => $who['at'] + $at, 'kind' => 'harrow', 'text' => $heard[$name], 'big' => MCC_HARROW_HEARD + 1]);
}
$news = courier_gather($now - $d, $now + $h);
$s = [];
$n = array_count_values(array_column(feed_news($now - $d, $now + $h, $s), 'kind'));
check(!isset($kinds($news)['harrow']) && ($kinds($news)['harrowafter'] ?? 0) === 1 && !str_contains((string)json_encode($news['stories']), $heard['old']) && !isset($n['harrow']) && ($n['harrowafter'] ?? 0) === 1, 'from then on the paper and Earwig have other words for him, and what was said the day before is not dug up', [$kinds($news), $n]);
$db->exec('DELETE FROM `v4_resident_news`');
$db->exec('DELETE FROM `v4_wire` WHERE `userid` = 0');
$db->exec("INSERT INTO `v3_perks` (`userid`, `perk`) VALUES (1, 'unnamed')");
foreach (['0', '1'] as $boards) {                        // also with those who keep off the boards, and those who are not to be named: he asked for this himself
    $GLOBALS['set']['staff_boards'] = $boards;
    $db->exec('DELETE FROM `v4_wire` WHERE `userid` <> 1');
    wire_post('heist', 2, 'is the first ever to walk out with the Moon');
    wire_post('gang', 2, 'is Don of Dons now, with everybody behind them');
    $news = courier_gather($from = $now - $d, $now + $h);
    $sheet = courier_compose($news, [], 5, 20600, $now + $h)['data'];
    $lead = courier_html($sheet['lead']['h'] . ' ' . implode(' ', $sheet['lead']['p']), $news['people']);
    check($sheet['lead']['t'] === 'harrowname' && str_contains($lead, 'Tom &lt;b&gt;&amp;') && !str_contains($lead, '<b>') && !preg_match('/\bstaff\b|admin/i', $lead) && ($kinds($news)['harrowname'] ?? 0) === 1 && !str_contains((string)json_encode([$news['lines'], $sheet['brief']]), 'is Old Man Harrow'), "the front page is his, whatever else there was ({$boards})", $lead);
}
$db->exec("DELETE FROM `v3_perks` WHERE `userid` = 1 AND `perk` = 'unnamed'");
$s = [];
$n = array_values(array_filter(feed_news($now - $d, time(), $s), fn (array $n): bool => $n['by'] === 1));
check(count($n) === 1 && $n[0]['kind'] === 'harrowname' && feed_choose($feed['harrowname'], $n[0]['f'], strtotime('today 14:00', $now), [], []) !== null, 'Earwig talks of nothing else', $n);
harrow_tale_hour($m, $now + 60);
check($m['harrow_known'] === 1, 'the residents have heard by the next hour');
$known = $say(['harrow_known' => 1]);
$lines = array_column($known, 1);
check(count(preg_grep('/Tom <b>&/', $lines)) > 20 && !array_filter($lines, fn (string $l): bool => str_contains($l, '{') || str_contains($l, '~')) && !array_intersect($lines, $bare(array_filter(array_merge(...array_values($w['says'])), fn (string $l): bool => $l[0] === '~'))), 'and use his name, and none of what is not so any more');
$raw = '';
for ($i = 0; $i < 3000; $i++) {
    $raw .= harrow_says(['userid' => $i, 'temper' => 'sly'], 2, '');
}
check(str_contains($raw, 'Tom &lt;b&gt;&amp;') && !str_contains($raw, '<b>'), 'made safe');
check(harrow_whispers()[0]['text'] === 'Tom <b>& ' . MCC_HARROW_IS, 'it is the first thing on his own list', harrow_whispers());
$db->exec('DELETE FROM `v4_resident_news`');
$m = ['harrow_told' => $now - 9 * $d];
harrow_tale_hour($m, $now + $d);
check($last() === '', 'nobody talks over it for a few days');
$db->exec('UPDATE `v4_harrow` SET `rate_at` = 0, `shown` = ? WHERE `id` = 1', [$now - 9 * $d]);
harrow(true);
harrow_tale_hour($m, $now + $d);
check(in_array($last(), $w['wire']['after'], true), 'and after that they talk of him as somebody they have seen', $last());

$said = trim((string)file_get_contents($errors));
check($said === '', 'and nothing went wrong on the way', $said);
echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
