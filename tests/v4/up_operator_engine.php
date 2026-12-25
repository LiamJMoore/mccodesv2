<?php
// LMCodes: the rules of the machine that runs the grid, asked of the engine itself. Run by up_operator.py.
//   php up_operator_engine.php ROOT             the checks, with a clock of their own (March 2027)
//   php up_operator_engine.php ROOT sheet UID   what is wrong with that player's sheet today: "season day answer another"
//   php up_operator_engine.php ROOT tick        do what is due, for the test that sends several at once
//   php up_operator_engine.php ROOT hold        keep everybody else waiting for two seconds
//   php up_operator_engine.php ROOT late        do what is due from a page that is older than staff stopping it
//   php up_operator_engine.php ROOT night       seconds until the local midnight
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir($argv[1]);
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$MCC_BOOT = 'public';
ob_start();
require 'engine/boot.php';
ob_end_clean();
global $db, $set;
if (($argv[2] ?? '') === 'night') {
    echo (int)strtotime('tomorrow') - time();
    exit;
}
if (($argv[2] ?? '') === 'tick') {
    echo operator_tick() ? 'did' : 'not';
    exit;
}
if (($argv[2] ?? '') === 'hold') {                  // somebody else is at it, for two seconds
    operator_alone(fn (): int => sleep(2), 2);
    exit;
}
if (($argv[2] ?? '') === 'late') {                  // a page that was loaded before staff stopped it, and is only now doing what was due
    $db->exec("UPDATE `settings` SET `conf_value` = 'off' WHERE `conf_name` = 'engine_operator'");
    $db->exec("UPDATE `v4_operator` SET `state` = 'over'");
    $set['engine_operator_due'] = '1';
    operator_tick();
    exit;
}
if (($argv[2] ?? '') === 'sheet') {
    $c = operator_row();
    $s = operator_sheet($c['id'], (int)$argv[3], living_day());
    echo $c['id'], ' ', living_day(), ' ', $s['answer'], ' ', $s['answer'] === 'wind' ? 'sun' : 'wind';
    exit;
}
$ok = function (bool $right, string $what, mixed $more = ''): void {
    echo ($right ? 'ok    ' : 'FAIL  ') . $what . ($right || $more === '' ? '' : "\n      " . substr(json_encode($more, JSON_INVALID_UTF8_SUBSTITUTE) ?: '', 0, 600)) . "\n";
};

// ---- the words and the sheets
$ok(operator_faults() === [], 'every chapter, scene, ending and line is there, and no list of lines comes round within a week', operator_faults());
$words = '';
foreach (['story', 'scenes', 'voice'] as $b) {
    $words .= (string)file_get_contents("engine/operator/{$b}.php");
}
$ok(!preg_match('/[^\x00-\x7F]/', $words) && !preg_match('/<(?!\?php)/', $words), 'the words are plain ones, for every page to escape');
$bad = $seen = [];
for ($u = 1; $u <= 200; $u++) {
    for ($d = 20000; $d < 20010; $d++) {
        $s = operator_sheet($u % 7, $u, $d);
        $seen[$s['answer']] = ($seen[$s['answer']] ?? 0) + 1;
        if (operator_sheet_faults($s) !== ($s['answer'] === MCC_OP_SOUND ? [] : [$s['answer']]) || min(array_column($s['rows'], 'mw')) < 0 || str_contains($s['why'], '{')) {
            $bad[] = [$u, $d];
        }
    }
}
$ok($bad === [], 'two thousand sheets: what is wrong is always the one row that breaks a rule on the page, and nothing else does', $bad);
$ok(count($seen) === 8 && min($seen) > 40 && !isset($seen['wind']), 'and every kind of fault turns up, and so do sheets with none', $seen);
$ok(operator_sheet(1, 2, 20000) === operator_sheet(1, 2, 20000) && operator_sheet(1, 2, 20000) !== operator_sheet(1, 3, 20000), 'a sheet is the same however often it is opened, and not the same as a neighbour\'s');

// ---- how things are decided
$ok(operator_decide(1, ['a' => 5, 'b' => 4])['pick'] === 'b' && operator_decide(1, ['a' => 6, 'b' => 4])['pick'] === 'a' && operator_decide(1, ['a' => 0, 'b' => 9])['pick'] === 'b', 'one voice ahead is too close, and goes the careful way');
$ok(operator_decide(6, ['a' => 5, 'b' => 4, 'c' => 1])['pick'] === 'c' && operator_decide(6, ['a' => 6, 'b' => 3, 'c' => 1])['pick'] === 'a' && operator_decide(6, ['a' => 0, 'b' => 0, 'c' => 0])['pick'] === 'c', 'in the last chapter the careful way is two hands on the key');
$ok(operator_decide(5, ['a' => 59, 'b' => 41])['pick'] === 'b' && operator_decide(5, ['a' => 60, 'b' => 40])['pick'] === 'a', 'the night alone needs six voices in ten to keep their hands off');
$ends = [];
foreach (['a', 'b', 'c'] as $p) {
    array_push($ends, operator_ending($p, 90), operator_ending($p, 10));
}
$ok(count(array_unique($ends)) === 6 && array_diff($ends, array_keys(operator_book('story')['ends'])) === [], 'three last answers, and whether it was straight, make six endings', $ends);
$c = ['id' => 5, 'story' => 'steps', 'chapter' => 1, 'reach' => 45, 'candour' => 50, 'cuts' => []];
$each = array_map(fn (int $n): int => array_sum(array_column(operator_blocks_say($c, $n), 'voices')), [0, 1, 12, 13, 600]);
$ok($each === [8, 8, 8, 16, 400], 'the parts of the city have eight voices at least, and two for every three that players have', $each);
$sour = $c;
$sour['cuts'] = ['n' => array_fill_keys(array_keys(MCC_OP_BLOCKS), 3)];
$for = fn (array $c): int => count(array_filter(operator_blocks_say($c, 0), fn (array $b): bool => $b['pick'] === 'a'));
$ok($for($sour) < $for($c), 'whoever has sat in the dark thinks less of it', [$for($sour), $for($c)]);
$ok(operator_need(1, 1) === 3 && operator_need(200, 2) > 10 * operator_need(5, 2) / 2 && operator_need(0, 5) >= 3, 'the aims grow with how many are about, and never fall below three');
$ok(operator_swing(1, 1, 40) === 1 && operator_swing(40, 0, 40) === -2 && operator_swing(0, 0, 40) === -1 && operator_swing(0, 0, 70) === -2, 'what a day of sheets does to its candour is bounded, and a long reach costs some');

// ---- a whole commission, on a clock of its own
$clean = function () use ($db): void {
    foreach (['v4_operator', 'v4_operator_people', 'v4_operator_votes', 'v4_operator_lists', 'v4_operator_checks', 'v4_operator_log'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    foreach (['engine_operator', 'engine_operator_left'] as $s) {
        operator_put($s, '');
    }
    operator_put('engine_operator_due', 1);
    $db->exec("DELETE FROM `events`");
};
$clean();
$db->exec("DELETE FROM `v4_residents`");
$db->exec('UPDATE `users` SET `energy` = 100, `maxenergy` = 100, `level` = 12, `money` = 1000, `crystals` = 0, `jail` = 0, `hospital` = 0 WHERE `userid` IN (2, 3, 4)');
$ok(operator_on() === null && operator_say('jail') === '' && operator_say() === '' && operator_does() === [] && operator_bonus(2, 'job_pay') === 0 && operator_scene(['jail' => 0, 'hospital' => 0]) === '' && operator_home([]) === '', 'with empty tables it has nothing to say, does nothing and breaks nothing');
$t = (int)strtotime('2027-03-01 12:00:00');
$ok(!operator_tick(0) && operator_row() === null, 'nothing begins before it is due');
operator_tick($t);
$c = operator_row();
$ok($c !== null && $c['chapter'] === 1 && $c['need'] === 3 && $c['reach'] === 45 && $c['candour'] === 50 && $c['story'] === 'steps' && (int)$set['engine_operator_due'] > $t, 'the first commission begins, with nothing behind it', $c);
$id = $c['id'];
$read = function (int $uid, int $at, bool $right = true) use ($id): array {
    $a = operator_sheet($id, $uid, living_day($at))['answer'];
    return operator_read($uid, $id, living_day($at), $right ? $a : ($a === 'wind' ? 'sun' : 'wind'), $at);
};
$ok(operator_vote(2, $id, 1, 'a') !== null && operator_list(2, $id, 1, 'hill', 'ward') !== null && (int)$db->value('SELECT COUNT(*) FROM `v4_operator_votes`') === 0, 'nobody has a voice before they have read a sheet');
$r = $read(2, $t);
$u = $db->row('SELECT `money`, `energy` FROM `users` WHERE `userid` = 2');
$ok($r['error'] === '' && $r['ok'] && $r['money'] === days_share(MCC_OP_PAY, 12) && (int)$u['money'] === 1000 + $r['money'] && (int)$u['energy'] === 96, 'a sheet read rightly pays what it says and costs what it says', [$r, $u]);
$r = $read(3, $t, false);
$ok($r['error'] === '' && !$r['ok'] && $r['money'] === 0 && (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = 3') === 1000, 'wrongly, it pays nothing and takes nothing but the energy');
$ok($read(2, $t)['error'] !== '' && operator_read(4, $id, living_day($t) - 1, 'wind', $t)['error'] !== '' && operator_read(4, $id, living_day($t) + 1, 'wind', $t)['error'] !== '' && operator_read(4, $id, living_day($t), 'moon', $t)['error'] !== '' && operator_read(4, $id + 1, living_day($t), 'wind', $t)['error'] !== '', 'not twice, not yesterday\'s, not tomorrow\'s, not a row that is not there, not another commission\'s');
$db->exec('UPDATE `users` SET `energy` = 3 WHERE `userid` = 4');
$ok($read(4, $t)['error'] !== '' && (int)$db->value('SELECT COUNT(*) FROM `v4_operator_checks` WHERE `userid` = 4') === 0 && operator_row()['signed'] === 2, 'and not without the energy, which leaves nothing behind');
$db->exec('UPDATE `users` SET `energy` = 100 WHERE `userid` = 4');
$ok(operator_vote(2, $id, 1, 'c') !== null && operator_vote(2, $id, 2, 'a') !== null && operator_vote(2, $id, 1, 'b') === null && operator_vote(2, $id, 1, 'a') === null && $db->all('SELECT `pick` FROM `v4_operator_votes`') === [['pick' => 'a']], 'one voice each, for an answer that there is, and the last word counts');
$ok(operator_list(2, $id, 1, 'hill', 'hill') !== null && operator_list(2, $id, 1, 'moon', 'hill') !== null && operator_list(2, $id, 1, 'hill', 'ward') === null && operator_list(2, $id, 1, 'docks', 'ward') === null && operator_order(operator_row())['players'] === 1, 'and one list each');
$ok(operator_reply(2, $id, 1, 7) !== null && operator_reply(2, $id, 1, 0) === null && operator_reply(2, $id, 1, 1) !== null && strlen(operator_mine($id, 2)['card']) === 2, 'one answer on their own line, and it is remembered');
$read(4, $t);
operator_tick($t + 86400);
$c = operator_row();
$ok($c['chapter'] === 1 && $c['signed'] === 3 && $c['candour'] === 51, 'three sheets of three, but a chapter is never shorter than its days; two of them were right, and it is a little straighter for it', $c);
operator_tick($t + 86400);
$ok(operator_row()['candour'] === 51, 'the same day is only added up once');
operator_tick($t + 3 * 86400 + 90);
$c = operator_row();
$p = operator_chapter('steps', 1)[3][$c['picks'][1]['pick']];
$ok($c['chapter'] === 2 && $c['signed'] === 0 && $c['picks'][1]['voices'] === 9 && $c['picks'][1]['players'] === 1 && $c['need'] === 3, 'then the page turns: nine voices, one of them a player\'s', $c);
$ok(operator_vote(2, $id, 1, 'b') !== null, 'and nobody can answer a question that has been counted');
$ok($c['cut_at'] > $t + 3 * 86400 && date('H:i', $c['cut_at']) === MCC_OP_CUT_AT && $c['cut'] === '', 'from the second chapter there is an evening down for somebody to go dark', $c['cut_at']);

// the dark, by the list
$first = array_key_first(operator_order($c)['order']);
$cut = $c['cut_at'];
operator_tick($cut + 30);
$c = operator_row();
$dark = explode('.', $c['cut']);
$ok($dark[0] === $first && $c['cut_ends'] > $cut && $c['cut_ends'] <= $cut + MCC_OP_CUT_FOR && $c['cuts']['n'][$first] === 1 && $c['cut_at'] > $cut + 2 * 86400, 'whoever is at the top of the list goes dark, and is down for it', $c);
$last = array_key_last(operator_order($c)['order']);
$ok(in_array($last, $dark, true), 'and goes to the back for the next time', array_keys(operator_order($c)['order']));
operator_tick($cut + MCC_OP_CUT_FOR + 60);
$ok(operator_row()['cut'] === '' && operator_row()['cut_ends'] === 0, 'they come back on when it says');
$c = operator_row();
$db->exec('UPDATE `v4_operator` SET `cut_at` = ? WHERE `id` = ?', [$cut, $id]);
operator_put('engine_operator_due', 1);
operator_tick($cut + 9 * 3600);
$c = operator_row();
$ok($c['cut'] === '' && $c['cut_at'] > $cut + 9 * 3600, 'when nobody came by all evening it is not done at midnight instead', $c);

// nobody reads
$reach = $c['reach'];
operator_tick($c['chapter_ends'] + 60);
$c = operator_row();
$gave = operator_chapter('steps', 2)[3][$c['picks'][2]['pick']][2];
$ok($c['chapter'] === 3 && $c['reach'] > $reach + $gave, 'if nobody reads the sheets the story moves on without them, and it has helped itself to some more', [$reach, $c['reach'], $gave]);

// to the end
$db->exec('UPDATE `v4_operator` SET `candour` = 80 WHERE `id` = ?', [$id]);
$now = $c['chapter_ends'] + 60;
operator_tick($now);
$ok(operator_row()['chapter'] === 4, 'and on');
operator_tick(operator_row()['chapter_ends'] + 60);
$ok(operator_row()['chapter'] === 5 && (int)$db->value("SELECT COUNT(*) FROM `events` WHERE `evTEXT` LIKE '%hand on the lever%'") === 3, 'everybody who has read a sheet hears about the night alone, once');
for ($i = 10; $i < 60; $i++) {
    $db->run("INSERT INTO `v4_operator_votes` VALUES (?, 5, ?, 'b', 0)", [$id, $i]);
}
$now = operator_row()['chapter_ends'] + 60;
$reach = operator_row()['reach'];
operator_tick($now);
$c = operator_row();
$ok($c['picks'][5]['how'] === 'pulled' && count(explode('.', $c['cut'])) === 8 && $c['cut_ends'] === $now + 3600 && $c['reach'] < $reach, 'fifty hands on the lever, and the whole city goes dark for an hour', $c);
$keys = array_keys(operator_count($c)['all']);
sort($keys);
$ok($c['chapter'] === 6 && $keys === ['a', 'b', 'c'], 'the last question has three answers');
for ($i = 10; $i < 60; $i++) {
    $db->run("INSERT INTO `v4_operator_votes` VALUES (?, 6, ?, 'b', 0)", [$id, $i]);
}
$db->exec('UPDATE `v4_operator` SET `candour` = 80 WHERE `id` = ?', [$id]);
$db->exec('UPDATE `v4_operator_people` SET `days` = 6 WHERE `userid` = 2');
$ok(operator_owed(2) === null && operator_take(2, $id) === 0, 'there is nothing to take before it is over');
$now = $c['chapter_ends'] + 60;
operator_tick($now);
$c = operator_row();
$ok($c['state'] === 'rest' && $c['ending'] === 'night' && $c['closed_at'] === $now && $set['engine_operator_left'] === 'night:' . ($now + MCC_OP_LEFT * 86400), 'the city says good night, and it goes on being felt', $c);
$ok(operator_vote(2, $id, 6, 'a') !== null && $read(2, $now)['error'] !== '', 'and there is nothing more to say or to read');
$ok(operator_owed(3) === null && operator_take(3, $id) === 0 && operator_owed(2)['ending'] === 'night' && operator_take(2, $id) === MCC_OP_GOLD && operator_take(2, $id) === 0 && (int)$db->value('SELECT `crystals` FROM `users` WHERE `userid` = 2') === MCC_OP_GOLD, 'a strip and its gold for whoever read five sheets, once');
operator_tick($now + (MCC_OP_REST - 1) * 86400);
$ok(operator_row()['id'] === $id, 'then there are days of quiet');
operator_tick($now + MCC_OP_REST * 86400 + 60);
$c = operator_row();
$ok($c['id'] > $id && $c['story'] !== 'steps' && $c['before'] === 'night' && [$c['reach'], $c['candour']] === MCC_OP_BEGINS['night'] && $db->value('SELECT `state` FROM `v4_operator` WHERE `id` = ?', [$id]) === 'over', 'and the next begins, with another story, from how this one ended', $c);
$ok(str_contains(operator_since($c), substr(operator_book('story')['open']['night'], 0, 20)), 'which is what it opens with');

// ---- what every page sees, by the real clock
$now = time();
operator_put('engine_operator_left', '');
$put = fn (string $v) => operator_put('engine_operator', $v);
$put("9:steps:on:2:" . ($now + 86400) . ":80:50:ward.docks:" . ($now + 3600) . ':');
$ok(operator_dark('docks') && !operator_dark('hill') && operator_bonus(2, 'hospital_time') === -4 && operator_bonus(2, 'job_pay') === -1 && operator_mood() === 'sorry' && operator_say('jail') !== '' && str_contains(operator_scene(['jail' => 0, 'hospital' => 0]), 'The hospital and the Docks are dark</a> until'), 'two streets in the dark are felt, and said, and are nobody else\'s', [operator_does(), operator_scene(['jail' => 0, 'hospital' => 0])]);
$put("9:steps:on:2:" . ($now + 86400) . ":80:50:ward.docks:" . ($now - 1) . ':');
$ok(!operator_dark('docks'), 'and stop being the moment they end, whether or not anybody has been by');
$bad = [];
foreach (['', 'off', 'x', '1:2:3', '9:nothing:on:2:0:1:2::0:', '9:steps:on:9:0:1:2::0:', ':::::::::'] as $v) {
    $put($v);
    if (operator_on() !== null || operator_say() !== '') {
        $bad[] = $v;
    }
}
$ok($bad === [], 'a setting that makes no sense is no commission', $bad);
foreach (['night', 'gone'] as $e) {
    $put("9:steps:rest:6:0:30:50::0:{$e}");
    $ok(operator_mood() === 'gone' && operator_say() !== '' && operator_say('jail') === '', "after \"{$e}\" it does not answer");
}
$bad = [];
foreach (['night', 'gone', 'two', 'warm', 'locked', 'chair', 'even', 'cold', 'grand', 'strained', 'sorry'] as $m) {
    if (preg_match('/nan|inf/i', operator_face($m, 49.9, 0, 100, ['ward'])) || !simplexml_load_string(operator_face($m, 50.2, 100, 0, []))) {
        $bad[] = $m;
    }
}
foreach (explode(' ', 'wall street stars cable pipe steps governor lake lever storm key warm locked two chair night gone') as $p) {
    if (!simplexml_load_string(operator_picture($p))) {
        $bad[] = $p;
    }
}
$ok($bad === [], 'every face and every picture is a drawing that a browser can read', $bad);
$g = operator_grid($now);
$ok($g['hz'] > 49 && $g['hz'] < 51 && in_array($g['state'], ['easy', 'tight', 'short'], true) && $g['why'] !== '', 'it knows how the grid is', $g);
$clean();
echo "operator done\n";
