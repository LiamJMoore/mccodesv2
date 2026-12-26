<?php
/**
 * LMCodes: The Hand raises a nobody (engine/mods/GodRaise.php): to a gang of their own or the chair of the one they are in, to a company, and on to a ballot. Who may not be, what it costs and whose money it is,
 * what becomes of each story, that no player is ever stood against, and what a step costs. For a fresh game: php tests/v4/god_raise_engine.php
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
require __DIR__ . '/god_boot.php';
$start = time();
$user = fn (int $n): array => $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$n]);
$x = fn (int $gang): ?array => raise_gang($gang);
$vault = fn (): int => $one('SELECT `vault` FROM `v4_harrow` WHERE `id` = 1');
$ours = ['new', 'chair', 'sulk', 'sulk_more', 'walk', 'stay', 'light', 'heavy', 'join', 'part', 'alone', 'rent', 'record', 'lost', 'fell', 'stands', 'open', 'head_good', 'head_bad', 'gain', 'loss', 'up', 'down', 'lent', 'player', 'notice', 'sold', 'shut', 'trades',
    'stand', 'wait_shut', 'wait_place', 'wait_away', 'passed', 'blocked', 'late', 'race', 'lead', 'laid', 'off', 'kept', 'gone', 'won', 'beaten', 'office', 'after'];
$words = god_words('raise');
$beats = fn (int $act): array => array_column($db->all("SELECT `kind` FROM `v4_god_beats` WHERE `act` = ? AND `kind` IN ('" . implode("', '", $ours) . "') ORDER BY `id`", [$act]), 'kind');
$last = fn (int $act): string => (string)array_slice($beats($act), -1)[0];
$line = fn (int $act, string $kind): string => (string)$db->value('SELECT `line` FROM `v4_god_beats` WHERE `act` = ? AND `kind` = ? ORDER BY `id` DESC LIMIT 1', [$act, $kind], '');
/** The one step of one story, as the frame takes it. */
$step = function (int $act, int $now) use ($db): void {
    $db->exec('UPDATE `v4_god_acts` SET `next` = ? WHERE `id` = ? AND `ended` = 0', [$now, $act]);
    $db->transaction(fn () => god_go_on($act, $now));
};
/** Only the part of the step that is ours, as often as is asked. */
$bare = function (int $act, int $now) use ($db): array {
    $a = god_get($act);
    $a['next'] = god_powers()[$a['power']]['step']($a, $now);
    $db->exec('UPDATE `v4_god_acts` SET `st` = ?, `ends` = ? WHERE `id` = ?', [firm_pack($a['st']), $a['ends'], $act]);
    return $a;
};
$why = fn (string $power, int $id, string $arg = ''): ?string => god_bar($power, god_args($id, 0, $arg));
$rested = fn () => $db->exec('UPDATE `v4_god_acts` SET `began` = `began` - 5000000 WHERE `ended` > 0');
$temper = function (int $id, string $t) use ($db): void {
    $db->exec('UPDATE `v4_residents` SET `temper` = ? WHERE `userid` = ?', [$t, $id]);
};
$db->exec("UPDATE `v4_residents` SET `temper` = 'cold', `rival` = 0");
$db->exec('UPDATE `users` SET `signedup` = ? WHERE `userid` IN (SELECT `userid` FROM `v4_residents`)', [$start - 60 * 86400]);
$db->exec('DELETE FROM `v4_resident_club`');
$db->exec('UPDATE `v4_harrow_payers` SET `next` = 4000000000');

echo "# the words\n";
$bad = [];
foreach ($words as $key => $all) {
    count($all) >= 4 && count(array_unique($all)) === count($all) && in_array($key, $ours, true) && strlen($key) <= 10 && preg_match('/[^\x20-\x7e]/', implode('', $all)) === 0 && max(array_map(strlen(...), $all)) <= 190 || $bad[] = $key;
}
check(!$bad && !array_diff($ours, array_keys($words)), 'four lines or more for everything that is told, plain, and short enough for what goes in them', [$bad, array_diff($ours, array_keys($words))]);

echo "# a gang of their own\n";
$id = $ids[120];
check(array_keys(raise_gang_options(god_args($id))) === ['new'] && array_keys(raise_gang_options(god_args($ids[9]))) === ['new', 'chair'] && array_keys(raise_gang_options(god_args($ids[8]))) === ['new'], 'the chair is offered to those who are in a gang and do not run it');
check($why('gang', $ids[48], 'new') !== null && $why('gang', 2, 'new') !== null && $why('gang', $ids[8], 'new') === 'They run a gang as it is.' && $why('gang', $id, 'chair') !== null, 'not for whoever a player employs, a player, a president, or a chair in no gang');
$db->exec('UPDATE `users` SET `jail` = 30 WHERE `userid` = ?', [$id]);
$cell = $why('gang', $id, 'new');
$db->exec('UPDATE `users` SET `jail` = 0, `hospital` = 30 WHERE `userid` = ?', [$id]);
$bed = $why('gang', $id, 'new');
$db->exec('UPDATE `users` SET `hospital` = 0 WHERE `userid` = ?', [$id]);
check($cell !== null && $bed !== null && $why('gang', $id, 'new') === null, 'nor out of a cell or a bed', [$cell, $bed]);
$plan = god_plan('gang', god_args($id, 0, 'new'));
$need = MCC_GANG_PRICE + raise_kitty(45);
check($plan['why'] === null && str_contains(implode(' ', $plan['lines']), raise_cash($need)), 'the second look has what it takes from the vault', $plan);
$db->exec('UPDATE `v4_harrow` SET `vault` = 1000000');
harrow(true);
check(str_contains((string)$why('gang', $id, 'new'), 'Harrow can part with'), 'and it is refused when he has not got it', $why('gang', $id, 'new'));
$db->exec('UPDATE `v4_harrow` SET `vault` = 1000000000');
harrow(true);
resident_club_set($id, ['saved' => 40000]);
[$had, $pocket, $saved, $gangs] = [$vault(), (int)$user($id)['money'], god_saved($id), $one('SELECT COUNT(*) FROM `gangs`')];
$did = god_do('gang', $id, 1, 0, 'new');
$new = (int)$user($id)['gang'];
$g = $x($new);
check($did['ok'] && $g !== null && (int)$g['gangPRESIDENT'] === $id && (int)$g['kitty'] === raise_kitty(45) && $one('SELECT COUNT(*) FROM `gangs`') === $gangs + 1, 'there is one more gang, theirs, with a kitty', [$did, $g]);
check($had - $vault() === $need - 40000 && (int)$user($id)['money'] === $pocket && god_saved($id) === $saved && resident_club($id)['saved'] === 0, 'to the dollar: the vault paid the price and the kitty, less what they had put by for one', [$had - $vault(), $need]);
check($one("SELECT COUNT(*) FROM `v4_power_log` WHERE `gang` = ? AND `kind` = 'founded' AND `who` = ?", [$new, $id]) === 1 && $beats($did['id']) === ['new'] && god_do('gang', $id, 1, 0, 'new')['ok'] === false, 'it is on the record as any gang is, and it is done once');
$act = $did['id'];
$least = $why('gang', $ids[101], 'new');
$did = god_do('gang', $ids[101], 1, 0, 'new');
$u = $user($ids[101]);
check($least === null && $did['ok'] && (int)$u['level'] === 5 && (int)$u['maxhp'] === 1000 + 150 && (float)$u['exp'] >= 0 && (int)$u['gang'] > 0 && (int)$x((int)$u['gang'])['least'] <= 5, 'somebody of level 2 is brought up to 5, with all that a level is, and no more', [$did, $u['level'], $u['maxhp'], $u['exp']]);
check(raise_level_no(4, 15) !== null && raise_level_no(5, 15) === null && raise_level($user($ids[101]), 5)['level'] == 5, 'ten levels is the most, and nobody who is there already is touched');
$young = $did['id'];

// the days of it
$t = $start + 3600;
$bare($act, $t += 6 * 3600);
check($beats($act) === ['new'], 'nothing is told when nothing has happened', $beats($act));
$bare($act, $t = $start + MCC_RAISE_ALONE + 3600);
check($beats($act) === ['new', 'alone'], 'a president alone for a day and a half is', $beats($act));
$row = $db->row('SELECT * FROM `gangs` WHERE `gangID` = ?', [$new]);
$db->transaction(fn () => crew_seat($row, $ids[121]));
$bare($act, $t += 3600);
check($beats($act) === ['new', 'alone', 'join'] && str_contains($line($act, 'join'), resident_plain($user($ids[121])['username'])) && str_contains($line($act, 'join'), '2'), 'who has come in, and how many they are', $line($act, 'join'));
$db->exec('UPDATE `users` SET `gang` = 0 WHERE `userid` = ?', [$ids[121]]);
$bare($act, $t += 3600);
$db->exec('UPDATE `v4_resident_gangs` SET `broke` = 1, `kitty` = 123 WHERE `gang` = ?', [$new]);
$bare($act, $t += 3600);
$bare($act, $t += 3600);
check(array_slice($beats($act), 3) === ['part', 'rent'] && str_contains($line($act, 'rent'), '$123'), 'who has gone, and the rent, once', $beats($act));
power_note('gang', 'war', "The {$g['gangNAME']} went to war with The Alder Boys (residents)", ['who' => $id, 'gang' => $new, 'other' => $A]);
power_note('gang', 'war', 'Two others went to war', ['who' => 1, 'gang' => $C, 'other' => $D]);
$bare($act, $t += 3600);
check(array_count_values($beats($act))['record'] === 1 && str_contains($line($act, 'record'), 'with The Alder Boys.'), 'their first war, off the record, and nobody else\'s', $line($act, 'record'));
$undone(function () use ($db, $new, $act, $bare, $beats, $t, $ids): void {
    $db->exec('UPDATE `gangs` SET `gangPRESIDENT` = ? WHERE `gangID` = ?', [$ids[121], $new]);
    $a = $bare($act, $t + 3600);
    check(in_array('lost', $beats($act), true) && isset($a['st']['done']) && $a['ends'] === $t + 3600 + MCC_RAISE_AFTER && $bare($act, $t + 7200)['next'] === 0 && count(array_keys($beats($act), 'lost')) === 1, 'when somebody else has the chair it is said once, and the story comes to its end', $beats($act));
});
$undone(function () use ($db, $new, $act, $bare, $beats, $t): void {
    $db->exec('DELETE FROM `v4_resident_gangs` WHERE `gang` = ?', [$new]);
    $db->exec('DELETE FROM `gangs` WHERE `gangID` = ?', [$new]);
    $bare($act, $t + 3600);
    check(in_array('fell', $beats($act), true), 'and when the gang is no more');
});
god_stop($young);
check(god_get($young)['how'] === 'stop' && !in_array('stands', $beats($young), true), 'one that is let go of says nothing of how it ended');
$end = $days($act, $t, 15);
check(god_get($act)['how'] === 'over' && in_array('stands', $beats($act), true) && $end - $start >= 7 * 86400 && $end - $start < 8 * 86400, 'the story ends by itself after a week, and says whether it stands', [$beats($act), $end - $start]);

echo "# out of one gang and into another\n";
$temper($ids[0], 'proud');
$db->exec('UPDATE `v4_residents` SET `rival` = 0 WHERE `userid` IN (?, ?)', [$ids[0], $ids[5]]);              // a story before this one may have left somebody with one
check(god_do('gang', $ids[5], 1, 0, 'new')['ok'] && (int)$user($ids[5])['gang'] !== $A && $one('SELECT `members` FROM `v4_resident_gangs` WHERE `gang` = ?', [$A]) === 7, 'whoever is in a gang walks out of it first');
$act = $one('SELECT MAX(`id`) FROM `v4_god_acts`');
$db->exec('UPDATE `v4_residents` SET `rival` = 0');                       // whoever else has fallen out by now, with the luck of the day
$seen = [];
for ($i = 0; $i < 80; $i++) {
    $seen[] = $undone(function () use ($bare, $act, $start, $db, $ids, $beats, $one, $user, $A): string {
        $bare($act, $start + 7200);
        $kind = $beats($act)[1] ?? '';
        $kind === 'sulk' && ($one('SELECT `rival` FROM `v4_residents` WHERE `userid` = ?', [$ids[0]]) !== $ids[5] || $one('SELECT `rival` FROM `v4_residents` WHERE `userid` = ?', [$ids[5]]) !== $ids[0]) && $kind = 'wrong';
        return (int)$user($ids[0])['gang'] === $A ? $kind : 'left';
    });
}
$seen = array_count_values($seen);
check(($seen['sulk'] ?? 0) > 0 && ($seen[''] ?? 0) > 0 && count($seen) === 2, 'a proud president left behind has a rival out of it, or gets over it, and stays where they are', $seen);
$db->insert('v4_gang_posts', ['userid' => $ids[6], 'gang' => $A] + ($db->all("SHOW COLUMNS FROM `v4_gang_posts` LIKE 'since'") ? ['since' => $start] : []));
check(str_contains((string)$why('gang', $ids[6], 'new'), 'something on'), 'somebody with a post in their gang is not taken out of it', $why('gang', $ids[6], 'new'));
$db->exec('DELETE FROM `v4_gang_posts` WHERE `userid` = ?', [$ids[6]]);

echo "# the chair\n";
[$old, $id] = [$ids[8], $ids[11]];
$chair = fn (): ?string => god_bar('gang', god_args($id, 0, 'chair'));
check(str_contains((string)$why('gang', $ids[26], 'chair'), 'player in that gang') && !god_do('gang', $ids[26], 1, 0, 'chair')['ok'], 'never in a gang with a player in it', $why('gang', $ids[26], 'chair'));
$undone(function () use ($db, $B, $chair): void {
    $db->insert('applications', ['appUSER' => 2, 'appGANG' => $B, 'appTEXT' => 'x']);
    check(str_contains((string)$chair(), 'asked to be let'), 'nor while a player has asked to come in', $chair());
});
$undone(function () use ($db, $old, $id, $chair, $why): void {
    $db->run('INSERT INTO `v4_king_patrons` (`userid`, `climber`) VALUES (2, ?)', [$old]);
    check(str_contains((string)$chair(), 'stands behind the president'), 'nor from somebody a player stands behind', $chair());
    $db->exec('UPDATE `v4_king_patrons` SET `climber` = ?', [$id]);
    check(str_contains((string)$chair(), 'stands behind them') && $why('firm', $id, 'stand') !== null && $why('ballot', $id) !== null, 'and whoever a player stands behind is the player\'s to raise');
});
$undone(function () use ($db, $ids, $id, $chair, $why): void {
    $was = $chair();
    $db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` = ?', [$ids[24], $id]);
    check($was === null && str_contains((string)$chair(), 'come to a war') && str_contains((string)$why('gang', $id, 'new'), 'come to a war'), 'nor for somebody whose enemy runs a gang with a player in it', [$was, $chair()]);
});
$undone(function () use ($db, $id, $B, $one): void {
    $did = god_do('gang', $id, 1, 0, 'chair');
    $db->exec('UPDATE `users` SET `level` = IF(`userid` = ?, 5, 60) WHERE `gang` = ?', [$id, $B]);
    $db->run('INSERT INTO `v4_king_patrons` (`userid`, `climber`) VALUES (2, ?)', [$id]);
    $a = god_get($did['id']);
    $at = $one('SELECT `chair_at` FROM `v4_resident_gangs` WHERE `gang` = ?', [$B]);
    raise_gang_room($a, 'x', time());
    $held = $one('SELECT `chair_at` FROM `v4_resident_gangs` WHERE `gang` = ?', [$B]) === $at;
    $db->exec('DELETE FROM `v4_king_patrons` WHERE `climber` = ?', [$id]);
    raise_gang_room($a, 'x', time());
    check($did['ok'] && $held && $one('SELECT `chair_at` FROM `v4_resident_gangs` WHERE `gang` = ?', [$B]) < $at, 'and a president a player has come to stand behind keeps the peace a new one has', [$did, $held]);
});
$undone(function () use ($db, $A, $B, $chair): void {
    $db->insert('gangwars', ['warDECLARER' => $A, 'warDECLARED' => $B, 'warTIME' => time()]);
    check(str_contains((string)$chair(), 'war'), 'nor in a war');
});
$undone(function () use ($db, $B, $id, $chair, $ids): void {
    $db->exec('UPDATE `v4_resident_gangs` SET `city` = 14 WHERE `gang` = ?', [$B]);
    check(str_contains((string)$chair(), 'takes level 97'), 'nor where the level is far above them', $chair());
    $db->exec('UPDATE `v4_resident_gangs` SET `city` = 9 WHERE `gang` = ?', [$B]);
    $did = $db->transaction(fn (): array => raise_gang_go(god_args($id, 0, 'chair', 0, true), 999999, time()));
    check($db->value('SELECT `level` FROM `users` WHERE `userid` = ?', [$id]) == 50 && str_contains($did['said'], 'from level 45 to 50'), 'but five levels short of a chair are five levels brought up', $did['said']);
});
$plan = god_plan('gang', god_args($id, 0, 'chair'));
[$had, $worth] = [$vault(), $db->row('SELECT `gangMONEY`, `gangRESPECT`, `gangCAPACITY` FROM `gangs` WHERE `gangID` = ?', [$B])];
$did = god_do('gang', $id, 1, 0, 'chair');
$act = $did['id'] ?? 0;
$g = $x($B);
check($plan['why'] === null && count($plan['lines']) === 3 && $did['ok'] && (int)$g['gangPRESIDENT'] === $id && (int)$g['gangVICEPRES'] === $ids[9] && (int)$user($old)['gang'] === $B, 'they have the chair, the vice is who it was, and the old president is still there', [$plan, $did, $g]);
check($vault() === $had && $db->row('SELECT `gangMONEY`, `gangRESPECT`, `gangCAPACITY` FROM `gangs` WHERE `gangID` = ?', [$B]) === $worth && $one("SELECT COUNT(*) FROM `v4_power_log` WHERE `kind` = 'heir' AND `gang` = ? AND `who` = ? AND `other` = ?", [$B, $id, $old]) === 1
    && $one("SELECT COUNT(*) FROM `v4_power_log` WHERE `kind` IN ('coup', 'vote') AND `gang` = ?", [$B]) === 0, 'no money has moved, and the record says that one stood down, not that there was a vote');
$undone(function () use ($db, $C, $ids, $one): void {                  // the vice is raised: whoever got up sits beside them
    $db->transaction(fn (): array => raise_gang_go(god_args($ids[161], 0, 'chair', 0, true), 999998, time()));
    check($one('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$C]) === $ids[161] && $one('SELECT `gangVICEPRES` FROM `gangs` WHERE `gangID` = ?', [$C]) === $ids[160], 'where it was the vice, the two change places');
});
$db->exec('UPDATE `v4_residents` SET `rival` = 0');                       // whoever else has fallen out by now, with the luck of the day
$seen = [];
$db->exec("UPDATE `v4_residents` SET `temper` = 'hot' WHERE `userid` = ?", [$old]);
for ($i = 0; $i < 120; $i++) {
    $seen[] = $undone(function () use ($bare, $act, $start, $one, $id, $old, $beats, $user, $B, $db): string {
        $a = $bare($act, $start + 7200);
        $kind = $beats($act)[1] ?? '?';
        $in = (int)$user($old)['gang'] === $B;
        $right = match ($kind) {
            'walk' => !$in && $a['st']['m'] === 7 && $one('SELECT `members` FROM `v4_resident_gangs` WHERE `gang` = ?', [$B]) === 7 && $one("SELECT COUNT(*) FROM `v4_resident_news` WHERE `a` = ? AND `text` LIKE 'has left%'", [$old]) === 1,
            'sulk' => $in && $one('SELECT `rival` FROM `v4_residents` WHERE `userid` = ?', [$old]) === $id,
            default => $in,
        };
        $bare($act, $start + 9000);
        return $right && count($beats($act)) === 2 ? $kind : "wrong {$kind}";
    });
}
$seen = array_count_values($seen);
ksort($seen);
check(array_keys($seen) === ['stay', 'sulk', 'walk'], 'a hot-headed one walks out, or stays with a grudge, or lets it go: what is told is what the tables have, and it is told once', $seen);
$undone(function () use ($bare, $act, $start, $beats, $db, $old, $ids): void {
    $db->exec('UPDATE `v4_residents` SET `rival` = ?, `temper` = ? WHERE `userid` = ?', [$ids[70], 'cold', $old]);
    for ($i = 0; $i < 60 && !in_array('sulk_more', $beats($act), true); $i++) {
        $a = god_get($act);
        $db->transaction(function () use (&$a, $start): void {
            raise_gang_old($a, 'Somebody', $start + 7200);
        });
        $db->exec('UPDATE `users` SET `gang` = (SELECT `gang` FROM (SELECT `gang` FROM `users` WHERE `userid` = ?) AS `q`) WHERE `userid` = ?', [$a['who'], $old]);
    }
    check(in_array('sulk_more', $beats($act), true) && $db->value('SELECT `rival` FROM `v4_residents` WHERE `userid` = ?', [$old]) == $ids[70], 'one who has a rival already keeps that one');
});
$undone(function () use ($bare, $act, $start, $beats, $db, $old, $one): void {
    $db->exec('UPDATE `v4_residents` SET `state` = 2 WHERE `userid` = ?', [$old]);
    $a = $bare($act, $start + 7200);
    check($a['st']['old'] === 0 && count($beats($act)) === 1, 'and nothing is made of one who has left the city');
});
$a = god_get($act);
$a['st']['old'] = 0;
$db->exec('UPDATE `v4_god_acts` SET `st` = ? WHERE `id` = ?', [firm_pack($a['st']), $act]);
foreach (['light' => 45, 'heavy' => 80] as $kind => $level) {
    $undone(function () use ($db, $B, $id, $act, $bare, $beats, $kind, $level, $start, $one): void {
        $db->exec('UPDATE `users` SET `level` = 60 WHERE `gang` = ?', [$B]);
        $db->exec('UPDATE `users` SET `level` = ? WHERE `userid` = ?', [$level, $id]);
        $kind === 'light' && $db->exec('UPDATE `users` SET `level` = 5 WHERE `userid` = ?', [$id]);
        $bare($act, $t = $start + MCC_RAISE_ROOM + 600);
        $free = $one('SELECT `chair_at` FROM `v4_resident_gangs` WHERE `gang` = ?', [$B]) <= $t - MCC_CLUB_VOTE[2];
        check(in_array($kind, $beats($act), true) && $free === ($kind === 'light'), $kind === 'light' ? 'a president most of them outweigh has no peace: there can be a vote' : 'one who outweighs them has the peace every president has', $beats($act));
    });
}
$db->exec('UPDATE `v4_residents` SET `temper` = ? WHERE `userid` = ?', ['cold', $old]);
$days($act, $start + 3600);
check(god_get($act)['how'] === 'over' && in_array('stands', $beats($act), true) && array_intersect(['light', 'heavy'], $beats($act)), 'the whole of it runs to its end', $beats($act));
$same('gangs');

echo "# a company\n";
$id = $ids[130];
$opts = raise_firm_options(god_args($id));
check(isset($opts['stand'], $opts['ships'], $opts['casino']) && array_keys(raise_firm_options(god_args($ids[102]))) === ['stand'] && !isset(raise_firm_options(god_args($ids[40]))['garage']) && isset(raise_firm_options(god_args($ids[40]))['mine']), 'what is offered is what their level and what they have allow, and a newsstand to anybody', $opts);
check($why('firm', $ids[48], 'stand') !== null && $why('firm', $ids[60], 'garage') !== null && $why('firm', $ids[102], 'garage') !== null && $why('firm', $id, 'zoo') !== null, 'not for whoever a player employs, a Don, somebody not up to it, or a trade there is not', $why('firm', $ids[60], 'garage'));
$had = $vault();
$db->run('INSERT INTO `v4_resident_means` (`userid`, `saved`, `worth`, `at`, `next`) VALUES (?, 30000, 30000, ?, ?) ON DUPLICATE KEY UPDATE `saved` = 30000, `worth` = 30000, `at` = VALUES(`at`), `next` = VALUES(`next`)', [$id, time(), MCC_HANDS_NEVER]);
$plan = god_plan('firm', god_args($id, 0, 'garage'));
$did = god_do('firm', $id, 1, 0, 'garage');
$act = $did['id'] ?? 0;
$f = raise_firm($firm = (int)(god_get($act)['st']['firm'] ?? 0));
$gift = $had - $vault();
check($plan['why'] === null && $did['ok'] && $f !== null && $f['owner'] === $id && $f['state'] === 'open' && $f['people'] > 0 && $one('SELECT `npc` FROM `v4_firms` WHERE `id` = ?', [$firm]) === 1, 'they own it, it is open, and people work there', [$plan, $did, $f]);
check(abs($gift - (161000 - 30000)) <= 5 && god_saved($id) === 21000 && $one('SELECT `next` FROM `v4_resident_means` WHERE `userid` = ?', [$id]) < $start + 3 * 86400, 'to the dollar: the vault made up the price and a little to run it on, that is what they have left, and they look in tomorrow', [$gift, god_saved($id)]);
$db->exec('DELETE FROM `v4_resident_hands` WHERE `userid` = ?', [$ids[44]]);
$did = god_do('firm', $ids[44], 1, 0, 'stand');
check($did['ok'] && $one('SELECT COUNT(*) FROM `v4_firm_staff` WHERE `userid` = ?', [$ids[44]]) === 0, 'whoever had a post with another resident has left it', $did);
$did = god_do('firm', $ids[102], 1, 0, 'stand');
check($did['ok'] && (int)$user($ids[102])['level'] === 3, 'and somebody of level 2 is brought up for a newsstand', $did);

$t = $start + 3600;
$bare($act, $t += 3600);
check(in_array($beats($act)[1] ?? '', ['head_good', 'head_bad'], true) && str_contains($line($act, $beats($act)[1]), (string)god_get($act)['st']['head']), 'what they have for business is told first', $beats($act));
$db->exec('UPDATE `v4_firms` SET `stars` = `stars` + 1 WHERE `id` = ?', [$firm]);
$bare($act, $t += 3600);
$db->exec('UPDATE `v4_firms` SET `stars` = `stars` - 3 WHERE `id` = ?', [$firm]);
$bare($act, $t += 3600);
check(array_slice($beats($act), 2) === ['up', 'down'], 'then the name of the place, up and down', $beats($act));
$db->run('INSERT INTO `v4_firm_books` (`firm`, `day`, `sales`, `wages`, `goods`) VALUES (?, ?, 1000, 300, 200)', [$firm, firm_today() + 1]);
$bare($act, $t += 3600);
check($last($act) === 'gain' && preg_match('/\$[\d,]+/', $line($act, 'gain')) === 1, 'then the books', $line($act, 'gain'));
$db->run('INSERT INTO `v4_firm_books` (`firm`, `day`, `sales`, `losses`) VALUES (?, ?, 1, 90000)', [$firm, firm_today() + 2]);
$bare($act, $t += 3600);
check($last($act) === 'gain', 'not twice in a day');
$bare($act, $t += 41 * 3600);
$net = $one('SELECT SUM(`sales` + `other` - `goods` - `wages` - `hands` - `running` - `fees` - `upkeep` - `losses`) FROM `v4_firm_books` WHERE `firm` = ?', [$firm]);
check($last($act) === 'loss' && str_contains($line($act, 'loss'), raise_cash(-$net)), 'and they are read as they are', [$line($act, 'loss'), $net]);
$undone(function () use ($db, $firm, $act, $bare, $beats, $t): void {
    $db->insert('v4_firm_staff', ['firm' => $firm, 'userid' => 3, 'post' => 'desk', 'wage' => 500, 'since' => time()]);
    $bare($act, $t + 3600);
    check(in_array('player', $beats($act), true), 'a player who takes a post there is marked in the room');
});
$undone(function () use ($db, $firm, $act, $bare, $beats, $line, $t): void {
    $f = firm_get($firm, true);
    $f['st']['lent'] = 4321;
    firm_save($f);
    $bare($act, $t + 3600);
    check(str_contains($line($act, 'lent'), '$4,321'), 'their own money put into it is told');
    $f = firm_get($firm, true);
    resident_firm_down($f, '', 0);
    firm_save($f);
    $bare($act, $t + 7200);
    check(in_array('notice', $beats($act), true), 'notice given is told');
    resident_firm_shut($firm);
    $a = $bare($act, $t + 9000);
    check(in_array('shut', $beats($act), true) && isset($a['st']['done']), 'and the last of it', $beats($act));
});
$undone(function () use ($db, $firm, $act, $bare, $beats, $line, $t, $ids, $user): void {
    $db->exec('UPDATE `v4_firms` SET `owner` = ? WHERE `id` = ?', [$ids[131], $firm]);
    $bare($act, $t + 3600);
    check(str_contains($line($act, 'sold'), resident_plain($user($ids[131])['username'])), 'one that is sold says to whom', $line($act, 'sold'));
});
$days($act, $t);
check(god_get($act)['how'] === 'over' && $last($act) === 'trades', 'the whole of it runs to its end', $beats($act));
foreach ($db->all('SELECT `id` FROM `v4_god_acts` WHERE `ended` = 0') as $r) {
    god_stop((int)$r['id']);
}
$same('companies');

echo "# a ballot\n";
/*
 * The weeks here are the next ones and not this one, so that it is never Sunday: $monday is next Monday, and $wed the Wednesday after it. raise_ballot_go() is asked with the time it is to be, in the frame's own way.
 */
$monday = raise_monday($start);
hall_settle($monday + 60);
hall_state(true);
$wed = strtotime('+2 days noon', $monday);
$count = raise_monday($wed);
$week = hall_next_week($wed);
$stand = function (int $id, int $now) use ($db): int {
    return $db->transaction(function () use ($db, $id, $now): int {
        $act = $db->insert('v4_god_acts', ['power' => 'ballot', 'slot' => "ballot:{$id}", 'who' => $id, 'began' => $now, 'next' => $now, 'ends' => $now + 12 * 86400, 'st' => '[]', 'pic_was' => firm_pack(god_picture($id)), 'pic_now' => '']);
        $did = raise_ballot_go(god_args($id, 0, '', 0, true), $act, $now);
        $db->exec('UPDATE `v4_god_acts` SET `title` = ?, `next` = ?, `ends` = ?, `st` = ? WHERE `id` = ?', [$did['title'], $did['next'], $did['ends'], firm_pack($did['st']), $act]);
        return $act;
    });
};
$paper = fn (int $id): ?array => $db->row('SELECT * FROM `v4_hall_candidates` WHERE `userid` = ? AND `settled` = 0', [$id]);
$db->exec("DELETE FROM `v4_hall_candidates` WHERE `week` >= ?", [$week]);
$db->exec('DELETE FROM `v4_hall_terms` WHERE `city` = 1 AND `week` = ?', [turf_week()]);
[$id, $rival] = [$ids[140], $ids[141]];
check($why('ballot', $id) === null && count(god_plan('ballot', god_args($id))['lines']) >= 4, 'somebody at home, known here, whom no player is against, may stand', $why('ballot', $id));
$undone(function () use ($db, $id, $vault, $one): void {                // through the frame, on whatever day this is
    $had = $vault();
    $did = god_do('ballot', $id, 1);
    $up = $one('SELECT COUNT(*) FROM `v4_hall_candidates` WHERE `userid` = ? AND `settled` = 0', [$id]);
    $a = god_get($did['id'] ?? 0);
    check($did['ok'] && ($up === 1) === ($a['st']['state'] === 'up') && $had - $vault() === $up * MCC_HALL_DEPOSIT && $a['ends'] <= time() + 16 * 86400, 'done for real it is a poster, or a wait for Monday that has cost nothing', [$did, $a['st']]);
});
$undone(function () use ($db, $id, $why, $ids, $start): void {
    $db->insert('v4_hall_terms', ['city' => 1, 'week' => turf_week(), 'userid' => 4]);
    check(str_contains((string)$why('ballot', $id), 'A player is Don'), 'not against a player who is Don');
    $GLOBALS['set']['engine_hall_snap'] = '1:' . (time() - 60) . ':' . (time() + 600) . ':' . (time() + 1200) . ':' . (int)$db->value('SELECT `location` FROM `users` WHERE `userid` = ?', [$id]);
    check(str_contains((string)$why('ballot', $id), 'An election has been called'), 'nor while an election called for today is on, which would have the poster');
    $a = ['who' => $id, 'st' => ['city' => 1, 'monday' => 0]];
    $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_hall_week'", [turf_week()]);
    $next = raise_ballot_wait($a, time());
    check($next > time() + 1200 && $db->value('SELECT 1 FROM `v4_hall_candidates` WHERE `userid` = ?', [$id]) === null, 'and one that waits for Monday lets such an election go by first', $next - time());
    unset($GLOBALS['set']['engine_hall_snap']);
    $db->exec('UPDATE `v4_hall_terms` SET `ousted` = 1 WHERE `city` = 1');
    $db->run("INSERT INTO `v4_hall_candidates` (`week`, `userid`, `city`, `pledge`, `policy`, `deposit`, `at`) VALUES (?, 3, 1, 'xxxxx', 'blind', 25000, 1)", [hall_next_week()]);
    check(str_contains((string)$why('ballot', $id), 'A player stands') && $why('ballot', $ids[170]) === null, 'nor one who stands there, which is nothing to another city');
    $db->exec('DELETE FROM `v4_hall_candidates` WHERE `userid` = 3');
    $db->run('INSERT INTO `v4_hall_votes` (`week`, `voter`, `city`, `candidate`, `at`) VALUES (?, 3, 1, -1, 1)', [hall_next_week()]);
    check(str_contains((string)$why('ballot', $id), 'A player stands or has voted'), 'nor where one has voted');
    $db->exec('DELETE FROM `v4_hall_votes`');
    // nor against somebody a player is behind
    $db->run("INSERT INTO `v4_hall_candidates` (`week`, `userid`, `city`, `pledge`, `policy`, `deposit`, `at`) VALUES (?, ?, 1, 'xxxxx', 'blind', 25000, 1)", [hall_next_week(), $ids[130]]);
    $free = $why('ballot', $id);
    $db->run('INSERT INTO `v4_king_patrons` (`userid`, `climber`) VALUES (2, ?)', [$ids[130]]);
    check($free === null && str_contains((string)$why('ballot', $id), 'is behind somebody who stands'), 'nor against a resident a player stands behind', [$free, $why('ballot', $id)]);
    $db->exec('DELETE FROM `v4_hall_candidates` WHERE `userid` = ?', [$ids[130]]);
    $db->run('UPDATE `v4_hall_terms` SET `ousted` = 0, `userid` = ? WHERE `city` = 1 AND `week` = ?', [$ids[130], turf_week()]);
    check(str_contains((string)$why('ballot', $id), 'stands behind the one who is'), 'on the ballot or in the office');
    $db->exec('UPDATE `v4_hall_terms` SET `ousted` = 1 WHERE `city` = 1');
    $db->exec('DELETE FROM `v4_king_patrons` WHERE `climber` = ?', [$ids[130]]);
    $db->exec('UPDATE `users` SET `location` = 2 WHERE `userid` = ?', [$id]);
    check(str_contains((string)$why('ballot', $id), 'away from home'), 'nor away from home');
    $db->exec('UPDATE `users` SET `location` = 1, `signedup` = ? WHERE `userid` = ?', [$start - 86400, $id]);
    check(str_contains((string)$why('ballot', $id), 'have not been in the city'), 'nor in their first days');
});
$db->exec('UPDATE `users` SET `money` = 10, `level` = 2 WHERE `userid` = ?', [$id]);
$had = $vault();
$act = $stand($id, $wed);
$c = $paper($id);
check($c !== null && $c['week'] === $week && (int)$c['city'] === 1 && $c['party'] === resident_party((string)$db->value('SELECT `trade` FROM `v4_residents` WHERE `userid` = ?', [$id]), 'cold') && (int)$user($id)['money'] === 10 && $had - $vault() === MCC_HALL_DEPOSIT && (int)$user($id)['level'] === 5,
    'the poster is up for their own party, the vault has paid the deposit to the dollar, their pocket is as it was, and the level is what it takes', [$c, $user($id)['money'], $had - $vault()]);
check($beats($act) === ['stand'] && str_contains($line($act, 'stand'), MCC_HALL_POLICIES[$c['policy']]['name']) && $one("SELECT COUNT(*) FROM `v4_power_log` WHERE `kind` = 'stands' AND `who` = ?", [$id]) === 1 && $why('ballot', $id) !== null, 'the record has it as it has every candidate, and it is done once', $line($act, 'stand'));
$a = god_get($act);
check($a['ends'] === $count + 2 * MCC_RAISE_OFFICE && raise_ballot_next($count, $count - 86400 - 600) === $count - 86400 + 60 && raise_ballot_next($count, $count - 60) === $count + 120, 'it looks when posters close and when the count is due, whatever else', $a['ends'] - $count);
// a player stands after all
$undone(function () use ($db, $act, $id, $week, $bare, $beats, $paper, $user, $wed, $one, $vault): void {
    $db->run("INSERT INTO `v4_hall_candidates` (`week`, `userid`, `city`, `pledge`, `policy`, `deposit`, `at`) VALUES (?, 3, 1, 'xxxxx', 'blind', 25000, ?)", [$week, $wed]);
    hall_favour_add($week, [[1, array_key_first(hall_crowds(1)), $id, 3]], $wed);
    $a = $bare($act, $wed + 7200);
    check($paper($id) === null && (int)$user($id)['money'] === 10 + MCC_HALL_DEPOSIT && $one('SELECT COUNT(*) FROM `v4_hall_favour` WHERE `userid` = ?', [$id]) === 0 && $beats($act) === ['stand', 'off'] && isset($a['st']['done']) && $one('SELECT COUNT(*) FROM `v4_hall_candidates` WHERE `userid` = 3') === 1,
        'when a player stands the poster comes down, with what they had done for the crowds, and the deposit is theirs again', [$beats($act), $user($id)['money']]);
});
$undone(function () use ($db, $act, $id, $week, $bare, $beats, $paper, $user, $wed): void {
    $db->run("INSERT INTO `v4_hall_candidates` (`week`, `userid`, `city`, `pledge`, `policy`, `deposit`, `at`) VALUES (?, 3, 1, 'xxxxx', 'blind', 25000, ?)", [$week, $wed]);
    $db->run('INSERT INTO `v4_hall_votes` (`week`, `voter`, `city`, `candidate`, `at`) VALUES (?, 2, 1, ?, ?)', [$week, $id, $wed]);
    $bare($act, $wed + 7200);
    $bare($act, $wed + 9000);
    check($paper($id) !== null && $beats($act) === ['stand', 'kept'] && (int)$user($id)['money'] === 10, 'unless a player has voted for them: that vote is not thrown away', $beats($act));
});
$undone(function () use ($db, $act, $id, $ids, $week, $bare, $beats, $paper, $wed): void {
    $db->run("INSERT INTO `v4_hall_candidates` (`week`, `userid`, `city`, `pledge`, `policy`, `deposit`, `at`) VALUES (?, ?, 1, 'xxxxx', 'blind', 25000, ?)", [$week, $ids[130], $wed]);
    $bare($act, $wed + 7200);
    $alone = $paper($id) !== null;
    $db->run('INSERT INTO `v4_king_patrons` (`userid`, `climber`) VALUES (2, ?)', [$ids[130]]);
    $bare($act, $wed + 9000);
    check($alone && $paper($id) === null && in_array('off', $beats($act), true), 'it comes down for a resident a player has come to stand behind as well', $beats($act));
});
$undone(function () use ($db, $act, $id, $week, $bare, $beats, $paper, $wed): void {
    $db->run("INSERT INTO `v4_hall_candidates` (`week`, `userid`, `city`, `pledge`, `policy`, `deposit`, `at`) VALUES (?, 3, 1, 'xxxxx', 'blind', 25000, ?)", [$week, $wed]);
    $db->run('INSERT INTO `v4_king_patrons` (`userid`, `climber`) VALUES (2, ?)', [$id]);
    $bare($act, $wed + 7200);
    check($paper($id) !== null && in_array('kept', $beats($act), true), 'and stays when one stands behind them by now', $beats($act));
    $a = god_get($act);
    unset($a['st']['kept']);
    god_close($a, 'stop', $wed + 9000);
    check($paper($id) !== null, 'also when the story is let go of');
});
$undone(function () use ($db, $act, $id, $paper, $user, $beats): void {
    $a = god_get($act);
    god_close($a, 'stop', $a['began'] + 3600);
    check($paper($id) === null && (int)$user($id)['money'] === 10 + MCC_HALL_DEPOSIT && god_get($act)['how'] === 'stop', 'let go of early, it comes down as well: nobody would be watching for a player');
});
$undone(function () use ($db, $act, $id, $beats, $bare, $wed): void {
    $db->exec('UPDATE `users` SET `hospital` = 90 WHERE `userid` = ?', [$id]);
    $bare($act, $wed + 7200);
    $bare($act, $wed + 9000);
    check($beats($act) === ['stand', 'laid'], 'a candidate in a bed is told of once');
    $db->exec('DELETE FROM `v4_hall_candidates` WHERE `userid` = ?', [$id]);
    $a = $bare($act, $wed + 10000);
    check($beats($act) === ['stand', 'laid', 'gone'] && isset($a['st']['done']), 'and one whose name is off the ballot, too');
});
// the party has its one name, and the week that comes after
$party = $paper($id)['party'];
$db->exec('UPDATE `v4_residents` SET `trade` = (SELECT `trade` FROM (SELECT `trade` FROM `v4_residents` WHERE `userid` = ?) AS `q`) WHERE `userid` = ?', [$id, $rival]);
$had = $vault();
$second = $stand($rival, $wed + 60);
$a = god_get($second);
check($paper($rival) === null && $a['st']['state'] === 'wait' && $a['next'] === $count + 60 && $vault() === $had && $beats($second) === ['wait_place'], 'one name to a party: the second waits for Monday, and nothing is paid', [$a, $beats($second)]);
$undone(function () use ($db, $ids, $wed, $id, $paper, $temper): void {
    $loud = array_values(array_filter(array_slice($ids, 50, 110), fn (int $n): bool => resident_drive($n) >= MCC_HALL_R_ALONE && $n !== $id))[0];
    $r = $db->row('SELECT * FROM `v4_residents` WHERE `userid` = ?', [$loud]);
    $r['temper'] = 'proud';
    $own = resident_party((string)$r['trade'], 'proud');
    check(raise_party($loud, $r, ['parties' => []]) === $own && raise_party($loud, $r, ['parties' => [$own]]) === '' && raise_party($loud, $r, ['parties' => [$own, '']]) === null && raise_party($loud, ['temper' => 'cold'] + $r, ['parties' => [resident_party((string)$r['trade'], 'cold')]]) === null, 'on their own only as the game has it: proud or hot, driven, and one to a city');
});
$sunday = $count - 40000;
$third = $undone(function () use ($stand, $ids, $sunday, $beats, $paper): array {
    $act = $stand($ids[190], $sunday);
    return [$beats($act), $paper($ids[190]), god_get($act)['st']['state']];
});
check($third === [['wait_shut'], null, 'wait'], 'on a Sunday they wait for Monday', $third);

// the week, an hour at a time, with the residents' own campaign and polls
$bad = [];
for ($t = $wed + 3600; $t < $count; $t += 3600) {
    $turn($t);
    (int)date('G', $t) % 3 === 0 && hall_canvass($t);
    (int)date('G', $t) === 12 && hall_poll_city(1, $t);
}
hall_poll_city(1, $count - 60);
$told_race = array_intersect($beats($act), ['race', 'lead']);
check(count($told_race) >= 3 && god_get($act)['ended'] === 0 && $paper($id) !== null, 'through the week it is told how the race stands, once a day or so', $beats($act));
$race = hall_race(1, 0, $count - 1);
$turn($count + 200);
check(god_get($act)['ended'] === 0 && !array_intersect(['won', 'beaten'], $beats($act)), 'before anybody has counted, nothing is claimed');
hall_settle($count + 300);
$turn($count + 1200);
$term = $db->row('SELECT * FROM `v4_hall_terms` WHERE `city` = 1 AND `week` = ?', [$week]);
$won = (int)$term['userid'] === $id;
$score = $race['posters']["u{$id}"]['score'];
check(in_array($won ? 'won' : 'beaten', $beats($act), true) && str_contains($line($act, $won ? 'won' : 'beaten'), "{$score} of {$race['total']}") && ($race['won']['key'] ?? '') === ($won ? "u{$id}" : ($race['won']['key'] ?? '')), 'after the count: won or lost, with what they had at it', [$line($act, $won ? 'won' : 'beaten'), $score, $race['total'], $term]);
$c = $db->row('SELECT * FROM `v4_hall_candidates` WHERE `week` = ? AND `userid` = ?', [hall_next_week($count + 1200), $rival]);
check($c !== null && (int)$c['city'] === 1 && $c['party'] === $party && in_array('stand', $beats($second), true) && $had - $vault() === MCC_HALL_DEPOSIT && god_get($second)['ends'] === raise_monday($count + 1200) + 2 * MCC_RAISE_OFFICE, 'and the one who waited is on the next ballot on the Monday, first in line, with the vault\'s money', [$c, $beats($second), $had - $vault()]);
$days($act, $count + 1800, 4);
check(god_get($act)['how'] === 'over' && in_array($won ? 'office' : 'after', $beats($act), true), 'a day later a last word, and the story is over', $beats($act));

// the other ways the wait can end, and the other way the count can go: each set up and undone
$wait = function (int $id, callable $and) use ($undone, $stand, $sunday, $bare, $db, $one, $count, $week, $beats, $paper, $vault): array {
    return $undone(function () use ($stand, $id, $and, $sunday, $bare, $count, $beats, $db, $paper, $vault): array {
        $db->exec('DELETE FROM `v4_hall_candidates` WHERE `settled` = 0');
        $act = $stand($id, $sunday);
        $had = $vault();
        $and($id, hall_next_week($count + 60));
        $a = $bare($act, $count + 1200);
        $a = $bare($act, max($a['next'], $count + 3000));
        return [array_slice($beats($act), 1), $had - $vault(), $paper($id) !== null, isset($a['st']['done'])];
    });
};
$who = $ids[142];
$got = [];
$got['fine'] = $wait($who, fn () => null);
$got['player'] = $wait($who, fn (int $id, string $w) => $db->run("INSERT INTO `v4_hall_candidates` (`week`, `userid`, `city`, `pledge`, `policy`, `deposit`, `at`) VALUES (?, 3, 1, 'xxxxx', 'blind', 25000, 1)", [$w]));
$got['don'] = $wait($who, fn (int $id, string $w) => $db->run("REPLACE INTO `v4_hall_terms` (`city`, `week`, `userid`) VALUES (1, ?, 4)", [turf_week($count + 60)]));
$got['party'] = $wait($who, fn (int $id, string $w) => $db->run("INSERT INTO `v4_hall_candidates` (`week`, `userid`, `city`, `pledge`, `policy`, `deposit`, `at`, `party`) SELECT ?, ?, 1, 'xxxxx', 'blind', 25000, 1, ? FROM DUAL", [$w, $ids[143], resident_party((string)$db->value('SELECT `trade` FROM `v4_residents` WHERE `userid` = ?', [$id]), 'cold')]));
$got['bed'] = $wait($who, fn (int $id) => $db->exec('UPDATE `users` SET `hospital` = 100 WHERE `userid` = ?', [$id]));
$got['uncounted'] = $wait($who, fn () => $db->exec("UPDATE `settings` SET `conf_value` = 'x' WHERE `conf_name` = 'engine_hall_week'"));
$got['broke'] = $wait($who, function () use ($db): void {
    $db->exec('UPDATE `v4_harrow` SET `vault` = 100');
    harrow(true);
});
harrow(true);
check($got === ['fine' => [['stand'], 25000, true, false], 'player' => [['blocked'], 0, false, true], 'don' => [['blocked'], 0, false, true], 'party' => [['passed'], 0, false, true], 'bed' => [['wait_away'], 0, false, false], 'uncounted' => [[], 0, false, false], 'broke' => [['wait_away'], 0 + ($got['broke'][1] ?? 0), false, false]],
    'on the Monday: a poster; nothing when a player is in it or the party was quicker; another try from a bed, before the count is in, or when the vault is empty', $got);
$late = $undone(function () use ($db, $stand, $who, $sunday, $bare, $count, $beats): array {
    $db->exec('DELETE FROM `v4_hall_candidates` WHERE `settled` = 0');
    $act = $stand($who, $sunday);
    $db->exec('UPDATE `users` SET `jail` = 100 WHERE `userid` = ?', [$who]);
    $bare($act, $count + 600);
    $a = $bare($act, $count + MCC_RAISE_MISS + 60);
    return [array_slice($beats($act), 1), isset($a['st']['done'])];
});
check($late === [['wait_away', 'late'], true], 'and by Thursday it is too late', $late);
foreach (['won' => $who, 'beaten' => $ids[143]] as $kind => $seat) {
    $out = $undone(function () use ($db, $stand, $who, $seat, $wed, $count, $week, $bare, $beats, $line, $kind): array {
        $db->exec('DELETE FROM `v4_hall_candidates`');
        $act = $stand($who, $wed);
        $db->run('REPLACE INTO `v4_hall_terms` (`city`, `week`, `userid`, `policy`, `promise`, `score`, `outof`, `polled`, `polls`) VALUES (1, ?, ?, ?, ?, 7, 11, 5, 9)', [$week, $seat, 'port', 'blind']);
        $bare($act, $count + 900);
        $bare($act, $count + 900 + MCC_RAISE_OFFICE);
        return [array_slice($beats($act), 1), $line($act, $kind), $line($act, $kind === 'won' ? 'office' : 'after')];
    });
    check($out[0] === ($kind === 'won' ? ['won', 'office'] : ['beaten', 'after']) && ($kind !== 'won' || (str_contains($out[1], '7 of 11') && str_contains($out[2], 'not what the poster said'))), "the count goes the one way and the other: {$kind}", $out);
}
$db->exec('UPDATE `v4_hall_terms` SET `closed` = 0 WHERE `userid` = 4');      // the week has ended for the Don of city 3 as it would have anyway
$same('ballots');

echo "# what it costs, and who is left alone\n";
$db->exec('UPDATE `v4_god_acts` SET `ended` = ?, `slot` = NULL, `how` = ? WHERE `ended` = 0', [$start, 'stop']);
$rested();
$most = ['gang' => [0, 0.0], 'firm' => [0, 0.0], 'ballot' => [0, 0.0]];
$acts = ['gang' => god_do('gang', $ids[12], 1, 0, 'chair')['id'] ?? 0, 'firm' => god_do('firm', $ids[150], 1, 0, 'cart')['id'] ?? 0, 'ballot' => $db->transaction(fn (): int => $stand($ids[230], $wed + 7 * 86400))];
foreach ($acts as $power => $act) {
    $at = $power === 'ballot' ? $wed + 7 * 86400 : $start;
    for ($i = 1; $i <= 24; $i++) {
        $a = god_get($act);
        $db->seen = [];
        $from = hrtime(true);
        $db->transaction(function () use (&$a, $power, $at, $i): void {
            god_powers()[$power]['step']($a, $at + $i * 3 * 3600);
        });
        $ms = (hrtime(true) - $from) / 1e6;
        $n = count($db->seen);
        $db->seen = null;
        $db->exec('UPDATE `v4_god_acts` SET `st` = ?, `ends` = ? WHERE `id` = ?', [firm_pack($a['st']), $a['ends'], $act]);
        $most[$power] = [max($most[$power][0], $n), max($most[$power][1], round($ms, 1))];
    }
}
echo '      ' . json_encode($most) . "\n";
check(min($acts) > 0 && $most['gang'][0] <= (in_array('walk', $beats($acts['gang']), true) ? 32 : 24) && $most['firm'][0] <= 6 && $most['ballot'][0] <= 12, 'a look is a handful of queries, and more only on the one day something is done', $most);
$db->exec("UPDATE `v4_residents` SET `state` = 0 WHERE `userid` IN (?, ?)", [$ids[12], $ids[150]]);
foreach (['gang', 'firm'] as $power) {
    $db->exec('UPDATE `v4_god_acts` SET `next` = 0 WHERE `id` = ?', [$acts[$power]]);
}
$turn($start + 80 * 3600);
check(god_get($acts['gang'])['how'] === 'gone' && god_get($acts['firm'])['how'] === 'gone', 'a story whose one has left the city is over');
$db->exec("UPDATE `v4_residents` SET `state` = 1 WHERE `userid` IN (?, ?)", [$ids[12], $ids[150]]);
$db->exec("UPDATE `settings` SET `conf_value` = '1' WHERE `conf_name` = 'resident_paused'");
check($why('gang', $ids[125], 'new') !== null && $why('firm', $ids[125], 'stand') !== null && $why('ballot', $ids[125]) !== null, 'nothing is done while the residents are paused');
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
$long = $db->all('SELECT `line` FROM `v4_god_beats` WHERE LENGTH(`line`) >= 254 OR `line` LIKE \'%{%\' OR `line` LIKE \'%  %\'');
check(!$long, 'no line is cut short or has a hole in it', $long);
$same('at the end');
$bad = $told($start);
check($bad === [], 'nothing the public can read gives it away', $bad);
$log = trim((string)file_get_contents($errors));
check($log === '', 'nothing in the error log', substr($log, 0, 600));
@unlink($errors);
echo "\n" . ($failed ? "{$failed} failed" : 'all good') . "\n";
exit($failed ? 1 : 0);
