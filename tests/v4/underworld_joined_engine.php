<?php
/**
 * LMCodes: a week of the underworld with every part of it joined, players in all the awkward places, and then two at once and a year going by.
 * tests/v4/underworld_joined.py runs this against a fresh game, with a clock that can be moved (tools/dev/moved_clock.php). Nothing here asks how a throw of the dice came out: only what has to be so however they fall.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
require dirname(__DIR__, 2) . '/tools/dev/moved_clock.php';
moved_clock_start($argv);
require __DIR__ . '/underworld_base.php';
$db->run('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
$book = sys_get_temp_dir() . '/uw-joined-' . getmypid() . '.log';     // where resident_quietly() writes what went wrong
ini_set('error_log', $book);
$one = fn (string $sql, array $p = []): int => (int)$db->value($sql, $p, 0);

/** One of two that are at it together: every turn there is at this moment, until there is none. Prints what it had. */
if (($argv[1] ?? '') === 'both') {
    moved_clock_to((int)$argv[2]);
    while (microtime(true) < (float)$argv[3]) {                      // both at the same moment
        usleep(200);
    }
    $had = [];
    for ($i = 0; $i < 200 && uw_next('under', time()) !== null; $i++) {
        $had[] = (string)resident_quietly(fn (): string => uw_turn('under'));
    }
    $log = is_file($book) ? (string)file_get_contents($book) : '';
    @unlink($book);
    exit(json_encode(['had' => array_values(array_filter($had)), 'log' => $log]));
}

/* ---- a town ---- */

$sizes = [];
for ($i = 0; $i < 28; $i++) {
    $sizes[] = [[1, 1, 1, 2, 2, 3, 3, 4][$i % 8], $i < 6 ? 15 : 9 + $i % 8, 30000 + 9000 * ($i % 11)];
}
$G = uw_test_city($sizes);
foreach (['stand', 'cart', 'garage', 'laundry', 'press'] as $kind) {
    for ($i = 0; $i < 6; $i++) {
        resident_quietly(fn (): int => resident_firm_open($kind));
    }
}
$firms = array_map('intval', array_column($db->all("SELECT `id` FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open' ORDER BY `id`"), 'id'));
$db->exec("UPDATE `v4_firms` SET `opened` = `opened` - 30 * 86400, `till` = 90000, `city` = 1 + `id` % 4 WHERE `npc` = 1");
foreach ($firms as $i => $f) {
    $i % 3 === 0 || $db->run('INSERT IGNORE INTO `v4_big_covers` (`firm`, `gang`, `city`, `rate`, `since`, `next`) SELECT `id`, ?, `city`, 5, ?, ? FROM `v4_firms` WHERE `id` = ?', [$G[$i % 12], time(), time() + 9 * 86400, $f]);
}
// players: two gangs of their own, one inside a gang of residents, one who has asked, one behind a president, one with a treaty, one with a lodger, one at work for a resident
$gang = function (string $name, array $who, int $vault) use ($db): int {
    $g = $db->insert('gangs', ['gangNAME' => $name, 'gangDESC' => '', 'gangPREF' => 'PLAY', 'gangPRESIDENT' => $who[0], 'gangVICEPRES' => $who[1], 'gangCAPACITY' => 9, 'gangRESPECT' => 700, 'gangAMENT' => '', 'gangMONEY' => $vault, 'gangCRYSTALS' => 9]);
    $db->insert('v4_gang', ['gang' => $g, 'week' => turf_week()]);
    $db->exec('UPDATE `users` SET `gang` = ?, `level` = 30, `laston` = ? WHERE `userid` IN (' . implode(', ', $who) . ')', [$g, time()]);
    return $g;
};
$theirs = [$gang('The Zinc Marmots', [2, 3], 54321), $gang('The Quince Otters', [4, 5], 12345)];
turf_add(2, $theirs[0], 40);
turf_add(1, $theirs[1], 15);
[$inside, $asked, $behind, $signed, $lodger] = [$G[1], $G[2], $G[3], $G[4], $G[5]];
$db->exec('UPDATE `users` SET `gang` = ?, `level` = 25 WHERE `userid` = 6', [$inside]);
$db->insert('applications', ['appUSER' => 7, 'appGANG' => $asked, 'appTEXT' => 'x']);
$boss = fn (int $g): int => $one('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$g]);
$db->insert('v4_king_patrons', ['userid' => 8, 'climber' => $boss($behind)]);
$db->insert('v4_pacts', ['a' => $signed, 'b' => $theirs[1], 'a_name' => 'x', 'b_name' => 'The Quince Otters', 'by_a' => 1, 'state' => 'on', 'terms' => '{"war":1}', 'length' => 28, 'offered' => time(), 'signed' => time(), 'ends' => time() + 28 * 86400]);
$rents = $one('SELECT `userid` FROM `users` WHERE `gang` = ? AND `user_level` = 0 AND `userid` <> ? ORDER BY `userid` DESC LIMIT 1', [$lodger, $boss($lodger)]);
$db->insert('v4_lodgings', ['deed' => 900001, 'owner' => 9, 'since' => time(), 'resident' => $rents, 'rent' => 100, 'began' => time(), 'paid' => time(), 'ends' => time() + 90 * 86400]);
$works = $firms[1];
$db->insert('v4_firm_staff', ['userid' => 10, 'firm' => $works, 'post' => 'hand', 'wage' => 500, 'since' => time()]);
$P = implode(', ', range(1, 13));
$T = implode(', ', $theirs);

/** The gangs of residents that a player is in, has asked, or stands behind, as it is now: a president may have answered since. */
$nearby = fn (): string => implode(', ', array_filter([$inside, $asked, $behind, $signed], fn (int $g): bool => !in_array(uw_free([$g]), [null, 'That is not a gang of residents.'], true))) ?: '0';
/** All that a player has, and all of the gangs they are near ($near) that must not change under them. */
$players = fn (string $near): array => [
    'their rows' => md5(serialize($db->all("SELECT * FROM `users` WHERE `userid` IN ({$P}) ORDER BY `userid`"))),
    'their strength and things' => md5(serialize([$db->all("SELECT * FROM `userstats` WHERE `userid` IN ({$P}) ORDER BY `userid`"), $db->all("SELECT * FROM `inventory` WHERE `inv_userid` IN ({$P}) ORDER BY `inv_id`")])),
    'their gangs' => md5(serialize([$db->all("SELECT * FROM `gangs` WHERE `gangID` IN ({$T}) ORDER BY `gangID`"), $db->all("SELECT * FROM `v3_turf` WHERE `gang` IN ({$T}) ORDER BY `city`, `gang`, `week`"), $db->all("SELECT * FROM `gangwars` WHERE `warDECLARER` IN ({$T}) OR `warDECLARED` IN ({$T})")])),
    'their treaties and papers' => md5(serialize([$db->all("SELECT * FROM `v4_pacts` WHERE `a` IN ({$T}) OR `b` IN ({$T}) ORDER BY `id`"), $db->all('SELECT * FROM `v4_king_patrons`'), $db->all('SELECT * FROM `applications` WHERE `appUSER` < 14'), $db->all('SELECT * FROM `v4_lodgings`')])),
    'their work' => md5(serialize([$db->all("SELECT * FROM `v4_firm_staff` WHERE `userid` IN ({$P}) ORDER BY `userid`"), $db->all("SELECT * FROM `v4_firms` WHERE `owner` IN ({$P}) OR `id` = {$works} ORDER BY `id`")])),
    'the gangs they are near' => md5(serialize([$db->all("SELECT `gangID`, `gangNAME`, `gangPRESIDENT`, `gangVICEPRES`, `gangMONEY`, `gangCRYSTALS`, `gangCAPACITY`, `gangRESPECT` FROM `gangs` WHERE `gangID` IN ({$near}) ORDER BY `gangID`"), $db->all("SELECT `gang`, `kitty`, `city`, `charter` FROM `v4_resident_gangs` WHERE `gang` IN ({$near}) ORDER BY `gang`"),
        $db->all("SELECT `userid`, `gang`, `money`, `jail`, `hospital` FROM `users` WHERE `gang` IN ({$near}) ORDER BY `userid`"), $db->all("SELECT * FROM `gangwars` WHERE `warDECLARER` IN ({$near}) OR `warDECLARED` IN ({$near})")])),
    'the lodger' => md5(serialize($db->row('SELECT `gang`, `jail`, `hospital`, `money` FROM `users` WHERE `userid` = ?', [$rents]))),
];
/** Every dollar there is among residents. */
$money = fn (): int => $one("SELECT (SELECT SUM(`kitty`) FROM `v4_resident_gangs`) + (SELECT SUM(`gangMONEY`) FROM `gangs`) + (SELECT SUM(`till`) FROM `v4_firms`) + (SELECT SUM(`money`) FROM `users`) + (SELECT COALESCE(SUM(`purse`), 0) FROM `v4_uw_cops`)
    + (SELECT COALESCE(SUM(`held_a` + `held_b` + `held_d`), 0) FROM `v4_pacts` WHERE `state` = 'on') + (SELECT COALESCE(SUM(`saved`), 0) FROM `v4_resident_club`) + (SELECT COALESCE(SUM(`saved`), 0) FROM `v4_resident_means`)
    - (SELECT COALESCE(SUM(`money`), 0) FROM `v4_resident_book` WHERE `kind` = 'living')");           // what was spent the same day and written down is not lost

/* ---- a week ---- */

echo "# a week\n";
$from = time();
$thinking = array_keys(uw_gangs(true));
check(count($thinking) === MCC_UW_MOST && count(array_filter($thinking, fn (int $g): bool => uw_free([$g]) !== null)) === 4, 'as many think as may, and four of them have a player in the way', array_filter(array_combine($thinking, array_map(fn (int $g): ?string => uw_free([$g]), $thinking))));
$harm = $made = $lost = $turns = $kinds = [];
$under = $ms = 0;
$m = resident_settings()['marks'];
/** Up to $most turns of a step, as many as are due, with a look at what everybody has before and after. How many there were. */
$leaves = function (string $step, int $most) use ($players, $nearby, $money, $one, &$harm, &$made, &$lost, &$turns, &$kinds, &$under, &$ms): int {
    uw_gangs(true);
    if (uw_next($step, time()) === null) {
        return 0;
    }
    war_news_out(1000);                                              // the post of ordinary wars, players' ones too, which goes out with whatever war is declared next and would look like our doing
    [$near, $had, $did] = [$nearby(), $money(), []];
    $was = $players($near);
    for ($i = 0; $i < $most && uw_next($step, time()) !== null; $i++) {
        $t0 = hrtime(true);
        $did[] = $d = (string)resident_quietly(fn (): string => uw_turn($step));
        $ms += (hrtime(true) - $t0) / 1e6;
        $kind = preg_replace('/^gang:\d+/', 'gang', $d);
        $turns[$kind] = ($turns[$kind] ?? 0) + 1;
        preg_match('/^gang:(\d+)/', $d, $g) && $kinds[(int)$g[1]] = ($kinds[(int)$g[1]] ?? 0) + 1;
        uw_gangs(true);
    }
    foreach (array_keys(array_diff_assoc($players($near), $was)) as $what) {
        $harm[] = implode(' ', $did) . ": {$what}";
    }
    $by = $money() - $had;
    $by > 0 && $made[] = implode(' ', $did) . ": {$by}";
    $by < 0 && $lost[] = implode(' ', $did) . ": {$by}";
    $under += $one('SELECT (SELECT COUNT(*) FROM `v4_resident_gangs` WHERE CAST(`kitty` AS SIGNED) < 0) + (SELECT COUNT(*) FROM `v4_firms` WHERE `till` < 0) + (SELECT COUNT(*) FROM `v4_uw_cops` WHERE `purse` < 0)');
    return $i;
};
for ($t = 0; $t < 7 * 72; $t++) {                                    // every twenty minutes
    $now = $from + $t * 1200;
    moved_clock_to($now);
    unset($GLOBALS['mcc_resident_fighting'], $GLOBALS['mcc_pact_manners']);
    if ($t % 36 === 0) {                                             // half a day: people earn, heal and come out, and wars that nobody fights in still end
        $db->exec('UPDATE `users` SET `money` = GREATEST(`money`, 4000), `hp` = `maxhp`, `energy` = `maxenergy`, `jail` = 0, `hospital` = 0 WHERE `user_level` = 0');
        $db->exec('UPDATE `v4_firms` SET `till` = GREATEST(`till`, 60000) WHERE `npc` = 1');
        foreach ($db->all("SELECT `id`, `a`, `b` FROM `v4_wars` WHERE `state` = 'on' AND `started` < ?", [$now - 86400]) as $w) {
            $db->exec('UPDATE `v4_wars` SET `a_score` = ?, `b_score` = ?, `ends` = ? WHERE `id` = ?', [20 + $w['id'] % 30, 20 + $w['id'] % 7, $now - 1, $w['id']]);
        }
    }
    if ($t % 6 === 0) {
        resident_gangs_round($m);
        resident_quietly(function () use (&$m): void {
            big_step($m);
        });
    }
    $leaves('under', 10);
    $leaves('bureau', 2);
}
$log = is_file($book) ? (string)file_get_contents($book) : '';
check($log === '', 'nothing went wrong in any turn', $log);
ksort($turns);
check(array_sum($turns) > 1200 && !array_diff(['clock:roster', 'clock:wars', 'clock:city', 'clock:table', 'clock:ears', 'clock:wings', 'clock:bureau', 'clock:desk'], array_keys($turns)), 'every clock had its turns', $turns);
$still = array_intersect($thinking, array_keys(uw_gangs(true)));
check($still && min(array_map(fn (int $g): int => $kinds[$g] ?? 0, $still)) >= 7 * 24 / 4 - 2, 'and so had every gang that was there all week', array_map(fn (int $g): int => $kinds[$g] ?? 0, $still));
check($harm === [], 'no player lost or gained anything: rows, things, gangs, wars, treaties, whoever they stand behind or let a room to, and where they work', array_slice($harm, 0, 6));
check($under === 0, 'no kitty, till or purse was ever under nothing');
check($made === [], 'no money came from nowhere', array_slice($made, 0, 6));
$bad = array_values(array_filter($lost, fn (string $l): bool => preg_match('/gang:\d+:house|clock:(bureau|ears)/', $l) !== 1));
check($bad === [], 'and it only went where it may be spent: on drinks, fines and small favours', array_slice($bad, 0, 6));
check($ms / array_sum($turns) < 40, 'a turn is quick, on the slowest machine there is', round($ms / array_sum($turns), 1));
check($one('SELECT COUNT(*) FROM `v4_uw_plans`') >= 8 && $one('SELECT COUNT(*) FROM `v4_uw_cops`') >= 8 && $one('SELECT COUNT(*) FROM `v4_uw_ties`') > 0 && $one('SELECT COUNT(*) FROM `v4_uw_wings`') > 0, 'they wanted things, somebody looked into it, and they have opinions of each other');
$plans = $db->all('SELECT `gang`, COUNT(*) AS `n` FROM `v4_uw_plans` WHERE `slot` IS NOT NULL GROUP BY `gang` HAVING `n` > 1');
check($plans === [], 'nobody wants two things at once', $plans);

/* ---- what was said ---- */

echo "# what the city was told\n";
$said = array_column($db->all("SELECT `line` FROM `v4_power_log` WHERE `kind` = 'under' ORDER BY `id`"), 'line');
$news = array_column($db->all("SELECT `text` FROM `v4_resident_news` WHERE `kind` = 'power' ORDER BY `id`"), 'text');
$open = array_column($db->all('SELECT `line` FROM `v4_uw_log` WHERE `open` > 0 ORDER BY `id`'), 'line');
$shut = array_column($db->all('SELECT `line` FROM `v4_uw_log` WHERE `open` = 0'), 'line');
check(count($said) > 5 && $said === $open, 'the record has what the book calls open, and nothing else', [count($said), count($open)]);
$shut = array_diff($shut, $open);                 // somebody who takes a wing twice may have it told once and kept once, in the same words
check(!array_intersect([...$said, ...$news], $shut), 'and not one of the things that were kept', array_values(array_intersect([...$said, ...$news], $shut)));
$secret = "'" . implode("', '", MCC_UW_SECRET) . "'";
check($one("SELECT COUNT(*) FROM `v4_uw_log` WHERE `open` > 0 AND `kind` IN ({$secret})") === 0, 'no plan, telling, ear, bent hand or coming betrayal was ever open');
$kept = [];
foreach ($db->all('SELECT `why`, `st` FROM `v4_uw_plans`') as $p) {
    array_push($kept, $p['why'], ...array_column(uw_unpack($p['st'])['hist'] ?? [], 1));
}
$bad = array_values(array_filter([...$said, ...$news], fn (string $l): bool => count(array_filter($kept, fn (string $k): bool => strlen($k) > 20 && str_contains($l, $k))) > 0));
check($kept && $bad === [], 'nor what a plan is for or how it goes', $bad);
$names = array_filter(array_column($db->all("SELECT `username` FROM `users` WHERE `userid` IN ({$P})"), 'username'));
$bad = array_values(array_filter([...$said, ...$news], fn (string $l): bool => preg_match('/\b(' . implode('|', array_map('preg_quote', $names)) . '|Zinc Marmots|Quince Otters)\b/i', $l) === 1));
check($bad === [], 'no player is named, nor a gang of theirs', $bad);
$bad = array_values(array_filter([...$said, ...$news, ...$shut], fn (string $l): bool => preg_match('/[^\x20-\x7e]|[{}]|<|\(residents?\)|\b(staff|admin|moderator|computer|script)\b/i', $l) === 1));
check($bad === [], 'every line is plain, with its names put in, and nobody behind the curtain in it', array_slice($bad, 0, 5));
$quiet = json_encode([uw_ties_shown(), uw_map(), array_map(fn (array $c): mixed => uw_cop_shown($c, false), uw_cops())]);
check(preg_match('/"(turn|turn_at|trust|why|quiet|purse|bent)":/', $quiet) === 0, 'and what the pages are handed has no secret in it', $quiet);

/* ---- two at once ---- */

echo "# two at once\n";
$now = time() + 86400;
$db->exec('UPDATE `v4_uw_gangs` SET `next` = ?', [$now - 60]);
$db->exec('UPDATE `v4_uw_marks` SET `next` = ?', [$now - 60]);
$due = $one('SELECT COUNT(*) FROM `v4_uw_gangs`');
war_news_out(1000);
[$near, $had] = [$nearby(), $money()];
$was = $players($near);
$at = microtime(true) + 1.5;
$both = $out = [];
foreach ([0, 1] as $i) {
    $both[$i] = proc_open([PHP_BINARY, '-d', 'disable_functions=' . MOVED_ASKS, __FILE__, 'both', (string)$now, sprintf('%.4F', $at)], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes[$i]);
}
foreach ($both as $i => $p) {
    $out[$i] = json_decode($raw = stream_get_contents($pipes[$i][1]), true) ?? ['had' => [], 'log' => $raw . stream_get_contents($pipes[$i][2])];
    proc_close($p);
}
moved_clock_to($now);
uw_gangs(true);
$had2 = array_map(fn (string $s): string => implode(':', array_slice(explode(':', $s), 0, 2)), [...$out[0]['had'], ...$out[1]['had']]);
$gangs = array_filter($had2, fn (string $s): bool => str_starts_with($s, 'gang:'));
check($out[0]['log'] === '' && $out[1]['log'] === '', 'two hands at the clock, and nothing breaks', [$out[0]['log'], $out[1]['log']]);
check(count($had2) === count(array_unique($had2)) && count($gangs) <= $due && count($gangs) > 0, 'nobody has the same turn twice', array_count_values($had2));
$harm2 = array_keys(array_diff_assoc($players($near), $was));
check($harm2 === [] && $money() <= $had && $one('SELECT COUNT(*) FROM `v4_resident_gangs` WHERE CAST(`kitty` AS SIGNED) < 0') === 0, 'no player is touched, and no money made', [$harm2, $money() - $had]);
check($db->all('SELECT `gang` FROM `v4_uw_plans` WHERE `slot` IS NOT NULL GROUP BY `gang` HAVING COUNT(*) > 1') === [] && $one("SELECT COUNT(*) FROM `v4_uw_tables` WHERE `ended` = 0") <= 1, 'one plan each and one table laid');

/* ---- a year ---- */

echo "# a year\n";
$rows = fn (string $t): int => $one("SELECT COUNT(*) FROM `v4_uw_{$t}`");
$db->run('INSERT INTO `v4_uw_tables` (`slot`, `began`, `due`, `ended`, `how`, `st`) VALUES (NULL, ?, ?, ?, ?, ?)', [$now - 9, $now - 8, $now - 7, 'off', '[]']);
for ($i = 0; $i < 2500; $i++) {                                      // a busy month in the book, by the shovel
    $fill[] = "({$now}, 'plan', 'filler')";
}
$db->exec('INSERT INTO `v4_uw_log` (`at`, `kind`, `line`) VALUES ' . implode(', ', $fill));
$old = ['log' => $one('SELECT MAX(`id`) FROM `v4_uw_log`'), 'plans' => $one('SELECT MAX(`id`) FROM `v4_uw_plans`'), 'tables' => $one('SELECT MAX(`id`) FROM `v4_uw_tables`'), 'cases' => $one('SELECT MAX(`id`) FROM `v4_uw_cases`')];
foreach (uw_plans() as $g => $_) {                                   // the first week's are over with the first week: days that nobody lived through do not wear out a plan
    uw_plan_end($g, 'left', 'enough', time());
}
for ($day = 50; $day <= 450; $day += 25) {         // a table that is laid today is cleared in a day or fifty, and forgotten a year after that
    moved_clock_to($now + $day * 86400);
    $db->exec('UPDATE `v4_resident_gangs` SET `kitty` = GREATEST(`kitty`, 30000), `broke` = 0');
    $leaves('under', 60);
    $leaves('bureau', 3);
}
foreach (uw_plans() as $g => $_) {                                   // the old ones go when a new one ends
    uw_plan_end($g, 'left', 'enough', time());
}
$left = [];
foreach ($old as $t => $id) {
    $left[$t] = $one("SELECT COUNT(*) FROM `v4_uw_{$t}` WHERE `id` <= ? AND " . ($t === 'log' ? '1 = 1' : '`ended` > 0'), [$id]);
}
check($left === ['log' => 0, 'plans' => 0, 'tables' => 0, 'cases' => 0], 'a year on, nothing is left of the first week but the people', $left);
check($rows('gangs') <= MCC_UW_MOST && $rows('cops') <= 60 && $rows('ears') <= 16 && $rows('wings') <= 12 && $rows('marks') <= 20 && $rows('ties') <= MCC_UW_MOST * (MCC_UW_MOST - 1), 'and no table has more in it than it is meant to', array_map($rows, ['gangs' => 'gangs', 'cops' => 'cops', 'ears' => 'ears', 'wings' => 'wings', 'marks' => 'marks', 'ties' => 'ties']));
$big = max(array_map(fn (string $t): int => $one("SELECT MAX(LENGTH(`st`)) FROM `v4_uw_{$t}`"), ['gangs', 'plans', 'tables', 'wings', 'cops', 'cases', 'marks']));
check($big > 0 && $big < 20000, 'nor does what is remembered of anybody grow for ever', $big);
$log = is_file($book) ? (string)file_get_contents($book) : '';
check($log === '' && $harm === [] && $made === [] && $under === 0, 'and in all that time nothing broke, no player was touched and no money was made', [$log, array_slice($harm, 0, 4), array_slice($made, 0, 4), $under]);
@unlink($book);
echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
