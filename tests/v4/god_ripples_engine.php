<?php
/**
 * LMCodes: what the others make of it (engine/mods/GodRipples.php): followers, envy, and what a family remembers. The powers here are stand-ins with nothing of their own to do, so that whatever happens is a ripple.
 * Run against a fresh game, from the game's folder:  php tests/v4/god_ripples_engine.php
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
require __DIR__ . '/god_boot.php';
$start = time();

foreach (array_keys(MCC_GOD_TONES) as $k) {                          // ours in place of the real ones
    god_power($k, ['name' => $k, 'line' => '', 'days' => 5, 'rest' => 0, 'fields' => $k === 'against' || $k === 'match' ? ['other'] : [], 'go' => fn (array $x, int $act, int $now): array => ['title' => "{$k}: {$x['u']['username']}", 'st' => ['mine' => 7], 'next' => $now],
        'step' => function (array &$a, int $now): int {
            return $now + 4 * 3600;
        }]);
}
$pick = god_ripple_of(...);
$rows = fn (int $who): array => $db->all('SELECT * FROM `v4_god_hearts` WHERE `who` = ? ORDER BY `heart`', [$who]);
$kinds = fn (int $who): array => array_map('intval', array_column($db->all('SELECT `kind`, COUNT(*) AS `n` FROM `v4_god_hearts` WHERE `who` = ? GROUP BY `kind`', [$who]), 'n', 'kind'));
$beats = fn (int $act, string $kind = ''): array => $db->all('SELECT * FROM `v4_god_beats` WHERE `act` = ?' . ($kind === '' ? '' : " AND `kind` = '{$kind}'") . ' ORDER BY `id`', [$act]);
$name = fn (int $id): string => resident_plain((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$id]));
$tempers = ['kind', 'proud', 'nervy', 'sly', 'hot', 'cold'];
foreach ($ids as $i => $id) {
    $temper($id, $tempers[$i % 6]);
}
/** A house of these people, the first at its head. */
$house = function (string $last, array $who, int $city, int $standing) use ($db): int {
    $h = $db->insert('v4_great', ['name' => $last, 'crest' => 'aaaa', 'motto' => '', 'founder' => $who[0], 'head' => $who[0], 'city' => $city, 'fame' => 20, 'standing' => $standing, 'size' => count($who), 'known' => '', 'made' => time() - 9 * 86400, 'due' => time() + 90 * 86400, 'worn' => time()]);
    foreach ($who as $i => $id) {
        life_of($id);
        $db->exec('UPDATE `v4_lives` SET `house` = ?, `kin` = ?, `last` = ? WHERE `userid` = ?', [$h, $i === 0 ? 'first' : 'cousin', $last, $id]);
    }
    return $h;
};
$do = function (string $key, int $who, int $other = 0) use ($db): int {
    $r = god_do($key, $who, 1, $other);
    check($r['ok'], "{$key}: it can be done", $r);
    return (int)($r['id'] ?? 0);
};
$sound = function (int $act, int $who, string $what) use ($db, $rows, $kinds): void {
    $n = $kinds($who) + ['follow' => 0, 'envy' => 0, 'recall' => 0];
    check($n['follow'] <= 12 && $n['envy'] <= 6 && $n['recall'] <= 8, "{$what}: no more hearts than there may be", $n);
    $odd = $db->all('SELECT `h`.* FROM `v4_god_hearts` AS `h` INNER JOIN `users` AS `u` ON `u`.`userid` = `h`.`heart` LEFT JOIN `v4_residents` AS `r` ON `r`.`userid` = `h`.`heart` WHERE `h`.`who` = ? AND (`u`.`user_level` <> 0 OR `r`.`state` IS NULL OR `r`.`state` <> 1 OR `h`.`heart` = `h`.`who`)', [$who]);
    check($odd === [], "{$what}: residents all of them, and not themselves", $odd);
    check((int)$db->value('SELECT COALESCE(MAX(`n`), 0) FROM (SELECT COUNT(*) AS `n` FROM `v4_god_hearts` WHERE `who` = ? AND `act` = ? GROUP BY `at`) AS `x`', [$who, $act]) <= 3, "{$what}: three at a step at the most");
    $bad = array_filter($db->all('SELECT `line` FROM `v4_god_beats` WHERE `act` = ?', [$act]), fn (array $b): bool => preg_match('/[{}]|\(resident/', $b['line']) === 1 || strlen($b['line']) >= 255);
    check($bad === [], "{$what}: every beat is a whole line", $bad);
};

echo "\n# the words\n";
$words = god_words('ripples');
$bad = [];
foreach ($words as $k => $lines) {
    foreach ($lines as $l) {
        if (count($lines) < 4 || preg_match('/[^\x20-\x7e]/', $l) || strlen($l) > 175 || preg_match_all('/\{(\w+)\}/', $l, $m) && array_diff($m[1], ['who', 'them', 'gang', 'other', 'have', 'are', 'were', 'call', 'kin', 'house', 'theirs', 'n', 'm', 'one', 'two'])) {
            $bad[] = [$k, $l];
        }
    }
}
check($bad === [], 'at least four of each, plain and not too long, and every {name} one that is given', $bad);
$needs = [];
foreach (array_keys(MCC_GOD_MOODS) as $m) {
    array_push($needs, "follow_{$m}", "envy_{$m}", "near_{$m}", "far_{$m}");
}
check(array_diff($needs, array_keys($words)) === [] && array_diff(MCC_GOD_TONES, array_keys(MCC_GOD_MOODS)) === [] && array_keys(MCC_GOD_LEANS) === array_keys(MCC_GOD_MOODS) && array_keys(MCC_GOD_KIN) === array_keys(MCC_GOD_MOODS) && array_keys(MCC_GOD_FAME) === array_keys(MCC_GOD_MOODS), 'every mood has its words and its numbers');

echo "\n# somebody raised up: a president with a house, a gang and a city round them\n";
$one1 = $ids[0];
$h1 = $house('Quill', [$ids[0], $ids[60], $ids[61], $ids[62], $ids[63]], 1, 30);
$h2 = $house('Tarn', [$ids[70], $ids[71]], 1, 28);
$db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` = ?', [$one1, $ids[70]]);              // the head of the other house, and no friend
$db->exec('UPDATE `users` SET `level` = 44 WHERE `userid` = ?', [$one1]);
$was = god_picture($one1);
$act = $do('gang', $one1);
$t = time();
$end = $days($act, $t);
$a = god_get($act);
$n = $kinds($one1);
$sound($act, $one1, 'raised');
check($a['ended'] > 0 && $a['how'] === 'over' && $a['st']['mine'] === 7, 'the story runs to its end, and what the power keeps is left alone', $a);
check(($n['follow'] ?? 0) >= 6 && ($n['envy'] ?? 0) >= 2 && ($n['recall'] ?? 0) >= 3, 'followers, envy and a family that remembers', $n);
check($a['st']['rip']['joined'] === 2 && $one('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$A]) === 10 && $one('SELECT `members` FROM `v4_resident_gangs` WHERE `gang` = ?', [$A]) === 10, 'two of them took a chair in the gang, and the gang counts them', $a['st']['rip']);
check($one('SELECT COUNT(*) FROM `users` AS `u` INNER JOIN `v4_god_hearts` AS `h` ON `h`.`heart` = `u`.`userid` AND `h`.`who` = ? AND `h`.`kind` = \'follow\' WHERE `u`.`gang` = ?', [$one1, $A]) >= 2 && $one("SELECT COUNT(*) FROM `gangevents` WHERE `gevGANG` = ? AND `gevTEXT` LIKE '%was taken in.'", [$A]) === 2, '...followers, taken in the way anybody is');
check($a['st']['rip']['sway'] === 6 && sway_of($one1) >= 6 && sway_of($one1) - $was['clout'] <= 6, 'clout, and no more than a story may bring', [$was['clout'], sway_of($one1), $a['st']['rip']]);
check($a['st']['rip']['rivals'] >= 1 && $one('SELECT COUNT(*) FROM `v4_residents` WHERE `rival` = ?', [$one1]) === 1 + $a['st']['rip']['rivals'], 'somebody who envied them has a rival now', $a['st']['rip']);
check($a['st']['rip']['fame'] !== 0 && $one('SELECT `fame` FROM `v4_great` WHERE `id` = ?', [$h1]) !== 20, 'the house has gained or lost by it');
check($one('SELECT COUNT(*) FROM `v4_life_lines` WHERE `other` = ? AND `userid` IN (?, ?, ?, ?)', [$one1, $ids[60], $ids[61], $ids[62], $ids[63]]) >= 1, 'it is a line of somebody\'s life in the family');
check(($great = great_tie($h1, $h2)) !== null && $great['kind'] === 'feud', 'and the head of a house as good as theirs, who cannot bear it, is no longer spoken to', $great);
check($one("SELECT COUNT(*) FROM `v4_power_log` WHERE `kind` = 'following' AND `who` = ?", [$one1]) === 1, 'the city has remarked on it, once');
foreach (array_slice($beats($act), 0, 40) as $b) {
    echo '        ' . round(($b['at'] - $t) / 3600) . "h {$b['kind']}: {$b['line']}\n";
}
echo '        ' . $db->value("SELECT `line` FROM `v4_power_log` WHERE `kind` = 'following' LIMIT 1") . "\n";

echo "\n# the room\n";
$db->seen = [];
$all = god_hearts($one1);
check(count($db->seen) === 1 && count($all) === array_sum($n) && array_keys($all[0]) === ['id', 'name', 'kind', 'warmth', 'act', 'at'] && abs($all[0]['warmth']) >= abs(end($all)['warmth']), 'god_hearts(): one query, the strongest first', $all[0]);
$db->seen = null;
check(count(god_hearts($one1, 5)) === 5, 'and no more than asked for');
$now2 = god_picture($one1);
check($now2['followers'] === $n['follow'] && $now2['envy'] === $n['envy'], 'the picture has the same numbers');
$ba = array_column(god_before_after($was, $now2), null, 'label');
check($ba['Followers']['way'] === 'up' && $ba['Followers']['was'] === '0' && $ba['Clout']['way'] === 'up' && $ba['Gang']['way'] === 'same' && str_contains($ba['Gang']['now'], 'in the chair') && !isset($ba['Companies']) && !isset($ba['Married to']), 'before and after, side by side', $ba);
check($ba['Family']['now'] === 'Head of the House of Quill' && str_starts_with($ba['Money']['now'], '$'), 'in words', $ba);
echo '        ' . god_what_came($a, $was, $now2) . "\n";
$p = ['name' => 'Ada Bell', 'level' => 3, 'money' => 100, 'saved' => 900, 'gang' => 0, 'gang_name' => '', 'chair' => false, 'firms' => [['id' => 1, 'name' => 'Finch Garage (resident)']], 'spouse_name' => '', 'rival_name' => 'Dan Moss', 'ambition' => 'name', 'got' => 3, 'goal' => 10, 'followers' => 4, 'envy' => 1, 'wins' => 5, 'clout' => 9, 'city_name' => 'Harrow', 'hospital' => 0, 'jail' => 0, 'don_name' => ''];
$q = ['level' => 5, 'saved' => 200, 'gang' => 4, 'gang_name' => 'The Alder Boys', 'chair' => true, 'firms' => [], 'spouse_name' => 'Vi Sand', 'rival_name' => '', 'got' => 4, 'followers' => 1, 'envy' => 1, 'jail' => 30, 'don_name' => 'Wetherby'] + $p;
$ba = array_column(god_before_after($p, $q), null, 'label');
check([$ba['Money']['was'], $ba['Money']['now'], $ba['Money']['way']] === ['$1,000', '$300', 'down'] && $ba['Level']['way'] === 'up' && $ba['Gang'] === ['label' => 'Gang', 'was' => 'None', 'now' => 'The Alder Boys, in the chair', 'way' => 'new'] && $ba['Companies']['now'] === 'None' && $ba['Companies']['was'] === 'Finch Garage' && $ba['Companies']['way'] === 'down'
    && $ba['Married to']['way'] === 'new' && $ba['Rival']['now'] === 'Nobody' && $ba['Dream']['way'] === 'up' && $ba['City']['now'] === 'Harrow, in a cell' && $ba['City Hall']['now'] === 'Don of Wetherby' && $ba['Fights won']['way'] === 'same' && $ba['People who envy them']['way'] === 'same' && !isset($ba['Job']), 'everything there is to compare', $ba);
$say = god_what_came(['id' => 1, 'how' => 'stop'], $p, $q);
echo "        {$say}\n";
check(str_contains($say, 'level 3 to 5') && str_contains($say, 'worse off') && str_contains($say, 'runs The Alder Boys') && str_contains($say, 'Vi Sand') && str_contains($say, 'Don of Wetherby') && str_contains($say, '3 people'), 'and summed up in a few sentences, good and bad', $say);
check(god_before_after([], $q) === [] && god_before_after($p, []) === [] && count(god_before_after(['level' => 3], ['level' => 3, 'name' => 'x'])) === 1 && god_what_came(['id' => 2, 'how' => 'gone'], $p, []) !== '' && !preg_match('/[{}]/', god_what_came(['id' => 2], $p, []) . god_what_came([], $p, $p) . god_what_came([], ['level' => 1], ['level' => 2])), 'a picture with things missing, or none at all, does no harm');

echo "\n# luck that turns\n";
$r = god_remembered($one1);
check($r['own'] === ['good' => 1, 'bad' => 0] && $r['last']['id'] === $act && $r['last']['own'] && $r['warm'] !== 0, 'the first story is remembered when it is over', $r);
check(($f = god_remembered($ids[61]))['family']['good'] === 1 && $f['own'] === ['good' => 0, 'bad' => 0] && !$f['last']['own'] && god_remembered($ids[0], $act)['last'] === null && god_remembered($ids[120])['acts'] === [], 'by the rest of the family too, and by nobody else', $f);
check(god_ripple_caps('good', 'again') === ['follow' => 5, 'envy' => 6, 'recall' => 6] && god_ripple_caps('good', 'turn')['follow'] === 12 && god_ripple_caps('bad', 'turn')['envy'] === 6 && god_ripple_caps('bad', 'again')['follow'] === 3, 'the second time is not like the first', god_ripple_caps('good', 'again'));
$db->exec('UPDATE `v4_god_hearts` SET `at` = ? WHERE `who` = ?', [time(), $one1]);
$fame = $one('SELECT `fame` FROM `v4_great` WHERE `id` = ?', [$h1]);
$clout = sway_of($one1);
$kept = array_column($rows($one1), 'kind', 'heart');
$act = $do('curse', $one1);
$t = time();
$days($act, $t);
$a = god_get($act);
$sound($act, $one1, 'cursed');
check(count($beats($act, 'memory')) === 1 && $a['st']['rip']['m'] === 'turn', 'bad luck after good is met as that', $a['st']['rip']);
$left = array_column($rows($one1), 'kind', 'heart');
$back = array_filter($kept, fn (string $k, int $id): bool => $k === 'follow' && ($left[$id] ?? '') === 'recall', ARRAY_FILTER_USE_BOTH);
check($a['st']['rip']['turns'] >= 1 && count($back) >= 1, 'followers draw back', $a['st']['rip']);
check($a['st']['rip']['lost'] > 0 && sway_of($one1) === $clout + $a['st']['rip']['sway'] - $a['st']['rip']['lost'], 'and clout goes with them', [$clout, sway_of($one1), $a['st']['rip']]);
check($one('SELECT `fame` FROM `v4_great` WHERE `id` = ?', [$h1]) < $fame && $one("SELECT COUNT(*) FROM `v4_god_hearts` WHERE `who` = ? AND `act` = ? AND `kind` = 'recall' AND `heart` IN (?, ?, ?, ?)", [$one1, $act, $ids[60], $ids[61], $ids[62], $ids[63]]) >= 3, 'the family thinks again, and it does the house no good');
foreach ($beats($act) as $b) {
    echo '        ' . round(($b['at'] - $t) / 3600) . "h {$b['kind']}: {$b['line']}\n";
}
$act = $do('ill', $ids[60]);                                             // of the same family
$turn(time());
check(count($m = $beats($act, 'memory')) === 1 && (int)$m[0]['who'] === $one1 && str_contains($m[0]['line'], $name($one1)), 'the family has been through this before, and knows with whom', $m);
god_stop($act);

echo "\n# every mood, on somebody with nothing\n";
foreach (['bless', 'poor', 'whisper', 'match', 'against', 'firm'] as $i => $k) {
    $who = $ids[110 + $i];
    $act = $do($k, $who, in_array($k, ['match', 'against'], true) ? $ids[8] : 0);
    $days($act, time());
    $sound($act, $who, $k);
    $n = $kinds($who);
    check(god_get($act)['how'] === 'over' && ($k === 'whisper' ? array_sum($n) <= 5 : array_sum($n) >= 3), "{$k}: over, and somebody felt something", $n);
}
check($one("SELECT COUNT(*) FROM `v4_god_hearts` WHERE `who` = ? AND `heart` = ?", [$ids[114], $ids[8]]) === 0 && $one("SELECT COUNT(*) FROM `v4_god_hearts` AS `h` INNER JOIN `users` AS `u` ON `u`.`userid` = `h`.`heart` WHERE `h`.`who` = ? AND `h`.`kind` = 'envy' AND `u`.`gang` = ?", [$ids[114], $B]) > 0, 'against: the other one\'s gang takes the other one\'s side');

echo "\n# what may not be\n";
/** A follower or an envious one, and one consequence tried on it. */
$ripple = function (int $who, string $power, callable $what, array $hearts, array $s = []) use ($db): array {
    $act = $db->insert('v4_god_acts', ['power' => $power, 'slot' => null, 'who' => $who, 'began' => time(), 'next' => time(), 'ends' => time() + 86400, 'ended' => 1, 'st' => '[]', 'pic_was' => '', 'pic_now' => '']);
    foreach ($hearts as [$heart, $kind, $warm]) {
        $db->run('REPLACE INTO `v4_god_hearts` (`who`, `heart`, `kind`, `warmth`, `act`, `at`) VALUES (?, ?, ?, ?, ?, ?)', [$who, $heart, $kind, $warm, $act, time()]);
    }
    $s += ['n' => 5, 'joined' => 0, 'rivals' => 0, 'notes' => 0, 'turns' => 0, 'house' => 0, 'crowd' => 0, 'full' => 0, 'lost' => 0, 'sway' => 0, 'm' => ''];
    $a = ['st' => ['rip' => $s]] + god_get($act);
    return [$what($a, $s, god_ripple_of($who, 0), MCC_GOD_TONES[$power], time()), $s, $act];
};
[$boss, $fan] = [$ids[8], $ids[130]];
$gang = fn (int $id): int => $one('SELECT `gang` FROM `users` WHERE `userid` = ?', [$id]);
check($undone(function () use ($ripple, $db, $boss, $fan, $B, $gang): array {
    $db->exec('UPDATE `gangs` SET `gangCAPACITY` = 10 WHERE `gangID` = ?', [$B]);
    [$did, $s] = $ripple($boss, 'gang', god_ripple_joins(...), [[$fan, 'follow', 5]]);
    return [$did, $s['full'], $s['joined'], $gang($fan)];
}) === [true, 1, 0, 0], 'no chair but the two that are kept for players: nobody sits down, and it is said once');
check($undone(function () use ($ripple, $db, $boss, $fan, $B, $gang): array {
    $db->exec('UPDATE `gangs` SET `gangCAPACITY` = 11 WHERE `gangID` = ?', [$B]);
    [$did, $s] = $ripple($boss, 'gang', god_ripple_joins(...), [[$fan, 'follow', 5]]);
    return [$did, $s['joined'], $gang($fan) === $B];
}) === [true, 1, true], 'one more than those, and it is taken');
check($undone(function () use ($ripple, $db, $boss, $fan, $B, $gang): array {
    resident_club_set($fan, ['was' => $B]);
    return [$ripple($boss, 'gang', god_ripple_joins(...), [[$fan, 'follow', 5]])[0], $gang($fan)];
}) === [false, 0], 'nobody goes back to the gang they walked out of');
check($undone(fn (): ?bool => $ripple($boss, 'gang', god_ripple_joins(...), [[$ids[100], 'follow', 5]])[0]) === null, 'nor in where their level does not fit');
check($undone(fn (): ?bool => $ripple($ids[9], 'gang', god_ripple_joins(...), [[$fan, 'follow', 5]])[0]) === null && $undone(fn (): ?bool => $ripple($boss, 'gang', god_ripple_joins(...), [[$ids[17], 'follow', 5]])[0]) === null, 'nor after somebody who does not run it, nor out of a gang of their own');
check($undone(fn (): array => array_slice($ripple($ids[48], 'bless', god_ripple_rival(...), [[$fan, 'envy', -5]]), 0, 1)) === [false], 'nobody a player is counting on is given an enemy');
check($undone(function () use ($ripple, $db, $fan, $ids, $one): array {
    $db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` = ?', [$ids[3], $fan]);
    return [$ripple($ids[131], 'bless', god_ripple_rival(...), [[$fan, 'envy', -5]])[0], $one('SELECT `rival` FROM `v4_residents` WHERE `userid` = ?', [$fan])];
}) === [null, $ids[3]], 'who has a rival already keeps the one they have');
check($undone(fn (): array => [$ripple($ids[131], 'bless', god_ripple_rival(...), [[$ids[48], 'envy', -5]])[0], $one('SELECT `rival` FROM `v4_residents` WHERE `userid` = ?', [$ids[48]])]) === [false, 0], 'and none of them is made one');
check($undone(function () use ($ripple, $ids, $one): array {
    [$did, $s] = $ripple($ids[24], 'bless', god_ripple_rival(...), [[$ids[0], 'envy', -5]]);
    return [$did, $s['not'], $one('SELECT `rival` FROM `v4_residents` WHERE `userid` = ?', [$ids[0]])];
}) === [false, [$ids[0]], 0], 'nor are two presidents set against each other with a player in one of the gangs, and it is looked into once');
check($undone(fn (): array => [$ripple($boss, 'gang', god_ripple_joins(...), [[$ids[48], 'follow', 5]])[0], $gang($ids[48])]) === [null, 0], 'nobody a player employs walks off into a gang');
check($undone(function () use ($ripple, $db, $boss, $fan, $gang): array {
    $db->insert('v4_fights', ['attacker' => 1, 'defender' => $fan, 'city' => 1, 'state' => 'on', 'turn' => 1, 'kit' => '{}', 'log' => '[]', 'started' => time(), 'acted' => time(), 'ended' => 0, 'tell' => '', 'slot' => '']);
    return [$ripple($boss, 'gang', god_ripple_joins(...), [[$fan, 'follow', 5]])[0], $gang($fan)];
}) === [null, 0], 'nor anybody a player is fighting');
$db->exec('UPDATE `v4_great_ties` SET `kind` = \'feud\', `won_a` = 1, `won_b` = 0, `at` = ? WHERE `a` = ? AND `b` = ?', [time() - 12 * 86400, min($h1, $h2), max($h1, $h2)]);
check($undone(function () use ($ripple, $db, $one1, $h1, $h2): array {
    $db->exec('DELETE FROM `v4_god_hearts` WHERE `who` = ?', [$one1]);
    return [$ripple($one1, 'ill', god_ripple_houses(...), [])[0], great_tie($h1, $h2)['kind']];
}) === [true, 'past'], 'a feud nobody has fought for days can be let lie');
check($undone(function () use ($ripple, $db, $one1, $ids, $h1, $h2): array {
    great_peace($h1, $h2);
    return [$ripple($one1, 'ill', god_ripple_houses(...), [[$ids[70], 'envy', -5]])[0], great_tie($h1, $h2)['kind']];
}) === [false, 'past'], 'two houses that have only just had it out do not begin again');
check($undone(function () use ($ripple, $db, $one1, $ids, $h1, $h2): array {
    $db->exec('DELETE FROM `v4_great_ties`');
    $db->exec('UPDATE `v4_great` SET `standing` = 60 WHERE `id` = ?', [$h2]);
    return [$ripple($one1, 'ill', god_ripple_houses(...), [[$ids[70], 'envy', -5]])[0], great_tie($h1, $h2)];
}) === [false, null], 'nor do two that are not of about the same standing');

echo "\n# people who go, and rows somebody holds\n";
$who = $ids[140];
$act = $do('bless', $who);
$t = time();
for ($i = 0; $i < 10; $i++) {
    $turn($t += 4 * 3600 + 60);
}
$hearts = array_column($rows($who), 'heart');
$gone = (int)end($hearts);
check(count($hearts) > 3 && resident_depart($gone) === $gone && !in_array($gone, array_column($rows($who), 'heart')), 'who leaves the city takes their heart along', $hearts);
$db->exec('UPDATE `v4_residents` SET `state` = 2 WHERE `userid` = ?', [$hearts[1]]);
check(!in_array((int)$hearts[1], array_column(god_hearts($who), 'id'), true), 'and somebody who is away is not shown');
$db->exec('UPDATE `v4_god_hearts` SET `at` = ? WHERE `who` = ? AND `heart` = ?', [time() - 61 * 86400, $who, $hearts[2]]);
$db->insert('v4_god_hearts', ['who' => $ids[150], 'heart' => $ids[151], 'kind' => 'recall', 'act' => 1, 'at' => time() - 61 * 86400]);
god_stop($act);
$act = $do('rich', $who);
$turn(time());
$left = array_map('intval', array_column($rows($who), 'heart'));
check(!in_array((int)$hearts[1], $left, true) && !in_array((int)$hearts[2], $left, true) && $rows($ids[150]) === [], 'a new story clears away who has gone, and what is old, theirs and anybody\'s', $left);
$db->exec('UPDATE `v4_residents` SET `state` = 1 WHERE `userid` = ?', [$hearts[1]]);
$other = new database();
$other->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$other->connect();
$other->transaction(function () use ($other, $db, $undone, $ripple, $fan, $ids): void {
    $other->all('SELECT * FROM `v4_residents` WHERE `userid` = ? FOR UPDATE', [$fan]);
    $db->exec('SET SESSION innodb_lock_wait_timeout = 0');
    $out = $undone(fn (): array => [$ripple($ids[131], 'bless', god_ripple_rival(...), [[$fan, 'envy', -5]])[0], $db->value('SELECT 1 FROM `v4_god_hearts` WHERE `who` = ? AND `heart` = ?', [$ids[131], $fan], 0)]);
    $db->exec('SET SESSION innodb_lock_wait_timeout = 50');
    check($out[0] === false && (int)$out[1] === 1, 'a row somebody holds is left for another time, and the rest of the step stands', $out);
});
resident_depart($who);
$turn(time() + 90000);
check(god_get($act)['how'] === 'gone' && $rows($who) === [], 'when the one it is about goes, so does all of it');
$a = ['id' => 0, 'who' => $who, 'other' => 0, 'power' => 'bless', 'st' => []];
god_ripple($a, time());
check($a['st'] === [], 'and there is nothing to be felt about nobody');

echo "\n# what it costs\n";
$who = $ids[17];
$act = $do('talent', $who);
$db->exec('UPDATE `v4_god_acts` SET `next` = 4000000000 WHERE `id` = ?', [$act]);
$a = god_get($act);
[$n, $ms, $most] = [0, 0.0, []];
$t = time();
for ($i = 0; $i < 30; $i++) {
    $t += MCC_GOD_HEARTS_REST;
    $db->seen = [];
    $on = hrtime(true);
    $db->transaction(function () use (&$a, $t): void {
        god_ripple($a, $t);
    });
    $ms += (hrtime(true) - $on) / 1e6;
    $q = count($db->seen);
    $most = $q > count($most) ? array_map(fn (string $s): string => substr($s, 0, 90), array_keys($db->seen)) : $most;
    $n += $q;
}
$db->seen = null;
echo '        ' . round($n / 30, 1) . ' queries at a step and ' . round($ms / 30, 2) . ' ms, ' . count($most) . " at the most\n";
check($n / 30 <= 6.5 && count($most) <= 22, 'about six queries at a step', [$n / 30, $most]);
$db->seen = [];
$b = $a;
god_ripple($b, $t + 60);
check($db->seen === [] && $a === $b, 'none at all when it was looked at a moment ago');
$db->seen = null;

$same('at the end');
check($told($start) === [], 'and nobody has said who did it', $told($start));
check(trim((string)file_get_contents($errors)) === '', 'no error was written down', file_get_contents($errors));
unlink($errors);
echo "\n" . ($failed ? "{$failed} failed" : 'all good') . "\n";
exit($failed ? 1 : 0);
