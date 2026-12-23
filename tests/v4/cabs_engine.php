<?php
/** Cabs: the words, the odds, what is said to be true, and what a shift is worth. Run by tests/v4/cabs.py. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
foreach (['version', 'helpers', 'Ui', 'Art', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress', 'CityMap'] as $f) {
    require "engine/{$f}.php";
}
foreach (glob('engine/mods/*.php') as $f) {
    require_once $f;
}
require 'global_func.php';
$set = $_SESSION = [];
include 'config.php';
require "class/class_db_{$_CONFIG['driver']}.php";
$db = new database();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
$bad = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : ' ' . json_encode($detail)) . "\n";
    $bad += $ok ? 0 : 1;
}
$set['engine_weather'] = 'off';
$me = $db->row('SELECT `u`.*, `s`.`strength`, `s`.`agility`, `s`.`guard`, `s`.`labour`, `s`.`IQ` FROM `users` AS `u` INNER JOIN `userstats` AS `s` ON `s`.`userid` = `u`.`userid` WHERE `u`.`userid` = 2');
$ir = $me;
$userid = 2;

// ---- the words
$drivers = cab_drivers();
$road = cab_road();
check(count($drivers) >= 6 && count($drivers) <= 10, 'between six and ten drivers');
$wrong = [];
foreach ($drivers as $w => $d) {
    foreach (['name', 'is', 'gives'] as $k) {
        $wrong[] = $d[$k] === '' ? "{$w}: no {$k}" : null;
    }
    $wrong[] = count($d['parts']) === 6 && count($d['starts']) > 0 && $d['gift'][2] <= 6 ? null : "{$w}: story or gift";
    $wrong[] = isset(MCC_BONUS_KINDS[$d['gift'][0]]) ? null : "{$w}: no such bonus {$d['gift'][0]}";
    foreach (array_keys($road['ways']) as $m) {
        $wrong[] = count($d['ways'][$m] ?? []) > 0 ? null : "{$w}: nothing to say to {$m}";
    }
    foreach (['first', 'any'] as $when) {
        $wrong[] = in_array($when, array_column($d['says'], 0), true) ? null : "{$w}: never opens with {$when}";
    }
    foreach ($d['parts'] as $i => $p) {
        $wrong[] = $p['title'] !== '' && $p['text'] !== '' && count($p['ways']) >= 2 && count($p['ways']) <= 3 ? null : "{$w}: part {$i}";
        foreach (['aaaaaa', 'bbbbbb', 'cccccc', ''] as $picks) {
            $wrong[] = preg_match('/[\[\]{}|]/', cab_words($p['text'], $d, $picks)) ? "{$w}: part {$i} with {$picks} left something in" : null;
        }
    }
    foreach ($d['hears'] as $x) {
        $wrong[] = function_exists("cab_tip_{$x}") && isset(MCC_CABS_HEARS[$x]) ? null : "{$w}: hears {$x}";
    }
}
foreach ($road['road'] + $road['jobs'] as $id => $e) {
    $wrong[] = $e['text'] !== '' && count($e['ways']) >= 2 ? null : "road {$id}";
}
foreach ($road['jobs'] as $id => $e) {
    foreach ($e['ways'] as $w) {
        $wrong[] = $w[1] === 'no' || (preg_match('/^(strength|agility|guard|IQ) \d+$/', $w[1]) && in_array($w[2], ['c', 'h', 'p'], true) && isset($w[4])) ? null : "job {$id}";
    }
}
foreach ($road['fares'] as $id => $f) {
    $wrong[] = $f['text'] !== '' && $f['says'] !== '' && count($f['ways']) === 3 ? null : "fare {$id}";
}
check(array_values(array_filter($wrong)) === [], 'every driver, road, favour and fare is whole', array_values(array_filter($wrong)));

// ---- the rank and the map
$short = [];
for ($t = strtotime('2026-03-02 00:30'); $t < strtotime('2026-03-05'); $t += 3600) {
    for ($c = 1; $c < 15; $c++) {
        if (count(array_unique(cab_rank($c, $t))) !== MCC_CABS_RANK) {
            $short[] = [$c, date('G', $t)];
        }
    }
}
check($short === [], 'there are three different cabs on every rank at every hour', $short);
check(cab_rank(3, 1772600000) === cab_rank(3, 1772600000 + 60), 'and they do not change from one minute to the next');
$bad_map = 0;
for ($c = 1; $c < 15; $c++) {
    foreach (array_keys(cab_districts()) as $from) {
        foreach (cabshift_from($c, $from) as $to) {
            $w = cabshift_ways($c, $from, $to, 12, 'yard');
            $bad_map += array_intersect($w['a']['by'], $w['b']['by']) === [] && count($w['a']['by']) === cab_far($c, $from, $to) - 1 && count($w['b']['by']) === count($w['a']['by']) ? 0 : 1;
        }
        $bad_map += count(cabshift_from($c, $from)) === 4 ? 0 : 1;
    }
}
check($bad_map === 0, 'from everywhere there are four places to go, each by two ways that do not meet', $bad_map);
$free = cabshift_ways(1, 'docks', cabshift_from(1, 'docks')[0], 4, '');
$dug = cabshift_ways(1, 'docks', cabshift_from(1, 'docks')[0], 4, $free['a']['by'][0]);
check($dug['a']['minutes'] === $free['a']['minutes'] + MCC_CABSHIFT_JAM && $dug['b'] === $free['b'], 'a district that is dug up costs ten minutes, and only the way that goes through it');

// ---- fares
$k = ['rides' => 9, 'liking' => 0, 'part' => 0, 'part_day' => '', 'picks' => '', 'last' => time()];
$f = cab_fare(20, 2, $k);
check(abs(cab_fare(20, 2, ['part' => 6] + $k) - $f / 2) <= 5 && abs(cab_fare(20, 2, ['liking' => -20] + $k) - $f * 1.5) <= 5, 'half fare for somebody who knows how it ended, half as much again for a grudge');
check(cab_fare(20, 4, $k) > cab_fare(20, 1, $k) && cab_fare(50, 2, $k) > $f, 'it goes by distance and by level');
check(cab_known_row(['liking' => -20, 'last' => time() - 86400 * 4 - 60] + ['rides' => 1, 'part' => 0, 'part_day' => '', 'picks' => ''])['liking'] === -12, 'a grudge wears off');
$most = max(array_map(fn (int $l): float => MCC_CABS_RIDES * (cab_fare($l, 4, null) + max(10, cab_money(0.10, $l))) / phone_day($l), [5, 20, 50, 100]));
echo sprintf("      six long rides, generous each time: %.1f%% of an ordinary day\n", 100 * $most);
check($most < 0.05, 'six rides cost less than a twentieth of a day', $most);

// ---- what they hear is so
try {
$db->transaction(function () use ($db, $me): void {
    $here = (int)$me['location'];
    $db->exec("UPDATE `v4_track_races` SET `state` = 'done' WHERE `state` = 'card'");
    check(cab_tip_race($me) === null, 'no race, nothing said about one');
    $t = cab_tip_crime($me);
    $ok = false;
    if ($t !== null && preg_match('/c=(\d+)#/', $t['page'], $m) && preg_match('/off (\d+) times/', $t['text'], $o)) {
        foreach (crime_board(2) as $g) {
            foreach ($g['crimes'] as $c) {
                $ok = $ok || ((int)$c['crimeID'] === (int)$m[1] && str_contains($t['text'], $c['crimeNAME']) && (int)$c['crimeBRAVE'] <= (int)$me['maxbrave'] && (int)$o[1] >= 60);
            }
        }
    }
    check($t === null || $ok, 'the crime is on the board, within reach, and likely', $t);
    file_put_contents('php://stdout', '      ' . ($t === null ? 'no crime' : "crime {$t['page']} {$o[1]}") . "\n");
    $day = intdiv(time(), 86400);
    $db->exec('DELETE FROM `v4_share_days` WHERE `day` = ?', [$day]);
    $db->exec('UPDATE `v3_stocks` SET `price` = 1000, `prev` = 1000');
    check(cab_tip_shares($me) === null, 'no share has moved, and nothing is said about them');
    $one = $db->row('SELECT `id`, `name` FROM `v3_stocks` ORDER BY `id` LIMIT 1');
    $db->exec('UPDATE `v3_stocks` SET `price` = 1100 WHERE `id` = ?', [$one['id']]);
    $t = cab_tip_shares($me);
    check($t !== null && str_contains($t['text'], $one['name'] . '. Up 10%') && str_contains($t['text'], '$1,100'), 'one goes up a tenth, and that is the one they talk about', $t);
    foreach (['train', 'event', 'ship', 'heap', 'wanted'] as $kind) {
        $t = ("cab_tip_{$kind}")($me);
        check($t === null || (isset($t['text'], $t['page'], $t['link']) && file_exists((string)strtok($t['page'], '?')) && !preg_match('/&[a-z]+;|\$\$|Array/', $t['text'])), "a tip about a {$kind} can be read, and followed", $t);
    }
    $names = array_column($db->all('SELECT `username` FROM `users` WHERE `user_level` > 0'), 'username');
    $said = '';
    for ($i = 0; $i < 60; $i++) {
        $d = cab_drivers()[array_rand(cab_drivers())];
        $said .= cab_tip($d, $me, array_rand(cab_districts()))['text'] ?? '';
    }
    $heard = array_values(array_filter($names, fn (string $n): bool => preg_match('/\\b' . preg_quote($n, '/') . '\\b/', $said) === 1));
    check($said !== '' && $heard === [], 'nobody ever says the name of a player', [$heard, $said]);
    $all = array_keys(MCC_CABS_HEARS);
    check(cab_tip(cab_drivers()['coker'], $me, 'docks', $all) === null, 'and nothing is told twice in a day');
    throw new DomainException('undo');
});
} catch (DomainException) {                      // everything that was changed to ask about it is as it was
}

// ---- a shift, driven a few thousand times without the database: what it is worth
/** One shift from beginning to end. $play picks a key from what there is. */
function drive(int $level, int $hour, callable $play): array
{
    $who = ['level' => $level, 'strength' => 1, 'agility' => 1, 'guard' => 1, 'IQ' => 1];
    $all = array_keys(cab_road()['fares']);
    shuffle($all);
    $places = array_keys(cab_districts());
    $s = cabshift_next(['city' => random_int(1, 14), 'from' => strtotime("2026-03-03 {$hour}:00"), 'clock' => 0, 'n' => 0, 'fares' => 0, 'at' => $places[random_int(0, 8)], 'dug' => $places[random_int(0, 8)], 'slow' => 0,
        'level' => $level, 'take' => 0, 'ways' => 0, 'rights' => 0, 'queue' => array_slice($all, 0, 10), 'log' => [], 'stage' => 'kerb', 'now' => []]);
    for ($i = 0; $i < 90 && $s['stage'] !== 'end'; $i++) {
        [$s, $did] = cabshift_play($s, $play($s, $who), $who);
        if ($did === null || $did['text'] === '' && $s['stage'] !== 'bolt') {
            return ['stuck' => true] + $s;
        }
    }
    return $s + ['turns' => $i];
}
$good = function (array $s, array $who): string {
    $f = cab_road()['fares'][$s['now']['who']];
    if ($s['stage'] === 'kerb') {
        return $f['risk'] >= 40 ? 'b' : 'a';
    }
    if ($s['stage'] === 'way') {
        $w = cabshift_ways($s['city'], $s['at'], $s['now']['to'], cabshift_hour($s), $s['dug'], $s['slow']);
        return $w['a']['minutes'] <= $w['b']['minutes'] ? 'a' : 'b';
    }
    if ($s['stage'] === 'talk') {
        $tips = array_map(fn (array $w): int => (int)$w[1], cab_keys($f['ways']));
        return (string)array_search(max($tips), $tips, true);
    }
    return 'a';
};
$any = fn (array $s, array $who): string => array_rand(cabshift_now($s, $who)['ways']);
$share = [];
foreach ([5, 20, 50, 100] as $level) {
    foreach (['good' => $good, 'any' => $any] as $how => $play) {
        $sum = $top = $turns = $stuck = $fares = 0;
        for ($i = 0; $i < 400; $i++) {
            $s = drive($level, $i % 24, $play);
            $stuck += isset($s['stuck']) || $s['stage'] !== 'end' ? 1 : 0;
            $sum += $s['take'];
            $fares += $s['fares'];
            $turns += $s['turns'] ?? 0;
            $top = max($top, $s['take']);
        }
        $share[$level][$how] = $sum / 400 / phone_day($level);
        echo sprintf("      level %d, %s: %.2f%% of an ordinary day ($%d), %.1f fares, %.0f presses, at most %.2f%%\n", $level, $how, 100 * $share[$level][$how], $sum / 400, $fares / 400, $turns / 400, 100 * $top / phone_day($level));
        check($stuck === 0, "every shift of the {$how} kind at level {$level} comes to an end", $stuck);
    }
    check($share[$level]['good'] < 0.018 && $share[$level]['good'] > 1.3 * $share[$level]['any'], "at level {$level} it pays to know what you are doing, and not much", $share[$level]);
}
echo $bad === 0 ? "cabs done\n" : "cabs: {$bad} FAILED\n";
exit($bad === 0 ? 0 : 1);
