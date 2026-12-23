<?php
/**
 * LMCodes: every deed a player can be photographed at, done with the function that really does it wherever that can be called from
 * here, and then looked for with dirt_deeds(). Run by tests/v4/dirt.py on a test game: php tests/v4/dirt_deeds.php <who> <watcher> <second watcher>
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
chdir(dirname(__DIR__, 2));
$MCC_BOOT = 'public';
require 'engine/boot.php';
while (ob_get_level() > 0) {
    ob_end_flush();
}
[, $who, $eye, $other] = array_map('intval', $argv);
$userid = $who;
$city = array_key_first(port_cities());
$bad = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok ? '' : "\n      " . json_encode($detail)) . "\n";
    $bad += $ok ? 0 : 1;
}
/** Out of jail and hospital, with enough of everything. */
function fresh(): void
{
    global $db, $who, $eye, $other, $city;
    $db->run('UPDATE `users` SET `level` = 40, `user_level` = 1, `money` = 90000000, `energy` = 500, `maxenergy` = 500, `brave` = 500, `maxbrave` = 500, `hp` = 500, `maxhp` = 500, `jail` = 0, `hospital` = 0, `fedjail` = 0, `signedup` = 1700000000, `laston` = ?, `location` = ?
        WHERE `userid` IN (?, ?, ?)', [time(), $city, $who, $eye, $other]);
    $GLOBALS['ir'] = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$who]);
}
foreach (['v4_dirt', 'v4_dirt_asks', 'v4_dirt_people', 'v4_funny', 'v4_funny_city', 'v4_heists', 'v4_heist_crew', 'v4_corner_bouts', 'v4_track_plots', 'v4_port_jobs', 'v4_cellars', 'v4_firms', 'v4_chases', 'v4_motor_jobs', 'v4_heat', 'v4_rail_trains', 'v4_rail_bands', 'v4_rail_crew', 'v4_rail_players', 'v4_score_loot', 'v4_track_people', 'blacklist'] as $t) {
    $db->run("DELETE FROM `{$t}`");
}

$db->run('DELETE FROM `v4_track_races` WHERE `slot` >= 4000000');
$db->run('DELETE FROM `v4_track_runners` WHERE `horse` >= 4000000');
/** A race that can be got at, in this city. track_nobble() and track_ringer() need one that is open, with runners. */
function a_race(int $owner): int
{
    global $db, $city, $who;
    static $n = 0;
    $n++;
    $race = $db->insert('v4_track_races', ['slot' => 4000000 + $n, 'no' => 1, 'city' => $city, 'off' => time() + 3000, 'kind' => 'plain', 'class' => 1, 'dist' => 8, 'name' => 'A Test', 'purse' => 1000, 'state' => 'open']);
    foreach ([1, 2, 3] as $i) {
        $db->run('INSERT INTO `v4_track_runners` SET `race` = ?, `horse` = ?, `win` = ?, `owner` = ?, `p` = 300000', [$race, 4000000 + $n * 10 + $i, 200 * $i, $i === 3 ? $owner : 0]);
    }
    return $race;
}

$do = [
    'heist' => function () use ($db, $who, $city): void {
        $job = array_key_first(MCC_HEIST_JOBS);
        $id = $db->insert('v4_heists', ['job' => $job, 'leader' => $who, 'city' => $city, 'share' => 'city', 'state' => 'running', 'log' => '[]', 'created' => time(), 'touched' => time()]);
        $db->insert('v4_heist_crew', ['heist' => $id, 'role' => heist_places($job)[0], 'userid' => $who, 'joined' => time()]);
        $db->transaction(fn () => heist_finish(heist_load($id, true), 'won', 5000));
    },
    'train' => function () use ($db, $who, $city): void {                         // off it, not chased, and counted out
        for ($n = rail_slot() - 1; rail_times($n)['to'] !== $city; $n--);
        $db->run("INSERT INTO `v4_rail_trains` (`n`, `plan`, `result`) VALUES (?, '', '')", [$n]);
        $id = $db->insert('v4_rail_bands', ['train' => $n, 'spot' => 'water', 'place' => 'water', 'leader' => $who, 'plan' => '{"kit":[]}', 'looks' => '[]', 'state' => 'away', 'starts' => time() - 900, 'result' => '',
            'run' => json_encode(['bag' => 100, 'alarm' => 0, 'over' => 'away', 'spoilt' => 0, 'moves' => [], 'log' => []])]);
        $db->insert('v4_rail_crew', ['train' => $n, 'userid' => $who, 'side' => 'r', 'band' => $id, 'level' => 40, 'joined' => time()]);
        $GLOBALS['has']($GLOBALS['eye'], 'train') && throw new Exception('seen before it was counted');
        $db->transaction(function () use ($n, $id): void {
            $t = rail_trains([$n], true)[$n];
            $b = $t['bands'][$id];
            rail_count_out($t, $b, time());
        });
    },
    'press' => function () use ($who): void {
        funny_plate($who, 'abel');
        funny_paper_buy($who);
        is_string($r = funny_run($who, 12, false)) && throw new Exception($r);
    },
    'bout' => function () use ($db, $who, $city): void {                          // the rows corner_fix() and corner_finish() leave
        $id = $db->insert('v4_corner_bouts', ['card' => 1, 'city' => $city, 'opens' => time() - 900, 'closes' => time(), 'weight' => 3, 'rounds' => 4, 'a' => 1, 'b' => 2, 'a_user' => $who, 'state' => 'booked', 'fix' => 'offered', 'fix_round' => 3, 'fix_pay' => 500]);
        $db->exec("UPDATE `v4_corner_bouts` SET `fix` = ? WHERE `id` = ? AND `a_user` = ? AND `state` = 'booked' AND `fix` = 'offered'", ['taken', $id, $who]);
        $db->exec("UPDATE `v4_corner_bouts` SET `state` = 'done', `winner` = 2, `how` = 'ko', `ended` = 3, `done_at` = ? WHERE `id` = ?", [time(), $id]);
    },
    'nobble' => fn () => is_string($r = track_nobble($who, 40, a_race(0))) && throw new Exception($r),
    'ringer' => fn () => is_string($r = track_ringer($who, 40, a_race($who))) && throw new Exception($r),
    'port' => function () use ($db, $who, $city): void {
        $db->run("REPLACE INTO `v4_port_boats` (`userid`, `type`, `name`, `bought`) VALUES (?, 'launch', 'Test', 0)", [$who]);
        $db->run('INSERT IGNORE INTO `v4_port_me` (`userid`) VALUES (?)', [$who]);
        $db->run("INSERT INTO `v4_port_jobs` (`userid`, `kind`, `ref`, `city`, `loads`, `room`, `cargo`, `scenes`, `log`, `touched`) VALUES (?, 'run', ?, ?, 4, 5, '[[\"rum\",4,4000]]', '[]', '[]', ?)", [$who, array_key_last(port_cities()), $city, time()]);
        $db->transaction(fn () => port_finish($who, port_job($who, true), streets_player($who, true), 'away'));
    },
    'still' => fn () => is_string($r = still_open($who)) && throw new Exception($r),
    'wash' => function () use ($db, $who): void {
        $kind = array_key_first(array_filter(MCC_FIRMS, fn (array $k): bool => $k['wash'] && $k['class'] === 1));
        is_string($r = firm_open($who, $kind, 'Test and Daughter')) && throw new Exception($r);
        $f = firm_get((int)$db->value('SELECT `id` FROM `v4_firms` WHERE `owner` = ?', [$who]));
        firm_save(['wash' => 1] + $f);
    },
    'pass' => function () use ($db, $who, $city): void {
        funny_get($who, true);
        for ($i = 0; $i < 60; $i++) {                                             // until somebody takes them
            fresh();
            funny_set($who, ['notes' => 40, 'notes_quality' => 97, 'passes' => []]);
            $r = funny_pass($who, 'grocer', 3, funny_sign_key(funny_places($city, funny_about($city))['grocer']));
            if (is_array($r) && $r['state'] === 'passed') {
                $db->run('DELETE FROM `v4_dirt`');                               // one time in eight whoever took it remembers, and the picture is theirs already
                return;
            }
        }
        throw new Exception(json_encode($r));
    },
    'chase' => function () use ($db, $who): void {
        chase_start($who, 3, 'were seen') || throw new Exception('no chase');
        $db->transaction(fn () => chase_finish(chase_get($who, true), streets_player($who, true), 'clean'));
    },
    'quill' => function () use ($who): void {
        phone_meet($who, 'quill');
        heat_change($who, fn (array $row): array => ['points' => 60]);
        ($why = heat_payoff($who)) !== null && throw new Exception($why);
    },
    'car' => function () use ($db, $who, $city): void {
        for ($i = 0; $i < 60; $i++) {
            fresh();
            $db->run('DELETE FROM `v4_motor_jobs`');
            $db->run('DELETE FROM `v4_motor_cars` WHERE `userid` = ?', [$who]);
            $slot = motors_slot()['key'];
            $street = motors_street($who, $city, 40, $slot);
            $spot = array_rand($street);
            $r = motors_lift($who, $slot, $city, $spot, $street[$spot]['model'], 'quiet');
            if (is_array($r) && !empty($r['won'])) {
                return;
            }
        }
        throw new Exception(json_encode($r));
    },
];
check(array_values(array_diff(array_keys(DIRT_DEEDS), array_keys($do))) === ['soul', 'folk'], 'every deed of a player is tried', array_keys($do));
$has = fn (int $me, string $deed, array $where = []): array => array_values(array_filter(dirt_deeds($me, $where, 20), fn (array $d): bool => $d['deed'] === $deed));
$name = $db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$who]);
foreach ($do as $deed => $work) {
    $db->run('DELETE FROM `v4_dirt`');
    fresh();
    $wrong = [];
    try {
        $before = count($has($eye, $deed));
        $work();
    } catch (Throwable $e) {
        check(false, "{$deed} can be done", $e->getMessage() . ' ' . $e->getLine());
        continue;
    }
    fresh();
    $seen = $has($eye, $deed);
    $one = $seen[0] ?? null;
    if ($before !== 0 || count($seen) !== 1 || $one['target'] !== $who || $one['name'] !== $name || $one['city'] !== $city || $one['at'] > time() || $one['at'] < time() - 2 * 86400) {
        check(false, "{$deed} is seen", [$before, $seen]);
        continue;
    }
    foreach (DIRT_SPOTS as $spot => $_) {
        if (count($has($eye, $deed, ['spot' => $spot, 'city' => $city])) !== (DIRT_DEEDS[$deed][1] === $spot ? 1 : 0)) {
            $wrong[] = "from {$spot}";
        }
    }
    $has($eye, $deed, ['city' => $city + 1]) && $wrong[] = 'in another city';
    $has($who, $deed) && $wrong[] = 'by themselves';
    // whoever is left alone does not show, whatever they have done
    foreach (['new' => '`signedup` = UNIX_TIMESTAMP() - 86400', 'under the level' => '`level` = 7', 'away' => '`laston` = UNIX_TIMESTAMP() - 400000', 'staff' => '`user_level` = 2', 'locked away by staff' => '`fedjail` = 1'] as $k => $set1) {
        $db->run("UPDATE `users` SET {$set1} WHERE `userid` = ?", [$who]);
        $has($eye, $deed) && $wrong[] = $k;
        fresh();
    }
    foreach ([[$who, $eye], [$eye, $who]] as [$a, $b]) {
        $db->run("INSERT INTO `blacklist` (`bl_ADDER`, `bl_ADDED`, `bl_COMMENT`) VALUES (?, ?, '')", [$a, $b]);
        $has($eye, $deed) && $wrong[] = 'on a black list';
        $db->run('DELETE FROM `blacklist`');
    }
    count($has($other, $deed)) === 1 || $wrong[] = 'not by a second pair of eyes';
    if (!dirt_take($eye, $one, 2) || dirt_take($other, $one, 3) || $has($eye, $deed) || $has($other, $deed) || (int)$db->value('SELECT COUNT(*) FROM `v4_dirt`') !== 1) {
        $wrong[] = 'not exactly once';
    }
    check(!$wrong, "{$deed}: done, seen from the right place by name and city, caught once, and never of anybody who is left alone", $wrong);
}

// a train ends up where the railway says it does, on every stretch of the line, both ways
$db->run('DELETE FROM `v4_dirt`');
$row = $db->row("SELECT `id`, `train` FROM `v4_rail_bands` WHERE `state` = 'done'");
$wrong = [];
for ($n = (int)$row['train']; $n > (int)$row['train'] - min(20, 2 * count(rail_cities()) - 2); $n--) {
    $db->run('UPDATE `v4_rail_bands` SET `train` = ? WHERE `id` = ?', [$n, $row['id']]);
    ($has($eye, 'train')[0]['city'] ?? 0) === rail_times($n)['to'] || $wrong[] = $n;
}
check(!$wrong && count(rail_cities()) > 1, 'and got off where that train was going, whichever way it went', $wrong);

// a truce is between two people: night work asks about it, both ways, and a treaty between two gangs does not
fresh();
$db->run('DELETE FROM `v4_nw_jobs`');
$db->run("UPDATE `users` SET `gang` = 0, `lastip` = CONCAT('10.7.', `userid`, '.1') WHERE `userid` IN (?, ?, ?)", [$who, $eye, $other]);
$db->run('REPLACE INTO `v4_dirt_truces` (`a`, `b`, `until`) VALUES (?, ?, ?)', [min($who, $eye), max($who, $eye), time() + 9000]);
$rich = (int)$db->value('SELECT SUM(`money`) FROM `users`');
$said = [nw_hire($eye, $who, 'plain'), nw_hire($who, $eye, 'plain')];
$out = (int)$db->value('SELECT COUNT(*) FROM `v4_nw_jobs`') + $rich - (int)$db->value('SELECT SUM(`money`) FROM `users`');
$third = nw_hire($other, $who, 'plain');
$job = (int)$db->value("SELECT `id` FROM `v4_nw_jobs` WHERE `state` = 'open'");
$take = nw_take($eye, -1, $job);
$pact = $db->insert('v4_pacts', ['a' => 9071, 'b' => 9072, 'a_name' => 'x', 'b_name' => 'y', 'by_a' => 1, 'state' => 'on', 'terms' => '{"war":1}', 'length' => 7, 'bond' => 100, 'held_a' => 100, 'held_b' => 100, 'offered' => 1, 'signed' => time(), 'ends' => time() + 9000]);
$db->run('UPDATE `users` SET `gang` = ? WHERE `userid` = ?', [9071, $who]);
$db->run('UPDATE `users` SET `gang` = ? WHERE `userid` = ?', [9072, $eye]);
$paper = fn (): array => [$db->row('SELECT * FROM `v4_pacts` WHERE `id` = ?', [$pact]), pact_terms(pact_between(9071, 9072) ?? ['terms' => '{}'])];
$with = $paper();
$db->run('UPDATE `v4_dirt_truces` SET `until` = 1');
$without = $paper();
$db->run('DELETE FROM `v4_pacts` WHERE `id` = ?', [$pact]);
$db->run('UPDATE `users` SET `gang` = 0 WHERE `userid` IN (?, ?)', [$who, $eye]);
$db->run('DELETE FROM `v4_nw_jobs`');
$after = nw_hire($eye, $who, 'plain');
$db->run('DELETE FROM `v4_nw_jobs`');
check($said === array_fill(0, 2, 'You have given your word to leave each other alone.') && $out === 0 && $third === null && $take === 'That one is not for you.' && $after === null,
    'with a truce neither puts a price on the other, for nothing, nor takes somebody else\'s; afterwards they may', [$said, $out, $third, $take, $after]);
check($with === $without && isset($with[1]['war']) && $with[0]['state'] === 'on', 'and a treaty that says no war stands whatever two people have promised each other', [$with, $without]);

// the counters: over a month of half days in every city, no two say the same line, each line is one for how closely they look, and it stays put
$line = fn (array $p): string => str_replace(ucfirst($p['who']), '{w}', str_replace($p['who'], '{w}', $p['sign']));
$wrong = [];
$same = 0;
foreach (array_keys(rail_cities()) as $c) {
    for ($i = 0; $i < 60; $i++) {
        $noon = strtotime('today') + $i * 43200;
        foreach ([0, 200] as $about) {
            $p = funny_places($c, $about, $noon + 60);
            $signs = array_map($line, $p);
            count(array_unique($signs)) === count($signs) || $wrong[] = ['twice', $c, $i, $signs];
            foreach ($p as $k => $x) {
                in_array($signs[$k], array_map('ucfirst', FUNNY_SIGNS[$x['watch']]), true) || $wrong[] = ['not true', $c, $i, $k, $x];
            }
            $same += count($p) - count(array_unique(array_column($p, 'watch')));
        }
        // eleven hours later, in the same half day
        $later = funny_places($c, $about, $noon + 39600);
        foreach ($p as $k => $x) {
            ($later[$k]['watch'] ?? 0) !== $x['watch'] || $later[$k]['sign'] === $x['sign'] || $wrong[] = ['moved', $c, $i, $k];
        }
    }
}
check(!$wrong && $same > 100 && min(array_map('count', FUNNY_SIGNS)) >= count(FUNNY_PLACES), 'no two counters say the same thing, and what they say is true and stays put', [array_slice($wrong, 0, 3), $same]);
exit($bad > 0 ? 1 : 0);
