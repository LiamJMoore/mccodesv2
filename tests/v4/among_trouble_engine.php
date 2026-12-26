<?php
/**
 * LMCodes: their trouble, below the pages (engine/mods/AmongTrouble.php). tests/v4/among_trouble.py runs this against a fresh game:  php tests/v4/among_trouble_engine.php
 * Every scene is set by hand, and what luck would draw is said beforehand ($GLOBALS['mcc_trouble_draw']).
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
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : "\n      " . substr((string)json_encode($detail, JSON_PARTIAL_OUTPUT_ON_ERROR), 0, 700)) . "\n";
    $failed += $ok ? 0 : 1;
}
set_error_handler(function (int $no, string $what, string $file, int $line): bool {
    check(false, "nothing complains: {$what}", basename($file) . ":{$line}");
    return true;
});
$one = fn (string $sql, array $p = []): int => (int)$db->value($sql, $p, 0);
$now = time();
[$me, $twin, $other] = [2, 3, 4];
resident_set('resident_target', '40');
for ($n = 0; $n < 40; $n++) {
    resident_arrive($n);
}
$ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
check(count($ids) === 40, 'forty residents have moved in', count($ids));
// who takes part: two who would marry each other, a third, and somebody to run a company
$marry = array_values(array_filter($ids, life_marries(...)));
[$a, $b] = array_slice($marry, 0, 2);
[$x, $boss, $boss2] = array_values(array_diff($ids, [$a, $b]));
$names = [$a => 'Ada Quill', $b => 'Bertie Moss', $x => 'Cora Finch', $boss => 'Dan Sallow', $boss2 => 'Enid Rook'];
$same = life_likes($a) === life_likes($b);
$db->exec("UPDATE `users` SET `username` = 'Marnie Pike' WHERE `userid` = {$me}");
$today = firm_today();

/** Everything as it was: nobody has any trouble, and nobody is anybody's. */
$reset = function () use ($db, $ids, $a, $b, $x, $boss, $boss2, $names, $me, $twin, $other, $now, $today): void {
    foreach (['v4_among_trouble', 'v4_among_memory', 'v4_among_kept', 'v4_among_hand', 'v4_among_name', 'v4_among_deeds', 'v4_among_me', 'v4_resident_ties', 'v4_resident_hands', 'v4_firm_staff', 'v4_firms', 'v3_bounties', 'attacklogs', 'v4_life_lines', 'v4_resident_bonds', 'events', 'v4_lives', 'v4_fights'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    $in = implode(', ', $ids);
    $db->exec("UPDATE `users` SET `location` = 1, `jail` = 0, `hospital` = 0, `gang` = 0, `level` = 20, `money` = 50000, `gender` = 'Male', `laston` = {$now} WHERE `userid` IN ({$in})");
    $db->exec('UPDATE `v4_residents` SET `home` = 1, `flat` = NULL, `rival` = 0');
    foreach ($ids as $i => $id) {
        $db->insert('v4_lives', ['userid' => $id, 'last' => "Name{$i}"]);
    }
    foreach ($names as $id => $n) {
        $db->exec('UPDATE `users` SET `username` = ? WHERE `userid` = ?', ["{$n} (resident)", $id]);
    }
    $g = ['Male', 'Female'];
    $db->exec("UPDATE `users` SET `gender` = ? WHERE `userid` = ?", [life_likes($b) === life_likes($a) && life_likes($a) ? 'Male' : 'Female', $b]);
    $db->exec("UPDATE `users` SET `location` = 1, `laston` = ?, `level` = 20, `money` = 1000000, `energy` = 100, `maxenergy` = 100, `brave` = 30, `maxbrave` = 30, `jail` = 0, `hospital` = 0, `fedjail` = 0, `lastip` = CONCAT('10.9.', `userid`, '.1'), `lastip_login` = '', `last_login` = 0 WHERE `userid` IN ({$me}, {$twin}, {$other})", [$now]);
    foreach ([[1, $boss, 1, 'Pontoon Suds'], [2, $boss2, 2, 'Magpie Motors']] as [$id, $of, $city, $n]) {
        $db->insert('v4_firms', ['id' => $id, 'owner' => $of, 'npc' => 1, 'class' => 1, 'kind' => 'garage', 'name' => $n, 'city' => $city, 'opened' => $now - 864000, 'till' => 90000000, 'day' => $today, 'tended' => $today, 'size' => 3, 'st' => '{}']);
    }
    $GLOBALS['mcc_trouble_draw'] = 1;
};
$life = fn (int $id, array $set) => $db->exec('UPDATE `v4_lives` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", array_keys($set))) . ' WHERE `userid` = ?', [...array_values($set), $id]);
$res = fn (int $id, array $set) => $db->exec('UPDATE `v4_residents` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", array_keys($set))) . ' WHERE `userid` = ?', [...array_values($set), $id]);
$usr = fn (int $id, array $set) => $db->exec('UPDATE `users` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", array_keys($set))) . ' WHERE `userid` = ?', [...array_values($set), $id]);
$of = fn (int $id): array => among_people([$id])[$id];
$sweet = function (int $warmth = 3) use ($life, $a, $b): void {
    $life($a, ['sweet' => $b, 'warmth' => $warmth]);
    $life($b, ['sweet' => $a, 'warmth' => $warmth]);
};
$rivals = function () use ($res, $a, $b): void {
    $res($a, ['rival' => $b]);
    $res($b, ['rival' => $a]);
};
$bounty = fn (int $by, int $on): int => $db->insert('v3_bounties', ['target' => $on, 'placer' => $by, 'amount' => 6000, 'status' => 'open', 'placed' => $now, 'ends' => $now + 9 * 86400]);

/** kind => [what makes it true, what makes it stop being true, the word for it] */
$scenes = [
    'cell' => [function () use ($life, $usr, $a, $b): void { $life($a, ['parent' => $b, 'kin' => 'grown']); $usr($b, ['jail' => 60]); }, fn () => $usr($b, ['jail' => 0]), 'out'],
    'debt' => [function () use ($rivals, $usr, $a): void { $rivals(); $usr($a, ['money' => 2000]); }, function () use ($res, $a, $b): void { $res($a, ['rival' => 0]); $res($b, ['rival' => 0]); }, 'settled'],
    'feud' => [function () use ($rivals, $db, $a, $b, $now): void { $rivals(); $db->insert('v4_resident_ties', ['a' => min($a, $b), 'b' => max($a, $b), 'kind' => 'feud', 'won_a' => 3, 'won_b' => 2, 'at' => $now]); }, function () use ($res, $a, $b): void { $res($a, ['rival' => 0]); $res($b, ['rival' => 0]); }, 'settled'],
    'letter' => [function () use ($sweet, $res, $usr, $b): void { $sweet(1); $res($b, ['home' => 2]); $usr($b, ['location' => 2]); }, function () use ($res, $b): void { $res($b, ['home' => 1]); }, 'near'],
    'move' => [function () use ($sweet, $res, $usr, $b): void { $sweet(1); $res($b, ['home' => 2]); $usr($b, ['location' => 2]); }, function () use ($res, $a): void { $res($a, ['home' => 2]); }, 'near'],
    'ring' => [fn () => $sweet(3), fn () => $life($a, ['sweet' => 0]), 'apart'],
    'patch' => [function () use ($life, $a, $b): void { $life($a, ['spouse' => $b, 'warmth' => 0]); $life($b, ['spouse' => $a, 'warmth' => 0]); }, fn () => $life($a, ['spouse' => 0]), 'apart'],
    'work' => [fn () => null, fn () => $db->insert('v4_resident_hands', ['userid' => $a, 'firm' => 1, 'wage' => 10, 'since' => $now]), 'hired'],
    'till' => [function () use ($rivals, $db, $a, $b, $boss2, $now): void { $rivals(); $db->exec('UPDATE `v4_firms` SET `city` = 1'); $db->insert('v4_resident_hands', ['userid' => $a, 'firm' => 1, 'wage' => 10, 'since' => $now]); $db->insert('v4_resident_hands', ['userid' => $b, 'firm' => 2, 'wage' => 10, 'since' => $now]); }, fn () => $res($a, ['rival' => 0]), 'settled'],
    'heir' => [function () use ($life, $usr, $a, $b, $x): void { $life($a, ['house' => 7, 'heir' => $b]); $life($b, ['house' => 7]); $life($x, ['house' => 7]); $usr($b, ['level' => 12]); $usr($x, ['level' => 9]); }, fn () => $life($a, ['heir' => 0]), 'settled'],
    'price' => [fn () => $bounty($b, $a), fn () => $db->exec("UPDATE `v3_bounties` SET `status` = 'expired'"), 'down'],
    'ward' => [function () use ($life, $usr, $db, $a, $b, $x, $now): void { $life($a, ['parent' => $b, 'kin' => 'grown']); $usr($b, ['hospital' => 60]);
        $db->insert('attacklogs', array_intersect_key(['attacker' => $x, 'attacked' => $b, 'result' => 'won', 'time' => $now - 600, 'stole' => 0, 'attacklog' => ''], array_flip(array_column($db->all('DESCRIBE `attacklogs`'), 'Field')))); }, fn () => $usr($b, ['hospital' => 0]), 'up'],
];
$row = fn (int $id): array => among_trouble_open($db->row('SELECT * FROM `v4_among_trouble` WHERE `id` = ?', [$id]));
$as_is = fn (int $id = 2): array => $db->row('SELECT `u`.*, `s`.* FROM `users` AS `u` INNER JOIN `userstats` AS `s` ON `s`.`userid` = `u`.`userid` WHERE `u`.`userid` = ?', [$id]);
$send = fn (array $t, string $do, string $w = '', int $as = 2): string => among_trouble_post($as_is($as), ['part' => 'trouble', 'do' => $do, 't' => (string)$t['id'], 'stage' => $t['stage'], 'w' => $w]);
/** Set a scene and have it offered: the number of the trouble. */
$offer = function (string $kind) use ($reset, $scenes, $a, $me): int {
    $reset();
    $scenes[$kind][0]();
    return among_trouble_deal($me, [$kind], $a);
};
$open = function (string $kind) use ($offer, $row, $send): array {
    $send($row($id = $offer($kind)), 'hear');
    return $row($id);
};
/** Go a way: the letters of the choices, each with - after it when luck is against it. */
$go = function (string $kind, string $path) use ($open, $row, $send, $db, $usr, $me): array {
    $t = $open($kind);
    foreach (preg_split('/(?<=[a-z]|-)(?=[a-z])/', $path) as $step) {
        $GLOBALS['mcc_trouble_draw'] = str_ends_with($step, '-') ? 100 : 1;
        $db->exec('UPDATE `v4_among_trouble` SET `due` = 0');
        if (($t['stage'] === 't' || $t['stage'] === 'h') && $kind === 'letter') {
            $usr($me, ['location' => 2]);
        }
        $said = $send($t, 'way', $step[0]);
        $t = ['said' => $said] + $row($t['id']);
    }
    return $t;
};

echo "The words\n";
$words = among_trouble_words();
$bad = [];
$ends = 0;
$notes = [];
foreach (array_diff_key($words, ['*' => 1]) as $kind => $k) {
    $seen = [];
    foreach ($k['at'] as $stage => $s) {
        foreach ($s['ways'] as $l => $w) {
            foreach (isset($w['odds']) ? [$w['ok'], $w['bad']] : [$w] as $did) {
                isset($did['end']) !== isset($did['go']) || $bad[] = "{$kind}/{$stage}/{$l} leads to one thing";
                isset($did['go']) && !isset($k['at'][$did['go']]) && $bad[] = "{$kind}/{$stage}/{$l} goes nowhere";
                isset($did['end']) && !isset($k['ends'][$did['end']]) && $bad[] = "{$kind}/{$stage}/{$l} ends nowhere";
                isset($did['end']) && $seen[$did['end']] = 1;
            }
            isset($w['odds']) && !isset($w['risk']) && preg_match('/\b(cell|hurt)/', $w['bad']['do'] ?? '') && $bad[] = "{$kind}/{$stage}/{$l} does not say what it risks";
            preg_match('/\b(cell|hurt)/', $w['do'] ?? '') && !isset($w['risk']) && $bad[] = "{$kind}/{$stage}/{$l} does not say what it costs";
        }
        count($s['ways']) >= 2 && count($s['ways']) <= 4 || $bad[] = "{$kind}/{$stage} is no choice";
    }
    count($seen) === count($k['ends']) && count($seen) >= 3 || $bad[] = "{$kind} has endings nobody comes to";
    $ends += count($k['ends']);
    foreach ($k['ends'] as $end => $e) {
        isset($e['t'], $e['x'], $e['mine'], $e['kin'], $e['still'], $e['yes'], $e['no'], $e['is']) || $bad[] = "{$kind}/{$end} is not finished";
        foreach (['note', 'onote', 'wnote'] as $n) {
            isset($e[$n]) && (preg_match('/\byou\b/i', $e[$n]) || str_ends_with($e[$n], '.') || strlen($e[$n]) > 130) && $bad[] = "{$kind}/{$end}/{$n} is not a line of a life";
        }
        foreach ([$e['mine'][2], $e['kin'], $e['yes'], $e['no'], $e['his'][2] ?? '', $e['who'][2] ?? ''] as $said) {
            strlen($said) <= 215 || $bad[] = "{$kind}/{$end}: too long to be remembered: " . strlen($said);
        }
    }
}
$text = file_get_contents('engine/among/trouble.php') . file_get_contents('engine/among/trouble_more.php');
check($bad === [] && count($words) === 13, "twelve kinds and {$ends} endings, every one of them written out and every one come to", $bad);
check(preg_match('/[^\x00-\x7F]|--/', $text) === 0, 'in plain ASCII, with no dashes');

echo "Whose trouble it is\n";
foreach ($scenes as $kind => [$true, $untrue, $why]) {
    $reset();
    if ($kind !== 'work') {
        check(among_trouble_deal($me, [$kind], $a) === 0, "{$kind}: not offered when there is nothing in it");
    } else {
        $db->insert('v4_resident_hands', ['userid' => $a, 'firm' => 1, 'wage' => 10, 'since' => $now]);
        check(among_trouble_deal($me, [$kind], $a) === 0, "{$kind}: not offered when there is nothing in it");
    }
    $id = $offer($kind);
    check($id > 0 && ($t = $row($id))['state'] === 'offered' && $t['resident'] === $a && $t['kind'] === $kind && ($kind === 'work' || $t['other'] === $b) && $one('SELECT 1 FROM `v4_among_kept` WHERE `resident` = ? AND `userid` = ?', [$a, $me]) === 1, "{$kind}: offered when it is true, and they stay for it", $id ? $t : 0);
    if ($id < 1) {
        continue;
    }
    $page = among_trouble_talk($as_is(), $id, 'x');
    check(!preg_match('/\{\w+\}/', strip_tags($page)) && str_contains($page, 'Hear them out') && str_contains($page, 'resident'), "{$kind}: asked for a word", strip_tags($page));
    $untrue();
    $money = $one('SELECT `money` FROM `users` WHERE `userid` = 2');
    $said = $send($t, 'hear');
    $t = $row($id);
    check($t['state'] === 'gone' && $t['facts']['why'] === $why && $one('SELECT `money` FROM `users` WHERE `userid` = 2') === $money && $one('SELECT COUNT(*) FROM `v4_among_kept`') === 0 && $one('SELECT COUNT(*) FROM `v4_among_memory`') === 0, "{$kind}: and when it is not true any more it closes with thanks, and nobody is held to it", [$t, $said]);
}
$offer('debt');
$owed = $one('SELECT `sum` FROM `v4_among_trouble`');
$db->exec('DELETE FROM `v4_among_trouble`');
$usr($a, ['money' => $owed]);
check(among_trouble_deal($me, ['debt'], $a) === 0, 'nobody asks for help with a debt that they could pay', $owed);
$usr($a, ['money' => $owed - 1]);
check(among_trouble_deal($me, ['debt'], $a) > 0, 'but somebody a dollar short does');
$t = $open('letter');
$res($b, ['home' => 3]);
$send($t, 'way', 'c');
check($row($t['id'])['state'] === 'gone', 'a letter is not taken to a door that they have left', $row($t['id']));
// the game's letters are not those of JSON
$reset();
$scenes['till'][0]();
$db->exec('UPDATE `v4_firms` SET `name` = ? WHERE `id` = 2', ["Caf\xE9 Suds"]);
$t = $row(among_trouble_deal($me, ['till'], $a));
$send($t, 'hear');
$send($row($t['id']), 'way', 't');
$begun = $row($t['id']);
$send($begun, 'way', 'b');
check([$t['facts']['what'], $begun['facts']['what'], $row($t['id'])['facts']['what']] === array_fill(0, 3, "Caf\xE9 Suds") && $begun['facts']['rn'] === 'Ada Quill' && $row($t['id'])['state'] === 'done', 'a name with an accent in it is kept, and everything beside it');
// the same, once it has been begun: nothing is taken for a thing that cannot be done
$t = $go('cell', 's-');
$usr($b, ['jail' => 0]);
$before = $one('SELECT `money` FROM `users` WHERE `userid` = 2');
$send($t, 'way', 'p');
check($row($t['id'])['state'] === 'gone' && $one('SELECT `money` FROM `users` WHERE `userid` = 2') === $before, 'nobody pays a fine for somebody who is out already', $row($t['id']));
// a player is never in one
$reset();
$scenes['ward'][0]();
$db->exec('UPDATE `attacklogs` SET `attacker` = 4');
check(among_trouble_deal($me, ['ward'], $a) === 0, 'if it was a player who did it, nobody is asked about it');
$reset();
$bounty($other, $a);
check(among_trouble_deal($me, ['price'], $a) === 0, 'or if it was a player who put the price up');
$reset();
$res($a, ['rival' => $other]);
$usr($a, ['money' => 100]);
check(among_trouble_deal($me, ['debt'], $a) === 0, 'or if it is a player they cannot stand');
$reset();
$scenes['cell'][0]();
$usr($me, ['jail' => 5]);
check(among_trouble_deal($me, ['cell'], $a) === 0, 'and nobody asks somebody who is in a cell');

echo "Every way there is\n";
$ways = [];
$walk = function (string $kind, string $stage, string $path) use (&$walk, &$ways, $words): void {
    foreach ($words[$kind]['at'][$stage]['ways'] as $l => $w) {
        foreach (isset($w['odds']) ? ['' => $w['ok'], '-' => $w['bad']] : ['' => $w] as $sign => $did) {
            isset($did['end']) ? $ways[] = [$kind, $path . $l . $sign, $did['end']] : $walk($kind, $did['go'], $path . $l . $sign);
        }
    }
};
foreach (array_keys($scenes) as $kind) {
    $walk($kind, 'a', '');
}
$wrong = [];
$named = [];
$longest = 0;
$ordinary = ordinary_day(20);
foreach ($ways as [$kind, $path, $end]) {
    $t = $go($kind, $path);
    $e = $words[$kind]['ends'][$end];
    $m = $db->all('SELECT `resident`, `tone`, `text` FROM `v4_among_memory` WHERE `userid` = 2 AND `trouble` = ?', [$t['id']]);
    $mine = array_column($m, null, 'resident');
    $spent = 1000000 - $one('SELECT `money` FROM `users` WHERE `userid` = 2');
    $ok = $t['state'] === $e['is'] && $t['stage'] === $end && isset($mine[$a]) && (int)$mine[$a]['tone'] === $e['mine'][0] && !preg_match('/\{\w+\}|\{\}/', $t['said'] . implode('', array_column($m, 'text'))) && $one('SELECT COUNT(*) FROM `v4_among_kept`') === 0
        && ($one('SELECT COUNT(*) FROM `v4_life_lines` WHERE `userid` = ?', [$a]) > 0) && $spent <= $ordinary * 0.05 && $spent >= -$ordinary * 0.05 && $one('SELECT COUNT(*) FROM `users` WHERE `money` < 0') === 0;
    $ok || $wrong[] = ["{$kind} {$path}", $end, $t['state'], $t['stage'], substr(strip_tags($t['said']), 0, 160), $spent, count($m)];
    $view = among_trouble_talk($as_is(), $t['id'], 'x') . among_trouble_page($as_is(), 'x');
    preg_match('/\{\w+\}/', strip_tags($view)) && $wrong[] = ["{$kind} {$path}", 'the page of it is not filled in'];
    $longest = max($longest, ...array_map(strlen(...), array_column($m, 'text')));
    foreach (['v4_life_lines' => 'text', 'v4_resident_news' => 'text'] as $table => $col) {
        $named = [...$named, ...array_column($db->all("SELECT `{$col}` AS `x` FROM `{$table}` WHERE `{$col}` LIKE '%Marnie%' OR `{$col}` LIKE '%player1%'"), 'x')];
    }
    if ($kind === 'cell' && $end === 'out') {                              // they come back to it, whichever way it went: one of each is looked at below
        $keep = $t;
    }
}
check($wrong === [], count($ways) . ' ways through, each to its own ending, with a memory, a line in a life and nobody left waiting', $wrong);
check($named === [], 'no line that others can read has the player in it', $named);
check($longest < 255, 'and nothing they remember is cut short', $longest);

echo "What really changes\n";
$pocket = fn (int $id): int => $one('SELECT `money` FROM `users` WHERE `userid` = ?', [$id]);
$t = $go('cell', 'b');
check($of($b)['jail'] === 0 && $pocket($me) === 1000000 - $t['sum'] + among_fee(20) && $pocket($a) === 50000 - among_fee(20), 'cell: the fine is paid, the door opens, and the fee comes out of their own pocket', [$t['sum'], $pocket($me), $pocket($a)]);
$t = $go('cell', 's-i');
check($of($b)['jail'] === 0 && $one('SELECT `jail` FROM `users` WHERE `userid` = 2') > 0, 'cell: your name in the book, and you in the cell');
$go('cell', 's-l');
check($of($b)['jail'] === 80, 'cell: twenty minutes more for them, when the sergeant takes against you', $of($b)['jail']);
$t = $go('debt', 'p');
check($pocket($b) === 50000 + $t['sum'] && $of($a)['rival'] === 0 && $of($b)['rival'] === 0, 'debt: they are paid, and it is over on both sides');
$t = $go('debt', 'hm');
check($pocket($b) === 50000 + among_trouble_half($t) && $pocket($a) < 2000, 'debt: or they pay the half themselves');
$go('debt', 'r');
check($of($a)['home'] !== 1 && $one("SELECT COUNT(*) FROM `v4_resident_ties` WHERE `kind` = 'feud'") === 1, 'debt: or they are gone from the city, and there is a feud', $of($a)['home']);
$go('feud', 'py');
check($one('SELECT COUNT(*) FROM `v4_resident_ties`') === 0 && $of($a)['rival'] + $of($b)['rival'] === 0, 'feud: ended');
$go('feud', 't-');
check($one("SELECT COUNT(*) FROM `v4_resident_ties` WHERE `kind` = 'feud'") === 1 && $one('SELECT `hospital` FROM `users` WHERE `userid` = 2') === 15, 'feud: or not, and you were in the middle');
$go('letter', 'chg');
check($of($b)['home'] === 1 && $db->value('SELECT `flat` FROM `v4_residents` WHERE `userid` = ?', [$b]) !== null, 'letter: they come to live next door');
$go('letter', 'chs');
check($of($b)['home'] === 2 && $one('SELECT `warmth` FROM `v4_lives` WHERE `userid` = ?', [$a]) === 2, 'letter: or write back, and it is warmer');
$t = $open('letter');
$send($t, 'way', 'c');
$said = $send($row($t['id']), 'way', 'h');
check(str_contains($said, 'You have to be in') && $row($t['id'])['stage'] === 't', 'letter: nobody hands it over from another city', $said);
$res($other = $x, ['rival' => $a]);
$other = 4;
$go('move', 'ha');
check($of($a)['home'] === 2 && $of($a)['location'] === 2, 'move: they live there now');
$t = $open('move');
$res($x, ['rival' => $a]);
$send($t, 'way', 'h');
$send($row($t['id']), 'way', 'n');
check($of($x)['rival'] === 0 && $of($a)['home'] === 2, 'move: and nobody who had a quarrel with them has it any more');
$go('move', 'd');
check($of($a)['home'] === 1, 'move: or they unpack');
$go('ring', 'sy');
check($of($a)['spouse'] === $b && $of($b)['spouse'] === $a, 'ring: married');
$go('ring', 'st');
check($of($a)['spouse'] + $of($a)['sweet'] + $of($b)['sweet'] === 0, 'ring: or it is off');
$go('patch', 'sn');
check($one('SELECT `warmth` FROM `v4_lives` WHERE `userid` = ?', [$a]) === 3 && $of($a)['spouse'] === $b, 'patch: made up');
$go('patch', 'sn-');
check($of($a)['spouse'] === 0 && $of($b)['spouse'] === 0, 'patch: or parted');
$t = $go('work', 'wh');
check($db->row('SELECT `firm`, `wage` FROM `v4_resident_hands` WHERE `userid` = ?', [$a]) == ['firm' => 1, 'wage' => $t['facts']['highn']], 'work: on the payroll, for more', $t);
$t = $go('work', 'ty');
check($of($a)['home'] === 2 && $of($a)['firm'] === 2, 'work: or in another city, at a company that is really there', [$of($a)['home'], $of($a)['firm']]);
$t = $go('work', 'cy');
check($pocket($a) >= 50000 + $t['sum'] - among_fee(20), 'work: the price of a coat goes to whoever wears it');
foreach (['c' => 'y', 't' => 'y'] as $first => $then) {
    $t = $open('work');
    $send($t, 'way', $first);
    $db->exec('UPDATE `v4_among_trouble` SET `due` = 0');
    $db->exec('UPDATE `v4_firms` SET `till` = 0');
    $said = $send($row($t['id']), 'way', $then);
    check($row($t['id'])['state'] === 'gone' && $row($t['id'])['facts']['why'] === 'full' && str_contains($said, 'come to nothing') && !str_contains($said . among_trouble_talk($as_is(), $t['id'], 'x'), 'found work') && $of($a)['firm'] === 0 && $of($a)['home'] === 1,
        'work: when the place has gone by then, nobody is told that they have it', $said);
}
$t = $go('work', 'cy');
$lasts = fn (): ?bool => among_trouble_lasts($t, among_people([$a]));
$was = $lasts();
$db->exec('UPDATE `v4_resident_hands` SET `firm` = 2 WHERE `userid` = ?', [$a]);
check($was === true && $lasts() === false, 'work: another company is not the same place');
$t = $go('till', 'tb');
check($pocket($b) === 50000 - $t['sum'] && $pocket($a) === 50000 + $t['sum'] && $t['sum'] <= 5000, 'till: out of one pocket and into the other, and no more than a tenth of it', [$pocket($a), $pocket($b), $t['sum']]);
$go('till', 't-');
check($one('SELECT `jail` FROM `users` WHERE `userid` = 2') > 0 && $pocket($b) === 50000, 'till: or you are caught, and nothing has gone');
$go('till', 'w');
check($of($a)['jail'] > 0, 'till: or they are');
$go('heir', 'xs');
check($of($a)['heir'] === $x, 'heir: somebody else comes after them now');
$go('heir', 'wd');
check($of($a)['heir'] === 0 && $of($b)['rival'] === $x && $of($x)['rival'] === $b, 'heir: or nobody does, and two of them do not speak');
$go('price', 'p');
check($db->value('SELECT `status` FROM `v3_bounties` LIMIT 1') === 'withdrawn', 'price: the poster comes down', $db->value('SELECT `status` FROM `v3_bounties` LIMIT 1'));
$go('price', 'tx');
check($db->value('SELECT `status` FROM `v3_bounties` LIMIT 1') === 'open' && $of($a)['rival'] === $b, 'price: or it does not');
$t = $go('ward', 'mt');
check($of($b)['hospital'] === 30 && $of($a)['rival'] === $x, 'ward: half the time, and they know who it was', [$of($b)['hospital'], $of($a)['rival']]);
$go('ward', 'sc');
check($pocket($b) > 50000 && $pocket($x) < 50000, 'ward: or whoever it was has paid for it');
$go('ward', 'sc-');
check($one('SELECT `hospital` FROM `users` WHERE `userid` = 2') === 10, 'ward: or you have the next bed');

echo "Once, and by one hand\n";
$t = $open('cell');
$before = $pocket($me);
$send($t, 'way', 'b');
$mid = $pocket($me);
$said = $send($t, 'way', 'b');
check($mid !== $before && $pocket($me) === $mid && str_contains($said, 'seen to already'), 'an old tab changes nothing', $said);
check($row($t['id'])['state'] === 'done' && $one('SELECT COUNT(*) FROM `v4_among_hand`') > 0, 'and the fee has been had');
$t = $open('cell');
$GLOBALS['mcc_trouble_draw'] = 100;
$send($t, 'way', 's');
$before = $pocket($me);
$send($t, 'way', 'b');
check($row($t['id'])['stage'] === 'c' && $pocket($me) === $before && $of($b)['jail'] === 80, 'nor does one from the question before', $row($t['id']));
$GLOBALS['mcc_trouble_draw'] = 1;
$db->exec('DELETE FROM `v4_among_hand`');
$send($open('cell'), 'way', 'b');
$db->exec("DELETE FROM `v4_among_trouble` WHERE `state` IN ('offered', 'open')");
$usr($twin, ['lastip' => '10.9.2.1']);
$usr($b, ['jail' => 60]);
$id = among_trouble_deal($twin, ['cell'], $a);
$t2 = $row($id);
$send($t2, 'hear', '', $twin);
$before = $pocket($twin);
$send($row($id), 'way', 'b', $twin);
check($id > 0 && $row($id)['state'] === 'done' && $pocket($twin) === $before - $t2['sum'], 'the same pair of hands with another account is thanked in words', [$id, $before, $pocket($twin)]);
check($send($t, 'hear', '', $other) !== '' && among_trouble_talk($as_is($other), $t['id'], 'x') === '', 'and what is asked of one player is no other player\'s to see');
$t = $open('cell');
$usr($b, ['jail' => 60]);
$usr($me, ['money' => 5]);
$said = $send($t, 'way', 'b');
check($pocket($me) === 5 && $of($b)['jail'] === 60 && $row($t['id'])['stage'] === 'a', 'nobody pays with money that they have not got', $said);
$t = $offer('cell');
$scenes['debt'][0]();
$send($row($t), 'hear');
$db->exec('UPDATE `v4_among_trouble` SET `made` = 5');
$second = $db->insert('v4_among_trouble', ['userid' => $me, 'resident' => $x, 'kind' => 'feud', 'city' => 1, 'other' => $a, 'facts' => '{}', 'made' => $now, 'ends' => $now + 9000]);
$res($x, ['rival' => $a]);
check(str_contains($send($row($second), 'hear'), 'One at a time') && $row($second)['state'] === 'offered', 'one trouble at a time');

echo "Leaving off, and not turning up\n";
$t = $row($offer('cell'));
$send($t, 'no');
check($row($t['id'])['state'] === 'refused' && $one('SELECT COUNT(*) FROM `v4_among_memory`') === 0 && $one('SELECT COUNT(*) FROM `v4_among_kept`') === 0 && $one('SELECT COUNT(*) FROM `v4_among_name`') === 0, 'saying no costs nothing');
$t = $open('cell');
$send($t, 'drop');
check($row($t['id'])['state'] === 'refused', 'nor does it once it has been heard');
$t = $go('cell', 's-');
$send($t, 'drop');
among_flush();
check($row($t['id'])['state'] === 'failed' && $row($t['id'])['stage'] === 'drop' && $one('SELECT `tone` FROM `v4_among_memory` WHERE `resident` = ?', [$a]) === -1 && $one("SELECT COUNT(*) FROM `v4_among_deeds` WHERE `deed` = 'broke'") === 1, 'leaving off half way does', $row($t['id']));
foreach (['offered' => 'gone', 'open' => 'failed'] as $was => $is) {
    $t = $was === 'open' ? $open('cell') : $row($offer('cell'));
    $db->exec('UPDATE `v4_among_trouble` SET `ends` = ?', [$now - 5]);
    among_trouble_turn($me, $now);
    check($row($t['id'])['state'] === $is && $one("SELECT COUNT(*) FROM `v4_among_kept` WHERE `resident` = {$a}") === 0, "what was {$was} is {$is} when nobody came", $row($t['id']));
}
foreach (['jail', 'hospital'] as $bar) {
    $t = $open('cell');
    $usr($me, [$bar => 30]);
    $db->exec('UPDATE `v4_among_trouble` SET `ends` = ?', [$now - 5]);
    among_trouble_turn($me, $now);
    $held = $row($t['id']);
    $usr($me, [$bar => 0]);
    among_trouble_turn($me, $now + 86401);
    check($held['state'] === 'open' && $held['ends'] === $now + 86400 && $row($t['id'])['state'] === 'failed', 'nobody has let anybody down from a ' . ($bar === 'jail' ? 'cell' : 'ward') . ': they have a day more, and then it is over', $held);
}
foreach ([['retires', fn () => resident_depart($a)], ['goes, whoever it is about', fn () => resident_depart($b)]] as [$what, $leave]) {
    $t = $go('cell', 's-');
    try {
        $leave();
    } catch (Throwable $e) {
        check(false, $what, $e->getMessage());
    }
    among_trouble_turn($me, $now);
    check($row($t['id'])['state'] === 'gone' && $one("SELECT COUNT(*) FROM `v4_among_kept` WHERE `userid` = 2 AND `resident` IN ({$a}, {$b})") === 0 && !preg_match('/\{\w+\}/', strip_tags(among_trouble_talk($as_is(), $t['id'], 'x'))), "nobody is stuck in it when somebody {$what}", $row($t['id']));
    $db->exec('UPDATE `v4_residents` SET `state` = 1');
}
foreach (['jail' => 90, 'hospital' => 90] as $bar => $for) {
    $t = $open('feud');
    $usr($a, [$bar => $for]);
    $send($t, 'way', 'i');
    check($row($t['id'])['state'] === 'failed', "whoever asked can be in the " . ($bar === 'jail' ? 'cells' : 'hospital') . ' by then, and it goes on to its end', $row($t['id']));
}

echo "Not just now\n";
$on_road = fn (int $id) => $db->exec('INSERT INTO `v3_travel` (`userid`, `arrives`) VALUES (?, ?)', [$id, $now + 9000]);
$bars = ['jail' => [fn (int $id) => $usr($id, ['jail' => 30]), fn (int $id) => $usr($id, ['jail' => 0]), 'in a cell just now'], 'hospital' => [fn (int $id) => $usr($id, ['hospital' => 30]), fn (int $id) => $usr($id, ['hospital' => 0]), 'in hospital just now'],
    'road' => [$on_road, fn (int $id) => $db->exec('DELETE FROM `v3_travel` WHERE `userid` = ?', [$id]), 'on the road just now'],
    'busy' => [fn (int $id) => among_keep($id, $twin, 'door', $now + 9000), fn (int $id) => among_release($id, $twin, 'door'), 'promised somebody else']];
// what has to be packed for: 'away', 'goes', 'join' and 'sent'
foreach (['debt' => ['', 'r', $a, 2], 'move' => ['h', 'a', $a, 2], 'letter' => ['ch', 'g', $b, 1], 'work' => ['t', 'y', $a, 2]] as $kind => [$path, $last, $who, $to]) {
    foreach ($bars as $bar => [$do, $undo, $say]) {
        $t = $path === '' ? $open($kind) : $go($kind, $path);
        $db->exec('UPDATE `v4_among_trouble` SET `due` = 0');
        $had = $of($who)['home'];
        $do($who);
        $page = among_trouble_talk($as_is(), $t['id'], 'x');
        $purse = $db->row('SELECT `money`, `energy` FROM `users` WHERE `userid` = 2');
        $said = $send($row($t['id']), 'way', $last);
        // and if they are taken away in the very moment that it is pressed
        $why = null;
        try {
            $db->transaction(fn (): string => among_trouble_moves($row($t['id']), $who, $to));
        } catch (DomainException $e) {
            $why = $e->getCode();
        }
        $held = $row($t['id']);
        check(str_contains($page, $say) && str_contains($page, 'disabled') && str_contains($said, $say) && $why === 0 && $held['state'] === 'open' && $held['stage'] === $t['stage'] && $of($who)['home'] === $had && $purse == $db->row('SELECT `money`, `energy` FROM `users` WHERE `userid` = 2'),
            "{$kind}: {$bar} is for a while, and it stays open", [$said, $why, $held['state'], $held['stage']]);
        $undo($who);
        $send($row($t['id']), 'way', $last);
        check($row($t['id'])['state'] === 'done' || $row($t['id'])['state'] === 'failed', "{$kind}: and afterwards it goes on from there", $row($t['id'])['state']);
    }
}
$t = $go('move', 'h');
$usr($a, ['jail' => 900]);
$db->exec('UPDATE `v4_among_trouble` SET `ends` = ?', [$now - 5]);
among_trouble_turn($me, $now);
$held = $row($t['id']);
$usr($a, ['jail' => 0]);
among_trouble_turn($me, $now + 86401);
check($held['state'] === 'open' && $held['ends'] === $now + 86400 && $row($t['id'])['state'] === 'failed', 'nor is the player late because the one with the bag is in a cell', $held);
$t = $go('move', 'h');
$usr($a, ['gang' => 77]);
$send($row($t['id']), 'way', 'a');
check($row($t['id'])['state'] === 'gone' && $row($t['id'])['facts']['why'] === 'settled', 'what lasts ends it: they are in a gang now', $row($t['id']));

echo "The third one\n";
$kept = fn (): array => array_map('intval', array_column($db->all("SELECT `resident` FROM `v4_among_kept` WHERE `userid` = 2 AND `why` = 'trouble' ORDER BY `resident`"), 'resident'));
$three = [$a, $b, $x];
sort($three);
foreach (['heir', 'ward'] as $kind) {
    $t = $open($kind);
    $db->exec('UPDATE `v4_among_trouble` SET `ends` = ?', [$now + 500]);
    $first = $kept();
    among_trouble_turn($me, $now);
    check($first === $three && $kept() === $three, "{$kind}: all three of them stay where they are for as long as it is open", [$first, $kept()]);
    $usr($me, ['jail' => 5]);
    among_trouble_turn($me, $now + 600);
    $usr($me, ['jail' => 0]);
    check($one("SELECT COUNT(*) FROM `v4_among_kept` WHERE `userid` = 2 AND `why` = 'trouble' AND `until` >= ?", [$now + 600 + 86400]) === 3, "{$kind}: and a day longer when it is");
    $send($row($t['id']), 'drop');
    check($kept() === [], "{$kind}: and are let go when it is over", $kept());
    $t = $open($kind);
    resident_depart($x);
    $page = among_trouble_talk($as_is(), $t['id'], 'x');
    among_trouble_turn($me, $now);
    $after = $row($t['id']);
    $wn = $t['facts']['wn'];
    $names = explode(' ', $wn)[0];
    check($after['state'] === 'gone' && $after['facts']['why'] === 'third' && $kept() === [] && str_contains(html_entity_decode($page, ENT_QUOTES), "{$names} has left the city") && str_contains(html_entity_decode(among_trouble_talk($as_is(), $t['id'], 'x'), ENT_QUOTES), "{$names} has left the city"), "{$kind}: when it is the third one who has left, that is who is said to have", $page);
    $db->exec('UPDATE `v4_residents` SET `state` = 1');
}

echo "The turn\n";
$t = $open('feud');
$GLOBALS['mcc_trouble_draw'] = 1;
$db->run('INSERT INTO `v4_among_me` (`userid`, `next`) VALUES (2, ?) ON DUPLICATE KEY UPDATE `next` = VALUES(`next`)', [$now + 90000]);
$send($t, 'way', 'p');
$t = $row($t['id']);
check($t['due'] > $now && $one('SELECT `next` FROM `v4_among_me` WHERE `userid` = 2') === $t['due'] && str_contains($send($t, 'way', 'y'), 'too soon'), 'what wants time gets it, and the turn comes when it is up', $t);
$events = fn (): array => array_column($db->all('SELECT `evTEXT` AS `x` FROM `events` WHERE `evUSER` = 2'), 'x');
$db->exec('DELETE FROM `events`');
among_trouble_turn($me, $t['due'] + 1);
among_trouble_turn($me, $t['due'] + 2);
check(count($events()) === 1 && str_contains($events()[0], "known.php?t={$t['id']}"), 'word comes once', $events());
foreach ([['cell', 'b', 0], ['cell', 'b', 60], ['cell', 's-l', 0], ['cell', 's-', -1]] as [$kind, $path, $jail]) {
    $t = $go($kind, $path);
    $life($a, ['heir' => $x]);
    if ($jail < 0) {
        $send($t, 'drop');
        $t = $row($t['id']);
    }
    $db->exec("DELETE FROM `v4_among_memory` WHERE `resident` = {$x}");
    $db->insert('v4_among_memory', ['resident' => $x, 'userid' => $me, 'trouble' => $t['id'], 'kind' => $kind, 'about' => $a, 'tone' => 1, 'text' => 'As it was.', 'at' => $now]);
    $usr($b, ['jail' => max(0, $jail)]);
    $db->exec('DELETE FROM `events`');
    among_trouble_later($me, $now + 13 * 86400);
    $early = count($events());
    among_trouble_later($me, $now + 22 * 86400);
    among_trouble_later($me, $now + 23 * 86400);
    $e = $words[$kind]['ends'][$t['stage']] ?? $words['*'][$t['stage']];
    $want = among_trouble_fill($e[$jail > 0 ? 'no' : 'yes'], $t);
    check($early === 0 && count($events()) === 1 && str_contains($events()[0], e($want)) && str_contains($events()[0], "viewuser.php?u={$x}'") && $db->value('SELECT `text` FROM `v4_among_memory` WHERE `resident` = ?', [$x]) === $want, "weeks later one of the family says how it is now ({$t['stage']}, " . ($jail > 0 ? 'and it has not lasted' : 'as it was left') . '), once', [$events(), $want]);
}
// with no family it is whoever asked, and nobody speaks of themselves as of somebody else
foreach ([['work', 'cy', fn () => $db->exec('DELETE FROM `v4_resident_hands`')], ['patch', 'gy', fn () => $life($a, ['spouse' => $x])]] as [$kind, $path, $spoil]) {
    foreach ([false, true] as $spoilt) {
        $t = $go($kind, $path);
        $db->exec('DELETE FROM `v4_among_memory` WHERE `resident` <> ?', [$a]);
        $spoilt && $spoil();
        $db->exec('DELETE FROM `events`');
        among_trouble_later($me, $now + 22 * 86400);
        $want = $spoilt ? $words['*']['since'] : among_trouble_fill($words[$kind]['ends'][$t['stage']]['mine'][2], $t);
        check(count($events()) === 1 && str_contains($events()[0], e($want)) && $db->value('SELECT `text` FROM `v4_among_memory` WHERE `resident` = ?', [$a]) === $want, "{$kind}: whoever asked speaks for themselves" . ($spoilt ? ', and not of what is over' : ''), [$events(), $want]);
    }
}
$db->exec("UPDATE `users` SET `gang` = 0");
$reset();
$scenes['cell'][0]();
$scenes['debt'][0]();
$db->exec('UPDATE `v4_residents` SET `flat` = 0 WHERE `userid` = ?', [$a]);
among_trouble_turn($me, $now);
$first = $one('SELECT COUNT(*) FROM `v4_among_trouble`');
among_trouble_turn($me, $now + 3600);
check($first === 1 && $one('SELECT COUNT(*) FROM `v4_among_trouble`') === 1 && count($events()) === 1, 'somebody asks, and nobody else does the same day', [$first, $events()]);
$n = $db->num_queries;
among_trouble_turn($me, $now + 3600);
$quiet = $db->num_queries - $n;
$db->exec('DELETE FROM `v4_among_trouble`');
$n = $db->num_queries;
among_trouble_deal($me);
$deal = $db->num_queries - $n;
check($quiet <= 6 && $deal <= 40, 'and it does not take many questions to find them', [$quiet, $deal]);
$count = function (Closure $f) use ($db): int { $n = $db->num_queries; $f(); return $db->num_queries - $n; };
foreach (array_keys($scenes) as $kind) {
    $t = $open($kind);
    $me_ = $as_is();
    $most[$kind] = $count(fn () => among_trouble_talk($me_, $t['id'], 'x'));
}
check(max($most) <= 6, 'one by itself takes six at the most', $most);
check($count(fn () => among_trouble_page($me_, 'x')) === 1 && $count(fn () => among_trouble_street($me, 1, 'docks')) === 1, 'all of them take one, and the street one');

echo "What is shown\n";
foreach (['mt', 'mk'] as $path) {
    $t = $go('cell', $path);
    check(!preg_match('/\b(came|come|got) home\b|sat out/', implode(' ', array_column($db->all('SELECT `text` FROM `v4_life_lines` WHERE `userid` = ?', [$b]), 'text')) . $db->value('SELECT `text` FROM `v4_among_memory` WHERE `resident` = ?', [$b])) && $of($b)['jail'] > 0, "nobody is said to be home who is in a cell ({$t['stage']})");
}
$t = $open('patch');
$wife = fn (): bool => (bool)preg_match("/Ada's (wife|husband)/", html_entity_decode(among_trouble_talk($as_is(), $t['id'], 'x'), ENT_QUOTES));
$was = $wife();
$send($t, 'way', 'g');
$send($row($t['id']), 'way', 'y');
check($was && !$wife() && $row($t['id'])['stage'] === 'walked', 'nobody is called married once it is over');
$t = $open('cell');
$GLOBALS['mcc_trouble_draw'] = 100;
$send($t, 'way', 's');
$db->exec('UPDATE `v4_among_trouble` SET `facts` = ? WHERE `id` = ?', [living_pack(['rn' => '<i>Ada</i> Quill'] + $row($t['id'])['facts']), $t['id']]);
check(str_contains($page = among_trouble_talk($as_is(), $t['id'], 'x'), 'What &lt;i&gt;Ada') && !str_contains($page, '<i>Ada'), 'a name is made safe wherever it is printed');
$panel = fn (int $ago, int $tone): string => among_trouble_panel(['userid' => $a], ['trouble' => null, 'memory' => ['tone' => $tone, 'at' => time() - $ago, 'about' => 0, 'kind' => 'work', 'text' => 'I have a hook with my name on it.']], $as_is());
check(!str_contains($panel(60, 1), 'hook') && str_contains($panel(60, 1), 'have not forgotten') && str_contains($panel(60, -1), 'have not forgiven') && str_contains($panel(2 * 86400, 1), 'hook'), 'what they look back on is not said on the same day', $panel(60, 1));

echo "Kept where they are\n";
$reset();
among_keep($a, $me, 'first', $now + 86400);
$gang = $db->transaction(fn (): int => resident_gang_open([$x, $a, $b], 'The Odd Ends (residents)', 'ODD', 'x', 2, 12, resident_charter_make('kind', 20, 1)));
check($gang > 0 && $of($a)['home'] === 1 && $of($b)['home'] === 2 && $of($a)['gang'] === $gang, 'whoever is kept for a player stays when their gang opens somewhere else', [$of($a)['home'], $of($b)['home']]);

echo $failed ? "\n{$failed} failed\n" : "\nAll of it holds\n";
exit($failed ? 1 : 0);
