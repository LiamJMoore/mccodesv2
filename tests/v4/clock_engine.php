<?php
/**
 * LMCodes: the city's clock, below the pages. tests/v4/clock.py runs this against a fresh game:  php tests/v4/clock_engine.php
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
foreach (['version', 'helpers', 'Ui', 'Art', 'ItemArt', 'CityMap', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress'] as $f) {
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
$failed = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $failed;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : "\n      " . substr((string)json_encode($detail, JSON_PARTIAL_OUTPUT_ON_ERROR), 0, 400)) . "\n";
    $failed += $ok ? 0 : 1;
}
$one = fn (string $sql, array $p = []): int => (int)$db->value($sql, $p, 0);
$user = fn (int $id): array => $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$id]);
$now = time();
$hour = (int)date('G');
$due = fn (): int => $one("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_resident_due'");
$marks = fn (): array => resident_settings()['marks'];
check(resident_timer($now - 60, $now) === MCC_ROUND_TIMER && resident_timer($now - 5, $now) === MCC_ROUND_TIMER && resident_timer($now - 300, $now) === [5000.0, 400] && resident_timer(0, $now) === [5000.0, 400], 'the timer has more to do the longer it has been away, up to five minutes of it');
$log = ini_set('error_log', $trouble = tempnam(sys_get_temp_dir(), 'mcc'));

// every clock of the skyline is wound by clock.php, or is about the player looking at it
$own = ['wire_arrival', 'kin_visit', 'worth_clock', 'look_stay', 'digest_visit'];
$asked = array_filter($GLOBALS['mcc_scene_notes'], fn ($f): bool => !is_string($f) || !str_ends_with($f, '_scene') && $f !== 'insider_sign');
check(array_values(array_diff(array_map(fn ($f): string => is_string($f) ? $f : 'a function without a name', $asked), MCC_SKYLINE_CLOCKS, $own)) === [], 'no clock of the skyline has been forgotten', array_values(array_diff(array_filter($asked, 'is_string'), MCC_SKYLINE_CLOCKS, $own)));
check(array_filter(MCC_SKYLINE_CLOCKS, fn (string $f): bool => !function_exists($f)) === [], 'and none that is gone is still asked');

// arriving, a few a round and inside the time (three tenths of the round: here it is the numbers that count, so a busy machine gets plenty)
$db->exec('UPDATE `users` SET `laston` = 0');
resident_set('resident_target', '60');
resident_marks_keep([]);
check(resident_round(20000.0, 80, true) === 0 && $one('SELECT COUNT(*) FROM `v4_residents`') === 40, 'a new game: forty in the timer\'s first round', $one('SELECT COUNT(*) FROM `v4_residents`'));
resident_marks_keep(['filled' => 1] + $marks());
resident_set('resident_target', '101');
foreach ([1, 2, 3, 4] as $_) {                                              // the first of them has other things to do
    resident_marks_keep(['seen' => [0, 0, $now], 'prices' => $now, 'tidy' => date('Y-m-d'), 'news' => $now, 'move' => $now] + $marks());
    resident_run(200000.0, 0);
}
check($one('SELECT COUNT(*) FROM `v4_residents`') === 101, 'then as many a round as it has time for while many are missing, and never one too many', $one('SELECT COUNT(*) FROM `v4_residents`'));
resident_set('resident_target', '190');
resident_run(0.0, 0);
check($one('SELECT COUNT(*) FROM `v4_residents`') === 101, 'and nobody when there is no time');
resident_set('resident_target', '52');
resident_run(200000.0, 0);
$here = $one('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1');
check($here === 101 - min(49, MCC_RESIDENT_RUSH[2]), 'with many too many they go as fast as they came', $here);
check(resident_move_in(20) === -9 && ($here = $one('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1')) === 52, 'and at a press they stop at the number there should be', $here);
$db->exec('DELETE `r`, `u` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 0');

// who does the round
$db->exec('UPDATE `v4_residents` SET `due` = 1, `starts` = ?', [$hour]);
$db->exec('UPDATE `v4_residents` SET `rival` = 0');
resident_set('engine_resident_due', (string)($now + 30));
check(resident_round(400.0, 5) === 0 && $due() === $now + 30, 'before it is due nobody does it');
resident_set('engine_resident_due', '0');
$n = resident_round(5000.0, 5);
check($n === 5 && abs($due() - time() - MCC_ROUND_AGAIN) <= 1, 'it takes so many turns and no more, and comes back soon when some are left', [$n, $due() - time()]);
check(resident_round(5000.0, 5) === 0, 'a second page at the same moment does nothing');
check(resident_round(5000.0, 5, true) === 5, 'the timer need not wait for it');
$n = resident_round(0.0, 80, true);
check($n === 1, 'one turn at least, however late it is', $n);
$from = time();                           // it is booked as the round begins, and the round may take a while
$n = resident_round(20000.0, 80, true);
check($n === $here - 11 && abs($due() - $from - MCC_ROUND_EVERY) <= 1, 'when all have had theirs it is a minute to the next', [$n, $due() - $from]);
$m = $marks();
check($m['round_turns'] === $n && $m['round_ms'] > 0 && array_sum($m['round_tens']) === $here && $m['filled'] === 1, 'what it did is noted, and the other marks are as they were', $m);
$db->exec('UPDATE `v4_residents` SET `due` = 1');
resident_set('resident_paused', '1');
check(resident_round(400.0, 5, true) === 0 && $due() > time() + 50, 'paused, it is booked all the same, so that nobody comes to look every second');
resident_set('resident_paused', '0');
$other = new mysqli($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$other->query("SELECT GET_LOCK(CONCAT('mcc_residents', '_', LEFT(MD5(DATABASE()), 16)), 0)")->fetch_all();
check(resident_round(400.0, 5, true) === 0, 'and while another is at it, this one leaves it alone');
$other->close();
// the one before is done between this one's first look and its turn at the lock: what it wrote is not written over
$mine = $db;
$db = new class extends database {
    public ?Closure $before = null;
    public function run(string $sql, array $params = []): mysqli_result|bool
    {
        if ($this->before !== null && str_contains($sql, 'GET_LOCK') && str_contains($sql, 'mcc_residents')) {
            [$do, $this->before] = [$this->before, null];
            $do();
        }
        return parent::run($sql, $params);
    }
};
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
$db->before = function (): void {
    resident_marks_keep(['fell' => 12345] + resident_settings()['marks']);
};
resident_marks_keep(['seen' => [0, 0, 0]] + $marks());                  // something this one has to write down
resident_run(400.0, 1);
check(($marks()['fell'] ?? 0) === 12345, 'a round that ended a moment ago is not forgotten', $marks());
$db = $mine;

// the page's own player has no part in it
[$ir, $userid, $GLOBALS['mcc_loan_share']] = [$user(2), 2, 2];
$seen = [];
resident_house_step('look', 1, function () use (&$seen): void {
    $seen = [isset($GLOBALS['ir']), isset($GLOBALS['userid']), isset($GLOBALS['mcc_ledger_page']), isset($GLOBALS['mcc_loan_share'])];
});
resident_run(20000.0, 1);
unset($GLOBALS['mcc_resident_steps']['look']);
check($seen === [false, false, false, false] && $userid === 2 && (int)$ir['userid'] === 2 && $GLOBALS['mcc_loan_share'] === 2, 'the player whose page it follows is put aside, and put back', $seen);
$GLOBALS['mcc_loan_share'] = 0;

// bed
$ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` ORDER BY `userid`'), 'userid'));
$db->exec('DELETE FROM `v3_travel`');
$db->exec('UPDATE `users` SET `new_events` = 0, `hospital` = 0, `jail` = 0 WHERE `user_level` = 0');
$db->exec("UPDATE `v4_residents` SET `due` = 1, `doing` = 'work'");
foreach (range(0, 23) as $h) {
    $db->exec('UPDATE `v4_residents` SET `starts` = ? WHERE `userid` = ?', [$h, $ids[$h]]);
}
$db->exec('UPDATE `v4_residents` SET `starts` = ? WHERE `userid` IN (?, ?)', [($hour + 3) % 24, $ids[30], $ids[31]]);
$db->insert('v3_travel', ['userid' => $ids[30], 'dest' => 2, 'left_at' => $now, 'arrives' => $now + 500]);
$db->exec('UPDATE `users` SET `new_events` = 1 WHERE `userid` = ?', [$ids[31]]);
$db->exec('UPDATE `v4_residents` SET `starts` = ? WHERE `userid` NOT IN (' . implode(', ', [...array_slice($ids, 0, 24), $ids[30], $ids[31]]) . ')', [$hour]);
resident_quietly(resident_bedtime(...));
$wrong = [];
foreach ($db->all('SELECT * FROM `v4_residents`') as $r) {
    $awake = resident_awake((int)$r['starts']);
    if (in_array((int)$r['userid'], [$ids[30], $ids[31]], true) || $awake) {
        if ((int)$r['due'] !== 1) {
            $wrong[] = $r;
        }
    } elseif ($r['doing'] !== 'rest' || !resident_awake((int)$r['starts'], (int)$r['due']) || (int)date('G', (int)$r['due']) !== (int)$r['starts'] || (int)$r['due'] < time() || (int)$r['due'] > time() + 10 * 3600) {
        $wrong[] = $r;
    }
}
check($wrong === [] && $one('SELECT COUNT(*) FROM `v4_residents` WHERE `due` > 1') === 9, 'whoever is up too late goes to bed until their own first hour, whatever hour that is; not on a train, nor with something on their mind', $wrong);
resident_turn($ids[31]);
$r = $db->row('SELECT * FROM `v4_residents` WHERE `userid` = ?', [$ids[31]]);
check((int)date('G', (int)$r['due']) === (int)$r['starts'] && $one('SELECT `new_events` FROM `users` WHERE `userid` = ?', [$ids[31]]) === 0, 'who then follows, once they have thought about it', $r);

// the more there are, the longer between turns
$GLOBALS['mcc_resident_crowd'] = MCC_RESIDENT_CROWD[0] + 1;
$long = min(array_map(fn (): int => resident_gap(), range(1, 50)));
unset($GLOBALS['mcc_resident_crowd']);
check($long >= 2700 && max(array_map(fn (): int => resident_gap(), range(1, 50))) <= 3600, 'a crowd takes its turns further apart');

// old fights
$db->exec('DELETE FROM `attacklogs`');
$fight = fn (int $a, int $b, int $ago): int => $db->insert('attacklogs', ['attacker' => $a, 'attacked' => $b, 'result' => 'won', 'time' => time() - $ago, 'stole' => 0, 'attacklog' => '']);
$keep = [$fight($ids[0], 2, 40 * 86400), $fight(2, $ids[0], 40 * 86400), $fight(2, 3, 40 * 86400), $fight($ids[0], $ids[1], 13 * 86400)];
$fight($ids[0], $ids[1], 15 * 86400);
$fight($ids[1], $ids[0], 400 * 86400);
$m = [];
$GLOBALS['mcc_resident_steps']['logs']['do']($m);
check(array_map('intval', array_column($db->all('SELECT `log_id` FROM `attacklogs` ORDER BY `log_id`'), 'log_id')) === $keep && abs($m['logs'] - time() + MCC_LOGS_KEEP) <= 2, 'old fights between residents are forgotten, and none with a player in it', $m);

// years of players' fights: a slice of them at a time, and none held
$rows = implode(', ', array_map(fn (int $i): string => '(1, 2, \'won\', ' . (time() - 100 * 86400 + intdiv($i, 3)) . ", 0, '')", range(1, 3 * MCC_LOGS_SLICE)));
$db->exec("INSERT INTO `attacklogs` (`attacker`, `attacked`, `result`, `time`, `stole`, `attacklog`) VALUES {$rows}");
$gone = $fight($ids[0], $ids[1], 100 * 86400 - 5);
$last = $fight($ids[0], $ids[1], 20 * 86400);
$m = [];
$GLOBALS['mcc_resident_steps']['logs']['do']($m);
$there = fn (int $id): bool => $db->value('SELECT 1 FROM `attacklogs` WHERE `log_id` = ?', [$id]) !== null;
$one_go = $m['logs'] < time() - 99 * 86400 && !$there($gone) && $there($last);
for ($i = 0; $i < 9; $i++) {
    $GLOBALS['mcc_resident_steps']['logs']['do']($m);
}
check($one_go && !$there($last) && $one('SELECT COUNT(*) FROM `attacklogs` WHERE `attacker` = 1') >= 3 * MCC_LOGS_SLICE, 'a long book of old fights is gone through a slice at a time, to the end', $m);

// a player who has left is left alone
$db->exec('DELETE FROM `attacklogs`');
$db->exec('DELETE FROM `v3_travel`');
$set_up = function (int $ago, int $level = 10) use ($db, $ids, $hour): void {
    $db->exec("UPDATE `v4_residents` SET `due` = 1, `starts` = ?, `temper` = 'hot', `trade` = 'boxer', `rival` = 0", [$hour]);
    $db->exec('UPDATE `users` SET `level` = 10, `maxhp` = 550, `hp` = 550, `energy` = 30, `maxenergy` = 30, `hospital` = 0, `jail` = 0, `location` = 1, `gang` = 0, `equip_primary` = 0, `equip_armor` = 0, `exp` = 0 WHERE `userid` = 2 OR `user_level` = 0');
    $db->exec('UPDATE `userstats` SET `strength` = 300, `agility` = 300, `guard` = 300');
    $db->exec('UPDATE `users` SET `laston` = ?, `signedup` = ?, `money` = 5000, `level` = ? WHERE `userid` = 2', [time() - $ago, time() - 30 * 86400, $level]);
    $db->exec('DELETE FROM `v4_fair`');
    $db->exec('DELETE FROM `v4_resident_bonds`');
    foreach ($ids as $id) {
        $db->insert('v4_resident_bonds', ['resident' => $id, 'userid' => 2, 'standing' => -9, 'note' => 'mugged', 'revenge' => time() - 60, 'at' => time()]);
    }
};
$hit = fn (): int => $one('SELECT COUNT(*) FROM `attacklogs` WHERE `attacked` = 2');
$turns = 0;
foreach ([1, 2, 3, 4] as $_) {
    $set_up(960);
    $turns += resident_run(20000.0, 100);
}
check($turns >= 4 * 40 && $hit() === 0, "a player who left sixteen minutes ago is never attacked, though all of them mean to ({$turns} turns)", $hit());
$set_up(60);
resident_run(20000.0, 100);
check($hit() === 1, 'one who is still there is, and by one of them only', $hit());
$short = 0;
for ($i = 0; $i < 12; $i++) {
    $set_up(60, 9);
    resident_run(20000.0, 100);
    $short += 5000 - (int)$user(2)['money'];
}
check($hit() >= 8 && $short === 0, 'below level ten they take nothing from whoever they beat', [$hit(), $short]);
check($one("SELECT COUNT(*) FROM `attacklogs` AS `l` INNER JOIN `v4_residents` AS `a` ON `a`.`userid` = `l`.`attacker` INNER JOIN `v4_residents` AS `b` ON `b`.`userid` = `l`.`attacked` WHERE `l`.`attacklog` <> ''") === 0, 'how a fight between two of them went, blow by blow, is not kept');

// moved in from the staff page: each on their own, so that nobody waits for the lot
resident_set('resident_target', '60');
check(resident_move_in(5) === 5 && $one('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1') === 57, 'five at a press');
ini_set('error_log', (string)$log);
$said = (string)file_get_contents($trouble);
unlink($trouble);
check($said === '', 'and nothing went wrong behind it', $said);
echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
