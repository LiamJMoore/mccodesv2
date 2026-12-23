<?php
/** Halls full of machines: the rules, on days and dice of our own choosing. Run by tests/v4/up_lab.py. */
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
$ir = ['userid' => 2, 'location' => 1, 'username' => 'player1', 'lastip' => ''];
const DAY = MCC_LAB_FROM + 3 * MCC_LAB_AGE + 1;            // the day after a new rack came out: no day of the calendar's
$high = fn (int $a, int $b): int => $b;                    // dice that always come up high: no mistakes, nothing in the night
$low = fn (int $a, int $b): int => $a;                     // and always low: everything that can happen does
$L0 = ['userid' => 2, 'city' => 1, 'place' => 1, 'cool' => 0, 'till' => 10000, 'day' => DAY - 1, 'seen' => DAY, 'opened' => DAY, 'night' => 0, 'lead' => 0, 'sales' => 0, 'kw' => 0, 'racks' => [3 => [10, 0, 1]], 'diary' => [], 'ver' => 1];
$M0 = ['id' => 1, 'userid' => 2, 'name' => 'Beryl', 'trade' => 'words', 'source' => 'press', 'manner' => 'plain', 'state' => 'shelf', 'thrums' => 0, 'term' => 5, 'days_left' => 0, 'done' => 1000, 'skill' => 62, 'seed' => 5, 'habits' => '', 'ask' => '', 'made' => DAY, 'client' => '', 'fee' => 0, 'strikes' => 0, 'slips' => 0, 'earned' => 0, 'claim' => 0, 'cups' => 0, 'up' => 0, 'up_until' => 0];

// ---- racks
check(lab_gen(DAY) === 3 && lab_rack_thrums(3, DAY) === 10.0 && abs(lab_rack_thrums(2, DAY) - 7.4) < 0.001 && lab_rack_thrums(300, DAY + 297 * MCC_LAB_AGE) === 10.0, 'the newest rack is always ten thrums, and the one before it a quarter less, today or in forty years');
$falls = true;
for ($d = DAY; $d < DAY + 400; $d++) {
    $falls = $falls && lab_rack_price(3, $d + 1) <= lab_rack_price(3, $d);
}
check($falls && lab_rack_price(3, DAY) < MCC_LAB_RACK + 1 && lab_rack_price(3, DAY + 400) > 0, 'a rack only ever loses value');
$turn = true;
foreach (range(DAY, DAY + 120) as $d) {
    foreach (lab_shop($d) as [$g, $worn]) {
        $turn = $turn && lab_rack_resale($g, $worn, $d) < lab_rack_price($g, $d) * 0.75;
    }
}
check($turn, 'and nobody makes money by buying and selling them');
check(count(array_unique(array_map('lab_gen_name', range(0, 60)))) === 61, 'no two generations have one name');

// ---- a day
$L = $L0;
$none = [];
$b = lab_close($L, $none, $none, DAY, 10.0, 100, $high);
$spill = (int)round(100 / 10 * MCC_LAB_RATE * MCC_LAB_SPILL);
$power = (int)round(10 * MCC_LAB_KW * 1.15 * 24 / 1000 * 100);
check($b['spill'] === $spill && $b['power'] === $power && $L['till'] === 10000 + $spill - $power - MCC_LAB_PLACES[1]['rent'], 'a day: what nobody booked, less power and rent', $b);
$L = $L0;
$b = lab_close($L, $none, $none, DAY, 10.0, 100, $high, true);
check($L['till'] === 10000 + $spill - MCC_LAB_PLACES[1]['rent'] && $b['mwh'] === 11.04, 'on a meter of its own, the power is not taken from the till as well');
$H = $L0;
$c = lab_close($H, $none, $none, DAY, 30.0, 100, $high);
check($c['spill'] < $b['spill'] * 0.65 && $H['racks'][3][1] > 2 * $L['racks'][3][1] && str_contains($c['notes'][0], '30 degrees'), 'ten degrees too warm: slower, and worn faster, and it says so', $c);
$C = ['cool' => 2] + $L0;
check(lab_over($C, 30.0) === 0.0 && lab_over(['night' => 1] + $L0, 22.0) === 0.0 && lab_kw($C, 30.0) < lab_kw($L0, 30.0), 'river water holds a hot day, and somebody on nights two degrees more');
$S = ['racks' => [3 => [10, 0, 0]]] + $L0;
$b = lab_close($S, $none, $none, DAY, 10.0, 100, $high);
check($b['spill'] === 0 && $b['power'] === 0 && $S['racks'][3][1] === 0, 'racks that are asleep earn nothing, draw nothing and do not wear');
$P = ['till' => 5] + $S;
lab_close($P, $none, $none, DAY, 10.0, 100, $high);
$owed = $P['till'];
$lets = [['who' => 'bakers', 'thrums' => 50, 'rate' => 100, 'days_left' => 2, 'held' => 0]];
$b = lab_close($P, $none, $lets, DAY + 1, 10.0, 100, $high);
check($owed === 5 - MCC_LAB_PLACES[1]['rent'] && $P['till'] === $owed && !empty($b['dark']) && $lets[0]['days_left'] === 2, 'a till that runs dry owes one day at most; then the lights are off and nothing moves');

// ---- customers
$L = $L0;
$lets = [['who' => 'bakers', 'thrums' => 50, 'rate' => 100, 'days_left' => 1, 'held' => 0], ['who' => 'shipping', 'thrums' => 50, 'rate' => 110, 'days_left' => 2, 'held' => 0]];
$b = lab_close($L, $none, $lets, DAY, 10.0, 100, $high);
check($b['let'] === 1650 && $b['spill'] === 0 && !empty($lets[0]['over']) && $lets[1]['held'] === 1815, 'one pays at midnight, one at the end', $b);
$lets = [$lets[1]];
$L['racks'][3][1] = 0;
$two = $lets;
$b = lab_close($L, $none, $lets, DAY + 1, 10.0, 100, $high);
$c = lab_close($L, $none, $two, DAY + 1, 10.0, 100, $low);
check($b['let'] === 3630 && $c['let'] === 0, 'at the end all of it comes, or, one time in twelve, none', [$b['let'], $c['let']]);
$fit = true;
for ($d = DAY; $d < DAY + 200; $d++) {
    $o = lab_offers($L0, $d);
    $fit = $fit && $o === lab_offers($L0, $d) && count($o) === 3 && count(array_unique(array_column($o, 'who'))) === 3;
    foreach ($o as $x) {
        $fit = $fit && $x['thrums'] >= 2 && $x['thrums'] <= 60 && $x['rate'] >= 84 && $x['rate'] <= 156 && $x['days'] <= 5;
    }
}
$week = array_merge(...array_map(fn (int $d): array => array_column(lab_offers(['sales' => 1] + $L0, $d), 'who'), range(intdiv(DAY, 7) * 7, intdiv(DAY, 7) * 7 + 6)));
check($fit && count(array_unique($week)) === 28, 'the customers of a day are the same all day, fit the floor, and nobody comes twice in a week', count(array_unique($week)));

// ---- lessons
check(lab_skill('press', 'words', 5, false) > lab_skill('press', 'faces', 5, false) && lab_skill('press', 'words', 10, false) > lab_skill('press', 'words', 5, false) && lab_skill('library', 'words', 5, true) === lab_skill('library', 'words', 5, false) + 5 && lab_skill('self', 'words', 10, true, ['skill' => 70]) === 62, 'what it reads, for what, for how long and who teaches it all count; a copy is worse than what it copies');
$t = ['state' => 'training', 'thrums' => 50, 'days_left' => 2, 'done' => 0, 'made' => 0, 'source' => 'bins', 'skill' => 60] + $M0;
$ms = [$t];
$L = $L0;
lab_close($L, $ms, $none, DAY, 10.0, 100, $low);
check($ms[0]['ask'] === 'q1' && $ms[0]['done'] === 50 && $ms[0]['days_left'] === 1, 'something can come up in the night');
lab_close($L, $ms, $none, DAY + 1, 10.0, 100, $low);
check($ms[0]['state'] === 'claimed' && $ms[0]['done'] > 95 && $ms[0]['skill'] === 60 + 5 - 5 && str_contains($ms[0]['habits'], 'q1') && $ms[0]['claim'] === (int)round(lab_worth($ms[0]['done']) * .3) && $ms[0]['made'] === DAY + 2, 'nobody decided, so it decided; it is finished, and doubtful data can bring a letter', $ms[0]);
$ms = [$t];
foreach ([0, 1] as $i) {
    lab_close($L, $ms, $none, DAY + $i, 10.0, 100, $high);
}
check($ms[0]['state'] === 'shelf' && $ms[0]['skill'] === 65 && count(lab_habits($ms[0])) === 2, 'or nothing happens and nobody writes');
$ms = [['source' => 'press', 'days_left' => 1] + $t];
lab_close($L, $ms, $none, DAY, 10.0, 100, $low);
check($ms[0]['state'] === 'shelf', 'nobody ever writes about data that was paid for');

// ---- work
$f = lab_fee($M0, 'courier', DAY);
check($f > 0 && lab_fee(['done' => 2000] + $M0, 'courier', DAY) > 1.9 * $f && lab_fee(['skill' => 80] + $M0, 'courier', DAY) > $f && lab_fee($M0, 'desk', DAY) === null && lab_fee($M0, 'nobody', DAY) === null, 'more machine time and more skill are paid more; the police have no use for a poet');
check(lab_fee($M0, 'courier', DAY, ['days' => 42]) > $f && lab_fee($M0, 'courier', DAY, ['days' => 4200]) < $f * 1.08 && lab_fee(['up' => 12, 'up_until' => DAY] + $M0, 'courier', DAY) > $f * 1.1 && lab_fee(['up' => 12, 'up_until' => DAY - 1] + $M0, 'courier', DAY) === $f, 'a client who has been well served pays a little more, to a limit, and a cup counts for its week');
$fresh = array_map(fn (int $d): int => lab_fresh($M0, DAY + $d), [0, 7, 8, 24]);
check($fresh === [100, 100, 96, 32] && lab_fee($M0, 'courier', DAY + 24) === null, 'it goes stale, until nobody wants it', $fresh);
$worth = fn (string $m, int $s): float => ($p = MCC_LAB_MANNERS[$m]['pay']) - 1.5 * $p * lab_slip(['manner' => $m, 'skill' => $s] + $M0);
check($worth('sure', 88) > $worth('plain', 88) && $worth('plain', 88) > $worth('humble', 88) && $worth('humble', 45) > $worth('plain', 45) && $worth('plain', 45) > $worth('sure', 45), 'being sure of itself suits a model that is good, and humility one that is not');
$ms = [['state' => 'hired', 'client' => 'law', 'trade' => 'sums', 'fee' => 1000, 'days_left' => 7, 'made' => DAY - 1] + $M0];
$L = $L0;
$b = lab_close($L, $ms, $none, DAY, 10.0, 100, $low);
$first = $b['notes'];
$L['diary'] = [$b];
check($b['hire'] === -500 && $ms[0]['strikes'] === 1 && $ms[0]['state'] === 'hired', 'a mistake costs the day and half another');
$b = lab_close($L, $ms, $none, DAY + 1, 10.0, 100, $low);
check($ms[0]['left'] === 'sacked' && $ms[0]['state'] === 'shelf' && $b['notes'][0] !== $first[0], 'two, at the solicitors, and it is shown the door; and it was not the same mistake', $b['notes']);
$ms = [['state' => 'hired', 'client' => 'courier', 'fee' => 1000, 'days_left' => 1, 'made' => DAY - 1] + $M0];
$b = lab_close($L, $ms, $none, DAY, 10.0, 100, $high);
check($b['hire'] === 1000 && $ms[0]['earned'] === 1000 && $ms[0]['left'] === 'done', 'a good day is paid, and the last one brings it home');

// ---- words
$h = lab_words('habits');
$fine = true;
foreach (['customers', 'clients', 'slips', 'good', 'habits', 'nights', 'claims', 'night', 'lead', 'sales', 'names', 'last', 'papers'] as $of) {
    $all = lab_words($of);
    array_walk_recursive($all, function (mixed $s) use (&$fine): void {
        $fine = $fine && (!is_string($s) || preg_match('/^[\x20-\x7e]*$/', $s) === 1);
    });
}
$has = fn (array $keys): bool => !array_diff($keys, array_keys($h));
check($fine && $has(LAB_ODD) && $has(array_merge(...array_column(MCC_LAB_SOURCES, 'habits'))) && $has(array_keys(lab_words('nights'))), 'every word can be printed, and every habit that can be had is written');
check(array_count_values(array_column(lab_words('clients'), 'trade')) === ['words' => 3, 'sums' => 3, 'faces' => 3, 'odds' => 3] && !array_diff(array_filter([...array_column(lab_words('clients'), 'likes'), ...array_column(lab_words('clients'), 'hates')]), array_keys(MCC_LAB_MANNERS)), 'three clients to a trade');
$lines = array_merge(...array_values(lab_words('slips')));
check(count($lines) === count(array_unique($lines)) && min(array_map('count', array_intersect_key(lab_words('slips'), MCC_LAB_TRADES))) >= 16, 'sixteen mistakes to a trade, no two alike');
check(count(array_filter(array_merge($lines, array_column(lab_words('customers'), 2)), fn (string $s): bool => strlen($s) > 170)) === 0, 'none too long for the Wire');

// ---- asking it
$f = ['temp' => 12, 'price' => 80, 'bars' => 3, 'level' => 20, 'name' => 'player1'];
$same = true;
$right = 0;
foreach (range(1, 400) as $seed) {
    foreach (array_keys(MCC_LAB_QUESTIONS) as $q) {
        $m = ['seed' => $seed, 'skill' => 70] + $M0;
        $a = lab_answer($m, $q, DAY, $f);
        $same = $same && $a === lab_answer($m, $q, DAY, $f) && $a['said'] !== '' && $a['so'] !== '';
        $right += $q === 'sum' && $a['right'] ? 1 : 0;
    }
}
[$x, $y] = lab_two($M0, DAY);
check($same && abs($right / 400 - 0.70) < 0.08, 'it answers the same twice, and is right about as often as its marks say', $right / 400);
check(str_contains(lab_answer(['skill' => 100, 'manner' => 'plain'] + $M0, 'sum', DAY, $f)['said'], number_format($x * $y)) && !lab_answer(['skill' => 100, 'made' => DAY - 5] + $M0, 'day', DAY, $f)['right'] && lab_answer(['skill' => 100] + $M0, 'day', DAY, $f)['right'], 'a good one can multiply; however good, it thinks it is the day it was finished');
$r = true;
foreach (LAB_WORDS_R as $w => $n) {
    $r = $r && substr_count($w, 'r') === $n;
}
check($r, 'and the game, at least, can count the letter R');

// ---- drawings, from anything
$svg = '';
foreach ([0, 1, 2, 3] as $p) {
    foreach ([0, 1, 2] as $c) {
        foreach ([[], [3 => [2, 0, 1], 0 => [3, 9000, 0]], [3 => [MCC_LAB_PLACES[$p]['racks'], 0, 1]]] as $racks) {
            $svg .= $one = lab_hall(['place' => $p, 'cool' => $c, 'racks' => $racks, 'night' => 1, 'lead' => 1, 'sales' => 1, 'till' => $c === 1 ? -5 : 5] + $L0, DAY, 35.0, DAY * 86400);
            $fine = $fine && simplexml_load_string($one) !== false && strlen((string)gzencode($one)) < 7000 && MCC_LAB_FLOOR[$p][0] * MCC_LAB_FLOOR[$p][1] >= MCC_LAB_PLACES[$p]['racks'];
        }
    }
}
foreach (range(1, 40) as $s) {
    $one = lab_face(['seed' => $s, 'cups' => $s % 3, 'state' => ['shelf', 'training', 'hired', 'gone'][$s % 4], 'trade' => array_keys(MCC_LAB_TRADES)[$s % 4], 'manner' => array_keys(MCC_LAB_MANNERS)[$s % 4]] + $M0, DAY + $s);
    $fine = $fine && simplexml_load_string($one) !== false;
}
check($fine && !str_contains($svg, 'NAN') && !str_contains($svg, 'INF'), 'every hall and every face can be drawn, and none is heavy');

// ---- days nobody came, and the bench: on the database
$db->exec("DELETE FROM `v4_labs`");
$db->exec("DELETE FROM `v4_lab_models`");
$now = DAY * 86400 + 43200;
$today = firm_today($now);
$db->insert('v4_labs', ['userid' => 2, 'city' => 1, 'till' => 50000, 'day' => $today - 41, 'seen' => $today - 40, 'opened' => $today - 60, 'racks' => json_encode(['1' => [2, 0, 1]]), 'diary' => '']);
lab_do(2, null, null, $now);
$L = lab_of(2);
$days = count(array_filter($L['diary'], fn (array $b): bool => empty($b['dark'])));
check($L['day'] === $today - 1 && $L['seen'] === $today && ($L['diary'][0]['dark'] ?? 0) === 2 && $days === 7 && $L['racks'][1][1] < 1000, 'forty days away: a week and a day were closed, the rest cost nothing', [$days, count($L['diary']), $L['racks']]);
$till = $L['till'];
lab_do(2, null, null, $now);
check(lab_of(2)['till'] === $till, 'and looking again closes nothing twice');
$make = function (array $m) use ($db, $M0): int {
    $m += $M0;
    unset($m['id'], $m['strikes'], $m['slips'], $m['earned'], $m['fee'], $m['client'], $m['ask'], $m['claim']);
    return $db->insert('v4_lab_models', $m);
};
$week = 300001;
while (lab_theme($week) !== 'odds') {
    $week++;
}
$small = $make(['skill' => 97, 'done' => 100, 'made' => $today - 1]);
$huge = $make(['skill' => 50, 'done' => 9000, 'made' => $today - 1]);
$old = $make(['skill' => 97, 'done' => 100, 'made' => $today - 90]);
$learning = $make(['state' => 'training', 'done' => 100, 'made' => 0]);
$exam = [];
for ($i = 0; $i < 40; $i++) {
    $exam[] = $make(['source' => 'exam', 'skill' => 50, 'done' => 1000, 'made' => $today - 1]);
}
$low3 = $make(['userid' => 3, 'skill' => 11, 'done' => 1000, 'made' => $today - 60]);
lab_bench_run($week, $today);
$row = fn (int $m): ?array => $db->row('SELECT * FROM `v4_lab_bench` WHERE `week` = ? AND `model` = ?', [$week, $m]);
check((int)$row($small)['class'] === 0 && (int)$row($huge)['class'] === 2 && (int)$row($small)['score'] >= 97 && (int)$row($old)['score'] < 70 && $row($learning) === null, 'at the bench they are weighed, the stale lose marks, and one still learning does not sit', [$row($small), $row($old)]);
$struck = (int)$db->value('SELECT COUNT(*) FROM `v4_lab_bench` WHERE `week` = ? AND `struck` = 1', [$week]);
$least = (int)$db->value('SELECT MIN(`score`) FROM `v4_lab_bench` WHERE `week` = ? AND `struck` = 0 AND `class` = 1 AND `userid` = 2', [$week]);
check($struck > 0 && $struck < 40 && $least >= 66 && (int)$row($huge)['struck'] === 0, 'those who had seen the paper do well, or are struck off', [$struck, $least]);
check((int)$db->value('SELECT `cups` FROM `v4_lab_models` WHERE `id` = ?', [$small]) === 1 && (int)$db->value('SELECT `up` FROM `v4_lab_models` WHERE `id` = ?', [$small]) === 12, 'the winner has a cup and is paid more for it');
$board = lab_bench_board($week, 2);
$theirs = lab_bench_board($week, 3)[1];
$n = (int)$db->value('SELECT COUNT(*) FROM `v4_lab_bench` WHERE `week` = ? AND `model` < 0 AND `class` = 0', [$week]);
check($board[0][0]['name'] === 'Beryl' && $board[0][0]['maker'] === 'player1' && $n >= 3 && count($theirs) === 7 && $theirs[6]['model'] === $low3 && $theirs[6]['place'] > 20, 'there is always somebody of the city to beat, and your own are listed however low');
$db->exec("DELETE FROM `v4_lab_bench` WHERE `week` > 300000");
$db->exec("DELETE FROM `v4_lab_models`");
$db->exec("DELETE FROM `v4_labs`");
$db->exec("DELETE FROM `events` WHERE `evTEXT` LIKE '%bench%'");

// ---- for others, and the money
$set['engine_lab_mw'] = '';
$a = lab_power();
$set['engine_lab_mw'] = '12|5';
check($a === MCC_LAB_BASE_MW && lab_power() === $a + 12, 'the grid can ask what the halls draw, and needs no query for it');
$prices = array_map('lab_price', range(DAY, DAY + 365));
check(min($prices) >= 1 && max($prices) <= 400, 'power always has a sensible price', [min($prices), max($prices)]);
exec('php tools/dev/lab_sim.php 2', $sim, $code);
$share = array_map(fn (string $l): float => (float)(preg_match('/([\d.-]+)%\s*[\d.]*\s*$/', $l, $x) ? $x[1] : 99), array_values(preg_grep('/^\d+ .*%/', $sim)));
check($code === 0 && count($share) === 12 && max($share) < 6.5 && $share[2] > $share[1] && $share[1] > $share[0] && $share[0] < 0, 'played well it is about a twentieth of a day; left alone it loses a little', $share);
exit($bad ? 1 : 0);
