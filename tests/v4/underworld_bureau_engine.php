<?php
/**
 * LMCodes: the detective bureau: who works there, what goes in a file, the raid, the envelope and the trial, and who is left alone.
 * tests/v4/underworld_bureau.py runs this against a fresh game:  php tests/v4/underworld_bureau_engine.php
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
require __DIR__ . '/underworld_base.php';
$gangs = uw_test_city([[1, 24, 900000], [1, 20, 800000], [2, 16, 700000], [2, 14, 600000], [3, 5, 5000]]);
[$a, $b, $c, $d, $small] = $gangs;
$now = time();
$GLOBALS['mcc_uw_think'] = [];
$GLOBALS['mcc_bureau_luck'] = $quiet = ['ear' => false, 'offer' => false, 'takes' => false, 'lose' => false, 'present' => false, 'juror' => false, 'forget' => false, 'found' => true, 'hire' => false, 'retire' => false, 'old hand' => false];
$db->exec('DELETE FROM `v4_pacts`');
$db->exec('DELETE FROM `v4_big_covers`');
$heard = [];
foreach (['raid', 'convicted', 'acquitted'] as $what) {
    uw_heard($what, function (array $x) use ($what, &$heard): void { $heard[] = [$what, $x]; });
}
$value = fn (string $sql, array $with = []): int => (int)$db->value($sql, $with, 0);
$public = fn (): array => array_column($db->all("SELECT `line` FROM `v4_power_log` WHERE `kind` = 'under' ORDER BY `id`"), 'line');
$last = fn (): string => (string)$db->value("SELECT `line` FROM `v4_power_log` WHERE `kind` = 'under' ORDER BY `id` DESC LIMIT 1", [], '');
$kitty = fn (int $g): int => $value('SELECT `kitty` FROM `v4_resident_gangs` WHERE `gang` = ?', [$g]);
$book = fn (string $kind): int => $value('SELECT COALESCE(SUM(`money`), 0) FROM `v4_resident_book` WHERE `kind` = ?', [$kind]);
// all there is, with what has left the game put back: it never changes
$all = fn (): int => $value('SELECT SUM(`kitty`) FROM `v4_resident_gangs`') + $value('SELECT COALESCE(SUM(`purse`), 0) FROM `v4_uw_cops`') + $value('SELECT SUM(`money`) FROM `users`') + $value('SELECT SUM(`gangMONEY`) FROM `gangs`') - $book('fines') - $book('living');
/** The live case of a gang as it is told to be: stage, pieces worth so much each, and an officer who is neither good nor bad. */
$set = function (int $g, string $stage, array $points, array $more = [], array $cop = []) use ($db, $now): array {
    uw_case($g) ?? (($no = uw_case_open($g, $now, '')) === null ?: throw new RuntimeException($no));
    $c = uw_case($g);
    uw_bureau_with($c['id'], $now, function (array &$c) use ($db, $stage, $points, $more, $now): void {
        $kinds = ['job', 'war', 'cover', 'caught', 'betrayed', 'plan'];
        $c['stage'] = $stage;
        $db->exec('UPDATE `v4_uw_cases` SET `began` = ? WHERE `id` = ?', [$now - 4 * 86400, $c['id']]);
        $c['next'] = $now;
        $c['st'] = $more + ['shops' => $now, 'why' => 'x', 'hist' => $c['st']['hist'], 'pieces' => array_map(fn (int $n, int $i): array => uw_bureau_piece($kinds[$i % 6], $n, "Thing {$i}", "The {$i} place", 500 + $i, true, $now), $points, array_keys($points))];
    });
    $db->exec('UPDATE `v4_uw_cops` SET `nerve` = ?, `skill` = ?, `bent` = ?, `purse` = ?, `st` = ? WHERE `id` = ?', [$cop['nerve'] ?? 50, $cop['skill'] ?? 60, $cop['bent'] ?? 0, $cop['purse'] ?? 0, uw_pack(['tired' => 0, 'sus' => $cop['sus'] ?? 0]), $c['cop']]);
    return uw_case($g);
};
$turn = function (int $g, int $at) use ($db): string {
    $db->exec('UPDATE `v4_uw_cases` SET `next` = ? WHERE `slot` = ?', [$at, $g]);
    return uw_bureau_turn(uw_case($g), $at);
};
$wipe = function () use ($db): void {
    $db->exec('DELETE FROM `v4_uw_cases`');
    $db->exec('UPDATE `users` SET `jail` = 0, `jail_reason` = ? WHERE `user_level` = 0', ['']);
};
$sum = $all();

echo "# the words\n";
$words = require 'engine/underworld/bureau.php';
$text = (string)file_get_contents('engine/underworld/bureau.php') . file_get_contents('engine/mods/UnderworldBureau.php');
check(preg_match('/[^\x00-\x7F]/', $text) === 0, 'plain ASCII');
$few = array_filter($words, fn (array $l, string $k): bool => in_array($k, ['opened', 'raid', 'charged', 'day', 'forgot', 'guilty', 'free', 'cold', 'shelved', 'found', 'hired', 'up', 'retired'], true) && count($l) < 3, ARRAY_FILTER_USE_BOTH);
check(!$few && !array_intersect($words['last'], resident_words()['last']), 'several ways of saying each thing, and no surname that a resident can have', array_keys($few));
$with = ['gang' => 'The Harbour Row Benevolent', 'cop' => 'Superintendent Marjorie Higginbottom', 'was' => 'Superintendent Marjorie Higginbottom', 'chief' => 'Marjorie Higginbottom', 'boss' => 'Archibald Winterbourne', 'name' => 'Operation Upstairs Moustache', 'city' => 'Port Harrowgate', 'sum' => '$1,250,000', 'a' => 'the robbery of Winterbourne and Daughters', 'A' => 'The robbery of Winterbourne and Daughters',
    'b' => 'a war with The Harbour Row Benevolent', 'c' => 'keeping the police waiting at the door', 'n' => 14, 'yes' => 5, 'no' => 2, 'hours' => 10, 'rank' => 'Superintendent', 'who' => 'Marjorie Higginbottom', 'days' => 120, 'what' => 'Winterbourne and Daughters'];
$bad = [];
foreach ($words as $k => $lines) {
    foreach (preg_match('/^(first|last|rank|adj|noun)$/', $k) ? [] : array_keys($lines) as $i) {
        $l = uw_bureau_line($k, $i, $with);
        (strlen($l) > 250 || preg_match('/[{}]/', $l)) && $bad[] = $l;
    }
}
check(!$bad, 'every line has its names in it and fits', $bad);
check(count(array_unique(array_map(fn (int $n): string => uw_bureau_line('raid', $n), range(1, count($words['raid']))))) === count($words['raid']), 'and none comes twice before all have come once');

echo "# the bureau opens\n";
check(uw_cops() === [] && uw_bureau_desk($now) === '' ? count(uw_cops()) >= 8 : count(uw_cops()) >= 8, 'there is a bureau where there are gangs to look at', count(uw_cops()));
$cops = uw_cops();
check(count($cops) === 9 && array_column($cops, 'rank')[0] === 5 && count(array_filter($cops, fn (array $x): bool => $x['rank'] === 5)) === 1 && count(array_unique(array_column($cops, 'name'))) === 9, 'nine of them, one chief, no name twice', array_column($cops, 'name'));
check($db->value('SELECT 1 FROM `users` WHERE `username` IN (' . implode(', ', array_fill(0, 9, '?')) . ') LIMIT 1', array_column($cops, 'name')) === null && !array_diff(array_column($cops, 'city'), [1, 2]), 'none is a user, and they work where the gangs are');
check(count($public()) === 1 && uw_bureau_found($now) && count(uw_cops()) === 9, 'the city hears of it once');
$ids = array_keys($cops);
[$chief, $con] = [$ids[0], end($ids)];
check(uw_cop_rank($con, 2) === null && uw_cop($con)['rank'] === 2 && uw_cop_rank($con, 2) !== null && uw_cop_rank($con, 9) !== null && uw_cop_rank(999, 2) !== null, 'somebody is promoted, and not to what they are, or to what there is not');
check(uw_cop_rank($con, 5) === null && uw_cop($chief)['rank'] === 4 && uw_cop($con)['rank'] === 5, 'there is one chief at a time');
check(uw_cop_rank($chief, 0) === null && uw_cop($chief)['state'] === 'retired' && !isset(uw_cops()[$chief]) && uw_cop_rank($chief, 3) !== null, 'one goes home, and is not at the bureau after it');
uw_cop_rank(array_key_last(uw_cops()), 0);
check(count(uw_cops()) === 7 && uw_bureau_desk($now) === 'hired' && count(uw_cops()) === 8, 'when there are too few somebody is taken on');
$open = uw_cop_shown(uw_cop($con), false);
check(!array_intersect(array_keys($open), ['bent', 'purse', 'nerve', 'skill', 'sus']) && isset(uw_cop_shown(uw_cop($con), true)['purse']), 'what is in their pockets is not for everybody', $open);

echo "# a file out of what happened\n";
$job = fn (int $g, string $state, int $took, string $name): int => $db->insert('v4_big_jobs', ['kind' => 'till', 'city' => 1, 'gang' => $g, 'gang_name' => 'x', 'target' => 77, 'name' => $name, 'leader' => 0, 'at' => $now - 9000, 'due' => $now - 60, 'state' => $state, 'took' => $took, 'ended' => $now - 60]);
$db->exec("INSERT INTO `v4_big_covers` (`firm`, `gang`, `city`, `rate`, `fear`, `since`, `next`) VALUES (901, ?, 1, 3, 40, ?, ?), (902, ?, 1, 3, 40, ?, ?)", [$a, $now, $now + 9e6, $a, $now, $now + 9e6]);
$j1 = $job($a, 'won', 5000, 'Pell and Daughter');
$j2 = $job($a, 'lost', 0, 'The Lamp Shop');
$job($a, 'off', 0, 'Nothing Much');
$job($a, 'won', 0, 'The Sandwich');
$theirs = $db->insert('gangs', ['gangNAME' => 'The Players', 'gangDESC' => '', 'gangPREF' => 'PL', 'gangPRESIDENT' => 3, 'gangVICEPRES' => 3, 'gangCAPACITY' => 5, 'gangRESPECT' => 100, 'gangAMENT' => '']);
$db->exec("INSERT INTO `v4_wars` (`id`, `a`, `b`, `started`, `state`) VALUES (801, ?, ?, ?, 'on'), (802, ?, ?, ?, 'on')", [$a, $b, $now, $c, $theirs, $now]);
power_note('gang', 'won', 'Lantern Row (residents) beat Marrow Row (residents), 9 to 4', ['gang' => $b, 'other' => $d, 'weight' => 2]);
power_note('gang', 'won', 'Lantern Row (residents) beat The Players, 9 to 4', ['gang' => $b, 'other' => $theirs, 'weight' => 2]);
$boss_d = uw_gang($d)['boss'];
power_note('gang', 'coup', 'Somebody took the chair from a player', ['gang' => $d, 'other' => 3]);
power_note('gang', 'split', 'Five walked out of Gravel Row and opened something', ['gang' => $theirs, 'other' => $c]);
$st = [];
$new = uw_bureau_read($st, $now, uw_gangs(true));
$kinds = fn (int $g): array => array_column($new[$g] ?? [], 'kind');
sort($new[$a]);
check($kinds($a) == ['caught', 'job', 'war'] || !array_diff(['caught', 'job', 'war'], $kinds($a)) && count($kinds($a)) === 3, 'robberies that were done, and a war; not what came to nothing', $new[$a] ?? null);
check(in_array($j1, array_column($new[$a], 'ref'), true) && in_array(801, array_column($new[$a], 'ref'), true), 'each with the number it came from');
check($kinds($b) === ['won', 'war'] && !str_contains(json_encode($new), 'The Players'), 'a war won; and nothing with a gang of players at the other end', $new[$b] ?? null);
check($kinds($c) === ['split'] && !isset($new[$d]), 'those who were walked out of, and no line with a player in it', $new);
check(uw_bureau_read($st, $now, uw_gangs()) === [], 'nothing is read twice');
$db->exec("DELETE FROM `v4_wars` WHERE `id` = 802");
$st = [];
check(uw_bureau_step($st, $now) === "open:{$a}", 'the bureau opens a file on whoever has been busiest', array_map(fn (array $g): array => $g['st'], uw_gangs(true)));
$k = uw_case($a);
check($k['stage'] === 'open' && count($k['st']['pieces']) === 3 && $k['evidence'] > 15 && str_starts_with($k['name'], 'Operation ') && $k['cop'] > 0 && uw_cop($k['cop'])['state'] === 'on', 'with what lay on the desk in it', $k);
check(empty(uw_gang($a)['st']['desk']) && !empty(uw_gang($b)['st']['desk']), 'and the desk is clear of it');
check(uw_case_open($a, $now, 'x') !== null && uw_case_open($small, $now, 'x') !== null && uw_case_open($theirs, $now, 'x') !== null && uw_case_open(999999, $now, 'x') !== null, 'no second file, and none on a small gang, on players, or on nobody');
check($db->exec("INSERT IGNORE INTO `v4_uw_cases` (`slot`, `gang`, `began`, `next`, `st`) VALUES (?, ?, 1, 1, '[]')", [$a, $a]) === 0, 'one live case for a gang');
check(uw_bureau_step($st, $now) === '' && uw_bureau_step($st, $now + 3600) === '' && count(uw_cases()) === 1, 'one at a time: the next has to wait a day');
check(uw_case_add($a, 'ear', 12, 'Somebody heard them count') && !uw_case_add($a, 'ear', 12, 'Somebody heard them count') && uw_case($a)['evidence'] > $k['evidence'], 'what somebody says goes in once');
check(uw_case_add($d, 'ear', 12, 'Somebody talked about them') && uw_case($d) === null && !uw_case_add($theirs, 'ear', 12, 'x') && !uw_case_add($small, 'ear', 12, 'x'), 'with no file it lies on the desk, and players are nobody\'s business');
check(uw_cases() == [$a => uw_case($a)], 'every live case, by gang');

echo "# how it grows, and goes stale\n";
$p = [uw_bureau_piece('job', 20, 'x', '', 1, true, $now), uw_bureau_piece('war', 10, 'y', '', 2, true, $now)];
check(uw_bureau_weigh($p, $now) === 29 && uw_bureau_weigh($p, $now + 6 * 86400) === 29 && uw_bureau_weigh($p, $now + 11 * 86400) === 17 && uw_bureau_weigh($p, $now + 40 * 86400) === 0, 'good for some days, and less every day after them', uw_bureau_weigh($p, $now + 11 * 86400));
$good = uw_bureau_worth([$p[0]], ['skill' => 90, 'st' => ['tired' => 0]] + uw_cop($con))[0]['points'];
check($good > uw_bureau_worth([$p[0]], ['skill' => 30, 'st' => ['tired' => 0]] + uw_cop($con))[0]['points'] && uw_cop_skill(['skill' => 90, 'st' => ['tired' => 100]]) < 60, 'a good officer makes more of it than a poor one, and less when tired');
$was = $set($a, 'build', [15, 15], ['shops' => 0]);
$turn($a, $now);
$is = uw_case($a);
check($is['evidence'] > $was['evidence'] && in_array('2 shops in ' . city_name(1), array_column($is['st']['pieces'], 'what'), true) && $is['next'] > $now, 'a look at it: legwork, and the shops that pay them', $is['st']['pieces']);
for ($i = 0; $i < 12; $i++) {
    $turn($a, $now + 3600 * $i);
    $db->exec("UPDATE `v4_uw_cases` SET `stage` = 'build' WHERE `slot` = ?", [$a]);
}
check(array_sum(array_column(uw_case($a)['st']['pieces'], 'worked')) <= 26 && uw_case($a)['evidence'] <= 62, 'legwork makes no more of a thing than half as much again', uw_case($a)['evidence']);

echo "# every stage, and guilty\n";
$wipe();
$heard = [];
$set($a, 'open', [20, 20, 20]);
$from = count($public());
check($turn($a, $now) === 'warrant' && count($public()) === $from, 'enough for a warrant, and nobody is told');
$shown = json_encode($see = uw_case_shown(uw_case($a), false));
check($see['stage'] === 'ask' && !str_contains(strtolower($shown), 'warrant') && !array_intersect(array_keys($see), ['evidence', 'pieces', 'next', 'at', 'why', 'secrets', 'bent']), 'nor by the page', $see);
check(uw_case_shown(uw_case($a), true)['at'] === 'warrant' && uw_case_shown(uw_case($a), true)['evidence'] >= 50, 'but the owner is');
[$had, $boss, $vault] = [$kitty($a), uw_gang($a)['boss'], $value('SELECT `gangMONEY` FROM `gangs` WHERE `gangID` = ?', [$a])];
$db->exec('UPDATE `gangs` SET `gangMONEY` = 50000 WHERE `gangID` = ?', [$a]);
$sum += 50000 - $vault;
check($turn($a, $now + 86400) === 'raid', 'then the door');
$in = $db->all('SELECT `userid`, `jail`, `user_level`, `gang` FROM `users` WHERE `jail` > 0');
check(count($in) >= 2 && count($in) <= 4 && !array_filter($in, fn (array $u): bool => (int)$u['user_level'] !== 0 || (int)$u['gang'] !== $a || (int)$u['userid'] === $boss || $u['jail'] < 180 || $u['jail'] > 600), 'a few of them are in cells, for hours and not days, and not the president', $in);
$took = $had - $kitty($a);
check($took >= $had / 10 && $took <= $had / 5 && $value('SELECT `gangMONEY` FROM `gangs` WHERE `gangID` = ?', [$a]) === 50000 && $all() === $sum, 'part of the kitty is fined, like any fine of the police; the vault is not touched', [$took, $all() - $sum]);
check($heard === [['raid', ['gang' => $a, 'case' => uw_case($a)['id'], 'took' => count($in)]]] && count($public()) === $from + 1, 'the others hear of it, and so does the city', $heard);
check(uw_raid($a, $now) !== null && uw_raid($b, $now) !== null, 'nobody is raided twice at once, or without a file');
check($turn($a, $now + 2 * 86400) === 'charge' && count(uw_case($a)['st']['charges']) >= 3 && uw_case($a)['st']['boss'] === $boss, 'the president is charged, out of what is in the file', uw_case($a)['st']['charges'] ?? null);
$line = $public()[$from + 1] ?? '';
check(str_contains($line, uw_case($a)['st']['charges'][0]) && str_contains($line, uw_gang($a)['boss_name']), 'in words that say who and what for', $line);
check($turn($a, $now + 3 * 86400) === 'trial' && count(uw_case($a)['st']['jury']) === 7 && !array_filter(uw_case($a)['st']['jury'], fn (array $j): bool => $value('SELECT `gang` FROM `users` WHERE `userid` = ?', [$j['id']]) === $a), 'seven residents, none of them theirs');
check(!uw_case_add($a, 'ear', 9, 'Too late for this'), 'nothing goes in once the jury sits');
uw_bureau_with(uw_case($a)['id'], $now, function (array &$x): void {
    $x['st']['days'] = 2;
});
check($turn($a, $now + 3 * 86400) === 'trial' && $turn($a, $now + 4 * 86400) === 'trial' && uw_case($a)['st']['day'] === 2 && count($public()) === $from + 4, 'two days in court, a line for each', array_slice($public(), $from));
$db->exec('UPDATE `users` SET `jail` = 0');
uw_bureau_with(uw_case($a)['id'], $now, function (array &$x): void {
    foreach ($x['st']['pieces'] as &$p) {
        [$p['points'], $p['gone']] = [30, 0];
    }
});
$heard = [];
$people = $value('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$a]);
$id = uw_case($a)['id'];
check($turn($a, $now + 5 * 86400) === 'closed' && uw_case($a) === null, 'and it is over');
$over = uw_case_row($db->row('SELECT * FROM `v4_uw_cases` WHERE `id` = ?', [$id]));
$u = $db->row('SELECT `jail`, `gang` FROM `users` WHERE `userid` = ?', [$boss]);
check($over['how'] === 'convicted' && $over['st']['votes'] === [7, 0] && $u['jail'] >= 360 && $u['jail'] <= 600 && (int)$u['gang'] === 0, 'guilty: the president is in a cell and out of the gang', [$over['how'], $u]);
$heir = $value('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$a]);
check($heir !== $boss && $value('SELECT `gang` FROM `users` WHERE `userid` = ?', [$heir]) === $a && $value('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$a]) === $people - 1, 'and somebody else has the chair');
check($heard === [['convicted', ['gang' => $a, 'case' => $id]]] && uw_cop($over['cop'])['won'] === 1 && $all() === $sum, 'the others hear of it, and no money was made', $heard);
check(!in_array($a, uw_bureau_pick(uw_gangs(true), [], $now + 5 * 86400), true), 'and the gang is left alone for a while');

echo "# not guilty\n";
$set($b, 'trial', [10], ['charges' => ['x', 'y', 'z'], 'boss' => uw_gang($b)['boss'], 'boss_name' => uw_gang($b)['boss_name'], 'jury' => array_map(fn (int $i): array => ['id' => $i, 'name' => "J{$i}", 'paid' => 0], range(1, 7)), 'day' => 2, 'days' => 2]);
[$boss, $cop, $id, $had] = [uw_gang($b)['boss'], uw_case($b)['cop'], uw_case($b)['id'], $kitty($b)];
$nerve = uw_cop($cop)['nerve'];
check($turn($b, $now) === 'closed' && $db->value('SELECT `how` FROM `v4_uw_cases` WHERE `id` = ?', [$id]) === 'acquitted' && uw_gang($b)['boss'] === $boss && $kitty($b) === $had && uw_cop($cop)['nerve'] < $nerve && uw_cop($cop)['lost'] === 1, 'they go home, it costs them nothing, and the bureau is laughed at');
check(end($heard)[0] === 'acquitted' && str_contains($last(), uw_name($b)), 'and it is told');

echo "# when it does not go like that\n";
$wipe();
$set($c, 'warrant', [10, 10]);
check($turn($c, $now) === 'build', 'a judge wants the warrant back when the file has got thin');
$set($c, 'raid', [8, 8, 8], ['raids' => [[]]]);
check($turn($c, $now) === 'build', 'a raid that found too little: back to asking questions');
$set($c, 'raid', [8, 8, 8], ['raids' => [[], []]]);
check($turn($c, $now) === 'closed' && uw_case($c) === null, 'and after two of those the file is shut');
$set($c, 'build', [8]);
check($turn($c, $now + 12 * 86400) === 'closed' && $last() !== '', 'and so is one with nothing new in it');
$set($c, 'build', [10, 10, 10]);
$db->exec('UPDATE `v4_uw_cases` SET `began` = ? WHERE `slot` = ?', [$now - 25 * 86400, $c]);
check($turn($c, $now) === 'closed', 'or one that has gone on for too long');
check(!uw_case_drop($c, 'x', $now) && uw_case_open($c, $now, 'x') === null && uw_case_drop($c, 'The owner had a hat to finish', $now) && uw_case($c) === null, 'one is put away, once');
check(!str_contains(implode(' ', $public()), 'a hat to finish') && $value("SELECT COUNT(*) FROM `v4_uw_log` WHERE `line` LIKE '%a hat to finish%' AND `open` = 0") === 1, 'and why is not for the city');
$set($d, 'build', [10]);
$x = uw_case($d)['id'];
uw_happened('gone', ['gang' => $d]);
check(uw_case($d) === null && $db->value('SELECT `how` FROM `v4_uw_cases` WHERE `id` = ?', [$x]) === 'gone', 'a gang that is gone has no file');

echo "# a verdict where the president cannot be moved\n";
$trial = fn (int $g): array => $set($g, 'trial', [30, 30, 30, 30], ['charges' => ['x', 'y', 'z'], 'boss' => uw_gang($g)['boss'], 'boss_name' => uw_gang($g)['boss_name'], 'jury' => array_map(fn (int $i): array => ['id' => $i, 'name' => "J{$i}", 'paid' => 0], range(1, 7)), 'day' => 2, 'days' => 2]);
$trial($c);
[$boss, $had, $id] = [uw_gang($c)['boss'], $kitty($c), uw_case($c)['id']];
$db->run('INSERT INTO `v4_lodgings` (`deed`, `owner`, `resident`) VALUES (990, 3, ?)', [$boss]);
check($turn($c, $now) === 'closed' && uw_gang($c)['boss'] === $boss && $value('SELECT `jail` FROM `users` WHERE `userid` = ?', [$boss]) === 0 && $had - $kitty($c) === intdiv($had * 15, 100) && $all() === $sum, 'a player\'s lodger is fined and not moved', [$had, $kitty($c)]);
$db->exec('DELETE FROM `v4_lodgings` WHERE `deed` = 990');
$db->exec('DELETE FROM `v4_uw_cases`');
$trial($c);
$old = uw_case($c)['st']['boss'];
resident_gang_seat($c, $new = $value('SELECT `userid` FROM `users` WHERE `gang` = ? AND `userid` <> ? ORDER BY `userid` LIMIT 1', [$c, $old]), $old);
check($turn($c, $now) === 'closed' && $value('SELECT `jail` FROM `users` WHERE `userid` = ?', [$old]) >= 360 && uw_gang($c)['boss'] === $new, 'one who has lost the chair since goes to a cell, and the chair stays as it is');

echo "# nobody who plays\n";
$wipe();
$clean = function () use ($db): void {
    $db->exec('UPDATE `users` SET `gang` = 0 WHERE `userid` = 3');
    foreach (['applications', 'v4_king_patrons', 'v4_pacts'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
};
$pact = ['a' => $a, 'b' => $theirs, 'a_name' => 'a', 'b_name' => 'b', 'by_a' => 1, 'state' => 'on', 'terms' => '[]', 'length' => 7];
$cols = array_column($db->all("SELECT `COLUMN_NAME` AS `c` FROM `information_schema`.`COLUMNS` WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'v4_pacts' AND `COLUMN_DEFAULT` IS NULL AND `IS_NULLABLE` = 'NO' AND `EXTRA` NOT LIKE '%auto%'"), 'c');
$pact += array_fill_keys($cols, 0);
foreach ([
    'a player in the gang' => fn () => $db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 3', [$a]),
    'one who has asked' => fn () => $db->insert('applications', ['appUSER' => 3, 'appGANG' => $a, 'appTEXT' => 'x']),
    'one behind the president' => fn () => $db->insert('v4_king_patrons', ['userid' => 3, 'climber' => uw_gang($a)['boss']]),
    'a treaty with a gang of players' => fn () => $db->insert('v4_pacts', $pact),
] as $what => $do) {
    $wipe();
    $set($a, 'warrant', [30, 30]);
    $do();
    [$had, $boss, $lines] = [$kitty($a), uw_gang($a)['boss'], count($public())];
    $GLOBALS['mcc_bureau_luck'] = ['offer' => true, 'takes' => true, 'lose' => true, 'present' => true, 'juror' => true] + $quiet;
    $ok = uw_raid($a, $now) !== null && uw_case_open($a, $now, '') !== null && $turn($a, $now) === 'warrant';
    foreach (['build', 'raid', 'trial'] as $stage) {
        $db->exec('UPDATE `v4_uw_cases` SET `stage` = ? WHERE `slot` = ?', [$stage, $a]);
        $ok = $ok && $turn($a, $now + 3600) === $stage;
    }
    // and with the question asked only under the locks, as when somebody comes in between the two
    $ok = $ok && !uw_bureau_paid($a, 1000, fn () => null);
    $GLOBALS['mcc_bureau_luck'] = $quiet;
    check($ok && $kitty($a) === $had && uw_gang($a)['boss'] === $boss && $value('SELECT COUNT(*) FROM `users` WHERE `jail` > 0') === 0 && count($public()) === $lines && $all() === $sum, "{$what}: nothing is taken, nobody is moved, and nothing is said");
    check($turn($a, $now + 3 * 86400) === 'closed' && uw_case($a) === null && $kitty($a) === $had, '   and after three days it is put away');
    $clean();
}
$wipe();
$trial($a);
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 3', [$a]);
$boss = uw_gang($a)['boss'];
uw_bureau_verdict(uw_case($a), uw_cop(uw_case($a)['cop']), '', $now);
check(uw_case($a)['stage'] === 'trial' && uw_gang($a)['boss'] === $boss && $kitty($a) === $had, 'a player who comes in on the last day: no verdict');
$clean();
$db->exec("INSERT INTO `gangwars` (`warID`, `warDECLARER`, `warDECLARED`, `warTIME`) VALUES (880, ?, ?, ?)", [$a, $theirs, $now]);
$set($a, 'warrant', [30, 30]);
check(uw_raid($a, $now) !== null && $value('SELECT COUNT(*) FROM `users` WHERE `jail` > 0') === 0, 'a war with a gang of players is not decided from a cell', uw_raid($a, $now));
for ($i = 0; $i < 5; $i++) {
    $stage = $turn($a, $now + $i * 43200);
}
check($stage === 'build', 'and a warrant that is never used runs out', $stage);
$db->exec('DELETE FROM `gangwars` WHERE `warID` = 880');
$wipe();
$set($a, 'warrant', [30, 30]);
$who = array_map('intval', array_column($db->all('SELECT `userid` FROM `users` WHERE `gang` = ? AND `userid` <> ?', [$a, uw_gang($a)['boss']]), 'userid'));
$spare = array_splice($who, 0, 2);
foreach ($who as $i => $w) {
    $db->run('INSERT INTO `v4_lodgings` (`deed`, `owner`, `resident`) VALUES (?, 3, ?)', [2000 + $i, $w]);
}
check(uw_raid($a, $now) === null && !array_diff(array_map('intval', array_column($db->all('SELECT `userid` FROM `users` WHERE `jail` > 0'), 'userid')), $spare), 'nobody a player counts on is taken in a raid');
$db->exec('DELETE FROM `v4_lodgings` WHERE `deed` >= 2000');

echo "# a sentence on top of another\n";
foreach ([[5000, 5000], [30, 0]] as [$jail, $stays]) {
    $wipe();
    $trial($a);
    $boss = uw_case($a)['st']['boss'];
    $db->exec("UPDATE `users` SET `jail` = ?, `hospital` = 90, `hospreason` = 'x' WHERE `userid` = ?", [$jail, $boss]);
    $id = uw_case($a)['id'];
    for ($i = 0; $i < 9 && uw_case($a) !== null; $i++) {
        uw_bureau_with($id, $now, function (array &$x): void {
            foreach ($x['st']['pieces'] as &$p) {
                [$p['points'], $p['gone']] = [30, 0];
            }
        });
        uw_bureau_verdict(uw_case($a), uw_cop(uw_case($a)['cop']), '', $now);
    }
    $u = $db->row('SELECT `jail`, `hospital` FROM `users` WHERE `userid` = ?', [$boss]);
    check(uw_case($a) === null && (int)$u['hospital'] === 0 && ($stays > 0 ? (int)$u['jail'] === $stays : (int)$u['jail'] >= 360), $stays > 0 ? 'the longer of two sentences is the one that is sat out, and not in two places' : 'and a short one gives way to a long one', $u);
}
$db->exec('UPDATE `users` SET `jail` = 0, `hospital` = 0 WHERE `user_level` = 0');

echo "# envelopes\n";
$wipe();
$sum = $all();
$k = $set($a, 'build', [15, 25, 12], [], ['nerve' => 80]);
[$had, $lines] = [$kitty($a), count($public())];
$GLOBALS['mcc_bureau_luck'] = ['offer' => true] + $quiet;
$turn($a, $now);
check(in_array('offer', array_column(uw_case($a)['st']['pieces'], 'kind'), true) && $kitty($a) === $had && uw_cop($k['cop'])['bent'] === 0, 'an honest one puts it in the file');
$k = $set($a, 'build', [15, 25, 12]);
$GLOBALS['mcc_bureau_luck'] = ['offer' => true, 'takes' => true, 'lose' => true] + $quiet;
$turn($a, $now);
$x = uw_cop($k['cop']);
check($x['bent'] === $a && $x['purse'] > 0 && $x['purse'] === $had - $kitty($a) && $x['purse'] <= intdiv($had, 20) && $all() === $sum, 'another takes it: out of the kitty and into the purse, to the dollar', $x);
$turn($a, $now);
$k = uw_case($a);
$gone = array_values(array_filter($k['st']['pieces'], fn (array $p): bool => !empty($p['gone'])));
check(count($gone) === 1 && $gone[0]['line'] === 'Thing 1' && uw_cop($k['cop'])['purse'] > $x['purse'] && uw_cop($k['cop'])['st']['sus'] > $x['st']['sus'] && $all() === $sum, 'and the best piece is lost, for another envelope', $k['st']['pieces']);
check(count($public()) === $lines && uw_case_shown($k, true)['bent'] === true && !str_contains(json_encode(uw_case_shown($k, false)), 'Not in the file') && $value("SELECT COUNT(*) FROM `v4_uw_log` WHERE `kind` = 'bent' AND `open` > 0") === 0, 'the city hears none of it');
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = 1000 WHERE `gang` = ?', [$a]);
$before = uw_case($a);
$turn($a, $now);
check(array_filter(uw_case($a)['st']['pieces'], fn (array $p): bool => !empty($p['gone'])) == array_filter($before['st']['pieces'], fn (array $p): bool => !empty($p['gone'])), 'with nothing in the envelope nothing is lost');
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = ? WHERE `gang` = ?', [$had, $a]);
$sum = $all();
check(uw_raid($a, $now) === null && $value('SELECT COUNT(*) FROM `users` WHERE `jail` > 0') === 0 && $kitty($a) === $had && in_array($last(), array_map(fn (int $i): string => uw_bureau_line('raid_dry', $i, uw_bureau_names(uw_case($a))), range(0, 2)), true), 'they know the day of the raid, and there is nothing to find', $public());
$bent = $k['cop'];
check(uw_bureau_desk($now) === 'inquiry' && isset(uw_cop($bent)['st']['inq']), 'the bureau looks into itself', uw_cop($bent));
$purse = uw_cop($bent)['purse'];
$fines = $book('fines');
check(uw_bureau_desk($now + 3 * 86400) === 'inquiry' && uw_cop($bent)['state'] === 'sacked' && uw_cop($bent)['purse'] === 0 && $fines - $book('fines') === $purse && $all() === $sum, 'finds one out, and the purse is fined', uw_cop($bent));
check(str_contains($line = $last(), uw_cop($bent)['name']) && str_contains($line, uw_name($a)) && uw_case($a)['cop'] !== $bent && in_array('bent', array_column(uw_case($a)['st']['pieces'], 'kind'), true), 'then the city hears of it, the file has another officer, and the envelope is in it', $line);
$honest = array_key_first(uw_cops());
uw_cop_with($honest, function (array &$x): void {
    $x['st']['sus'] = 60;
});
uw_bureau_desk($now + 4 * 86400);
uw_bureau_desk($now + 9 * 86400);
check(uw_cop($honest)['state'] === 'on' && uw_cop($honest)['st']['sus'] < 40 && !isset(uw_cop($honest)['st']['inq']), 'one who has done nothing is cleared of it');
uw_cop_with($honest, function (array &$x) use ($a): void {
    [$x['bent'], $x['purse']] = [$a, 7000];
});
$sum += 7000;
$living = $book('living');
check(uw_cop_rank($honest, 0) === null && $living - $book('living') === 7000 && $all() === $sum && !str_contains($last(), '7,000'), 'one who gets away with it retires on it, quietly');

echo "# the jury\n";
$wipe();
$ids = resident_some(7, '`u`.`gang` = 0');
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = 400000 WHERE `gang` = ?', [$b]);
$sum = $all();
$court = ['charges' => ['x', 'y', 'z'], 'boss' => uw_gang($b)['boss'], 'boss_name' => 'Somebody', 'jury' => array_map(fn (int $i): array => ['id' => $i, 'name' => "J{$i}", 'paid' => 0], $ids), 'day' => 0, 'days' => 3];
$set($b, 'trial', [20, 20, 20], $court);
$GLOBALS['mcc_bureau_luck'] = ['present' => true, 'juror' => true] + $quiet;
$money = $value('SELECT SUM(`money`) FROM `users` WHERE `userid` IN (' . implode(', ', $ids) . ')');
[$sum, $living] = [$all(), $book('living')];
$turn($b, $now);
$paid = array_values(array_filter(uw_case($b)['st']['jury'], fn (array $j): bool => $j['paid'] > 0));
check(count($paid) === 1 && $value('SELECT SUM(`money`) FROM `users` WHERE `userid` IN (' . implode(', ', $ids) . ')') === $money && 400000 - $kitty($b) === $paid[0]['paid'] && $living - $book('living') === $paid[0]['paid'] && $all() === $sum, 'a present for one of them comes out of the kitty, and is spent before anybody can count it', $paid);
check(!uw_bureau_vote(['evidence' => 100] + uw_case($b), $paid[0], 90, '') && uw_bureau_vote(['evidence' => 100] + uw_case($b), ['paid' => 0] + $paid[0], 90, '') && !uw_bureau_vote(['evidence' => 10] + uw_case($b), ['paid' => 0] + $paid[0], 90, ''), 'who sees it their way; the others go by the evidence');
check(!in_array('paid', array_keys(uw_case_shown(uw_case($b), false)), true) && !str_contains(implode(' ', array_slice($public(), -1)), $paid[0]['name'] . ' '), 'and that is not in the paper');
$GLOBALS['mcc_bureau_luck'] = ['present' => true] + $quiet;
$was = uw_case($b);
$turn($b, $now);
check(uw_case($b)['evidence'] > $was['evidence'] && in_array('jury', array_column(uw_case($b)['st']['pieces'], 'kind'), true) && $all() === $sum, 'one who will not have it tells the judge');
$GLOBALS['mcc_bureau_luck'] = ['forget' => true] + $quiet;
$was = uw_case($b)['evidence'];
$turn($b, $now);
check(uw_case($b)['evidence'] < $was && uw_case($b)['st']['day'] === 3, 'a witness forgets');

echo "# its own clocks\n";
$wipe();
$GLOBALS['mcc_bureau_luck'] = $quiet;
$db->exec("DELETE FROM `v4_uw_marks`");
check(uw_turn('bureau', $now) !== '' && uw_turn('bureau', $now) !== '' && uw_turn('bureau', $now) === '' && uw_next('bureau', $now + 1200) === ['clock', 'bureau'], 'the bureau and its desk, and then nothing until it is time');
$set($a, 'build', [10, 10]);
$db->exec('UPDATE `v4_uw_cases` SET `next` = ? WHERE `slot` = ?', [$now, $a]);
$GLOBALS['mcc_db_throw'] = true;
$db->exec("INSERT INTO `v4_wars` (`id`, `a`, `b`, `started`, `state`) VALUES (803, ?, ?, ?, 'on')", [$a, $b, $now]);
$n = count($db->queries ?? []);
uw_turn('bureau', $now + 1200);
$n = count($db->queries ?? []) - $n;
check($n <= 34 && in_array(803, array_column(uw_case($a)['st']['pieces'], 'ref'), true), "a turn is {$n} short queries, and what is new is in the file");
foreach (['betrayed' => ['gang' => $c, 'other' => $b], 'plan_won' => ['gang' => $c, 'plan' => ['id' => 4]], 'risen' => ['gang' => $c, 'city' => 2]] as $what => $about) {
    uw_happened($what, $about);
}
check(!array_diff(['betrayed', 'plan', 'risen'], array_column(uw_gang($c)['st']['desk'], 'kind')), 'what the others did lies on the desk', uw_gang($c)['st']['desk'] ?? null);
uw_case_add($a, 'ear', 9, 'A thing somebody said');
uw_happened('ear_found', ['gang' => $a, 'who' => 1, 'kind' => 'law']);
$ear = array_values(array_filter(uw_case($a)['st']['pieces'], fn (array $p): bool => $p['kind'] === 'ear'));
check(!empty($ear[0]['gone']), 'and whoever talked has stopped');

echo "# what lies about too long\n";
$wipe();
uw_gang_mark($d, 'desk', null);
uw_case_add($d, 'coup', 20, 'Something nobody put a day to');
$desk = uw_gang($d)['st']['desk'];
check($desk[0]['at'] > 0 && uw_bureau_weigh($desk, time() + 200 * 86400) === 0, 'what lies on the desk grows old there as it would in a file', $desk);
$db->insert('v4_uw_cases', ['gang' => $d, 'name' => 'Operation Before', 'cop' => 1, 'city' => 2, 'stage' => 'closed', 'began' => 1, 'next' => 0, 'ended' => $desk[0]['at'], 'how' => 'dropped', 'st' => uw_pack([])]);
check(uw_case_open($d, $now, '') === null && count(uw_case($d)['st']['pieces']) === 1, 'and what came in the second the last file was shut is for the next one', uw_case($d));
$wipe();
$set($b, 'charge', [20, 20, 20], $court);
$db->exec('UPDATE `users` SET `jail` = 500 WHERE `gang` = 0 AND `user_level` = 0');
$lines = count($public());
$turn($b, $now);
check(uw_case($b)['stage'] === 'charge' && count($public()) === $lines, 'where there are not seven to be had for a jury they are looked for again');
for ($i = 1; $i <= 8 && uw_case($b) !== null; $i++) {
    $turn($b, $now + $i * 43200);
}
check(uw_case($b) === null && count($public()) === $lines + 1, 'and after some days of it the file is put away, and the officer has a free hand', uw_case($b));
$wipe();
$set($b, 'trial', [2, 25, 24, 23, 22, 21, 20, 19, 18, 17, 16, 15, 14, 13], ['heard' => [1, 2]] + $court);
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = 400000 WHERE `gang` = ?', [$b]);
$GLOBALS['mcc_bureau_luck'] = ['present' => true] + $quiet;
$was = array_map(fn (int $i): string => uw_case($b)['st']['pieces'][$i]['line'], [1, 2]);
$turn($b, $now);
$k = uw_case($b)['st'];
check(in_array('jury', array_column($k['pieces'], 'kind'), true) && array_map(fn (int $i): string => $k['pieces'][$i]['line'], $k['heard']) === $was, 'a full file with one thing more in it: what the court has heard is still what it has heard', [$was, $k]);
$GLOBALS['mcc_bureau_luck'] = $quiet;
$wipe();
uw_cop_with($honest = array_key_last(uw_cops()), function (array &$x) use ($small): void {
    [$x['bent'], $x['purse']] = [$small, 900];
});
uw_happened('gone', ['gang' => $small]);
check(uw_cop($honest)['bent'] === 0 && uw_cop($honest)['purse'] === 900 && uw_case($small) === null, 'nobody is on the payroll of a gang that is gone; what they had from it they have', uw_cop($honest));

echo "# what the city was told\n";
$told = implode("\n", $public());
$names = array_column($db->all('SELECT `username` FROM `users` WHERE `user_level` <> 0'), 'username');
check(!array_filter($names, fn (string $n): bool => $n !== '' && str_contains($told, $n)) && !preg_match('/\b(warrant|staff|admin|owner|player|informer)s?\b/i', $told) && !preg_match('/[^\x00-\x7F{}]/', $told) && !str_contains($told, '{'), 'nobody who plays, nobody from above, and no secret', $told);
echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
