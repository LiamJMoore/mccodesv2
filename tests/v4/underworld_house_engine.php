<?php
/**
 * LMCodes: how firmly the boss sits, the heir, the coup, the split, whoever talks, and the cells.
 * tests/v4/underworld_house.py runs this against a fresh game:  php tests/v4/underworld_house_engine.php
 * Nothing in it waits for luck: what is left to chance is asked until it has happened, and the time is handed in.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
require __DIR__ . '/underworld_base.php';
[$a, $b, $c, $d, $e] = uw_test_city([[1, 20, 3000000], [1, 16, 2000000], [2, 14, 1500000], [3, 14, 1500000], [1, 10, 900000]]);
$now = $t0 = time();
$db->exec('UPDATE `users` SET `money` = 40000, `hp` = `maxhp`, `energy` = `maxenergy` WHERE `user_level` = 0');
$db->exec('DELETE FROM `v4_pacts`');
$db->exec('UPDATE `v4_residents` SET `rival` = 0');
$theirs = $db->insert('gangs', ['gangNAME' => 'The Players', 'gangDESC' => '', 'gangPREF' => 'PL', 'gangPRESIDENT' => 3, 'gangVICEPRES' => 3, 'gangCAPACITY' => 5, 'gangRESPECT' => 100, 'gangAMENT' => '']);
$treaty = fn (int $x, int $y) => $db->run("INSERT INTO `v4_pacts` (`a`, `b`, `a_name`, `b_name`, `by_a`, `terms`, `state`, `length`, `offered`, `signed`, `ends`) VALUES (?, ?, 'x', 'y', 3, '{\"war\":1}', 'on', 14, ?, ?, ?)", [$x, $y, time(), time(), time() + 9 * 86400]);
$players = fn (): string => md5(json_encode($db->all('SELECT `userid`, `money`, `crystals`, `gang`, `jail`, `hospital`, `hp`, `location`, `level` FROM `users` WHERE `user_level` <> 0 ORDER BY `userid`')) . json_encode($db->row('SELECT * FROM `gangs` WHERE `gangID` = ?', [$theirs])));
$money = fn (): int => (int)$db->value('SELECT (SELECT SUM(`money`) FROM `users` WHERE `user_level` = 0) + (SELECT SUM(`kitty`) FROM `v4_resident_gangs`) + (SELECT COALESCE(SUM(`saved`), 0) FROM `v4_resident_club`)');
$in = fn (int $gang): array => array_map('intval', array_column($db->all('SELECT `userid` FROM `users` WHERE `gang` = ? ORDER BY `userid`', [$gang]), 'userid'));
$boss = fn (int $gang): int => (int)$db->value('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$gang]);
$kitty = fn (int $gang): int => (int)$db->value('SELECT `kitty` FROM `v4_resident_gangs` WHERE `gang` = ?', [$gang]);
$grip = fn (int $gang): int => (int)$db->value('SELECT `grip` FROM `v4_uw_gangs` WHERE `gang` = ?', [$gang]);
$house = fn (int $gang): array => uw_gang($gang)['st']['house'] ?? [];
$temper = fn (int $who, string $t) => $db->exec('UPDATE `v4_residents` SET `temper` = ? WHERE `userid` = ?', [$t, $who]);
$log = fn (string $kind): array => $db->row('SELECT * FROM `v4_uw_log` WHERE `kind` = ? ORDER BY `id` DESC LIMIT 1', [$kind]) ?? [];
$jail = fn (int $who): int => (int)$db->value('SELECT `jail` FROM `users` WHERE `userid` = ?', [$who]);
$before = $players();
$heard = [];
foreach (['coup', 'split', 'ear_found'] as $k) {
    uw_heard($k, function (array $x) use (&$heard, $k): void { $heard[] = [$k] + $x; });
}

echo "# the grip\n";
foreach ([$a, $b, $c, $d, $e] as $g) {
    check(uw_house_turn(uw_gang($g), $now) === false && $house($g)['reign'] === uw_gang($g)['chair_at'], 'the first look at a gang changes nobody\'s chair', $house($g));
}
uw_gang_set($a, ['grip' => 50]);
check(uw_grip($a, 7, 'a reason') === 57 && uw_grip($a, -99, 'a flood') === 0 && uw_grip($a, 999, 'a hat') === 100, 'it goes up and down and never past either end');
check(array_column($house($a)['log'], 1) === [7, -57, 100] && $house($a)['log'][2][2] === 'a hat', 'and it is written down by how much, and why', $house($a)['log']);
check(uw_grip($theirs, 5, 'x') === 0 && uw_gang($theirs) === null, 'a players\' gang has none');
foreach (['war_won' => 1, 'war_lost' => -1, 'raid' => -1, 'convicted' => -1, 'acquitted' => 1, 'plan_won' => 1, 'plan_lost' => -1, 'fallen' => 1, 'risen' => -1] as $what => $way) {
    uw_gang_set($b, ['grip' => 50]);
    uw_happened($what, ['gang' => $b, 'other' => $c, 'took' => 2, 'plan' => [], 'case' => 1, 'city' => 1]);
    check(($grip($b) <=> 50) === $way, "{$what} is felt in the chair", $grip($b));
}
uw_gang_set($b, ['grip' => 50]);
uw_happened('war_lost', ['gang' => $b, 'other' => $c]);
check($grip($b) === 50, 'the same war is not lost twice');
uw_gang_set($c, ['grip' => 50]);
uw_happened('betrayed', ['gang' => $b, 'other' => $c]);
check($grip($c) === 42 && $grip($b) !== 50, 'a word broken is felt on both sides');
uw_happened('peace', ['gangs' => [$b, $c]]);
check($grip($c) !== 42, 'and so is a peace');
$g = ['broke' => 4, 'grip' => 60] + uw_gang($c);
$g['st']['house']['reign'] = $now - 90 * 86400;
$worst = -99;
for ($i = 0; $i < 40; $i++) {
    $worst = max($worst, uw_house_day($g)[0]);
}
check($worst <= -5, 'rent that is late and a boss everybody has seen too long wear it away', $worst);
$g = uw_gang($c);
[$few, $many] = [[], []];
for ($i = 0; $i < 40; $i++) {
    $few[] = uw_house_day(['members' => MCC_UW_HOUSE_CROWD - 1] + $g)[0];
    $many[] = uw_house_day(['members' => MCC_UW_HOUSE_CROWD + 60, 'kitty' => 0] + $g)[0];
}
check(max($many) < min($few), 'so does a house with more people in it than anybody can know', [$few, $many]);

echo "# who comes after\n";
$db->exec('UPDATE `users` SET `level` = 30 WHERE `user_level` = 0');
$old = $boss($a);
[$kin, $able] = array_values(array_diff($in($a), [$old]));
$db->exec("UPDATE `users` SET `username` = 'Ada Quarternote (resident)' WHERE `userid` = ?", [$old]);
$db->exec("UPDATE `users` SET `username` = 'Milo Quarternote (resident)' WHERE `userid` = ?", [$kin]);
$db->exec('UPDATE `users` SET `level` = 80 WHERE `userid` = ?', [$able]);
$temper($old, 'proud');
uw_gang_set($a, ['grip' => 60]);
check(uw_house_name(uw_gang($a)) === null && uw_heir($a)['id'] === $kin && uw_heir($a)['how'] === 'family', 'a proud one names the family', uw_heir($a));
check((int)$db->value('SELECT `gangVICEPRES` FROM `gangs` WHERE `gangID` = ?', [$a]) === $kin, 'who has the second chair with it');
check($house($a)['sore'][$able][0] === 'passed' && $grip($a) === 57 && $log('heir')['open'] == 1, 'whoever is most able does not forget it, and the city has heard', [$house($a), $grip($a)]);
$temper($old, 'cold');
uw_house_name(uw_gang($a));
check(uw_heir($a)['id'] === $able && uw_heir($a)['how'] === 'able', 'a patient one names the most able');
$temper($old, 'nervy');
uw_house_name(uw_gang($a));
check(uw_heir($a)['how'] === 'safe' && !in_array(uw_heir($a)['id'], [$able, $old], true), 'and a nervous one somebody who frightens nobody', uw_heir($a));
$db->exec('UPDATE `users` SET `gang` = 0 WHERE `userid` = ?', [$heir = uw_heir($a)['id']]);
check(uw_heir($a) === null, 'an heir who has gone is no heir');
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = ?', [$a, $heir]);

echo "# what a boss does about it\n";
$sum = $money();
uw_gang_set($a, ['grip' => 40]);
$had = $kitty($a);
check(uw_house_rounds(uw_gang($a)) === null && $grip($a) >= 46 && $kitty($a) < $had && $money() === $sum - ($had - $kitty($a)), 'a round comes out of the kitty and into nobody\'s pocket', [$grip($a), $had, $kitty($a)]);
$was = $grip($a);
check(uw_house_rounds(uw_gang($a)) === null && $grip($a) === $was + 3, 'the second one does less');
$had = $kitty($e);
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = 100 WHERE `gang` = ?', [$e]);
check(uw_house_rounds(uw_gang($e)) !== null && $kitty($e) === 100, 'and with nothing in the tin there is none');
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = ? WHERE `gang` = ?', [$had, $e]);
$people = $in($a);
check(uw_house_example(uw_gang($a), uw_house_people(uw_gang($a))) === null && count($in($a)) === 19, 'somebody is made an example of');
$out = array_values(array_diff($people, $in($a)))[0];
check($out !== $old && (int)$db->value('SELECT `rival` FROM `v4_residents` WHERE `userid` = ?', [$out]) === $old && uw_gang($a)['members'] === 19 && $log('door')['who'] == $out, 'who is out by the ordinary door and does not forget it', $log('door'));
$was = $grip($a);
check(uw_house_hunt(uw_gang($a), uw_house_people(uw_gang($a))) === null && $grip($a) === $was - 3 && in_array('accused', array_column($house($a)['sore'], 0), true), 'looking for a traitor where there is none makes one', $house($a)['sore']);

echo "# the chair\n";
$who = $able;
$temper($who, 'kind');
$sum = $money();
check(uw_coup($a, $old, 'x') !== null && uw_coup($a, 999999, 'x') !== null && uw_coup($theirs, 3, 'x') !== null && uw_coup($a, $in($b)[0], 'x') !== null && $boss($a) === $old, 'not to whoever has it, nobody, a stranger or in a players\' gang');
$heard = [];
check(($no = uw_coup($a, $who, 'over a spoon')) === null && $boss($a) === $who && in_array($old, $in($a), true), 'somebody has the chair in the morning, and a kind one lets the last one stay', $no);
$g = uw_gang($a);
check($g['sat'] === $who && $g['heir'] === 0 && $g['grip'] === 46 && $house($a)['sore'][$old][0] === 'lost' && $heard[0][0] === 'coup' && $heard[0]['who'] === $who, 'a new reign, and the others are told', [$g, $heard]);
check($log('coup')['open'] == 2 && !str_contains($log('coup')['line'], 'over a spoon') && str_contains($log('house')['line'], 'over a spoon') && $log('house')['open'] == 0, 'the city hears who, and only the book hears why');
check($money() === $sum, 'nobody paid anything for it');
$temper($old, 'cold');
$n = count($in($a));
check(uw_coup($a, $old, 'back again') === null && $boss($a) === $old && !in_array($who, $in($a), true) && count($in($a)) === $n - 1 && uw_gang($a)['members'] === $n - 1, 'a patient one does not let them stay');
$heir = array_values(array_diff($in($a), [$old]))[0];
uw_gang_set($a, ['heir' => $heir]);
check(uw_house_seat($a, $heir, 'down', 'tired') === null && $boss($a) === $heir && in_array($old, $in($a), true) && $grip($a) === 62 && $log('chair')['open'] == 2, 'getting up for the heir is the quiet way');
// the chair is empty one day and the game's own rules fill it
$x = array_values(array_diff($in($a), [$heir]))[0];
$told = array_values(array_diff($in($a), [$heir, $x]))[0];
uw_gang_set($a, ['heir' => $told]);
$db->exec('UPDATE `gangs` SET `gangPRESIDENT` = ? WHERE `gangID` = ?', [$x, $a]);
uw_house_turn(uw_gang($a), $now + 5);
check(uw_gang($a)['sat'] === $x && $house($a)['reign'] === $now + 5 && $house($a)['sore'][$told][0] === 'robbed', 'whoever is found in the chair begins again, and the heir who was promised it has something to say', $house($a));
// a vote, by the gang's own rules, until both kinds of answer have been given
$seen = [];
for ($i = 0; $i < 60 && count($seen) < 2; $i++) {
    $was = $boss($b);
    $them = array_values(array_diff($in($b), [$was]));
    $by = $them[$i % count($them)];
    $db->exec('UPDATE `users` SET `money` = 0 WHERE `gang` = ?', [$b]);                 // nobody can afford to walk out over it
    $db->exec('UPDATE `users` SET `level` = IF(`userid` = ?, ?, 30) WHERE `gang` = ?', [$by, $i % 2 ? 90 : 29, $b]);
    $no = uw_house_vote(uw_gang($b), $by, 'thinks they would do it better');
    if ($no === null) {
        $won = $boss($b) === $by;
        $seen[$won ? 'won' : 'lost'] = $won ? uw_gang($b)['sat'] === $by && $house($b)['sore'] === [$was => $house($b)['sore'][$was]] : $boss($b) === $was && (isset($house($b)['sore'][$by]) || !in_array($by, $in($b), true));
    }
}
check(count($seen) === 2 && !in_array(false, $seen, true), 'a vote is theirs to win or lose, and either is remembered', $seen);

// some of those who would walk out over it are counted on by players
$lost = 0;
$kept = $gone = [];
for ($i = 0; $i < 40 && $lost === 0; $i++) {
    $was = $boss($b);
    $them = array_values(array_diff($in($b), [$was]));
    usort($them, fn (int $x, int $y): int => resident_drive($y) <=> resident_drive($x));
    $by = array_shift($them);                            // with enough to them for the gang to count heads at all
    $some = array_slice($them, 0, 5);                    // these cannot stand the boss, and the rest cannot stand whoever asks
    $db->exec('UPDATE `users` SET `level` = 30, `money` = 200000 WHERE `gang` = ?', [$b]);
    $db->exec('DELETE FROM `v4_resident_sway` WHERE `userid` IN (' . implode(', ', $in($b)) . ')');
    $db->exec('UPDATE `v4_resident_gangs` SET `form` = 0, `broke` = 0 WHERE `gang` = ?', [$b]);
    $db->exec('UPDATE `v4_residents` SET `rival` = IF(`userid` IN (' . implode(', ', $some) . '), ?, ?) WHERE `userid` IN (' . implode(', ', $them) . ')', [$was, $by]);
    $db->exec('UPDATE `users` SET `level` = 45 WHERE `userid` = ?', [$by]);
    resident_club_set($by, ['saved' => MCC_GANG_PRICE]);
    $kept = array_slice($some, 0, 3);
    $db->run('INSERT INTO `v4_lodgings` (`deed`, `owner`, `resident`) VALUES (3001, 3, ?)', [$kept[0]]);
    $db->run('INSERT INTO `v4_lodgings` (`deed`, `owner`, `resident`) VALUES (3002, 3, ?)', [$kept[1]]);
    $db->run('INSERT INTO `v4_king_patrons` (`climber`, `userid`) VALUES (?, 3)', [$kept[2]]);
    if ($i === 0) {
        foreach ([$by, 3] as $w) {
            $db->run('INSERT INTO `v4_hall_candidates` (`week`, `city`, `userid`) VALUES (?, 1, ?)', [turf_week(), $w]);
        }
        $clout = fn (): array => $db->all('SELECT `userid`, `clout` FROM `v4_resident_sway` ORDER BY `userid`');
        $had = [$clout(), $in($b)];
        $no = [uw_house_vote(uw_gang($b), $by, 'x'), uw_split($b, $by, 'x')];
        check(!in_array(null, $no, true) && str_contains($no[0], 'for the Hall') && $no[0] === $no[1] && $had === [$clout(), $in($b)], 'nobody who stands against a player for the Hall gets talked about for a vote or a walk-out', $no);
        $db->exec('DELETE FROM `v4_hall_candidates`');
    }
    $no = uw_house_vote(uw_gang($b), $by, 'thinks they would do it better');
    $went = (int)$db->value('SELECT `gang` FROM `users` WHERE `userid` = ?', [$by]);
    if ($no === null && $went > 0 && $went !== $b) {
        $lost = $went;
        $gone = $in($went);
    }
    $db->exec('DELETE FROM `v4_lodgings` WHERE `deed` IN (3001, 3002)');
    $db->exec('DELETE FROM `v4_king_patrons`');
}
check($lost > 0 && count($gone) >= 2 && !array_intersect($kept, $gone) && count(array_intersect($kept, $in($b))) === 3, 'whoever walks out over a vote takes nobody along whom a player counts on or stands behind', [$no, $gone, $kept]);
$db->exec('UPDATE `v4_residents` SET `rival` = 0');
$db->exec("DELETE FROM `v4_power_log` WHERE `kind` = 'split'");

echo "# the split\n";
$db->exec('UPDATE `users` SET `money` = 40000 WHERE `gang` = ?', [$c]);
$db->exec('UPDATE `users` SET `level` = 30 WHERE `gang` = ?', [$c]);
$first = $boss($c);
$with = [];
foreach (array_diff($in($c), [$first]) as $w) {
    $g = uw_gang($c);
    $g['heir'] = 0;
    $with = uw_house_with($g, uw_house_people($g), $w);
    if (count($with) >= 2) {
        break;
    }
}
check(count($with) >= 2 && !in_array($first, $with, true) && !in_array($w, $with, true) && $with === uw_house_with($g, uw_house_people($g), $w), 'the same people would go with them whenever it is asked, and never the boss', $with);
$had = 6000000;                                          // enough that a small share of it is the price of a gang
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = 0 WHERE `gang` = ?', [$c]);
$db->exec('UPDATE `users` SET `money` = 0 WHERE `gang` = ?', [$c]);
check(uw_split($c, $w, 'x') !== null && count($in($c)) === 14 && $kitty($c) === 0, 'not without the price of a gang, and then nothing has moved', uw_split($c, $w, 'x'));
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = ? WHERE `gang` = ?', [$had, $c]);
$db->exec('UPDATE `users` SET `money` = 40000 WHERE `gang` = ?', [$c]);
check(uw_war($c, $d, 'over a gate') === null && uw_split($c, $w, 'x') !== null, 'nor in the middle of a war');
$db->exec('DELETE FROM `gangwars`');
$heard = [];
$sum = $money();
check(($no = uw_split($c, $w, 'was passed over')) === null, 'they walk out', $no);
$new = (int)$db->value('SELECT `gang` FROM `users` WHERE `userid` = ?', [$w]);
$there = $in($new);
$chairs = (int)$db->value('SELECT `gangCAPACITY` FROM `gangs` WHERE `gangID` = ?', [$new]) - MCC_GANG_START_ROOM;
check($new !== $c && $boss($new) === $w && count($there) >= 2 && count($there) + count($in($c)) === 14 && !array_diff($there, [$w, ...$with]), 'with whoever said they would, and into a gang of their own', [$there, $with]);
check($money() === $sum - MCC_GANG_PRICE - $chairs * MCC_GANG_ROOM_PRICE && $kitty($c) < $had && $kitty($c) >= 0, 'what it cost is what a gang costs, and the rest is all still there', [$sum - $money(), $chairs]);
check($heard[0][0] === 'split' && $heard[0]['other'] === $new && $log('split')['open'] == 0 && (int)$db->value("SELECT COUNT(*) FROM `v4_power_log` WHERE `kind` = 'split'") === 1, 'the city is told once', $heard);

echo "# whoever talks\n";
$db->exec('UPDATE `users` SET `level` = 30, `money` = 40000 WHERE `gang` IN (?, ?)', [$a, $d]);
$sum = $money();
$talks = array_values(array_diff($in($d), [$boss($d)]));
check(uw_ear_plant($d, 'law', 0, $now, $boss($d)) !== null && uw_ear_plant($d, 'aunt', 0, $now) !== null && uw_ear_plant($d, 'gang', $d, $now) !== null && uw_ear_plant($d, 'gang', $theirs, $now) !== null && uw_ear_plant($theirs, 'law', 0, $now, 3) !== null, 'not the boss, nor to an aunt, to themselves or to players');
$spent = fn (): int => -(int)$db->value("SELECT COALESCE(SUM(`money`), 0) FROM `v4_resident_book` WHERE `kind` = 'living'");
$had = [$kitty($b), (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = ?', [$talks[0]]), $spent()];
check(($no = uw_ear_plant($d, 'gang', $b, $now, $talks[0])) === null, 'one is bought', $no);
check($kitty($b) < $had[0] && $had[0] - $kitty($b) === $spent() - $had[2] && $money() === $sum - ($spent() - $had[2]) && (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = ?', [$talks[0]]) === $had[1], 'out of one kitty and spent by the evening, so that nobody sees it in a pocket');
$db->exec('UPDATE `users` SET `jail` = 101 WHERE `userid` = ?', [$talks[1]]);
check(uw_ear_plant($d, 'law', 0, $now, $talks[1]) === null && $jail($talks[1]) === 51, 'one has their time cut in half by a detective');
check(uw_ear_plant($d, 'law', 0, $now, $talks[0]) !== null && uw_ear_plant($d, 'law', 0, $now, $talks[2]) !== null && count(uw_ears($d)) === 2, 'nobody talks twice, and two in one gang is enough');
$ears = array_column(uw_ears($d), null, 'who');
check($ears[$talks[0]]['for'] === $b && $ears[$talks[0]]['why'] === 'money' && $ears[$talks[1]]['why'] === 'cell' && $ears[$talks[1]]['kind'] === 'law', 'to whom, and what for', $ears);
uw_house_keep($d, fn (array $h): array => ['talk' => ($h['talk'] ?? []) + array_fill(700000, 40, ['money', 1])] + $h);          // those who have moved away since
uw_ear_tell($ears[$talks[1]], $now);
check(count($house($d)['talk']) <= 8 && isset($house($d)['talk'][$talks[0]]) && array_diff(array_column(uw_ears($d), 'who'), array_keys($house($d)['talk'])) === [], 'whoever has long gone is forgotten in time, and nobody who still talks', count($house($d)['talk']));
uw_house_keep($d, fn (array $h): array => ['talk' => array_intersect_key($h['talk'], $ears)] + $h);
$quiet = (int)$db->value("SELECT COUNT(*) FROM `v4_uw_log` WHERE `kind` = 'ear' AND `open` > 0") + (int)$db->value("SELECT COUNT(*) FROM `v4_power_log` WHERE `line` LIKE '%begun to talk%'");
check($quiet === 0, 'and the city has not heard of it');
check(uw_ears_turn($now + 3600, 100) === '' && uw_ears_turn($now + 2 * 86400, 100) !== '' && array_sum(array_column($db->all('SELECT `told` FROM `v4_uw_ears`'), 'told')) + count(array_filter($heard, fn (array $h): bool => $h[0] === 'ear_found')) >= 1, 'the one who has waited longest tells something, when it is time');
// told over and over they are found: the door, a feud, and with a hot one a corner
$temper($boss($d), 'hot');
$heard = [];
$at = $now + 3 * 86400;
$risks = [];
for ($i = 0; $i < 400 && uw_ears($d); $i++) {
    $risks[] = uw_ears($d)[0]['risk'];
    uw_ears_turn($at += MCC_UW_EAR_EVERY, 100);
    $db->exec('UPDATE `v4_uw_ears` SET `until` = ?', [$at + 30 * 86400]);
}
$found = array_values(array_filter($heard, fn (array $h): bool => $h[0] === 'ear_found'));
check(count($found) >= 1 && $found[0]['gang'] === $d && in_array($found[0]['who'], $talks, true) && !in_array($found[0]['who'], $in($d), true) && max($risks) > min($risks), 'every telling makes it likelier, and in the end they are out', [$found, $risks]);
$left = (int)$db->value('SELECT COUNT(*) FROM `v4_residents` WHERE `userid` = ? AND `state` = 1', [$found[0]['who']]);
check($left === 1 && $log('door')['open'] == 1 && !str_contains($log('door')['line'], uw_name($b)), 'out, and not worse; the city hears who, and not who was listening', $log('door'));
check(($house($d)['talk'] ?? []) === [], 'and nothing is left of it');
// a corner, and an ordinary fight
$beds = 0;
for ($i = 0; $i < 40 && $beds === 0; $i++) {
    $db->exec('UPDATE `users` SET `hp` = `maxhp`, `energy` = `maxenergy`, `hospital` = 0, `jail` = 0 WHERE `gang` = ? OR `userid` = ?', [$d, $found[0]['who']]);
    $db->exec('UPDATE `users` SET `location` = 3, `level` = 30 WHERE `gang` = ? OR `userid` = ?', [$d, $found[0]['who']]);
    $db->exec('UPDATE `userstats` SET `strength` = 90000, `agility` = 90000, `guard` = 90000 WHERE `userid` IN (SELECT `userid` FROM `users` WHERE `gang` = ?)', [$d]);
    $db->exec('UPDATE `userstats` SET `strength` = 200, `agility` = 200, `guard` = 200 WHERE `userid` = ?', [$found[0]['who']]);
    $beds += uw_house_beaten($d, $found[0]['who']) ? 1 : 0;
}
check($beds === 1, 'some of them end up in a bed, by an ordinary fight');
foreach (['quit' => 0, 'left' => 0, 'gone' => 0] as $how => $x) {
    $who = array_values(array_diff($in($b), [$boss($b)]))[1];
    uw_ear_plant($b, 'law', 0, $now, $who);
    uw_ear_lose($who, $how);
    check(uw_ears($b) === [] && in_array($who, $in($b), true) && $log('ear')['open'] == 0, "over ({$how}), and nobody ever knew");
}
uw_ear_lose(999999, 'found');
uw_ear_plant($b, 'law', 0, $now, $who);
$db->exec('UPDATE `users` SET `gang` = 0 WHERE `userid` = ?', [$who]);
uw_ears_turn($now + 60, 100);
check(uw_ears() === [], 'whoever is not there any more hears nothing');
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = ?', [$b, $who]);
uw_ear_plant($b, 'law', 0, $now, $who);
uw_ears_turn($now + 40 * 86400, 100);
check(uw_ears() === [] && in_array($who, $in($b), true), 'and after a month they have had enough of it');

echo "# what the others make of it\n";
$calls = [];
// the other parts are written elsewhere: where they are not here, these stand in for them
function_exists('uw_plan') || eval('function uw_plan(int $gang): ?array { return $GLOBALS["t_plans"][$gang] ?? null; } function uw_plan_push(int $gang, int $by, string $why): bool { $GLOBALS["t_calls"][] = ["push", $gang, $by]; return true; }');
function_exists('uw_case_add') || eval('function uw_case_add(int $gang, string $kind, int $points, string $line, int $ref = 0): bool { $GLOBALS["t_calls"][] = ["case", $gang, $kind, $points, $line, $ref]; return true; }');
function_exists('uw_trust') || eval('function uw_trust(int $a, int $b, int $by, string $why = ""): void { $GLOBALS["t_calls"][] = ["trust", $a, $b, $by, $why]; }');
$whole = !function_exists('uw_plan_start');           // only the stand-ins write down what they were asked
$t_plans = [$b => ['target' => $d, 'gang' => $b], $d => ['target' => $b, 'gang' => $d]];
$t_calls = [];
$who = array_values(array_diff($in($d), [$boss($d)]))[0];
$db->exec('UPDATE `users` SET `hospital` = 0, `jail` = 0 WHERE `user_level` = 0');
check(uw_ear_plant($d, 'gang', $b, $now, $who) === null && uw_ear_tell(uw_ears($d)[0], $now) !== 'quiet', 'one tells a gang');
$whole && check(in_array('push', array_column($t_calls, 0), true) && $t_calls[0][1] === $b && $t_calls[0][2] >= 4 && in_array('trust', array_column($t_calls, 0), true), 'which gets on faster with what it wants, and hears what is meant for it', $t_calls);
$db->exec('DELETE FROM `v4_uw_ears`');
$t_calls = [];
$who = array_values(array_diff($in($d), [$boss($d)]))[1];
check(uw_ear_plant($d, 'law', 0, $now, $who) === null && uw_ear_tell(uw_ears($d)[0], $now) !== 'quiet', 'one tells a detective');
$name = resident_plain(resident_user_name($who));
$whole && check($t_calls[0][0] === 'case' && $t_calls[0][2] === 'ear' && $t_calls[0][3] >= 4 && !str_contains($t_calls[0][4], $name) && $t_calls[0][5] === 0, 'and it goes in a file with no name on it', $t_calls);
$db->exec('DELETE FROM `v4_uw_ears`');

echo "# where a player is\n";
$who = array_values(array_diff($in($d), [$boss($d)]))[2];
$ear = array_values(array_diff($in($d), [$boss($d), $who]))[0];
$ways = [
    'in the gang' => [['UPDATE `users` SET `gang` = ? WHERE `userid` = 3', [$d]], ['UPDATE `users` SET `gang` = 0 WHERE `userid` = 3', []]],
    'at the door' => [["INSERT INTO `applications` (`appUSER`, `appGANG`, `appTEXT`) VALUES (3, ?, 'x')", [$d]], ['DELETE FROM `applications` WHERE `appUSER` = 3', []]],
    'behind the president' => [['INSERT INTO `v4_king_patrons` (`userid`, `climber`, `since`, `seat`) VALUES (3, ?, ?, \'\')', [$boss($d), $now]], ['DELETE FROM `v4_king_patrons`', []]],
];
foreach ($ways as $where => [$put, $back]) {
    uw_ear_plant($d, 'law', 0, $now, $ear);
    uw_gang_set($d, ['grip' => 10, 'heir' => $who]);
    uw_house_keep($d, ['reign' => $now - 60 * 86400, 'day' => $now + 86400 * 90, 'blow' => 0, 'thrown' => 0, 'rounds' => 0, 'hunt' => 0]);
    $db->run(...$put);
    $was = [$boss($d), $in($d), $kitty($d), count(uw_ears($d))];
    $g = uw_gang($d);
    $no = [uw_coup($d, $who, 'x'), uw_split($d, $who, 'x'), uw_house_vote($g, $who, 'x'), uw_house_seat($d, $who, 'down', 'x'), uw_house_out($d, $who), uw_house_rounds($g), uw_house_hunt($g, uw_house_people($g)), uw_house_example($g, uw_house_people($g)), uw_ear_plant($d, 'law', 0, $now), uw_ear_plant($b, 'gang', $d, $now), uw_ear_plant($d, 'gang', $b, $now)];
    for ($i = 0; $i < 150; $i++) {                       // as desperate as a boss can be, and still nothing moves
        uw_house_turn($g, $now + 60);
    }
    uw_ear_tell(uw_ears($d)[0], $now);
    check(!in_array(null, $no, true) && $was === [$boss($d), $in($d), $kitty($d), count(uw_ears($d))] && $db->value('SELECT `told` FROM `v4_uw_ears` WHERE `userid` = ?', [$ear]) == 0, "a player {$where}: no chair, no coin and nobody moves", $no);
    uw_ear_lose($ear, 'found');
    check(in_array($ear, $in($d), true) && uw_ears($d) === [], '...and whoever is found talking is found, and stays');
    $db->run(...$back);
}
$treaty($d, $theirs);
check(uw_coup($d, $who, 'x') !== null && uw_split($d, $who, 'x') !== null && uw_house_out($d, $who) !== null && uw_ear_plant($d, 'law', 0, $now) !== null, 'nor where they have a treaty with players');
$db->exec('DELETE FROM `v4_pacts`');
foreach (['somebody who lodges with a player' => ['INSERT INTO `v4_lodgings` (`deed`, `owner`, `resident`) VALUES (99999, 3, ?)', 'DELETE FROM `v4_lodgings`'], 'somebody a player backs' => ['INSERT INTO `v4_king_patrons` (`userid`, `climber`, `since`, `seat`) VALUES (3, ?, 1, \'\')', 'DELETE FROM `v4_king_patrons`']] as $what => [$put, $back]) {
    $db->run($put, [$who]);
    $no = [uw_coup($d, $who, 'x'), uw_split($d, $who, 'x'), uw_house_out($d, $who), uw_ear_plant($d, 'law', 0, $now, $who)];
    check(!in_array(null, $no, true) && in_array($who, $in($d), true), "{$what} is left as they are", $no);
    $db->run($back);
}

echo "# a turn\n";
$GLOBALS['t_plans'] = [];
$did = [];
uw_house_keep($e, ['reign' => $now - 50 * 86400, 'day' => $now], ['boss' => $boss($e)]);
for ($i = 0; $i < 6000 && count($did) < 4; $i++) {       // over and over, until every way it can go has been gone
    $db->exec('UPDATE `v4_resident_gangs` SET `kitty` = 2000000, `members` = (SELECT COUNT(*) FROM `users` WHERE `gang` = `v4_resident_gangs`.`gang`) WHERE `gang` = ?', [$e]);
    $g = uw_gang($e);
    if ($g['members'] < 9) {                             // new people
        $db->exec('UPDATE `users` SET `gang` = ?, `money` = 0 WHERE `gang` NOT IN (?, ?, ?, ?, ?) AND `user_level` = 0 AND `userid` IN (SELECT `userid` FROM `v4_residents` WHERE `state` = 1) AND `userid` NOT IN (SELECT `gangPRESIDENT` FROM `gangs`) LIMIT 5', [$e, $a, $b, $c, $d, $e]);
        continue;
    }
    uw_gang_set($e, ['grip' => 20 + $i % 30, 'boss' => $g['boss']]);
    uw_house_keep($e, fn (array $h): array => ['reign' => $now - 50 * 86400, 'day' => $now + 1, 'blow' => 0, 'thrown' => 0, 'hunt' => 0, 'rounds' => 0] + $h);
    $temper($g['boss'], ['hot', 'nervy', 'kind', 'sly', 'cold', 'proud'][$i % 6]);
    $last = (int)$db->value('SELECT MAX(`id`) FROM `v4_uw_log`', [], 0);
    if (uw_house_turn(uw_gang($e), $now)) {
        foreach ($db->all('SELECT `kind` FROM `v4_uw_log` WHERE `id` > ?', [$last]) as $l) {
            in_array($l['kind'], ['heir', 'door', 'chair', 'coup', 'split'], true) && $did[$l['kind'] === 'split' ? 'coup' : $l['kind']] = 1;
            $l['kind'] === 'house' && ($did[$g['boss'] === $boss($e) ? 'house' : 'coup'] = 1);
        }
    }
    unset($did['house']);
}
check(count($did) === 4, 'left alone they name heirs, throw people out, get up, and are got up', $did);
check($before === $players(), 'and after all of that no player has lost or gained a thing');

echo "# the cells\n";
$db->exec('UPDATE `users` SET `jail` = 0, `money` = 40000, `level` = 30 WHERE `user_level` = 0');
$st = [];
check(uw_wings_turn($st, $now) === '' && count(uw_wings()) === 3 && array_sum(array_column(uw_wings(), 'heads')) === 0 && array_column(uw_wings(), 'name') === array_values(MCC_UW_WINGS), 'three landings, and nobody on them', uw_wings());
$db->exec('UPDATE `users` SET `jail` = 200 WHERE `user_level` <> 0');
uw_wings_turn($st, $now);
check(array_sum(array_column(uw_wings(), 'heads')) === 0 && array_sum(array_column(uw_wings(), 'boss')) === 0, 'players in a cell are not counted and run nothing');
$inside = [];
foreach ([$a, $b, $d] as $g) {
    array_push($inside, ...array_slice(array_values(array_diff($in($g), [$boss($g)])), 0, 7));
}
$loose = array_map('intval', array_column($db->all('SELECT `r`.`userid` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 AND `u`.`gang` = 0 LIMIT 6'), 'userid'));
array_push($inside, ...$loose);
$put = fn () => $db->exec('UPDATE `users` SET `jail` = 100 WHERE `userid` IN (' . implode(', ', $inside) . ')');
$put();
$sum = $money();
$GLOBALS['t_calls'] = [];
$did = [];
for ($i = 0; $i < 600 && count(array_diff(['turns', 'tax', 'trouble', 'shields'], array_keys($did))) > 0; $i++) {
    $put();
    $did[uw_wings_turn($st, $now + $i * MCC_UW_WING_EVERY)] = 1;
}
$w = uw_wings();
$bosses = array_filter(array_column($w, 'boss'));
check(!array_diff(['turns', 'tax', 'trouble', 'shields'], array_keys($did)), 'they change hands, charge, look after their own and make trouble', $did);
check($bosses && !array_diff($bosses, $inside) && array_sum(array_column($w, 'heads')) === count($inside) && (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `user_level` <> 0 AND `userid` IN (' . implode(', ', $bosses) . ')') === 0, 'whoever runs one is a resident who is inside, and everybody stands somewhere', $w);
check($money() === $sum, 'what a landing charges is in somebody else\'s pocket, and all of it');
foreach ($w as $one) {
    $one['boss'] > 0 && check($one['gang'] === (isset(uw_gangs()[(int)$db->value('SELECT `gang` FROM `users` WHERE `userid` = ?', [$one['boss']])]) ? (int)$db->value('SELECT `gang` FROM `users` WHERE `userid` = ?', [$one['boss']]) : 0), 'and is their own gang\'s, or nobody\'s');
}
$whole && check(in_array('trust', array_column($GLOBALS['t_calls'], 0), true), 'it is felt outside');
// two who have been at each other's throats, and somebody else's landing to settle it on
$GLOBALS['t_calls'] = [];
if ($whole) {
    $db->exec('UPDATE `v4_resident_gangs` SET `foe` = IF(`gang` = ?, ?, ?) WHERE `gang` IN (?, ?)', [$a, $d, $a, $a, $d]);
    uw_gangs(true);
    $hands = fn (int $id, int $gang): array => ['id' => $id, 'name' => 'Somebody', 'level' => 30, 'jail' => 50, 'gang' => $gang, 'foe' => 0, 'weight' => 20];
    $one = ['id' => 1, 'name' => 'the Laundry', 'boss' => 7, 'boss_name' => 'Otto Quarternote', 'gang' => 0, 'gang_name' => '', 'heads' => 2, 'since' => 1, 'hold' => 100, 'st' => ['tax' => $now]];
    $did = '';
    for ($i = 0; $i < 400 && $did !== 'settles'; $i++) {
        $copy = $one;
        $did = uw_house_landing($copy, [$in($a)[0] => $hands($in($a)[0], $a), $in($d)[0] => $hands($in($d)[0], $d)], $st, $now);
    }
    check($did === 'settles' && end($GLOBALS['t_calls'])[3] > 0, 'something is settled there too', $did);
}
// out, and forgotten: it goes on by post for a while
$db->exec('UPDATE `users` SET `jail` = 0 WHERE `user_level` = 0');
uw_wings_turn($st, $now);
$still = count(array_filter(array_column(uw_wings(), 'boss')));
for ($i = 0; $i < 20; $i++) {
    uw_wings_turn($st, $now);
}
check($still > 0 && array_filter(array_column(uw_wings(), 'boss')) === [], 'whoever is let out runs it by post for a day or two, and then nobody does as they say');
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 3', [$a]);
$put();
uw_wings_turn($st, $now);
check(array_sum(array_column(uw_wings(), 'heads')) === count($inside) - count(array_intersect($inside, $in($a))) , 'nobody out of a gang with a player in it is touched by any of it');
$db->exec('UPDATE `users` SET `gang` = 0 WHERE `userid` = 3');
$db->exec('UPDATE `users` SET `jail` = 0');

echo "# leaving\n";
$who = array_values(array_diff($in($a), [$boss($a)]))[0];
check(uw_ear_plant($a, 'gang', $b, $now, $who) === null && count(uw_ears($a)) === 1, 'somebody talks');
uw_gang_set($a, ['heir' => $who]);
$db->exec('UPDATE `v4_uw_wings` SET `boss` = ?, `gang` = ? WHERE `id` = 1', [$who, $a]);
foreach ($GLOBALS['mcc_resident_departs'] as $clear) {
    $clear($who);
}
check(uw_ears() === [] && uw_gang($a)['heir'] === 0 && uw_wings()[1]['boss'] === 0, 'whoever leaves the city leaves nothing of theirs in here');
uw_ear_plant($a, 'gang', $b, $now, array_values(array_diff($in($a), [$boss($a), $who]))[0]);
uw_happened('gone', ['gang' => $b]);
check(uw_ears() === [], 'nobody talks to a gang that has gone');

echo "# what is said\n";
$shown = uw_house_shown(uw_gang($a));
check(array_keys($shown) === ['grip', 'band', 'says', 'boss', 'since', 'heir', 'grumbles', 'ears', 'history'] && $shown['says'] !== '' && count($shown['history']) > 1 && $shown['history'][0][0] >= $shown['history'][1][0], 'it can be looked at', $shown);
$bank = require 'engine/underworld/house.php';
$raw = (string)file_get_contents('engine/underworld/house.php');
$code = (string)file_get_contents('engine/mods/UnderworldHouse.php');
check(preg_match('/[^\x0a\x20-\x7e]/', $raw . $code) === 0, 'plain ASCII');
$long = array_filter(array_merge(...array_values($bank)), fn (string $l): bool => strlen($l) > 178 || substr_count($l, '{') !== substr_count($l, '}'));
check(!$long && min(array_map(count(...), $bank)) >= 3 && count(array_unique($all = array_merge(...array_values($bank)))) === count($all), 'several lines for everything, none too long, none twice', $long);
$lines = array_column($db->all("SELECT `line` FROM `v4_power_log` WHERE `kind` = 'under'"), 'line');
$staff = array_column($db->all('SELECT `username` FROM `users` WHERE `user_level` <> 0'), 'username');
$bad = array_filter($lines, fn (string $l): bool => preg_match('/[{}]|\badmin|\bstaff\b|begun to talk|has stopped telling|  /i', $l) === 1 || array_filter($staff, fn (string $n): bool => stripos($l, $n) !== false));
check(count($lines) > 10 && !$bad, 'nothing on the record is a secret, a player or half a sentence', [$bad, count($lines)]);
$says = [];
for ($i = 0; $i < count($bank['coup']); $i++) {
    $says[] = uw_house_line('coup', ['who' => 'A', 'old' => 'B', 'gang' => 'C']);
}
check(count(array_unique($says)) === count($says), 'and the same thing is not said twice running');
$db->exec('UPDATE `users` SET `gang` = 0, `jail` = 0 WHERE `userid` = 3');
$db->exec('UPDATE `users` SET `level` = 30, `jail` = 0 WHERE `user_level` <> 0');
check((int)$db->value('SELECT COUNT(*) FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` LEFT JOIN `users` AS `u` ON `u`.`userid` = `g`.`gangPRESIDENT` AND `u`.`gang` = `x`.`gang` WHERE `u`.`userid` IS NULL') === 0, 'every gang there is has somebody in the chair who is in the gang');
echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
