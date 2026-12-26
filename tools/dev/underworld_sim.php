<?php
/**
 * LMCodes: a month of the underworld that thinks, with everything it touches going on round it. FOR A DEVELOPMENT GAME ONLY: it lives in the database of config.php.
 *
 *   php tools/dev/underworld_sim.php --build          first: a grown city of 10,000 residents, 300 gangs, companies, and a dozen players in the awkward places
 *   php tools/dev/underworld_sim.php --days=30        then: so many days of it. It goes on from where the last run stopped
 *         --people=10000 --gangs=300 --firms=180      for the building
 *         --seed=7       the same dice each time, as far as PHP throws them (the database throws some of its own)
 *         --quiet        no story, only the figures
 *         --secrets      the story as the owner's room has it, and not only what the city was told
 *
 * The clock is moved (tools/dev/moved_clock.php), so weeks, nights and "two days ago" are what they would be. The engine's own code does: the two steps of the underworld, the gangs'
 * round, big money, wars and the fights in them, dues, votes and people walking out, from a sample of the residents. Made up, roughly: what people earn, trade in the shops,
 * and wounds and sentences running out. Only uw_turn(), uw_next() and resident_gang_feud() are timed. A real city has a page being drawn beside them; this has not.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
require __DIR__ . '/moved_clock.php';
moved_clock_start($argv);
$o = getopt('', ['build', 'days:', 'people:', 'gangs:', 'firms:', 'seed:', 'quiet', 'secrets']) + ['days' => 30, 'people' => 10000, 'gangs' => 300, 'firms' => 180];
chdir(dirname(__DIR__, 2));
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
foreach (['version', 'helpers', 'Ui', 'StaffUi', 'Art', 'ItemArt', 'CityMap', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress'] as $f) {
    require_once "engine/{$f}.php";
}
foreach (glob('engine/mods/*.php') as $mod) {
    require_once $mod;
}
require 'global_func.php';
require 'class/class_db_mysqli.php';
require 'config.php';
$db = new database();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
schema_upgrade();
$set = array_column($db->all('SELECT `conf_name`, `conf_value` FROM `settings`'), 'conf_value', 'conf_name');
isset($o['seed']) && mt_srand((int)$o['seed']);
const SIM_TICK = 600;                      // seconds between two rounds
const SIM_BY = 3 * 3600;                   // how often people live their lives
const SIM_TURNS = 0.9;                     // turns about gangs a day, for each that is in one: as tools/dev/gangs.php has it
const SIM_HITS = 0.8;                      // fights a day for each member of a gang at war

/* ---- a grown city ---- */

function sim_build(int $people, int $gangs, int $firms): void
{
    global $db, $set;
    if ((int)$db->value('SELECT COUNT(*) FROM `users` AS `u` LEFT JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` WHERE `r`.`userid` IS NULL', [], 0) > 200) {
        exit("There are more than two hundred players in this game. This is not the place.\n");
    }
    foreach (['resident_target' => $people, 'resident_paused' => 0, 'engine_resident_due' => 4000000000, 'engine_clock_at' => time()] as $k => $v) {
        $db->run('DELETE FROM `settings` WHERE `conf_name` = ?', [$k]);
        $db->insert('settings', ['conf_name' => $k, 'conf_value' => (string)$v, 'data_type' => 'string']);
        $set[$k] = (string)$v;
    }
    while (resident_move_in(5000) > 0) {
        moved_clock_to((int)microtime(true));
        $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_clock_at'", [(string)time()]);
    }
    // a year on: most are middling, and a few have got somewhere
    $db->exec('UPDATE `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` SET `u`.`level` = 1 + FLOOR(55 * POW(RAND(), 2.2)), `u`.`daysingang` = 40');
    $db->exec('UPDATE `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` INNER JOIN `userstats` AS `s` ON `s`.`userid` = `u`.`userid` SET `u`.`maxhp` = 50 + 50 * `u`.`level`, `u`.`hp` = 50 + 50 * `u`.`level`,
        `u`.`maxenergy` = 10 + 2 * `u`.`level`, `u`.`energy` = 10 + 2 * `u`.`level`, `u`.`money` = 500 + 20 * `u`.`level` * `u`.`level`, `s`.`strength` = 10 + POW(`u`.`level`, 1.8) * (0.7 + RAND() * 0.6), `s`.`agility` = 10 + POW(`u`.`level`, 1.8) * (0.7 + RAND() * 0.6), `s`.`guard` = 10 + POW(`u`.`level`, 1.8) * (0.7 + RAND() * 0.6)');
    $cities = array_column($db->all('SELECT `cityid`, `cityminlevel` FROM `cities` ORDER BY `cityminlevel`, `cityid`'), 'cityminlevel', 'cityid');
    $have = (int)$db->value('SELECT COUNT(*) FROM `v4_resident_gangs`', [], 0);
    for ($n = $have; $n < $gangs; $n++) {
        $size = $n < 30 ? max(9, (int)round(46 / (1 + $n / 8))) : random_int(3, 9);      // a few big ones, and a great many of a handful
        $near = $n < 30 ? random_int(14, 34) : random_int(5, 30);
        $who = $db->all('SELECT `r`.`userid`, `r`.`temper`, `u`.`username`, `u`.`level` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `u`.`gang` = 0 AND `r`.`state` = 1 AND `u`.`level` BETWEEN ? AND ? ORDER BY RAND() LIMIT ' . $size, [$near - 4, $near + 25]);
        usort($who, fn (array $a, array $b): int => (int)$b['level'] <=> (int)$a['level']);
        if (count($who) < 3) {
            continue;
        }
        $may = array_keys(array_filter($cities, fn (string|int $l): bool => (int)$l <= max(1, $near - 4)));
        $city = $may[random_int(0, count($may) - 1)];
        $name = resident_gang_name(resident_surname($who[0]['username']), resident_surname($who[1]['username'])) ?: 'Number ' . $n;
        $db->transaction(function () use ($db, $who, $name, $city, $size, $n): void {
            $g = resident_gang_open(array_column($who, 'userid'), "{$name} (residents)", resident_gang_tag($name), 'There before the tool was.', $city, $size + 6, resident_charter_make((string)$who[0]['temper'], (int)$who[0]['level'], 1));
            $db->insert('v4_resident_names', ['name' => $name, 'gang' => $g, 'at' => time()]);
            $db->exec('UPDATE `v4_resident_gangs` SET `kitty` = ?, `made` = ?, `chair_at` = ?, `rent_at` = ?, `due` = ?, `feud` = ?, `fame` = ? WHERE `gang` = ?', [random_int(5000, 25000) * $size, time() - random_int(20, 200) * 86400, time() - random_int(3, 60) * 86400, time() - random_int(0, 86000), time() + random_int(0, 3600), time() + random_int(1, 14) * 86400, $size, $g]);
            $db->exec('UPDATE `gangs` SET `gangRESPECT` = ? WHERE `gangID` = ?', [100 + $size * random_int(10, 22), $g]);
            $db->exec('UPDATE `users` SET `location` = ? WHERE `gang` = ? AND `user_level` = 0', [$city, $g]);
        });
    }
    for ($n = (int)$db->value('SELECT COUNT(*) FROM `v4_firms` WHERE `npc` = 1', [], 0), $try = 0; $n < $firms && $try < 2 * $firms; $try++) {
        $kinds = ['stand', 'cart', 'garage', 'laundry', 'press', 'brewery', 'club', 'trucks', 'studio', 'ships'];
        $n += resident_quietly(fn (): int => resident_firm_open($kinds[$try % 10])) > 0 ? 1 : 0;
    }
    $db->exec("UPDATE `v4_firms` SET `opened` = `opened` - 40 * 86400, `till` = `till` + 60000 WHERE `npc` = 1");
    sim_players();
    uw_roster(time());
    printf("%s residents, %d gangs, %d companies, and players in %d places.\n", number_format((int)$db->value('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1')), $db->value('SELECT COUNT(*) FROM `v4_resident_gangs`'), $db->value('SELECT COUNT(*) FROM `v4_firms` WHERE `npc` = 1'), 6);
}

/** Players where they could be in the way: gangs of their own, in a residents' gang, asking to join one, behind a president, lodging, and at work in a residents' company. */
function sim_players(): void
{
    global $db;
    $p = array_map('intval', array_column($db->all("SELECT `u`.`userid` FROM `users` AS `u` LEFT JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` WHERE `r`.`userid` IS NULL AND `u`.`user_level` = 1 ORDER BY `u`.`userid` LIMIT 12"), 'userid'));
    $big = array_map('intval', array_column($db->all('SELECT `gang` FROM `v4_resident_gangs` ORDER BY `members` DESC, `gang` LIMIT 12'), 'gang'));
    if (count($p) < 12 || count($big) < 12 || (int)$db->value('SELECT COUNT(*) FROM `gangs` WHERE `gangPRESIDENT` IN (?, ?)', [$p[0], $p[3]]) > 0) {
        return;
    }
    foreach ([array_slice($p, 0, 3), array_slice($p, 3, 3)] as $i => $who) {
        $g = $db->insert('gangs', ['gangNAME' => ['The Real People', 'Flesh and Blood'][$i], 'gangPREF' => ['REAL', 'FLSH'][$i], 'gangDESC' => 'Players.', 'gangRESPECT' => 900, 'gangPRESIDENT' => $who[0], 'gangVICEPRES' => $who[1], 'gangCAPACITY' => 20, 'gangMONEY' => 2000000, 'gangCRYSTALS' => 50, 'gangAMENT' => '']);
        $db->insert('v4_gang', ['gang' => $g, 'week' => turf_week()]);
        $db->exec('UPDATE `users` SET `gang` = ?, `daysingang` = 90, `level` = 30, `laston` = ? WHERE `userid` IN (' . implode(', ', $who) . ')', [$g, time()]);
    }
    $db->exec('UPDATE `users` SET `gang` = ?, `daysingang` = 30, `level` = 25 WHERE `userid` = ?', [$big[2], $p[6]]);
    $db->insert('applications', ['appUSER' => $p[7], 'appGANG' => $big[5], 'appTEXT' => 'Hello']);
    if ($db->value("SHOW TABLES LIKE 'v4_king_patrons'") !== null) {
        $db->run('INSERT IGNORE INTO `v4_king_patrons` SET `userid` = ?, `climber` = (SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?), `since` = ?', [$p[8], $big[8], time()]);
    }
    $firm = (int)$db->value("SELECT `id` FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open' ORDER BY `id` LIMIT 1", [], 0);
    $firm > 0 && $db->run('INSERT IGNORE INTO `v4_firm_staff` SET `firm` = ?, `userid` = ?, `post` = ?, `wage` = 100, `since` = ?', [$firm, $p[9], 'hand', time()]);
}

/* ---- what is measured ---- */

/** Everything a player could lose, in one short string for each table. */
function sim_players_hash(): string
{
    global $db;
    static $ids = null, $gangs = null;
    $ids ??= implode(', ', array_map('intval', array_column($db->all('SELECT `u`.`userid` FROM `users` AS `u` LEFT JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` WHERE `r`.`userid` IS NULL'), 'userid')));
    $gangs ??= implode(', ', array_map('intval', array_column($db->all("SELECT `gangID` FROM `gangs` WHERE `gangPRESIDENT` IN ({$ids})"), 'gangID'))) ?: '0';
    return md5(json_encode([$db->all("SELECT * FROM `users` WHERE `userid` IN ({$ids})"), $db->all("SELECT * FROM `userstats` WHERE `userid` IN ({$ids})"), $db->all("SELECT * FROM `gangs` WHERE `gangID` IN ({$gangs})"),
        $db->all("SELECT * FROM `v4_firms` WHERE `owner` IN ({$ids})"), $db->all("SELECT * FROM `v4_firm_staff` WHERE `userid` IN ({$ids})"), $db->all("SELECT * FROM `inventory` WHERE `inv_userid` IN ({$ids}) ORDER BY `inv_id`")], JSON_PARTIAL_OUTPUT_ON_ERROR));
}

/** The money of residents, by where it is. */
function sim_money(): array
{
    global $db;
    return ['kitties' => (int)$db->value('SELECT COALESCE(SUM(`kitty`), 0) FROM `v4_resident_gangs`'), 'vaults' => (int)$db->value('SELECT COALESCE(SUM(`g`.`gangMONEY`), 0) FROM `gangs` AS `g` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `g`.`gangID`'),
        'tills' => (int)$db->value('SELECT COALESCE(SUM(`till`), 0) FROM `v4_firms` WHERE `npc` = 1'), 'pockets' => (int)$db->value('SELECT COALESCE(SUM(`money`), 0) FROM `users` WHERE `user_level` = 0'), 'the bureau' => (int)$db->value('SELECT COALESCE(SUM(`purse`), 0) FROM `v4_uw_cops`')];
}

function sim_line(string $what, array $all, array $q = []): void
{
    if (!$all) {
        return;
    }
    sort($all);
    sort($q);
    $n = count($all);
    $at = fn (array $of, float $p): float => (float)$of[min(count($of) - 1, (int)(count($of) * $p))];
    printf("  %-22s %6d   %6.2f  %6.2f  %7.2f%s   %4d over 25 ms\n", $what, $n, $at($all, 0.5), $at($all, 0.95), end($all), $q ? sprintf('   %4d %4d %4d', $at($q, 0.5), $at($q, 0.95), end($q)) : str_repeat(' ', 17), count(array_filter($all, fn (float $t): bool => $t > 25)));
}

/* ---- people's lives ---- */

function sim_lives(int $secs): void
{
    global $db;
    $mins = intdiv($secs, 60);
    $db->exec('UPDATE `users` SET `jail` = GREATEST(0, CAST(`jail` AS SIGNED) - ?), `hospital` = GREATEST(0, CAST(`hospital` AS SIGNED) - ?) WHERE `user_level` = 0 AND (`jail` > 0 OR `hospital` > 0)', [$mins, $mins]);
    $db->exec('UPDATE `users` SET `energy` = `maxenergy`, `hp` = `maxhp` WHERE `user_level` = 0 AND `gang` > 0 AND `hospital` = 0');
    // a day brings each of them a third of what they can carry, and an open company a tenth of what it takes in an ordinary week
    $db->exec('UPDATE `users` SET `money` = GREATEST(`money`, LEAST(2000 + 60 * `level` * `level`, `money` + (2000 + 60 * `level` * `level`) / 3 * ?)) WHERE `user_level` = 0', [$secs / 86400]);
    foreach ($db->all("SELECT `id` FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open' AND `till` < 400000") as $f) {
        if (($row = firm_get((int)$f['id'])) !== null) {
            $db->exec('UPDATE `v4_firms` SET `till` = `till` + ? WHERE `id` = ?', [(int)(firm_gross($row) * 0.2 * $secs / 86400), $row['id']]);
        }
    }
    foreach (array_keys(resident_gangs_fighting()) as $us) {
        $them = (int)$db->value('SELECT IF(`warDECLARER` = ?, `warDECLARED`, `warDECLARER`) FROM `gangwars` WHERE `warDECLARER` = ? OR `warDECLARED` = ? LIMIT 1', [$us, $us, $us], 0);
        $ours = $db->all('SELECT `userid`, `level` FROM `users` WHERE `gang` = ? AND `user_level` = 0 AND `hospital` + `jail` = 0 ORDER BY RAND() LIMIT 60', [$us]);
        $fights = count($ours) * SIM_HITS * $secs / 86400;
        foreach (array_slice($ours, 0, (int)$fights + (random_int(0, 999) < 1000 * ($fights - (int)$fights) ? 1 : 0)) as $u) {
            $on = $db->row('SELECT `userid`, `location` FROM `users` WHERE `gang` = ? AND `user_level` = 0 AND `hospital` + `jail` = 0 AND `level` <= ? ORDER BY ABS(CAST(`level` AS SIGNED) - ?), RAND() LIMIT 1', [$them, (int)ceil($u['level'] * 1.1), (int)$u['level']]);
            if ($on !== null) {
                $db->exec('UPDATE `users` SET `location` = ? WHERE `userid` = ?', [(int)$on['location'], (int)$u['userid']]);
                resident_quietly(fn () => resident_as($db->row('SELECT * FROM `users` WHERE `userid` = ?', [(int)$u['userid']]), fn () => resident_fight((int)$u['userid'], (int)$on['userid'], ['leave', 'leave', 'hospitalise'][random_int(0, 2)])));
            }
        }
    }
    foreach ($db->all('SELECT `r`.`userid`, `u`.`gang` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 AND (`u`.`gang` > 0 OR `r`.`userid` % 8 = ?)', [intdiv(time(), $secs) % 8]) as $r) {
        $id = (int)$r['userid'];
        if (random_int(1, 100000) > 100000 * SIM_TURNS * $secs / 86400 || ((int)$r['gang'] === 0 && resident_club_wants($id) === '')) {
            continue;
        }
        resident_quietly(fn () => $db->transaction(function () use ($db, $id): void {
            $u = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$id]);
            resident_as($u, fn (): bool => resident_club_turn($db->row('SELECT * FROM `v4_residents` WHERE `userid` = ?', [$id]), $u));
        }));
    }
}

if (isset($o['build'])) {
    sim_build((int)$o['people'], (int)$o['gangs'], (int)$o['firms']);
    exit;
}

/* ---- the days ---- */

if ((int)$db->value('SELECT COUNT(*) FROM `v4_uw_gangs`') === 0) {
    exit("Nobody here is big enough to think. Begin with --build.\n");
}
$db->run('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
$from = max((int)microtime(true), (int)$db->value('SELECT COALESCE(MAX(`at`), 0) FROM `v4_power_log`'), (int)$db->value('SELECT COALESCE(MAX(`at`), 0) FROM `v4_uw_log`')) + 1;
moved_clock_to($from);
$first = ['log' => (int)$db->value('SELECT COALESCE(MAX(`id`), 0) FROM `v4_uw_log`'), 'public' => (int)$db->value('SELECT COALESCE(MAX(`id`), 0) FROM `v4_power_log`')];
$seen = $first['log'];
$ms = $qs = $flow = [];
$held = [];                                // city => [gang, since], and what there was of it
$was = $hash = null;
$m = resident_settings()['marks'];
$start = sim_money();
$harm = $below = 0;
$time = function (string $what, callable $do) use ($db, &$ms, &$qs): mixed {
    $q = $db->num_queries;
    $at = hrtime(true);
    $got = $do();
    $took = (hrtime(true) - $at) / 1e6;
    $key = is_string($got) && $got !== '' ? preg_replace('/^gang:\d+/', 'gang', $got) : $what;
    $ms[$key][] = $took;
    $qs[$key][] = $db->num_queries - $q;
    $db->queries = [];
    return $got;
};
$ticks = (int)round((float)$o['days'] * 86400 / SIM_TICK);
for ($t = 0; $t < $ticks; $t++) {
    $begin = $from + $t * SIM_TICK;
    if ($t % intdiv(SIM_BY, SIM_TICK) === 0) {
        moved_clock_to($begin);
        $db->transaction(fn () => sim_lives(SIM_BY));
    }
    for ($s = 0; $s < 10; $s++) {                                      // each minute of it, as the clock would hand them out
        $now = $begin + $s * 60;
        moved_clock_to($now);
        $GLOBALS['mcc_once'] = [];
        unset($GLOBALS['mcc_resident_fighting'], $GLOBALS['mcc_pact_manners']);
        if ($s % 5 === 0) {
            $db->transaction(function () use (&$m): void {
                resident_gangs_round($m);
                resident_quietly(function () use (&$m): void {
                    big_step($m);
                });
            });
        }
        foreach ($s % 2 === 0 ? ($s % 5 === 0 ? ['under', 'bureau'] : ['under']) : ($s === 5 ? ['bureau'] : []) as $step) {
            uw_gangs(true);
            if ($time("due {$step}", fn (): bool => uw_next($step, $now) !== null)) {
                [$was, $hash] = [sim_money(), sim_players_hash()];
                $did = $time($step, fn (): string => (string)resident_quietly(fn (): string => uw_turn($step)));
                $harm += sim_players_hash() === $hash ? 0 : 1;
                $kind = preg_replace('/^gang:\d+/', 'gang', $did);
                foreach (sim_money() as $where => $is) {
                    if ($is !== $was[$where]) {
                        $flow[$kind][$where] = ($flow[$kind][$where] ?? 0) + $is - $was[$where];
                    }
                }
            }
        }
        if ($s === 0 && $t % 6 === 0) {
            $below += (int)$db->value('SELECT COUNT(*) FROM `v4_resident_gangs` WHERE CAST(`kitty` AS SIGNED) < 0');
            $g = $db->row('SELECT `x`.`gang`, `g`.`gangPRESIDENT` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` WHERE `x`.`members` > 4 ORDER BY RAND() LIMIT 1');
            try {
                $db->transaction(function () use ($time, $g): void {
                    $time('resident_gang_feud', fn (): int => (int)resident_quietly(fn (): bool => resident_gang_feud((int)$g['gang'], (int)$g['gangPRESIDENT'])));
                    throw new DomainException('only to see what it costs');              // their own turn is in the round
                });
            } catch (DomainException) {
            }
        }
        if (isset($o['secrets']) && $s === 0 && $t % 144 === 0) {      // how things stand, once a day
            $holds = uw_holds($now);
            foreach (uw_tops() as $city => [$g, $far, $shops, $n]) {
                ($holds[$city]['covers_all'] ?? 0) > 5 && printf("%5.1f # city %d: %s count for %d, %.2f times the next, with %d shops of %d%s\n", ($now - $from) / 86400, $city, uw_name($g), $n, $far, $shops, $holds[$city]['covers_all'], $holds[$city]['ruled'] ? '. ' . $holds[$city]['name'] . ' have it' : '');
            }
            printf("%5.1f # left alone because of a player: %d of %d. Wars: %d of %d\n", ($now - $from) / 86400, count(array_filter(array_keys(uw_gangs()), fn (int $g): bool => uw_free([$g]) !== null)), count(uw_gangs()), resident_wars(), resident_wars_most());
        }
        foreach (isset($o['quiet']) ? [] : $db->all('SELECT * FROM `v4_uw_log` WHERE `id` > ? ORDER BY `id`', [$seen]) as $l) {
            $seen = (int)$l['id'];
            if ((int)$l['open'] > 0 || isset($o['secrets'])) {
                printf("%5.1f %s %s\n", ($now - $from) / 86400, (int)$l['open'] ?: '-', $l['line']);
            }
        }
    }
}
resident_marks_keep($m);

/* ---- what came of it ---- */

$days = max(0.1, (float)$o['days']);
$say = fn (array $rows, string $k, string $n): string => implode(', ', array_map(fn (array $r): string => "{$r[$k]} {$r[$n]}", $rows)) ?: 'none';
echo "\nWHAT THE CITY WAS TOLD, lines a day\n";
foreach ($db->all("SELECT IF(`kind` = 'under', 'the underworld', 'gangs besides') AS `of`, `weight`, COUNT(*) AS `n` FROM `v4_power_log` WHERE `id` > ? AND `field` = 'gang' GROUP BY 1, 2 ORDER BY 1, 2", [$first['public']]) as $r) {
    printf("  %-16s weight %d  %6.1f\n", $r['of'], $r['weight'], $r['n'] / $days);
}
echo '  the underworld by kind: ', $say($db->all('SELECT `kind`, COUNT(*) AS `n` FROM `v4_uw_log` WHERE `id` > ? AND `open` > 0 GROUP BY `kind` ORDER BY `n` DESC', [$first['log']]), 'kind', 'n'), "\n";
echo '  gangs besides: ', $say($db->all("SELECT `kind`, COUNT(*) AS `n` FROM `v4_power_log` WHERE `id` > ? AND `field` = 'gang' AND `kind` <> 'under' GROUP BY `kind` ORDER BY `n` DESC", [$first['public']]), 'kind', 'n'), "\n";
echo '  and kept to themselves: ', $say($db->all('SELECT `kind`, COUNT(*) AS `n` FROM `v4_uw_log` WHERE `id` > ? AND `open` = 0 GROUP BY `kind` ORDER BY `n` DESC', [$first['log']]), 'kind', 'n'), "\n";
echo "  said more than twice:\n";
foreach ($db->all('SELECT `line`, COUNT(*) AS `n` FROM `v4_uw_log` WHERE `id` > ? AND `open` > 0 GROUP BY `line` HAVING `n` > 2 ORDER BY `n` DESC LIMIT 12', [$first['log']]) as $r) {
    echo "    {$r['n']} x {$r['line']}\n";
}
echo "\nPLANS\n";
foreach ($db->all("SELECT `aim`, SUM(`how` = 'won') AS `won`, SUM(`how` <> 'won' AND `ended` > 0) AS `lost`, SUM(`ended` = 0) AS `on`, ROUND(AVG(IF(`ended` > 0, `ended` - `began`, NULL)) / 86400, 1) AS `days` FROM `v4_uw_plans` WHERE `began` >= ? GROUP BY `aim` ORDER BY `aim`", [$from]) as $r) {
    printf("  %-8s won %3d  not %3d  under way %2d  %s days each\n", $r['aim'], $r['won'], $r['lost'], $r['on'], $r['days'] ?? '-');
}
echo '  how they ended: ', $say($db->all('SELECT `how`, COUNT(*) AS `n` FROM `v4_uw_plans` WHERE `began` >= ? AND `ended` > 0 GROUP BY `how` ORDER BY `n` DESC', [$from]), 'how', 'n'), "\n";
echo "\nTIES: ", $say($db->all('SELECT `kind`, COUNT(*) AS `n` FROM `v4_uw_ties` GROUP BY `kind`'), 'kind', 'n'), '. TABLES: ', $say($db->all("SELECT IF(`ended` = 0, 'laid', `how`) AS `how`, COUNT(*) AS `n` FROM `v4_uw_tables` WHERE `began` >= ? GROUP BY 1", [$from]), 'how', 'n'), "\n";
echo 'WARS: ', $say($db->all('SELECT `state`, COUNT(*) AS `n` FROM `v4_wars` WHERE `started` >= ? GROUP BY `state`', [$from]), 'state', 'n'), "\n";
echo 'CASES: ', $say($db->all("SELECT IF(`ended` = 0, CONCAT('at ', `stage`), `how`) AS `how`, COUNT(*) AS `n` FROM `v4_uw_cases` WHERE `began` >= ? GROUP BY 1", [$from]), 'how', 'n'), '. DETECTIVES: ', $say($db->all('SELECT `state`, COUNT(*) AS `n` FROM `v4_uw_cops` GROUP BY `state`'), 'state', 'n'), "\n";
echo 'CITIES: ', $say($db->all("SELECT `line`, '' AS `n` FROM `v4_uw_log` WHERE `id` > ? AND `kind` IN ('fallen', 'risen', 'city', 'rule') ORDER BY `id`", [$first['log']]), 'line', 'n'), "\n";
echo 'THE BIGGEST: ', $say($db->all('SELECT `members`, `kitty` FROM `v4_resident_gangs` ORDER BY `members` DESC LIMIT 8'), 'members', 'kitty'), '. Gangs: ', $db->value('SELECT COUNT(*) FROM `v4_resident_gangs`'), "\n";
echo 'ROWS: ', implode(', ', array_map(fn (string $t): string => "{$t} " . $db->value("SELECT COUNT(*) FROM `v4_uw_{$t}`"), ['gangs', 'plans', 'ties', 'tables', 'ears', 'wings', 'cops', 'cases', 'log', 'marks'])), "\n";
echo "\nMONEY, and what the turns of the underworld did with it\n";
foreach (sim_money() as $where => $is) {
    printf("  %-12s %16s -> %16s\n", $where, number_format($start[$where]), number_format($is));
}
ksort($flow);
foreach ($flow as $kind => $to) {
    printf("  %-22s %s\n", $kind, implode(', ', array_map(fn (string $k, int $n): string => "{$k} " . ($n > 0 ? '+' : '') . number_format($n), array_keys($to), $to)));
}
echo "\nTURNS                        n   middle     95%    worst   queries: middle 95% worst\n";
ksort($ms);
foreach ($ms as $what => $all) {
    sim_line($what, $all, $qs[$what]);
}
foreach (['under' => '/^(gang|clock:(?!bureau|desk))/', 'bureau' => '/^clock:(bureau|desk)/'] as $step => $is) {
    $keys = preg_grep($is, array_keys($ms));
    $of = array_merge(...array_values(array_intersect_key($ms, array_flip($keys))) ?: [[0.0]]);
    sim_line("ALL OF {$step}", $of, array_merge(...array_values(array_intersect_key($qs, array_flip($keys))) ?: [[0]]));
    printf("  %-22s %.2f on average\n", '', array_sum($of) / count($of));
}
echo "\nA player's row, gang, company or things changed in a turn of the underworld: {$harm} times. A kitty under zero: {$below} times.\n";
$db->run('SET timestamp = DEFAULT');
