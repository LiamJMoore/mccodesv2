<?php
// Run by tests/v4/trade.py: the old hands, what a job leaves behind, and a name (engine/mods/Elders.php, Wake.php), against a real game.
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$MCC_BOOT = 'public';
$_SERVER += ['REMOTE_ADDR' => '127.0.0.1', 'SCRIPT_NAME' => '/index.php', 'REQUEST_METHOD' => 'GET'];
chdir(dirname(__DIR__, 2));
require 'engine/boot.php';
$bad = 0;
$check = function (bool $ok, string $what, mixed $more = '') use (&$bad): void {
    echo $ok ? 'ok    ' : 'FAIL  ', $what, $ok ? '' : "\n      " . json_encode($more, JSON_PARTIAL_OUTPUT_ON_ERROR), "\n";
    $bad += $ok ? 0 : 1;
};
$user = fn (string $col): int => (int)$db->value("SELECT `{$col}` FROM users WHERE userid = 2");
$fresh = function (array $skill = [], array $life = []) use ($db): void {
    $db->run('UPDATE users SET level = 20, exp = 0, pace_seen = 0, pace_had = 0, brave = 100, maxbrave = 100, money = 1000000, crystals = 0, jail = 0, hospital = 0, hp = 1000, maxhp = 1000, location = 1 WHERE userid = 2');
    foreach (['v4_craft', 'v4_heat', 'v4_chases', 'v4_crime_streak', 'v4_crime_mastery', 'v4_phone_msgs'] as $t) {
        $db->exec("DELETE FROM {$t} WHERE userid = 2");
    }
    heat_forget(2);
    $row = $db->transaction(fn (): array => caper_row(2, true));
    caper_save(2, ['skill' => array_map(caper_need(...), $skill), 'life' => $life] + $row);
};
$state = fn (): array => caper_row(2);
$edit = function (callable $do) use ($state): void {
    $row = $state();
    $do($row);
    caper_save(2, $row);
};
$until = function (callable $go, int $most = 400): mixed {
    for ($i = 0; $i < $most; $i++) {
        if (($x = $go()) !== null) {
            return $x;
        }
    }
    return null;
};
$now = time();
$in = fn (int $k, array $more = []): array => $more + ['s' => 'in', 'r' => 60, 'k' => $k, 'at' => $now - 86400 * 40, 'since' => 1, 'b' => ['want' => 0, 'row' => 0, 'need' => 0, 'chair' => 0]];

// ---- the words
$fx = ['cash', 'hp', 'reg', 'cold', 'gone', 'name', 'mark', 'next', 'heat', 'deed', 'pay'];
$wrong = [];
$way = function (array $w, string $at) use (&$wrong, $fx): void {
    if (($w['stat'] !== '' && (!in_array($w['stat'], ['IQ', 'strength', 'agility', 'guard', 'labour'], true) || $w['bad'] === '')) || $w['good'] === '' || $w['label'] === '' || ($w['suits'] !== '' && !isset(MCC_WAKE_NAMES[$w['suits']]))) {
        $wrong[] = "{$at}: {$w['label']}";
    }
    foreach ([...$w['fx'], ...$w['badfx']] as [$k, $v]) {
        if (!in_array($k, $fx, true) || ($k === 'name' && !isset(MCC_WAKE_NAMES[$v])) || ($k === 'deed' && !isset(MCC_DEEDS[$v])) || ($k === 'mark' && count(explode('/', $v)) !== 3) || ($k === 'next' && !isset(wake_book()[explode('/', $v)[0]]))) {
            $wrong[] = "{$at}: {$k}:{$v}";
        }
    }
};
foreach (wake_book() as $id => $s) {
    array_map(fn (array $w) => $way($w, $id), $s['ways']);
    $last = end($s['ways']);
    if ($s['title'] === '' || $s['text'] === '' || count($s['ways']) < 2 || $last['stat'] !== '' || wake_price($last, 50) > 0 || street_figure($s['fig']) === '' || array_diff($s['trades'], array_keys(MCC_CAPER_TRADES)) || array_diff($s['on'], array_keys(MCC_WAKE_LEAVES))) {
        $wrong[] = $id;
    }
}
foreach (MCC_ELDERS as $trade => $e) {
    $w = elder_words($trade);
    foreach (['hear', 'is', 'proved', 'good', 'seen', 'jail', 'ring', 'used', 'thanks', 'amends', 'cold', 'left'] as $k) {
        if (($w[$k] ?? '') === '') {
            $wrong[] = "{$trade} {$k}";
        }
    }
    foreach (['meet', 'want', 'row', 'need', 'chair'] as $k) {
        array_map(fn (array $x) => $way($x, "{$trade} {$k}"), $w[$k]['ways']);
    }
    foreach ([...$w['turns'], $w['prove']] as $j) {
        if (!isset(MCC_ELDER_RULES[$j['rule']]) || $j['of'] < 1) {
            $wrong[] = "{$trade} job";
        }
    }
    foreach ($e['learn'] as $i => $l) {
        $words = $w['learn'][$i + 1] ?? ['teach' => ''];
        if (!isset(MCC_ELDER_WAYS[$l[0]]) || $words['teach'] === '' || ($l[0] !== 'note' && ($words['label'] === '' || $words['good'] === '')) || ($l[0] === 'door' && $words['bad'] === '')) {
            $wrong[] = "{$trade} lesson " . ($i + 1);
        }
    }
    if (count($w['notes']) < 3 || count($w['day']) < 8 || count($w['turns']) < 4 || !isset(MCC_ELDER_TEMPER[$e['sees']], MCC_ELDER_TEMPER[$e['spits']]) || !is_file("images/elders/{$trade}.svg") || person_clean($e['looks']) !== array_replace(person_clean($e['looks']), array_diff_key($e['looks'], ['wear' => 1]))) {
        $wrong[] = $trade;
    }
}
$check($wrong === [], 'every scene, lesson, look and choice in the two books can be used', $wrong);
$few = [];
foreach (array_keys(MCC_CAPER_TRADES) as $t) {
    $n = count(array_filter(wake_book(), fn (array $s): bool => $s['on'] && (!$s['trades'] || in_array($t, $s['trades'], true))));
    $few += $n < 18 ? [$t => $n] : [];
}
$check($few === [], 'each trade has at least eighteen things that can come of it', $few);

// ---- to meet one, and be taught
$fresh(['touch' => 3]);
$check(elder_stand($state(), 'touch', $now)['do'] === 'far' && isset(elder_act(2, 'touch', 'meet', 0)['why']) && isset(elder_act(2, 'nobody', 'meet', 0)['why']), 'nobody takes on a beginner');
$fresh(['touch' => 12, 'locks' => 12, 'talk' => 12]);
$r = elder_act(2, 'touch', 'meet', 0);
$check(!isset($r['why']) && $state()['life']['m']['touch']['s'] === 'prove' && $state()['life']['m']['touch']['r'] === MCC_ELDER_START + 6 && isset(elder_act(2, 'touch', 'meet', 0)['why']) && isset(elder_act(2, 'touch', 'tell')['why']), 'a meeting happens once, and sets a proving job', $r);
elder_act(2, 'locks', 'meet', 0);
$check(elder_stand($state(), 'talk', $now)['do'] === 'full' && isset(elder_act(2, 'talk', 'meet', 0)['why']), 'nobody follows three');
$ev = ['end' => 'win', 'scene' => false, 'seen' => false, 'hurt' => false, 'drop' => false, 'look' => false, 'bold' => false, 'dark' => false, 'used' => [], 'crime' => 5, 'last' => 4];
$row = $state();
$said = [elder_saw($row, 'touch', $ev, $now), elder_saw($row, 'touch', ['end' => 'fail'] + $ev, $now), elder_saw($row, 'sea', $ev, $now)];
$check(str_contains($said[0], '1 of 3') && str_contains($said[1], 'counting again') && $said[2] === '' && $row['life']['m']['touch']['job']['n'] === 0, 'three in a row means in a row, and only in that trade', $said);
foreach ([1, 2, 3] as $i) {
    elder_saw($row, 'touch', $ev, $now);
}
caper_save(2, $row);
$check(elder_stand($state(), 'touch', $now)['do'] === 'proved' && !isset(elder_act(2, 'touch', 'tell')['why']) && elder_stand($state(), 'touch', $now)['do'] === 'lesson', 'then they take you on');
$money = $user('money');
$fee = days_share(MCC_ELDER_FEE[1], 20);
$r = elder_act(2, 'touch', 'learn');
$rings = $db->all("SELECT `at` FROM v4_phone_msgs WHERE userid = 2 AND who = 'e_touch'");
$check($r['title'] === 'Something in the other hand' && $user('money') === $money - $fee && isset(elder_act(2, 'touch', 'learn')['why']) && $user('money') === $money - $fee && array_keys(elder_known($state())) === ['touch1'], 'a lesson is paid for once', $r);
$check(count($rings) === 1 && (int)$rings[0]['at'] > $now + 86400, 'and she will ring when there is something else', $rings);
$row = $state();
elder_saw($row, 'sea', ['scene' => true, 'used' => ['touch1']] + $ev, $now);
elder_saw($row, 'touch', ['scene' => true, 'used' => []] + $ev, $now);
$check($row['life']['m']['touch']['job']['n'] === 1, 'what she taught can be tried out in any trade, and only by using it', $row['life']);
$row['life']['m']['touch']['job']['n'] = 2;
caper_save(2, $row);
$check(!isset(elder_act(2, 'touch', 'learn')['why']) && $state()['life']['m']['touch']['k'] === 1 && isset(elder_stand($state(), 'touch', $now)['miss']['beat']), 'showing her ends the exercise, and the next lesson waits for what comes between');
$check(isset(elder_stand($state(), 'touch', $now)['miss']['days']) && elder_stand($state(), 'touch', $now + 3 * 86400)['do'] === 'beat', 'two days later she wants something');
$edit(function (array &$r) use ($now): void { $r['life']['m']['touch']['at'] = $now - 7 * 86400; });
$r = elder_act(2, 'touch', 'beat', 1);
$check(!isset($r['why']) && $r['gains']['money'] < 0 && $state()['life']['m']['touch']['b']['want'] === 1 && isset(elder_act(2, 'touch', 'beat', 1)['why']), 'which is chosen once, and its price paid', $r);
$fresh(['touch' => 12], ['m' => ['touch' => ['b' => [], 'at' => $now - 7 * 86400] + $in(1)]]);
$db->run('UPDATE users SET money = 0 WHERE userid = 2');
$check(isset(elder_act(2, 'touch', 'beat', 1)['why']) && !isset($state()['life']['m']['touch']['b']['want']), 'and not without the money');

// ---- regard
$row = ['skill' => [], 'life' => ['m' => ['touch' => $in(1, ['r' => 50])]]];
foreach (range(1, 9) as $i) {
    elder_saw($row, 'touch', ['scene' => true] + $ev, $now);
}
$up = $row['life']['m']['touch']['r'];
foreach (range(1, 9) as $i) {
    elder_saw($row, 'touch', ['seen' => true] + $ev, $now);
}
$check($up === 54 && $row['life']['m']['touch']['r'] === 44, 'a day moves what they think of you only so far, up or down', [$up, $row['life']['m']['touch']['r']]);
$row['life']['m']['touch'] = $in(1, ['r' => 10, 'job' => ['rule' => 'use', 'n' => 1, 'of' => 2, 'tech' => 'touch1']]);
$said = elder_saw($row, 'touch', ['seen' => true] + $ev, $now);
$check($row['life']['m']['touch']['s'] === 'cold' && str_contains($said, 'not speaking'), 'and then they are not speaking to you', $said);
$fresh(['touch' => 12], $row['life']);
$check(!isset(elder_act(2, 'touch', 'work')['why']) && isset(elder_act(2, 'touch', 'work')['why']) && !isset(elder_act(2, 'touch', 'amend')['why']) && $state()['life']['m']['touch']['job']['n'] === 1 && $state()['life']['m']['touch']['s'] === 'in', 'an envelope puts it right, and the exercise goes on where it was', $state()['life']);

// ---- to leave, and to sell
$fresh(['touch' => 50], ['m' => ['touch' => $in(4)]]);
phone_say(2, 'e_touch', 'later', $now + 5000);
$before = $state()['skill'];
$check(count(elder_known($state())) === 4 && !isset(elder_act(2, 'touch', 'leave')['why']) && elder_known($state()) === [] && $state()['skill'] === $before && elder_stand($state(), 'touch', $now)['do'] === 'left' && (int)$db->value("SELECT COUNT(*) FROM v4_phone_msgs WHERE userid = 2 AND who = 'e_touch'") === 0, 'to leave costs what she taught, and never the skill');
$edit(function (array &$r) use ($now): void { $r['life']['m']['touch']['at'] = $now - 15 * 86400; });
elder_act(2, 'touch', 'meet', 0);
$edit(function (array &$r): void { $r['life']['m']['touch']['job']['n'] = 3; });
elder_act(2, 'touch', 'tell');
$check(count(elder_known($state())) === 4, 'taken back after a fortnight, all of it is there again');
$sell = array_key_last(elder_words('touch')['need']['ways']);
$fresh(['touch' => 50], ['m' => ['touch' => ['b' => ['want' => 0, 'row' => 0]] + $in(3)]]);
$r = elder_act(2, 'touch', 'beat', $sell);
$check($r['gains']['money'] === days_share(45, 20) && $state()['life']['m']['touch']['s'] === 'gone' && elder_stand($state(), 'touch', $now + 300 * 86400)['do'] === 'gone' && ($state()['life']['name']['sold'] ?? 0) > 0, 'one who is sold is gone for a year, and it is remembered', [$r, $state()['life']]);

// ---- the week's job
$fresh(['touch' => 50], ['m' => ['touch' => $in(4)]]);
$money = $user('money');
elder_act(2, 'touch', 'turn');
$check(isset(elder_act(2, 'touch', 'paid')['why']) && elder_turn($state(), 'touch', time())['do'] === 'on', 'the week\'s job is taken on');
$edit(function (array &$r): void { $r['life']['m']['touch']['turn']['n'] = 9; });
$r = elder_act(2, 'touch', 'paid');
$check($user('money') === $money + days_share(MCC_ELDER_TURN, 20) && isset(elder_act(2, 'touch', 'paid')['why']) && isset(elder_act(2, 'touch', 'turn')['why']) && elder_turn($state(), 'touch', time() + 8 * 86400)['do'] === 'offer', 'paid once, and there is another next week', $r);

// ---- in a job
$db->exec('DELETE FROM crimes WHERE crimeID IN (921, 922)');
$db->exec('DELETE FROM crimegroups WHERE cgID = 92');
$db->exec("INSERT INTO crimegroups (cgID, cgNAME, cgORDER) VALUES (92, 'After Hours', 92)");
$db->exec("INSERT INTO crimes (crimeID, crimeNAME, crimeBRAVE, crimePERCFORM, crimeSUCCESSMUNY, crimeSUCCESSITEM, crimeGROUP, crimeITEXT, crimeSTEXT, crimeFTEXT, crimeJTEXT, crimeJAILTIME, crimeJREASON, crimeXP, crimeHOURS) VALUES
    (921, 'Big', 24, '90', 1000, 0, 92, 'a', 'b', 'c', 'd', 7, 'x', 1, ''), (922, 'Small', 1, '90', 10, 0, 92, 'a', 'b', 'c', 'd', 1, 'x', 1, '')");
$fresh(['locks' => 10]);
$check(caper_open(2, 922) !== null, 'one press is all there is to a small crime');
$fresh(['locks' => 50], ['m' => ['locks' => $in(4)]]);
$check(caper_open(2, 922) === null && $state()['job']['steps'] === 2, 'until somebody has shown you how to take your time over it');
$start = function (array $m, array $job = []) use ($fresh, $edit, $now, $in): void {
    $fresh(['locks' => 50], ['m' => $m]);
    caper_open(2, 921);
    $edit(function (array &$r) use ($job, $now): void {
        unset($r['job']['note']);
        $r['job'] = $job + $r['job'];
    });
};
$go = fn (string $key): array => caper_choose(2, $state()['seq'], $key);
$locks = ['locks' => $in(4)];
$start($locks);
$ways = elder_ways($state(), $state()['job']);
$check(array_keys($ways) === ['locks2'] && isset($go('locks1')['why']) && isset($go('touch1')['why']) && isset($go('locks4')['why']) && isset($go('home')['why']) && isset($go('take')['why']), 'a door is offered at the door, and nothing else can be asked for there', array_keys($ways));
$r = $go('locks2');
$check(!isset($r['why']) && $user('brave') === 76, 'it is a way in like the others', $r);
$start($locks, ['step' => 1, 'paid' => true]);
$r = $go('locks1');
$j = $state()['job'];
$check(isset($r['on']) && $j['step'] === 2 && $j['pot'] === 100 - MCC_ELDER_WAYS['dodge']['pot'][0] && $j['used'] === ['locks1'] && isset($go('locks1')['why']), 'a moment can be stepped past, once, at a price', [$r, $j]);
$start($locks, ['step' => 1, 'paid' => true, 'note' => [1, 'locks3', 4]]);
$ways = elder_ways($state(), $state()['job']);
$check(array_keys($ways) === ['locks3'] && $ways['locks3']['label'] === elder_words('locks')['notes'][1]['label'], 'what is noticed is there when it is noticed', $ways);
$r = $until(function () use ($start, $locks, $go): ?array {
    $start($locks, ['step' => 2, 'paid' => true, 'steps' => 3]);
    $r = $go('1');
    return ($r['title'] ?? '') === 'It is done' ? $r : null;
});
$j = $state()['job'];
$check($r !== null && isset($j['done']) && isset($go('1')['why']) && isset($go('leave')['why']) && isset($go('locks1')['why']), 'a finished job stops for one last thing', [$r, $j]);
$r = $go('locks4');
$check($r['end'] === 'win' && $r['tidy'] === true && (int)$db->value('SELECT COUNT(*) FROM v4_heat WHERE userid = 2 AND points > 0') === 0 && $state()['job'] === null && ($state()['life']['due'] ?? []) === [], 'left as it was found, it brings no heat, and nothing comes of it', $r);
$start(['wheels' => $in(4)], ['step' => 3, 'done' => 1, 'paid' => true, 'steps' => 3]);
$r = $go('wheels4');
$j = $state()['job'];
$check(isset($r['on']) && $j['steps'] === 4 && $j['base'] === 3 && !isset($j['done']) && caper_ways($j) !== [], 'or there is one thing more', [$r, $j]);
$r = $go('leave');
$check($r['end'] === 'leave', 'which can be walked away from', $r);
$slip = fn (string $trade): ?array => $until(function () use ($start, $trade, $go, $in, $db): ?array {
    $start([$trade => $in(4)], ['step' => 1, 'paid' => true, 'marks' => 20]);
    $r = $go('1');
    return isset($r['title']) && in_array($r['title'], ['They have you', 'It is coming apart'], true) ? $r : null;
});
$check($slip('touch') !== null && isset($go('1')['why']) && isset($go('leave')['why']) && $user('jail') === 0, 'when it ends badly there is a moment to do something about it');
$r = $go('touch3');
$j = $state()['job'];
$check(isset($r['on']) && $j['pot'] === 100 - MCC_ELDER_WAYS['slip']['pot'][1] && $j['step'] === 2 && !isset($j['snag']), 'and one who was taught how is still in it, with less', [$r, $j]);
$slip('muscle');
$hp = $user('hp');
$go('muscle4');
$check($hp - $user('hp') === 150, 'straight through them hurts', $hp - $user('hp'));
$slip('touch');
$end = $state()['job']['snag'];
$r = $go('take');
$check($r['end'] === $end && ($end === 'jail') === ($user('jail') > 0) && $state()['job'] === null, 'or it ends as it would have', [$end, $r]);
$at_door = $until(function () use ($start, $go, $in): ?array {
    $start(['touch' => $in(4)], ['marks' => 20]);
    $r = $go('1');
    return ($r['title'] ?? '') === 'They have you' ? $r : null;
});
$who = $db->row('SELECT u.*, s.* FROM users u JOIN userstats s USING (userid) WHERE u.userid = 2');
preg_match_all("/<button name='way' value='([^']+)'/", caper_stage(2, $who, $state(), '', 'x'), $m);
$check($at_door !== null && $state()['job']['step'] === 0 && $m[1] === ['touch3', 'take'], 'when the way in goes wrong the page has what the old hand taught for it, and no way home', $m[1]);
$was = $state()['job'];
$brave = $user('brave');
caper_open(2, 921);
$check($state()['job'] === $was && isset($go('leave')['why']), 'to plan it again is no way out of it', $state()['job']);
$r = crime_commit(2, 922);
$check($r === ['result' => 'snag'] && is_string(mastery_crimes(2, 922)) && str_contains(crime_said($r), 'gone wrong') && $user('brave') === $brave, 'nor is it left standing while other work is done', $r);
$go('take');
$check($user('jail') > 0 && $state()['job'] === null, 'it is a cell after all');
$check(elder_open(['life' => ['m' => ['touch' => $in(4), 'locks' => $in(4)]]], ['used' => ['a', 'b']], ['dodge']) === [], 'two in one job, and no more');

// ---- what is left behind
$c = caper_crime(921);
$fresh(['locks' => 10]);
$r = $until(function () use ($fresh, $c, $state): ?array {
    $row = $state();
    $later = [];
    wake_saw(2, $row, 'locks', ['end' => 'win', 'scene' => true, 'seen' => true, 'last' => 0], $c, .5, $later);
    return ($row['life']['due'] ?? []) ? $row : null;
});
$w = $r['life']['due'][0] ?? null;
$check($w !== null && $w['at'] >= $now + MCC_WAKE_AFTER[0] && in_array('seen', wake_book()[$w['sc']]['on'], true) && wake_due($r, $now) === [] && wake_due($r, $w['at']) !== [], 'being seen has consequences, and not at once', $w);
$again = 0;
for ($i = 0; $i < 200; $i++) {
    $later = [];
    wake_saw(2, $r, 'locks', ['end' => 'win', 'scene' => true, 'seen' => true, 'last' => 0], $c, .5, $later);
}
$check(count($r['life']['due']) === 1, 'and not two in a row');
$check(strlen(json_encode($r['life'])) < 6000, 'what is remembered stays small');
$put = function (string $scene, array $more = []) use ($fresh, $now): void {
    $fresh(['locks' => 10], ['due' => [$more + ['id' => 7, 'sc' => $scene, 'at' => $now - 60, 'by' => $now + 90000, 'c' => 921, 't' => 'locks', 'made' => $now - 90000, 'w' => 'Rudge', 'p' => 'the Hill']]]);
};
$put('coat');
$money = $user('money');
$r = wake_answer(2, 7, 1);
$check(!isset($r['why']) && $user('money') === $money - days_share(3, 20) && isset(wake_answer(2, 7, 1)['why']) && $state()['life']['due'] === [] && $state()['life']['name']['purse'] > 0 && count($state()['life']['log']) === 1, 'an answer is given once, and paid for', $r);
$put('coat');
$check(isset(wake_answer(2, 7, 9)['why']) && isset(wake_answer(2, 8, 1)['why']) && count($state()['life']['due']) === 1, 'and only one that is on offer');
$db->run('UPDATE users SET money = 0 WHERE userid = 2');
$check(isset(wake_answer(2, 7, 1)['why']) && count($state()['life']['due']) === 1, 'without the money it is still waiting');
$put('dog', ['by' => $now - 5]);
$check(wake_settle(2, $state()) === 1 && wake_settle(2, $state()) === 0 && wake_mark($state(), 921)[0] === -5 && wake_mark($state(), 922) === null, 'unanswered, the last way happens by itself, and marks the crime it came from', $state()['life']);
$who = caper_player(2);
$check(caper_press_chance($c, $who, $state(), 0) === caper_press_chance($c, $who, ['life' => []] + $state(), 0) - 5, 'which the chance knows about');
$put('price');
wake_answer(2, 7, 0);
$check(($state()['life']['due'][0]['sc'] ?? '') === 'price_again', 'one thing leads to another', $state()['life']);
$put('no-such-scene');
$check(wake_due($state(), $now) === [] && wake_settle(2, $state()) === 1, 'a scene taken out of the book is dropped');

// ---- the name
$row = ['skill' => [], 'life' => []];
$later = [];
$said = '';
for ($i = 0; $i < 300 && $said === ''; $i++) {
    $said = wake_known($row, ['quiet'], $later);
}
$check(str_contains($said, 'the Draught') && $i === 9 && $later === [] && wake_called($row)['grade'] === 1, 'nine clean jobs make a name', [$said, $i]);
for ($i = 0; $i < 60; $i++) {
    wake_known($row, ['quiet'], $later);
}
$check(wake_called($row)['name'] === 'the Empty Chair' && count($later) === 1, 'more make a better one, and the wire hears of it once', $later);
$way1 = ['stat' => 'IQ', 'odds' => 0, 'suits' => 'quiet'];
$check(wake_odds($way1, $who, $row)['chance'] - wake_odds(['suits' => 'bold'] + $way1, $who, $row)['chance'] === 8 && str_contains(wake_card($row), 'The Empty Chair'), 'a name helps where it suits');
$check(wake_called(['life' => []]) === null && wake_called([]) === null && str_contains(wake_card(['skill' => [], 'life' => []]), 'Nothing yet'), 'and somebody nobody knows has none');
$db->exec('UPDATE v4_craft SET life = NULL WHERE userid = 2');
$check(caper_row(2)['life'] === [] && caper_row(3)['life'] === [], 'an empty row, or none, is nothing at all');
$db->exec('DELETE FROM crimes WHERE crimeID IN (921, 922)');
$db->exec('DELETE FROM crimegroups WHERE cgID = 92');
$fresh();
exec('php tools/dev/elders_sim.php', $out, $code);
$check($code === 0, 'what they teach is worth something, and never a lot', implode("\n", array_slice($out, -14)));
exit($bad ? 1 : 0);
