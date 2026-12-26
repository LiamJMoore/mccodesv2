<?php
/**
 * LMCodes: residents one feature has hold of are left alone by the others: whoever is kept for a player, moved by an act, moved or called up by a war. For tests/v4/together.py.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
require __DIR__ . '/god_boot.php';
$city = $one('SELECT `home` FROM `v4_residents` WHERE `state` = 1 GROUP BY `home` ORDER BY COUNT(*) DESC LIMIT 1');
$free = array_map('intval', array_column($db->all('SELECT `r`.`userid` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 AND `r`.`home` = ? AND ' . MCC_FLOOD_FREE . '
    AND `u`.`gang` = 0 AND NOT EXISTS (SELECT 1 FROM `v4_firms` AS `f` WHERE `f`.`owner` = `r`.`userid`) ORDER BY `r`.`userid` LIMIT 4', [$city]), 'userid'));
$db->exec('DELETE FROM `v4_firm_staff` WHERE `userid` IN (' . implode(', ', $free) . ')');
$db->exec('DELETE FROM `v4_resident_hands` WHERE `userid` IN (' . implode(', ', $free) . ')');
$db->exec("UPDATE `users` SET `hospital` = 0, `jail` = 0, `location` = {$city} WHERE `userid` IN (" . implode(', ', $free) . ')');
check(count($free) === 4, 'four of them nobody has a claim on', $free);
[$kept, $moved, $fled, $any] = $free;
check(god_counted_on([$kept]) === null && count(act_town_may($free, true)) === 4, 'and everything may have them', [god_counted_on([$kept]), act_town_may($free, true)]);

$now = time();
$db->insert('v4_among_kept', ['resident' => $kept, 'userid' => 1, 'why' => 'first', 'until' => $now + 86400]);
$db->insert('v4_act_folk', ['act' => 9001, 'userid' => $moved, 'state' => 2, 'from_city' => $city, 'to_city' => $city, 'next' => $now + 86400]);
$db->insert('v4_nation_war_people', ['war' => 9001, 'userid' => $fled, 'kind' => 'r', 'side' => 'a', 'from_city' => $city, 'to_city' => $city, 'state' => 1, 'at' => $now, 'next' => $now + 86400]);

check(god_counted_on([$kept]) !== null && god_counted_on([$any]) === null, 'The Hand does no harm to somebody a player is in the middle of something with');
check(string_free([$kept, $any]) === [$any => 0] || array_keys(string_free([$kept, $any])) === [$any], 'and talks them into no gang in another city', string_free([$kept, $any]));
check(act_town_may($free, true) === [$moved, $any], 'an act moves neither them nor whom a war has moved, and may still send home whom it moved itself', act_town_may($free, true));
$can = array_map('intval', array_column($db->all('SELECT `r`.`userid` FROM `v4_residents` AS `r` WHERE `r`.`userid` IN (' . implode(', ', $free) . ') AND ' . act_unmoved_sql() . ' AND ' . nation_war_free() . ' ORDER BY `r`.`userid`'), 'userid'));
check($can === [$kept, $any], 'a war moves nobody an act or another war has moved', $can);

// who takes people in
$cities = array_keys(hall_state());
$w = ['id' => 9001, 'a' => $cities[0], 'b' => $cities[1], 'st' => ['gates' => array_fill_keys($cities, 1)]];
$hosts = nation_war_hosts($w, $cities[0]);
$host = (int)array_key_first($hosts);
$GLOBALS['set']['engine_acts'] = json_encode([$host => ['id' => 1, 'kind' => 'fire', 'stage' => 'burning', 'ends' => $now + 9]]);
check($host > 0 && !isset(nation_war_hosts($w, $cities[0])[$host]), 'a city that is on fire takes nobody in');
$wants = fn (): ?int => string_flood_wants(['level' => 99, 'temper' => 'kind', 'gang' => 0, 'userid' => $any, 'location' => $city, 'home' => $city, 'money' => 1000000, 'to_city' => 0, 'tried' => '', 'from_city' => $city], ['city' => $host, 'answer' => 'open', 'let' => 0, 'cap' => 50, 'quota' => 50, 'player' => 0, 'toll' => 0], ['min_level' => 0], ['min_level' => 0], [], 0);
check($wants() === null, 'and nobody runs from the water into it');
$GLOBALS['set']['engine_acts'] = json_encode([$host => ['id' => 1, 'kind' => 'gold', 'stage' => 'rush', 'ends' => $now + 9]]);
check(isset(nation_war_hosts($w, $cities[0])[$host]), 'one with gold in it does');
check($wants() !== null, 'and they may run there from the water');
$GLOBALS['set']['engine_acts'] = '';

// every door in the hub answers, and in few questions
$doors = $GLOBALS['mcc_god_doors'];
check(array_diff(['eye', 'acts', 'nations', 'under', 'bank'], array_keys($doors)) === [], 'every feature has its door in the room', array_keys($doors));
foreach ($doors as $key => $d) {
    $was = $db->num_queries;
    $said = isset($d['now']) ? ($d['now'])() : '';
    check(is_string($said) && is_file($d['page']) && $db->num_queries - $was <= 3, "the door of {$key} opens and says something short", [$said, $d['page'], $db->num_queries - $was]);
}
// who turned up is on the page of an act, but nobody who hides
$db->insert('v4_act_hands', ['act' => 9001, 'userid' => 2, 'day' => date('Y-m-d'), 'job' => 'dig', 'n' => 3]);
$named = fn (int $me): array => array_map(fn (array $r): int => (int)$r['userid'], act_hands_most(9001, $me));
check($named(3) === [2], 'who did a turn in an act is named', $named(3));
$db->exec('INSERT INTO `v4_heat` (`userid`, `low_until`) VALUES (2, ?) ON DUPLICATE KEY UPDATE `low_until` = VALUES(`low_until`)', [$now + 3600]);
check($named(3) === [] && $named(2) === [2], 'not while they are lying low, except to themselves', [$named(3), $named(2)]);

// what an administrator does to the world is in the staff log for administrators alone
$bad = [];
foreach (glob('engine/mods/{Acts,Nation,Strings,God,Harrow,Faith,Underworld,Economy}*.php', GLOB_BRACE) + [1000 => 'staff_acts.php', 'staff_nations.php', 'staff_strings.php', 'staff_god.php', 'staff_harrow.php', 'staff_under.php', 'staff_bank.php'] as $file) {
    preg_match_all('/(?<!function |\')staff_log\((.*)/', (string)file_get_contents($file), $m);
    foreach ($m[1] as $line) {
        preg_match('/^(?:\$\w+ \? |\(.*?\? )?[\'"]([^\'"{$]*)/', $line, $t);
        array_filter(MCC_STAFF_LOG_ABOVE, fn (string $b): bool => str_starts_with($t[1] ?? '', $b)) || $bad[] = [$file, $line];
    }
}
check($bad === [] && count(MCC_STAFF_LOG_ABOVE) > 5, 'every line of it begins as one that only administrators read', $bad);
check(isset(MCC_EYE_WHY['act']), 'the Eye knows what an act does to its numbers');
check(trim((string)file_get_contents($errors)) === '', 'nothing went wrong behind it', substr((string)file_get_contents($errors), 0, 500));
echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
