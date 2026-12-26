<?php
/**
 * LMCodes: whose turn it is in the underworld, what may be done to whom, and what the city is told.
 * tests/v4/underworld_core.py runs this against a fresh game:  php tests/v4/underworld_core_engine.php
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
require __DIR__ . '/underworld_base.php';
[$a, $b, $c, $small] = uw_test_city([[1, 14, 90000], [1, 12, 80000], [2, 10, 70000], [3, 5, 5000]]);
$now = time();
echo "# who is in it\n";
check(array_keys(uw_gangs(true)) === [$a, $b, $c], 'the big ones, the biggest first, and none that is too small', array_keys(uw_gangs()));
$g = uw_gang($a);
check($g['name'] === 'Pewter Row' && $g['members'] === 14 && $g['boss'] > 0 && $g['boss_name'] !== '' && $g['kitty'] === 90000, 'with what is worth knowing about each', $g);
check(uw_gang($small) === null, 'and nothing about the others');
echo "# whose turn it is\n";
$GLOBALS['mcc_uw_think'] = $GLOBALS['mcc_uw_clocks'] = [];
$db->exec('UPDATE `v4_uw_gangs` SET `next` = IF(`gang` = ?, ?, ?)', [$b, $now - 50, $now + 5000]);
$seen = [];
uw_think('second', 20, function (array $g) use (&$seen): bool { $seen[] = 'second'; return true; });
uw_think('first', 10, function (array $g) use (&$seen): bool { $seen[] = 'first' . $g['gang']; return false; });
uw_think('third', 30, function (array $g) use (&$seen): bool { $seen[] = 'third'; return true; });
check(uw_turn('under', $now) === "gang:{$b}:second" && $seen === ["first{$b}", 'second'], 'the gang that has waited longest thinks, in order, until something is done', $seen);
check(uw_next('under', $now) === null && uw_turn('under', $now) === '' && uw_turn('bureau', $now) === '', 'and then there is nothing to do');
uw_clock('tick', 600, function (array &$st, int $now): ?int { $st['n'] = ($st['n'] ?? 0) + 1; return $st['n'] === 2 ? $now + 50 : null; }, 'bureau');
check(uw_turn('bureau', $now) === 'clock:tick' && uw_next('bureau', $now + 599) === null && uw_turn('bureau', $now + 600) === 'clock:tick', 'a clock has its turn once in so many seconds');
check(uw_next('bureau', $now + 649) === null && uw_next('bureau', $now + 650) === ['clock', 'tick'] && uw_unpack($db->value("SELECT `st` FROM `v4_uw_marks` WHERE `key` = 'tick'")) === ['n' => 2], 'or when it says, and keeps what it wrote down');
uw_clock('bad', 600, function (array &$st, int $now): ?int { throw new RuntimeException('no'); }, 'bureau');
try {
    uw_turn('bureau', $now + 1);
} catch (RuntimeException) {
}
check(uw_next('bureau', $now + 2) === null, 'one that goes wrong waits its turn like the others');
// two at once: what the one saw as due is taken by the other before it has written its own name down (underworld_joined_engine.php does it with two real ones)
$src = (string)file_get_contents('engine/mods/Underworld.php');
check(preg_match_all('/SET `next` = \? WHERE `(?:key|gang)` = \? AND `next` <= \?\', \[[^;]+\]\) !== 1/', $src) === 2, 'a turn is taken in one step, and only by whoever finds it still there');
echo "# what may be done\n";
$db->exec('DELETE FROM `v4_pacts`');
check(uw_free([$a, $b]) === null, 'nobody is in the way');
$p = 3;
foreach ([
    'a player in it' => [['UPDATE `users` SET `gang` = ? WHERE `userid` = 3', [$a]], ['UPDATE `users` SET `gang` = 0 WHERE `userid` = 3', []]],
    'a player who has asked' => [["INSERT INTO `applications` (`appUSER`, `appGANG`, `appTEXT`) VALUES (3, ?, 'x')", [$a]], ['DELETE FROM `applications` WHERE `appUSER` = 3', []]],
] as $what => [$in, $out]) {
    $db->run(...$in);
    check(uw_free([$a, $b]) !== null && uw_free([$b, $c]) === null && uw_war($a, $b, 'over nothing') !== null, "{$what}: that gang is left alone, and no war", uw_free([$a, $b]));
    $db->run(...$out);
}
$theirs = $db->insert('gangs', ['gangNAME' => 'The Players', 'gangDESC' => '', 'gangPREF' => 'PL', 'gangPRESIDENT' => 3, 'gangVICEPRES' => 3, 'gangCAPACITY' => 5, 'gangRESPECT' => 100, 'gangAMENT' => '']);
check(uw_free([$theirs]) !== null && uw_free([$a, $theirs]) !== null && uw_free([]) !== null && uw_free([0]) !== null, 'a gang of players is nobody to do anything to');
$kitty = $db->value('SELECT `kitty` FROM `v4_resident_gangs` WHERE `gang` = ?', [$a]);
check(uw_kitty($a, -90001) === false && uw_kitty($a, -40000) && uw_kitty($a, 40000) && $db->value('SELECT `kitty` FROM `v4_resident_gangs` WHERE `gang` = ?', [$a]) == $kitty, 'a kitty is never less than empty');
check(uw_kitty($theirs, 100) === false, 'and a gang of players has none');
echo "# whom others have the care of\n";
[$x, $y, $z] = array_map('intval', array_column($db->all('SELECT `userid` FROM `users` WHERE `gang` = ? ORDER BY `userid` LIMIT 3', [$c]), 'userid'));
check(array_keys(uw_unasked([$x, $y, $z])) === [$x, $y, $z] && uw_unasked([]) === [] && uw_unasked([3]) === [], 'residents may be moved, and players never', uw_unasked([$x, $y, $z, 3]));
$db->run('INSERT INTO `v4_act_folk` (`act`, `userid`, `state`) VALUES (9001, ?, 1)', [$x]);
$db->run('INSERT INTO `v4_nation_war_people` (`war`, `userid`, `state`) VALUES (9001, ?, 1)', [$y]);
check(array_keys(uw_unasked([$x, $y, $z])) === [$z], 'but not whoever an act of God or a war between cities has away from home', uw_unasked([$x, $y, $z]));
$db->exec('DELETE FROM `v4_act_folk` WHERE `act` = 9001');
$db->exec('DELETE FROM `v4_nation_war_people` WHERE `war` = 9001');
$clout = fn (int $who): int => (int)$db->value('SELECT `clout` FROM `v4_resident_sway` WHERE `userid` = ?', [$who], 0);
$db->run('INSERT INTO `v4_resident_sway` (`userid`, `clout`) VALUES (?, 50) ON DUPLICATE KEY UPDATE `clout` = 50', [$x]);
uw_sway($x, 10);
$up = $clout($x);
foreach ([$x, 3] as $who) {
    $db->run('INSERT INTO `v4_hall_candidates` (`week`, `city`, `userid`) VALUES (?, 1, ?)', [turf_week(), $who]);
}
uw_sway($x, 10);
check($up === 60 && $clout($x) === 60, 'a good word is worth something, and nothing while they stand against a player', [$up, $clout($x)]);
uw_sway($x, -10);
check($clout($x) === 50, 'a bad one is always worth something');
$db->exec('DELETE FROM `v4_hall_candidates`');
$db->run('INSERT INTO `v4_king_patrons` (`climber`, `userid`) VALUES (?, 3)', [$x]);
uw_sway($x, -10);
check($clout($x) === 50, 'but not to somebody a player stands behind', $clout($x));
$db->run('DELETE FROM `v4_king_patrons` WHERE `climber` = ?', [$x]);
echo "# a war, and the book\n";
$seen = [];
$n = (int)$db->value('SELECT COUNT(*) FROM `v4_power_log`');
$why = uw_war($a, $b, 'over a lamp that was never returned');
check($why === null && (int)$db->value('SELECT COUNT(*) FROM `gangwars`') === 1, 'two of them go to war by the ordinary door', $why);
check(uw_war($a, $c, 'again') !== null, 'and one war is enough for anybody');
check((int)$db->value('SELECT COUNT(*) FROM `v4_power_log`') === $n + 1, 'the city hears of it once');
uw_note('plan', 'They mean to have the docks', ['gang' => $a, 'open' => 3]);
check((int)$db->value('SELECT COUNT(*) FROM `v4_power_log`') === $n + 1 && (int)$db->value("SELECT `open` FROM `v4_uw_log` WHERE `kind` = 'plan'") === 0, 'a plan is never told to anybody, whoever forgets');
echo "# gone\n";
uw_heard('gone', function (array $x) use (&$seen): void { $seen[] = $x['gang']; });
$db->exec('DELETE FROM `v4_resident_gangs` WHERE `gang` = ?', [$c]);
uw_roster($now);
check($seen === [$c] && uw_gang($c) === null, 'a gang that has gone is taken off, and the others are told', $seen);
// the one who tells them is stopped halfway: a lock that is not to be had is enough
$GLOBALS['mcc_uw_think'] = [];
uw_plan_start($b, 'name', [], $now);
$stop = true;
uw_heard('gone', function (array $x) use (&$stop): void { $stop && throw new RuntimeException('no'); });
array_unshift($GLOBALS['mcc_uw_heard']['gone'], array_pop($GLOBALS['mcc_uw_heard']['gone']));
$db->exec('DELETE FROM `v4_resident_gangs` WHERE `gang` = ?', [$b]);
try {
    uw_roster($now);
} catch (RuntimeException) {
}
$stop = false;
uw_roster($now);
check($db->value('SELECT 1 FROM `v4_uw_plans` WHERE `slot` = ?', [$b]) === null && uw_gang($b) === null, 'and if that goes wrong they are told the next time, and nothing of it stays for ever', uw_plan($b));
echo "# a place for whoever is bigger\n";
$made = [];
$make = function (int $members) use ($db, &$made): int {
    $made[] = $g = $db->insert('gangs', ['gangNAME' => 'Number ' . count($made), 'gangDESC' => '', 'gangPREF' => 'N', 'gangPRESIDENT' => 0, 'gangVICEPRES' => 0, 'gangCAPACITY' => 99, 'gangRESPECT' => 100, 'gangAMENT' => '']);
    $db->run('INSERT INTO `v4_resident_gangs` (`gang`, `city`, `members`, `charter`) VALUES (?, 1, ?, ?)', [$g, $members, 'n' . count($made)]);
    return $g;
};
$sized = fn (int $g, int $n) => $db->exec('UPDATE `v4_resident_gangs` SET `members` = ? WHERE `gang` = ?', [$n, $g]);
$db->exec('DELETE FROM `v4_uw_gangs`');
$sized($a, 14);
for ($i = 1; $i < MCC_UW_MOST; $i++) {
    $make($i === 1 ? 15 : 30);
}
uw_roster($now);
$new = $make(20);
uw_roster($now);
check(count(uw_gangs(true)) === MCC_UW_MOST && uw_gang($a) !== null && uw_gang($new) === null, 'every place is taken, and somebody who is a little bigger waits');
$sized($new, 21);
$busy = [
    'a file' => ["INSERT INTO `v4_uw_cases` (`slot`, `gang`, `began`, `next`, `st`) VALUES (?, ?, 1, 1, '[]')", [$a, $a], 'DELETE FROM `v4_uw_cases`'],
    'a truce' => ["INSERT INTO `v4_uw_ties` (`a`, `b`, `kind`, `until`) VALUES (?, ?, 'truce', 4000000000)", [$a, $new], 'DELETE FROM `v4_uw_ties`'],
    'a war' => ['INSERT INTO `gangwars` (`warDECLARER`, `warDECLARED`, `warTIME`) VALUES (?, ?, 1)', [$new, $a], 'DELETE FROM `gangwars`'],
    'a chair at the table' => ["INSERT INTO `v4_uw_tables` (`slot`, `began`, `due`, `st`) VALUES ('on', 1, 1, ?)", [uw_pack(['who' => 'x', 'in' => [$a => ['name' => 'x', 'said' => 'comes', 'why' => '']]])], 'DELETE FROM `v4_uw_tables`'],
    'a city of its own' => ["INSERT INTO `v4_uw_marks` (`key`, `next`, `st`) VALUES ('city', 0, ?)", [uw_pack(['cities' => [1 => ['g' => $a, 'from' => 1, 'ruled' => 1]]])], "DELETE FROM `v4_uw_marks` WHERE `key` = 'city'"],
];
$db->exec("DELETE FROM `v4_uw_marks` WHERE `key` = 'city'");
foreach ($busy as $what => [$in, $with, $out]) {
    $db->run($in, $with);
    uw_roster($now);
    check(uw_gang($a) !== null && uw_gang($new) === null, "nobody is asked to make room in the middle of {$what}");
    $db->exec($out);
}
uw_plan_start($a, 'name', [], $now);
$other = $make(40);
$seen = [];
uw_roster($now);
check(uw_gang($a) === null && uw_gang($other) !== null && uw_gang($new) === null && $seen === [$a] && count(uw_gangs()) === MCC_UW_MOST, 'the biggest of those outside has the place of the smallest inside, one at a time, and the others are told', [$seen, array_keys(uw_gangs())]);
check($db->value('SELECT 1 FROM `v4_uw_plans` WHERE `slot` = ?', [$a]) === null && $db->value('SELECT 1 FROM `v4_resident_gangs` WHERE `gang` = ?', [$a]) !== null, 'who goes wants nothing any more, and is a gang like any other');
$sized($a, 6);
$sized($made[0], 7);
$sized($new, 9);
uw_roster($now);
check(uw_gang($made[0]) !== null && uw_gang($new) === null, 'one or two people more are no reason to change places');
$sized($new, 10);
uw_roster($now);
check(uw_gang($made[0]) === null && uw_gang($new) !== null, 'and one with too few people makes room for one that has enough');
echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
