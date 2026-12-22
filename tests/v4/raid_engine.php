<?php
/** The parts of the great events that no page shows directly: the clock, the sums and the books. Run by tests/v4/raid.py. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
foreach (['version', 'helpers', 'Ui', 'Art', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress'] as $f) {
    require "engine/{$f}.php";
}
foreach (glob('engine/mods/*.php') as $f) {
    require_once $f;
}
require 'global_func.php';
include 'config.php';
require "class/class_db_{$_CONFIG['driver']}.php";
$db = new database();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
$set = array_column($db->all('SELECT `conf_name`, `conf_value` FROM `settings`'), 'conf_value', 'conf_name');
$bad = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok ? '' : "\n      " . json_encode($detail)) . "\n";
    $bad += $ok ? 0 : 1;
}

// ---- the books
$wrong = [];
foreach (crisis_book() as $key => $c) {
    foreach ([1, 2, 'a', 'b'] as $p) {
        $kinds = [];
        foreach ($c['phases'][$p][2] as $f) {
            array_push($kinds, $f[4][0], $f[5][0]);
            if ($f[1] < 30 || $f[1] > 770 || $f[2] < 30 || $f[2] > 430) {
                $wrong[] = "{$key} {$p} {$f[0]} is off the map";
            }
        }
        sort($kinds);
        $all = array_keys(MCC_CRISIS_KINDS);
        sort($all);
        if ($kinds !== $all) {
            $wrong[] = "{$key} {$p} has not one job of each kind";
        }
    }
    foreach (['a', 'b', 'hard', 'lost'] as $e) {
        if (count($c['ends'][$e]) !== 5 || !$c['ends'][$e][2]) {
            $wrong[] = "{$key} ending {$e} leaves nothing behind";
        }
        $svg = crisis_map($key, ['ending' => $e, 'phase' => 3, 'branch' => 'a', 'good' => 1.0]);
        if (@simplexml_load_string($svg) === false) {
            $wrong[] = "{$key} {$e} is not a sound drawing";
        }
    }
    foreach ([[1, ''], [2, ''], [3, 'a'], [3, 'b']] as [$p, $b]) {
        if (@simplexml_load_string(crisis_map($key, ['phase' => $p, 'branch' => $b, 'good' => .4])) === false) {
            $wrong[] = "{$key} {$p}{$b} is not a sound drawing";
        }
    }
    if (@simplexml_load_string(crisis_keep_svg($key, 'a')) === false) {
        $wrong[] = "{$key} has no keepsake";
    }
}
check(count(crisis_book()) >= 8 && !$wrong, 'every crisis has its map, its jobs of all six kinds in every act, four endings that leave a mark, and a keepsake', $wrong);

// ---- the sums
check(crisis_turnout(1) === 1.0 && crisis_need(3, 1, 1.0) > crisis_need(1, 1, 1.0) && crisis_need(300, 1, 1.0) > 20 * crisis_need(3, 1, 1.0) && crisis_need(300, 1, 1.0) < 100 * crisis_need(3, 1, 1.0),
    'three hundred have to do far more than three, but less each', [crisis_need(1, 1, 1.0), crisis_need(3, 1, 1.0), crisis_need(300, 1, 1.0)]);
check(crisis_learn(1.0, 1.0, .4) > 1 && crisis_learn(1.0, .3, 1.0) < 1 && crisis_learn(5.0, 1.0, .1) === 5.0 && crisis_learn(.35, 0.0, 1.0) === .35, 'an act that went easily makes the next one harder, and the other way about, within limits');
check(crisis_verdict([1 => 3, 2 => 3, 3 => 3], 'b') === 'b' && crisis_verdict([1 => 2, 2 => 2, 3 => 2], 'a') === 'a' && crisis_verdict([1 => 0, 2 => 0, 3 => 3], 'a') === 'hard' && crisis_verdict([1 => 3, 2 => 3, 3 => 0], 'a') === 'hard' && crisis_verdict([1 => 1, 2 => 1, 3 => 1], 'a') === 'lost' && crisis_verdict([1 => 0, 2 => 0, 3 => 0], 'a') === 'lost',
    'what was held decides the ending, and the last act counts double');
$share = fn (int $e, string $end = 'a'): int => crisis_share($e, 20, $end)['money'];
check($share(0) === 0 && $share(23) < $share(24) && $share(24) < $share(160) && $share(160) === $share(9999) && $share(160, 'lost') < $share(160, 'hard') && $share(160, 'hard') < $share(160) && crisis_share(23, 20, 'a')['crystals'] === 0 && crisis_share(24, 20, 'a')['crystals'] === 6 && $share(160) <= days_work(20) / 2,
    'shares go by effort up to a whole one, never more than half a day\'s work');

// ---- the calendar
$fails = [];
for ($i = 0; $i < 40; $i++) {
    $after = time() + $i * 86400 * 3;
    $at = crisis_when($after);
    if ($at < $after || crisis_clash($at, $at + crisis_length()) !== '') {
        $fails[] = date('c', $at);
    }
    for ($d = $at; $d <= $at + crisis_length(); $d += 3600) {
        if (in_array((int)date('j', $d), [1, 11, 21], true)) {
            $fails[] = date('c', $d);
            break;
        }
    }
}
check(!$fails, 'one never runs across the 1st, 11th or 21st, whenever it is looked for', $fails);
$free = crisis_when(time() + 86400);
$id = $db->insert('v4_contests', ['name' => 'raid test', 'words' => '', 'stat' => 'crimes', 'starts' => $free + 3600, 'ends' => $free + 7200, 'prizes' => '[]', 'made_by' => 1, 'made_at' => time()]);
if (function_exists('contest_keep')) {
    contest_keep();
}
$set = array_column($db->all('SELECT `conf_name`, `conf_value` FROM `settings`'), 'conf_value', 'conf_name') + $set;
check(crisis_clash($free, $free + crisis_length()) === 'a contest is on', 'nor over a contest', crisis_clash($free, $free + crisis_length()));
$db->exec('DELETE FROM `v4_contests` WHERE `id` = ?', [$id]);
if (function_exists('contest_keep')) {
    contest_keep();
}

// ---- a whole one, by the clock, in a database left as it was found
foreach (['v4_crises', 'v4_crisis_fronts', 'v4_crisis_help', 'v4_crisis_log', 'v4_crisis_watch'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}
foreach (['engine_crisis' => '', 'engine_crisis_scars' => '', 'engine_crisis_next' => '', 'engine_crisis_due' => '0', 'engine_crisis_auto' => '1'] as $k => $v) {
    crisis_setting($k, $v);
}
$told = [];
crisis_listen(function (string $what) use (&$told): void {
    $told[] = $what;
});
$run = function (int $now) use ($db): void {
    for ($i = 0; $i < 12 && crisis_tick($now); $i++) {
        if ((int)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_crisis_due'") > $now) {
            break;
        }
    }
};
$now = time();
$run($now);
$next = crisis_coming();
check($next !== null && $next['at'] >= $now + 3 * 86400 && !$next['told'] && crisis_on() === null, 'the first one is lined up by itself, days ahead', $next);
$quiet = (int)$set['engine_crisis_due'];
check(!crisis_tick($now + 5) && $quiet > $now, 'and until then nothing is done at all');
$run($next['at'] - MCC_CRISIS_RUMOUR + 5);
check(crisis_coming()['told'] && (int)$db->value("SELECT COUNT(*) FROM `v4_wire` WHERE `text` = ?", [$next['rumour']]) === 1, 'a rumour goes round first, once');
$at = $next['at'] + 5;
$db->exec('INSERT INTO `v4_crisis_watch` (`userid`, `day`, `what`, `points`, `used`) VALUES (2, ?, ?, 10, 0), (3, ?, ?, 6, 0)', [date('Y-m-d'), 'goods', date('Y-m-d'), 'watch']);
$db->exec('UPDATE `users` SET `laston` = ?', [$at]);
$run($at);
$on = crisis_on();
check($on !== null && $on['what'] === $next['what'] && $on['phase'] === 1 && $told === ['start'] && crisis_coming() === null, 'then it begins, on its day', $on);
check((int)$db->value('SELECT SUM(`done`) FROM `v4_crisis_fronts` WHERE `crisis` = ?', [$on['id']]) > 0 && (int)crisis_mine($on['id'], 2)['effort'] === 10 && (int)$db->value('SELECT COUNT(*) FROM `v4_crisis_watch` WHERE `used` = 0') === 0, 'with what was laid by, and the names of those who did');
check(is_string(crisis_start('flood')), 'and a second cannot start on top of it');
$run($at + MCC_CRISIS_BEAT + 5);
$moved = $db->all('SELECT `front`, `need`, `moved` FROM `v4_crisis_fronts` WHERE `crisis` = ? AND `moved` <> 0', [$on['id']]);
check(count($moved) === 1 && (int)$moved[0]['moved'] > 0, 'left alone, the worst front gets worse', $moved);
$fill = function (int $front, int $userid, int $now, int $job = 0) use ($db): array {
    return $db->transaction(function () use ($db, $front, $userid, $now, $job): array {
        $c = crisis_lock(crisis_on()['id']);
        $f = crisis_fronts((int)$c['id'], (int)$c['phase'], true)[$front];
        return crisis_put($c, $userid, 'fight', $f['need'] - $f['done'], $front, $job, $now);
    });
};
$t = $at + MCC_CRISIS_BEAT + 60;
$r = [$fill(1, 2, $t), $fill(2, 3, $t), $fill(3, 4, $t)];
check($r[0]['held'] && !$r[1]['all'] && $r[2]['all'] && crisis_on()['ends'] === $at + (int)(MCC_CRISIS_EARLY * MCC_CRISIS_HOURS[1] * 3600), 'when all three are held it moves on early, but not at once', [$r, crisis_on()]);
$run(crisis_on()['ends'] + 1);
check(crisis_on()['phase'] === 2 && $told === ['start', 'phase'], 'the second act opens');
$t = crisis_on()['ends'] - 60;
$fill(1, 2, $t, 1);
$fill(2, 2, $t, 1);
$db->exec("UPDATE `v4_crisis_help` SET `vote` = 'b' WHERE `crisis` = ?", [$on['id']]);
$run(crisis_on()['ends'] + 1);
check(crisis_on()['phase'] === 3 && crisis_on()['branch'] === 'b', 'and it turns the way the city went', crisis_on());
$t = crisis_on()['ends'] - 60;
$fill(1, 2, $t);
$fill(3, 4, $t);
$db->exec("INSERT INTO `v4_crisis_help` (`crisis`, `userid`, `effort`) VALUES (?, 1, 5)", [$on['id']]);
$before = array_column($db->all('SELECT `userid`, `money`, `crystals` FROM `users`'), null, 'userid');
$end = crisis_on()['ends'] + 1;
$run($end);
$run($end + 120);
$c = $db->row('SELECT * FROM `v4_crises` WHERE `id` = ?', [$on['id']]);
check($c['status'] === 'over' && $c['ending'] === 'b' && (int)$c['paid'] === 1 && $told === ['start', 'phase', 'phase', 'end'] && crisis_on() === null, 'seven fronts held of nine is a win, on that side', $c);
$after = array_column($db->all('SELECT `userid`, `money`, `crystals` FROM `users`'), null, 'userid');
$ok = true;
foreach ($db->all('SELECT * FROM `v4_crisis_help` WHERE `crisis` = ?', [$on['id']]) as $h) {
    $u = (int)$h['userid'];
    $ok = $ok && (int)$h['paid'] === 1 && (int)$h['money'] > 0 && $after[$u]['money'] - $before[$u]['money'] === (int)$h['money'] && $after[$u]['crystals'] - $before[$u]['crystals'] === (int)$h['crystals']
        && (int)$db->value("SELECT COUNT(*) FROM `v3_ledger` WHERE `userid` = ? AND `page` = 'crisis.php' AND `wallet` = 'money' AND `delta` = ?", [$u, $h['money']]) === 1;
}
check($ok && crisis_pay((int)$c['id']) && array_column($db->all('SELECT `userid`, `money` FROM `users`'), 'money', 'userid') == array_map(fn (array $r) => $r['money'], $after), 'everybody is paid their share once, it is in the ledger, and asking again pays nothing', [$before, $after]);
$scar = crisis_scars($end)[0] ?? null;
$kind = array_key_first($scar['does'] ?? ['x' => 0]);
check($scar !== null && $scar['ending'] === 'b' && crisis_scars($end + MCC_CRISIS_SCAR_DAYS * 86400 + 5) === [] && crisis_bonus(2, $kind) === $scar['does'][$kind], 'the city is changed for three weeks, and then it is not', $scar);
check(str_contains(crisis_shelf(2), 'cr-keep') && crisis_shelf(1) === '', 'a keepsake for who was there, and none for who only looked in');
$next = crisis_coming();
check($next !== null && $next['at'] >= $end + MCC_CRISIS_REST * 86400 - 86400 && $next['what'] !== $on['what'], 'and the next is another one, a week off at the least', $next);

// a hundred and eighty helpers are paid in turns, and nobody is left out
$id = $db->insert('v4_crises', ['what' => 'flood', 'status' => 'over', 'ending' => 'lost', 'phase' => 3, 'branch' => 'a', 'began' => $now, 'phase_began' => $now, 'phase_ends' => $now, 'closed_at' => $now]);
$db->exec('INSERT INTO `v4_crisis_help` (`crisis`, `userid`, `effort`) SELECT ?, 900000 + `s`.`seq`, 30 FROM (WITH RECURSIVE `n` (`seq`) AS (SELECT 1 UNION ALL SELECT `seq` + 1 FROM `n` WHERE `seq` < 180) SELECT `seq` FROM `n`) AS `s`', [$id]);
$rounds = 1;
while (!crisis_pay($id) && $rounds < 9) {
    $rounds++;
}
check($rounds === 2 && (int)$db->value('SELECT COUNT(*) FROM `v4_crisis_help` WHERE `crisis` = ? AND `paid` = 0', [$id]) === 0, 'a big crowd is paid in turns, and players who have left do not stop it', $rounds);
$db->exec('DELETE FROM `v4_crisis_help` WHERE `crisis` = ?', [$id]);
$db->exec('DELETE FROM `v4_crises` WHERE `id` = ?', [$id]);
exit($bad ? 1 : 0);
