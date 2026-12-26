<?php
/**
 * LMCodes: The Hand, two of them at a time (engine/mods/GodPairs.php): who may be brought together and what as, a courtship from the first evening to the ring and to nothing, friends and what they do for each other, a feud made
 * and fought out, who is left alone, and what a step costs. For a fresh game: php tests/v4/god_pairs_engine.php
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
require __DIR__ . '/god_boot.php';
$start = time();
$now = $start;
$db->exec("UPDATE `v4_residents` SET `temper` = 'cold', `rival` = 0");
$db->exec('DELETE FROM `v4_resident_ties`');
foreach ($ids as $n) {
    life_of($n);
}
$db->exec("UPDATE `v4_lives` SET `sweet` = 0, `spouse` = 0, `warmth` = 0, `met` = 0, `wed` = 0, `house` = 0, `heir` = 0, `kin` = '', `parent` = 0");
$db->exec('DELETE FROM `v4_great`');
$db->exec('DELETE FROM `v4_great_ties`');
$life = fn (int $n): array => $db->row('SELECT * FROM `v4_lives` WHERE `userid` = ?', [$n]);
/** A house of their own, under a name nobody else has. */
$found = function (int $n) use ($db): int {
    $db->exec('UPDATE `v4_lives` SET `last` = ? WHERE `userid` = ?', ['Zz' . strtr((string)$n, '0123456789', 'abcdefghij'), $n]);
    return great_found($n);
};
$user = fn (int $n): array => $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$n]);
$rival = fn (int $n): int => $one('SELECT `rival` FROM `v4_residents` WHERE `userid` = ?', [$n]);
$clout = fn (int $n): int => sway_of($n);
$tie = fn (int $a, int $b): ?array => $db->row('SELECT * FROM `v4_resident_ties` WHERE `a` = ? AND `b` = ?', [min($a, $b), max($a, $b)]);
$ours = '`kind` IN (\'start\', \'evening\', \'wait\', \'wed\', \'end\', \'fight\', \'house\', \'mate\', \'jilt\', \'love\', \'peace\', \'quiet\')';      // the rest is what others make of it (GodRipples.php)
$beats = fn (int $act): array => array_column($db->all("SELECT `kind` FROM `v4_god_beats` WHERE `act` = ? AND {$ours} ORDER BY `id`", [$act]), 'kind');
$lines = fn (int $act): string => implode("\n", array_column($db->all('SELECT `line` FROM `v4_god_beats` WHERE `act` = ? ORDER BY `id`', [$act]), 'line'));
$well = fn (int ...$who): int => $db->exec('UPDATE `users` SET `hp` = `maxhp`, `energy` = `maxenergy`, `hospital` = 0, `jail` = 0 WHERE `userid` IN (' . implode(',', $who) . ')');
$plan = fn (string $k, int $a, int $b): array => god_plan($k, god_args($a, $b));
$stop = function (int $act): void {
    god_get($act)['ended'] === 0 && god_stop($act);
};
/** The one step of one story, as the frame takes it. */
$step = function (int $act, int $now) use ($db): void {
    $db->exec('UPDATE `v4_god_acts` SET `next` = ? WHERE `id` = ? AND `ended` = 0', [$now, $act]);
    $db->transaction(fn () => god_go_on($act, $now));
};
/** The same story again, as if the last had been long ago. */
$rested = fn () => $db->exec('UPDATE `v4_god_acts` SET `began` = `began` - 5000000 WHERE `ended` > 0');
// people of city 1 who are nobody in particular, by what can come of them
$free = array_values(array_filter(array_slice($ids, 50, 110), fn (int $n): bool => !in_array($n, [$ids[60]], true) && $user($n)['level'] == 45));
$row = fn (int $n): array => $life($n) + ['gender' => $user($n)['gender']];
$rows = [];
foreach ($free as $n) {
    $rows[$n] = $row($n);
}
$taken = [];
/** Two who are in nothing yet, and could marry, or never could. */
$pair = function (bool $could) use ($free, &$rows, &$taken): array {
    foreach ($free as $a) {
        foreach ($free as $b) {
            if ($a < $b && !isset($taken[$a]) && !isset($taken[$b]) && life_could($rows[$a], $rows[$b]) === $could && $rows[$a]['last'] !== $rows[$b]['last'] && ($could || (!life_marries($a) && life_marries($b)))) {
                $taken[$a] = $taken[$b] = true;
                return [$a, $b];
            }
        }
    }
    throw new RuntimeException('nobody left');
};
$single = function () use ($free, &$taken): int {
    foreach ($free as $a) {
        if (!isset($taken[$a])) {
            $taken[$a] = true;
            return $a;
        }
    }
    throw new RuntimeException('nobody left');
};

echo "\n# the words\n";
$bad = [];
foreach (god_words('pairs') as $k => $all) {
    foreach ($all as $l) {
        if (strlen($l) > 190 || preg_match('/[^\x20-\x7e]/', $l) || str_ends_with(str_replace('{warm}', '.', $l), '.') === str_starts_with($k, 'pub_') || preg_match('/\b(staff|admin|god|hand|chosen|player)\b/i', $l)) {
            $bad[] = [$k, $l];
        }
    }
    count($all) >= 4 || $bad[] = $k;
}
check($bad === [], 'four ways at least to say anything, short and plain, and nothing in them gives it away', $bad);
preg_match_all("/god_pair_say\\([^;]*?'([a-z_0-9]+)', \\\$two/", (string)file_get_contents('engine/mods/GodPairs.php'), $m);
check(array_diff($m[1], array_keys(god_words('pairs'))) === [], 'every line that is asked for is there', array_diff($m[1], array_keys(god_words('pairs'))));

echo "\n# who can be asked\n";
[$a, $b] = $pair(true);
foreach (['match', 'against'] as $k) {
    check(!god_do($k, $a, 1, 0)['ok'] && !god_do($k, $a, 1, $a)['ok'] && !god_do($k, $a, 1, 2)['ok'] && !god_do($k, 2, 1, $a)['ok'] && !god_do($k, $a, 1, 99999999)['ok'], "{$k}: it takes two, both of them residents");
    $db->exec("UPDATE `settings` SET `conf_value` = '1' WHERE `conf_name` = 'resident_paused'");
    $set['resident_paused'] = '1';
    check(!god_do($k, $a, 1, $b)['ok'], "{$k}: not while they are paused");
    $db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
    $set['resident_paused'] = '0';
}
check(!god_do('against', $a, 1, $ids[48])['ok'] && !god_do('against', $ids[48], 1, $a)['ok'], 'nobody is set against somebody a player employs, or the other way round');
check(!god_do('against', $ids[1], 1, $ids[2])['ok'], 'nor two of one gang');
$db->exec('UPDATE `v4_lives` SET `spouse` = ? WHERE `userid` = ?', [$ids[300], $b]);
$no = god_do('match', $a, 1, $b);
check(!$no['ok'] && str_contains($no['why'], 'is married'), 'the married are not brought together with anybody', $no);
$db->exec('UPDATE `v4_lives` SET `spouse` = 0 WHERE `userid` = ?', [$b]);
check($one('SELECT COUNT(*) FROM `v4_god_acts`') === 0, 'and none of that left a story');

echo "\n# who it could be\n";
$db->seen = [];
$got = god_pair_ideas($a);
check(count($db->seen) <= 2 && count($got) === 8 && !isset($got[$a]), 'eight, in two queries', [count($db->seen), $got]);
check(array_filter(array_keys($got), fn (int $n): bool => !life_could($row($a), $row($n)) || $user($n)['location'] != 1) === [], 'and it could be every one of them');
check(array_filter(array_keys($got), fn (int $n): bool => god_pair_way($x = god_args($a, $n), god_pair_lives($x))[0] !== 'wed') === [], 'as the room will say');
$never = array_values(array_filter($free, fn (int $n): bool => !life_marries($n)))[0];
check(god_pair_ideas($never) === [] && god_pair_ideas(2) === [] && god_foe_ideas(2) === [], 'none for somebody who is not the marrying kind, or a player');
$wrong = [];
foreach (array_slice($free, 0, 40) as $n) {
    foreach (god_pair_ideas($n) as $o => $name) {
        life_could($row($n), $row($o)) || $wrong[] = [$n, $o];
    }
}
check($wrong === [], 'nor a wrong one for any of forty', $wrong);
$db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` = ?', [$ids[150], $ids[3]]);
$db->seen = [];
$got = god_foe_ideas($ids[3]);
check(count($db->seen) <= 2 && count($got) === 8 && array_key_first($got) === $ids[150] && !array_intersect(array_keys($got), [...array_slice($ids, 0, 8), $ids[48]]), 'eight to fall out with, the one they cannot stand first, and nobody of their own gang', $got);
check(array_filter(array_keys($got), fn (int $n): bool => god_bar('against', god_args($ids[3], $n)) !== null) === [], 'and it can be any of them');
$db->seen = null;
$db->exec('UPDATE `v4_residents` SET `rival` = 0');

echo "\n# walking out, up to the ring\n";
$c = $single();
$db->exec('UPDATE `v4_lives` SET `sweet` = IF(`userid` = ?, ?, ?), `warmth` = 2, `met` = ? WHERE `userid` IN (?, ?)', [$a, $c, $a, $now, $a, $c]);
$db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` = ?', [$a, $b]);
$p = $plan('match', $a, $b);
$says = implode("\n", $p['lines']);
check($p['why'] === null && str_starts_with($says, 'A COUPLE') && str_contains($says, 'SOMEBODY IS LEFT') && str_contains($says, god_pair_name($user($c))) && str_contains($says, 'cannot stand each other'), 'the plan says that it is a couple, and who is left for it', $says);
check((int)$life($a)['sweet'] === $c, 'and changes nothing');
$did = god_do('match', $a, 1, $b);
check($did['ok'], 'they walk out', $did);
$act = $did['id'];
check([(int)$life($a)['sweet'], (int)$life($b)['sweet'], (int)$life($a)['warmth'], (int)$life($b)['warmth']] === [$b, $a, 1, 1], 'both sides of it are written', [$life($a), $life($b)]);
check((int)$life($c)['sweet'] === 0 && $rival($c) === $b && $rival($b) === 0, 'whoever was left knows whom to blame, and the two have nothing against each other');
check($beats($act) === ['jilt', 'jilt', 'start'], 'and the room has heard', $lines($act));
check(!god_do('match', $b, 1, $a)['ok'] && !god_do('match', $c, 1, $a)['ok'] && !god_do('against', $a, 1, $b)['ok'], 'no second story on top of it, from either side');
$n0 = 1;
while (array_filter(range($n0 + 1, $n0 + 6), fn (int $n): bool => god_pair_sour($act, $n, 'cold', 'cold'))) {
    $n0++;
}
$db->exec('UPDATE `v4_god_acts` SET `st` = ? WHERE `id` = ?', [firm_pack(['n' => $n0] + god_get($act)['st']), $act]);      // from an evening after which none goes wrong
$db->exec('UPDATE `users` SET `location` = 2 WHERE `userid` = ?', [$b]);
$end = 0;
for ($t = $now; $t < $now + 12 * 86400 && god_get($act)['ended'] === 0; $t += 3600) {
    $turn($t);
    (int)$life($a)['spouse'] === $b && $end = $end ?: $t;
}
check((int)$life($a)['spouse'] === $b && (int)$life($b)['spouse'] === $a && $end >= $now + 4 * MCC_LIFE_MEET, 'married, and not before four evenings and the time between them', [($end - $now) / 86400, $lines($act)]);
check($user($a)['location'] === $user($b)['location'] && $one("SELECT COUNT(*) FROM `v4_travellers` WHERE `userid` IN (?, ?)", [$a, $b]) > 0, 'one of them took the train for it');
check(array_count_values($beats($act))['evening'] === 3 && in_array('wed', $beats($act), true) && array_count_values($beats($act))['jilt'] === 3, 'told an evening at a time, and who was left is not forgotten', $lines($act));
check($one("SELECT COUNT(*) FROM `v4_resident_news` WHERE `kind` = 'wed' AND `a` = ? AND `b` = ?", [$a, $b]) === 1 && $one("SELECT COUNT(*) FROM `v4_life_lines` WHERE `kind` = 'wed' AND `userid` IN (?, ?)", [$a, $b]) === 2, 'the city hears it once');
check(god_get($act)['how'] === 'over' && god_get($act)['ended'] > 0 && firm_unpack_st((string)$db->value('SELECT `pic_now` FROM `v4_god_acts` WHERE `id` = ?', [$act]))['spouse'] === $b, 'the story is over by itself, and has how they stand', god_get($act));
echo preg_replace('/^/m', '      | ', $lines($act)) . "\n";
check(!god_do('match', $a, 1, $b)['ok'], 'there is nothing left to bring together');

echo "\n# or to nothing\n";
[$a, $b] = $pair(true);
$db->exec("UPDATE `v4_residents` SET `temper` = 'hot' WHERE `userid` IN (?, ?)", [$a, $b]);
$act = god_do('match', $a, 1, $b)['id'];
for ($n = 1; !god_pair_sour($act, $n + 1, 'hot', 'hot'); $n++);
$db->exec('UPDATE `v4_god_acts` SET `st` = ? WHERE `id` = ?', [firm_pack(['n' => $n] + god_get($act)['st']), $act]);
$db->exec('UPDATE `v4_lives` SET `met` = `met` - 70000 WHERE `userid` IN (?, ?)', [$a, $b]);
$st = god_get($act)['st'];
$db->exec('UPDATE `v4_god_acts` SET `st` = ? WHERE `id` = ?', [firm_pack(['met' => $st['met'] - 70000] + $st), $act]);
$step($act, $now);
check((int)$life($a)['sweet'] === 0 && (int)$life($b)['sweet'] === 0 && array_slice($beats($act), -1) === ['end'] && god_get($act)['ends'] <= $now + 86400, 'one bad evening too many, and it is off', $lines($act));
$days($act, $now);
check(god_get($act)['ended'] > 0 && count($beats($act)) === 2, 'and nothing is added to it', $lines($act));
$rested();
foreach (['feud', 'war', 'other', 'drift'] as $how) {
    [$a, $b] = $pair(true);
    $act = god_do('match', $a, 1, $b)['id'];
    if ($how === 'feud') {
        $db->insert('v4_resident_ties', ['a' => min($a, $b), 'b' => max($a, $b), 'kind' => 'feud', 'at' => $now]);
    } elseif ($how === 'war') {
        $db->exec('UPDATE `users` SET `gang` = IF(`userid` = ?, ?, ?) WHERE `userid` IN (?, ?)', [$a, $A, $B, $a, $b]);
        $war = $db->insert('gangwars', ['warDECLARER' => $A, 'warDECLARED' => $B, 'warTIME' => $now]);
    } elseif ($how === 'other') {
        $db->exec('UPDATE `v4_lives` SET `sweet` = 0, `spouse` = ? WHERE `userid` = ?', [$ids[301], $b]);
        $db->exec('UPDATE `v4_lives` SET `sweet` = 0 WHERE `userid` = ?', [$a]);
    } else {
        life_apart($a);
    }
    $step($act, $now + 3600);
    $said = (string)$db->value('SELECT `line` FROM `v4_god_beats` WHERE `act` = ? ORDER BY `id` DESC LIMIT 1', [$act]);
    $x = god_args($a, $b);
    $want = array_map(fn (string $l): string => strtr($l, ['{x}' => god_pair_name($user($b)), '{y}' => god_pair_name($user($a))] + ['{a}' => god_pair_name($user($a)), '{b}' => god_pair_name($user($b))]), god_words('pairs')["end_{$how}"]);
    check(in_array($said, $want, true) && (int)$life($a)['sweet'] === 0 && god_get($act)['st']['p'] === 'done', "{$how}: it ends, for that and no other reason", [$said, $want]);
    if ($how === 'war') {
        check(god_pair_way($x, god_pair_lives($x))[0] === 'mates', 'and with the war on they could only be friends');
        $db->exec('DELETE FROM `gangwars` WHERE `warID` = ?', [$war]);
        $db->exec('UPDATE `users` SET `gang` = 0 WHERE `userid` IN (?, ?)', [$a, $b]);
    }
    $stop($act);
}
$db->exec('DELETE FROM `v4_resident_ties`');
[$a, $b] = $pair(true);
$act = god_do('match', $a, 1, $b)['id'];
check(god_stop($act) === null && (int)$life($a)['sweet'] === $b && array_slice($beats($act), -1) === ['end'], 'let go of early, they go on without anybody', $lines($act));
$rested();
$did = god_do('match', $a, 1, $b);
check($did['ok'] && str_contains($lines($did['id']), god_pair_name($user($a))) && (int)$life($a)['warmth'] === 1, 'and can be helped again, from where they are', $did);
$db->exec('UPDATE `users` SET `hospital` = 90 WHERE `userid` = ?', [$b]);
$step($did['id'], $now + MCC_LIFE_MEET + 60);
$step($did['id'], $now + MCC_LIFE_MEET + 120);
check((int)$life($a)['warmth'] === 1 && array_count_values($beats($did['id']))['wait'] === 1, 'nobody is walked out with from a hospital bed, and it is said once', $lines($did['id']));
resident_depart($b);
$turn($now + 2 * 86400);
check($one('SELECT `state` FROM `v4_residents` WHERE `userid` = ?', [$b]) === 0 && god_get($did['id'])['st']['p'] === 'done' && (int)$life($a)['sweet'] === 0, 'the other one leaves the city, and it ends', $lines($did['id']));
$days($did['id'], $now + 2 * 86400);
check(god_get($did['id'])['ended'] > 0, 'all of it');
[$a, $b] = $pair(true);
$act = god_do('match', $a, 1, $b)['id'];
resident_depart($a);
$turn($now + 10);
check(god_get($act)['how'] === 'gone', 'or the one it was about does', god_get($act));

echo "\n# two houses\n";
[$a, $b] = $pair(true);
[$h, $o] = [$found($a), $found($b)];
$db->exec('UPDATE `v4_great` SET `standing` = 10 WHERE `id` = ?', [$h]);
$says = implode("\n", $plan('match', $a, $b)['lines']);
check($h > 0 && $o > 0 && str_contains($says, 'cannot be undone'), 'two heads of houses: the plan warns of it', $says);
$act = god_do('match', $a, 1, $b)['id'];
$db->exec('UPDATE `v4_lives` SET `warmth` = 4 WHERE `userid` IN (?, ?)', [$a, $b]);
$step($act, $now + MCC_LIFE_MEET + 60);
check((int)$life($a)['spouse'] === $b && (int)$life($b)['house'] === $h && great_get($o) === null && in_array('house', $beats($act), true), 'and so it goes', $lines($act));
$stop($act);

echo "\n# friends\n";
[$a, $b] = $pair(false);
$db->insert('v4_resident_ties', ['a' => min($a, $b), 'b' => max($a, $b), 'kind' => 'feud', 'won_a' => 4, 'won_b' => 4, 'at' => $now]);
$db->exec('UPDATE `v4_residents` SET `rival` = IF(`userid` = ?, ?, ?) WHERE `userid` IN (?, ?)', [$a, $b, $a, $a, $b]);
$says = implode("\n", $plan('match', $a, $b)['lines']);
check(str_starts_with($says, 'FRIENDS') && str_contains($says, 'not the marrying kind') && str_contains($says, 'feud between them ends'), 'the plan says friends, why, and that the feud ends', $says);
$act = god_do('match', $a, 1, $b)['id'];
check($tie($a, $b) === null && $rival($a) === 0 && $rival($b) === 0 && [$clout($a), $clout($b)] === [3, 3], 'no feud, no rival, and a little more clout', [$tie($a, $b), $clout($a)]);
check($one("SELECT COUNT(*) FROM `v4_god_hearts` WHERE `kind` = 'follow' AND ((`who` = ? AND `heart` = ?) OR (`who` = ? AND `heart` = ?))", [$a, $b, $b, $a]) === 2 && god_picture($a)['followers'] === 1, 'each has the other');
check($one("SELECT COUNT(*) FROM `v4_resident_news` WHERE `kind` = 'feud' AND `a` = ? AND `b` = ? AND `text` LIKE 'has %'", [$a, $b]) === 1 && $one("SELECT COUNT(*) FROM `v4_life_lines` WHERE `kind` = 'feud' AND `userid` IN (?, ?)", [$a, $b]) === 2, 'the feud ends in public, on both pages');
$db->exec('UPDATE `users` SET `jail` = 200, `jail_reason` = ? WHERE `userid` = ?', ['Something', $a]);
$db->exec('UPDATE `users` SET `money` = 10 WHERE `userid` = ?', [$b]);
$step($act, $now + 60);
check((int)$user($a)['jail'] === 200 && (int)$user($b)['money'] === 10 && $clout($b) === 3, 'a friend who cannot pay the bail does not', $lines($act));
$db->exec('UPDATE `users` SET `money` = 100000 WHERE `userid` = ?', [$b]);
$step($act, $now + 120);
check((int)$user($a)['jail'] === 0 && (int)$user($b)['money'] === 100000 - 45 * MCC_BAIL_PER_LEVEL && $clout($b) === 5 && $one("SELECT `money` FROM `v4_resident_book` WHERE `kind` = 'bail'") === -45 * MCC_BAIL_PER_LEVEL, 'and one who can does, out of their own pocket, to the dollar', [$user($a)['jail'], $user($b)['money'], $clout($b)]);
$db->exec('UPDATE `users` SET `hospital` = 200, `money` = 90000 WHERE `userid` = ?', [$b]);
$step($act, $now + 180);
check((int)$user($b)['hospital'] < 200 && (int)$user($b)['money'] < 90000 && $clout($a) === 5, 'a friend knows which chemist', [$user($b)['hospital'], $lines($act)]);
$foe = $single();
$db->exec('UPDATE `users` SET `hospital` = 0 WHERE `userid` = ?', [$b]);
$db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` = ?', [$foe, $a]);
$step($act, $now + 240);
check($rival($b) === $foe && $clout($b) === 7, 'and takes their side', $lines($act));
$db->exec('UPDATE `users` SET `location` = 2 WHERE `userid` = ?', [$a]);
$step($act, $now + 300);
check($one('SELECT `dest` FROM `v3_travel` WHERE `userid` = ?', [$b]) === 2, 'and goes to see them', $lines($act));
$last = $days($act, $now + 400);
check(god_get($act)['ended'] > 0 && $last <= $now + 5 * 86400 + 7200 && array_slice($beats($act), -1) === ['end'], 'five days, and it is theirs', $lines($act));
echo preg_replace('/^/m', '      | ', $lines($act)) . "\n";
$rested();
check(!god_do('match', $b, 1, $a)['ok'], 'they are not made friends twice');
[$a, $b] = $pair(false);
$db->exec('UPDATE `v4_residents` SET `rival` = 2 WHERE `userid` = ?', [$a]);                         // never so in the game; and never passed on
$act = god_do('match', $a, 1, $b)['id'];
$step($act, $now + 60);
check($rival($b) === 0, 'nobody takes a side against a player');
$db->insert('v4_resident_ties', ['a' => min($a, $b), 'b' => max($a, $b), 'kind' => 'feud', 'at' => $now]);
$step($act, $now + 120);
check(god_get($act)['st']['p'] === 'done', 'a feud between them, and they are friends no longer', $lines($act));
$db->exec('DELETE FROM `v4_resident_ties`');
$db->exec('UPDATE `v4_residents` SET `rival` = 0');
$stop($act);
$same('two brought together');

echo "\n# against each other\n";
[$a, $b] = [$ids[3], $ids[9]];                                             // of two gangs
$did = god_do('against', $a, 1, $b);
$act = $did['id'];
$t = $tie($a, $b);
check($did['ok'] && $t['kind'] === 'feud' && $rival($a) === $b && $rival($b) === $a, 'a feud, from both sides', $did);
$says = (string)$db->value("SELECT `text` FROM `v4_resident_news` WHERE `a` = ? AND `b` = ? AND `kind` = 'feud'", [$a, $b]);
check(str_starts_with($says, "and {$user($b)['username']} have a feud on.") && $one("SELECT COUNT(*) FROM `v4_life_lines` WHERE `kind` = 'feud' AND `text` LIKE 'fell out with %' AND `userid` IN (?, ?)", [$a, $b]) === 2, 'the city hears that they have, and no more', $says);
check(!god_do('against', $b, 1, $a)['ok'] && !god_do('match', $b, 1, $a)['ok'] && !god_do('against', $a, 1, $ids[10])['ok'], 'not twice, not the other way round, and not the same one again');
$db->exec('UPDATE `v4_god_acts` SET `ended` = 1 WHERE `id` = ?', [$act]);
$rested();
check(str_contains((string)god_bar('against', god_args($a, $b)), 'already'), 'nor on top of a feud there is');
$db->exec('UPDATE `v4_god_acts` SET `ended` = 0, `began` = `began` + 5000000 WHERE `id` = ?', [$act]);
[$h, $o] = [$found($a), $found($b)];
for ($t = $now; $t < $now + 9 * 86400 && god_get($act)['ended'] === 0; $t += 3600) {
    $well($a, $b);
    $turn($t);
}
$s = god_foes_score($a, $b);
check(god_get($act)['ended'] > 0 && in_array('fight', $beats($act), true), 'they have it out, by themselves, and the story ends', $lines($act));
check($one("SELECT COUNT(*) FROM `v4_resident_news` WHERE `kind` = 'fight' AND `at` >= ? AND ((`a` = ? AND `b` = ?) OR (`a` = ? AND `b` = ?))", [$start, $a, $b, $b, $a]) >= 2, 'by the rules every fight has');
check($h > 0 && $o > 0 && (great_tie($h, $o)['kind'] ?? '') === 'feud' && in_array('house', $beats($act), true), 'their houses take it up, once there have been blows', $lines($act));
check(in_array('mate', $beats($act), true) && $one('SELECT COUNT(*) FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `u`.`gang` IN (?, ?) AND `r`.`rival` IN (?, ?) AND `r`.`userid` NOT IN (?, ?)', [$A, $B, $a, $b, $a, $b]) >= 1, 'and somebody of the gang', $lines($act));
check($s === null ? $clout($a) + $clout($b) > 0 && str_contains(implode("\n", $beats($act)), 'end') : $s['kind'] === 'feud', 'settled, or left standing', $s);
echo preg_replace('/^/m', '      | ', $lines($act)) . "\n";
$rested();

echo "\n# settled, cooled, and made up\n";
[$a, $b] = [$single(), $single()];
$c0 = [$clout($a), $clout($b)];
$act = god_do('against', $a, 1, $b)['id'];
$db->transaction(function () use ($a, $b, $user): void {
    for ($i = 0; $i < 6; $i++) {
        resident_ties_fought($a, $b, (string)$user($b)['username'], 1);
    }
});
check($tie($a, $b) === null, 'six ahead, and the game itself says it is settled');
$step($act, $now + 60);
check([$clout($a) - $c0[0], $clout($b) - $c0[1]] === [4, 0] && str_contains($lines($act), god_pair_name($user($a))) && str_contains($lines($act), '6') && god_get($act)['st']['p'] === 'done', 'it is told as it was, and counts for something', $lines($act));
$days($act, $now + 60);
$db->exec('DELETE FROM `v4_resident_news` WHERE `text` LIKE \'has settled%\'');
[$a, $b] = [$single(), $single()];
$act = god_do('against', $a, 1, $b)['id'];
$db->exec('DELETE FROM `v4_resident_ties`');
$step($act, $now + 60);
check(god_get($act)['st']['p'] === 'done' && $clout($a) === 0 && $clout($b) === 0, 'gone cold: nobody won it', $lines($act));
$stop($act);
[$a, $b] = [$single(), $single()];
$db->exec("UPDATE `v4_residents` SET `temper` = 'kind' WHERE `userid` IN (?, ?)", [$a, $b]);
check(str_contains(implode("\n", $plan('against', $a, $b)['lines']), 'make it up'), 'two who are no good at it: the plan says so');
$act = god_do('against', $a, 1, $b)['id'];
$db->exec('UPDATE `users` SET `energy` = 0 WHERE `userid` IN (?, ?)', [$a, $b]);
$step($act, $now + 60);
$step($act, $now + 120);
check(array_count_values($beats($act))['wait'] === 1 && $tie($a, $b)['kind'] === 'feud', 'nobody fights who is not fit to, and it is said once', $lines($act));
$step($act, $now + 2 * 86400 + 60);
check($tie($a, $b) === null && $rival($a) === 0 && $rival($b) === 0 && $one("SELECT COUNT(*) FROM `v4_resident_news` WHERE `kind` = 'feud' AND `a` = ? AND `text` LIKE 'has %'", [$a]) === 1, 'and in two days they have made it up', $lines($act));
$stop($act);

echo "\n# a couple, a house, an old score, two cities\n";
[$a, $b] = $pair(true);
$db->transaction(fn (): bool => life_wed($a, $b));
check(str_contains(implode("\n", $plan('against', $a, $b)['lines']), 'MARRIED TO EACH OTHER'), 'a married couple: the plan says what it does to them');
$act = god_do('against', $a, 1, $b)['id'];
$db->exec('UPDATE `users` SET `energy` = 0 WHERE `userid` IN (?, ?)', [$a, $b]);
for ($t = $now + 86400; $t < $now + 6 * 86400 && (int)$life($a)['spouse'] === $b; $t += 3600) {
    $turn($t);
}
check((int)$life($a)['spouse'] === 0 && (int)$life($b)['spouse'] === 0 && $one("SELECT COUNT(*) FROM `v4_resident_news` WHERE `kind` = 'parted' AND `a` = ?", [$a]) === 1 && $t >= $now + 86400 + 2 * MCC_LIFE_MEET, 'three evenings at home, and they part', $lines($act));
$stop($act);
[$a, $b] = $pair(true);
god_do('match', $a, 1, $b);
$stop((int)$db->value('SELECT MAX(`id`) FROM `v4_god_acts`'));
$act = god_do('against', $a, 1, $b)['id'];
check((int)$life($a)['sweet'] === 0 && (int)$life($b)['sweet'] === 0 && in_array('love', $beats($act), true), 'two who were walking out are not any more', $lines($act));
$stop($act);
check($tie($a, $b)['kind'] === 'feud' && array_slice($beats($act), -1) === ['end'], 'let go of early, the feud is theirs', $lines($act));
[$a, $b] = [$single(), $single()];
$h = $found($a);
great_join($h, $b, 'cousin', $a);
$act = god_do('against', $a, 1, $b)['id'];
great_turn($h);
if ((int)$life($b)['house'] === $h) {
    great_leave($b);
}
$db->exec('UPDATE `users` SET `energy` = 0 WHERE `userid` IN (?, ?)', [$a, $b]);
$step($act, $now + 60);
check(in_array('house', $beats($act), true) && !isset(god_get($act)['st']['same']), 'one house cannot keep both', $lines($act));
$stop($act);
[$a, $b] = [$single(), $single()];
$low = min($a, $b);
$db->insert('v4_resident_ties', ['a' => $low, 'b' => max($a, $b), 'kind' => '', 'won_a' => 5, 'won_b' => 0, 'run' => 5, 'at' => $now]);
$act = god_do('against', $a, 1, $b)['id'];
check([(int)$tie($a, $b)['won_a'], (int)$tie($a, $b)['run']] === [0, 0], 'an old score that would settle it at once is wiped');
$stop($act);
[$a, $b] = [$single(), $single()];
$db->insert('v4_resident_ties', ['a' => min($a, $b), 'b' => max($a, $b), 'kind' => '', 'won_a' => 2, 'won_b' => 1, 'run' => 1, 'at' => $now]);
$db->exec('UPDATE `users` SET `location` = 2 WHERE `userid` = ?', [$b]);
$act = god_do('against', $a, 1, $b)['id'];
check((int)$tie($a, $b)['won_a'] === 2 && str_contains((string)$db->value("SELECT `text` FROM `v4_resident_news` WHERE `a` = ? AND `kind` = 'feud'", [$a]), '3 fights so far, and it stands at ' . ($a < $b ? '2 to 1' : '1 to 2')), 'and one that would not counts, and is told as it is');
$step($act, $now + 60);
check($one('SELECT COUNT(*) FROM `v3_travel` WHERE `userid` IN (?, ?)', [$a, $b]) === 1, 'one of them takes the train', $lines($act));
$step($act, $now + 7200);
check($one('SELECT COUNT(*) FROM `v3_travel` WHERE `userid` IN (?, ?)', [$a, $b]) === 0 && $user($a)['location'] === $user($b)['location'], 'and gets off it');

echo "\n# who is left alone\n";
$well($a, $b);
$db->exec('DELETE FROM `v4_firm_staff` WHERE `userid` = ?', [$b]);                        // they may have found a post of their own by now
$db->insert('v4_firm_staff', ['firm' => $mine['id'], 'userid' => $b, 'post' => array_key_first(MCC_FIRMS['garage']['posts']), 'wage' => 500, 'since' => $now]);
$fights = $tie($a, $b);
$step($act, $now + 2 * 86400);
$step($act, $now + 3 * 86400);
check($tie($a, $b)['won_a'] === $fights['won_a'] && $tie($a, $b)['won_b'] === $fights['won_b'] && isset(god_get($act)['st']['spared']), 'one of them has gone to work for a player since: nobody helps it along any more', $lines($act));
$db->exec('DELETE FROM `v4_firm_staff` WHERE `userid` = ?', [$b]);
$stop($act);
[$a, $b] = [$ids[4], $ids[11]];
$db->exec('UPDATE `v4_residents` SET `rival` = 0');
$act = god_do('against', $a, 1, $b)['id'];
$war = $db->insert('gangwars', ['warDECLARER' => $A, 'warDECLARED' => $B, 'warTIME' => $now]);
$well($a, $b);
$step($act, $now + 60);
check((int)$tie($a, $b)['won_a'] + (int)$tie($a, $b)['won_b'] === 0, 'gangs at war: a fight would cost one of them, so that is not begun from here');
$db->exec('DELETE FROM `gangwars` WHERE `warID` = ?', [$war]);
$step($act, $now + 120);
check((int)$tie($a, $b)['won_a'] + (int)$tie($a, $b)['won_b'] + $one("SELECT COUNT(*) FROM `v4_resident_book` WHERE `kind` = 'fights'") > 0, 'and with the war over, it is');
resident_depart($b);
$turn($now + 86400);
check(god_get($act)['st']['p'] === 'done' && $tie($a, $b) === null, 'the other one leaves, and it ends', $lines($act));
$days($act, $now + 86400);
$db->exec('DELETE FROM `v4_resident_ties`');
for ($i = 0; $i < resident_feuds_most(); $i++) {
    $db->insert('v4_resident_ties', ['a' => $ids[200 + $i], 'b' => $ids[220 + $i], 'kind' => 'feud', 'at' => $now]);
}
[$a, $b] = [$single(), $single()];
$no = god_do('against', $a, 1, $b);
check(!$no['ok'] && str_contains($no['why'], 'feuds on'), 'and there are only so many feuds in a city', $no);
$db->exec('DELETE FROM `v4_resident_ties`');
$undone(function () use ($db, $ids, $user): void {
    [$a, $b] = [$ids[130], $ids[131]];
    $db->exec("UPDATE `v4_residents` SET `rival` = 0, `starts` = ?, `temper` = IF(`userid` = ?, 'hot', 'nervy') WHERE `userid` IN (?, ?)", [((int)date('G') + 23) % 24, $a, $a, $b]);
    $db->exec('UPDATE `users` SET `energy` = `maxenergy`, `hp` = `maxhp`, `hospital` = 0, `jail` = 0, `location` = 1 WHERE `userid` IN (?, ?)', [$a, $b]);
    $did = god_do('against', $a, 1, $b);
    foreach ([$a, $b] as $n) {
        $f = $db->insert('v4_fights', ['attacker' => 1, 'defender' => $n, 'city' => 1, 'state' => 'on', 'turn' => 1, 'kit' => '{}', 'log' => '[]', 'started' => time(), 'acted' => time(), 'ended' => 0, 'tell' => '', 'slot' => '']);
        $was = [$user($a), $user($b)];
        for ($i = 0; $i < 4; $i++) {
            $x = god_get($did['id']);
            god_foes_step($x, time());
        }
        check($did['ok'] && [$user($a), $user($b)] === $was, 'neither is led into a fight while a player is fighting ' . ($n === $a ? 'the one who would begin it' : 'the other'), $did);
        $db->exec('DELETE FROM `v4_fights` WHERE `id` = ?', [$f]);
    }
});
$undone(function () use ($db, $ids, $A, $B, $F): void {
    $db->exec('DELETE FROM `v4_great_ties`');
    $no = god_do('against', $ids[0], 1, $ids[24]);
    check(!$no['ok'] && str_contains($no['why'], 'come to a war'), 'two presidents are not set against each other when a player is in one of the gangs', $no);
    check(god_war_risk($ids[0], $ids[24]) && god_war_risk($ids[24], $ids[0]) && !god_war_risk($ids[0], $ids[8]) && !god_war_risk($ids[130], $ids[24]) && !god_war_risk($ids[130], $ids[131]), 'and it takes a gang on either side for that');
    $db->exec('UPDATE `v4_lives` SET `house` = 0');
    $db->exec('UPDATE `v4_lives` SET `house` = 901 WHERE `userid` IN (?, ?)', [$ids[130], $ids[0]]);
    $db->exec('UPDATE `v4_lives` SET `house` = 902 WHERE `userid` IN (?, ?)', [$ids[131], $ids[24]]);
    check($db->value('SELECT COUNT(*) FROM `v4_lives` WHERE `house` > 900') == 4 && god_war_risk($ids[130], $ids[131]), 'one that somebody of their house runs will do');
    $did = god_do('against', $ids[9], 1, $ids[132]);
    $db->exec('UPDATE `gangs` SET `gangPRESIDENT` = ? WHERE `gangID` = ?', [$ids[132], $F]);
    $db->exec('UPDATE `gangs` SET `gangPRESIDENT` = ? WHERE `gangID` = ?', [$ids[9], $B]);
    $x = god_get($did['id']);
    god_foes_step($x, time());
    check($did['ok'] && ($x['st']['spared'] ?? 0) === 1, 'and it is let go when they come to run one afterwards', [$did, $x['st']]);
});

echo "\n# what a step costs\n";
$cost = function (int $act, int $at) use ($db): array {                    // our own part of it
    $a = god_get($act);
    $db->seen = [];
    $t = hrtime(true);
    $db->transaction(function () use (&$a, $at): void {
        (god_powers()[$a['power']]['step'])($a, $at);
    });
    $ms = (hrtime(true) - $t) / 1e6;
    $n = count($db->seen);
    $db->seen = null;
    $db->exec('UPDATE `v4_god_acts` SET `st` = ? WHERE `id` = ?', [firm_pack($a['st']), $act]);
    return [$n, round($ms, 1)];
};
$rested();
[$c, $d] = $pair(true);
$court = god_do('match', $c, 1, $d)['id'];
$foes = god_do('against', $a, 1, $b)['id'];
$well($a, $b);
$out = ['nothing yet' => $cost($court, $now + 60), 'an evening' => $cost($court, $now + MCC_LIFE_MEET + 60), 'a fight' => $cost($foes, $now + 60), 'resting' => $cost($foes, $now + 120)];
foreach ($out as $what => [$n, $ms]) {
    echo "      {$what}: {$n} different queries, {$ms} ms\n";
}
check($out['nothing yet'][0] <= 4 && $out['an evening'][0] <= 5 && $out['resting'][0] <= 3 && $out['a fight'][0] <= 60, 'little, and a fight is what a fight costs any of them', $out);
$stop($court);
$stop($foes);

echo "\n# all in all\n";
$same('two set against each other');
check($told($start) === [], 'and nothing the city can read says how it came about', $told($start));
check(trim((string)file_get_contents($errors)) === '', 'nothing in the error log', file_get_contents($errors));
echo "\n" . ($failed ? "{$failed} failed" : 'all good') . "\n";
exit($failed ? 1 : 0);
