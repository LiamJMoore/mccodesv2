<?php
/**
 * LMCodes: the whispers (engine/mods/GodWhisper.php) and the chosen one (engine/mods/GodChosen.php), without a browser. On a game of its own, from an empty one:
 *
 *   sh tests/setup_game.sh && php tests/v4/god_whisper_engine.php
 *
 * What matters: an idea is only followed by a resident, in a turn of their own, with what is theirs, and never where a player would pay for it; every idea ends by itself; a turn of somebody with nothing on their mind costs
 * one read by key. And the chosen one: one at a time, looked at a few times a day, kept in the city for as long as the watch lasts and not a day longer, with a life that is told once and truly.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
require __DIR__ . '/god_boot.php';
$start = time();
$hour = (int)date('G');
$db->exec('UPDATE `v4_residents` SET `starts` = ?, `due` = ?, `rival` = 0', [($hour + 23) % 24, $start + 90 * 86400]);      // everybody is up, and nobody has a turn unless this set says so
$db->exec("UPDATE `v4_residents` SET `temper` = 'sly' WHERE `temper` <> 'sly' AND `userid` IN (" . implode(',', array_slice($ids, 60, 100)) . ')');
$db->exec('UPDATE `userstats` SET `strength` = 2000, `agility` = 2000, `guard` = 2000 WHERE `userid` IN (' . implode(',', array_slice($ids, 110, 50)) . ')');      // with something left to train for
/** A turn of theirs, as far as the idea goes. $roll: 1 takes it up, 100 says no, 0 is neither, which is somewhere in between for most. */
$lead = function (int $id, ?int $roll, ?int $now = null) use ($db): string {
    return (string)$db->transaction(function () use ($id, $roll, $now): string {
        ['u' => $u, 'r' => $r] = god_one($id, true);
        return resident_as($u, fn (): string => god_idea_lead($r, $u, $now ?? time(), $roll));
    });
};
$beats = fn (int $act): array => array_column($db->all('SELECT `kind`, `line` FROM `v4_god_beats` WHERE `act` = ? ORDER BY `id`', [$act]), 'kind');
$idea = fn (int $id): ?array => $db->row('SELECT * FROM `v4_god_ideas` WHERE `userid` = ?', [$id]);
$say = function (int $id, string $arg, int $other = 0): array {
    return god_do($other > 0 ? 'whisperof' : 'whisper', $id, 1, $other, $arg, 0);
};
$fresh = fn (int $id): int => $db->exec('UPDATE `users` SET `energy` = `maxenergy`, `brave` = `maxbrave`, `jail` = 0, `hospital` = 0, `hp` = `maxhp` WHERE `userid` = ?', [$id]);
$could = fn (int $id, int $other = 0): array => array_keys($other > 0 ? god_whisperof_options(god_args($id, $other, '', 0)) : god_whisper_options(god_args($id, 0, '', 0)));
$last = fn (int $act): string => (string)$db->value('SELECT `line` FROM `v4_god_beats` WHERE `act` = ? ORDER BY `id` DESC LIMIT 1', [$act], '');

echo "# the words\n";
$w = god_words('whisper');
$code = (string)file_get_contents('engine/mods/GodWhisper.php');
check(min(array_map(count(...), $w + god_words('chosen'))) >= 4, 'there are at least four ways to say everything');
$need = [];
foreach (array_keys(MCC_WHISPER_ODDS) as $t) {
    array_push($need, "temper_{$t}", "think_{$t}", "no_{$t}", "took_{$t}");
}
foreach ([...array_keys(MCC_WHISPERS), 'go', 'dream'] as $k) {
    $need[] = "plan_{$k}";
}
preg_match_all("/\['((?:train|work|crime|go|dream|gang|chair|leave|job|firm|peace|fight|court|join)_[a-z]+)', (?:\[|\\\$gang)/", $code, $m);
array_push($need, ...array_map(fn (string $k): string => "after_{$k}", $m[1]), ...array_map(fn (string $k): string => "after_peace_{$k}", ['broken', 'holds', 'worse', 'never']));
preg_match_all("/'(else_[a-z]+|did_[a-z_]+)'/", $code, $m);
array_push($need, ...$m[1]);
foreach (array_keys(MCC_WHISPER_TIMES) as $k) {
    $need[] = "part_{$k}";
}
check(array_diff($need, array_keys($w)) === [] && count($need) > 70, 'and there are words for whatever can come of an idea', array_diff($need, array_keys($w)));
check(preg_grep('/[^\x20-\x7e]|\{(?!name|other|idea|n|m|sum|gang|firm|city|boss|dream|them\b)/', array_merge(...array_values($w))) === [], 'in plain letters, with names that are known');
$long = array_filter(array_merge(...array_values($w)), fn (string $l): bool => strlen(strtr($l, ['{name}' => str_repeat('N', 22), '{other}' => str_repeat('N', 22), '{gang}' => str_repeat('G', 30), '{idea}' => str_repeat('i', 70)])) > 255);
check($long === [], 'and short enough to be written down whole', $long);

echo "\n# what can be said\n";
$a = $ids[130];
$can = $could($a);
check(array_diff(['train', 'work', 'crime', 'job'], $can) === [] && !array_intersect(['leave', 'chair', 'gang', 'firm'], $can), 'somebody without a gang or money can train, work, steal and look for a job', $can);
$cities = preg_grep('/^go:/', $can);
check(count($cities) === MCC_WHISPER_CITIES && !in_array('go:1', $cities, true) && $could($a) === $can, 'or see one of a few other cities, the same few each time', $cities);
check(count(preg_grep('/^dream:/', $can)) === 6, 'or want any of the six things they do not want yet');
check(in_array('leave', $could($ids[2]), true) && !in_array('job', $could($ids[0]), true) && !in_array('leave', $could($ids[0]), true), 'one of a gang can leave it, and its president cannot');
check(!array_intersect(['leave', 'chair'], $could($ids[26])), 'nobody is told to leave or to split a gang with a player in it');
check(!in_array('job', $could($ids[44]), true) && !in_array('job', $could($ids[40]), true) && !in_array('job', $could($ids[60]), true), 'whoever has a post, a company or a city looks for no work');
$db->num_queries = 0;
$could($a);
check($db->num_queries <= 4, 'the choices are one question, and those god_args() needs', $db->num_queries);
check(god_whisperof_options(god_args($a, 0, '', 0)) !== [] && !god_do('whisperof', $a, 1, 0, 'peace', 0)['ok'], 'about somebody: the form lists them all, and wants somebody');
check($could($a, $ids[131]) !== [] && !in_array('peace', $could($a, $ids[131]), true) && !in_array('join', $could($a, $ids[131]), true), 'no peace without a quarrel, and no gang to follow somebody into who has none', $could($a, $ids[131]));
check(in_array('join', $could($a, $ids[3]), true) && !in_array('join', $could($a, $ids[26]), true), 'they can follow somebody into a gang, but not into one with a player in it');
check(!in_array('fight', $could($ids[2], $ids[3]), true), 'and nobody is sent at one of their own');

echo "\n# to whom not\n";
foreach ([[1, 'train', 'a player'], [$ids[48], 'crime', 'somebody on a player\'s payroll, a crime'], [$a, 'chair', 'what they cannot do'], [$a, 'go:1', 'where they are'], [$a, 'nonsense', 'nonsense']] as [$who, $arg, $what]) {
    check(($no = $say($who, $arg)) && !$no['ok'] && $idea($who) === null, "not to {$what}", $no);
}
check(!$say($a, 'fight', 1)['ok'] && !$say($a, 'fight', $a)['ok'] && !$say($a, 'fight', $ids[48])['ok'], 'and not about a player, themselves, or a fight with whom a player pays');
$db->exec("UPDATE `settings` SET `conf_value` = '1' WHERE `conf_name` = 'resident_paused'");
check(!$say($a, 'train')['ok'], 'nor while the residents stand still');
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
$plan = god_powers()['whisper']['plan'](god_args($a, 0, 'train', 0));
check(count($plan) === 4 && !str_contains(implode($plan), '{'), 'what is promised is four plain sentences', $plan);
$plan = god_powers()['whisperof']['plan'](god_args($a, $ids[131], 'court', 0));
check(count($plan) === 4 && !str_contains(implode($plan), '{'), 'about somebody else too', $plan);
$no = $say($ids[48], (string)current(preg_grep('/^go:/', $could($ids[48]))));
check(!$no['ok'] && str_contains($no['why'], 'A player is counting'), 'nor to see the world while a player has them on the books', $no);
$undone(function () use ($db, $ids, $idea, $say, $beats, $errors): void {
    $c = $ids[161];
    $did = $say($c, 'work');
    // what no idea should do, and one some day will: it goes wrong halfway, every time
    $db->exec('CREATE TEMPORARY TABLE `v4_resident_hands` SELECT `userid` FROM `v4_residents` LIMIT 0');
    $db->exec("UPDATE `v4_god_ideas` SET `idea` = 'job', `tries` = ? WHERE `userid` = ?", [MCC_WHISPER_TAKEN + 1, $c]);
    $said = strlen((string)file_get_contents($errors));
    $x = god_one($c);
    $got = [god_idea_lead($x['r'], $x['u']), god_idea_lead($x['r'], $x['u'])];
    $db->exec('DROP TEMPORARY TABLE `v4_resident_hands`');
    $log = substr((string)file_get_contents($errors), $said);
    file_put_contents($errors, substr((string)file_get_contents($errors), 0, $said));
    check($did['ok'] && $got === ['', ''] && (int)$idea($c)['tries'] === MCC_WHISPER_NO && substr_count($log, 'Residents: an idea') === 1 && in_array('moot', $beats($did['id']), true), 'an idea that goes wrong is given up and noted once, and they have their turns as before', [$got, $idea($c), $log]);
});

echo "\n# yes, no and not yet\n";
$db->exec('UPDATE `v4_residents` SET `due` = ? WHERE `userid` = ?', [$start + 86400, $a]);
$did = $say($a, 'train');
check($did['ok'] && $idea($a)['idea'] === 'train' && (int)$idea($a)['tries'] === 0, 'an idea is in a head', $did);
check(($due = $one('SELECT `due` FROM `v4_residents` WHERE `userid` = ?', [$a])) >= $start + 60 && $due <= time() + 900, 'and somebody who is up has it before the quarter is out', $due - $start);
check(!$say($a, 'work')['ok'] && !$say($a, 'fight', $ids[131])['ok'], 'one idea to a head');
$money = $one('SELECT SUM(`money`) FROM `users`');
check($lead($a, 60) === '' && (int)$idea($a)['tries'] === 1 && $beats($did['id']) === ['said', 'think'], 'they think about it first', $beats($did['id']));
$fresh($a);
$was = $db->row('SELECT * FROM `userstats` WHERE `userid` = ?', [$a]);
check($lead($a, 1) === 'train' && (int)$idea($a)['tries'] === 101 && in_array('took', $beats($did['id']), true), 'then they do it', $idea($a));
$now = $db->row('SELECT * FROM `userstats` WHERE `userid` = ?', [$a]);
check($now['strength'] + $now['agility'] + $now['guard'] > $was['strength'] + $was['agility'] + $was['guard'], 'and are the stronger for it');
$db->exec('UPDATE `users` SET `energy` = 0 WHERE `userid` = ?', [$a]);
check($lead($a, 100) === '' && (int)$idea($a)['tries'] === 101, 'without the breath for it their turn is like any other, and once it is yes it stays yes');
for ($i = 0; $i < 7; $i++) {
    $fresh($a);
    $lead($a, null);
}
check((int)$idea($a)['tries'] === MCC_WHISPER_DONE && $lead($a, 1) === '', 'eight times, and it is done', $idea($a));
check($db->row('SELECT `next` FROM `v4_god_acts` WHERE `id` = ?', [$did['id']])['next'] <= time(), 'and the story is told to look');
$end = $days($did['id'], time());
$act = god_get($did['id']);
check($act['ended'] > 0 && $act['how'] === 'over' && $end - $start < 7 * 86400, 'it is over within a week of being done', [$act['how'], ($end - $start) / 86400]);
check($idea($a) === null && count(array_keys($beats($did['id']), 'after')) >= 1 && in_array('end', $beats($did['id']), true), 'with a look at them afterwards, and nothing left on their mind', $beats($did['id']));
check(strlen(firm_pack($act['st'])) < 1500, 'what is kept of it is small', strlen(firm_pack($act['st'])));

$b = $ids[131];
$db->exec("UPDATE `v4_residents` SET `temper` = 'cold' WHERE `userid` = ?", [$b]);
$did = $say($b, 'crime');
$lead($b, 100);
check((int)$idea($b)['tries'] === MCC_WHISPER_NO && $beats($did['id']) === ['said', 'no'], 'somebody says no');
$days($did['id'], time());
check(god_get($did['id'])['ended'] > 0 && $idea($b) === null && !in_array('did', $beats($did['id']), true), 'and nothing comes of it, which is told as well', $last($did['id']));
$c = $ids[132];
$did = $say($c, 'work');
$t = $days($did['id'], $start);
check(god_get($did['id'])['ended'] > 0 && $t - $start <= (MCC_WHISPER_DAYS + 1) * 86400 && $idea($c) === null, 'an idea nobody ever takes up is forgotten', ($t - $start) / 86400);
[$most, $least] = [god_idea_odds('hot', 'fight'), god_idea_odds('cold', 'fight')];
check($most[0] > 3 * $least[0] && $most[1] < $least[1], 'the hot act at once, and the cold say no', [$most, $least]);
check(god_idea_odds('kind', 'fight')[0] < god_idea_odds('kind', 'peace')[0], 'and the kind would rather make peace');

echo "\n# what a turn costs\n";
$who = god_one($ids[133]);
$db->num_queries = 0;
god_idea_lead($who['r'], $who['u']);
check($db->num_queries === 1, 'one read at a turn of somebody with nothing on their mind', $db->num_queries);
$plan = $db->row('EXPLAIN SELECT * FROM `v4_god_ideas` WHERE `userid` = ?', [$ids[133]]);
check(in_array($plan['key'] ?? 'PRIMARY', ['PRIMARY', null], true), 'by the key', $plan);

echo "\n# one after another\n";
/** Say it, have them do it at once, and then live to the end of the story. [the act, the turn's word, the beats] */
$live = function (int $id, string $arg, int $other = 0, int $turns = 1) use ($say, $lead, $fresh, $days, $beats): array {
    $did = $say($id, $arg, $other);
    if (!$did['ok']) {
        return [0, (string)$did['why'], []];
    }
    $key = '';
    for ($i = 0; $i < $turns; $i++) {
        $fresh($id);
        $key = $lead($id, 1) ?: $key;
    }
    return [$did['id'], $key, $beats($did['id'])];
};
[$act, $key] = $live($ids[134], 'work', 0, 10);
check($key === 'work' && (int)$idea($ids[134])['tries'] === MCC_WHISPER_DONE, 'ten shifts');
[$act, $key] = $live($ids[135], 'crime');
check($key === 'crime' && (int)$idea($ids[135])['tries'] === MCC_WHISPER_DONE && in_array($idea($ids[135])['idea'], ['crime', 'crime_jail', 'crime_none'], true), 'a crime, which came to something or nothing', $idea($ids[135]));
$to = array_values(preg_grep('/^go:/', $could($ids[136])))[0];
$db->exec('UPDATE `users` SET `money` = 90000 WHERE `userid` = ?', [$ids[136]]);
[$act, $key] = $live($ids[136], $to);
check($key === 'travel' && $one('SELECT `dest` FROM `v3_travel` WHERE `userid` = ?', [$ids[136]]) === (int)substr($to, 3), 'a journey, to where it was said');
$days($act, time());
check(god_get($act)['ended'] > 0, 'with an end');
$wants = (string)$db->value('SELECT `ambition` FROM `v4_residents` WHERE `userid` = ?', [$ids[137]]);
$to = array_values(preg_grep('/^dream:/', $could($ids[137])))[0];
[$act, $key] = $live($ids[137], $to);
$r = god_one($ids[137])['r'];
check($key === '' && 'dream:' . $r['ambition'] === $to && $r['ambition'] !== $wants && (int)$r['got'] === 0 && (int)$r['goal'] > 0, 'another dream, from the beginning, and the turn is still theirs');
$days($act, time());
check(!str_contains($last($act), '{') && god_get($act)['ended'] > 0, 'told to the end', $last($act));
[$act, $key] = $live($ids[138], 'job');
$hand = $db->row('SELECT * FROM `v4_resident_hands` WHERE `userid` = ?', [$ids[138]]);
check($key === 'work' && $hand !== null && in_array((int)$hand['firm'], [$F1, $F2, $F3], true) && (int)$hand['wage'] > 0, 'a job at a company of residents where they live, and never at a player\'s', $hand);

$g = $ids[139];
$db->run('INSERT INTO `v4_resident_means` (`userid`, `saved`, `worth`, `at`, `next`) VALUES (?, 800000, 800000, ?, ?) ON DUPLICATE KEY UPDATE `saved` = 800000, `worth` = 800000, `next` = VALUES(`next`)', [$g, time() + 600, MCC_HANDS_NEVER]);      // looked at in a while from now: nobody lives on it in between
check(in_array('gang', $could($g), true) && in_array('firm', $could($g), true), 'somebody with savings could have a gang or a company', $could($g));
$had = $one('SELECT `money` FROM `users` WHERE `userid` = ?', [$g]);
[$act, $key] = $live($g, 'gang');
$gang = $one('SELECT `gang` FROM `users` WHERE `userid` = ?', [$g]);
check($key === 'club' && $gang > 0 && $one('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$gang]) === $g, 'and has one, and is its president', $key);
$m = $db->row('SELECT `saved`, `next` FROM `v4_resident_means` WHERE `userid` = ?', [$g]);
$tin = $one('SELECT `saved` FROM `v4_resident_club` WHERE `userid` = ?', [$g]);
$in = $one('SELECT `gangMONEY` FROM `gangs` WHERE `gangID` = ?', [$gang]);
check((int)$m['saved'] + $tin === 800000 - MCC_GANG_PRICE && (int)$m['next'] === MCC_HANDS_NEVER && $one('SELECT `money` FROM `users` WHERE `userid` = ?', [$g]) + $in === $had, 'for the price of one, to the dollar, out of what they had put by', [$m, $tin, $in, $had]);
$days($act, time());
check(god_get($act)['ended'] > 0 && !str_contains($last($act), '{'), 'to the end', $last($act));
$g = $ids[140];
$db->run('INSERT INTO `v4_resident_means` (`userid`, `saved`, `worth`, `at`, `next`) VALUES (?, 490000, 490000, ?, ?) ON DUPLICATE KEY UPDATE `saved` = 490000, `worth` = 490000, `next` = VALUES(`next`)', [$g, time(), MCC_HANDS_NEVER]);
[$act, $key] = $live($g, 'gang');
$tin = $one('SELECT `saved` FROM `v4_resident_club` WHERE `userid` = ?', [$g]);
check($key === 'club' && $one('SELECT `gang` FROM `users` WHERE `userid` = ?', [$g]) === 0 && $tin > 0 && $tin + $one('SELECT `money` FROM `users` WHERE `userid` = ?', [$g]) === 40000, 'whoever is short of the price begins to save, out of their own pocket', [$key, $tin]);
$db->exec('UPDATE `users` SET `money` = 200000 WHERE `userid` = ?', [$g]);
$lead($g, 1);
check($one('SELECT `gang` FROM `users` WHERE `userid` = ?', [$g]) > 0, 'and has it when there is enough');

$g = $ids[141];
$db->run('INSERT INTO `v4_resident_means` (`userid`, `saved`, `worth`, `at`, `next`) VALUES (?, 900000, 900000, ?, ?) ON DUPLICATE KEY UPDATE `saved` = 900000, `worth` = 900000, `next` = VALUES(`next`)', [$g, time(), MCC_HANDS_NEVER]);
[$act, $key] = $live($g, 'firm');
check($key === '' && $one('SELECT `next` FROM `v4_resident_means` WHERE `userid` = ?', [$g]) <= time(), 'somebody with savings goes to look for a company');
$days($act, time());
check($one('SELECT `next` FROM `v4_resident_means` WHERE `userid` = ?', [$g]) === MCC_HANDS_NEVER, 'and is content with a wage again if there was none');
$did = $say($ids[142], 'dream:' . substr(array_values(preg_grep('/^dream:/', $could($ids[142])))[0], 6));
check(god_stop($did['id']) === null && $idea($ids[142]) === null && god_get($did['id'])['how'] === 'stop', 'it can be let go of, and then it is gone');

echo "\n# in a gang\n";
$x = $ids[2];
[$act, $key] = $live($x, 'leave');
check($key === 'club' && $one('SELECT `gang` FROM `users` WHERE `userid` = ?', [$x]) === 0 && $one('SELECT `members` FROM `v4_resident_gangs` WHERE `gang` = ?', [$A]) === 7, 'somebody walks out of theirs');
$days($act, time());
$db->exec('UPDATE `users` SET `daysingang` = 30 WHERE `gang` = ?', [$B]);
$db->exec('UPDATE `v4_resident_gangs` SET `chair_at` = 0, `form` = -4 WHERE `gang` = ?', [$B]);
$x = $ids[10];
check(in_array('chair', $could($x), true), 'somebody can stand up against the president', $could($x));
$db->exec('DELETE FROM `v4_firm_staff` WHERE `userid` = ?', [$ids[8]]);                        // they may have found a post of their own by now
$db->insert('v4_firm_staff', ['firm' => $mine['id'], 'userid' => $ids[8], 'post' => array_key_last(MCC_FIRMS['garage']['posts']), 'wage' => 500, 'since' => time()]);
$no = $say($x, 'chair');
check(!$no['ok'] && str_contains($no['why'], 'A player is counting'), 'nobody is told to stand up against a president who works for a player', $no);
$db->exec('DELETE FROM `v4_firm_staff` WHERE `userid` = ?', [$ids[8]]);
[$act, $key] = $live($x, 'chair');
$now = (string)($idea($x)['idea'] ?? '');
check($key === 'club' && in_array($now, ['chair_won', 'chair_lost', 'chair_short'], true), 'and it is voted on, or they have counted the heads', [$key, $now]);
check(($now === 'chair_won') === ($one('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$B]) === $x), 'and what is told is what happened', $now);
$days($act, time());
check(god_get($act)['ended'] > 0 && !str_contains($last($act), '{'), 'to the end', $last($act));
$db->exec('UPDATE `users` SET `daysingang` = 30 WHERE `gang` = ?', [$C]);
$did = $say($ids[163], 'leave');
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 1', [$C]);
check($did['ok'] && $lead($ids[163], 1) === '' && (int)$idea($ids[163])['tries'] === MCC_WHISPER_NO && $one('SELECT `gang` FROM `users` WHERE `userid` = ?', [$ids[163]]) === $C, 'a player has come in since: then nobody walks out', $idea($ids[163]));
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 1', [$F]);
[$act, $key] = $live($ids[143], 'join', $ids[3]);
check($key === 'club' && $one('SELECT `gang` FROM `users` WHERE `userid` = ?', [$ids[143]]) === $A && $one('SELECT `members` FROM `v4_resident_gangs` WHERE `gang` = ?', [$A]) === $one('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$A]), 'somebody follows another into their gang');
[$act2, $key] = $live($ids[19], 'join', $ids[4]);
check($key === 'club' && $one('SELECT `gang` FROM `users` WHERE `userid` = ?', [$ids[19]]) === $A && $one('SELECT `members` FROM `v4_resident_gangs` WHERE `gang` = ?', [$E]) === 7, 'or out of their own and into it');
$days($act, time());
$days($act2, time());
check(god_get($act)['ended'] > 0 && god_get($act2)['ended'] > 0, 'to the end');

echo "\n# about somebody\n";
[$p, $q] = [$ids[144], $ids[145]];
$db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` = ?', [$q, $p]);
$db->exec("INSERT INTO `v4_resident_ties` (`a`, `b`, `kind`, `won_a`, `won_b`, `run`, `at`) VALUES (?, ?, 'feud', 3, 1, 3, ?)", [min($p, $q), max($p, $q), time() - 86400]);
$db->exec("UPDATE `v4_residents` SET `temper` = 'kind' WHERE `userid` IN (?, ?)", [$p, $q]);
$did = $say($p, 'peace', $q);
check($did['ok'], 'two who have a feud can be asked to make peace', $did);
$seen = [];
for ($i = 0; $i < 400 && count($seen) < 2; $i++) {                       // the answer is the other's, and either may be had
    $seen[$undone(function () use ($lead, $idea, $p, $one, $q): string {
        $lead($p, 1);
        return $idea($p)['idea'] . '/' . $one('SELECT COUNT(*) FROM `v4_resident_ties` WHERE `a` = ? AND `b` = ?', [min($p, $q), max($p, $q)]) . '/' . $one('SELECT `rival` FROM `v4_residents` WHERE `userid` = ?', [$p]);
    })] = 1;
}
ksort($seen);
check(array_keys($seen) === ['peace/0/0', "peace_no/1/{$q}"], 'the other may take the hand, and then it is over, or not, and then it is not', array_keys($seen));
$lead($p, 1);
$days($did['id'], time());
check(god_get($did['id'])['ended'] > 0 && !str_contains($last($did['id']), '{'), 'to the end', $last($did['id']));
[$p, $q] = [$ids[146], $ids[147]];
$db->exec('UPDATE `userstats` SET `strength` = 900000, `agility` = 900000, `guard` = 900000 WHERE `userid` = ?', [$p]);
$db->exec('UPDATE `userstats` SET `strength` = 100, `agility` = 100, `guard` = 100 WHERE `userid` = ?', [$q]);
[$act, $key] = $live($p, 'fight', $q);
check($key === 'street' && $idea($p)['idea'] === 'fight_won' && $one('SELECT `won_a` + `won_b` FROM `v4_resident_ties` WHERE `a` = ? AND `b` = ?', [min($p, $q), max($p, $q)]) === 1, 'one fight, by the rules', $idea($p));
$days($act, time());
check(god_get($act)['ended'] > 0, 'to the end');
$far = $ids[245];
$db->exec('UPDATE `users` SET `money` = 90000 WHERE `userid` = ?', [$ids[148]]);
[$act, $key] = $live($ids[148], 'fight', $far);
check($key === 'travel' && (int)$idea($ids[148])['tries'] === MCC_WHISPER_TAKEN && $one('SELECT `dest` FROM `v3_travel` WHERE `userid` = ?', [$ids[148]]) === 3, 'whoever is somewhere else is gone to first', $key);
$db->exec("UPDATE `v4_residents` SET `state` = 2 WHERE `userid` = ?", [$far]);
$t = $days($act, time());
check(god_get($act)['ended'] > 0 && $idea($ids[148]) === null && $t - time() < 5 * 86400, 'the other has left the city: the idea goes with them', $last($act));
$db->exec("UPDATE `v4_residents` SET `state` = 1 WHERE `userid` = ?", [$far]);
[$p, $q] = [0, 0];
foreach (array_slice($ids, 117, 12) as $i) {                             // two who could: whoever that is goes by how they were made
    foreach (array_slice($ids, 149, 10) as $j) {
        if ($p === 0 && in_array('court', $could($i, $j), true)) {
            [$p, $q] = [$i, $j];
        }
    }
}
check($p > 0, 'there are two who could walk out together');
$db->exec("UPDATE `v4_residents` SET `temper` = 'kind' WHERE `userid` = ?", [$q]);
$did = $say($p, 'court', $q);
$seen = [];
for ($i = 0; $i < 400 && count($seen) < 2; $i++) {
    $seen[$undone(function () use ($lead, $idea, $p, $q, $one): string {
        $lead($p, 1);
        return $idea($p)['idea'] . '/' . (int)$idea($p)['tries'] . '/' . (int)($one('SELECT `sweet` FROM `v4_lives` WHERE `userid` = ?', [$p]) === $q && $one('SELECT `sweet` FROM `v4_lives` WHERE `userid` = ?', [$q]) === $p);
    })] = 1;
}
ksort($seen);
check(array_keys($seen) === ['court/101/1', 'court_no/250/0'], 'the other says yes, and they do, or no, and that is that', array_keys($seen));
$db->transaction(function () use ($db, $p, $q): void {
    foreach ([$p, $q] as $i) {
        life_of($i);
    }
    $db->exec('UPDATE `v4_lives` SET `sweet` = IF(`userid` = ?, ?, ?), `warmth` = 1, `met` = 0 WHERE `userid` IN (?, ?)', [$p, $q, $p, $p, $q]);
    $db->exec('UPDATE `v4_god_ideas` SET `tries` = 101 WHERE `userid` = ?', [$p]);
});
for ($i = 0; $i < 2; $i++) {
    $db->exec('UPDATE `v4_lives` SET `met` = 0 WHERE `userid` IN (?, ?)', [$p, $q]);
    $db->exec('UPDATE `users` SET `location` = 1, `money` = 40000 WHERE `userid` IN (?, ?)', [$p, $q]);
    $lead($p, 1);
}
check(in_array($idea($p)['idea'], ['court', 'court_over'], true) && (int)$idea($p)['tries'] === MCC_WHISPER_DONE, 'then there are evenings', $idea($p));
$days($did['id'], time());
check(god_get($did['id'])['ended'] > 0, 'to the end');

echo "\n# somebody who leaves\n";
$x = $ids[110];
$db->exec('DELETE FROM `v4_lives` WHERE `userid` = ?', [$x]);
$did = $say($x, 'work');
resident_depart($x);
check($idea($x) === null, 'takes their ideas with them');
$turn(time());
check(god_get($did['id'])['how'] === 'gone', 'and the story is over', god_get($did['id'])['how']);

echo "\n# what a step costs\n";
$x = $ids[111];
$did = $say($x, 'work');
check($did['ok'], 'one more', $did);
$fresh($x);
$lead($x, 1);
$db->exec('UPDATE `v4_god_acts` SET `next` = 4000000000 WHERE `ended` = 0 AND `id` <> ?', [$did['id']]);      // this one, and not whatever else the luck of the day has left going
$worst = [0, 0.0];
for ($t = time(); $t < time() + 14 * 86400 && god_get($did['id'])['ended'] === 0; $t += 3600) {
    $db->num_queries = 0;
    $at = hrtime(true);
    $m = ['god' => date('z', $t)];
    god_step($m, $t, 1000.0);
    $worst = [max($worst[0], $db->num_queries), max($worst[1], (hrtime(true) - $at) / 1e6)];
}
echo '      ' . round($worst[1], 1) . " ms at the most\n";                // to be read, not judged: it is the machine's as much as ours
check($worst[0] <= 24, "at most {$worst[0]} questions in one step, the look back at the end and all");
$same('after all that was whispered');

echo "\n# the chosen one\n";
$c = $ids[112];
check(god_chosen(true) === null && god_unchoose(1) !== null, 'nobody is chosen to begin with');
check(!god_choose(1, 1)['ok'] && !god_choose(999999, 1)['ok'], 'and no player can be');
$did = god_choose($c, 1);
$is = god_chosen();
check($did['ok'] && $is !== null && $is['userid'] === $c && $is['name'] === $did['name'] && ($is['was']['level'] ?? 0) === $one('SELECT `level` FROM `users` WHERE `userid` = ?', [$c]), 'somebody is, and how they stood is kept', $did);
check($one("SELECT COUNT(*) FROM `stafflog` WHERE `action` LIKE 'The Hand: chose %'") === 1, 'it is in the staff log');
check(!god_choose($c, 1)['ok'], 'not twice');
$db->num_queries = 0;
god_chosen();
check($db->num_queries === 0, 'asked once a request');
check($one('SELECT COUNT(*) FROM `v4_residents` AS `r` WHERE `r`.`userid` = ? AND ' . MCC_RESIDENT_GO_SQL, [$c]) === 0 && !resident_may_retire($c), 'the city cannot send them away, and they do not hang up their coat');
check($one('SELECT COUNT(*) FROM `v4_residents` AS `r` WHERE `r`.`userid` = ? AND ' . MCC_RESIDENT_FREE_SQL, [$c]) === 1, 'otherwise they are like anybody: they can be sent down, or flooded out');
$from = time();
check(!god_watch_due($from + 60) && god_watch_due($from + MCC_CHOSEN_LOOK), 'they are looked at every four hours');
$db->num_queries = 0;
god_watch_due($from);
check($db->num_queries === 1, 'which is one question');
$m = ['godwatch' => date('z', $from)];
$db->exec('UPDATE `users` SET `level` = `level` + 1, `money` = `money` + 3000000, `location` = 2 WHERE `userid` = ?', [$c]);
$db->num_queries = 0;
check(god_watch($m, $from + MCC_CHOSEN_LOOK) === 'look' && $db->num_queries <= 18, 'a look, for few questions', $db->num_queries);
check(god_watch($m, $from + MCC_CHOSEN_LOOK + 60) === '', 'and not another a minute later');
resident_news('feud', $c, 'has made peace with ' . resident_user_name($ids[113]), 1, 2, $ids[113]);
resident_news('fight', $ids[114], 'has beaten ' . resident_user_name($c), 1, 1, $c);
power_note('gang', 'taken', resident_plain(resident_user_name($c)) . ' has been handed a gang', ['weight' => 2, 'who' => $c]);
$db->num_queries = 0;
$life = god_chosen_life($is);
check($db->num_queries <= 6, 'a life is read in six questions', $db->num_queries);
$all = implode("\n", array_column($life, 'text'));
check(count(preg_grep('/ade peace with/', array_column($life, 'text'))) === 1, 'what two books have is told once', $all);
check(str_contains($all, resident_plain(resident_user_name($ids[114])) . ' beat ') && str_contains($all, 'handed a gang'), 'what others did to them, and what is on the record, is in it', $all);
check(count(array_intersect(['level', 'rich', 'city'], array_column($life, 'kind'))) === 3, 'and what no book has is seen in the looks', array_column($life, 'kind'));
check(!str_contains($all, '{') && !str_contains($all, '(resident') && array_filter($life, fn (array $l): bool => !isset(MCC_ICONS[$l['icon']]) || !str_ends_with($l['text'], '.')) === [], 'in sentences, with a picture to each');
$two = $undone(function () use ($db, $ids, $say): array {
    [$a, $b] = [$ids[163], $ids[164]];
    foreach (['has shaken hands with {b}, and the feud is over', 'has no feud with {b} any more, after a handshake', 'has been to see {b}, and came away with an envelope', 'is in hospital for 70 minutes, and would sooner not say how', 'and {b} are not speaking, and are doing it loudly'] as $i => $l) {
        resident_news('luck', $a, strtr($l, ['{b}' => resident_user_name($b)]), 1, 1, $b);
        $db->exec('UPDATE `v4_resident_news` SET `at` = ? WHERE `a` = ? AND `at` >= ?', [time() - 1000 * ($i + 1), $a, time() - 60]);
    }
    life_note($a, 'heir', 'was left The Tin Lids by Somebody', $b);
    power_note('gang', 'heir', resident_plain(resident_user_name($a)) . ' has the chair of The Tin Lids from Somebody, who had picked them for it', ['who' => $a, 'other' => $b]);
    return array_map(fn (array $l): string => str_replace(resident_plain(resident_user_name($b)), 'B', $l['text']), god_life($a, time() - 90000));
});
check(array_diff(['Shook hands with B, and the feud is over.', 'Had no feud with B any more, after a handshake.', 'Went to see B, and came away with an envelope.', 'Was in hospital for 70 minutes, and would sooner not say how.', 'Stopped speaking to B, and is doing it loudly.', 'Was left The Tin Lids by Somebody.'], $two) === [], 'what somebody has done is told as what they did', $two);
check(count(preg_grep('/Tin Lids/', $two)) === 1, 'and a chair they were left is told once, whatever book it is in', $two);
$ats = array_column($life, 'at');
rsort($ats);
check($ats === array_column($life, 'at') && count(god_chosen_life($is, 2)) === 2, 'newest first, and no more than asked for');
$series = god_chosen_series($is);
check(count($series) === 2 && $series[1][1] === $series[0][1] + 3000000 && $series[1][2] === $series[0][2] + 1 && $series[1][0] > $series[0][0], 'and there is a line to draw', $series);
$life = god_life($p, $start, 40);
check(count(preg_grep('/^god$/', array_column($life, 'kind'))) >= 2, 'whoever was never chosen has a life too, with what was said to them in it', array_column($life, 'text'));
$db->num_queries = 0;
$day = god_chosen_day($is);
check(str_contains($day, $is['name']) && !str_contains($day, '{') && $db->num_queries <= 10, 'what they are doing now, in a few sentences', $day);
$pic = god_picture($c);
foreach (['asleep' => ['starts' => ($hour + 2) % 24], 'bed' => ['hospital' => 90], 'cell' => ['jail' => 90]] as $how => $over) {
    $text = god_day($c, $over + $pic);
    check($text !== '' && !str_contains($text, '{') && ($how === 'asleep' || str_contains($text, '1 hour and 30 minutes')), "or that they are {$how}", $text);
}
$db->run('INSERT INTO `v3_travel` (`userid`, `dest`, `left_at`, `arrives`) VALUES (?, 3, ?, ?)', [$c, time(), time() + 600]);
check(str_contains(god_day($c), text_from_html(city_name(3))), 'or on a train', god_day($c));
$db->exec('DELETE FROM `v3_travel` WHERE `userid` = ?', [$c]);
check(god_day(1) === '' && god_life(1, $start) !== null, 'and nothing of a player');

echo "\n# how a watch ends\n";
$d = $ids[115];
check(god_choose($d, 1)['ok'] && god_chosen()['userid'] === $d && $db->value('SELECT `how` FROM `v4_god_chosen` WHERE `userid` = ?', [$c]) === 'other', 'choosing another ends the first');
check($one('SELECT COUNT(*) FROM `v4_residents` AS `r` WHERE `r`.`userid` = ? AND ' . MCC_RESIDENT_GO_SQL, [$c]) === 1, 'who is like anybody again');
check(god_watch($m, time() + MCC_CHOSEN_DAYS * 86400 + 60) === 'over' && god_chosen() === null, 'it is over after ninety days');
god_choose($d, 1);
check(god_unchoose(1) === null && god_chosen() === null && god_unchoose(1) !== null, 'or when somebody has seen enough');
god_choose($d, 1);
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_target'");
check(god_watch_due(time()) && god_watch($m) === 'empty' && god_chosen() === null, 'or when the city is to be empty: nobody is kept as the last');
check(!god_choose($d, 1)['ok'], 'and then nobody can be chosen');
$db->exec("UPDATE `settings` SET `conf_value` = '320' WHERE `conf_name` = 'resident_target'");
god_choose($d, 1);
$db->exec('DELETE FROM `v4_lives` WHERE `userid` = ?', [$d]);
resident_depart($d);
check(god_chosen() === null && $db->value('SELECT `how` FROM `v4_god_chosen` WHERE `userid` = ? ORDER BY `id` DESC LIMIT 1', [$d]) === 'gone' && god_day($d) === '', 'or when they leave');
$e = $ids[116];
god_choose($e, 1);
$now = god_chosen()['id'];
$db->run('INSERT INTO `v4_god_looks` (`chosen`, `at`, `pic`) VALUES ' . implode(',', array_map(fn (int $i): string => "({$now}, " . (1000 + $i) . ", '')", range(1, 700))));
$m = [];
god_watch($m);
check($one('SELECT COUNT(*) FROM `v4_god_looks` WHERE `chosen` = ?', [$now]) === MCC_CHOSEN_KEEP[0] && $one('SELECT COUNT(DISTINCT `chosen`) FROM `v4_god_looks`') <= MCC_CHOSEN_KEEP[1], 'old looks are cleared away');
check(count(god_chosen_series(god_chosen())) === MCC_CHOSEN_POINTS, 'and a long line is drawn with fewer points');
check($one('SELECT COUNT(*) FROM `v4_god_chosen` WHERE `slot` = 1') === 1, 'there is one, or none');

echo "\n# and nobody was told\n";
check($told($start) === [], 'nothing the city can read gives it away', $told($start));
$same('at the end');
check(trim((string)file_get_contents($errors)) === '', 'and nothing in the error log', substr((string)file_get_contents($errors), 0, 600));
echo "\n" . ($failed ? "{$failed} failed" : 'all good') . "\n";
exit($failed ? 1 : 0);
