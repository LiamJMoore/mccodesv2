<?php
/**
 * LMCodes: what the engine sets of The Hand share: a game to work in, check(), $one, $undone, $players and $same. Not a set of its own.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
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
/** The game's database, which can write down what it is asked, values and all. */
class Watched extends database
{
    public ?array $seen = null;
    public int $at_lock = 0;

    public function run(string $sql, array $params = []): mysqli_result|bool
    {
        if ($this->seen !== null) {
            $this->seen[$sql] = $params;
        }
        return parent::run($sql, $params);
    }
}
$db = new Watched();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
schema_upgrade();
$set = array_column($db->all('SELECT `conf_name`, `conf_value` FROM `settings`'), 'conf_value', 'conf_name');
$ir = $db->row('SELECT * FROM `users` WHERE `userid` = 1');
$userid = 1;
$failed = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $failed;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : "\n      " . substr((string)json_encode($detail, JSON_PARTIAL_OUTPUT_ON_ERROR), 0, 700)) . "\n";
    $failed += $ok ? 0 : 1;
}
$one = fn (string $sql, array $p = []): int => (int)$db->value($sql, $p, 0);
$errors = tempnam(sys_get_temp_dir(), 'har');
ini_set('error_log', $errors);
$GLOBALS['mcc_db_throw'] = true;                         // as in resident_quietly()

/** Do something, look at what came of it, and have it undone. */
$undone = function (callable $do) use ($db): mixed {
    $out = null;
    try {
        $db->transaction(function () use ($do, &$out): void {
            $out = $do();
            throw new DomainException('undone');
        });
    } catch (DomainException) {
    }
    harrow(true);
    return $out;
};

/*
 * A city of our own: 320 residents in $ids, all of level 45 but $ids[100] to [109] (level 2). [0]-[159] live in city 1, [160]-[239] in 2, [240]-[299] in 3, [300]-[319] in 4.
 * Gangs of eight residents, the first two of each its president and vice: $A [0], $B [8], $E [16] in city 1, $C [160] in 2, $D [240] in 3. $F [24] too, with player 1 in it. $ours is player 3's.
 * Companies of residents: $F1 to $F4, owned by $ids[40], [41], [42], [190]. $mine is player 2's, and employs $ids[48]. Dons: $ids[60] of 1, [170] of 2, player 4 of 3, [311] of 4.
 * $club(name, city, from, size, n) and $don(city, who, party) make more. The rest of $ids are nobody in particular.
 */
echo "# a city of our own\n";
$db->exec("UPDATE `settings` SET `conf_value` = '320' WHERE `conf_name` = 'resident_target'");
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
resident_move_in(320);
$ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
$theirs = '`userid` IN (SELECT `userid` FROM `v4_residents`)';
$db->exec("UPDATE `users` SET `level` = 45, `money` = 40000, `jail` = 0, `hospital` = 0, `gang` = 0, `location` = 1, `maxhp` = 1000, `hp` = 1000, `energy` = `maxenergy` WHERE `user_level` = 0 AND {$theirs}");
$db->exec('UPDATE `v4_residents` SET `home` = 1, `rival` = 0');
$db->exec('UPDATE `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` SET `r`.`home` = 2, `u`.`location` = 2 WHERE `r`.`userid` IN (' . implode(',', array_slice($ids, 160, 80)) . ')');
$db->exec('UPDATE `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` SET `r`.`home` = 3, `u`.`location` = 3 WHERE `r`.`userid` IN (' . implode(',', array_slice($ids, 240, 60)) . ')');
$db->exec('UPDATE `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` SET `r`.`home` = 4, `u`.`location` = 4 WHERE `r`.`userid` IN (' . implode(',', array_slice($ids, 300, 20)) . ')');
$db->exec('UPDATE `users` SET `level` = 2 WHERE `userid` IN (' . implode(',', array_slice($ids, 100, 10)) . ')');
$club = function (string $n, int $city, int $from, int $size, int $i) use ($db, $ids): int {
    $who = array_slice($ids, $from, $size);
    $g = $db->insert('gangs', ['gangNAME' => "The {$n} Boys (residents)", 'gangPREF' => $n[0], 'gangDESC' => '', 'gangRESPECT' => 200, 'gangPRESIDENT' => $who[0], 'gangVICEPRES' => $who[1], 'gangCAPACITY' => 20, 'gangAMENT' => '', 'gangMONEY' => 60000]);
    $db->insert('v4_gang', ['gang' => $g, 'week' => turf_week()]);
    $db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` IN (' . implode(',', $who) . ')', [$g]);
    $db->insert('v4_resident_gangs', ['gang' => $g, 'charter' => 'test' . $i, 'city' => $city, 'made' => time() - 30 * 86400, 'feud' => time() + 9 * 86400, 'size' => 6, 'members' => $size, 'near' => 45, 'due' => time() + 9 * 86400]);
    return $g;
};
$A = $club('Alder', 1, 0, 8, 0);
$B = $club('Birch', 1, 8, 8, 1);
$C = $club('Cedar', 2, 160, 8, 2);
$D = $club('Damson', 3, 240, 8, 3);
$E = $club('Elm', 1, 16, 8, 4);
$F = $club('Fir', 1, 24, 8, 5);
firm_world();
$shops = [];
foreach (['garage', 'laundry', 'press', 'garage'] as $i => $kind) {
    $owner = $i === 3 ? $ids[190] : $ids[40 + $i];
    $db->exec('UPDATE `users` SET `money` = 5000000 WHERE `userid` = ?', [$owner]);
    $f = firm_open($owner, $kind, ['Finch', 'Wren', 'Robin', 'Owl'][$i] . ' ' . ucfirst($kind));
    $db->exec("UPDATE `v4_firms` SET `npc` = 1, `city` = ?, `till` = 900000, `opened` = ?, `name` = CONCAT(`name`, ' (resident)') WHERE `id` = ?", [$i === 3 ? 2 : 1, time() - 20 * 86400, $f['id']]);
    $shops[] = (int)$f['id'];
}
[$F1, $F2, $F3, $F4] = $shops;
foreach ([44, 45, 46, 47] as $i) {
    $db->insert('v4_firm_staff', ['firm' => $F1, 'userid' => $ids[$i], 'post' => array_key_first(MCC_FIRMS['garage']['posts']), 'wage' => 500, 'since' => time() - 90000]);
}
// players: one in the wet city with a company and a resident on its books, one with a gang, one who is Don of the third city, one in a gang of residents
$db->exec('UPDATE `users` SET `level` = 40, `money` = 9000000, `location` = 1, `energy` = `maxenergy`, `jail` = 0, `hospital` = 0, `gang` = 0 WHERE `userid` IN (1, 2, 3, 4)');
$mine = firm_open(2, 'garage', 'Honest Motors');
$db->exec('UPDATE `v4_firms` SET `till` = 900000, `city` = 1, `opened` = ? WHERE `id` = ?', [time() - 20 * 86400, $mine['id']]);
$db->insert('v4_firm_staff', ['firm' => $mine['id'], 'userid' => $ids[48], 'post' => array_key_first(MCC_FIRMS['garage']['posts']), 'wage' => 500, 'since' => time() - 90000]);
$ours = $db->insert('gangs', ['gangNAME' => 'The Real Ones', 'gangPREF' => 'R', 'gangDESC' => '', 'gangRESPECT' => 200, 'gangPRESIDENT' => 3, 'gangVICEPRES' => 3, 'gangCAPACITY' => 15, 'gangAMENT' => '', 'gangMONEY' => 777777]);
$db->insert('v4_gang', ['gang' => $ours, 'week' => turf_week()]);
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 3', [$ours]);
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 1', [$F]);                   // the Fir Boys have a player among them
$don = function (int $city, int $who, string $party, string $policy = 'blind') use ($db): void {
    $db->run("INSERT INTO `v4_hall_terms` (`city`, `week`, `userid`, `promise`, `policy`, `soul`, `party`, `score`, `outof`) VALUES (?, ?, ?, ?, ?, '', ?, 50, 100) ON DUPLICATE KEY UPDATE `userid` = VALUES(`userid`), `policy` = VALUES(`policy`), `promise` = VALUES(`promise`), `party` = VALUES(`party`), `ousted` = 0, `soul` = ''",
        [$city, turf_week(), $who, $policy, $policy, $party]);
    hall_state(true);
};
$temper = fn (int $id, string $t): int => $db->exec('UPDATE `v4_residents` SET `temper` = ? WHERE `userid` = ?', [$t, $id]);
[$kindDon, $hardDon, $wetDon, $fourth] = [$ids[170], $ids[310], $ids[60], $ids[311]];
$temper($kindDon, 'kind');
$temper($hardDon, 'hot');
$temper($wetDon, 'cold');
$don(1, $wetDon, 'rate');
$don(2, $kindDon, 'lamp', 'amnesty');
$don(3, 4, '');
$don(4, $hardDon, 'gate', 'curfew');
$db->exec('UPDATE `v4_harrow` SET `vault` = 1000000000, `day_spent` = 0 WHERE `id` = 1');
harrow(true);

/** The story engine, as often as it wants to at one moment. */
$turn = function (int $now, int $most = 200): int {
    $m = [];
    for ($i = 0; $i < $most && god_step($m, $now, 1000.0) > 0; $i++);
    return $i;
};
/** Days of a story, an hour at a time, until it is over. */
$days = function (int $act, int $from, int $n = 15) use ($turn): int {
    for ($t = $from; $t < $from + $n * 86400 && god_get($act)['ended'] === 0; $t += 3600) {
        $turn($t);
    }
    return $t;
};
/** Anything the public can read since $at that gives the game away. */
$told = function (int $at) use ($db): array {
    $all = [...array_column($db->all('SELECT `text` FROM `v4_resident_news` WHERE `at` >= ?', [$at]), 'text'), ...array_column($db->all('SELECT `line` FROM `v4_power_log` WHERE `at` >= ?', [$at]), 'line'), ...array_column($db->all('SELECT `text` FROM `v4_life_lines` WHERE `at` >= ?', [$at]), 'text')];
    return array_values(preg_grep('/\b(staff|administrator|admin|the hand|god|chosen|player)\b/i', $all));
};
/** Everything the players have, seats and shares and people included. */
$players = fn (): array => ['users' => $db->all('SELECT * FROM `users` WHERE `user_level` <> 0 ORDER BY `userid`'), 'bags' => $db->all('SELECT * FROM `inventory` WHERE `inv_userid` IN (SELECT `userid` FROM `users` WHERE `user_level` <> 0) ORDER BY `inv_id`'),
    'stats' => $db->all('SELECT * FROM `userstats` WHERE `userid` IN (SELECT `userid` FROM `users` WHERE `user_level` <> 0) ORDER BY `userid`'), 'firms' => $db->all('SELECT * FROM `v4_firms` WHERE `npc` = 0 ORDER BY `id`'),
    'jobs' => $db->all('SELECT * FROM `v4_firm_staff` WHERE `userid` IN (SELECT `userid` FROM `users` WHERE `user_level` <> 0) ORDER BY `userid`'), 'gangs' => $db->all('SELECT * FROM `gangs` WHERE `gangID` NOT IN (SELECT `gang` FROM `v4_resident_gangs`) ORDER BY `gangID`'),
    'dons' => $db->all('SELECT * FROM `v4_hall_terms` WHERE `userid` IN (SELECT `userid` FROM `users` WHERE `user_level` <> 0) ORDER BY `week`, `city`'), 'word' => $db->all('SELECT * FROM `v4_king_patrons` ORDER BY `userid`'),
    'ledger' => $db->value('SELECT COUNT(*) FROM `v3_ledger` WHERE `userid` IN (SELECT `userid` FROM `users` WHERE `user_level` <> 0)')];
$before = $players();
$same = function (string $when) use ($players, &$before): void {
    $now = $players();
    check($now === $before, "{$when}: no player has lost or gained a thing", array_keys(array_filter($now, fn (mixed $v, string $k): bool => $v !== $before[$k], ARRAY_FILTER_USE_BOTH)));
};
