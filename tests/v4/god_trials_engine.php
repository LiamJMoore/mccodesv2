<?php
/**
 * LMCodes: The Hand being unkind, by the engine alone (engine/mods/GodTrials.php): bad luck, an empty tin, an illness and an arrest. Each does what it says to whom it may, refuses the rest, balances to the
 * dollar and runs to its end, and no player is touched by any of it.
 *
 *     tools/dev/setup.php ... && php tests/v4/god_trials_engine.php
 *
 * It needs a fresh game: god_boot.php makes the city it works in.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
require __DIR__ . '/god_boot.php';

$start = time();
$x = fn (int $id, string $arg = ''): array => god_args($id, 0, $arg);
$user = fn (int $id): array => $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$id]);
$res = fn (int $id): array => $db->row('SELECT * FROM `v4_residents` WHERE `userid` = ?', [$id]);
$beats = fn (int $act): array => $db->all('SELECT * FROM `v4_god_beats` WHERE `act` = ? ORDER BY `id`', [$act]);
$kinds = fn (int $act): array => array_column($beats($act), 'kind');
$tin = function (int $id, int $sum, int $next = MCC_HANDS_NEVER) use ($db): void {
    $db->exec('DELETE FROM `v4_resident_means` WHERE `userid` = ?', [$id]);
    $db->insert('v4_resident_means', ['userid' => $id, 'saved' => $sum, 'worth' => $sum, 'at' => time() + 600, 'next' => $next, 'opened' => 0, 'failed' => 0]);       // a little ahead, so that not a dollar of it is lived on while this runs
};
$all = fn (): int => $one('SELECT COALESCE(SUM(`saved`), 0) FROM `v4_resident_means`') + $one('SELECT `vault` FROM `v4_harrow` WHERE `id` = 1') + $one('SELECT SUM(`u`.`money`) FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid`');
/** The same sum, but for the dollar or so a tin loses to its owner's own living whenever it is opened a second later (resident_means(), resident_purses()). */
$even = fn (int $a, int $b): bool => $a <= $b && $b - $a <= 12;
$up = fn (int $id): int => $db->exec("UPDATE `users` SET `hospital` = 0, `jail` = 0 WHERE `userid` = ? AND `user_level` = 0", [$id]);
$wed = function (int $a, int $b, int $warmth = 2) use ($db): void {
    foreach ([[$a, $b], [$b, $a]] as [$p, $q]) {
        life_of($p);
        $db->exec('UPDATE `v4_lives` SET `spouse` = ?, `sweet` = 0, `warmth` = ?, `wed` = ? WHERE `userid` = ?', [$q, $warmth, time(), $p]);
    }
};
$love = function (int $a, int $b, int $warmth) use ($db): void {
    foreach ([[$a, $b], [$b, $a]] as [$p, $q]) {
        life_of($p);
        $db->exec('UPDATE `v4_lives` SET `spouse` = 0, `sweet` = ?, `warmth` = ? WHERE `userid` = ?', [$q, $warmth, $p]);
    }
};
$set = fn (int $act, array $st): int => $db->exec('UPDATE `v4_god_acts` SET `st` = ?, `next` = 0 WHERE `id` = ?', [firm_pack($st + god_get($act)['st']), $act]);
/** Days of a story, an hour at a time; the beds and cells of it run down with the hours, which the game's own clock would do. */
$live = function (int $act, int $from, ?callable $each = null) use ($db, $turn): int {
    $who = god_get($act)['who'];
    for ($t = $from; $t < $from + 15 * 86400 && god_get($act)['ended'] === 0; $t += 3600) {
        $turn($t);
        $each !== null && $each($t);
        $db->exec('UPDATE `users` SET `hospital` = GREATEST(0, CAST(`hospital` AS SIGNED) - 60), `jail` = GREATEST(0, CAST(`jail` AS SIGNED) - 60) WHERE `userid` = ?', [$who]);
    }
    return $t;
};
/** One step of one story, alone, with the queries it asked and how long it took. */
$step = function (int $act, int $now) use ($db): array {
    $db->exec('UPDATE `v4_god_acts` SET `next` = IF(`id` = ?, 0, 4000000000) WHERE `ended` = 0', [$act]);
    $db->seen = [];
    $t = hrtime(true);
    $m = ['god' => date('z', $now)];
    god_step($m, $now, 1000.0);
    $ms = (hrtime(true) - $t) / 1e6;
    $n = count($db->seen);
    $db->seen = null;
    return [$n, $ms];
};
$cost = [];

echo "\n# the words\n";
$words = god_words('trials');
$bad = [];
foreach ($words as $k => $lines) {
    count($lines) >= 4 && count(array_unique($lines)) === count($lines) || $bad[] = "{$k}: too few, or twice";
    foreach ($lines as $l) {
        $most = str_starts_with($k, 'news_') || str_starts_with($k, 'life_') ? 150 : (str_starts_with($k, 'bed_') || str_starts_with($k, 'charge_') ? 90 : 215);
        strlen($l) <= $most && preg_match('/[^\x20-\x7e]/', $l) === 0 || $bad[] = "{$k}: {$l}";
        if (str_starts_with($k, 'bed_') && preg_match('/[<>&"\']/', $l)) {
            $bad[] = "{$k} is printed as it is: {$l}";
        }
        if (preg_match('/^(news|life|bed|charge)_/', $k) && preg_match('/\b(staff|admin\w*|the hand|god|chosen|player|vault|harrow)\b|\.$/i', $l)) {
            $bad[] = "{$k}, in public: {$l}";
        }
    }
}
check($bad === [], 'every line is short, plain, there are four or more of each, and none that is read in public says too much', $bad);
check(array_diff(array_map(fn (string $t): string => "charge_{$t}", array_keys(resident_words()['trades'])), array_keys($words)) === [], 'every trade has charges of its own');
$src = file_get_contents('engine/mods/GodTrials.php');
preg_match_all("/god_line\\('trials', '([a-z_0-9]+)'|god_trial_beat\\(\\\$a, '[a-z]+', '([a-z_0-9]+)'/", $src, $m);
check(array_diff(array_filter([...$m[1], ...$m[2]], fn (string $k): bool => $k !== '' && !str_ends_with($k, '_')), array_keys($words)) === [], 'and every line that is asked for is there');
check(!preg_match('/UPDATE `users` SET [^;]*`jail` = (?:\?|GREATEST)/', $src), 'no cell is written here: that is resident_jailed()');

echo "\n# who may not\n";
foreach (['curse' => '', 'poor' => 'half', 'ill' => 'fever', 'arrest' => '60'] as $key => $arg) {
    check(god_powers()[$key]['harm'] === true && god_powers()[$key]['group'] === 'trial' && !god_do($key, 2, 1, 0, $arg)['ok'] && !god_do($key, $ids[48], 1, 0, $arg)['ok'], "{$key}: not a player, and not somebody on a player's payroll");
    $db->exec("UPDATE `settings` SET `conf_value` = '1' WHERE `conf_name` = 'resident_paused'");
    $why = (string)god_bar($key, $x($ids[120], $arg));
    $db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
    check(str_contains($why, 'paused'), "{$key}: not while the residents are paused", $why);
    $arg === '' || check(!god_do($key, $ids[120], 1, 0, 'nonsense')['ok'], "{$key}: only what is offered");
}
$tin($ids[121], 1500);
check(str_contains((string)god_bar('poor', $x($ids[121], 'half')), 'next to nothing') && god_bar('poor', $x($ids[122], 'half')) !== null, 'nobody who has nothing is made poor');
check(str_contains((string)god_bar('arrest', $x($ids[24], '60')), 'gang') && str_contains((string)god_bar('ill', $x($ids[24], 'touch')), 'gang') && god_bar('ill', $x($ids[24], 'cough')) === null, 'a president with a player in the gang is not locked up, nor put to bed for days; a cough is a cough');
check(god_bar('arrest', $x($ids[25], '60')) === null, 'somebody else of that gang may be');
$pact = $db->insert('v4_pacts', ['a' => $B, 'b' => $ours, 'a_name' => 'x', 'b_name' => 'y', 'by_a' => 1, 'terms' => '[]', 'length' => 7, 'state' => 'on', 'offered' => time()]);
check(god_bar('arrest', $x($ids[8], '60')) !== null, 'nor is one whose gang has a treaty with a gang of players');
$db->exec('DELETE FROM `v4_pacts` WHERE `id` = ?', [$pact]);
check(god_bar('arrest', $x($ids[8], '60')) === null, 'without the treaty that one may go');
$db->exec("UPDATE `users` SET `jail` = 9, `jail_reason` = 'x' WHERE `userid` = ?", [$ids[123]]);
check(god_bar('arrest', $x($ids[123], '60')) !== null && god_bar('ill', $x($ids[123], 'cough')) !== null, 'nobody goes into a cell or a bed from a cell');
$up($ids[123]);
$db->insert('v4_king_patrons', ['userid' => 1, 'climber' => $ids[124], 'since' => time()]);
check(!god_do('curse', $ids[124], 1)['ok'], 'nor somebody a player stands behind');
$before = $players();
check(count(god_plan('arrest', $x($ids[25], '480'))['lines']) === 3 && count(god_plan('ill', $x($ids[25], 'touch'))['lines']) === 3 && count(god_plan('curse', $x($ids[25]))['lines']) === 3, 'each says beforehand what it comes to');

echo "\n# bad luck\n";
$c = $ids[2];                                             // of the Alder Boys, with a husband or wife, money and a name
$tin($c, 400000);
sway_give($c, 100);
$wed($c, $ids[130]);
$temper($c, 'cold');
$db->exec('UPDATE `v4_residents` SET `got` = 30, `goal` = 100 WHERE `userid` = ?', [$c]);
$sum = $all();
$did = god_do('curse', $c, 1);
check($did['ok'] && !god_do('curse', $c, 1)['ok'], 'it is on, and not twice', $did);
$was = $user($c);
$t = $live($did['id'], $start);
$a = god_get($did['id']);
$b = array_filter($beats($did['id']), fn (array $b): bool => in_array($b['kind'], ['bed', 'purse', 'clout', 'cool', 'row', 'dream'], true));
$perday = array_count_values(array_map(fn (array $b): string => date('Y-m-d', (int)$b['at']), $b));
check($a['ended'] > 0 && $a['how'] === 'over' && $t - $start <= 8 * 86400, 'it ends by itself', $a);
check(count($b) >= 4 && max($perday) === 1 && count($b) === $a['st']['n'], 'something every day or nearly, and never two the same day', $perday);
check(count(array_unique(array_column($b, 'kind'))) >= 4, 'and not the same thing over and over', array_column($b, 'kind'));
check(in_array('kind', $kinds($did['id']), true) && in_array($a['st']['came'], ['hard', 'alone'], true) && in_array('turn', $kinds($did['id']), true), 'somebody was kind, and it made something of them', $kinds($did['id']));
check($even($all(), $sum) && $even(god_saved($c), 400000 - ($a['st']['cost'] ?? 0)), 'to the dollar: what went from the tin is in the vault', [$all() - $sum, $a['st']]);
$l = $db->row('SELECT * FROM `v4_lives` WHERE `userid` = ?', [$c]);
check((int)$l['spouse'] === $ids[130] && (int)$l['warmth'] >= 0 && (int)$user($c)['gang'] === $A, 'still married, still in the gang', $l);
check((float)$user($c)['exp'] >= (float)$was['exp'] && ($a['st']['came'] !== 'hard' || (float)$user($c)['exp'] > (float)$was['exp']), 'whoever came out harder has learned something');

// each mishap alone, and each turn, whatever luck would have had
$n = $ids[131];
$tin($n, 100000);
sway_give($n, 60);
$love($n, $ids[132], 3);
$did = god_do('curse', $n, 1);
$a = god_get($did['id']);
$db->exec('UPDATE `v4_residents` SET `got` = 10, `rival` = 0 WHERE `userid` = ?', [$n]);
foreach (['bed', 'purse', 'clout', 'cool', 'row', 'dream'] as $way) {
    $ok = false;
    for ($i = 0; $i < 20 && $ok !== true; $i++) {                         // a quarrel is with whoever comes by, and that may be somebody who must be left alone
        $ok = $undone(function () use ($way, &$a, $n, $db, $one, $x, $user, $res): bool {
        $me = god_one($n, true);
        $home = god_trial_home($me['u']);
        $r = god_trial_curse_does($a, $way, $me, $home, ['saved' => god_saved($n), 'clout' => sway_of($n)], time());
        return $r && match ($way) {
            'bed' => (int)$user($n)['hospital'] >= 20 && (int)$user($n)['hospital'] <= 90 && $user($n)['hospreason'] !== '',
            'purse' => god_saved($n) < 100000 && god_saved($n) >= 92000,
            'clout' => sway_of($n) <= 57 && sway_of($n) >= 52,
            'cool' => $one('SELECT SUM(`warmth`) FROM `v4_lives` WHERE `sweet` = ? OR `userid` = ?', [$n, $n]) === 4,
            'row' => ($v = (int)$res($n)['rival']) > 0 && (int)$user($v)['user_level'] === 0 && (int)$res($v)['rival'] === $n,
            'dream' => (int)$res($n)['got'] < 10,
        };
        });
    }
    check($ok === true, "mishap: {$way}");
}
$ends = [];
foreach (['hard', 'alone'] as $want) {
    for ($i = 0; $i < 200 && !isset($ends[$want]); $i++) {
        $undone(function () use (&$ends, $a, $n, $db, $one): void {
            $db->exec('UPDATE `v4_lives` SET `warmth` = 1 WHERE `userid` = ?', [$n]);
            $me = god_one($n);
            $b = $a;
            $b['st']['n'] = 5;
            god_trial_curse_turn($b, $me, god_trial_home($me['u']), time());
            $ends[$b['st']['came']] ??= [$one('SELECT `sweet` FROM `v4_lives` WHERE `userid` = ?', [$n]), sway_of($n), $one('SELECT COUNT(*) FROM `v4_life_lines` WHERE `userid` = ?', [$n])];
        });
    }
}
check($ends['hard'][0] === $ids[132] && $ends['hard'][1] === 60 && $ends['alone'][0] === 0 && $ends['alone'][1] === 57 && $ends['hard'][2] > 0, 'it makes them harder, or lonelier, and somebody who was hardly a sweetheart yet stops calling', $ends);
$cost['curse'] = $step($did['id'], $start + 86400);
// a player begins to count on them in the middle of it
$up($n);
$db->exec('UPDATE `v4_firm_staff` SET `userid` = ? WHERE `userid` = ?', [$n, $ids[48]]);
$was = [$user($n), god_saved($n), sway_of($n)];
for ($i = 2; $i < 6; $i++) {
    $step($did['id'], $start + $i * 86400);
}
check([$user($n), god_saved($n)] === [$was[0], $was[1]] && sway_of($n) >= $was[2] && count(array_keys($kinds($did['id']), 'spared')) === 1, 'when a player begins to count on them it leaves them be, and says so once', [$kinds($did['id']), array_diff_assoc($user($n), $was[0]), god_saved($n), sway_of($n), $was[1], $was[2]]);
$db->exec('UPDATE `v4_firm_staff` SET `userid` = ? WHERE `userid` = ?', [$ids[48], $n]);
$db->exec("UPDATE `users` SET `hospital` = 80, `hospreason` = 'Fell' WHERE `userid` = ?", [$n]);
$set($did['id'], ['why' => 'Fell']);
check(god_stop($did['id']) === null && (int)$user($n)['hospital'] === 30, 'let go of, and they are up within the half hour');
$same('after bad luck');

echo "\n# an empty tin\n";
$p = $ids[3];
$kin = $ids[133];
$tin($p, 1000000);
$tin($kin, 2000000, time() + 86400 * 3);
$wed($p, $kin, 1);
$temper($p, 'kind');
$temper($kin, 'kind');
sway_give($p, 80);
$money = (int)$user($p)['money'];
$sum = $all();
$vault = $one('SELECT `vault` FROM `v4_harrow`');
$did = god_do('poor', $p, 1, 0, 'most');
check($did['ok'] && god_saved($p) === 100000 && $one('SELECT `vault` FROM `v4_harrow`') === $vault + 900000 && (int)$user($p)['money'] === $money && $all() === $sum, 'nine parts in ten of it are in the vault, and their pocket is as it was', [$did, god_saved($p)]);
check($one('SELECT `next` FROM `v4_resident_means` WHERE `userid` = ?', [$p]) === MCC_HANDS_NEVER, 'whoever lives on a wage goes on doing so');
check(!god_do('poor', $p, 1, 0, 'half')['ok'], 'not twice');
$live($did['id'], $start);
$a = god_get($did['id']);
check($a['how'] === 'over' && in_array('felt', $kinds($did['id']), true) && in_array('borrow', $kinds($did['id']), true) && in_array('work', $kinds($did['id']), true) && in_array($a['st']['came'], ['again', 'sunk'], true), 'they took it their own way, borrowed at home, worked, and it came to something', $kinds($did['id']));
check($a['st']['lent'][0] === $kin && $a['st']['lent'][1] === 180000 && $even($all(), $sum), 'the loan was a real one, and to the dollar', [$a['st'], $all() - $sum]);
check($one('SELECT `next` FROM `v4_resident_means` WHERE `userid` = ?', [$p]) === MCC_HANDS_NEVER && $one('SELECT `next` FROM `v4_resident_means` WHERE `userid` = ?', [$kin]) > time() + 86400, 'and neither has other plans than before');
check($one("SELECT COUNT(*) FROM `v4_life_lines` WHERE `userid` = ? AND `other` = ? AND `kind` = 'luck'", [$kin, $p]) === 1, 'and the family has it written down', $db->all('SELECT * FROM `v4_life_lines` WHERE `userid` IN (?, ?)', [$kin, $p]));

$q = $ids[134];
$tin($q, 10000);
$did = god_do('poor', $q, 1, 0, 'half');
check($did['ok'] && god_saved($q) === 5000, 'half is half');
$a = god_get($did['id']);
$tin($ids[135], 3000000);
$db->exec('UPDATE `users` SET `level` = 46 WHERE `userid` IN (?, ?)', [$q, $ids[135]]);
$db->exec('UPDATE `users` SET `location` = 5 WHERE `userid` IN (?, ?)', [$q, $ids[135]]);                // the only two there
sway_give($q, 40);
$has = sway_of($ids[135]);
$sum = $all();
$ok = $db->transaction(fn (): bool => god_trial_poor_sell($a, god_one($q, true), time()));
check($ok && sway_of($q) === 30 && sway_of($ids[135]) === $has + 10 && god_saved($q) >= 7490 && god_saved($q) <= 7500 && $even($all(), $sum), 'a name is sold: clout one way, savings the other, and no more of either than before', [$ok, sway_of($q), god_saved($q)]);
// house, a cold cousin
$house = $db->insert('v4_great', ['name' => 'Test', 'crest' => '', 'motto' => 0, 'founder' => $q, 'head' => $q, 'city' => 1, 'made' => time(), 'due' => time() + 9e6]);
life_of($q);
life_of($ids[136]);
$db->exec('UPDATE `v4_lives` SET `house` = ? WHERE `userid` IN (?, ?)', [$house, $q, $ids[136]]);
$tin($ids[136], 5000000);
$db->exec('UPDATE `v4_residents` SET `rival` = 0 WHERE `userid` IN (?, ?)', [$q, $ids[136]]);
$temper($ids[136], 'cold');
$temper($q, 'hot');
$a['st']['took'] = 100000;
$got = [];
for ($i = 0; $i < 200 && count($got) < 2; $i++) {
    $undone(function () use (&$got, $a, $q, $res): void {
        $b = $a;
        $b['st']['lent'] = null;
        god_trial_poor_borrow($b, god_one($q, true), time());
        $got[$b['st']['lent'] === null ? 'no' : 'yes'] ??= (int)$res($q)['rival'];
    });
}
check(($got['yes'] ?? -1) === 0 && ($got['no'] ?? 0) === $ids[136], 'somebody cold may say no, and somebody hot does not forget it', $got);
$got = [];
for ($i = 0; $i < 400 && count($got) < 2; $i++) {
    $undone(function () use (&$got, $a, $q, $ids, $res, $all): void {
        $b = $a;
        $b['st']['lent'] = [$ids[136], 3000];
        $sum = $all();
        god_trial_poor_turn($b, god_one($q, true), time());
        $got[$b['st']['came']] ??= [$all() - $sum, $b['st']['repaid'] ?? 0, (int)$res($ids[136])['rival']];
    });
}
check($even($got['again'][0], 0) && $even($got['again'][1], 2500) && $got['sunk'] === [0, 0, $q], 'who begins again pays it back; who does not is not forgiven', $got);
$db->exec('UPDATE `v4_lives` SET `house` = 0 WHERE `house` = ?', [$house]);
$db->exec('DELETE FROM `v4_great` WHERE `id` = ?', [$house]);
$tin($ids[139], 900000);
$wed($q, $ids[139]);
$temper($q, 'kind');
$set($did['id'], ['felt' => 1, 'home' => 1, 'took' => 100000, 'ways' => ['borrow']]);
$cost['poor'] = $step($did['id'], $start + 86400);
check(in_array('borrow', $kinds($did['id']), true), 'and the step finds its way to the door');
$same('after an empty tin');

echo "\n# ill\n";
$s = $ids[4];
$wed($s, $ids[137], 1);
$db->exec('UPDATE `users` SET `location` = 1, `hospital` = 0, `jail` = 0 WHERE `userid` IN (?, ?)', [$s, $ids[137]]);
$foe = $ids[138];
$db->exec('UPDATE `v4_residents` SET `rival` = IF(`userid` = ?, ?, ?), `ambition` = \'job\' WHERE `userid` IN (?, ?)', [$s, $foe, $s, $s, $foe]);
$temper($foe, 'kind');
$did = god_do('ill', $s, 1, 0, 'touch');
$u = $user($s);
check($did['ok'] && (int)$u['hospital'] >= 480 && (int)$u['hospital'] <= 720 && $u['hospreason'] !== '' && e($u['hospreason']) === $u['hospreason'], 'into bed, with a card on it that is safe to print', $u['hospreason']);
check(!god_do('arrest', $s, 1, 0, '60')['ok'], 'nobody is arrested in bed');
$in = 0;
$live($did['id'], $start, function () use (&$in, $user, $s): void {
    $in += (int)$user($s)['hospital'] > 0 ? 1 : 0;
});
$a = god_get($did['id']);
$k = $kinds($did['id']);
check($a['how'] === 'over' && $a['st']['beds'] >= 5 && $in > 60 && $a['ended'] - $start <= 6 * 86400 + 7200, 'five days of it, back and forth, and then it is over', [$a['st'], $in]);
check(count(array_keys($k, 'visit')) === 2 && in_array('peace', $k, true) && in_array('worst', $k, true) && in_array('well', $k, true), 'husband or wife came, and the gang; a quarrel ended; and there was a bad night', $k);
check((int)$res($s)['rival'] !== $foe && (int)$res($foe)['rival'] !== $s && $one("SELECT COUNT(*) FROM `v4_life_lines` WHERE `userid` = ? AND `other` = ? AND `text` LIKE 'made it up with %'", [$s, $foe]) === 1 && $one('SELECT `warmth` FROM `v4_lives` WHERE `userid` = ?', [$s]) >= 2,
    'and that is so in the books too', [$res($s)['rival'], $res($foe)['rival'], $foe]);
check((int)$user($s)['hospital'] <= 30 && $res($s)['ambition'] === 'world', 'up again, and with other things to want');

$s = $ids[140];
$did = god_do('ill', $s, 1, 0, 'cough');
$t0 = $start + 7200;
$up($s);                                                  // medicine
$step($did['id'], $t0 - 5400);
check(in_array('up', $kinds($did['id']), true) && (int)$user($s)['hospital'] === 0, 'up early, and it is noticed', $kinds($did['id']));
$db->exec("UPDATE `users` SET `jail` = 50, `jail_reason` = 'x' WHERE `userid` = ?", [$s]);
$step($did['id'], $start + 86400);
check((int)$user($s)['hospital'] === 0, 'not put to bed out of a cell');
$up($s);
$db->exec('UPDATE `v4_firm_staff` SET `userid` = ? WHERE `userid` = ?', [$s, $ids[48]]);
$step($did['id'], $start + 86400);
check((int)$user($s)['hospital'] === 0 && in_array('spared', $kinds($did['id']), true), 'nor while a player is counting on them');
$db->exec('UPDATE `v4_firm_staff` SET `userid` = ? WHERE `userid` = ?', [$ids[48], $s]);
$cost['ill'] = $step($did['id'], $start + 86400);
check((int)$user($s)['hospital'] >= 60, 'and then back to bed');
check(god_stop($did['id']) === null && (int)$user($s)['hospital'] === 30, 'let go of, and up within the half hour');
$db->exec("UPDATE `users` SET `hospital` = 100, `hospreason` = 'Shot' WHERE `userid` = ?", [$s]);
god_trial_up($s, 'A cough');
check((int)$user($s)['hospital'] === 100, 'another bed is not ours to empty');
$up($s);
// a president with nobody picked
$boss = $ids[16];
life_of($boss);
$db->exec('UPDATE `users` SET `level` = 60 WHERE `userid` = ?', [$boss]);
foreach (array_slice($ids, 17, 7) as $i) {
    life_of($i);
}
$did = god_do('ill', $boss, 1, 0, 'touch');
$cost['ill, with a will'] = $step($did['id'], $start + (int)(2.5 * 86400));
check($one('SELECT `heir` FROM `v4_lives` WHERE `userid` = ?', [$boss]) > 0 && in_array('heir', $kinds($did['id']), true), 'a bad night makes a president think of who comes after them', $kinds($did['id']));
// one who leaves in the middle
resident_depart($s = $ids[141]);
$db->exec('UPDATE `v4_residents` SET `state` = 1 WHERE `userid` = ?', [$s]);
$db->exec('UPDATE `users` SET `location` = 1, `hospital` = 0, `jail` = 0 WHERE `userid` = ?', [$s]);
$did = god_do('ill', $s, 1, 0, 'fever');
$db->exec('UPDATE `v4_residents` SET `state` = 0 WHERE `userid` = ?', [$s]);
$step($did['id'], $start + 3600);
check(god_get($did['id'])['how'] === 'gone' && (int)$user($s)['hospital'] <= 30, 'somebody who goes away is let go of, and does not lie in a bed they left');
$same('after an illness');

echo "\n# a cell\n";
$c = $ids[5];
$temper($c, 'proud');
$wed($c, $ids[142]);
$db->exec('UPDATE `users` SET `location` = 1 WHERE `userid` = ?', [$ids[142]]);
$db->exec("UPDATE `v4_residents` SET `trade` = 'cab', `ambition` = 'lots' WHERE `userid` = ?", [$c]);
$did = god_do('arrest', $c, 1, 0, '180');
$u = $user($c);
check($did['ok'] && (int)$u['jail'] === 180 && in_array($u['jail_reason'], $words['charge_cab'], true), 'three hours, for something a cab driver might do', $u['jail_reason']);
check($one("SELECT COUNT(*) FROM `v4_resident_news` WHERE `kind` = 'jail' AND `a` = ? AND `text` = ? AND `big` = 2", [$c, "is in a cell for 180 minutes. The charge: {$u['jail_reason']}"]) === 1, 'and the news of it is worded like any other arrest');
$live($did['id'], $start);
$a = god_get($did['id']);
$k = $kinds($did['id']);
check($a['how'] === 'over' && in_array('visit', $k, true) && in_array('out', $k, true) && in_array('turn', $k, true) && in_array('after', $k, true), 'visited, out, and something came of it', $k);
$charges = [];
for ($i = 0; $i < 4; $i++) {
    $db->exec("UPDATE `v4_god_acts` SET `began` = 1 WHERE `power` = 'arrest'");
    $up($c);
    $r = god_do('arrest', $c, 1, 0, '60');
    $charges[] = $user($c)['jail_reason'];
    god_stop($r['id']);
}
check(count(array_unique([$a['st']['why'], ...array_slice($charges, 0, 3)])) === 4 && in_array($charges[3], $words['charge_any'], true), 'no charge twice, until the trade has run out of them', $charges);
$up($c);
$ends = [];
for ($i = 0; $i < 300 && count($ends) < 2; $i++) {
    $undone(function () use (&$ends, $a, $c, $db): void {
        $db->exec('UPDATE `v4_resident_sway` SET `clout` = 50 WHERE `userid` = ?', [$c]);
        sway_of($c) === 50 || sway_give($c, 50);
        $b = $a;
        $b['st']['n'] = 480;
        god_trial_arrest_turn($b, god_one($c), time());
        $ends[$b['st']['came']] ??= sway_of($c) - 50;
    });
}
check($ends === ['name' => 8, 'shame' => -8] || $ends === ['shame' => -8, 'name' => 8], 'a name, or a stain, and as big as the sentence was long', $ends);
// got out by a friend
$c = $ids[6];
$db->exec("UPDATE `v4_god_acts` SET `began` = 1 WHERE `power` = 'arrest'");
$did = god_do('arrest', $c, 1, 0, '480');
$up($c);
resident_news('jail', $ids[7], 'got ' . $user($c)['username'] . ' out of a cell', 1, 1, $c, $A);
$cost['arrest'] = $step($did['id'], $start + 3600);
$b = $beats($did['id']);
check(end($b)['kind'] === 'out' && (int)end($b)['who'] === $ids[7], 'got out by a friend, and it is known which', end($b));
god_stop($did['id']);
// and the chair, by the game's own rules
$db->exec("UPDATE `v4_god_acts` SET `began` = 1 WHERE `power` = 'arrest'");
$did = god_do('arrest', $ids[160], 1, 0, '480');
$db->exec('UPDATE `gangs` SET `gangPRESIDENT` = ? WHERE `gangID` = ?', [$ids[161], $C]);
$step($did['id'], $start + 3600);
check($did['ok'] && in_array('chair', $kinds($did['id']), true), 'a chair that was lost meanwhile is not passed over');
$db->exec('UPDATE `gangs` SET `gangPRESIDENT` = ? WHERE `gangID` = ?', [$ids[160], $C]);
god_stop($did['id']);
$same('after an arrest');

echo "\n# what a player has on with them\n";
$with = [
    'a bounty' => fn (int $n) => $db->insert('v3_bounties', ['target' => $n, 'placer' => 2, 'amount' => 50000, 'anonymous' => 0, 'placed' => time(), 'status' => 'open']),
    'a job' => function (int $n) use ($db): void {
        foreach ([1, $n] as $seat => $who) {
            $db->insert('v4_op_crew', ['op' => 99001, 'seat' => $seat, 'userid' => $who, 'since' => time()]);
        }
    },
    'a night at a precinct' => function (int $n) use ($db): void {
        $s = $db->insert('v4_sieges', ['precinct' => 1, 'city' => 1, 'a_name' => 'a', 'b_name' => 'b', 'called' => time(), 'starts' => time() + 9000, 'next_at' => time() + 9000, 'seed' => 1, 'a_plan' => '', 'b_plan' => '']);
        foreach ([1, $n] as $who) {
            $db->insert('v4_siege_men', ['siege' => $s, 'userid' => $who, 'side' => 'a', 'name' => 'x', 'level' => 40, 'at' => time()]);
        }
    },
    'a vote' => function (int $n) use ($db): void {
        $db->insert('v4_hall_candidates', ['week' => hall_next_week(), 'userid' => $n, 'city' => 1, 'pledge' => 'x', 'policy' => 'blind', 'party' => 'rate', 'deposit' => 1, 'at' => time()]);
        $db->run('INSERT INTO `v4_hall_votes` (`week`, `voter`, `city`, `candidate`, `at`) VALUES (?, 2, 1, ?, ?)', [hall_next_week(), $n, time()]);
    },
];
$n = $ids[155];
$tin($n, 500000);
foreach ($with as $what => $made) {
    $undone(function () use ($made, $what, $n, $x): void {
        $before = god_bar('curse', $x($n));
        $made($n);
        $now = array_map(fn (string $k, string $arg): bool => str_contains((string)god_bar($k, $x($n, $arg)), 'has something on with them'), ['curse', 'ill', 'arrest', 'poor'], ['', 'cough', '60', 'half']);
        check($before === null && $now === [true, true, true, true] && god_trial_spared($n), "{$what} with a player in it keeps them out of beds and cells", [$before, $now]);
    });
}
$undone(function () use ($db, $ids, $A, $start, $user, $kinds): void {
    $did = god_do('ill', $ids[0], 1, 0, 'touch');
    $db->exec('UPDATE `users` SET `hospital` = 0 WHERE `userid` = ?', [$ids[0]]);
    $db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 2', [$A]);
    for ($h = 1; $h < 48; $h++) {
        god_go_on($did['id'], $start + $h * 3600);
    }
    check($did['ok'] && (int)$user($ids[0])['hospital'] === 0 && in_array('spared', $kinds($did['id']), true), 'a player has joined the gang they run: they are not put back to bed', [$did, $kinds($did['id'])]);
});
$same('after all of that');

echo "\n# with nobody and nothing\n";
foreach ([['curse', '', 150], ['ill', 'fever', 151], ['arrest', '60', 152], ['poor', 'most', 153]] as [$key, $arg, $i]) {
    $n = $ids[$i];
    $db->exec("UPDATE `users` SET `gang` = 0, `location` = 6, `money` = 0, `level` = {$i} - 140 WHERE `userid` = ?", [$n]);
    $tin($n, $key === 'poor' ? 2000 : 0);
    $did = god_do($key, $n, 1, 0, $arg);
    $up($n);
    $did['ok'] && $live($did['id'], $start);
    check($did['ok'] && god_get($did['id'])['how'] === 'over' && $beats($did['id']) !== [], "{$key}: a stranger in an empty city still has a story", [$did, $did['ok'] ? $kinds($did['id']) : '']);
}
$rows = $db->all("SELECT `line` FROM `v4_god_beats` WHERE `line` LIKE '%{%' OR `line` LIKE '%(resident)%' OR `line` LIKE '%somebody somebody%'");
check($rows === [], 'no line has a hole in it', $rows);
$rows = $db->all("SELECT `text` FROM `v4_resident_news` WHERE `text` LIKE '%{%' UNION ALL SELECT `text` FROM `v4_life_lines` WHERE `text` LIKE '%{%'");
check($rows === [], 'nor has one the public reads', $rows);

echo "\n# what a step costs\n";
foreach ($cost as $key => [$n, $ms]) {
    echo '      ' . round($ms, 1) . " ms\n";                           // to be read, not judged: it is the machine's as much as ours
    check($n <= 40, "{$key}: {$n} queries");
}
$same('after all of it');
check($told($start) === [], 'and the public has not been told who did it', $told($start));
$log = (string)file_get_contents($errors);
check($log === '', 'the error log is empty', $log);
echo "\n" . ($failed ? "{$failed} failed" : 'all good') . "\n";
exit($failed ? 1 : 0);
