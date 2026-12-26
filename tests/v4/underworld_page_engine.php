<?php
/**
 * LMCodes: an underworld with something of everything going on in it, for the page of it to be looked at (tests/v4/underworld_page.py):  php tests/v4/underworld_page_engine.php
 * Nothing in it is left to chance. Whatever is a secret has the word ZEBRA in it, so that it can be looked for. Prints the numbers of what it made, as JSON.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
require __DIR__ . '/underworld_base.php';
$now = time();
$GLOBALS['mcc_uw_think'] = [];
$big = [[1, 22, 90000], [1, 14, 80000], [2, 13, 70000], [2, 12, 60000], [3, 11, 50000], [4, 10, 40000], [5, 10, 40000], [6, 9, 40000], [8, 9, 40000], [9, 8, 40000]];
$G = uw_test_city($big);
foreach (['v4_pacts', 'v4_big_covers', 'gangwars', 'v4_wars', 'v3_turf', 'v4_uw_log', 'v4_uw_ties', 'v4_uw_marks'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}
// two gangs of players: one that is anybody's, and one that player1 is in
$theirs = $db->insert('gangs', ['gangNAME' => 'The <i>Other</i> Players', 'gangDESC' => '', 'gangPREF' => 'OP', 'gangPRESIDENT' => 4, 'gangVICEPRES' => 4, 'gangCAPACITY' => 5, 'gangRESPECT' => 100, 'gangAMENT' => '', 'gangMONEY' => 4321]);
$ours = $db->insert('gangs', ['gangNAME' => 'Player One and Sons', 'gangDESC' => '', 'gangPREF' => 'P1', 'gangPRESIDENT' => 2, 'gangVICEPRES' => 2, 'gangCAPACITY' => 5, 'gangRESPECT' => 100, 'gangAMENT' => '', 'gangMONEY' => 4321]);
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 4', [$theirs]);
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 2', [$ours]);
$turf = fn (int $city, int $gang, int $points) => $db->insert('v3_turf', ['city' => $city, 'gang' => $gang, 'week' => turf_week($now), 'points' => $points]);
foreach ([[1, [[0, 540], [1, 460]]], [2, [[2, 610], [3, 300], [4, 90]]], [3, [[4, 900], [2, 40]]], [4, [[5, 400], [0, 380]]], [5, [[6, 700], [5, 100]]], [6, [[7, 300], [2, 290]]], [7, [[0, 800], [8, 200]]], [8, [[8, 500], [9, 250]]], [9, [[9, 410], [6, 390]]], [10, [[0, 700], [1, 300]]]] as [$city, $all]) {
    foreach ($all as [$g, $n]) {
        $turf($city, $G[$g], $n);
    }
}
$turf(11, $ours, 300);
$turf(11, $theirs, 200);
$turf(12, $theirs, 900);
// one of them has a whole city, and the others pay to be left alone in it. In another they have put their heads together
$db->insert('v4_uw_marks', ['key' => 'city', 'next' => $now + 90000, 'st' => uw_pack(['cities' => [3 => ['g' => $G[4], 'from' => $now - 9 * 86400, 'ruled' => $now - 6 * 86400, 'bad' => 0, 'ours' => true, 'how' => 'pay', 'how_at' => $now - 86400, 'next' => $now + 86400, 'with' => [$G[2], $G[3]]]]])]);
// shops, and whom they pay
$owners = array_map('intval', array_column($db->all('SELECT `r`.`userid` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 ORDER BY `r`.`userid`'), 'userid'));
firm_world();
$pays = [1 => [0, 0, 0, 0, 0, 1, 1, 1], 2 => [2, 2, 2, 3], 3 => [4, 4, 4, 4, 2], 4 => [5, 0], 5 => [6], 6 => [7, 7]];
$said = ['Whistle', 'Crooked Lamp', 'Brass Kettle', 'Two Left Boots', 'Halfway', 'Paper Moon', 'Old Rope', 'Blue Door', 'Tin Whale', 'Sunday Best', 'Fourth Bell'];
$n = 0;
foreach ($pays as $city => $to) {
    foreach ($to as $g) {
        $o = $owners[$n];
        $kind = ['garage', 'laundry', 'press'][$n % 3];
        $db->exec('UPDATE `users` SET `level` = 40, `money` = 9000000, `location` = ? WHERE `userid` = ?', [$city, $o]);
        $f = firm_open($o, $kind, $said[$n % 11] . ($n >= 11 ? ' and Daughters' : '') . ' ' . ['Garage', 'Laundry', 'Press'][$n % 3]);
        is_array($f) || exit("no shop: {$f}");
        $db->exec('UPDATE `v4_firms` SET `npc` = 1 WHERE `id` = ?', [$f['id']]);
        $db->exec('UPDATE `users` SET `money` = 500 WHERE `userid` = ?', [$o]);
        $db->insert('v4_big_covers', ['firm' => $f['id'], 'gang' => $G[$g], 'city' => $city, 'rate' => 5, 'since' => $now - 86400, 'next' => $now + 86400]);
        $n++;
    }
}
// what they want, with a reason that is nobody's business, and how the bosses sit
foreach ([[0, 'city', 1, 0], [1, 'revenge', 0, 0], [2, 'name', 0, 3], [3, 'chair', 0, 2]] as [$g, $aim, $target, $stage]) {
    $db->insert('v4_uw_plans', ['slot' => $G[$g], 'gang' => $G[$g], 'aim' => $aim, 'city' => 2, 'target' => $G[$target], 'stage' => $stage, 'score' => 50, 'began' => $now - 86400, 'due' => $now + 86400, 'why' => 'ZEBRA has it coming', 'st' => uw_pack(['hist' => [[$now, 'ZEBRA was seen']]])]);
}
foreach ([92, 74, 55, 31, 8, 66, 66, 66, 66, 66] as $i => $grip) {
    uw_gang_set($G[$i], ['grip' => $grip, 'next' => $now + 90000]);
}
// friends with a paper and without one, a paper nobody is to know of, two who do not speak, a truce, and one who means to go back on it
$paper = fn (int $a, int $b, int $hidden): int => $db->insert('v4_pacts', ['a' => $G[$a], 'b' => $G[$b], 'a_name' => 'x', 'b_name' => 'y', 'by_a' => 1, 'state' => 'on', 'terms' => '{"war":1}', 'hidden' => $hidden, 'length' => 28, 'offered' => $now, 'signed' => $now, 'ends' => $now + 28 * 86400]);
$tie = fn (int $a, int $b, string $kind, int $trust, int $pact = 0, int $until = 0, int $turn = 0) => $db->insert('v4_uw_ties', ['a' => min($G[$a], $G[$b]), 'b' => max($G[$a], $G[$b]), 'kind' => $kind, 'trust' => $trust, 'pact' => $pact, 'since' => $now - 3 * 86400, 'until' => $until, 'turn' => $turn, 'turn_at' => $turn ? $now + 86400 : 0, 'why' => 'ZEBRA and a hat']);
$tie(0, 2, 'friend', 70, $paper(0, 2, 0), 0, $G[2]);
$tie(1, 3, 'friend', 60);
$tie(5, 9, 'friend', 60, $paper(5, 9, 1));
$tie(0, 1, 'foe', -80);
$tie(2, 3, 'foe', -60);
$tie(6, 7, 'truce', 0, 0, $now + 9 * 86400);
$tie(7, 8, 'truce', 0, 0, $now - 60);
$tie(4, 6, 'cold', -30);
$war = function (int $a, int $b, int $x, int $y) use ($db, $now): void {
    $id = $db->insert('gangwars', ['warDECLARER' => $a, 'warDECLARED' => $b, 'warTIME' => $now - 86400]);
    $db->insert('v4_wars', ['id' => $id, 'a' => $a, 'b' => $b, 'a_name' => 'x', 'b_name' => 'y', 'started' => $now - 86400, 'ends' => $now + 5 * 86400, 'a_score' => $x, 'b_score' => $y]);
};
$war($G[0], $G[1], 17, 9);
$war($G[8], $G[9], 4, 4);
$war($theirs, $ours, 1, 2);
// a table, half way through being asked to
$elder = $owners[count($owners) - 1];
$who = resident_plain((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$elder]));
$in = [];
foreach ([[0, 'comes'], [1, 'comes'], [2, 'stays'], [3, 'asked'], [8, 'comes']] as [$g, $word]) {
    $in[$G[$g]] = ['name' => uw_name($G[$g]), 'said' => $word, 'why' => ''];
}
$db->insert('v4_uw_tables', ['slot' => 'on', 'elder' => $elder, 'city' => 1, 'began' => $now - 7200, 'due' => $now + 86400, 'why' => 'ZEBRA sent for it', 'st' => uw_pack(['who' => $who, 'place' => 'the room over the barber', 'stage' => 'ask', 'in' => $in, 'days' => 7, 'purses' => [[$G[0], $G[1], 8765]],
    'lines' => [[$now - 7200, "{$who} has asked five gangs to a table in the room over the barber."], [$now - 3600, uw_name($G[2]) . ' will not come to the table: they have a cold.']]])]);
$db->insert('v4_uw_tables', ['elder' => $elder, 'city' => 2, 'began' => $now - 20 * 86400, 'due' => $now, 'ended' => $now - 19 * 86400, 'how' => 'broke', 'why' => 'ZEBRA', 'st' => uw_pack(['who' => $who, 'place' => 'a cafe', 'stage' => 'end', 'in' => $in, 'lines' => [[$now - 19 * 86400, 'The table in Saltgate broke up over the seating.']]])]);
// the bureau: a trial, a file, a warrant, and one that is over
uw_bureau_found($now) || exit('no bureau');
$file = function (int $g, string $stage, array $st, int $days) use ($db, $G, $now): int {
    $no = uw_case_open($G[$g], $now, 'ZEBRA told them');
    $no === null || exit("no file: {$no}");
    $c = uw_case($G[$g]);
    $db->exec('UPDATE `v4_uw_cases` SET `stage` = ?, `began` = ?, `next` = ?, `evidence` = 61, `st` = ? WHERE `id` = ?', [$stage, $now - $days * 86400, $now + 86400, uw_pack($st + ['why' => 'ZEBRA told them', 'pieces' => [uw_bureau_piece('job', 9, 'The Whistle Garage was robbed', 'the Whistle Garage', 5, true, $now - 86400), uw_bureau_piece('ear', 12, 'ZEBRA talked', '', 0, false, $now)],
        'hist' => [[$now - $days * 86400, 'A file was opened.', 1], [$now - 7000, 'ZEBRA had an envelope', 0]]]), $c['id']]);
    return $c['id'];
};
$jury = array_map(fn (int $id): array => ['id' => $id, 'name' => resident_plain((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$id])), 'paid' => $id === $owners[30] ? 500 : 0], array_slice($owners, 30, 7));
$boss = uw_gang($G[5]);
$trial = $file(5, 'trial', ['charges' => ['the robbery of the Whistle Garage', 'a war with Lantern Row', 'keeping the police waiting at the door'], 'boss' => $boss['boss'], 'boss_name' => $boss['boss_name'], 'jury' => $jury, 'day' => 2, 'days' => 3], 9);
$asks = $file(6, 'build', [], 5);
$warrant = $file(7, 'warrant', [], 12);
$db->insert('v4_uw_cases', ['gang' => $G[9], 'name' => 'Operation Damp Biscuit', 'cop' => 1, 'city' => 9, 'stage' => 'closed', 'began' => $now - 30 * 86400, 'next' => 0, 'ended' => $now - 2 * 86400, 'how' => 'acquitted', 'st' => uw_pack(['votes' => [3, 4], 'hist' => [[$now - 2 * 86400, 'Not guilty, four to three.', 1]]])]);
$cops = array_keys(uw_cops());
$db->exec('UPDATE `v4_uw_cops` SET `bent` = ?, `purse` = 7654, `won` = 2 WHERE `id` = ?', [$G[7], $cops[1]]);
$db->insert('v4_uw_ears', ['userid' => $owners[40], 'gang' => $G[1], 'kind' => 'law', 'since' => $now, 'until' => $now + 86400]);
// the cells
foreach ([[1, 'the Chapel Landing', $owners[45], 0, 7], [2, 'the Laundry', (int)$db->value('SELECT MIN(`userid`) FROM `users` WHERE `gang` = ?', [$G[0]]), $G[0], 3], [3, 'Cold Row', 0, 0, 1]] as [$id, $name, $by, $g, $heads]) {
    $db->run('INSERT INTO `v4_uw_wings` (`id`, `name`, `boss`, `gang`, `heads`, `since`, `st`) VALUES (?, ?, ?, ?, ?, ?, ?)', [$id, $name, $by, $g, $heads, $now - 4 * 86400, uw_pack(['hold' => 60])]);
}
// and what has been said: seventy lines the city was told, and a few that it was not
$db->exec('DELETE FROM `v4_uw_log`');
for ($i = 0; $i < 70; $i++) {
    [$a, $b] = [$G[$i % 10], $G[($i + 3) % 10]];
    $db->insert('v4_uw_log', ['at' => $now - 5 * 3600 * (70 - $i), 'kind' => ['war', 'city', 'wing'][$i % 3], 'line' => uw_name($a) . [' have been seen carrying a piano past ', ' would like it known that they never met ', ' have sent a wreath to '][$i % 3] . uw_name($b) . ". That is number {$i}.", 'open' => 1 + (int)($i % 5 === 0) + (int)($i % 15 === 0), 'gang' => $a, 'other' => $b, 'city' => 1 + $i % 9, 'staff' => $i === 69 ? 1 : 0]);
}
foreach (['tell', 'plan', 'turn', 'ear', 'bent', 'hand', 'levy'] as $kind) {
    uw_note($kind, "ZEBRA {$kind}", ['gang' => $G[0], 'open' => $kind === 'levy' ? 0 : 3]);
}
echo json_encode(['g' => $G, 'theirs' => $theirs, 'ours' => $ours, 'trial' => $trial, 'asks' => $asks, 'warrant' => $warrant, 'cop' => $cops[1], 'boss' => $boss['boss_name'], 'elder' => $who]);
