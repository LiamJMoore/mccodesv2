<?php
/**
 * LMCodes: the news of power and following somebody, below the pages. tests/v4/stories.py runs this against a fresh game:  php tests/v4/stories_engine.php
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
$now = strtotime('wednesday this week 12:00');                                 // a Wednesday noon, whatever day it is
$db->exec("UPDATE `settings` SET `conf_value` = '1' WHERE `conf_name` = 'resident_paused'");
$db->exec("UPDATE `settings` SET `conf_value` = '60' WHERE `conf_name` = 'resident_target'");
for ($i = 0; $i < 12 && $one('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1') < 40; $i++) {
    resident_move_in(20);
}
$ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
check(count($ids) >= 40, 'forty residents to tell stories about', count($ids));
$name = fn (int $i): string => (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$ids[$i]]);
$clean = function () use ($db): void {
    foreach (['v4_tales', 'v4_tale_used', 'v4_resident_news', 'v4_follow', 'v4_follow_me', 'v4_follow_log', 'v4_hall_terms', 'v4_power_log'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
};
$news = fn (string $kind, int $a, string $text, int $b = 0, int $big = 2, int $gang = 0, int $at = 0): int => (int)$db->insert('v4_resident_news', ['at' => $at ?: $now - 600, 'kind' => $kind, 'a' => $a, 'b' => $b, 'gang' => $gang, 'city' => 1, 'big' => $big, 'text' => $text]);
$told = fn (): array => $db->all('SELECT * FROM `v4_tales` ORDER BY `id`');

// ---- the words
$need = ['elected' => 'who city', 'ousted' => 'who city', 'standing' => 'who city', 'law' => 'who city what', 'hallrow' => 'who city line', 'coup' => 'who gang', 'founded' => 'who gang', 'folded' => 'gang', 'feud' => 'who them line', 'settled' => 'who them line', 'moved' => 'who gang',
    'opened' => 'who firm', 'broke' => 'who firm', 'takeover' => 'who firm', 'boom' => 'who firm', 'sacked' => 'who firm', 'climb' => 'who n', 'retired' => 'who n', 'scandal' => 'who line', 'priced' => 'who line', 'any' => 'who line', 'r_hall' => 'line', 'r_gang' => 'line', 'r_firm' => 'line', 'r_city' => 'line'];
$bad = $thin = $seen = [];
$lines = 0;
foreach (tale_words() as $kind => $parts) {
    foreach ($parts as $part => $all) {
        foreach ($all as $l) {
            $lines++;
            if (isset($seen[$l]) || preg_match('/[^\x20-\x7E]| - |--|[<>&\[\]]|  /', $l) || ($part !== 'h' && !preg_match('/[.?!]$/', $l))) {
                $bad[] = "{$kind}.{$part}: {$l}";
            }
            $seen[$l] = true;
        }
    }
    foreach (isset($need[$kind]) ? ['h', 'a', 'b', 'c', 'w'] : [] as $part) {
        $n = count(array_filter($parts[$part], function (string $l) use ($need, $kind): bool {
            preg_match_all('/\{(\w+)\}/', $l, $m);
            return !array_diff($m[1], explode(' ', $need[$kind]));
        }));
        $n < 10 ? $thin[] = "{$kind}.{$part} {$n}" : null;
    }
}
check($bad === [] && $lines > 1800, 'nearly two thousand sentences, none twice, all in plain letters', [$lines, array_slice($bad, 0, 5)]);
check($thin === [] && !array_diff(array_keys($need), array_keys(tale_words())), 'every kind has ten and more of each part that ask only for facts it always has', $thin);
check(!array_diff(array_keys(MCC_TALE_KINDS), [...array_keys(tale_words()), ...MCC_TALE_DESK]), 'and every kind of story has words');

// ---- from the book to a story
$clean();
$news('gang', $ids[1], 'founded a gang: The Tally Clerks', 0, 3, 900);
$news('gang', $ids[2], 'has turned the key on The Night Shift. Nobody argued', 0, 3, 901);
$news('firm', $ids[3], 'opened Bodkin and Daughters, a bakery, and is looking for people');
$news('firm', $ids[4], 'is closing Cask Haulage');
$news('feud', $ids[5], "and {$name(6)} have a feud on. 8 fights so far, and it stands at 5 to 3", $ids[6]);
$news('feud', $ids[7], "has settled things with {$name(8)}, by 9 fights to 3", $ids[8], 3);
$news('rose', $ids[9], 'is somebody to step aside for now: level 50', 0, 3);
$news('gone', $ids[10], 'has hung up their coat at level 80, 45 days after getting off the train, and will not be back', 0, 3);
$news('price', $ids[12], "has put \$4,000 on the head of {$name(13)}", $ids[13]);
$news('jail', $ids[14], 'is in a cell for 60 minutes. The charge: arson');
$news('any', $ids[15], 'something nobody has a word for');
$news('hot', $ids[16], 'is wanted on every street in the city', 0, 2, 0, $now - MCC_TALE_BACK - 60);
$news('feud', $ids[17], 'did a small thing', $ids[18], 1);
$n = [];
$most = 0;
for ($i = 0; $i < 20; $i++) {
    $q = $db->num_queries;
    $n[] = count(tale_step($now));
    $most = max($most, $db->num_queries - $q);
}
$all = $told();
$by = array_column($all, null, 'kind');
check(max($n) === 1 && count($all) === 10 && $n[10] === 0, 'one at a look, each once, and then no more', [$n, array_column($all, 'kind')]);
check(array_diff(['founded', 'folded', 'opened', 'broke', 'feud', 'settled', 'climb', 'retired', 'priced', 'scandal'], array_keys($by)) === [], 'each kind of news is told as what it is', array_keys($by));
check(!isset($by['any']) && !in_array($ids[16], array_map('intval', array_column($all, 'who')), true) && !in_array($ids[17], array_map('intval', array_column($all, 'who')), true), 'not what is old, small, or without a word for it');
check($all[0]['kind'] === 'folded' && (int)$all[0]['weight'] >= (int)$all[1]['weight'], 'the heaviest first', array_column($all, 'weight', 'kind'));
check(str_contains($by['settled']['body'], "[[p:{$ids[7]}]]") && str_contains($by['settled']['body'], '9 fights to 3') && str_contains($by['retired']['body'], '80') && str_contains($by['priced']['body'], '$4,000'), 'with the figures of the book in it', $by['settled']['body']);
check($most <= 16, 'a look is a handful of queries', $most);
$db->exec("DELETE FROM `v4_tales` WHERE `kind` = 'feud'");
$used = tale_used($now);
$words = array_merge(...array_map(fn (array $s): array => [$s['head'], ...explode("\n", $s['body']), $s['watch']], $told()));
check(count($words) === count(array_unique($words)) && count($used) > 40, 'and no sentence twice among them', [count($words), count($used)]);

// never the same twice in a week: the same news again every day
$clean();
$saw = [];
$twice = $days = 0;
for ($d = 0; $d < 8; $d++) {
    $t = $now + $d * 86400;
    foreach ([20, 21] as $i) {
        $news('gone', $ids[$i], 'has hung up their coat at level 80, 45 days after getting off the train, and will not be back', 0, 3, 0, $t - 60);
    }
    foreach ([tale_step($t), tale_step($t)] as $got) {
        $days += count($got);
    }
}
foreach ($told() as $s) {
    foreach ([$s['head'], ...explode("\n", (string)$s['body']), $s['watch']] as $l) {
        $l = preg_replace('/\[\[p:\d+\]\]/', 'X', $l);
        isset($saw[$l]) ? $twice++ : $saw[$l] = true;
    }
}
check($twice === 0 && $days >= 8, 'the same thing happening to somebody every day for a week is told in other words every time', [$twice, $days]);

// ---- no flood
$clean();
for ($i = 0; $i < 400; $i++) {
    $db->insert('v4_resident_news', ['at' => $now - 10 - $i, 'kind' => ['gone', 'jail', 'want', 'rose', 'price'][$i % 5], 'a' => $ids[$i % 40], 'b' => $ids[($i + 7) % 40], 'gang' => 0, 'city' => 1, 'big' => 3, 'text' => [
        'has hung up their coat at level 80, 45 days after getting off the train, and will not be back', 'is in a cell for 60 minutes', 'has their name over a shop at last', 'is somebody to step aside for now: level 50', "has put \$4,000 on the head of {$name(($i + 7) % 40)}"][$i % 5]]);
}
for ($i = 0; $i < 48; $i++) {
    tale_step($now + $i * 60);
}
$all = $told();
$kinds = array_count_values(array_column($all, 'kind'));
$about = array_merge(...array_map('tale_about', $all));
check(count($all) <= MCC_TALE_DAY && max($kinds) <= MCC_TALE_ALIKE[1] && count($all) >= 5, 'four hundred things in a day are a dozen stories at most, and few of a kind', $kinds);
check(count($about) === count(array_unique($about)), 'and nobody is in two of them');

// ---- a player comes first, and whoever does not wish it is left out
$clean();
$news('price', $ids[1], "has put \$4,000 on the head of {$name(2)}", $ids[2]);
$news('price', $ids[3], 'has put $4,000 on the head of player2', 3);
tale_step($now);
check((int)($told()[0]['them'] ?? 0) === 3, 'of two alike, the one with a player in it', $told());
courier_unname(3, true);
check(tale_list('1 = 1', [], 5) !== [] && !str_contains(tale_plain((string)$told()[0]['body'], tale_names([$told()[0]['body']], tale_list('1 = 1', [], 5))), 'player2'), 'whoever asks not to be named is not, in a story already told');
$db->exec('DELETE FROM `v4_tales`');
tale_step($now);
check((int)($told()[0]['them'] ?? 0) === $ids[2], 'and is in no new one', $told());
courier_unname(3, false);
$db->exec('DELETE FROM `v3_perks` WHERE `userid` = 3');
unset($GLOBALS['mcc_perks_stale']);

// ---- election night
$clean();
$mon = tale_monday($now) + 3600;
foreach ([2, 3] as $c) {
    $db->exec("INSERT IGNORE INTO `cities` (`cityid`, `cityname`, `citydesc`, `cityminlevel`) VALUES (?, ?, '', 1)", [$c, "Test City {$c}"]);
}
foreach ([1, 2, 3] as $c) {
    $db->run('INSERT INTO `v4_hall_terms` (`city`, `week`, `userid`, `soul`, `votes`, `score`, `outof`) VALUES (?, ?, ?, ?, 3, ?, 40)', [$c, turf_week($mon), $c === 3 ? 0 : 1 + $c, '', 20 + $c]);
}
$got = tale_step($mon);
$night = $told()[0] ?? null;
check($night !== null && $night['kind'] === 'night' && substr_count((string)$night['body'], '[[p:2]]') >= 1 && substr_count((string)$night['body'], '[[p:3]]') >= 1, 'the count, city by city, in one piece', $night);
$again = array_merge(...array_map(fn (int $i): array => tale_step($mon + $i * 1800), range(1, 6)));
check(count(array_filter($told(), fn (array $s): bool => $s['kind'] === 'night')) === 1, 'once a week', array_column($told(), 'kind'));

// ---- the record of power: believed as far as the tables bear it out
$clean();
$seat = fn (string $called, int $head): int => (int)$db->insert('gangs', ['gangNAME' => $called, 'gangDESC' => '', 'gangRESPECT' => 100, 'gangPRESIDENT' => $head, 'gangVICEPRES' => $head, 'gangCAPACITY' => 5]);
[$true, $false] = [$seat('The Honest Coup', $ids[1]), $seat('The Idle Boast', $ids[4])];
$note = function (string $field, string $kind, string $line, array $more) use ($db, $now): void {
    power_note($field, $kind, $line, $more);
    $db->exec('UPDATE `v4_power_log` SET `at` = ? ORDER BY `id` DESC LIMIT 1', [$now - 400]);
};
$note('gang', 'coup', "{$name(1)} took The Honest Coup from {$name(2)}.", ['weight' => 3, 'who' => $ids[1], 'other' => $ids[2], 'gang' => $true]);
$note('gang', 'coup', "{$name(5)} shook the table at The Idle Boast.", ['weight' => 2, 'who' => $ids[5], 'other' => $ids[6], 'gang' => $false]);
$note('hall', 'elected', "{$name(7)} won in Harrow Cross", ['weight' => 3, 'who' => $ids[7], 'city' => 1]);
$note('firm', 'whatever', 'bought a new sign', ['weight' => 2, 'who' => $ids[8]]);
$note('city', 'detail', "{$name(9)} did a small thing", ['weight' => 1, 'who' => $ids[9]]);
$note('else', 'odd', 'The river froze', ['weight' => 2]);
for ($i = 0; $i < 6; $i++) {
    tale_step($now);
}
$all = $told();
$by = array_column($all, null, 'kind');
check(count($all) === 4 && (int)($by['coup']['who'] ?? 0) === $ids[1] && (int)$by['coup']['gang'] === $true, 'a coup is one when whoever made it sits in the chair', array_column($all, 'kind'));
check(str_contains($by['r_gang']['body'] ?? '', "[[p:{$ids[5]}]] shook the table at [[g:{$false}]].") && !str_contains($by['r_gang']['body'], "[[p:{$ids[6]}]]"), 'and otherwise what the record says and no more', $by['r_gang'] ?? '');
check(str_contains($by['r_firm']['body'] ?? '', "[[p:{$ids[8]}]] bought a new sign.") && str_contains($by['r_city']['body'] ?? '', 'The river froze.'), 'a line without a name gets one, where there is somebody', $by['r_firm'] ?? '');
$db->exec('DELETE FROM `gangs` WHERE `gangID` IN (?, ?)', [$true, $false]);

// ---- the desk
$clean();
$sun = strtotime('sunday this week 12:00', $now);
foreach (range(0, 11) as $i) {
    $news(['rose', 'gone', 'feud', 'jail'][$i % 4], $ids[$i], ['is somebody to step aside for now: level 50', 'has hung up their coat at level 80, 45 days after getting off the train, and will not be back', "has settled things with {$name($i + 1)}, by 9 fights to 3", 'is in a cell for 60 minutes'][$i % 4], $i % 4 === 2 ? $ids[$i + 1] : 0, 2, 0, $sun - 7200);
}
check(tale_desk(strtotime('today 03:00', $now)) === false, 'the desk is asleep at three in the morning');
for ($i = 0; $i < 5; $i++) {
    tale_desk($sun);
}
$desk = array_column($told(), null, 'kind');
check(count($told()) === 3 && isset($desk['gossip'], $desk['profile'], $desk['leader']), 'gossip, a profile and, on a Sunday, a leading article: one of each', array_column($told(), 'kind'));
$who = (int)($desk['profile']['who'] ?? 0);
check($one('SELECT COUNT(*) FROM `v4_residents` WHERE `userid` = ? AND `state` = 1', [$who]) === 1 && preg_match('/\{\w+\}/', implode('', array_column($told(), 'body'))) === 0, 'the profile is of a resident, never of a player, and nothing is left unfilled');
$db->exec("DELETE FROM `v4_tales` WHERE `kind` = 'leader'");
tale_desk(strtotime('-1 day', $sun));
check(!in_array('leader', array_column($told(), 'kind'), true), 'no leading article on a Saturday');

// ---- following
$clean();
$m = [];
$step = function (int $now) use (&$m): void {                              // the bell in one round, a look round in the next
    follow_step($m, $now);
    follow_step($m, $now);
};
$step($now - 300);
check(follow_on(2, 'p', $ids[1]) === null && follow_on(2, 'p', $ids[1]) !== null && follow_on(2, 'p', 2) !== null && follow_on(2, 'p', 999999) !== null && follow_on(2, 'x', 1) !== null && follow_on(2, 'g', 0) !== null, 'somebody can be followed once, and not oneself, nobody or nothing');
courier_unname(4, true);
check(follow_on(2, 'p', 4) !== null, 'nor whoever does not want to be named');
$db->exec('INSERT INTO `blacklist` (`bl_ADDER`, `bl_ADDED`, `bl_COMMENT`) VALUES (5, 2, \'\')');
check(follow_on(2, 'p', 5) !== null, 'nor whoever has blocked them');
$db->exec("UPDATE `v4_follow` SET `since` = ? WHERE `userid` = 2", [$now - 200]);
$news('jail', $ids[1], 'is in a cell for 60 minutes. The charge: arson', 0, 2, 0, $now - 100);
$news('jail', $ids[2], 'is in a cell for 50 minutes', 0, 2, 0, $now - 100);
$db->exec('UPDATE `users` SET `laston` = ? WHERE `userid` = 2', [$now - 60]);
$rings = fn (): int => $one("SELECT COUNT(*) FROM `events` WHERE `evUSER` = 2 AND `evTEXT` LIKE 'Word of those you follow%'");
$step($now);
$l = follow_lines(2, 10);
check(count($l) === 1 && str_contains($l[0]['text'], 'in a cell for 60 minutes') && $rings() === 1, 'what became of them is written down, and the bell rings once', [$l, $rings()]);
$news('jail', $ids[1], 'is in a cell for 20 minutes', 0, 2, 0, $now + 300);
$step($now + 600);
check(count(follow_lines(2, 10)) === 2 && $rings() === 1, 'more of it an hour later is on the page and not rung for');
$db->exec('UPDATE `users` SET `laston` = ? WHERE `userid` = 2', [$now + MCC_FOLLOW_REST]);
$step($now + MCC_FOLLOW_REST + 60);
$step($now + MCC_FOLLOW_REST + 400);
check($rings() === 2, 'until the rest is over, and then once for all of it', $rings());
for ($i = 0; $i < 30; $i++) {
    $news('jail', $ids[1], "is in a cell for {$i} minutes", 0, 2, 0, $now + MCC_FOLLOW_REST + 500);
}
$step($now + MCC_FOLLOW_REST + 900);
check($one("SELECT COUNT(*) FROM `v4_follow_log` WHERE `target` = ?", [$ids[1]]) <= MCC_FOLLOW_LINES, 'one very busy resident is six lines in a day');
$ok = 0;
foreach (array_slice($ids, 2, 30) as $id) {
    $ok += follow_on(2, 'p', $id) === null ? 1 : 0;
}
check($ok === MCC_FOLLOW_MOST - 1, 'twelve at once', $ok);
for ($i = 0; $i < 30; $i++) {
    follow_off(2, 'p', $ids[5]);
    follow_on(2, 'p', $ids[5]);
}
check($one('SELECT `new_n` FROM `v4_follow_me` WHERE `userid` = 2') === MCC_FOLLOW_NEW, 'and twenty new ones in a day, however they come and go');
$gang = (int)$db->insert('gangs', ['gangNAME' => 'The Test &amp; Sons', 'gangDESC' => '', 'gangRESPECT' => 100, 'gangPRESIDENT' => $ids[1], 'gangVICEPRES' => $ids[1], 'gangCAPACITY' => 5]);
check(follow_on(3, 'g', $gang) === null, 'a gang can be followed');
$db->exec('UPDATE `v4_follow` SET `since` = ? WHERE `userid` = 3', [$now]);
$t = $now + 30000;
$step($t);
$db->exec('UPDATE `gangs` SET `gangPRESIDENT` = ? WHERE `gangID` = ?', [$ids[2], $gang]);
$step($t + 300);
$db->exec('DELETE FROM `gangs` WHERE `gangID` = ?', [$gang]);
$step($t + 600);
$step($t + 900);
$l = array_column(follow_lines(3, 10), 'text');
check(count($l) === 2 && str_contains($l[1], "[[p:{$ids[2]}]]") && str_contains($l[0], 'no more'), 'who sits at the head of it now, and that it is gone, once each', $l);
$say = tale_html(follow_say(follow_lines(3, 1)[0]), follow_names(follow_lines(3, 1)));
check(str_contains($say, 'The Test') && !str_contains($say, '&amp;amp;'), 'by the name it had', $say);
// what the record and the residents' book both have is told once
$t = $now + 60000;
follow_on(6, 'p', $ids[12]);
$db->exec('UPDATE `v4_follow` SET `since` = ? WHERE `userid` = 6', [$now]);
$step($t);
$news('gang', $ids[12], 'founded a gang: The Twice Told', 0, 3, 77, $t + 10);
power_note('gang', 'made', "{$name(12)} founded The Twice Told", ['weight' => 2, 'who' => $ids[12]]);
$db->exec('UPDATE `v4_power_log` SET `at` = ? ORDER BY `id` DESC LIMIT 1', [$t + 10]);
$step($t + 60);
$l = follow_lines(6, 10);
check(count($l) === 1 && follow_say($l[0]) === "[[p:{$ids[12]}]] founded The Twice Told.", 'what two books have is told once', $l);
follow_forget(2);
check($one('SELECT COUNT(*) FROM `v4_follow` WHERE `userid` = 2') + $one('SELECT COUNT(*) FROM `v4_follow_me` WHERE `userid` = 2') === 0, 'an account that goes takes it along');

// ---- the paper: players first
$clean();
$db->exec('DELETE FROM `v4_courier`');
$day = date('Y-m-d', $now);
$mid = strtotime($day);
$news('gone', $ids[10], 'has hung up their coat at level 80, 45 days after getting off the train, and will not be back', 0, 3, 0, $mid - 7000);
$news('firm', $ids[4], 'is closing Cask Haulage', 0, 3, 0, $mid - 7000);
tale_step($mid - 6000);
tale_step($mid - 5000);
$people = [];
$p = tale_print($mid - 86400, $mid, $people);
$blank = ['stories' => [], 'lines' => [], 'people' => $people, 'tales' => $p];
$quiet = courier_compose($blank, [], 1, 7, $mid)['data'];
check(count($p['news']) === 2 && $quiet['lead']['u'] !== '' && str_starts_with($quiet['lead']['u'], 'stories.php?id='), 'on a day without a player\'s deed a story leads the paper', $quiet['lead']);
$deed = fn (string $t, int $id, int $w): array => ['t' => $t, 'w' => $w, 'f' => ['who' => "[[p:{$id}]]", 'n' => '40', 'sum' => '$9', 'line' => 'did it', 'city' => 'Harrow Cross', 'them' => '[[p:3]]'], 'by' => $id, 'at' => $mid - 100, 'city' => 1, 'pic' => []];
$busy = courier_compose(['stories' => [$deed('level', 2, 40)], 'people' => $people + [2 => ['player1', false], 3 => ['player2', false]]] + $blank, [], 1, 7, $mid)['data'];
check($busy['lead']['t'] === 'level' && count(array_filter($busy['seconds'], fn (array $s): bool => $s['u'] !== '' && str_starts_with($s['u'], 'stories.php'))) === 2, 'on any other day the player leads, and stories have what would have been filled up', array_column($busy['seconds'], 'h'));
check(!array_diff(courier_names_in([json_encode($busy)]), array_keys($busy['people'])), 'and every name in it is known');

echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
