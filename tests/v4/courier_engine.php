<?php
/** The paper's sums: every template can be said, every picture prints, the safe has one answer, and weights pick the lead. Run by tests/v4/courier.py. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
foreach (['version', 'helpers', 'Ui', 'Art', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress'] as $f) {
    require "engine/{$f}.php";
}
foreach (glob('engine/mods/*.php') as $f) {
    require_once $f;
}
require 'global_func.php';
include 'config.php';
require 'class/class_db_mysqli.php';
$db = new database();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
$set = get_site_settings();
$bad = 0;
function check(bool $ok, string $what, mixed $more = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $more === '' ? '' : "\n      " . json_encode($more)) . "\n";
    $bad += $ok ? 0 : 1;
}

// what the Wire really says, line by line
$lines = ['is the new Don of Harrow Cross, on 12 votes. The policy: Cheap trains' => 'don', 'was thrown out of City Hall in Saltgate' => 'ousted', 'led A to war with B' => 'war', 'led A to win the war with B' => 'warwon', 'pulled off the Fish Market job with 2 others and got away with $1,200' => 'heist',
    'pulled off the Fish Market job and got away with $1,200' => 'heist', 'tried the Fish Market job. It went badly' => 'heistbad', 'reached level 10' => 'level', 'founded a gang: The Late Tram' => 'gang', 'broke out of jail with 1 minute still to serve' => 'jailbreak', 'is wanted on every street in the city' => 'hot'];
$got = array_map(fn (string $t): ?string => courier_tell($t)['t'] ?? null, array_keys($lines));
check($got === array_values($lines), 'the paper knows a story when it sees one', $got);
check(courier_tell('did something nobody has heard of') === null, 'and leaves alone what it does not know');
$small = courier_tell('pulled off the X job and got away with $2,000')['w'];
$big = courier_tell('pulled off the X job and got away with $2,000,000')['w'];
check($big > $small + 20, 'more money is more news', [$small, $big]);

// every kind, with the facts it always has
$all = ['who' => '[[p:2]]', 'them' => '[[p:3]]', 'city' => 'Harrow Cross', 'sum' => '$5,000', 'n' => '7', 'votes' => '7 votes', 'what' => 'Mother Marrow', 'gang' => 'A Gang', 'foe' => 'The Others', 'job' => 'Fish Market', 'crew' => 'alone', 'line' => 'Something happened', 'horse' => 'Slow Letter',
    'race' => 'a race', 'odds' => '5/1', 'jockey' => 'J. Thorn', 'front' => 'Who?', 'judge' => 'Judge Stroud', 'sums' => 'At length.', 'fam' => 'Vane', 'nth' => 'third'];
$people = [2 => ['One', false], 3 => ['Two', true]];
$wrong = $thin = [];
foreach (courier_words('stories') as $kind => $T) {
    foreach (['a', 'b', 'c', 'h'] as $part) {
        foreach ($T[$part] as $line) {
            preg_match_all('/\{(\w+)\}/', $line, $m);
            array_diff($m[1], array_keys($all)) ? $wrong[] = $line : null;
            str_contains($line, "\u{2014}") ? $wrong[] = $line : null;
        }
    }
    count($T['a']) + count($T['b']) + count($T['c']) + count($T['h']) < 6 ? $thin[] = $kind : null;
    is_file($T['u']) ? null : $wrong[] = $T['u'];
}
check(!$wrong && !$thin, 'every line asks only for facts that exist, and every link leads somewhere', [$wrong, $thin]);
$bare = [];
foreach (array_unique(array_column(MCC_COURIER_KNOWS, 1)) as $kind) {
    isset(courier_words('stories')[$kind]) ? null : $bare[] = $kind;
}
check(!$bare, 'every kind has words', $bare);
$blank = [];
foreach (array_keys(courier_words('stories')) as $kind) {
    for ($i = 0; $i < 12; $i++) {
        $used = [];
        $w = courier_write(['t' => $kind, 'f' => $all], 4, art_random($i * 77 + 1), [], $used);
        $text = $w['h'] . implode(' ', $w['p']);
        if ($w['h'] === '' || count($w['p']) < 3 || str_contains($text, '{') || count($used) !== count(array_unique($used))) {
            $blank[] = [$kind, $w];
        }
    }
}
check(!$blank, 'a lead has a headline and three or four sentences, whatever it is about', $blank[0] ?? '');

// the pictures
$none = [];
foreach ([...array_map(fn (string $k): array => ['t' => $k, 'f' => $all, 'by' => 0, 'city' => 1, 'pic' => ['judge' => array_key_first(law_words('judges')), 'them' => 3, 'coat' => 'bay', 'looks' => 9]], array_keys(courier_words('stories'))),
    ...array_map(fn (array $f): array => ['t' => 'city', 'f' => [], 'by' => 0, 'city' => 0, 'pic' => ['art' => $f[1]]], courier_words('city')['features'])] as $s) {
    $svg = courier_picture($s);
    preg_match_all('/#[0-9a-f]{6}\b/i', (string)preg_replace('/(url\(|href=.)#[\w-]+/', '', $svg), $m);
    $colours = array_diff(array_unique($m[0]), [MCC_COURIER_INK, MCC_COURIER_SHEET]);
    if (!str_starts_with($svg, '<svg') || $colours || simplexml_load_string($svg) === false || strlen((string)gzencode($svg)) > 6000) {
        $none[] = [$s['t'], $s['pic'], $colours, strlen($svg)];
    }
}
check(!$none, 'every story has a picture, in one ink, well formed and small', $none);

// the safe
$many = $most = 0;
for ($day = 20000; $day < 20120; $day++) {
    $safe = courier_safe($day);
    $left = 0;
    for ($n = 0; $n < 1000; $n++) {
        $say = courier_clues($n);
        $say[] = 'The first is ' . intdiv($n, 100) . ', and the middle one is ' . (intdiv($n, 10) % 10) . '.';
        $left += array_diff($safe['clues'], $say) ? 0 : 1;
    }
    $many += $left === 1 ? 0 : 1;
    $most = max($most, count($safe['clues']));
}
check($many === 0 && $most <= 7, 'a hundred and twenty safes, and every one has one answer', [$many, $most]);
check(courier_safe(20001) === courier_safe(20001) && days_share(MCC_COURIER_PRIZE, 50) < days_share(1, 50), 'the same for everybody, and worth less than a morning on a jury');

// composing
$news = fn (array $stories): array => ['stories' => $stories, 'lines' => [], 'people' => $people, 'races' => [], 'next' => null, 'market' => ['index' => null, 'moves' => []], 'rich' => [], 'cases' => [], 'jury' => ['', ''], 'figures' => [], 'wed' => [], 'born' => []];
$s = fn (string $t, int $w, array $f = []): array => ['t' => $t, 'w' => $w, 'f' => $f + ['sum' => '$5', 'job' => 'X', 'crew' => 'alone'], 'by' => 0, 'at' => 0, 'city' => 1, 'pic' => []];
$to = (int)strtotime('2026-05-05');
$quiet = courier_compose($news([]), [], 3, 20500, $to)['data'];
check($quiet['lead']['t'] === 'city' && count($quiet['seconds']) === 3 && count($quiet['brief']['city']) >= 4 && count(array_unique([$quiet['lead']['h'], ...array_column($quiet['seconds'], 'h')])) === 4, 'on a day when nothing happened there is still a paper');
$heads = [];
for ($no = 1; $no <= 7; $no++) {
    $q = courier_compose($news([]), [], $no, 20500 + $no, $to)['data'];
    array_push($heads, $q['lead']['h'], ...array_slice(array_column($q['seconds'], 'h'), 0, 2));
}
check(count(array_unique($heads)) === 21, 'and a week of them does not repeat itself', count(array_unique($heads)));
$one = courier_compose($news([$s('level', 40, ['who' => '[[p:2]]', 'n' => '9']), $s('heist', 80, ['who' => '[[p:3]]']), $s('jailbreak', 70, ['who' => '[[p:3]]', 'what' => '5 minutes'])]), [], 1, 20500, $to)['data'];
check($one['lead']['t'] === 'heist' && !in_array('jailbreak', array_column($one['seconds'], 't'), true) && $one['brief']['courts'] !== [], 'the heaviest story leads, and nobody is on the front twice', $one['lead']);
$two = courier_compose($news([$s('level', 77, ['who' => '[[p:2]]', 'n' => '9']), $s('heist', 80, ['who' => '[[p:3]]'])]), $one, 2, 20501, $to)['data'];
check($two['lead']['t'] === 'level', 'the same kind does not lead two mornings running when something else is as good', $two['lead']['t']);
$hushed = courier_hushed([4 => 'the', 5 => 'Mara Vex']);
check(!$hushed('robbed the bank in Harrow Cross') && $hushed('mugged Mara Vex for $500') && !$hushed('mugged Mara Vexley for $500'), 'somebody called "the" does not silence the paper, and a hidden name is still hidden');
check(courier_unpack(courier_pack(['a' => "caf\xE9 \x93x\x94", 'n' => 4])) === ['a' => "caf\xE9 \x93x\x94", 'n' => 4], 'names with accents come back as they went in');
// the day's figures are the players': residents fight each other by the hundred
$db->exec('DELETE FROM `attacklogs`');
$npc = [990001, 990002];
foreach ($npc as $id) {
    $db->run("INSERT INTO `users` (`userid`, `username`, `user_level`, `hospital`) VALUES (?, ?, 0, 30)", [$id, "Fig {$id} (resident)"]);
}
foreach ([$npc, $npc, [2, $npc[0]], [$npc[1], 3], [2, 3]] as [$by, $on]) {
    $db->insert('attacklogs', ['attacker' => $by, 'attacked' => $on, 'result' => 'won', 'time' => $to - 100, 'stole' => 10, 'attacklog' => '']);
}
$db->exec('UPDATE `users` SET `hospital` = 5 WHERE `userid` = 3');
$f = courier_gather($to - 86400, $to)['figures'];
check($f['fights'] === 3 && $f['stolen'] === 30 && $f['ward'] === 1 && str_contains(courier_figures($f), '3 fights with a player in it') && !str_contains(courier_figures(array_diff_key($f, ['players' => 1])), 'player'), 'the figures of the day are the players\', and leave out what residents do to each other', $f);
$db->exec('UPDATE `users` SET `hospital` = 0 WHERE `userid` = 3');
$db->exec('DELETE FROM `users` WHERE `userid` IN (990001, 990002)');
$db->exec('DELETE FROM `attacklogs`');

exit($bad > 0 ? 1 : 0);
