<?php
/**
 * LMCodes: friends in the underworld, going back on them, the elder's table, and one gang with a whole city.
 * tests/v4/underworld_table.py runs this against a fresh game:  php tests/v4/underworld_table_engine.php
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
require __DIR__ . '/underworld_base.php';
$G = uw_test_city([[1, 16, 90000], [1, 14, 80000], [2, 13, 70000], [2, 12, 60000], [3, 11, 50000], [3, 10, 40000]]);
[$a, $b, $c, $d, $e, $f] = $G;
$now = time();
$one = fn (string $sql, array $p = []): int => (int)$db->value($sql, $p, 0);
$kitty = fn (int $g): int => $one('SELECT `kitty` FROM `v4_resident_gangs` WHERE `gang` = ?', [$g]);
$money = fn (): int => $one('SELECT COALESCE(SUM(`kitty`), 0) FROM `v4_resident_gangs`') + $one('SELECT COALESCE(SUM(`gangMONEY`), 0) FROM `gangs`') + $one('SELECT COALESCE(SUM(`held_a` + `held_b` + `held_d`), 0) FROM `v4_pacts`');
$public = fn (): array => array_column($db->all("SELECT `line` FROM `v4_power_log` WHERE `kind` = 'under' ORDER BY `id`"), 'line');
$temper = fn (int $g, string $t) => $db->exec('UPDATE `v4_residents` SET `temper` = ? WHERE `userid` = (SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?)', [$t, $g]);
$told = [];
foreach (['betrayed', 'peace', 'fallen', 'risen'] as $what) {
    uw_heard($what, function (array $x) use (&$told, $what): void { $told[] = [$what] + $x; });
}
$clean = function (array $also = []) use ($db, $G, $temper, &$told, $now): void {
    foreach (['v4_pacts', 'v4_uw_ties', 'v4_uw_tables', 'gangwars', 'v4_wars', 'surrenders', 'v4_uw_marks', 'v4_uw_log', 'v3_turf', 'v4_big_covers', 'v4_resident_sway'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    $db->exec("DELETE FROM `v4_power_log` WHERE `kind` = 'under'");
    $db->exec("UPDATE `v4_resident_gangs` SET `foe` = 0, `foe_why` = '', `form` = 0, `broke` = 0, `feud` = ?", [$now + 9 * 86400]);
    $db->exec("UPDATE `v4_uw_gangs` SET `st` = '[]', `grip` = 60");
    $db->exec("UPDATE `gangs` SET `gangRESPECT` = 1000, `gangMONEY` = 60000 WHERE `gangID` IN (" . implode(', ', $G) . ')');
    array_map(fn (int $g) => $temper($g, 'nervy'), $G);
    $told = [];
    uw_gangs(true);
};
$clean();
// what a player can do to stand in the way, and how it is undone. The gangs that a player is in, has asked, or stands behind
$ways = [
    'a player in it' => [fn (int $g) => $db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 3', [$g]), fn () => $db->exec('UPDATE `users` SET `gang` = 0 WHERE `userid` = 3')],
    'a player who has asked' => [fn (int $g) => $db->run("INSERT INTO `applications` (`appUSER`, `appGANG`, `appTEXT`) VALUES (3, ?, 'x')", [$g]), fn () => $db->exec('DELETE FROM `applications` WHERE `appUSER` = 3')],
    'a player behind the president' => [fn (int $g) => $db->insert('v4_king_patrons', ['climber' => $one('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$g]), 'userid' => 3]), fn () => $db->exec('DELETE FROM `v4_king_patrons`')],
    'a players\' gang by treaty' => [fn (int $g) => $db->insert('v4_pacts', ['a' => $g, 'b' => $GLOBALS['theirs'], 'a_name' => 'x', 'b_name' => 'The Players', 'by_a' => 1, 'state' => 'on', 'terms' => '{"war":1}', 'length' => 28, 'offered' => $now, 'signed' => $now, 'ends' => $now + 28 * 86400]),
        fn () => $db->exec('DELETE FROM `v4_pacts` WHERE `b` = ?', [$GLOBALS['theirs']])],
];
$theirs = $db->insert('gangs', ['gangNAME' => 'The Players', 'gangDESC' => '', 'gangPREF' => 'PL', 'gangPRESIDENT' => 4, 'gangVICEPRES' => 4, 'gangCAPACITY' => 5, 'gangRESPECT' => 100, 'gangAMENT' => '', 'gangMONEY' => 4321]);

echo "# trust\n";
check(uw_tie($a, $b) === uw_tie($b, $a) && uw_tie($a, $b)['kind'] === 'cold' && uw_tie($a, $b)['trust'] === 0, 'two who have nothing to do with each other', uw_tie($a, $b));
uw_trust($b, $a, 30, 'a ham');
uw_trust($a, $b, 10);
check(uw_tie($a, $b)['trust'] === 40 && uw_tie($a, $b)['why'] === 'a ham' && uw_tie($a, $b)['kind'] === 'cold', 'it adds up, whoever is named first, and keeps its reason');
uw_trust($a, $b, -85, 'a hat');
$t = uw_tie($a, $b);
uw_trust($a, $b, 10);
$t2 = uw_tie($a, $b);
uw_trust($a, $b, 20);
check($t['kind'] === 'foe' && $t['trust'] === -45 && $t2['kind'] === 'foe' && uw_tie($a, $b)['kind'] === 'cold', 'far enough down they are not speaking, and it takes more than a little to mend', [$t, $t2, uw_tie($a, $b)]);
uw_trust($a, $b, -500);
uw_trust($c, $d, 500);
uw_trust($a, $a, 5);
check(uw_tie($a, $b)['trust'] === -100 && uw_tie($c, $d)['trust'] === 100 && count(uw_ties()) === 2, 'and there is an end to it both ways', uw_ties());
uw_fade();
check(uw_tie($a, $b)['trust'] === -96 && uw_tie($c, $d)['trust'] === 96, 'a day takes a little of everything');
for ($i = 0; $i < 200; $i++) {
    uw_fade();
}
check(uw_ties() === [], 'and in the end all of it is forgotten');

echo "# friends\n";
$clean();
$had = $money();
check(uw_befriend($a, $a, '', $now) !== null && uw_befriend($a, $theirs, '', $now) !== null && uw_befriend($a, 99999, '', $now) !== null, 'nobody is a friend of themselves, of a gang of players, or of nobody');
check(($no = uw_befriend($a, $b, 'a good dinner', $now)) === null, 'two of them make friends', $no);
$t = uw_tie($a, $b);
$p = pact_between($a, $b);
check($t['kind'] === 'friend' && $t['trust'] >= 45 && $p !== null && $t['pact'] === (int)$p['id'] && (int)$p['bond'] <= MCC_PACT_RESIDENT_BOND && $money() === $had, 'with a real treaty, and the bond out of their own vaults', [$t, $p, $had, $money()]);
check($t['quiet'] === ((int)$p['hidden'] === 1) && count($public()) === ($t['quiet'] ? 0 : 1), 'the city is told, unless the treaty is a quiet one', $public());
$db->exec('UPDATE `v4_pacts` SET `hidden` = 1');
check(uw_ties_shown() === [] && count(uw_ties_shown(true)) === 1, 'and a quiet one is for the owner\'s room only');
$db->exec('UPDATE `v4_pacts` SET `hidden` = 0');
check(array_keys(uw_ties_shown()[0] ?? []) === ['kind', 'since', 'until', 'a_name', 'b_name', 'paper'] || !array_intersect(['turn', 'turn_at', 'why', 'trust'], array_keys(uw_ties_shown()[0] ?? ['turn' => 1])), 'what is shown has no secret in it', uw_ties_shown());
check(uw_befriend($a, $b, '', $now) !== null, 'once is enough');
check(uw_befriend($a, $c, '', $now) === null && uw_befriend($a, $d, '', $now) === null && uw_tie($a, $c)['pact'] > 0 && uw_tie($a, $d)['pact'] === 0 && uw_tie($a, $d)['kind'] === 'friend', 'the third is an understanding: two treaties with their own kind are all they sign', uw_ties());
check(($no = uw_befriend($a, $e, '', $now)) !== null && str_contains($no, 'as they can keep'), 'and a fourth is one too many', $no);
$db->exec("UPDATE `v4_pacts` SET `ends` = ?", [$now - 5]);
pacts_tick($now);
$g = uw_gang($a);
$db->exec('UPDATE `v4_uw_ties` SET `trust` = 60');
$GLOBALS['mcc_uw_think']['ties'][1]($g, $now);
check(uw_tie($a, $b)['kind'] === 'friend' && uw_tie($a, $b)['pact'] === 0, 'a treaty that has run its time leaves an understanding', uw_tie($a, $b));
foreach ($ways as $what => [$in, $out]) {
    $clean();
    $in($a);
    $n = $one("SELECT COUNT(*) FROM `v4_pacts`");
    $no = uw_befriend($a, $b, '', $now);
    check($no === null && uw_tie($a, $b)['kind'] === 'friend' && uw_tie($a, $b)['pact'] === 0 && $one('SELECT COUNT(*) FROM `v4_pacts`') === $n, "{$what}: they may get on, and nothing is signed", [$no, uw_tie($a, $b)]);
    check(($no = uw_turn_plan($a, $b, $now)) !== null && uw_turn_now($a, $b, $now) !== null && uw_cool($a, $b, $now) !== null && uw_loan($b, $a, $now) !== null && uw_tie($a, $b)['kind'] === 'friend' && $told === [], 'and nobody goes back on it, or lends them anything', $no);
    $out();
}

echo "# a friend in need, and one who has cooled\n";
$clean();
uw_befriend($a, $b, '', $now);
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = IF(`gang` = ?, 80000, 0), `broke` = IF(`gang` = ?, 0, 2) WHERE `gang` IN (?, ?)', [$a, $a, $a, $b]);
$had = $money();
check(uw_loan($a, $b, $now) === null && $kitty($b) === MCC_UW_LOAN && $kitty($a) === 80000 - MCC_UW_LOAN && $money() === $had, 'a friend finds the rent, out of one kitty and into the other', [$kitty($a), $kitty($b)]);
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = 0 WHERE `gang` = ?', [$a]);
check(uw_loan($a, $b, $now) !== null && $kitty($a) === 0, 'and one with nothing does not');
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = 60000, `broke` = 0');
check(uw_cool($a, $b, $now) === null && uw_tie($a, $b)['kind'] === 'cold' && (pact_between($a, $b)['notice'] ?? '') !== '', 'when there is nothing left to say, notice is given', pact_between($a, $b));
uw_seen_papers($a, uw_ties_of(uw_ties(), $a), $now);
check(uw_tie($a, $b)['kind'] === 'cold', 'and a treaty with notice on it makes nobody friends again');

$db->exec("UPDATE `v4_pacts` SET `notice` = '', `ends` = ?", [$now + 86400]);
uw_seen_papers($a, uw_ties_of(uw_ties(), $a), $now);
check(uw_tie($a, $b)['kind'] === 'cold', 'nor does one that is nearly over');
$db->exec('UPDATE `v4_pacts` SET `ends` = ?', [$now + 9 * 86400]);
uw_seen_papers($a, uw_ties_of(uw_ties(), $a), $now);
check(uw_tie($a, $b)['kind'] === 'friend' && uw_tie($a, $b)['pact'] > 0, 'but one that is new does: they have signed it by themselves');

echo "# going back on it\n";
$clean();
uw_befriend($a, $b, '', $now);
uw_befriend($b, $c, '', $now);
$g = uw_gang($a);
$db->exec('UPDATE `v4_pacts` SET `hidden` = 0');
$temper($a, 'sly');
uw_trust($b, $d, -90, 'an old story');
uw_gangs(true);
for ($i = 0; $i < 500 && ($why = uw_motive(uw_gangs()[$a], uw_gangs()[$b], uw_ties()))[0] !== 'bought'; $i++);          // there is more than one reason, and one of them is as good as another
check($why !== null && $why[0] === 'bought' && $why[1] === $d && $why[2] > 0, 'somebody sly listens to the enemy of a friend', $why);
$temper($a, 'hot');
uw_gangs(true);
$db->exec('UPDATE `v4_resident_gangs` SET `broke` = 2, `kitty` = 10 WHERE `gang` = ?', [$a]);
check(uw_motive(uw_gangs(true)[$a], uw_gangs()[$b], uw_ties())[0] === 'money' && uw_motive(uw_gangs()[$b], uw_gangs()[$c], uw_ties()) === null, 'somebody behind with the rent looks at the kitty of a friend, and one with no reason has none');
$db->exec('UPDATE `v4_resident_gangs` SET `broke` = 0, `kitty` = 60000');
$temper($a, 'sly');
uw_gangs(true);
$lines = count($public());
check(uw_turn_plan($a, $b, $now + 100, $why) === null && uw_tie($a, $b)['turn'] === $a && uw_turn_plan($b, $a, $now + 100) !== null, 'one of them means to go back on it', uw_tie($a, $b));
check(count($public()) === $lines && $one("SELECT COUNT(*) FROM `v4_uw_log` WHERE `kind` = 'turn' AND `open` = 0") === 1 && !str_contains((string)json_encode(uw_ties_shown()), 'turn'), 'and only the owner\'s room can read that');
$db->exec("UPDATE `v4_uw_ties` SET `trust` = 60 WHERE `kind` = 'friend'");
$GLOBALS['mcc_uw_think']['ties'][1](uw_gang($a), $now);
check(uw_tie($a, $b)['kind'] === 'friend', 'not before the day');
$had = $money();
[$ka, $kd] = [$kitty($a), $kitty($d)];
check($GLOBALS['mcc_uw_think']['ties'][1](uw_gang($a), $now + 101) === true && uw_tie($a, $b)['kind'] === 'foe' && uw_tie($a, $b)['trust'] <= -80 && uw_tie($a, $b)['turn'] === 0, 'on the day it is done', uw_tie($a, $b));
check(pact_between($a, $b) === null && $db->value("SELECT `how` FROM `v4_pacts` WHERE `a` IN (?, ?) AND `b` IN (?, ?)", [$a, $b, $a, $b]) === 'broken', 'the treaty is torn up');
check($kitty($a) - $ka === $why[2] && $kd - $kitty($d) === $why[2] && $money() === $had, 'whoever paid for it has paid, and no money was made', [$ka, $kitty($a), $kd, $kitty($d), $why, $had, $money()]);
check($told === [['betrayed'] + ['gang' => $a, 'other' => $b]] && $one('SELECT `foe` FROM `v4_resident_gangs` WHERE `gang` = ?', [$b]) === $a && uw_tie($a, $c)['trust'] < 0, 'the others are told, there is a score to settle, and the friends of the friend think less of them', [$told, uw_ties()]);
$last = $public()[count($public()) - 1];
check(count($public()) === $lines + 1 && str_contains($last, uw_name($a)) && str_contains($last, uw_name($b)) && !str_contains($last, uw_name($d)), 'the city hears of it once, and not who paid', $last);
$clean();
uw_befriend($a, $b, '', $now);
uw_turn_plan($a, $b, $now, ['bought', $d, 900000]);
$had = [$kitty($a), $kitty($d)];
check(uw_turn_now($a, $b, $now) !== null && uw_tie($a, $b)['kind'] === 'friend' && uw_tie($a, $b)['turn'] === 0 && pact_between($a, $b) !== null && [$kitty($a), $kitty($d)] === $had && $told === [], 'when the money is not there it does not happen, and nothing is half done');
uw_turn_plan($a, $b, $now);
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 3', [$b]);
check(uw_turn_now($a, $b, $now) !== null && uw_tie($a, $b)['kind'] === 'friend' && uw_tie($a, $b)['turn'] === 0 && $told === [], 'nor when a player has come in since');
$db->exec('UPDATE `users` SET `gang` = 0 WHERE `userid` = 3');
$db->exec("UPDATE `v4_uw_ties` SET `trust` = 60, `since` = ?", [$now - 9 * 86400]);
$temper($a, 'kind');
$g = uw_gangs(true)[$a];
$n = 0;
for ($i = 0; $i < 300; $i++) {
    $n += (int)uw_wants_out($g, array_filter(uw_ties_of(uw_ties(), $a), fn (array $t): bool => $t['kind'] === 'friend'), uw_ties(), $now);
}
check($n === 0, 'somebody good-natured never thinks of it');
$temper($a, 'sly');
$db->exec('UPDATE `v4_resident_gangs` SET `form` = -5 WHERE `gang` = ?', [$b]);
$db->exec('UPDATE `v4_uw_ties` SET `turn` = 0');
$g = uw_gangs(true)[$a];
for ($i = 0; $i < 20000 && !$n; $i++) {
    $n += (int)uw_wants_out($g, array_filter(uw_ties_of(uw_ties(), $a), fn (array $t): bool => $t['kind'] === 'friend'), uw_ties(), $now);
}
$t = uw_tie($a, $b);
check($n === 1 && $t['turn'] === $a && $t['turn_at'] >= $now + 86400 && $t['turn_at'] <= $now + 3 * 86400, 'somebody sly with a reason does, sooner or later', $t);
$pact = (int)pact_between($a, $b)['id'];
pact_tear($b, uw_gang($b)['boss'], $pact);
$told = [];
check(uw_seen_papers($a, uw_ties_of(uw_ties(), $a), $now) && uw_tie($a, $b)['kind'] === 'foe' && $told === [['betrayed', 'gang' => $b, 'other' => $a]], 'a treaty torn by another hand is a friend lost all the same', $told);

echo "# what the others do\n";
$clean();
uw_befriend($a, $b, '', $now);
uw_trust($a, $c, -90);
$was = uw_ties();
uw_happened('coup', ['gang' => $a, 'who' => 1, 'other' => 0]);
check(uw_tie($a, $b)['trust'] < $was[0]['trust'] && uw_tie($a, $c)['trust'] === -70, 'a new face in the chair is less of a friend, and less of an enemy', uw_ties());
$t = uw_tie($a, $b)['trust'];
uw_happened('raid', ['gang' => $a, 'case' => 1, 'took' => 2]);
check(uw_tie($a, $b)['trust'] === $t - 4 && uw_tie($a, $c)['trust'] === -70, 'nobody stands too near to somebody who has been raided');
uw_happened('plan_won', ['gang' => $d, 'plan' => ['target' => $e, 'city' => 2]]);
check(uw_tie($d, $e)['trust'] === -20 && uw_tie($d, $c)['trust'] === -7, 'whoever gets what they wanted got it from somebody', uw_ties());
uw_happened('split', ['gang' => $e, 'who' => 1, 'other' => $f]);
check(uw_tie($e, $f)['kind'] === 'foe', 'whoever walked out is not spoken to');
uw_happened('war_won', ['gang' => $a, 'other' => $d]);
uw_happened('war_lost', ['gang' => $d, 'other' => $a]);
check(uw_tie($a, $d)['trust'] === -10, 'a war both sides tell of counts once');
uw_happened('gone', ['gang' => $a]);
check(uw_ties_of(uw_ties(), $a) === [], 'and nobody thinks of a gang that is no more');

echo "# a war among them\n";
$clean();
check(uw_war($a, $b, 'over a lamp') === null && !uw_seen_wars($a, [], $now) && uw_tie($a, $b)['trust'] === -25 && !uw_seen_wars($b, [], $now) && uw_tie($a, $b)['trust'] === -25, 'a war is heard of by both, and counted once', uw_tie($a, $b));
check(uw_befriend($a, $b, '', $now) !== null, 'nobody makes friends in the middle of one');
$war = $one('SELECT `warID` FROM `gangwars`');
$db->exec('UPDATE `v4_wars` SET `a_score` = 9 WHERE `id` = ?', [$war]);
$db->exec("UPDATE `gangs` SET `gangRESPECT` = 1000 WHERE `gangID` IN ({$a}, {$b})");
$db->exec('UPDATE `v4_resident_gangs` SET `foe` = IF(`gang` = ?, ?, ?) WHERE `gang` IN (?, ?)', [$a, $b, $a, $a, $b]);
echo "# peace\n";
check(uw_peace([$a], 7, '', $now) !== null && uw_peace([$a, $theirs], 7, '', $now) !== null, 'peace takes two gangs of residents');
foreach ($ways as $what => [$in, $out]) {
    $in($b);
    $no = uw_peace([$a, $b], 7, '', $now);
    $did = uw_quiet([$a, $b, $c], 7, $now);
    check($no !== null && $one('SELECT COUNT(*) FROM `gangwars`') === 1 && is_array($did) && $did['gangs'] === [$a, $c] && $did['wars'] === 0 && !uw_truce($a, $b), "{$what}: the war is left to them, and only the others are at peace", [$no, $did]);
    $out();
    $db->exec("DELETE FROM `v4_uw_ties` WHERE `kind` = 'truce'");
}
$told = [];
$had = $money();
$no = uw_peace([$a, $b, $c], 10, 'somebody asked nicely', $now);
check($no === null && $one('SELECT COUNT(*) FROM `gangwars`') === 0 && $db->value('SELECT `state` FROM `v4_wars` WHERE `id` = ?', [$war]) === 'draw' && $money() === $had, 'and then the war is over, and nobody has won', $no);
check(uw_truce($a, $b) && uw_truce($b, $a) && uw_truce($a, $c) && !uw_truce($a, $d) && uw_tie($a, $b)['until'] === $now + 10 * 86400 && $told === [['peace', 'gangs' => [$a, $b, $c]]], 'there is a truce between all of them', uw_ties());
$x = $db->row('SELECT `foe`, `feud` FROM `v4_resident_gangs` WHERE `gang` = ?', [$a]);
check((int)$x['foe'] === 0 && (int)$x['feud'] >= $now + 10 * 86400, 'no old score is left, and they go looking for no war while it lasts', $x);
$GLOBALS['mcc_uw_think']['ties'][1](uw_gang($a), $now + 10 * 86400 + 1);
check(uw_tie($a, $b)['kind'] === 'cold' && !uw_truce($a, $b), 'it runs out on its day', uw_tie($a, $b));
$clean();
uw_peace([$a, $b, $c], 10, '', $now - 4 * 86400);
$lines = count($public());
check(uw_war($a, $b, 'all the same') === null, 'somebody goes to war all the same');
check(uw_seen_wars($b, uw_ties_of(uw_ties(), $b), $now) && uw_tie($a, $b)['kind'] === 'foe' && uw_tie($a, $c)['kind'] !== 'truce' && uw_tie($a, $c)['trust'] < 0 && uw_truce($b, $c), 'their word is worth nothing to the others after it, and the others keep theirs', uw_ties());
check($one('SELECT `foe` FROM `v4_resident_gangs` WHERE `gang` = ?', [$c]) === $a && count($public()) === $lines + 2, 'they have a score to settle, and the city hears whose word it was', $public());

echo "# the table\n";
$clean();
check(uw_table() === null && uw_table_shown(null) === null && uw_table_call(0, 0, $now) !== null, 'without a quarrel there is no table');
uw_trust($a, $b, -80);
uw_trust($a, $c, -70);
check(uw_war($c, $d, 'over a gate') === null, 'two at war, and three not speaking');
$db->exec("UPDATE `v4_wars` SET `a_score` = 40, `b_score` = 3");
$free = array_map('intval', array_column($db->all('SELECT `r`.`userid` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 AND `u`.`gang` = 0'), 'userid'));
[$old, $lodger, $sick] = $free;
$db->exec('UPDATE `users` SET `hospital` = 0, `jail` = 0 WHERE `userid` IN (' . implode(', ', $free) . ')');
sway_give($lodger, 900);
sway_give($old, 500);
sway_give($sick, 700);
$db->exec('UPDATE `users` SET `hospital` = 50 WHERE `userid` = ?', [$sick]);
$db->insert('v4_king_patrons', ['climber' => $lodger, 'userid' => 4]);
sway_give(uw_gang($a)['boss'], 2000);
foreach ([uw_gang($a)['boss'], $lodger, $sick, 3, 999999] as $id) {
    check(uw_table_call($id, 1, $now) !== null && uw_table() === null, 'one of their own, one a player counts on, one in bed, a player, or nobody: none of them sits at the head of it');
}
check(($no = uw_table_call(0, 0, $now, 'too many funerals')) === null && uw_table()['elder'] === $old, 'the one who can, asks', [$no, uw_table(), $old]);
check(uw_table_call(0, 0, $now) !== null && $one('SELECT COUNT(*) FROM `v4_uw_tables`') === 1, 'one table at a time');
$s = uw_table_shown(uw_table());
check(array_column($s['in'], 'said') === ['asked', 'asked', 'asked', 'asked'] && $s['stages'][0][1] === 'now' && $s['terms'] === [] && $s['who'] !== '', 'four are asked, and nothing is known yet of the terms', $s);
$db->exec("UPDATE `v4_resident_gangs` SET `form` = -9, `broke` = 3");          // all of them have had enough: nobody says no
array_map(fn (int $g) => $temper($g, 'kind'), $G);
uw_gangs(true);
$at = $now;
$seen = [];
$had = $money();
[$kc, $kd] = [$kitty($c), $kitty($d)];
for ($i = 0; $i < 12 && ($t = uw_table()) !== null; $i++) {
    $seen[$t['st']['stage']] = uw_table_shown($t);
    $at = uw_table_step($t, $at);
}
check(array_keys($seen) === ['ask', 'sit', 'terms'] && count($seen['terms']['terms']) === 4 && $at - $now > 86400 && $at - $now < 4 * 86400, 'they are asked one by one, sit down, and hear the terms, in a day or three', [array_keys($seen), $at - $now]);
$past = uw_tables_past()[0];
check($past['how'] === 'held' && uw_table_shown($past)['stages'][2][1] === 'done' && array_unique(array_column($past['st']['in'], 'said')) === ['signed'], 'and all of them sign', $past);
check($one('SELECT COUNT(*) FROM `gangwars`') === 0 && uw_truce($c, $d) && uw_truce($a, $b) && uw_truce($b, $d), 'the war is over and there is a truce between all of them');
check($kitty($c) - $kc === $kd - $kitty($d) && $kitty($c) > $kc && $money() === $had, 'whoever was losing has paid for the trouble, from one kitty to the other', [$kc, $kitty($c), $kd, $kitty($d)]);
check(count($public()) >= 3 && count($public()) <= 6 && sway_of($old) === 525, 'the city has had a few lines of it, and nobody refuses the elder next time either', $public());
check(uw_elder([]) !== $old, 'who has done it lately is not asked again');
$quarrel = function () use ($clean, $a, $b, $c, $old, $now): void {
    $clean();
    uw_trust($a, $b, -80);
    uw_trust($b, $c, -80);
    uw_table_call($old, 1, $now) === null || check(false, 'a table');
};
$quarrel();
$db->exec("UPDATE `v4_resident_gangs` SET `form` = 9");
array_map(fn (int $g) => $temper($g, 'proud'), $G);
uw_gangs(true);
for ($n = 0; $n < 300; $n++) {                             // proud people who are winning: sooner or later nobody comes
    $db->exec("UPDATE `v4_uw_ties` SET `trust` = -100");
    for ($i = 0; $i < 12 && ($t = uw_table()) !== null; $i++) {
        uw_table_step($t, $now + $i * 20000);
    }
    if (uw_tables_past(1)[0]['how'] === 'empty') {
        break;
    }
    $db->exec("DELETE FROM `v4_uw_tables`");
    $db->exec("DELETE FROM `v4_uw_ties`");
    uw_trust($a, $b, -80);
    uw_trust($b, $c, -80);
    uw_table_call($old, 1, $now);
}
$s = uw_table_shown(uw_tables_past(1)[0]);
check($s['how'] === 'empty' && in_array('stays', array_column($s['in'], 'said'), true) && $s['terms'] === [] && !uw_truce($a, $b), 'when those who matter do not come there is nothing to sign', $s);
for ($n = 0; $n < 400; $n++) {
    $quarrel();
    $t = uw_table();
    foreach ($t['st']['in'] as $g => $x) {
        $t['st']['in'][$g]['said'] = 'comes';
    }
    $t['st']['stage'] = 'terms';
    $db->exec("UPDATE `v4_resident_gangs` SET `form` = 9");
    array_map(fn (int $g) => $temper($g, 'proud'), $G);
    uw_gangs(true);
    uw_table_step($t, $now);
    if (uw_tables_past(1)[0]['how'] === 'broke') {
        break;
    }
}
$s = uw_table_shown(uw_tables_past(1)[0]);
check($s['how'] === 'broke' && in_array('out', array_column($s['in'], 'said'), true) && !uw_truce($a, $b) && uw_table() === null, 'when they walk out over the terms it is as it was, and a little worse', $s);
$quarrel();
$db->exec('UPDATE `users` SET `jail` = 60 WHERE `userid` = ?', [$old]);
uw_table_step(uw_table(), $now);
check(uw_table() === null && uw_tables_past(1)[0]['how'] === 'gone', 'without the elder there is no table');
$db->exec('UPDATE `users` SET `jail` = 0 WHERE `userid` = ?', [$old]);
foreach ($ways as $what => [$in, $out]) {
    $quarrel();
    $in($c);
    for ($i = 0; $i < 12 && ($t = uw_table()) !== null; $i++) {
        uw_table_step($t, $now + $i * 20000);
    }
    check(uw_tables_past(1)[0]['st']['in'][$c]['said'] === 'away' && uw_tie($b, $c)['kind'] === 'foe', "{$what}: that gang is in no table's way", uw_tables_past(1)[0]);
    $db->exec("DELETE FROM `v4_uw_tables`");
    uw_trust($a, $b, -80);
    uw_table_call($old, 1, $now);
    check(!isset(uw_table()['st']['in'][$c]), 'and is not asked to the next');
    $out();
}
$db->exec('DELETE FROM `v4_king_patrons`');
$clean();
$st0 = [];
check($GLOBALS['mcc_uw_clocks']['table']['do']($st0, $now) === null && uw_table() === null, 'nobody lays a table in a quiet city');
foreach ([[$a, $b], [$a, $c], [$b, $d], [$e, $f]] as [$x, $y]) {
    uw_trust($x, $y, -70);
}
$GLOBALS['mcc_uw_clocks']['table']['do']($st0, $now);
check(uw_table() !== null, 'with half of them not speaking somebody does');
uw_table_end('off', 'enough', $now);
$GLOBALS['mcc_uw_clocks']['table']['do']($st0, $now + 86400);
check(uw_table() === null && uw_table_end('off', '', $now) === false, 'and not again the next day');

echo "# who has what\n";
$clean();
check(uw_holds() === [] && uw_map()[1]['gangs'] === [], 'nobody has anything');
$cover = function (int $city, array $n) use ($db, $now): void {
    static $firm = 900000;
    foreach ($n as $g => $many) {
        for ($i = 0; $i < $many; $i++) {
            $db->insert('v4_big_covers', ['firm' => $firm++, 'gang' => $g, 'city' => $city, 'rate' => 5, 'since' => $now, 'next' => $now + 9 * 86400]);
        }
    }
};
$turf = function (int $city, int $g, int $points) use ($db, $now): void {
    for ($w = -1; $w < 7; $w++) {                        // this week and the next few, for the clock is moved
        $db->run('REPLACE INTO `v3_turf` (`city`, `gang`, `week`, `points`) VALUES (?, ?, ?, ?)', [$city, $g, turf_week($now + $w * 7 * 86400), $points]);
    }
};
$turf(1, $a, 800);
$turf(1, $b, 100);
$turf(2, $theirs, 700);
$turf(2, $c, 100);
$cover(1, [$a => 4, $b => 1]);
$h = uw_holds();
check($h[1]['gang'] === $a && $h[1]['share'] === 89 && $h[1]['second'] === $b && $h[1]['second_share'] === 11 && $h[1]['covers'] === 4 && $h[1]['covers_all'] === 5 && !$h[1]['ruled'] && $h[1]['theirs'], 'who is first in a city, who is next, and who pays them', $h[1]);
check($h[2]['gang'] === $theirs && $h[2]['name'] === 'The Players' && !$h[2]['theirs'], 'a gang of players that is first is shown as first', $h[2]);
$db->exec('DELETE FROM `v3_turf` WHERE `week` = ?', [turf_week()]);
$mon = strtotime('monday this week', $now) + 60;
check((uw_holds($mon)[1]['gang'] ?? 0) === $a, 'and on a Monday morning last week still counts for something');
$turf(1, $a, 800);
$turf(1, $b, 100);
$turf(2, $theirs, 700);
$boss = uw_gang($a)['boss'];
$db->exec('UPDATE `v4_blocks` SET `userid` = 0');
$db->run("INSERT INTO `v4_blocks` (`id`, `city`, `userid`, `memory`) VALUES (101, 1, ?, '') ON DUPLICATE KEY UPDATE `userid` = VALUES(`userid`)", [$boss]);
$m = uw_map()[1];
check($m['covers_all'] === 5 && $m['blocks_all'] === 1 && $m['gangs'][0]['gang'] === $a && $m['gangs'][0]['blocks'] === 1 && $m['gangs'][1]['covers'] === 1 && count($m['lines']) === 2 && count(uw_map()) === count(city_names()), 'the map has shops and blocks as well', $m);
$db->exec('DELETE FROM `v3_turf` WHERE `city` = 9');
$turf(9, $c, 1002);
$turf(9, $a, 998);
$near = [uw_map()[9]['gangs'], uw_holds()[9]];
$db->exec('DELETE FROM `v3_turf` WHERE `city` = 9');
check($near[0][0]['share'] === $near[0][1]['share'] && $near[0][0]['gang'] === $c && $near[1]['gang'] === $c, 'and whoever has a little more comes first, where both come to the same percent', $near);

echo "# a whole city\n";
$look = function (int $at) use ($db): array {
    $st = uw_unpack((string)$db->value("SELECT `st` FROM `v4_uw_marks` WHERE `key` = 'city'", [], ''));
    $GLOBALS['mcc_uw_clocks']['city']['do']($st, $at);
    uw_cities_keep($st);
    uw_gangs(true);
    return $st['cities'] ?? [];
};
$look($now);
check($told === [] && !uw_holds()[1]['ruled'] && uw_cities()[1]['g'] === $a, 'far ahead for a day is not a city yet', uw_cities());
$db->exec('UPDATE `v4_uw_ties` SET `trust` = -90');
foreach ([$b, $c, $d] as $o) {
    uw_trust($a, $o, -60, 'the corners');
}
$n = count($public());
$at = $now + 3 * 86400 + 60;
$look($at);
check($told[0] === ['fallen', 'city' => 1, 'gang' => $a] && uw_holds()[1]['ruled'] && uw_holds()[2]['ruled'] && !in_array($theirs, array_column($told, 'gang'), true), 'after three days it is. The players\' gang has its own, and nobody says a word about it', $told);
check(!array_filter($public(), fn (string $l): bool => str_contains($l, 'The Players')), 'not on the record either', $public());
$c1 = uw_cities()[1];
for ($i = 1; $i < count($c1['with']); $i++) {
    $look($at + $i);
}
check($c1['how'] === 'league' && count($c1['with']) >= 2 && uw_tie($c1['with'][0], $c1['with'][1])['kind'] === 'friend' && $one('SELECT `foe` FROM `v4_resident_gangs` WHERE `gang` = ?', [$c1['with'][0]]) === $a, 'those who cannot stand it get together about it', $c1);
check(count($public()) === $n + 2, 'which is two lines', array_slice($public(), $n));
for ($i = 0; $i < 4 && !gang_close_gangs($a); $i++) {
    $look($at + 90000 + $i * 86400);
}
check($one('SELECT COUNT(*) FROM `gangwars` WHERE `warDECLARED` = ?', [$a]) === 1, 'and one of them goes first through the door', $db->all('SELECT * FROM `v4_uw_log` ORDER BY `id` DESC LIMIT 3'));
$turf(1, $b, 790);
for ($i = 1; $i <= 4; $i++) {
    $look($at + 500000 + $i * MCC_UW_LOOK);
}
check(($told[count($told) - 1] ?? []) === ['risen', 'city' => 1, 'gang' => $a] && !isset(uw_cities()[1]), 'when somebody catches up for a day it is over', $told);
$db->exec('DELETE FROM `gangwars`');

echo "# a city with too many gangs for anybody to have half of it\n";
$clean();
foreach ([$a => 20, $b => 22, $c => 12, $d => 12, $e => 11, $f => 10] as $g => $n) {
    $turf(1, $g, $n);
}
$cover(1, [$a => 4, $b => 1]);
$look($at);
check(uw_holds()[1]['gang'] === $b && uw_cities()[1]['g'] === $a && uw_tops()[1][0] === $a, 'shops count as well as influence, and for more', [uw_tops(), uw_cities()]);
$look($at + 3 * 86400 + 60);
$h = uw_holds()[1];
check($h['ruled'] && $h['gang'] === $a && uw_map()[1]['ruled'] === $a && uw_map()[1]['gangs'][0]['gang'] === $a && in_array(['fallen', 'city' => 1, 'gang' => $a], $told, true), 'three days of that is a city, and whoever has it is first on the map', [$h, $told]);
for ($i = 1; $i <= 5; $i++) {
    $look($at + 5 * 86400 + $i * MCC_UW_LOOK);
}
check(uw_holds()[1]['ruled'], 'and it is theirs as long as they are ahead', uw_cities());
$db->exec('DELETE FROM `v4_big_covers`');
$cover(1, [$a => 1, $b => 3]);
for ($i = 1; $i <= MCC_UW_RULE_LOST['looks']; $i++) {
    $look($at + 9 * 86400 + $i * MCC_UW_LOOK);
}
check(!isset(uw_cities()[1]) || uw_cities()[1]['g'] !== $a, 'when the shops pay somebody else it is not', uw_cities());
$clean();
$turf(1, $a, 20);
$turf(1, $theirs, 60);
$cover(1, [$a => 4]);
check(!isset(uw_tops()[1]), 'where a gang of players is first, no gang of residents is said to have the city');
$db->exec("INSERT INTO `v4_uw_tables` (`slot`, `began`, `due`, `ended`, `how`, `st`) VALUES (NULL, 1, 1, ?, 'off', '[]'), (NULL, 1, 1, ?, 'off', '[]')", [$now - 361 * 86400, $now - 300 * 86400]);
uw_fade();
check($one('SELECT COUNT(*) FROM `v4_uw_tables`') === 1, 'a table that was cleared a year ago is forgotten');
$clean();

echo "# the weekly tin\n";
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = 100000, `broke` = IF(`gang` = ?, 1, 0)', [$d]);
$had = $money();
check(uw_levy(1, $a, [$b, $c, $d], $now) === 10000 && $kitty($a) === 110000 && $kitty($b) === 95000 && $kitty($d) === 100000 && $money() === $had, 'a part of each kitty, into one other, and nothing of whoever is behind with the rent', [$kitty($a), $kitty($b)]);
foreach ($ways as $what => [$in, $out]) {
    $in($b);
    $had = [$kitty($a), $kitty($b), $kitty($c)];
    check(uw_levy(1, $a, [$b], $now) === 0 && [$kitty($a), $kitty($b), $kitty($c)] === $had && uw_levy(1, $b, [$c], $now) === 0 && [$kitty($a), $kitty($b), $kitty($c)] === $had, "{$what}: they pay nobody, and nobody pays them");
    $out();
}
uw_gangs(true);
$db->exec('DELETE FROM `v4_uw_ties`');
$C = ['g' => $a, 'from' => $now, 'ruled' => $now, 'bad' => 0, 'how' => 'pay', 'how_at' => $now, 'next' => $now, 'with' => [$b, $c], 'ours' => true];
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = 100000, `broke` = 0');
$weeks = 0;
for ($x = $C; $x['how'] === 'pay' && $weeks < 12; $weeks++) {
    $x = uw_city_goes(1, $x, $now + $weeks * 7 * 86400);
}
check($weeks > 1 && $weeks < 8 && $x['how'] !== 'pay', 'nobody pays for ever: after some weeks they have had enough', [$weeks, $x]);
foreach ([$b, $c, $d] as $o) {
    uw_tie_set($o, $a, ['kind' => 'foe', 'trust' => -90]);
}
for ($i = 0; $i < 200; $i++) {                           // until it is the tin they choose
    if (($x = uw_city_answer(1, $C, $now, 'league'))['how'] === 'pay') {
        break;
    }
}
check($x['how'] === 'pay' && uw_tie($x['with'][0], $a)['trust'] === -12 && uw_tie($x['with'][0], $a)['kind'] === 'cold', 'whoever pays to be left alone has swallowed it first', $x);
$db->exec("UPDATE `v4_uw_gangs` SET `grip` = 60");
uw_gangs(true);
$x = uw_city_goes(1, ['how' => 'rot'] + $C, $now);
check($one('SELECT `grip` FROM `v4_uw_gangs` WHERE `gang` = ?', [$a]) < 60 && $x['how'] === 'rot' && uw_city_goes(1, $x, $now + 60) === $x, 'left alone with it they fall out among themselves, a little every day');

echo "# what is between secret friends\n";
$quietly = function (bool $quiet, bool $booked = true) use ($db, $a, $b, $now, $clean, $temper, &$told, $public, $kitty, $one): array {
    $clean();
    uw_befriend($a, $b, '', $now);
    $db->exec('UPDATE `v4_pacts` SET `hidden` = ?', [(int)$quiet]);
    $db->exec('UPDATE `v4_resident_gangs` SET `kitty` = IF(`gang` = ?, 80000, 0) WHERE `gang` IN (?, ?)', [$a, $a, $b]);
    $n = count($public());
    $lent = uw_loan($a, $b, $now) === null ? count($public()) - $n : -1;
    $booked || $db->exec('UPDATE `v4_uw_ties` SET `pact` = 0');
    $temper($a, 'kind');
    uw_turn_plan($a, $b, $now);
    $n = count($public());
    $done = uw_turn_now($a, $b, $now);
    return [$lent, $done, count($public()) - $n, in_array('betrayed', array_column(uw_gang($a)['st']['desk'] ?? [], 'kind'), true), pact_between($a, $b)['notice'] ?? '', uw_tie($a, $b)['kind'], $told];
};
$x = $quietly(false);
check(array_slice($x, 0, 4) === [1, null, 1, true] && $x[4] !== '' && $x[5] === 'foe', 'of friends everybody knows, the city hears of the loan and of the notice, and the bureau writes it down', $x);
$x = $quietly(true);
check(array_slice($x, 0, 4) === [0, null, 0, false] && $x[4] !== '' && $x[5] === 'foe' && count($x[6]) === 1, 'of friends nobody knows, neither; and they are friends no more all the same', $x);
$x = $quietly(true, false);
check(array_slice($x, 1, 3) === [null, 0, false] && $x[4] !== '' && $x[5] === 'foe', 'nor of a treaty signed so lately that it is not in the books yet', $x);

echo "# a grudge is between the two of them\n";
$clean();
$who = array_map('intval', array_column($db->all('SELECT `userid` FROM `users` WHERE `user_level` <> 0 ORDER BY `userid` LIMIT 3'), 'userid'));
$three = implode(', ', $who);
$was = $db->all("SELECT `userid`, `gang`, `level`, `laston` FROM `users` WHERE `userid` IN ({$three})");
$db->exec("UPDATE `users` SET `gang` = ?, `level` = 120, `laston` = ? WHERE `userid` IN ({$three})", [$theirs, time()]);
$db->exec('UPDATE `gangs` SET `gangRESPECT` = 5000 WHERE `gangID` = ?', [$theirs]);
$boss = $one('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$a]);
$hit = function (bool $grudge) use ($db, $a, $b, $boss, $theirs, $one, $now): int {
    foreach (['gangwars', 'v4_wars', 'v4_war_asks'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    $db->exec("UPDATE `v4_resident_gangs` SET `foe` = 0, `foe_why` = '' WHERE `gang` = ?", [$a]);
    $db->exec('UPDATE `gangs` SET `gangRESPECT` = 5000 WHERE `gangID` IN (?, ?)', [$a, $b]);
    $grudge && uw_grudge($a, $b, $now);
    resident_as($db->row('SELECT * FROM `users` WHERE `userid` = ?', [$boss]), fn () => resident_gang_feud($a, $boss));
    return $one('SELECT COUNT(*) FROM `gangwars` WHERE `warDECLARER` = ? AND `warDECLARED` = ?', [$a, $theirs]);
};
for ($i = $n = 0; $i < 400 && $n === 0; $i++) {
    $n += $hit(false);
}
check($n === 1, 'now and then they start on a gang of players, as they always have');
for ($i = $n = 0; $i < 80; $i++) {
    $n += $hit(true);
}
check($n === 0, 'but one that was hurried by somebody else\'s doing is not a player\'s to bear', $n);
$says = fn (string $what): int => $one("SELECT COUNT(*) FROM `v4_power_log` WHERE `kind` = 'war' AND `gang` = ? AND `line` LIKE ?", [$a, "%{$what}%"]);
check($says('over bad blood between the two of them') > 0 && $says('to settle the last one') === 0, 'and it says what it is over: nobody has lost a war to anybody', $says('over bad blood'));
foreach (['gangwars', 'v4_wars'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}
foreach ($was as $u) {
    $db->exec('UPDATE `users` SET `gang` = ?, `level` = ?, `laston` = ? WHERE `userid` = ?', [$u['gang'], $u['level'], $u['laston'], $u['userid']]);
}
$clean();

echo "# what it says, and what it costs\n";
$bank = require 'engine/underworld/table.php';
$bad = [];
$src = file_get_contents('engine/mods/UnderworldTable.php') . file_get_contents('engine/underworld/table.php');
foreach ($bank as $key => $all) {
    foreach ($all as $l) {
        strlen($l) > 175 && $bad[] = $l;
    }
}
check(!$bad && preg_match('/[^\x00-\x7f]/', $src) === 0, 'plain letters, and no line too long for the Wire', $bad);
$turned = array_filter(array_keys($bank), fn (string $k): bool => str_starts_with($k, 'why_') && $k !== 'why_rot' && !isset($bank['turned_' . substr($k, 4)]));
check(!$turned, 'every reason has its words afterwards', $turned);
$db->exec('UPDATE `v4_uw_gangs` SET `next` = ?', [$now]);
$ms = $q = [];
for ($i = 0; $i < 60; $i++) {
    $x = uw_gang($G[$i % 6]);
    [$was, $t0] = [$db->num_queries, hrtime(true)];
    $GLOBALS['mcc_uw_think']['ties'][1]($x, $now + $i * 3000);
    $ms[] = (hrtime(true) - $t0) / 1e6;
    $q[] = $db->num_queries - $was;
}
sort($ms);
sort($q);
check($ms[30] < 25 && $q[30] <= 25, 'an ordinary turn is short: ' . round($ms[30], 1) . ' ms and ' . $q[30] . ' queries', [$ms, $q]);
check($one('SELECT `gangMONEY` FROM `gangs` WHERE `gangID` = ?', [$theirs]) === 4321, 'and the players\' gang has what it had');
echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
