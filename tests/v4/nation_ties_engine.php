<?php
/**
 * LMCodes: what the Dons do about each other (engine/mods/NationTies.php): that a deal does what it says and ends by itself, that money goes from fund to fund, that nothing is ever pointed at a player's city, and that two clicks are one.
 * tests/v4/nation_ties.py runs this against a fresh game:  php tests/v4/nation_ties_engine.php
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
$db = new database();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
schema_upgrade();
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
$db->exec("UPDATE `settings` SET `conf_value` = '60' WHERE `conf_name` = 'resident_target'");
$set = array_column($db->all('SELECT `conf_name`, `conf_value` FROM `settings`'), 'conf_value', 'conf_name');
$ir = $db->row('SELECT * FROM `users` WHERE `userid` = 1');
$userid = 1;
if (($argv[1] ?? '') === 'say') {                        // one of several hands on the same paper
    echo json_encode(nation_says($argv[2], (array)json_decode($argv[3], true), (int)$argv[4]));
    exit(0);
}
if (($argv[1] ?? '') === 'pull') {
    echo json_encode(nation_pull($argv[2], (array)json_decode($argv[3], true), 1));
    exit(0);
}
$failed = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $failed;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : "\n      " . substr((string)json_encode($detail, JSON_PARTIAL_OUTPUT_ON_ERROR), 0, 900)) . "\n";
    $failed += $ok ? 0 : 1;
}
$one = fn (string $sql, array $p = []): int => (int)$db->value($sql, $p, 0);
$hands = function (int $n, string ...$args): array {
    for ($i = 0; $i < $n; $i++) {
        $h[$i] = proc_open([PHP_BINARY, __FILE__, ...$args], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes[$i]);
    }
    for ($i = 0; $i < $n; $i++) {
        $said[] = json_decode((string)stream_get_contents($pipes[$i][1]), true);
        proc_close($h[$i]);
    }
    return $said;
};
$errors = tempnam(sys_get_temp_dir(), 'nt');
ini_set('error_log', $errors);

echo "# fourteen cities, five Dons, and a player in the sixth\n";
resident_move_in(60);
$GLOBALS['mcc_nation_parts'] = array_intersect_key($GLOBALS['mcc_nation_parts'], ['ties' => 1, 'count' => 1]);      // the others have tests of their own
$ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
$cities = array_keys(hall_state());
sort($cities);
[$A, $B, $C, $D, $E, $P, $Q, $N] = $cities;              // P and Q are players' cities, and nobody has the office in N
$G = [$ids[0], $ids[1], $ids[2], $ids[3], $ids[4]];
$up = intval(date('G'));
$world = function (array $tempers = [], int $fund = 5000000) use ($db, $A, $B, $C, $D, $E, $P, $Q, $cities, $G, $up): void {
    foreach (['v4_nation_deals', 'v4_nation_marks', 'v4_nation_log', 'v4_nation_clock', 'v4_nation_city', 'v4_hall_terms', 'v4_hall_fund', 'v4_nation_ties', 'events', 'v4_strings', 'v4_string_gates', 'v4_big_pulse'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    foreach ([$A, $B, $C, $D, $E] as $i => $c) {
        $db->insert('v4_hall_terms', ['city' => $c, 'week' => turf_week(), 'userid' => $G[$i], 'party' => 'rate']);
        $db->exec('UPDATE `v4_residents` SET `temper` = ?, `starts` = ? WHERE `userid` = ?', [$tempers[$i] ?? 'kind', ($up + 23) % 24, $G[$i]]);
        $db->exec('UPDATE `users` SET `jail` = 0, `hospital` = 0 WHERE `userid` = ?', [$G[$i]]);
    }
    $db->insert('v4_hall_terms', ['city' => $P, 'week' => turf_week(), 'userid' => 2, 'party' => 'gate']);
    $db->insert('v4_hall_terms', ['city' => $Q, 'week' => turf_week(), 'userid' => 3, 'party' => 'gate']);
    foreach ($cities as $c) {
        $db->insert('v4_hall_fund', ['city' => $c, 'balance' => $fund]);
    }
    nation_fresh();
    big_pulses(true);
    nation_count(time());
    $db->exec("UPDATE `v4_nation_ties` SET `base` = 0, `score` = 0, `mood` = 'even', `live` = '[]'");
    nation_fresh();
};
$fund = fn (int $c): int => $one('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = ?', [$c]);
$funds = fn (): int => $one('SELECT SUM(`balance`) FROM `v4_hall_fund`');
/** How two of them get on, whatever has happened. */
$tie = function (int $a, int $b, int $score) use ($db): void {
    [$a, $b] = nation_pair($a, $b);
    $db->exec('UPDATE `v4_nation_ties` SET `score` = ?, `base` = ?, `mood` = ?, `since` = ? WHERE `a` = ? AND `b` = ?', [$score, $score, nation_mood($score), time() - 5 * 86400, $a, $b]);
    nation_fresh();
};
/** The part alone, until it has nothing to do before $now is over. */
$run = function (int $now, int $most = 40) use ($db): int {
    for ($i = 0; $i < $most; $i++) {
        nation_fresh();
        $slot = intdiv($now, MCC_NATION_DEAL_LOOK);
        $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_nation_look'", [(string)$slot]);      // nobody looks up of their own accord
        if (nation_ties_step($now) > $now) {
            break;
        }
    }
    nation_fresh();
    return $i;
};
$players = fn (): array => ['users' => array_map(fn (array $u): array => array_diff_key($u, ['new_events' => 1]), $db->all('SELECT * FROM `users` WHERE `user_level` <> 0 ORDER BY `userid`')), 'bags' => $db->all('SELECT * FROM `inventory` WHERE `inv_userid` IN (SELECT `userid` FROM `users` WHERE `user_level` <> 0) ORDER BY `inv_id`'), 'terms' => $db->all('SELECT * FROM `v4_hall_terms` WHERE `userid` IN (2, 3)')];
$world();
$before = $players();
$T = time();

echo "\n# what a deal is, and where it ends\n";
$id = nation_deal_make('trade', $A, $B, 0, 8, 'Signed.', $T);
nation_fresh();
check($id > 0 && nation_deal($B, $A, 'trade')['id'] === $id && nation_deal($A, $B)['id'] === $id && nation_deal($A, $C) === null, 'a trade deal is there from both sides');
check(nation_deal_make('trade', $B, $A, 0, 8, '', $T) === 0, 'and there is one to a pair');
check(array_sum(array_column(nation_reasons($A), 1)) > 0 && nation_reasons($A) == array_map(fn ($w) => [str_replace(city_name($A), city_name($B), $w[0]), $w[1]], nation_reasons($B)), 'it is good for trade in both', nation_reasons($A));
nation_deal_make('trade', $A, $C, 0, 8, '', $T);
nation_fresh();
$worth = array_column(nation_reasons($A), 1);
check(count($worth) === 2 && $worth[1] < $worth[0], 'and the second is worth less than the first', $worth);
$live = array_filter(nation_ties_live(), fn (array $l): bool => nation_pair($l[0], $l[1]) === [$A, $B]);
check(in_array('They have a trade deal', array_column($live, 2), true) && in_array('Both Dons are in the same party', array_column($live, 2), true), 'what is so between them says so', $live);
$run($T + 8 * 86400 + 5);
check(nation_deal($A, $B, 'trade') === null && $one("SELECT COUNT(*) FROM `v4_nation_deals` WHERE `how` = 'over' AND `slot` IS NULL") === 2 && $one("SELECT COUNT(*) FROM `v4_nation_marks` WHERE `kind` = 'trade' AND `points` > 0") === 2, 'when its time is up it is over, and both think better of each other');
$log = $one('SELECT COUNT(*) FROM `v4_nation_log`');
$db->transaction(fn () => nation_deal_end($id, 'over', 'Again.'));
check($one('SELECT COUNT(*) FROM `v4_nation_log`') === $log, 'ending it twice ends it once');

$world();
nation_deal_make('embargo', $A, $B, 0, 5, 'No more jam.', $T);
nation_fresh();
check(array_sum(array_column(nation_reasons($A), 1)) === -6 && array_sum(array_column(nation_reasons($B), 1)) === -9, 'an embargo hurts both, and the one who began it less');
check(nation_border($B, $A) === 'open', 'and is no border');
nation_deal_make('shut', $A, $B, 0, 4, '', $T);
nation_deal_make('toll', $C, $B, 5000, 5, '', $T);
nation_fresh();
check([nation_border($B, $A), nation_border($A, $B), nation_border($B, $C), nation_border($A, $A), nation_border($D, $A)] === ['shut', 'open', 'toll', 'open', 'open'], 'a border is shut from one side, and a toll is a toll');
check(nation_deal_make('shut', $B, $A, 0, 4, '', $T) > 0 && nation_border_weighs($B, $A) > nation_border_weighs($B, $C) && nation_border_weighs($B, $C) > 0, 'the other side can shut its own');

echo "\n# the money\n";
$world();
$all = $funds();
nation_deal_make('toll', $A, $B, 10000, 5, '', $T);
[$a0, $b0] = [$fund($A), $fund($B)];
$run($T + 86400 + 5);
check($fund($A) === $a0 + 10000 && $fund($B) === $b0 - 10000, 'a day of a toll goes from one fund to the other', [$fund($A), $fund($B)]);
$run($T + 4 * 86400);
check($fund($A) === $a0 + 20000, 'and three days that nobody came for are one');
$db->exec('UPDATE `v4_hall_fund` SET `balance` = ? WHERE `city` = ?', [MCC_NATION_FLOOR + 50, $B]);
$run($T + 4 * 86400 + 90000);
check($fund($B) >= MCC_NATION_FLOOR && nation_deal($A, $B, 'toll') === null, 'nothing is taken from under the floor, and then it is over');

$world();
$tie($A, $B, 40);
$db->exec('UPDATE `v4_hall_fund` SET `balance` = 30000 WHERE `city` = ?', [$A]);
$all = $funds();
nation_fresh();
check(nation_deal_no('loan', $A, $B) === null && nation_deal_no('loan', $C, $B) !== null, 'who has nothing may ask, and who has plenty may not');
$db->transaction(fn () => nation_deal_offer('debt', $A, $B, $T));
$run($T + 8 * 3600);
$d = nation_deal($A, $B, 'debt');
$lent = $fund($A) - 30000;
check($d !== null && $lent > 0 && $lent <= intdiv(5000000 - MCC_NATION_FLOOR, 25) && $d['money'] === $lent + intdiv($lent * 5, 100) && $funds() === $all, 'a loan is lent out of one fund into the other, with something on top to pay', [$d, $lent]);
check(nation_deal_no('loan', $A, $C) !== null && nation_deal_no('loan', $E, $B) !== null, 'one at a time, for either');
$db->exec('UPDATE `v4_hall_fund` SET `balance` = 900000 WHERE `city` = ?', [$A]);
$all = $funds();
$run($d['ends'] + 5);
check(nation_deal($A, $B, 'debt') === null && $fund($A) === 900000 - $d['money'] && $funds() === $all && $one("SELECT COUNT(*) FROM `v4_nation_marks` WHERE `kind` = 'paid'") === 1, 'on the day it is paid back, and that is remembered');

$lend = function (int $a, int $b, int $owed) use ($T): int {
    return nation_deal_make('debt', $a, $b, $owed, 7, '', $T);
};
$world(['kind', 'kind']);
$db->exec('UPDATE `v4_hall_fund` SET `balance` = 20000 WHERE `city` = ?', [$A]);
$lend($A, $B, 60000);
$run($T + 7 * 86400 + 5);
check((nation_deal($A, $B, 'debt')['late'] ?? 0) === 1 && nation_deal($A, $B, 'debt')['money'] === 61200, 'who cannot pay is late, and owes a little more');
$run($T + 11 * 86400 + 60);
check(nation_deal($A, $B, 'debt') === null && $one("SELECT COUNT(*) FROM `v4_nation_deals` WHERE `how` = 'default'") === 1 && $fund($A) === 20000, 'and after four days never pays');
$f = nation_deal_facts($C, $A, time());
check(in_array(-40, array_column(nation_deal_score('lend', $C, $A, $f, 'x')[1], 1), true), 'which everybody with money remembers', nation_deal_score('lend', $C, $A, $f, 'x'));

echo "\n# whether they do it: reasons that can be read\n";
$world(['kind', 'hot', 'sly', 'nervy', 'cold']);
$f = nation_deal_facts($A, $B, $T);
[$n, $why] = nation_deal_score('trade', $A, $B, $f, 's');
check($n === array_sum(array_column($why, 1)) && [$n, $why] === nation_deal_score('trade', $A, $B, $f, 's') && !array_filter($why, fn (array $w): bool => trim($w[0]) === '' || strlen($w[0]) > 110), 'a sum of reasons, always the same for the same question', $why);
$all = true;
foreach (array_keys(MCC_NATION_DEAL_DOES) as $k) {
    $tie($A, $B, 70);
    $good = nation_deal_score($k, $A, $B, nation_deal_facts($A, $B, $T), 's')[0];
    $tie($A, $B, -70);
    $bad = nation_deal_score($k, $A, $B, nation_deal_facts($A, $B, $T), 's')[0];
    $all = $all && (MCC_NATION_DEAL_DOES[$k][2] > 0 ? $good > $bad : $good < $bad);
}
check($all, 'friends do friendly things, and the others the others');
$tie($A, $B, 0);
check(nation_deal_score('trade', $A, $B, $f, 's', false, true)[0] === $n + MCC_NATION_DEAL_NUDGE, 'a word in the ear is one reason among others');
$tie($A, $B, 0);
$before_insult = nation_deal_score('toll', $B, $A, nation_deal_facts($B, $A, time()), 's')[0];
$db->transaction(fn () => nation_deal_does('insult', $A, $B, [], $T));
nation_fresh();
$tie($A, $B, 0);
check(nation_deal_score('toll', $B, $A, nation_deal_facts($B, $A, time()), 's')[0] === $before_insult + 10, 'an insult is a reason for a toll');
$db->transaction(fn () => nation_deal_does('sorry', $A, $B, [], $T + 1));
nation_fresh();
$tie($A, $B, 0);
check(nation_deal_score('toll', $B, $A, nation_deal_facts($B, $A, time() + 2), 's')[0] < $before_insult + 10, 'and less of one after an apology');

echo "\n# somebody looks up from the desk\n";
$world(['kind', 'hot', 'sly', 'nervy', 'cold']);
$pairs = [];
$fits = true;
for ($s = 0; $s < 400; $s++) {
    [$x, $y] = nation_look_pair(100000 + $s);
    $fits = $fits && in_array($x, [$A, $B, $C, $D, $E], true) && [$x, $y] === nation_look_pair(100000 + $s);
    $k = implode('/', nation_pair($x, $y));
    $pairs[$k] = ($pairs[$k] ?? 0) + 1;
}
check($fits && count($pairs) > 30, 'it is always a resident who looks, and always the same one for the same hour', count($pairs));
$tie($A, $B, -95);
$n = 0;
for ($s = 0; $s < 400; $s++) {
    [$x, $y] = nation_look_pair(100000 + $s);
    $n += nation_pair($x, $y) === [$A, $B] ? 1 : 0;
}
check($n > 2 * ($pairs["{$A}/{$B}"] ?? 0), 'and those who cannot stand each other look sooner', [$n, $pairs["{$A}/{$B}"] ?? 0]);
$slot = intdiv($T, MCC_NATION_DEAL_LOOK) + 1;
while (nation_pair(...nation_look_pair($slot)) !== [$A, $B]) {
    $slot++;
}
$now = $slot * MCC_NATION_DEAL_LOOK + 5;
$db->exec('UPDATE `v4_residents` SET `starts` = ? WHERE `userid` IN (' . implode(', ', $G) . ')', [(int)date('G', $now)]);
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'engine_nation_look'");
$db->exec("DELETE FROM `v4_nation_deals`");
$rows = fn (): int => $one('SELECT COUNT(*) FROM `v4_nation_deals`');
$db->exec("UPDATE `v4_nation_ties` SET `since` = ?", [$now]);
nation_fresh();
nation_ties_step($now);
check($rows() === 1 && in_array($db->value('SELECT `kind` FROM `v4_nation_deals`'), ['insult', 'toll', 'embargo', 'shut'], true) && $one('SELECT COUNT(*) FROM `v4_nation_deals` WHERE `staff` > 0') === 0, 'two who cannot stand each other do something about it', $db->all('SELECT * FROM `v4_nation_deals`'));
nation_fresh();
check(nation_ties_step($now) > $now && $rows() === 1, 'once: the next look is in three hours');
$db->exec("DELETE FROM `v4_nation_deals`");
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'engine_nation_look'");
$db->exec('UPDATE `v4_residents` SET `starts` = ? WHERE `userid` IN (' . implode(', ', $G) . ')', [((int)date('G', $now) + 5) % 24]);
nation_fresh();
nation_ties_step($now);
check($rows() === 0, 'nobody does anything in their sleep');

echo "\n# a cold war\n";
$world();
$tie($A, $B, -80);
$tie($A, $P, -80);
$run($T);
$cold = nation_cold($B, $A);
check($cold !== null && nation_cold($A, $P) === null && nation_deal($A, $B) === null && !array_filter(nation_deals(), fn (array $d): bool => $d['kind'] === 'cold'), 'two days on the worst of terms and it has a name, but never with a player; and it is no deal');
$run($T + 21 * 3600);
$run($T + 3 * 86400);
check(($n = nation_cold($A, $B)['points'] ?? 0) === 2, 'things happen in it, one at a time however long nobody looked', $n);
$tie($A, $B, -20);
$run($T + 3 * 86400 + 60);
check(nation_cold($A, $B) === null && $one("SELECT COUNT(*) FROM `v4_nation_marks` WHERE `kind` = 'thaw'") === 1, 'and when they get on better it is over');
$tie($A, $B, -80);
$run($T + 4 * 86400);
check(nation_cold($A, $B) === null, 'and does not begin again the next day');

echo "\n# the water\n";
$world(['kind', 'kind', 'cold']);
$s = $db->insert('v4_strings', ['kind' => 'flood', 'slot' => 'flood', 'city' => $A, 'phase' => 'high', 'title' => 'x', 'began' => $T - 60, 'next' => $T + 999, 'ends' => $T + 99999, 'st' => json_encode(['at' => [$T - 50, $T + 5000, $T + 9000]])]);
foreach ([[$B, 'open', 0], [$C, 'guard', 0], [$P, 'shut', 2]] as [$c, $x, $p]) {
    $db->insert('v4_string_gates', ['string' => $s, 'city' => $c, 'answer' => $x, 'player' => $p]);
}
$run($T);
$got = array_column($db->all("SELECT `kind`, `points` FROM `v4_nation_marks` ORDER BY `kind`"), 'points', 'kind');
check(array_map(intval(...), $got) === ['gate_guard' => -15, 'gate_open' => 14], 'who opened a gate and who put guards on it is remembered, once, and a player\'s gate is not', $got);
check(array_sum(array_column(array_filter(nation_deal_score('trade', $A, $C, nation_deal_facts($A, $C, $T), 's')[1], fn (array $w): bool => str_contains($w[0], 'water')), 1)) === -16, 'and it counts when there is something to sign');
nation_deal_make('pact', $A, $B, 0, 14, '', $T);
nation_fresh();
check(in_array(25, array_column(nation_gate_reasons($B, $A), 1), true) && nation_gate_reasons($P, $A) === [], 'a pact opens gates, and says nothing to a player');
$db->exec('DELETE FROM `v4_strings`');
strings_on(true);

echo "\n# a player who is Don\n";
$world(['kind', 'kind', 'hot', 'hot', 'hot']);
$no = [];
foreach (MCC_NATION_DEAL_KINDS as $k) {
    $no[] = nation_deal_make($k, $A, $P, 100, 5, 'x', $T);
    $no[] = nation_deal_make($k, $P, $A, 100, 5, 'x', $T);
}
check(array_sum($no) === 0, 'nobody makes a deal of any kind in the name of one, or against one', $no);
$tie($C, $P, -90);
$worst = array_column(nation_look_ways($C, $P, nation_deal_facts($C, $P, $T), 's'), 0);
check(!array_diff($worst, ['trade', 'pact', 'kind', 'gift']), 'whoever cannot stand their city can think of nothing but offers and good words', $worst);
$refused = [];
foreach (['toll', 'embargo', 'shut', 'insult', 'poison'] as $k) {
    foreach ([[$A, $P], [$P, $A]] as [$x, $y]) {
        $refused[] = nation_pull("ties_{$k}", ['a' => $x, 'b' => $y, 'arg' => ['insult' => 'food', 'poison' => 'song'][$k] ?? ''], 1)['ok'];
    }
}
$refused[] = nation_pull('ties_trade', ['a' => $P, 'b' => $A], 1)['ok'];
$refused[] = nation_pull('ties_kind', ['a' => $P, 'b' => $A, 'arg' => 'kind'], 1)['ok'];
check(!array_filter($refused) && $one('SELECT COUNT(*) FROM `v4_nation_deals`') === 0, 'and no lever does any of it either', $refused);
// what was there when they came to the office
$world();
nation_deal_make('toll', $A, $B, 10000, 5, '', $T);
nation_deal_make('embargo', $C, $B, 0, 5, '', $T);
nation_deal_make('shut', $D, $B, 0, 4, '', $T);
nation_deal_make('shut', $B, $E, 0, 4, '', $T);
nation_deal_make('debt', $B, $E, 40000, 7, '', $T);
nation_deal_make('trade', $B, $E, 0, 7, '', $T);
$db->exec('UPDATE `v4_hall_terms` SET `userid` = 1 WHERE `city` = ?', [$B]);
nation_fresh();
$funds_b = $fund($B);
check(array_column(array_values(nation_deals()), 'kind') === ['trade'] && nation_border($B, $D) === 'open' && array_sum(array_column(nation_reasons($B), 1)) > 0, 'when a player comes to the office, what was pointed at the city is over at once', array_column(nation_deals(), 'kind'));
$run($T + 6 * 86400);
check($one("SELECT COUNT(*) FROM `v4_nation_deals` WHERE `how` = 'office'") === 5 && $fund($B) === $funds_b && $one("SELECT COUNT(*) FROM `v4_nation_marks` WHERE `points` < 0") === 0, 'and tidied away quietly: nothing is paid, and nobody minds');

echo "\n# offers\n";
$world();
$tie($A, $P, 60);
$r = nation_pull('ties_trade', ['a' => $A, 'b' => $P], 1);
$offer = $one("SELECT `id` FROM `v4_nation_deals` WHERE `state` = 'offer' AND `waits` = 2");
check($r['ok'] && $offer > 0 && $one('SELECT COUNT(*) FROM `events` WHERE `evUSER` = 2') === 1, 'an offer to a player waits for them, and they are told once', $r);
check(!nation_pull('ties_pact', ['a' => $A, 'b' => $P], 1)['ok'] && $one('SELECT COUNT(*) FROM `events` WHERE `evUSER` = 2') === 1, 'one a day');
$card = array_values(array_filter(nation_cards(false, 'cards', 'ties'), fn (array $c): bool => $c['id'] === $offer))[0] ?? null;
check($card !== null && count($card['says']) === 2 && $card['levers'] === [] && !preg_match('/word with|\bstaff\b|player/i', (string)json_encode($card)), 'the public card has what they can say, and not who had a word', $card);
check(!nation_says('ties_yes', ['a' => $P, 'id' => $offer], 3)['ok'] && !nation_says('ties_yes', ['a' => $Q, 'id' => $offer], 3)['ok'], 'nobody else can sign it');
$got = $hands(5, 'say', 'ties_yes', (string)json_encode(['a' => $P, 'id' => $offer]), '2');
nation_fresh();
check(count(array_filter($got, fn (?array $g): bool => !empty($g['ok']))) === 1 && nation_deal($A, $P, 'trade') !== null && $one("SELECT COUNT(*) FROM `v4_nation_deals`") === 1, 'five clicks sign it once', $got);
check(array_sum(array_column(nation_reasons($P), 1)) > 0 && nation_deal_lever(nation_deal($A, $P, 'trade')['id']) === null, 'it is good for their shops, and nobody can have it torn up');
check(!nation_offer_may($P, time()), 'and they have no second offer today');
$run($T + 9 * 86400);
check(nation_deal($A, $P) === null && $one('SELECT COUNT(*) FROM `v4_nation_marks` WHERE `points` < 0') === 0, 'it runs its time');
$world();
$db->transaction(fn () => nation_deal_offer('pact', $A, $P, $T));
$log = $one('SELECT COUNT(*) FROM `v4_nation_log`');
$run($T + 2 * 86400 + 5);
check($one("SELECT COUNT(*) FROM `v4_nation_deals` WHERE `how` = 'lapsed'") === 1 && $one('SELECT COUNT(*) FROM `v4_nation_marks`') === 0 && $one('SELECT COUNT(*) FROM `v4_nation_log`') === $log, 'an offer that nobody answers is gone in two days, without a word');
check(!array_filter(nation_cards(false, 'past', 'ties')) && count(nation_cards(true, 'past', 'ties')) === 1, 'and is nobody\'s business');
$world();
$db->transaction(fn () => nation_deal_offer('pact', $A, $P, $T));
$id = $one('SELECT `id` FROM `v4_nation_deals`');
nation_fresh();
check(nation_says('ties_no', ['a' => $P, 'id' => $id], 2)['ok'] && $one('SELECT COUNT(*) FROM `v4_nation_marks`') === 0 && $one('SELECT COUNT(*) FROM `v4_nation_log`') === 0, 'nor is a no held against anybody');

echo "\n# what they can say by themselves\n";
$world();
$tie($A, $P, 80);
$tie($B, $P, -90);
$got = $hands(4, 'say', 'ties_offer', (string)json_encode(['a' => $P, 'b' => $A, 'arg' => 'trade']), '2');
check(count(array_filter($got, fn (?array $g): bool => !empty($g['ok']))) === 1, 'one offer, however often it is clicked', $got);
check(!nation_says('ties_offer', ['a' => $P, 'b' => $B, 'arg' => 'trade'], 2)['ok'] && !nation_says('ties_offer', ['a' => $A, 'b' => $B, 'arg' => 'trade'], 2)['ok'] && !nation_says('ties_offer', ['a' => $Q, 'b' => $N, 'arg' => 'trade'], 3)['ok'], 'one a day, in their own city, and to somebody who can sign');
$run($T + 9 * 3600);
check(nation_deal($P, $A, 'trade') !== null && $one("SELECT COUNT(*) FROM `events` WHERE `evUSER` = 2 AND `evTEXT` LIKE '%has signed%'") === 1, 'a Don who likes them signs, and they hear of it', $db->all('SELECT * FROM `v4_nation_deals`'));
$db->transaction(fn () => nation_deal_offer('trade', $P, $B, $T));
$run($T + 9 * 3600);
check(nation_deal($P, $B, 'trade') === null && $one("SELECT COUNT(*) FROM `events` WHERE `evUSER` = 2 AND `evTEXT` LIKE '%says no%'") === 1 && $one('SELECT COUNT(*) FROM `v4_nation_marks` WHERE `points` < 0') === 0, 'one who does not says no, and it costs nothing');
check(nation_says('ties_border', ['a' => $P, 'b' => $A, 'arg' => 'shut'], 2)['ok'] && nation_border($A, $P) === 'shut' && nation_border($P, $A) === 'open', 'they can shut their border to residents');
check(!nation_says('ties_border', ['a' => $P, 'b' => $Q, 'arg' => 'shut'], 2)['ok'], 'though not to a player\'s city');
check(nation_says('ties_border', ['a' => $P, 'b' => $A, 'arg' => 'open'], 2)['ok'] && nation_border($A, $P) === 'open' && !nation_says('ties_border', ['a' => $P, 'b' => $B, 'arg' => 'shut'], 2)['ok'], 'and open it, and that is it for today');
check(nation_says('ties_letter', ['a' => $P, 'b' => $B], 2)['ok'] && !nation_says('ties_letter', ['a' => $P, 'b' => $A], 2)['ok'] && $one("SELECT COUNT(*) FROM `v4_nation_marks` WHERE `kind` = 'kind' AND `points` > 0") === 1, 'a kind letter a day');
$db->exec("UPDATE `v4_hall_terms` SET `ousted` = 1 WHERE `city` = ?", [$P]);
check(!nation_says('ties_letter', ['a' => $P, 'b' => $A], 2)['ok'], 'and nothing without the office');

echo "\n# the levers\n";
$world(['kind', 'kind', 'hot', 'hot', 'hot']);
$tie($A, $B, 50);
$got = $hands(4, 'pull', 'ties_trade', (string)json_encode(['a' => $A, 'b' => $B]));
check(count(array_filter($got, fn (?array $g): bool => !empty($g['ok']))) === 1, 'four pulls are one offer', $got);
$run($T + 9 * 3600);
check(nation_deal($A, $B, 'trade') !== null, 'and the other Don signs');
$r = nation_pull('ties_embargo', ['a' => $A, 'b' => $B], 1);
check(!$r['ok'] && str_contains($r['why'], 'will not do it') && str_contains($r['why'], '(-') && nation_deal($A, $B, 'embargo') === null, 'who would not, does not, and the reasons are given', $r);
$plan = $GLOBALS['mcc_nation_levers']['ties_embargo']['plan'](['a' => $A, 'b' => $B, 'id' => 0, 'arg' => '']);
check(count($plan) === 3 && str_contains($plan[0], 'will not'), 'the second look says so before', $plan);
$tie($C, $D, -90);
$r = nation_pull('ties_embargo', ['a' => $C, 'b' => $D], 1);
check($r['ok'] && nation_deal($C, $D, 'embargo') !== null && !nation_pull('ties_trade', ['a' => $C, 'b' => $D], 1)['ok'], 'and who would, does', $r);
$emb = nation_deal($C, $D, 'embargo');
$pub = json_encode(nation_cards(false));
$all = json_encode(nation_cards(true));
check(!str_contains($pub, 'had a word') && str_contains($all, 'had a word') && !str_contains($pub, 'ties_tear') && str_contains($all, 'ties_tear'), 'only staff read that somebody had a word');
$loan = nation_deal_make('debt', $E, $A, 50000, 7, '', $T);
nation_fresh();
$r = nation_pull('ties_call', ['id' => $loan], 1);
check($r['ok'] === (nation_deals()[$loan]['ends'] < $T + 7 * 3600), 'a debt can be called in, if the lender will', $r);
$r = nation_pull('ties_tear', ['id' => $loan], 1);
check($r['ok'] === !isset(nation_deals()[$loan]), 'or forgiven', $r);
check(!nation_pull('ties_tear', ['id' => 999999], 1)['ok'] && !nation_pull('ties_call', ['id' => $emb['id']], 1)['ok'], 'and nothing is done to what is not there');
$tr = nation_deal($A, $B, 'trade');
$sum = $funds();
$tie($A, $B, -90);
$r = nation_pull('ties_tear', ['id' => $tr['id']], 1);
nation_fresh();
check($r['ok'] && nation_deal($A, $B, 'trade') === null && $funds() === $sum && max($fund($A), $fund($B)) > 5000000 && $one("SELECT COUNT(*) FROM `v4_nation_marks` WHERE `kind` = 'trade_tear' AND `points` < 0") === 1, 'whoever tears up a deal pays the other for it, and is remembered', $r);
foreach ([['insult', 'food'], ['kind', 'kind'], ['kind', 'gift'], ['kind', 'sorry'], ['smooth', 'choir'], ['poison', 'cargo']] as [$k, $x]) {
    $r = nation_pull("ties_{$k}", ['a' => $B, 'b' => $E, 'arg' => $x], 1);
    check($r['ok'], "{$k}, {$x}", $r);
}
check(!nation_pull('ties_smooth', ['a' => $E, 'b' => $B, 'arg' => 'match'], 1)['ok'], 'and no second choir the same afternoon');
$r = [nation_pull('ties_toll', ['a' => $N, 'b' => $A], 1), nation_pull('ties_pact', ['a' => $A, 'b' => $N], 1)];
check(!$r[0]['ok'] && !$r[1]['ok'], 'a caretaker signs nothing');
check($funds() === $sum, 'all the money is still in the funds');

echo "\n# everybody goes home in the end\n";
$world(['sly', 'hot', 'cold', 'proud', 'nervy']);
$now = $T;
$sum = $funds();
$beyond = 0;
for ($i = 0; $i < 700; $i++) {                           // some weeks of it, at its own pace
    nation_fresh();
    $next = nation_ties_step($now);
    $beyond += $next < $now ? 1 : 0;
    $now = max($now + 45, $next);
}
check($now > $T + 14 * 86400 && $beyond === 0 && $funds() === $sum && $one('SELECT COUNT(*) FROM `v4_hall_fund` WHERE `balance` < ?', [MCC_NATION_FLOOR]) === 0, 'weeks of it, and not a dollar more or less', [($now - $T) / 86400, $funds() - $sum]);
check($one('SELECT COUNT(*) FROM `v4_nation_deals`') > 20 && $one("SELECT COUNT(DISTINCT `kind`) FROM `v4_nation_deals`") >= 5, 'and they were not idle', $db->all('SELECT `kind`, `how`, COUNT(*) AS `n` FROM `v4_nation_deals` GROUP BY `kind`, `how`'));
check($one("SELECT COUNT(*) FROM `v4_nation_deals` WHERE (`b` IN (?, ?) AND `kind` NOT IN ('trade', 'pact', 'kind', 'gift')) OR `a` IN (?, ?)", [$P, $Q, $P, $Q]) === 0 && $fund($P) === 5000000 && $fund($Q) === 5000000, 'nothing but offers and good words reached a player\'s city');
$open = $db->all("SELECT * FROM `v4_nation_deals` WHERE `slot` IS NOT NULL");
$db->exec('DELETE FROM `v4_hall_terms` WHERE `userid` > 10');                       // and nobody left to begin anything
nation_fresh();
$later = $now + 100 * 86400;
$n = $run($later, 200);
check($one("SELECT COUNT(*) FROM `v4_nation_deals` WHERE `slot` IS NOT NULL AND `kind` <> 'debt' AND (`kind` <> 'cold' OR `at` < ?)", [$later]) === 0, 'without a Don everything runs out by itself, and nothing begins but what two bitter cities do without one',
    $db->all('SELECT * FROM `v4_nation_deals` WHERE `slot` IS NOT NULL'));
check($n <= count($open) * 3 + 5, 'and a hundred days of standing still are no more work than one', [$n, count($open)]);

echo "\n# small print\n";
$long = [];
$words = require 'engine/nation/deals.php';
$names = array_map(city_name(...), $cities);
usort($names, fn (string $x, string $y): int => strlen($y) <=> strlen($x));
foreach ($words as $k => $lines) {
    foreach ($lines as $l) {
        $said = strtr($l, ['{a}' => $names[0], '{b}' => $names[1], '{who}' => "Bartholomew Nightshade, Don of {$names[0]},", '{n}' => '$250,000']);
        (strlen($said) > 190 || preg_match('/\{\w+\}/', $said)) && $long[] = $said;
    }
    !str_starts_with($k, 'mark_') && count($lines) < 3 && $long[] = $k;
}
check(!$long, 'every line fits, and there are three of each', $long);
$world();
foreach (['trade', 'pact', 'toll', 'embargo', 'shut', 'debt'] as $i => $k) {
    nation_deal_make($k, [$A, $A, $A, $B, $B, $C][$i], [$B, $C, $D, $D, $E, $E][$i], 5000, 5, "A line about {$k}.", $T);
}
$asked = function (callable $do) use ($db): int {
    nation_fresh();
    nation_don(array_key_first(hall_state()));
    $was = (int)($db->row("SHOW SESSION STATUS LIKE 'Questions'")['Value'] ?? 0);
    $do();
    return (int)($db->row("SHOW SESSION STATUS LIKE 'Questions'")['Value'] ?? 0) - $was - 1;
};
$q = [$asked(fn () => nation_ties_cards(true)), $asked(fn () => nation_ties_past(true)), $asked(fn () => nation_ties_live()), $asked(fn () => nation_ties_trade($A)), $asked(fn () => [nation_border($A, $B), nation_border($D, $A), nation_border($E, $B)])];
echo '      queries: ' . implode(', ', $q) . "\n";
check($q[0] <= 4 && $q[1] <= 2 && $q[2] <= 2 && $q[3] <= 1 && $q[4] <= 2, 'the pages ask little', $q);
$now_players = $players();
check($now_players['users'] === $before['users'] && $now_players['bags'] === $before['bags'], 'and after all that no player has a dollar, a day or a thing more or less');
$said = trim((string)file_get_contents($errors));
unlink($errors);
check($said === '', 'nothing went wrong quietly', $said);
echo "\n" . ($failed ? "{$failed} failed" : 'all good') . "\n";
exit($failed ? 1 : 0);
