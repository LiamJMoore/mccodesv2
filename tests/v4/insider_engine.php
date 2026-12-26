<?php
/** The insider's rules, called directly: what each use does elsewhere, the chances rolled against the chances shown, the four ends, the clock. Run by tests/v4/insider.py. */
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
require 'class/class_db_mysqli.php';
$db = new database();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
$set = array_column($db->all('SELECT `conf_name`, `conf_value` FROM `settings`'), 'conf_value', 'conf_name');
$bad = 0;
function check(bool $ok, string $what, mixed $more = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $more === '' ? '' : "\n      " . substr((string)json_encode($more), 0, 600)) . "\n";
    $bad += $ok ? 0 : 1;
}
function n(string $q, array $p = []): int
{
    global $db;
    return (int)$db->value($q, $p, 0);
}
const ME = 2;
const OTHER = 3;
$yard = n("SELECT `jID` FROM `jobs` WHERE `jNAME` = 'Harbour Yard'");
/** At work in the yard, trusted, with an empty locker. */
function fresh(int $level = 20): void
{
    global $db, $yard;
    foreach (['v4_insider', 'v4_insider_know', 'v4_insider_asks', 'v4_insider_blamed', 'v4_insider_jobs', 'v4_career', 'v4_law', 'v4_law_cases', 'v4_heat', 'v4_heists', 'v4_heist_crew', 'v4_heist_players', 'v4_scores', 'v4_score_crew', 'v4_score_players', 'v4_marks'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    $db->run('UPDATE `users` SET `job` = ?, `jobrank` = (SELECT `jFIRST` FROM `jobs` WHERE `jID` = ?), `level` = ?, `money` = 1000000, `jail` = 0, `hospital` = 0, `gang` = 0, `energy` = `maxenergy`, `brave` = `maxbrave` WHERE `userid` = ?', [$yard, $yard, $level, ME]);
    $db->run("UPDATE `users` SET `level` = ?, `money` = 1000000, `job` = 0, `lastip` = '', `lastip_login` = '' WHERE `userid` = ?", [$level, OTHER]);
    $db->run("UPDATE `users` SET `lastip` = '', `lastip_login` = '' WHERE `userid` = ?", [ME]);
    career_of(ME);
    $db->run('UPDATE `v4_career` SET `standing` = 60, `here` = 9, `total` = 9 WHERE `userid` = ?', [ME]);
    insider_arrive(ME);
    $db->exec('DELETE FROM `v4_insider_know`');
    $db->exec('UPDATE `v4_insider` SET `points` = 0');
}
function shifts(int $n): array
{
    global $db;
    $db->run('UPDATE `v4_career` SET `total` = `total` + ? WHERE `userid` = ?', [$n, ME]);
    return insider_arrive(ME);
}
function plan(array $with): void
{
    global $db;
    $me = insider_me(ME);
    $db->run('UPDATE `v4_insider` SET `plan` = ? WHERE `userid` = ?', [json_encode($with + $me['plan']), ME]);
}
function give(string $what, int $to = ME, int $bought = 0): int
{
    return insider_give($to, $what, $bought);
}
function seq(): int
{
    return insider_me(ME)['seq'];
}
$find = function (string $form, string $trade = 'docks'): string {
    foreach (insider_book()[$trade]['spots'] as $s => $spot) {
        foreach ($spot[2] as $i => $p) {
            if ($p[0] === $form) {
                return "{$trade}.{$s}.{$i}";
            }
        }
    }
    return '';
};

// the books
$odd = [];
foreach (insider_book() as $t => $b) {
    foreach (insider_forms_of($t) as $f) {
        $odd = isset(MCC_INSIDER_FORMS[$f]) ? $odd : [...$odd, $t];
    }
    if (!isset(MCC_CAREERS[$t], MCC_INSIDER_METHODS[$b['eye'][2]]) || count($b['spots']) !== 3 || count($b['job'][2]) !== 3 || count($b['job'][3]) !== 3) {
        $odd[] = $t;
    }
}
check(!$odd && count(insider_book()) === 9, 'nine trades, each with three places to look, a detective with a method and a job of its own', $odd);

// ---- what turns up
fresh();
$got = shifts(1);
check(!$got['found'], 'one shift is not always enough');
$got = shifts(2);
$k = insider_held(ME);
check(count($got['found']) === 1 && count($k) === 1 && reset($k)['trade'] === 'docks' && reset($k)['until'] > time() + 2 * 86400, 'the third shift turns something up, from this trade, with a date on it', $got);
check(insider_arrive(ME)['found'] === [], 'looking again turns up nothing more');
shifts(40);
check(count(insider_held(ME)) <= 4 && insider_me(ME)['shifts'] === insider_me(ME)['done'], 'a long time away counts for a week, and four is all it holds');
$db->exec("UPDATE `v4_insider_know` SET `until` = " . (time() - 5));
$old = n('SELECT MIN(`id`) FROM `v4_insider_know`');
check(insider_held(ME) === [] && is_string(insider_use(ME, $old, 'sell', 'bell')), 'after its date it is nothing');

// ---- what it is good for
fresh();
$k = give($find('key'));
check(is_string(insider_use(ME, $k, 'heist')), 'no crew, no use');
$open = heist_open(ME, array_key_first(MCC_HEIST_JOBS), heist_places(array_key_first(MCC_HEIST_JOBS))[0], 'none');
$r = insider_use(ME, $k, 'heist');
check($open === null && is_array($r) && insider_bonus(ME, 'heist_success') === 6 && insider_bonus(OTHER, 'heist_success') === 0 && insider_bonus(ME, 'crime_success') === 0, 'a key is six points on this heist, for them alone', [$open, $r]);
$two = give($find('tip'));
check(is_string(insider_use(ME, $two, 'heist')) && is_string(insider_use(ME, $k, 'sell', 'sable')), 'one for each heist, and it cannot be sold as well');
heist_leave(ME, heist_player(ME)['heist']);
$GLOBALS['mcc_insider_heist'] = [];
check(insider_bonus(ME, 'heist_success') === 0 && count(insider_held(ME)) === 2, 'the crew breaks up: they have it back, and the points are gone');

$why = score_take_on(ME, MCC_SCORE_JOBS[0], '', 'none');
$cash = n('SELECT `money` FROM `users` WHERE `userid` = 2');
$r = insider_use(ME, $k, 'score');
$s = score_load(score_me(ME)['score']);
check($why === null && is_array($r) && isset($s['prep']['key']) && $cash === n('SELECT `money` FROM `users` WHERE `userid` = 2'), 'a key is the key for a score, for nothing', [$why, $r]);
$three = give($find('key'));
check(is_string(insider_use(ME, $three, 'score')) && n("SELECT `state` = 'held' FROM `v4_insider_know` WHERE `id` = ?", [$three]) === 1, 'the plan has one already, and theirs is kept');
score_prep_drop(ME, $s['id'], 'key');
check($cash === n('SELECT `money` FROM `users` WHERE `userid` = 2'), 'dropping it from the plan pays nothing back');

$db->exec('DELETE FROM `gangs` WHERE `gangID` = 77');
$db->exec("INSERT INTO `gangs` (`gangID`, `gangNAME`, `gangDESC`, `gangRESPECT`, `gangPRESIDENT`, `gangVICEPRES`, `gangCAPACITY`, `gangMONEY`, `gangCRYSTALS`, `gangAMENT`) VALUES (77, 'The Reds', 'Words', 100, 2, 2, 9, 1000000, 100, '')");
$db->exec('UPDATE `users` SET `gang` = 77 WHERE `userid` = 2');
$plan = syn_plans()[array_key_first(syn_plans())];
$key = $plan['key'] ?? array_key_first(syn_plans());
check(is_string(insider_use(ME, $three, 'gang')), 'no operation, no use');
$op = $db->insert('v4_gang_ops', ['gang' => 77, 'plan' => $key, 'name' => 'The Test', 'cut' => 20, 'by' => 2, 'made' => time(), 'at' => time() + 86400, 'cost' => 0, 'log' => '[]', 'state' => 'prep']);
$r = insider_use(ME, $three, 'gang');
check(is_array($r) && n('SELECT `tools` FROM `v4_gang_ops` WHERE `id` = ?', [$op]) === MCC_INSIDER_TURN, 'a key is worth three turns at the tools', $r);
check(is_string(insider_use(ME, $two, 'gang')) && n('SELECT `scout` FROM `v4_gang_ops` WHERE `id` = ?', [$op]) === 0, 'and one such thing is all an operation takes');
$db->exec('DELETE FROM `v4_gang_ops`');

$file = give($find('file'));
check(is_string(insider_use(ME, $file, 'court')), 'no trial, no use');
$case = law_arrest(ME, 4, 'were found with somebody else&rsquo;s ladder');
$stands = fn (): int => count(array_filter(law_case($case)['evidence'], fn (array $e): bool => $e['st'] === 'stands'));
$was = $stands();
$r = insider_use(ME, $file, 'court');
check($case > 0 && is_array($r) && $stands() === $was - 1, 'a paper shakes one thing in the file', $r);
check(is_string(insider_use(ME, give($find('file')), 'court')) && $stands() === $was - 1, 'once for each case');
heat_add(ME, 60, 'were seen');
$h = n('SELECT `points` FROM `v4_heat` WHERE `userid` = 2');
$r = insider_use(ME, give($find('eye')), 'heat');
check(is_array($r) && n('SELECT `points` FROM `v4_heat` WHERE `userid` = 2') < $h, 'a blind eye takes heat off', $r);

fresh();
$c = n('SELECT `money` FROM `users` WHERE `userid` = 2');
$k = give($find('tip'));
$want = insider_price(insider_piece($find('tip')), 'bell', 20);
$r = insider_use(ME, $k, 'sell', 'bell');
check(is_array($r) && n('SELECT `money` FROM `users` WHERE `userid` = 2') - $c === $want && $want < days_work(20) * .09, 'sold for what the button said, under a tenth of a day', $r);
insider_use(ME, give($find('tip')), 'warn');
check(n('SELECT `standing` FROM `v4_career` WHERE `userid` = 2') === 66, 'the boss thinks more of them for a warning');
check(is_string(insider_use(ME, give($find('tip', 'press')), 'warn')), 'but not for somebody else&rsquo;s secrets');
$small = give('f.club.0');
check(insider_price(insider_piece('f.club.0'), 'bell', 20) <= days_work(20) * .05 && is_string(insider_use(ME, $small, 'score')), 'something from a company is worth half, and no use to a score');

// ---- requests
fresh();
$cash = n('SELECT `money` FROM `users` WHERE `userid` = 3');
$r = insider_ask(OTHER, 'docks', 'key', 2);
$ask = n('SELECT `id` FROM `v4_insider_asks`');
$pay = n('SELECT `pay` FROM `v4_insider_asks`');
check(is_array($r) && $cash - n('SELECT `money` FROM `users` WHERE `userid` = 3') === $pay && $pay > 0, 'what is offered is paid in at once');
check(is_string(insider_ask(ME, 'docks', 'key', 1)) && is_string(insider_ask(OTHER, 'nowhere', 'key', 1)) && is_string(insider_ask(OTHER, 'docks', 'key', 9)), 'not for your own trade, for one there is not, nor for a price of your own');
$k = give($find('key'));
$mark = str_repeat('a', 32);
$db->run('INSERT INTO `v4_marks` (`mark`, `userid`, `first_at`, `last_at`) VALUES (?, 2, ?, ?), (?, 3, ?, ?)', [$mark, time(), time(), $mark, time(), time()]);
$r = insider_answer(ME, $ask, $k);
check(is_string($r) && !str_contains($r, 'device') && n("SELECT `state` = 'open' FROM `v4_insider_asks`") === 1, 'two accounts on one device cannot deal, and are not told why', $r);
$db->exec('DELETE FROM `v4_marks`');
check(is_string(insider_answer(ME, $ask, give($find('tip')))) && is_string(insider_answer(OTHER, $ask, $k)), 'not with the wrong thing, nor your own request');
$db->exec('UPDATE `v4_insider_asks` SET `pay` = 5000000');
$mine = n('SELECT `money` FROM `users` WHERE `userid` = 2');
$theirs = n('SELECT `money` FROM `users` WHERE `userid` = 3');
$r = insider_answer(ME, $ask, $k);
$most = days_share(MCC_INSIDER_PAY_MOST, 20);
check(is_array($r) && n('SELECT `money` FROM `users` WHERE `userid` = 2') - $mine === intdiv($most * 90, 100) && n('SELECT `money` FROM `users` WHERE `userid` = 3') - $theirs === 5000000 - $most, 'however much is offered, an answer pays a fifth of a day less a tenth, and the rest goes back', $r);
$held = insider_held(OTHER);
$told = (string)$db->value('SELECT `evTEXT` FROM `events` WHERE `evUSER` = 3 ORDER BY `evID` DESC LIMIT 1');
check(count($held) === 1 && reset($held)['bought'] === 1 && !str_contains($told, 'player1') && is_string(insider_use(OTHER, $k, 'sell', 'sable')), 'it is theirs to use and not to sell, and nobody is named', $told);
insider_ask(OTHER, 'docks', 'tip', 1);
check(is_string(insider_answer(ME, n("SELECT `id` FROM `v4_insider_asks` WHERE `state` = 'open'"), give($find('tip')))), 'the same two cannot deal again for a week');
insider_unmask(ME, $ask);
check(str_contains((string)$db->value('SELECT `evTEXT` FROM `events` WHERE `evUSER` = 3 ORDER BY `evID` DESC LIMIT 1'), 'player1'), 'they give a name when they choose to');
$db->exec("UPDATE `v4_insider_asks` SET `made` = `made` - 80000 WHERE `state` = 'open'");
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'engine_insider_due'");
$set['engine_insider_due'] = '0';
insider_tick();
$told = (string)$db->value('SELECT `evTEXT` FROM `events` WHERE `evUSER` = 3 ORDER BY `evID` DESC LIMIT 1');
check(count(insider_held(OTHER)) === 2 && str_contains($told, 'computer-run') && insider_tick() === false, 'what nobody answers is answered by somebody computer-run, who says so, once', $told);

// ---- the big job
fresh();
$db->exec('UPDATE `v4_career` SET `standing` = 20');
check(is_string(insider_begin(ME, seq())), 'nobody who is not trusted');
$db->exec('UPDATE `v4_career` SET `standing` = 60');
$q = seq();
$r = insider_begin(ME, $q);
check(is_array($r) && is_string(insider_begin(ME, $q)), 'begun once', $r);
$r = insider_hour(ME, seq(), 'ready', 0, true);
$p = insider_me(ME)['plan'];
check(is_array($r) && $p['pips'] === [2, 0, 0] && $p['hours'] === 0 && count($p['log']) === 1 && is_string(insider_hour(ME, seq(), 'ready', 1, false)), 'an hour is two bold steps, one trace, and then there is no hour left', [$r, $p]);
shifts(1);
check(insider_me(ME)['plan']['hours'] === 1 && is_string(insider_go(ME, seq())), 'a shift gives another, and it is not ready yet');
// what the button says is what is rolled
$b = insider_book()['docks'];
$n = 0;
$you = 0;
for ($i = 0; $i < 4000; $i++) {
    $q = ['trade' => 'docks', 'you' => 0, 'men' => [[0, 0, 0], [1, 0, 0]], 'ask' => null, 'owes' => false, 'log' => []];
    $you += insider_trace($q, 18, 55, 'people')['you'] ? 1 : 0;
}
check(abs($you / 40 - 55) < 3.5, 'a bold trace is laid at their door 55 times in 100', $you / 40);
// a colleague taken
plan(['men' => [[0, 59, 0], [1, 0, 0], [2, 0, 0], [3, 0, 0]], 'you' => 40, 'ask' => 0]);
check(is_string(insider_hour(ME, seq(), 'low', 0, false)), 'somebody about to be taken comes first');
$r = insider_speak(ME, seq(), false);
check(is_array($r) && insider_me(ME)['plan']['you'] === 10 && insider_me(ME)['plan']['men'][0][2] === 1 && n("SELECT COUNT(*) FROM `v4_insider_blamed` WHERE `state` = 'gone'") === 1, 'saying nothing takes thirty off, and they are gone');
plan(['ask' => 1, 'you' => 20]);
insider_speak(ME, seq(), true);
check(insider_me(ME)['plan']['you'] === 35 && insider_me(ME)['plan']['owes'] === true, 'speaking up puts fifteen on, and somebody owes them');
$db->exec('UPDATE `v4_insider_blamed` SET `at` = ' . (time() - 5));
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'engine_insider_due'");
$set['engine_insider_due'] = '0';
insider_tick();
$door = insider_door(ME);
$heat = n('SELECT `points` FROM `v4_heat` WHERE `userid` = 2');
check($door !== null && !str_contains($door['say'], '{'), 'they come to the door one day');
$r = insider_face(ME, $door['id'], 'shut');
check(is_array($r) && n('SELECT `points` FROM `v4_heat` WHERE `userid` = 2') > $heat && insider_door(ME) === null && is_string(insider_face(ME, $door['id'], 'pay')), 'a shut door is remembered, and shut once');

/** On the night, everything ready, with this on them. */
$night = function (int $you, array $more = []) use ($db): void {
    fresh();
    insider_begin(ME, seq());
    plan($more + ['pips' => [4, 4, 4], 'you' => $you]);
};
$night(0);
$brave = n('SELECT `brave` FROM `users` WHERE `userid` = 2');
$r = insider_go(ME, seq());
check(is_array($r) && n('SELECT `brave` FROM `users` WHERE `userid` = 2') < $brave && is_string(insider_stop(ME, seq())), 'the night takes brave, and there is no stopping it');
$won = 0;
for ($i = 0; $i < 300; $i++) {
    plan(['step' => 'night', 'moment' => 0, 'you' => 40, 'slips' => 0, 'took' => 0, 'pips' => [2, 2, 2], 'night' => []]);
    $c = insider_chance(insider_me(ME)['plan'], 0, 0);
    $won += insider_moment(ME, seq(), 0)['won'] ? 1 : 0;
}
check($c === 56 && abs($won / 3 - $c) < 11, 'and the chance shown is the chance rolled', [$c, $won / 3]);

// the ends
$after = fn (int $you, array $more = []): mixed => $night($you, $more + ['step' => 'after', 'took' => 100, 'left' => 0, 'night_at' => time()]);
$db->run("INSERT IGNORE INTO `v3_achievements` (`userid`, `ach`, `earned`) VALUES (?, 'inside_jobs_1', 1), (?, 'inside_jobs_10', 1)", [ME, ME]);          // the medals for them pay too, and insider.py has been at it before: this may be the tenth
$haul = insider_haul(20);
$ends = [];
for ($i = 0; $i < 200 && count($ends) < 2; $i++) {
    $after(50);
    $m = n('SELECT `money` FROM `users` WHERE `userid` = 2');
    $x = n('SELECT `exp` FROM `users` WHERE `userid` = 2');
    $e = insider_sit(ME, seq())['end'];
    $ends[$e['how']] ??= [$e, n('SELECT `money` FROM `users` WHERE `userid` = 2') - $m, n('SELECT `job` FROM `users` WHERE `userid` = 2'), n('SELECT `barred` FROM `v4_career` WHERE `userid` = 2'), n('SELECT `exp` FROM `users` WHERE `userid` = 2') - $x];
}
check(isset($ends['stay'], $ends['sacked']) && $ends['stay'][1] === $haul && $ends['stay'][2] === $yard, 'rich, and still employed: all of it, and the job', $ends);
check($ends['sacked'][1] === intdiv($haul, 2) && $ends['sacked'][2] === 0 && $ends['sacked'][3] === $yard, 'shown the door: half of it, no job, and not back soon', $ends);
check($ends['stay'][4] > 0 && $ends['stay'][4] <= level_need(20) / 2, 'and there is something to learn from it, up to half a level', $ends['stay'][4]);
for ($i = 0, $e = null; $i < 100 && ($e['how'] ?? '') !== 'court'; $i++) {
    $after(95);
    $e = insider_sit(ME, seq())['end'];
}
check($e['how'] === 'court' && $e['case'] && law_row(ME)['state'] === 'open' && n('SELECT `job` FROM `users` WHERE `userid` = 2') === 0, 'a court: a real case, on real bail', $e);
$after(30, ['left' => 2]);
$m = n('SELECT `money` FROM `users` WHERE `userid` = 2');
check(is_string(insider_sit(ME, seq())), 'the detective is not ready before the shifts are done');
$q = seq();
$jobs = progress_get(ME, 'inside_jobs');
$e = insider_leave(ME, $q);
$again = insider_leave(ME, $q);
check(is_array($e) && is_string($again) && n('SELECT `money` FROM `users` WHERE `userid` = 2') - $m === (int)round($haul * .8, -1) && n('SELECT `job` FROM `users` WHERE `userid` = 2') === 0, 'gone: four fifths of it, once', [$e, n('SELECT `money` FROM `users` WHERE `userid` = 2') - $m, $haul, is_string($again) ? '' : $again, n('SELECT `job` FROM `users` WHERE `userid` = 2')]);
check(progress_get(ME, 'inside_jobs') === $jobs + 1, 'and it counts for the season once');
check(is_string(insider_begin(ME, seq())), 'and no other for a while');
$after(30, ['left' => 2]);
job_quit(ME);
$e = insider_arrive(ME)['end'];
check(($e['how'] ?? '') === 'gone' && n('SELECT `barred` FROM `v4_career` WHERE `userid` = 2') === $yard, 'leaving the job from its own page is leaving with the money', $e);
$after(0, ['left' => 1]);
shifts(1);
check(insider_me(ME)['plan']['left'] === 0 && insider_me(ME)['plan']['last'] === true && insider_me(ME)['plan']['hours'] === 2, 'after the last shift there is an hour before the detective speaks');
$night(0, ['step' => 'night', 'moment' => 1, 'slips' => 1, 'took' => 50, 'pips' => [0, 0, 0], 'you' => 95]);
for ($i = 0; $i < 80 && insider_me(ME)['plan']; $i++) {
    $r = insider_moment(ME, seq(), 1);
    if (insider_me(ME)['plan']) {
        plan(['step' => 'night', 'moment' => 1, 'slips' => 1, 'you' => 95]);
    }
}
check(($r['end']['how'] ?? '') === 'court' && $r['end']['money'] === 0, 'two slips are a hand on the shoulder, with nothing to keep', $r);

// what is settled stays settled, whatever is pressed in an old tab
$undone = $kept = $told = 0;
for ($i = 0; $i < 40; $i++) {
    $after(50, ['last' => true]);
    $db->run('UPDATE `v4_career` SET `total` = `total` + 1 WHERE `userid` = ?', [ME]);
    $GLOBALS['mcc_insider_news'] = [];
    $r = insider_look_at(ME, 1);
    $undone += insider_me(ME)['plan'] ? 1 : 0;
    $told += ($GLOBALS['mcc_insider_news']['end']['how'] ?? '') === $db->value('SELECT `how` FROM `v4_insider_jobs` WHERE `userid` = 2') ? 1 : 0;
    $kept += is_array($r) ? 1 : 0;
}
check($undone === 0 && $told === 40 && $kept < 40, 'a verdict is rolled once: a button that says no does not undo it, and the page is told', [$undone, $told, $kept]);
$night(0);
$db->run('UPDATE `v4_career` SET `total` = `total` + 1 WHERE `userid` = ?', [ME]);
$q = seq();
$r = insider_hour(ME, $q, 'plant', 9, false);
check(is_string($r) && insider_me(ME)['plan']['hours'] === 2 && seq() === $q + 1 && is_string(insider_hour(ME, seq(), 'plant', 9, false)) && seq() === $q + 1, 'and a shift is counted, once, by a button that did nothing else', $r);

// one thing from the locker for each big job, wherever it came from
$night(0, ['pips' => [0, 0, 0]]);
$one = give($find('key'));
$two = give($find('tip', 'press'), ME, 1);
$at = insider_chances(ME, 0);
$before = insider_uses(insider_held(ME)[$two], insider_me(ME), $at)['mine'];
$r = insider_use(ME, $one, 'mine', '0');
$no = insider_use(ME, $two, 'mine', '1');
check($before === null && is_array($r) && is_string($no) && insider_me(ME)['plan']['pips'] === [2, 0, 0] && isset(insider_held(ME)[$two]) && insider_uses(insider_held(ME)[$two], insider_me(ME), $at)['mine'] !== null,
    'one piece goes into the big job, and a second is kept for something else', [$r, $no]);

// a firm with an accent in its name
fresh();
$name = "Caf\xe9 du Port";
$db->run('UPDATE `jobs` SET `jNAME` = ?, `jTRADE` = ? WHERE `jID` = ?', [$name, 'docks', $yard]);
$r = insider_begin(ME, seq());
$p = insider_me(ME)['plan'];
$e = insider_stop(ME, seq());
$db->run('UPDATE `jobs` SET `jNAME` = ?, `jTRADE` = ? WHERE `jID` = ?', ['Harbour Yard', '', $yard]);
check(is_array($r) && ($p['firm'] ?? '') === $name && ($p['step'] ?? '') === 'prep' && ($e['end']['firm'] ?? '') === $name, 'the big job can be begun at a firm with an accent in its name', [is_array($r), array_keys($p)]);

// the way in from the job page
$_SERVER['SCRIPT_NAME'] = '/job.php';
check(str_contains(insider_sign(['job' => 1]), 'insider.php') && insider_sign(['job' => 0]) === '', 'the job page points here, for people in work');
$_SERVER['SCRIPT_NAME'] = '/gym.php';
check(insider_sign(['job' => 1]) === '', 'and no other page does');

// people with nothing here
$db->exec('DELETE FROM `v4_insider` WHERE `userid` = 4');
$row = insider_me(4);
check($row['new'] && insider_held(4) === [] && insider_door(4) === null && insider_bonus(4, 'heist_success') === 0 && n('SELECT COUNT(*) FROM `v4_insider` WHERE `userid` = 4') === 0, 'whoever never comes here has nothing written about them');
fresh();
$db->exec('DELETE FROM `gangs` WHERE `gangID` = 77');
$db->exec('DELETE FROM `v4_career`');
$db->exec('UPDATE `users` SET `job` = 0, `jobrank` = 0, `gang` = 0 WHERE `userid` = 2');
echo $bad ? "{$bad} failed.\n" : '';
exit($bad ? 1 : 0);
