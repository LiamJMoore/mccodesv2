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
/** The staff log belongs to the staff's pages. */
function staff_log(string $text): void
{
}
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
    'opened' => 'who firm', 'broke' => 'who firm', 'notice' => 'who firm on', 'takeover' => 'who firm', 'boom' => 'who firm', 'sacked' => 'who firm', 'climb' => 'who n', 'retired' => 'who n', 'scandal' => 'who line', 'priced' => 'who line', 'any' => 'who line', 'r_hall' => 'line', 'r_gang' => 'line', 'r_firm' => 'line', 'r_city' => 'line'];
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
$news('firm', $ids[4], 'has closed Cask Haulage for good');
$db->insert('v4_firms', ['name' => 'Pelt and Co.', 'kind' => 'laundry', 'class' => 0, 'owner' => $ids[19], 'city' => 1, 'state' => 'open', 'opened' => $now - 86400, 'npc' => 1]);
$news('firm', $ids[19], 'is closing Pelt and Co., and leaving the trade to others');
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
check(max($n) === 1 && count($all) === 11 && $n[11] === 0, 'one at a look, each once, and then no more', [$n, array_column($all, 'kind')]);
check(array_diff(['founded', 'folded', 'opened', 'broke', 'notice', 'feud', 'settled', 'climb', 'retired', 'priced', 'scandal'], array_keys($by)) === [], 'each kind of news is told as what it is', array_keys($by));
check(!isset($by['any']) && !in_array($ids[16], array_map('intval', array_column($all, 'who')), true) && !in_array($ids[17], array_map('intval', array_column($all, 'who')), true), 'not what is old, small, or without a word for it');
check($all[0]['kind'] === 'folded' && (int)$all[0]['weight'] >= (int)$all[1]['weight'], 'the heaviest first', array_column($all, 'weight', 'kind'));
check(str_contains($by['settled']['body'], "[[p:{$ids[7]}]]") && str_contains($by['settled']['body'], '9 fights to 3') && str_contains($by['retired']['body'], '80') && str_contains($by['priced']['body'], '$4,000'), 'with the figures of the book in it', $by['settled']['body']);
check($most <= 16, 'a look is a handful of queries', $most);
check($by['notice']['firmn'] === 'Pelt and Co.' && str_contains($by['notice']['body'] . $by['notice']['head'], firm_date(firm_today($now) + MCC_RESIDENT_FIRM_DOWN, 'l')), 'notice is notice, with the day in it, and the reason is no part of the name', $by['notice']);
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
$n = tdesk_counts($now)['gang'];
$news('gang', $ids[3], 'founded a gang: The Third Chair', 0, 3, 78, $now - 300);
check($n === 2 && tdesk_counts($now)['gang'] === 2, 'the leader counts by the longer of two lists, and not both', $n);
// a small story does not keep a big one waiting, a big one does, and so does one of the same kind
$rest = fn (bool $big, string $kind): array => ["p{$ids[1]}" => ['big' => $big, $kind => true]];
$s = ['who' => $ids[1], 'them' => 0, 'gang' => 0, 'firm' => 0, 'kind' => 'coup', 'w' => 112];
check(!tale_waits($s, $rest(false, 'climb')) && tale_waits($s, $rest(true, 'night')) && tale_waits($s, $rest(false, 'coup')) && tale_waits(['w' => 60] + $s, $rest(false, 'climb')) && tale_waits(['kind' => 'r_gang'] + $s, $rest(false, 'climb')), 'big news does not wait for small');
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

// ---- true to the last figure
$clean();
$db->exec('UPDATE `v4_residents` SET `wins` = 6, `losses` = 6 WHERE `userid` = ?', [$ids[1]]);
$news('rose', $ids[1], 'is somebody to step aside for now: level 30');
$even = tale_bank('profile')['record']['even'];
$has = 0;
for ($i = 1; $i <= 12; $i++) {
    $body = implode("\n", tdesk_profile(200000000 + $i, $now, [])['told']['body'] ?? []);
    foreach ($even as $line) {
        $has += str_contains($body, strtr($line, ['{who}' => "[[p:{$ids[1]}]]", '{won}' => '6', '{lost}' => '6'])) ? 1 : 0;
    }
}
check($has === 12, 'as many won as lost is not a winning record', $has);
$clean();
check(tdesk_profile(200000001, $now, []) === null, 'nobody is said to have climbed who has only arrived');
$week = turf_week($now);
$db->exec('INSERT INTO `v4_hall_terms` (`week`, `city`, `userid`, `soul`, `votes`, `turnout`, `score`, `outof`, `ousted`) VALUES (?, 1, 2, \'\', 3, 4, 9, 12, 0)', [$week]);
$rest = ["p2" => ['big' => true, 'elected' => true]];
check(!tale_waits(['kind' => 'ousted', 'who' => 2, 'them' => 0, 'gang' => 0, 'firm' => 0, 'w' => 106], $rest), 'whoever is thrown out an hour after the count is news all the same');
$mon = tale_monday($now);
$db->exec('UPDATE `v4_hall_terms` SET `week` = ?, `ousted` = ?', [turf_week($mon - 43200), $mon - 600]);
$late = tale_hall($mon + 300);
check(count($late) === 1 && $late[0]['kind'] === 'ousted' && $late[0]['ref'] === tale_week($mon - 43200) * 1000 + 501 && tale_hall($mon + MCC_TALE_BACK) === [], 'nor is it lost when it was late on a Sunday', $late);
$db->exec('DELETE FROM `v4_hall_terms`');
$odd = tale_record(['line' => "{$name(1)} has taken the chair of {$ids[1]} from {$name(2)}", 'who' => $ids[1], 'who_name' => $name(1), 'other' => $ids[2], 'other_name' => $name(2), 'gang' => 7, 'gang_name' => (string)$ids[1], 'firm' => 0, 'firm_name' => null]);
check($odd === "[[p:{$ids[1]}]] has taken the chair of [[g:7]] from [[p:{$ids[2]}]]", 'a gang with a number for a name breaks nobody else\'s', $odd);
// a week of settled feuds is not a quiet one
for ($i = 1; $i <= 6; $i += 2) {
    $news('feud', $ids[$i], "has settled things with {$name($i + 1)}, by 9 fights to 3", $ids[$i + 1], 3);
}
for ($i = 0; $i < 4; $i++) {
    tale_step($now);
}
$head = tdesk_leader(300000001, $now, [])['told']['head'] ?? '';
check($head !== '' && in_array($head, tale_bank('leader')['people']['h'], true), 'the leader is about what the week was about', $head);

// ---- a company of residents, from the notice to the day it shuts, as the game does it
$clean();
$firm = resident_firm_open();
if ($firm > 0) {
    $db->transaction(function () use ($firm): void {
        $f = firm_get($firm, true);
        resident_firm_down($f, ': the landlord has stopped knocking and started writing');
        firm_save($f);
    });
    tale_step(time());
    $s = $told()[0] ?? [];
    check(($s['kind'] ?? '') === 'notice' && (int)$s['firm'] === $firm && !str_contains($s['head'] . $s['body'], 'landlord'), 'notice is given, and the company can still be followed', $s);
    resident_firm_shut($firm);                                                   // before the day in the notice, and not an hour later
    $db->exec('UPDATE `v4_tales` SET `at` = `at` - 5');
    tale_step(time());
    $s = array_column($told(), null, 'kind')['broke'] ?? [];
    $tell = tale_list('1 = 1', [], 1)[0];
    check(($s['kind'] ?? '') === 'broke' && $s['firmn'] !== '' && !str_contains(tale_buttons($tell, tale_names(tale_texts($tell), [$tell]), [], 2), "value='f'"), 'and when it has shut it is told as shut, with nothing left to follow', $s);
} else {
    check(false, 'a company of residents could be opened');
}

// ---- following
$clean();
$m = [];
$step = function (int $now) use (&$m): void {                              // the bell in one round, a look round in the next
    follow_step($m, $now);
    follow_step($m, $now);
};
$news('jail', $ids[1], 'is in a cell for 5 minutes', 0, 1, 0, $now - 900);           // so that the book is not empty, and is read from its end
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
// a second follower takes nothing from the first, and is not told of what was before
$gang = (int)$db->insert('gangs', ['gangNAME' => 'The Two Watchers', 'gangDESC' => '', 'gangRESPECT' => 100, 'gangPRESIDENT' => $ids[1], 'gangVICEPRES' => $ids[1], 'gangCAPACITY' => 5]);
$t = $now + 40000;
foreach ([[$ids[1], $ids[2]], [$ids[2], $ids[1]]] as $i => [$old, $new]) {
    $db->exec("DELETE FROM `v4_follow` WHERE `kind` = 'g'");
    $db->exec("DELETE FROM `v4_follow_log` WHERE `kind` = 'g'");
    $db->exec('UPDATE `gangs` SET `gangPRESIDENT` = ? WHERE `gangID` = ?', [$old, $gang]);
    follow_on(3, 'g', $gang);
    $db->exec('UPDATE `gangs` SET `gangPRESIDENT` = ? WHERE `gangID` = ?', [$new, $gang]);
    follow_on(6, 'g', $gang);
    $db->exec("UPDATE `v4_follow` SET `since` = IF(`userid` = 3, ?, ?) WHERE `kind` = 'g'", [$t, $t + 100]);
    $step($t + 200);
    $step($t + 300);
    $a = array_column(follow_lines(3, 9), 'text');
    $b = array_filter(follow_lines(6, 9), fn (array $l): bool => $l['kind'] === 'g');
    check(count($a) === 1 && str_contains($a[0], "[[p:{$new}]]") && $b === [], 'whoever was there first is told, and whoever came later knew: ' . $i, [$a, $b]);
    $t += 1000;
}
// that it is gone is told whatever else was said about it, and one feud between two who are both followed is one line
$news('gang', $ids[1], 'has walked into a meeting', 0, 2, $gang, $t);
$step($t + 10);
$db->exec('DELETE FROM `gangs` WHERE `gangID` = ?', [$gang]);
$step($t + 20);
$step($t + 30);
$a = array_column(follow_lines(3, 9), 'text');
check(str_contains($a[0] ?? '', 'no more') && str_contains($a[1] ?? '', 'meeting'), 'the end of it is not kept back by a small thing', $a);
$db->exec('DELETE FROM `v4_follow` WHERE `userid` = 3');
follow_on(3, 'p', $ids[25]);
follow_on(3, 'p', $ids[26]);
$db->exec('UPDATE `v4_follow` SET `since` = ? WHERE `userid` = 3', [$t + 40]);
$news('feud', $ids[25], "has settled things with {$name(26)}, by 9 fights to 3", $ids[26], 3, 0, $t + 50);
$step($t + 60);
$a = follow_lines(3, 9);
check(count($a) === 1 && $one("SELECT COUNT(*) FROM `v4_follow_log` WHERE `src` = 'n' AND `at` = ?", [$t + 50]) === 2, 'one thing between two of them is one line', $a);
// not named, shut away or blocked: nothing more is told
$db->exec('DELETE FROM `v4_follow` WHERE `userid` = 3');
courier_unname(4, false);
[$five, $six] = [$ids[38], $ids[39]];                                         // two more players, who were residents until now
foreach ([$five => 'Wendeline', $six => 'Barnabus'] as $who => $called) {
    $db->exec('DELETE FROM `v4_residents` WHERE `userid` = ?', [$who]);
    $db->exec('UPDATE `users` SET `user_level` = 1, `username` = ? WHERE `userid` = ?', [$called, $who]);
}
foreach ([4, $five, $six] as $who) {
    follow_on(3, 'p', $who);
}
$db->exec('UPDATE `v4_follow` SET `since` = ? WHERE `userid` = 3', [$t + 70]);
$step($t + 75);
$post = function (int $who, string $text, int $at) use ($db): void {
    $db->exec("INSERT INTO `v4_wire` (`kind`, `userid`, `text`, `at`) VALUES ('money', ?, ?, ?)", [$who, $text, $at]);
};
foreach ([4, $five, $six] as $who) {
    $post($who, "bought a house on the hill, number {$who}", $t + 80);
}
$post($six, 'mugged ' . $db->value('SELECT `username` FROM `users` WHERE `userid` = 4') . ' for $500', $t + 80);
$step($t + 90);
check(count(follow_lines(3, 9)) === 4, 'players have their lines from the Wire', array_column(follow_lines(3, 9), 'text'));
courier_unname(4, true);
contact_add('enemies', $five, 3);
$a = array_column(follow_lines(3, 9), 'text');
check(count($a) === 1 && str_contains($a[0], "number {$six}") && $one("SELECT COUNT(*) FROM `v4_follow` WHERE `userid` = 3 AND `target` = {$five}") === 0, 'and none of whoever asks not to be named or blocks them, nor a line with the name in it', $a);
$post(4, 'bought another', $t + 95);
$step($t + 100);
courier_unname(4, false);
check(!in_array('bought another', array_column(follow_lines(3, 9), 'text'), true), 'nothing is written down while they are not to be named');
// the bell: nothing for what happened while it was off, a true number, and a turn for everybody
$db->exec('DELETE FROM `v4_follow_log`');
$db->exec('DELETE FROM `v4_follow` WHERE `userid` = 3');
$db->exec('DELETE FROM `events` WHERE `evUSER` = 3');
foreach (array_slice($ids, 26, 10) as $id) {
    follow_on(3, 'p', $id);
}
$db->exec('UPDATE `v4_follow` SET `since` = ? WHERE `userid` = 3', [$t + 100]);
$db->exec('UPDATE `v4_follow_me` SET `rung` = 0 WHERE `userid` = 3');
$db->exec('UPDATE `users` SET `laston` = ? WHERE `userid` = 3', [$t]);
$jail = function (int $at) use ($news, $ids): void {
    foreach (array_slice($ids, 26, 10) as $i => $id) {
        foreach ([1, 2, 3, 4, 5, 6] as $n) {
            $news('jail', $id, 'is in a cell for ' . ($i * 10 + $n) . ' minutes', 0, 2, 0, $at);
        }
    }
};
$bell = fn (): array => array_column($db->all('SELECT `evTEXT` FROM `events` WHERE `evUSER` = 3 ORDER BY `evID`'), 'evTEXT');
follow_quiet(3, true, $t);
$jail($t + 110);
for ($i = 0; $i < 4; $i++) {
    $step($t + 120 + $i);
}
follow_quiet(3, false, $t + 125);
$step($t + 130);
check($bell() === [], 'what happened while the bell was off is not rung for afterwards', $bell());
$t += 90000;
$db->exec('UPDATE `users` SET `laston` = ? WHERE `userid` = 3', [$t]);
$jail($t);
for ($i = 0; $i < 4; $i++) {
    $step($t + 10 + $i);
}
check(count($bell()) === 1 && str_contains($bell()[0], 'And 58 more things.'), 'the number of the rest is the whole number', $bell());
$got = array_merge(...array_map(fn (int $p): array => array_slice(follow_lines(3, MCC_FOLLOW_PAGE + 1, 0, $p), 0, MCC_FOLLOW_PAGE), range(1, 9)));
check(count($got) === count(array_unique(array_column($got, 'id'))) && count($got) === $one('SELECT COUNT(*) FROM `v4_follow_log`'), 'no line falls between two pages');
$all = array_map('intval', array_column($db->all('SELECT `userid` FROM `users` WHERE `user_level` = 0 ORDER BY `userid` LIMIT 30'), 'userid'));
$db->exec('DELETE FROM `v4_follow_me`');
foreach ($all as $id) {                                                    // thirty who follow one, as if they were players
    $db->exec("INSERT INTO `v4_follow` (`userid`, `kind`, `target`, `name`, `since`, `was`) VALUES (?, 'p', ?, 'x', ?, 1)", [$id, $ids[31], $t - 10]);
    $db->exec('INSERT INTO `v4_follow_me` (`userid`) VALUES (?)', [$id]);
}
$in = implode(',', $all);
$db->exec("UPDATE `users` SET `user_level` = 1, `laston` = {$t} WHERE `userid` IN ({$in})");
$rang = 0;
for ($i = 0; $i < intdiv(29 + MCC_FOLLOW_RINGS, MCC_FOLLOW_RINGS); $i++) {
    $rang += $x = follow_ring($t + 100 + $i);
    $x > MCC_FOLLOW_RINGS ? $rang = -99 : null;
}
$least = $one("SELECT MIN(`rung`) FROM `v4_follow_me` WHERE `userid` IN ({$in})");
$db->exec("UPDATE `users` SET `user_level` = 0, `laston` = 0 WHERE `userid` IN ({$in})");
$db->exec("DELETE FROM `v4_follow` WHERE `userid` IN ({$in})");
$db->exec("DELETE FROM `events` WHERE `evUSER` <> 2 AND `evTEXT` LIKE 'Word of those%'");
check($rang === 30 && $least > 0, 'so many at a time, and everybody gets a turn', [$rang, $least]);
$t = $now + 200000;
follow_on(6, 'p', $ids[12]);
$db->exec('DELETE FROM `v4_follow` WHERE `userid` = 6 AND `target` <> ?', [$ids[12]]);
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

// ---- the record of power, in words that nobody has agreed on
$clean();
$db->exec('DELETE FROM `v4_hall_terms`');
$put = function (string $field, string $kind, string $line, array $more = []) use ($db): array {
    $db->exec('DELETE FROM `v4_tales`');
    $db->exec('DELETE FROM `v4_tale_used`');
    $db->exec('DELETE FROM `v4_power_log`');
    power_note($field, $kind, $line, $more + ['weight' => 3]);
    $told = tale_step(time());
    return $told ? $db->row('SELECT * FROM `v4_tales` WHERE `id` = ?', [$told[0]]) : [];
};
$full = fn (int $i): string => (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$ids[$i]]);
$lot = (int)$db->insert('gangs', ['gangNAME' => 'The Lot', 'gangDESC' => '', 'gangRESPECT' => 100, 'gangPRESIDENT' => $ids[1], 'gangVICEPRES' => $ids[1], 'gangCAPACITY' => 5]);
$of = ['who' => $ids[1], 'other' => $ids[2], 'gang' => $lot];
$s = $put('gang', 'coup', "{$name(1)} has taken the chair of The Lot from {$name(2)}", $of);
check(($s['kind'] ?? '') === 'coup', 'a coup is a coup', $s);
foreach ([['coup_failed', "{$name(1)} saw off {$name(2)} at The Lot"], ['coup', "{$name(1)} put down a coup by {$name(2)} at The Lot"], ['seized', "{$name(1)} seized a warehouse from {$name(2)}"], ['foundout', "{$name(1)} was found out: the till of The Lot was short"]] as [$kind, $line]) {
    $s = $put('gang', $kind, $line, $of);
    check(($s['kind'] ?? '') === 'r_gang' && str_contains($s['body'], explode(' ', strtr($line, [$name(1) . ' ' => '']))[0]), "and what is not is told as it was written: {$kind}", $s);
}
$db->exec("INSERT INTO `v4_firms` (`name`, `owner`, `kind`, `state`) VALUES ('Bodkin Bakery', ?, 'pub', 'closed')", [$ids[3]]);
$shop = (int)$db->value('SELECT MAX(`id`) FROM `v4_firms`');
$s = $put('firm', 'broke', "{$name(1)} had Bodkin Bakery closed for unpaid tax", ['who' => $ids[1], 'other' => $ids[3], 'firm' => $shop]);
check(($s['kind'] ?? '') === 'r_firm', 'whoever called in the debts is not the bankrupt', $s);
check(($put('hall', 'elect_fraud', "{$name(1)} is accused of buying 200 votes", ['who' => $ids[1]])['kind'] ?? '') === 'r_hall' && $put('hall', 'elected', "{$name(1)} is Don", ['who' => $ids[1]]) === [], 'the Hall has only its own words to itself');
$row = fn (string $line, array $more = []): array => $more + ['line' => $line, 'who' => $ids[1], 'who_name' => $full(1), 'other' => $ids[2], 'other_name' => $full(2), 'gang' => 0, 'gang_name' => null, 'firm' => 0, 'firm_name' => null];
check(tale_record($row("the vote went to {$name(1)}")) === "The vote went to [[p:{$ids[1]}]]" && tale_record($row('has gone fishing')) === "[[p:{$ids[1]}]] has gone fishing" && tale_record($row('has gone fishing', ['who_name' => null])) === '', 'a name is put before a line that needs one, and before no other');
check(tale_record($row("Eli Fettle has taken a chair from Eli Fettle (resident)", ['who' => 3, 'who_name' => 'Eli Fettle', 'other_name' => 'Eli Fettle (resident)'])) === "[[p:3]] has taken a chair from [[p:{$ids[2]}]]" && tale_record($row("Eli Fettle has taken a chair from Eli Fettle (resident)", ['who' => $ids[2], 'who_name' => 'Eli Fettle (resident)', 'other' => 3, 'other_name' => 'Eli Fettle'])) === "[[p:3]] has taken a chair from [[p:{$ids[2]}]]", 'a player and a resident of one name are two');
$used = $mine = [];
check(tale_say(['It is said: {line}.'], ['line' => 'Who took it?'], tale_dice('x'), $used, $mine) === 'It is said: Who took it?', 'one mark at the end of a sentence is enough');
check(tale_plain("[[p:1]] won. [[p:1]] lost, and [[p:1]] of [[f:9]].", ['p1' => ['', false], 'f9' => ['Pelt and Co.', false]]) === 'Somebody won. Somebody lost, and somebody of Pelt and Co.' && tale_html('It is [[p:1]].', ['p1' => ['Ada', true]], false, true) === 'It is Ada <small>(resident)</small>.', 'nor does a sentence begin small because a name is withheld');
// a third person has only their name
courier_unname(4, false);
$third = (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = 4');
follow_on(6, 'p', $ids[1]);
$s = $put('gang', 'party', "{$name(1)}, {$name(2)} and {$third} were seen on the roof", ['who' => $ids[1], 'other' => $ids[2]]);
check(str_contains($s['body'] ?? '', $third), 'somebody is named third', $s);
courier_unname(4, true);
check(tale_list('`s`.`id` = ?', [(int)$s['id']], 1) === [], 'and the story goes when they ask not to be');
courier_unname(4, false);
$db->exec('DELETE FROM `v4_follow`');
// a petition late on a Sunday, and the count at midnight
$clean();
$mon = tale_monday($now);
foreach ([[turf_week($mon - 43200), $mon - 600], [turf_week($now), 0]] as [$w, $out]) {
    $db->exec('INSERT INTO `v4_hall_terms` (`week`, `city`, `userid`, `soul`, `votes`, `turnout`, `score`, `outof`, `ousted`) VALUES (?, 1, 2, \'\', 3, 4, 9, 12, ?)', [$w, $out]);
}
check(array_column(tale_hall($mon + 300), 'kind') === ['elected'], 'whoever is Don again by Monday is not said to be out');
$db->exec('DELETE FROM `v4_hall_terms`');
// one story on its own is not a quiet week, and a leader goes with the story that it quotes
$news('price', $ids[1], "has put \$9,000 on {$name(2)}", $ids[2], 3);
tale_step($now);
$s = tdesk_leader(300000002, $now, []);
check($s !== null && !in_array($s['told']['head'], tale_bank('leader')['quiet']['h'], true) && !preg_match('/\{|\b0\b/', implode(' ', $s['told']['body'])), 'a week with a story in it is not called quiet', $s['told'] ?? null);
check(in_array(tdesk_leader(300000003, $now + 30 * 86400, [])['told']['head'] ?? '', tale_bank('leader')['quiet']['h'], true), 'and one without is');
// an act of God is a story, and none a leader is written about: alone in its week or beside others
$flood = $now + 60 * 86400;
$db->insert('v4_tales', ['at' => $flood - 60, 'kind' => 'act', 'src' => 'x', 'ref' => 987654321, 'city' => 1, 'weight' => 100, 'head' => 'Water', 'body' => 'It rose.']);
check(tdesk_leader(300000004, $flood, []) === null, 'a week with nothing but a flood in it has no leader, and is not called quiet');
$db->exec("UPDATE `v4_tales` SET `at` = ? WHERE `ref` = 987654321 AND `src` = 'x'", [$now - 60]);
$s = tdesk_leader(300000005, $now, []);
check($s !== null && $s['gangn'] !== 'city', 'and beside other news it is left out', $s['gangn'] ?? null);
$db->exec("DELETE FROM `v4_tales` WHERE `ref` = 987654321 AND `src` = 'x'");
$used = [];
$first = (int)$db->value('SELECT `id` FROM `v4_tales` LIMIT 1');
$s['f']['line'] = "#{$first}";
$lead = tale_tell($s, $now, $used);
tale_drop($first);
check($lead > 0 && $db->value('SELECT `kind` FROM `v4_tales` WHERE `id` = ?', [$lead]) === 'gone', 'a leader goes with the story that it quotes');

// ---- the bell and the page, tried harder
$clean();
$m = [];
$news('jail', $ids[1], 'is in a cell for 5 minutes', 0, 1, 0, $now - 900);
$t = $now + 300000;
$step($t);
follow_on(3, 'p', $ids[1]);
follow_on(3, 'g', $lot);
$db->exec('UPDATE `v4_follow` SET `since` = ?', [$t]);
for ($i = 1; $i <= 8; $i++) {
    $news('jail', $ids[1], "is in a cell for {$i} minutes", 0, 2, $lot, $t + 10);
}
$news('gone', $ids[1], 'has hung up their coat at level 80, 45 days after getting off the train, and will not be back', 0, 3, 0, $t + 11);
$step($t + 20);
$db->exec('DELETE FROM `gangs` WHERE `gangID` = ?', [$lot]);
$step($t + 30);
$step($t + 40);
$a = implode("\n", array_column(follow_lines(3, 40), 'text'));
check(str_contains($a, 'hung up') && str_contains($a, 'no more') && !str_contains($a, 'for 7 minutes'), 'however much there was in a day, the end is told', $a);
$firm = resident_firm_open();
if ($firm > 0) {
    $boss = (int)$db->value('SELECT `owner` FROM `v4_firms` WHERE `id` = ?', [$firm]);
    $db->exec('UPDATE `v4_resident_news` SET `at` = ? WHERE `at` > ?', [$t + 45, $t + 45]);
    follow_on(3, 'f', $firm);
    $db->exec('UPDATE `v4_follow` SET `since` = ?', [$t]);
    $step($t + 50);
    $db->transaction(function () use ($firm): void {
        $f = firm_get($firm, true);
        resident_firm_down($f, ', and leaving the trade to others');
        firm_save($f);
    });
    $db->exec('UPDATE `v4_resident_news` SET `at` = ? WHERE `text` LIKE \'is closing%\'', [$t + 55]);
    $step($t + 60);
    $a = implode("\n", array_column(array_filter(follow_lines(3, 40), fn (array $l): bool => $l['kind'] === 'f'), 'text'));
    check(str_contains($a, 'is closing'), 'whoever follows a company of residents hears that it is closing', $a);
} else {
    check(false, 'a company of residents could be opened again');
}
// two rows for one coup, a fountain in between, and a chair that changes hands twice
$db->exec('DELETE FROM `v4_follow_log`');
$db->exec('DELETE FROM `v4_follow`');
$lot = (int)$db->insert('gangs', ['gangNAME' => 'The Lot', 'gangDESC' => '', 'gangRESPECT' => 100, 'gangPRESIDENT' => $ids[6], 'gangVICEPRES' => $ids[6], 'gangCAPACITY' => 5]);
follow_on(3, 'g', $lot);
follow_on(3, 'p', $ids[7]);
$t += 1000;
$db->exec('UPDATE `v4_follow` SET `since` = ?', [$t]);
$note = function (string $kind, string $line, int $at, array $more) use ($db): void {
    power_note('gang', $kind, $line, $more + ['weight' => 2]);
    $db->exec('UPDATE `v4_power_log` SET `at` = ? ORDER BY `id` DESC LIMIT 1', [$at]);
};
$note('coup', "{$name(7)} took The Lot from {$name(6)}", $t + 1, ['who' => $ids[7], 'other' => $ids[6], 'gang' => $lot]);
$note('ousted', "{$name(6)} was thrown out of The Lot by {$name(7)}", $t + 1, ['who' => $ids[6], 'other' => $ids[7], 'gang' => $lot]);
$news('jail', $ids[7], 'is in a cell for 9 minutes', 0, 2, 0, $t + 2);
$db->exec('UPDATE `gangs` SET `gangPRESIDENT` = ? WHERE `gangID` = ?', [$ids[7], $lot]);
$step($t + 10);
$step($t + 20);
$a = array_column(follow_lines(3, 40), 'text');
check(count($a) === 2 && str_contains(implode($a), 'took The Lot') && str_contains(implode($a), '9 minutes'), 'one coup is one line, and does not swallow what else there was', $a);
$db->exec('UPDATE `gangs` SET `gangPRESIDENT` = ? WHERE `gangID` = ?', [$ids[6], $lot]);
$step($t + 30);
$step($t + 40);
$a = array_column(follow_lines(3, 40), 'text');
check(count($a) === 3 && str_contains($a[0], "[[p:{$ids[6]}]] at the head"), 'and when the chair goes back, that is told', $a);
$db->exec('DELETE FROM `gangs` WHERE `gangID` = ?', [$lot]);
$l = follow_lines(3, 40);
check(str_contains(tale_plain(implode(' ', array_map(follow_say(...), $l)), follow_names($l)), 'took The Lot'), 'a gang keeps its name in what was told of it');
// a page with something withheld on it is a page all the same
$db->exec('DELETE FROM `v4_follow_log`');
for ($i = 1; $i <= MCC_FOLLOW_PAGE + 5; $i++) {
    $db->exec("INSERT INTO `v4_follow_log` (`kind`, `target`, `src`, `ref`, `at`, `who`, `text`) VALUES ('p', ?, 'w', ?, ?, 0, ?)", [$ids[7], $i, $t + $i, $i === 20 ? "mugged {$third} for \$5" : "did thing {$i}"]);
}
courier_unname(4, true);
$one1 = follow_lines(3, MCC_FOLLOW_PAGE, 0, 1, null, $more1, $kept);
$two2 = follow_lines(3, MCC_FOLLOW_PAGE, 0, 2, null, $more2);
check(count($one1) === MCC_FOLLOW_PAGE - 1 && $kept === 1 && $more1 && count($two2) === 5 && !$more2, 'one line withheld does not hide the pages after it', [count($one1), $kept, $more1, count($two2), $more2]);
$db->exec('UPDATE `v4_follow_me` SET `rung` = 0, `told` = 0, `loud` = 0 WHERE `userid` = 3');
$db->exec('UPDATE `users` SET `laston` = ? WHERE `userid` = 3', [$t]);
$db->exec('DELETE FROM `events` WHERE `evUSER` = 3');
$db->exec("DELETE FROM `v4_follow_log` WHERE `ref` NOT IN (19, 20)");
follow_ring($t + 100);
check(count($bell()) === 1 && !str_contains($bell()[0], 'more thing') && !str_contains($bell()[0], $third), 'nor is it counted when the bell is rung', $bell());
follow_on(3, 'p', $ids[8]);
$db->exec("INSERT INTO `v3_perks` (`userid`, `perk`, `value`, `bought`) VALUES (?, 'unnamed', '1', 0)", [$ids[8]]);
check(follow_unnamed(3) === 1 && $one('SELECT COUNT(*) FROM `v4_follow` WHERE `userid` = 3') === 2, 'whoever cannot be told of can be let go of, and nobody else goes');
$db->exec("DELETE FROM `v3_perks` WHERE `userid` = ? AND `perk` = 'unnamed'", [$ids[8]]);
courier_unname(4, false);
$db->exec("DELETE FROM `events` WHERE `evUSER` <> 2 AND `evTEXT` LIKE 'Word of those%'");

// ---- what three more found
$clean();
$m = [];
$db->exec('DELETE FROM `v4_firms`');
$put('city', 'x', 'Nothing much', []);                                         // so that no book is empty
$news('jail', $ids[1], 'is in a cell for 5 minutes', 0, 1, 0, $now - 900);
$t = time();                                                                   // from here on with the game's own calls, which have the clock's time
$db->exec('DELETE FROM `v4_follow_log`');
follow_step($m, $t);
$lot = (int)$db->insert('gangs', ['gangNAME' => 'The Quick Lot', 'gangDESC' => '', 'gangRESPECT' => 100, 'gangPRESIDENT' => $ids[6], 'gangVICEPRES' => $ids[6], 'gangCAPACITY' => 5]);
follow_on(3, 'g', $lot);
$db->exec('UPDATE `v4_follow` SET `since` = ?', [$t]);                          // the clock may have gone on a second since
$news('gang', $ids[6], 'has turned the key on The Quick Lot. Nobody argued', 0, 3, $lot, $t);
$db->exec('DELETE FROM `gangs` WHERE `gangID` = ?', [$lot]);
foreach ([1, 1, 1, 6, 6, 6, 6] as $s) {                                        // three rounds in the same second, when the book's row is not to be read yet
    follow_step($m, $t += $s);
}
$a = array_column(follow_lines(3, 40), 'text');
check(count($a) === 1 && str_contains($a[0], 'turned the key'), 'a gang that folds as the clock looks is told of once', $a);
$firm = resident_firm_open();
$boss = $firm > 0 ? (int)$db->value('SELECT `owner` FROM `v4_firms` WHERE `id` = ?', [$firm]) : 0;
follow_on(3, 'f', $firm);
follow_on(3, 'p', $boss);
$db->exec('UPDATE `v4_follow` SET `since` = ?', [time() - 10]);
$db->exec('DELETE FROM `v4_follow_log`');
$db->exec("UPDATE `v4_resident_news` SET `at` = `at` - 86400 WHERE `kind` = 'firm'");
$db->transaction(function () use ($firm): void {
    $f = firm_get($firm, true);
    resident_firm_down($f, '');
    firm_save($f);
});
$db->exec("UPDATE `v4_resident_news` SET `at` = `at` - 90000 WHERE `kind` = 'firm'");
resident_firm_shut($firm);
$t = max($t, time());
foreach ([6, 6, 6, 6] as $s) {
    follow_step($m, $t += $s);
}
$a = array_column(follow_lines(3, 40), 'text');
check(count($a) === 1 && preg_match('/ (?:closed|went bankrupt)\b/', $a[0]) === 1, 'the end of a company is one line for whoever follows it and its owner', $a);
// different things at one time, and a new head who was in the paper just before
$clean();
$m = [];
$news('jail', $ids[1], 'is in a cell for 5 minutes', 0, 1, 0, $now - 900);
$t = $now + 500000;
$step($t);
$lot = (int)$db->insert('gangs', ['gangNAME' => 'The Slow Lot', 'gangDESC' => '', 'gangRESPECT' => 100, 'gangPRESIDENT' => $ids[6], 'gangVICEPRES' => $ids[6], 'gangCAPACITY' => 5]);
follow_on(3, 'g', $lot);
$db->exec('UPDATE `v4_follow` SET `since` = ?', [$t]);
$note('levy', 'The Slow Lot doubled what its people pay in', $t + 1, ['who' => $ids[7], 'gang' => $lot]);
$note('war', 'The Slow Lot declared war on the docks', $t + 1, ['who' => $ids[7], 'gang' => $lot]);
$news('gang', $ids[6], 'has put an old name back over a door: The Slow Lot', 0, 3, $lot, $t + 2);
$db->exec('UPDATE `gangs` SET `gangPRESIDENT` = ? WHERE `gangID` = ?', [$ids[7], $lot]);
$step($t + 10);
$step($t + 20);
$a = array_column(follow_lines(3, 40), 'text');
check(count($a) === 4 && str_contains($a[0], 'at the head'), 'three things and a new head are four lines', $a);
// however much there was, that it is over is told
$db->exec('DELETE FROM `v4_follow_log`');
for ($i = 1; $i <= 14; $i++) {
    $db->exec("INSERT INTO `v4_follow_log` (`kind`, `target`, `src`, `ref`, `at`, `who`, `text`) VALUES ('g', ?, 's', ?, ?, 0, 'have somebody new')", [$lot, $t + 20 + $i, $t + 20 + $i]);
}
// and not rung for by whoever had the bell off when it may have been
$db->exec('UPDATE `v4_follow_me` SET `rung` = 0 WHERE `userid` = 3');
$db->exec('UPDATE `users` SET `laston` = ? WHERE `userid` = 3', [$t]);
$db->exec('DELETE FROM `events` WHERE `evUSER` = 3');
follow_quiet(3, true, $t + 40);
$db->exec('DELETE FROM `gangs` WHERE `gangID` = ?', [$lot]);
follow_quiet(3, false, $t + 50);
$step($t + 60);
$step($t + 70);
check(str_contains(follow_lines(3, 1)[0]['text'], 'no more') && $bell() === [], 'nothing keeps the end back from the page, and the bell stays out of it', [follow_lines(3, 2), $bell()]);
$db->exec("DELETE FROM `events` WHERE `evUSER` <> 2 AND `evTEXT` LIKE 'Word of those%'");
// the leader says of nobody that they are what they are no more
$clean();
$db->exec('DELETE FROM `v4_hall_terms`');
$sun = tale_monday($now) + 6 * 86400 + 21600;
$tell = function (string $kind, int $at, array $of, array $f) use ($db): void {
    static $n = 0;
    $u = [];
    tale_tell(tale_item($kind, 'n', 700000 + ++$n, $at, $f, $of), $at, $u);
};
$who = "[[p:{$ids[1]}]]";
$tell('ousted', $sun - 6 * 86400, ['who' => $ids[1], 'city' => 1], ['who' => $who, 'city' => 'Harrow Cross']);
$db->exec('INSERT INTO `v4_hall_terms` (`week`, `city`, `userid`, `soul`, `votes`, `turnout`, `score`, `outof`, `ousted`) VALUES (?, 1, ?, \'\', 3, 4, 9, 12, 0)', [turf_week($sun), $ids[1]]);
$out = fn (): string => implode(' ', tdesk_leader(300000009, $sun, [])['told']['body'] ?? []);
check($out() !== '' && !str_contains($out(), $who), 'whoever is Don again is not called out of office on Sunday', $out());
$db->exec('DELETE FROM `v4_tales`');
$lot = (int)$db->insert('gangs', ['gangNAME' => 'The Third Lot', 'gangDESC' => '', 'gangRESPECT' => 100, 'gangPRESIDENT' => $ids[2], 'gangVICEPRES' => $ids[2], 'gangCAPACITY' => 5]);
$tell('coup', $sun - 86400, ['who' => $ids[1], 'them' => $ids[2], 'gang' => $lot, 'gangn' => 'The Third Lot'], ['who' => $who, 'them' => "[[p:{$ids[2]}]]", 'gang' => "[[g:{$lot}]]"]);
check($out() !== '' && !str_contains($out(), $who), 'nor whoever has lost the chair again called the head', $out());
$tell('folded', $sun - 3600, ['who' => $ids[2], 'gang' => $lot, 'gangn' => 'The Third Lot', 'more' => 30], ['who' => "[[p:{$ids[2]}]]", 'gang' => "[[g:{$lot}]]"]);
$db->exec('DELETE FROM `gangs` WHERE `gangID` = ?', [$lot]);
$named = 0;
for ($i = 1; $i <= 8; $i++) {
    $b = implode(' ', tdesk_leader(310000000 + $i, $sun, [])['told']['body'] ?? []);
    $named += str_contains($b, "[[p:{$ids[2]}]]") && !str_contains($b, 'The Third Lot') ? 1 : 0;
    $named += str_contains($b, '[[g:') ? 1 : 0;
}
check($named === 0, 'a gang that is gone has its name in the leader', $named);
// put out on a Sunday evening and told, and in again at midnight
$clean();
$db->exec('DELETE FROM `v4_hall_terms`');
$tell('ousted', $mon - 600, ['who' => 2, 'city' => 1, 'more' => 14], ['who' => '[[p:2]]', 'city' => 'Harrow Cross']);
$db->exec('INSERT INTO `v4_hall_terms` (`week`, `city`, `userid`, `soul`, `votes`, `turnout`, `score`, `outof`, `ousted`) VALUES (?, 1, 2, \'\', 3, 4, 9, 12, 0)', [turf_week($mon + 60)]);
tale_step($mon + 300);
check(($told()[0]['kind'] ?? '') === 'elected' || in_array('elected', array_column($told(), 'kind'), true), 'whoever is in again is said to be so at once', array_column($told(), 'kind'));
$db->exec('DELETE FROM `v4_hall_terms`');
// figures
$db->exec('DELETE FROM `v4_power_log`');
foreach ([1, 2, 3] as $city) {
    power_note('hall', 'law', 'A law', ['weight' => 2, 'city' => $city]);
}
power_note('firm', 'bankrupt', 'X is bankrupt', ['weight' => 2, 'firm' => 7]);
power_note('firm', 'closed', 'X has closed', ['weight' => 2, 'firm' => 7]);
$n = tdesk_counts(time());
check($n['hall'] === 3 && $n['firm'] === 1, 'three laws are three, and one company that ends is one', $n);
check(tale_plain('It was [[p:1]]. [[p:1]] left. "Gone!" [[p:1]] said, and [[p:1]] too', ['p1' => ['', false]]) === 'It was somebody. Somebody left. "Gone!" Somebody said, and somebody too', 'a sentence begins with a capital after a name as well');
// a name in plain letters, of a line too long to be kept
courier_unname(4, false);
$s = $put('gang', 'party', 'was seen with ' . $name(2) . " and {$third} on the roof" . str_repeat(' of the old brewery by the canal', 5), ['who' => $ids[1], 'other' => $ids[2]]);
staff_carry_jail(4, $third, 3, 'a test', 1);
check($s !== [] && $db->value('SELECT `kind` FROM `v4_tales` WHERE `id` = ?', [(int)$s['id']]) === 'gone', 'whoever is put away by staff is out of the stories, long lines too');
$db->exec('UPDATE `users` SET `fedjail` = 0 WHERE `userid` = 4');
$db->exec('DELETE FROM `fedjail`');

// ---- the record as the residents' own files write it
$clean();
$db->exec('DELETE FROM `v4_hall_terms`');
$put = function (string $field, string $kind, string $line, array $more) use ($db): array {
    $db->exec('DELETE FROM `v4_tales`');
    $db->exec('DELETE FROM `v4_power_log`');
    power_note($field, $kind, $line, $more + ['weight' => 3]);
    tale_step(time() + 1);
    return $db->row("SELECT * FROM `v4_tales` WHERE `src` = 'l' ORDER BY `id` DESC LIMIT 1") ?? [];
};
$lot = (int)$db->insert('gangs', ['gangNAME' => 'The Fourth Lot (residents)', 'gangDESC' => '', 'gangRESPECT' => 100, 'gangPRESIDENT' => $ids[1], 'gangVICEPRES' => $ids[1], 'gangCAPACITY' => 5]);
$s = $put('gang', 'coup', "{$name(1)} took the chair of The Fourth Lot from {$name(2)}, 9 votes to 4", ['who' => $ids[1], 'other' => $ids[2], 'gang' => $lot]);
check(($s['kind'] ?? '') === 'coup', 'a vote that puts somebody in the chair is a coup', $s);
$bank = tale_words()['coup'];
check(count(array_filter([...$bank['a'], ...$bank['b']], fn (string $l): bool => str_contains($l, '{yes}'))) >= 8, 'and has sentences for the count');
// another gang in the row is a gang, whatever player has its number
$rows = (function () use ($db, $ids, $lot): array {
    $db->exec('DELETE FROM `v4_power_log`');
    power_note('gang', 'won', 'The Fourth Lot (residents) won a war', ['weight' => 2, 'who' => $ids[1], 'gang' => $lot, 'other' => 2]);
    return tale_records('1 = 1', [], '');
})();
check((int)$rows[0]['other'] === 0 && (int)$rows[0]['against'] === 2 && $rows[0]['other_name'] === null, 'a war is not about the player who has the number of the other gang', $rows);
// a company that is bought, and one that is no more and has no owner now
$shop = (int)$db->insert('v4_firms', ['name' => 'Tallow and Sons', 'kind' => 'laundry', 'class' => 0, 'owner' => $ids[1], 'city' => 1, 'state' => 'open', 'opened' => time() - 86400, 'npc' => 1]);
$s = $put('firm', 'bought', "{$name(1)} bought Tallow and Sons from {$name(2)} for $400,000.", ['who' => $ids[1], 'other' => $ids[2], 'firm' => $shop, 'amount' => 400000]);
check(($s['kind'] ?? '') === 'takeover', 'a company that is bought has changed hands', $s);
$db->exec("UPDATE `v4_firms` SET `owner` = NULL, `state` = 'closed' WHERE `id` = ?", [$shop]);
$s = $put('firm', 'bankrupt', "Tallow and Sons went bankrupt after 12 days, and took a good part of {$name(1)}'s savings with it.", ['weight' => 1, 'who' => $ids[1], 'firm' => $shop]);
check(($s['kind'] ?? '') === 'broke' && (int)$s['who'] === $ids[1], 'and one that has gone under is told of, however small', $s);
// a scandal is not a petition
$db->exec('INSERT INTO `v4_hall_terms` (`week`, `city`, `userid`, `soul`, `votes`, `turnout`, `score`, `outof`, `ousted`) VALUES (?, 1, ?, \'\', 3, 4, 9, 12, ?)', [turf_week(), $ids[1], time() - 1]);
$s = $put('hall', 'scandal', "{$name(1)} has resigned in Harrow Cross, to spend more time with a lawyer.", ['city' => 1, 'who' => $ids[1]]);
$n = array_column($db->all('SELECT `kind` FROM `v4_tales`'), 'kind');
check(($s['kind'] ?? '') === 'r_hall' && str_contains($s['body'], 'with a lawyer') && !in_array('ousted', $n, true), 'whoever goes for a scandal is not said to have been signed out', $n);
$put('hall', 'recall', "{$name(1)} was thrown out of City Hall in Harrow Cross. Enough people had signed.", ['city' => 1, 'who' => $ids[1]]);
$n = array_column($db->all('SELECT `kind` FROM `v4_tales`'), 'kind');
check(in_array('ousted', $n, true) && !in_array('r_hall', $n, true), 'and whoever is signed out is, once', $n);
$put('hall', 'fell', 'The government of nobody has fallen.', []);
check(!in_array('ousted', array_column($db->all('SELECT `kind` FROM `v4_tales`'), 'kind'), true), 'a Don who took the train is neither');
$db->exec('DELETE FROM `v4_hall_terms`');
// one election, in the record and on the Wire; and history, in the record and copied into the book
$clean();
$m = [];
$news('jail', $ids[1], 'is in a cell for 5 minutes', 0, 1, 0, $now - 900);
$t = $now + 700000;
$step($t);
follow_on(3, 'p', 2);
follow_on(3, 'g', $lot);
$db->exec('UPDATE `v4_follow` SET `since` = ?', [$t]);
$post(2, 'is the new Don of Harrow Cross, on 9 votes. The policy: Curfew', $t + 1);
$db->insert('v4_power_log', ['at' => $t + 1, 'field' => 'hall', 'kind' => 'elected', 'line' => $db->value('SELECT `username` FROM `users` WHERE `userid` = 2') . ' is Don of Harrow Cross, 9 votes of 12. The policy: Curfew.', 'weight' => 3, 'who' => 2]);
$db->insert('v4_power_log', ['at' => $t + 1, 'field' => 'gang', 'kind' => 'grew', 'line' => 'The Fourth Lot (residents) are 100 strong now', 'weight' => 3, 'who' => $ids[1], 'gang' => $lot]);
$news('gang', $ids[1], 'The Fourth Lot (residents) are 100 strong now', 0, 3, $lot, $t + 2);
$step($t + 10);
$news('gang', $ids[1], 'The Fourth Lot (residents) are 100 strong now', 0, 3, $lot, $t + 5000);
$step($t + 5010);
$a = array_column(follow_lines(3, 40), 'text');
$db->exec("DELETE FROM `events` WHERE `evUSER` <> 2 AND `evTEXT` LIKE 'Word of those%'");
check(count($a) === 2, 'an election and a copy of history are told once each', $a);

// ---- and what the last two found
$clean();
$db->exec('DELETE FROM `v4_firms`');
$kinds = fn (): array => array_column($db->all('SELECT `kind` FROM `v4_tales`'), 'kind');
$shop = (int)$db->insert('v4_firms', ['name' => 'Last Stop Corner', 'kind' => 'laundry', 'class' => 0, 'owner' => $ids[1], 'city' => 1, 'state' => 'open', 'opened' => time() - 86400, 'npc' => 1]);
$news('firm', $ids[1], 'is closing Last Stop Corner', 1, 2, 0, time() - 60);
tale_step(time());
$had = $kinds();
$db->exec('UPDATE `v4_firms` SET `owner` = ? WHERE `id` = ?', [$ids[2], $shop]);
power_note('firm', 'bought', "{$name(2)} bought Last Stop Corner from {$name(1)} for $90,000.", ['weight' => 1, 'who' => $ids[2], 'other' => $ids[1], 'firm' => $shop, 'amount' => 90000]);
tale_step(time() + 1);
check($had === ['notice'] && in_array('takeover', $kinds(), true), 'a company that was to close and is bought is put right at once', [$had, $kinds()]);
$db->exec('DELETE FROM `v4_tales`');
$db->exec('DELETE FROM `v4_power_log`');
tale_step(time() + 2);
check(!in_array('notice', $kinds(), true), 'and nobody is told that it will close when it will not', $kinds());
$db->exec("UPDATE `v4_firms` SET `owner` = NULL, `state` = 'closed' WHERE `id` = ?", [$shop]);
$s = $put('firm', 'closed', "Last Stop Corner closed after 30 days when {$name(1)} left the city.", ['who' => $ids[1], 'firm' => $shop]);
check(($s['kind'] ?? '') === 'r_firm', 'an owner who has left is not asked what they will do next', $s);
// one war is one story, whichever comes first
$lost = (int)$db->insert('gangs', ['gangNAME' => 'The Fifth Lot (residents)', 'gangDESC' => '', 'gangRESPECT' => 100, 'gangPRESIDENT' => $ids[2], 'gangVICEPRES' => $ids[2], 'gangCAPACITY' => 5]);
foreach ([['broken', 'won'], ['won', 'broken']] as $both) {
    $clean();
    foreach ($both as $i => $kind) {
        power_note('gang', $kind, $kind === 'won' ? 'The Fourth Lot (residents) beat The Fifth Lot (residents), 5 to 1, and that was the end of them' : 'The Fifth Lot (residents) were broken in a war, after 9 days', ['weight' => 2, 'who' => $ids[$kind === 'won' ? 1 : 2], 'gang' => $kind === 'won' ? $lot : $lost, 'other' => $kind === 'won' ? $lost : 0]);
        tale_step(time() + $i + 1);
    }
    tale_step(time() + 5);
    check(count($kinds()) === 1, "a war that breaks a gang is one story: {$both[0]} first", $kinds());
}
// a government does not stand in the paper after it has fallen
$clean();
power_note('hall', 'government', "{$name(1)} is Don of Dons. 9 of 14 Dons are behind them.", ['weight' => 3, 'who' => $ids[1]]);
tale_step(time() + 1);
power_note('hall', 'fell', "The government of {$name(1)} has fallen.", ['weight' => 3, 'who' => $ids[1]]);
tale_step(time() + 2);
check($kinds() === ['r_hall', 'r_hall'], 'the fall of a government does not wait', $kinds());
// the figure in the leader
$clean();
$news('firm', $ids[1], 'has built another room on to Tallow and Sons. That makes it size 3', 1, 2, 0, time() - 60);
$news('gang', $ids[1], 'The Fourth Lot (residents) are 100 strong now', 1, 3, $lot, time() - 60);
$n = tdesk_counts(time());
check($n['firm'] === 0 && $n['gang'] === 0, 'what has only grown has not begun, ended or changed hands', $n);
check(!preg_match('/\bthe \{no\}/i', implode(' ', tale_words()['coup']['b'])), 'one against is not spoken of as several');
// the score is that of whoever won, and nobody is beaten by somebody who was behind
$war = fn (string $how, int $a, int $b): string => (function () use ($db, $how, $a, $b, $lot, $lost, $ids): string {
    $db->exec('DELETE FROM `v4_power_log`');
    $last = (int)$db->value('SELECT COALESCE(MAX(`id`), 0) FROM `v4_wars`');
    $db->insert('v4_wars', ['id' => $last + 1, 'a' => $lot, 'b' => $lost, 'a_name' => 'The Fourth Lot (residents)', 'b_name' => 'The Fifth Lot (residents)', 'a_score' => $a, 'b_score' => $b, 'state' => 'a', 'how' => $how]);
    resident_war_heard(['gang' => $lot, 'boss' => $ids[1], 'form' => 0, 'war' => $last, 'city' => 1]);
    return (string)$db->value('SELECT `line` FROM `v4_power_log` ORDER BY `id` DESC LIMIT 1');
})();
$a = [$war('broken', 2, 8), $war('broken', 8, 2)];
check(!str_contains($a[0], 'beat') && !str_contains($a[0], '8 to 2') && str_contains($a[1], ', 8 to 2'), 'a war won from behind is not a beating', $a);
// following: two wars in one second, a merger, an extension, a poster after the count, a climb past the ten
$clean();
$m = [];
$news('jail', $ids[1], 'is in a cell for 5 minutes', 0, 1, 0, $now - 900);
$post(2, 'did nothing much', $now - 900);
$t = $now + 900000;
$step($t);
foreach ([['g', $lot], ['p', 2], ['p', $ids[1]], ['p', $ids[9]]] as [$k, $id]) {
    follow_on(3, $k, $id);
}
$db->exec('UPDATE `v4_follow` SET `since` = ?', [$t]);
$log = fn (string $field, string $kind, string $line, array $more): int => (int)$db->insert('v4_power_log', $more + ['at' => $t + 1, 'field' => $field, 'kind' => $kind, 'line' => $line, 'weight' => 2]);
$log('gang', 'won', 'The Fourth Lot (residents) beat The Eel Trust, 90 to 40', ['who' => $ids[1], 'gang' => $lot, 'other' => 901]);
$log('gang', 'won', 'The Fourth Lot (residents) beat The Lamp Trust, 70 to 20', ['who' => $ids[1], 'gang' => $lot, 'other' => 902]);
$log('gang', 'merged', 'The Oyster Trust went in with The Fourth Lot, all 3 of them', ['who' => $ids[1], 'gang' => $lot]);
$news('gang', $ids[1], 'has taken The Oyster Trust into The Fourth Lot, all 3 of them', 0, 2, $lot, $t + 1);
$log('firm', 'grew', 'Ash and Niece has grown to size 5.', ['who' => $ids[9]]);
$news('firm', $ids[9], 'has built another truck on to Ash and Niece. That makes it size 5', 0, 2, 0, $t + 1);
$log('hall', 'elected', $db->value('SELECT `username` FROM `users` WHERE `userid` = 2') . ' is Don of Harrow Cross. The policy: Curfew.', ['who' => 2]);
$post(2, 'is the new Don of Harrow Cross, on 9 votes. The policy: Curfew', $t + 1);
$post(2, 'is standing for Don of Harrow Cross', $t + 100);
$step($t + 200);
$a = implode(' | ', $all = array_column(follow_lines(3, 40), 'text'));
check(count($all) === 6 && str_contains($a, 'Eel Trust') && str_contains($a, 'Lamp Trust') && str_contains($a, 'is standing for'), 'two wars are two, and a merger, an extension and an election are one each', $all);
check(follow_same(['who' => 0, 'text' => 'is somebody to step aside for now: level 10'], 'p', false, 11) && !follow_same(['who' => 0, 'text' => 'is somebody to step aside for now: level 10'], 'p', false, 15)
    && follow_same(['who' => 0, 'text' => 'The Fifth Lot have given up, after 9 days'], 'g', true, 0), 'a climb and an end that the book has are not said again');
// books that never rest do not keep the look round and the bell away
$db->exec('DELETE FROM `v4_follow_log`');
$look = 0;
for ($i = 0; $i < 24; $i++) {
    $t2 = $t + 1000 + $i * 240;
    $news('gang', $ids[1], 'has done something in the last second', 0, 2, 0, $t2 - 1);
    $was = $m['follow']['s'] . '/' . ($m['follow']['a'] ?? 0);
    follow_step($m, $t2);
    $look += $was !== $m['follow']['s'] . '/' . ($m['follow']['a'] ?? 0) ? 1 : 0;
}
check($look >= 3, 'however busy the books are, everybody is looked at', $look);
$db->exec("DELETE FROM `events` WHERE `evUSER` <> 2 AND `evTEXT` LIKE 'Word of those%'");

// ---- the paper: players first
$clean();
$db->exec('DELETE FROM `v4_courier`');
$day = date('Y-m-d', $now);
$mid = strtotime($day);
$news('gone', $ids[10], 'has hung up their coat at level 80, 45 days after getting off the train, and will not be back', 0, 3, 0, $mid - 7000);
$news('firm', $ids[4], 'has closed Cask Haulage for good', 0, 3, 0, $mid - 7000);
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
// a word struck out of an edition leaves the ways to the stories alone, and a story that is taken out goes from the paper too
$db->exec('DELETE FROM `v4_courier`');
$gone = (int)substr($quiet['lead']['u'], 15);
$quiet['tales']['rise'] = array_map(fn (int $id): array => ['h' => 'A story', 'p' => 'Something happened.', 'u' => "stories.php?id={$id}"], [$gone, $gone + 5000]);
$db->exec("INSERT INTO `v4_courier` (`day`, `no`, `name`, `head`, `data`, `art`, `staff`, `made`) VALUES (?, 1, '', 'x', ?, '', '', 0)", [$day, courier_pack($quiet + ['people' => $people])]);
courier_strike($day, 'tori');
$is = fn (): array => courier_unpack($db->value('SELECT `data` FROM `v4_courier` WHERE `day` = ?', [$day]));
check(count($is()['tales']['rise']) === 2 && !array_filter($is()['tales']['rise'], fn (array $s): bool => !str_starts_with($s['u'], 'stories.php?id=')), 'a word struck out does not break the way to a story', $is()['tales']['rise']);
tale_drop($gone);
$left = $is();
check($left['lead']['h'] === 'Taken out' && count($left['tales']['rise']) === 1 && !str_contains(json_encode($left, JSON_UNESCAPED_SLASHES), "stories.php?id={$gone}\"") && $db->value('SELECT `head` FROM `v4_courier`') === 'Taken out', 'and a story that staff take out is out of the paper as well', $left['lead']);
$db->exec('DELETE FROM `v4_courier`');

echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
