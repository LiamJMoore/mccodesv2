<?php
/** LMCodes: what a player is known for, and what the gym says of a stat: the rules and the sums, against the database. Run by tests/v4/up_build.py. */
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
$userid = 2;
$ir = $db->row('SELECT * FROM `users` WHERE `userid` = 2');
$now = 1800000000;                         // no test here asks what day it is, and nothing is left to chance
$give = function (int $u, array $rows) use ($db): void {
    $db->exec('DELETE FROM `v4_skills` WHERE `userid` = ?', [$u]);
    foreach ($rows as $k => $n) {
        $db->insert('v4_skills', ['userid' => $u, 'skill' => $k, 'ranks' => $n]);
    }
    ability_forget($u);
};
$fresh = function (int $u = 2) use ($db): void {
    $db->exec('DELETE FROM `v4_abilities` WHERE `userid` = ?', [$u]);
    $db->exec('DELETE FROM `v3_perk_uses` WHERE `userid` = ?', [$u]);
};
$is = function (int $u = 2): ?array {
    ability_forget($u);
    return ability_of($u);
};
$money = fn (): int => (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = 2');

// ---- the list
$wrong = [];
foreach (MCC_ABILITIES as $k => $a) {
    $wrong[] = strlen("way_{$k}2") <= 20 && strlen($k) <= 8 && count($a['ways']) === 3 && !isset(MCC_SKILLS["do_{$k}"]) ? null : $k;
}
check(array_filter($wrong) === [] && array_count_values(array_column(MCC_ABILITIES, 'line')) === ['shadow' => 2, 'muscle' => 2, 'money' => 2], 'two abilities at the end of each line, each with three ways', $wrong);
check(array_sum(array_column(MCC_SKILLS, 'ranks')) === 57 && skill_all(array_column(array_map(fn ($k, $s) => [$k, $s['ranks']], array_keys(MCC_SKILLS), MCC_SKILLS), 1, 0)) === false, 'there is something to buy after the last skill');
$all = array_combine(array_keys(MCC_SKILLS), array_column(MCC_SKILLS, 'ranks'));
foreach (MCC_ABILITIES as $k => $a) {
    $all += ["way_{$k}2" => 1, "way_{$k}3" => 1];
}
check(skill_spent($all) === 117 && skill_all($all) && skill_spent($all + ['do_talk' => 3]) === 117, 'it lasts to level 117, and being known for something costs no points', skill_spent($all));
foreach (MCC_SKILL_LINES as $l => $x) {
    $wrong[] = array_sum(ability_road($l)) <= 19 && MCC_SKILLS[ability_end($l)]['line'] === $l ? null : $l;
}
check(array_filter($wrong) === [], 'the road to the end of a line stays in the line', $wrong);

// ---- choosing
$db->exec('UPDATE `users` SET `level` = 57 WHERE `userid` = 2');
$fresh();
$give(2, ['fingers' => 3]);
check(ability_choose(2, 'talk', $now) !== null && $is() === null, 'not before the end of the line');
check(ability_choose(2, 'nonsense', $now) !== null, 'nor for something that is not there');
$give(2, ['ghost' => 1, 'house' => 1]);
check(ability_choose(2, 'rise', $now) !== null && ability_choose(2, 'talk', $now) === null && $is() === ['key' => 'talk', 'way' => 1], 'at the end of it, at once, and only of that line');
check(ability_choose(2, 'bill', $now + MCC_ABILITY_WEEK - 1) !== null && $is()['key'] === 'talk', 'a second short of a week is too soon to change');
check(ability_choose(2, 'bill', $now + MCC_ABILITY_WEEK) === null && $is()['key'] === 'bill' && (int)$db->value("SELECT COUNT(*) FROM `v4_skills` WHERE `userid` = 2 AND `skill` LIKE 'do\\_%'") === 1, 'after a week it changes, and there is one at a time');
$at = $now + MCC_ABILITY_WEEK;
$db->exec('DELETE FROM `v4_skill_resets` WHERE `userid` = 2');
check(skill_reset(2, 0) === null && $is() === null, 'giving the points back takes it away');
$give(2, ['ghost' => 1, 'house' => 1]);
check(ability_choose(2, 'talk', $at + 60) !== null && ability_choose(2, 'bill', $at + 60) === null, 'and does not get round the week: only the same one can be taken up again');
check(ability_choose(2, 'talk', $at + MCC_ABILITY_WEEK) === null, 'which does not start the week again either');

// ---- the ways
$give(2, ['ghost' => 1, 'do_talk' => 1]);
$db->exec('UPDATE `users` SET `level` = 5 WHERE `userid` = 2');
check(ability_learn(2, 'talk', 2) !== null, 'another way takes five points');
$db->exec('UPDATE `users` SET `level` = 6 WHERE `userid` = 2');
check(ability_learn(2, 'talk', 2) === null && ability_learn(2, 'talk', 2) !== null && ability_learn(2, 'talk', 3) !== null && ability_learn(2, 'talk', 4) !== null && ability_learn(2, 'talk', 1) !== null, 'and they are spent once');
check(skill_buy(2, 'fingers') !== null, 'points in a way are not there for a skill');
check(ability_turn(2, 3) !== null && ability_turn(2, 2) === null && $is() === ['key' => 'talk', 'way' => 2], 'you do it the ways you know');

// ---- one use a day, whatever you are known for
$c = $db->row('SELECT * FROM `crimes` ORDER BY `crimeSUCCESSMUNY` DESC LIMIT 1');
$out = ['money' => 0, 'jail' => 10];
$jail = fn () => $db->exec('UPDATE `users` SET `jail` = 10, `jail_reason` = ?, `money` = 1000000, `level` = 50 WHERE `userid` = 2', [$c['crimeJREASON']]);
$heat = fn (): float => (float)$db->value('SELECT `points` FROM `v4_heat` WHERE `userid` = 2', [], 0) / 100;      // kept in hundredths
$db->exec('DELETE FROM `v4_heat` WHERE `userid` = 2');
heat_add(2, 20, 'x');
$twenty = $heat();                         // the city may be making twenty points of heat more or less than that
foreach ([1 => [0, 0, $twenty], 2 => [0, 100000, 0], 3 => [4, 0, 0]] as $way => [$stay, $cost, $hot]) {
    $fresh();
    $db->exec('DELETE FROM `v4_heat` WHERE `userid` = 2');
    $give(2, ['ghost' => 1, 'do_talk' => $way, 'way_talk2' => 1, 'way_talk3' => 1]);
    $jail();
    ability_crime(2, $c, 'jail', $out);
    $r = ability_use(2, 'talk');
    check(!isset($r['why']) && (int)$db->value('SELECT `jail` FROM `users` WHERE `userid` = 2') === $stay && $money() === 1000000 - $cost && abs($heat() - $hot) < 1, "out of a cell, way {$way}", [$r, $money(), $heat()]);
}
$jail();
ability_crime(2, $c, 'jail', $out);
check(isset(ability_use(2, 'talk')['why']) && (int)$db->value('SELECT `jail` FROM `users` WHERE `userid` = 2') === 10, 'and once a day');
$fresh();
$jail();
ability_crime(2, $c, 'jail', $out);
$db->exec('UPDATE `users` SET `jail_reason` = ? WHERE `userid` = 2', ['something else']);
check(isset(ability_use(2, 'talk')['why']) && perk_used_today(2, 'ability') === 0, 'not out of a cell you are in for something else, and that does not use it up');

// ---- the bill
$bill = ability_sum((int)$c['crimeSUCCESSMUNY'], 30, 50);
check($bill > 0 && $bill <= days_share(MCC_ABILITY_CAP, 50), 'a bill has a ceiling');
foreach ([1, 2, 3] as $way) {
    $fresh();
    $give(2, ['house' => 1, 'do_bill' => $way]);
    $db->exec('UPDATE `users` SET `jail` = 0, `money` = 0, `exp` = 0, `brave` = 0, `maxbrave` = 100, `level` = 50 WHERE `userid` = 2');
    ability_crime(2, $c, 'fail', ['money' => 0, 'jail' => 0]);
    $r = ability_use(2, 'bill');
    $u = $db->row('SELECT `money`, `exp`, `brave` FROM `users` WHERE `userid` = 2');
    check(!isset($r['why']) && [(int)$u['money'] === $bill, (float)$u['exp'] > 0, (int)$u['brave'] > 0] === [$way === 1, $way === 2, $way === 3] && (int)$u['brave'] <= 16, "a bill, way {$way}", $u);
}
$fresh();
$give(2, ['house' => 1, 'do_bill' => 1]);
ability_crime(2, $c, 'win', ['money' => 500, 'jail' => 0]);
check(isset(ability_use(2, 'bill')['why']), 'nobody is billed for a job that paid');
ability_crime(2, $c, 'fail', ['money' => 0, 'jail' => 0]);
check(isset(ability_use(2, 'bill', time() + MCC_ABILITY_OFFER + 1)['why']), 'nor after a quarter of an hour');

// ---- the better buyer
$fresh();
$give(2, ['house' => 1, 'do_wait' => 1]);
$db->exec('UPDATE `users` SET `money` = 900 WHERE `userid` = 2');
ability_crime(2, $c, 'win', ['money' => 1000, 'jail' => 0]);
check(isset(ability_use(2, 'wait', $n = time())['why']) && $money() === 900, 'what has been spent cannot be left with him');
$db->exec('UPDATE `users` SET `money` = 1500 WHERE `userid` = 2');
check(!isset(ability_use(2, 'wait', $n)['why']) && $money() === 500 && is_string(ability_fetch(2, $n + 20 * 3600 - 1)), 'he takes it, and is not back early');
$give(2, []);
check(ability_fetch(2, $n + 20 * 3600) === 1300 && $money() === 1800 && is_string(ability_fetch(2, $n + 21 * 3600)), 'he brings 30% more, once, whatever you are known for by then', $money());

// ---- the side door
$turns = [];
foreach (chase_turns() as $id => $t) {
    $turns[$t['mode']][] = $id;
}
$run = function (int $step = 0) use ($db, $turns): int {
    $db->exec("DELETE FROM `v4_chases` WHERE `userid` = 2");
    return (int)$db->insert('v4_chases', ['userid' => 2, 'gap' => 3, 'heat' => 4, 'ride' => '', 'city' => 1, 'why' => 'x', 'step' => $step, 'turns' => json_encode(array_map(fn ($t) => array_slice($t, 0, 6), $turns)), 'log' => '[]', 'result' => '[]', 'started' => time(), 'touched' => time()]);
};
foreach ([1 => 40, 2 => 0, 3 => 0] as $way => $off) {
    $fresh();
    $give(2, ['ghost' => 1, 'do_side' => $way]);
    $db->exec('DELETE FROM `v4_heat` WHERE `userid` = 2');
    $db->exec('UPDATE `users` SET `jail` = 0, `money` = 10000000, `exp` = 0 WHERE `userid` = 2');
    heat_add(2, 70, 'x');
    $hot = $heat();
    $id = $run();
    $r = ability_use(2, 'side');
    $ch = $db->row('SELECT * FROM `v4_chases` WHERE `id` = ?', [$id]);
    $rest = (int)$db->value('SELECT `chase_at` FROM `v4_heat` WHERE `userid` = 2');
    check(!isset($r['why']) && $ch['state'] === 'scrape' && abs($hot - $off - $heat()) < 1.5 && ($way === 3) === ($rest > time() + 3 * 3600) && ($way === 3) === ($money() < 10000000) && (float)$db->value('SELECT `exp` FROM `users` WHERE `userid` = 2') === 0.0, "gone by the side door, way {$way}", [$r, $heat(), $rest]);
}
$fresh();
$run(1);
check(isset(ability_use(2, 'side')['why']), 'not once the chase has begun');

// ---- fights: every roll fixed by what the kits are
$kit = fn (array $more = []): array => $more + ['level' => 10, 'strength' => 1e9, 'agility' => 1e9, 'guard' => 1, 'max' => 500, 'weapons' => ['primary' => [1, 40]], 'armour_id' => 0, 'armour' => 0, 'damage_bonus' => 0, 'guard_bonus' => 0];
$bout = fn (array $a, array $d, string $tell = 'strike'): array => ['attacker' => 2, 'defender' => 3, 'state' => 'on', 'turn' => 0, 'a_hp' => 500, 'd_hp' => 500, 'a_max' => 500, 'd_max' => 500, 'a_edge' => 0, 'd_edge' => 0, 'tell' => $tell, 'pace' => 1.0, 'kit' => ['a' => $a, 'd' => $d], 'log' => []];
$until = function (callable $make, callable $good): ?array {              // a blow may miss, so the same turn is played until one lands
    for ($i = 0; $i < 400; $i++) {
        if ($good($f = $make())) {
            return $f;
        }
    }
    return null;
};
$fresh(3);
$f = $until(function () use ($fresh, $bout, $kit) { $fresh(3); return fight_round($bout($kit(), $kit(['rise' => 1, 'agility' => 1])), 'strike', 'primary'); }, fn ($f) => $f['log'][0]['result'] !== 'miss');
check($f !== null && $f['state'] === 'on' && $f['d_hp'] === 50 && ($f['log'][0]['rise'] ?? 0) === 1 && count($f['log']) === 1 && perk_used_today(3, 'ability') === 1 && !isset($f['kit']['d']['rise']), 'the finishing blow does not finish, and getting up is all they do that turn', $f['log'] ?? null);
check((int)$db->value("SELECT COUNT(*) FROM `events` WHERE `evUSER` = 3 AND `evTEXT` LIKE '%had you down%'") > 0, 'and they hear of it');
$f = $until(fn () => fight_round($bout($kit(), $kit(['rise' => 1, 'agility' => 1])), 'strike', 'primary'), fn ($f) => $f['log'][0]['result'] !== 'miss');
check($f !== null && $f['state'] === 'won' && $f['d_hp'] === 0, 'a second fight the same day, begun before the first was over, ends as fights do');
$give(3, ['standing' => 1, 'do_rise' => 3]);
$fresh(3);
check(ability_arm(3, 2, [], [])[0] === [] && ability_arm(2, 3, [], [])[1] === ['rise' => 3], 'on your own doorstep means only when somebody else started it');
$give(3, ['standing' => 1, 'do_feint' => 1]);
check(ability_arm(3, 2, [], [])[0] === ['feint' => 1] && ability_arm(2, 3, [], [])[1] === [], 'and a feint is only for whoever started');
$soft = $kit(['strength' => 1, 'max' => 500]);
$f = fight_round($bout($soft + ['feint' => 1], $kit(), 'heavy'), 'strike', 'primary', 1);
check($f['log'][1]['side'] === 'd' && $f['log'][1]['result'] === 'miss' && $f['a_hp'] === 500 && $f['log'][0]['feint'] === 1 && !isset($f['kit']['a']['feint']), 'a feint: what they throw hits nothing');
$f = fight_round($bout(['agility' => 1] + $soft, $kit()), 'strike', 'primary', 2);
check($f['a_edge'] === 2 && !isset($f['kit']['a']['taken'], $f['kit']['a']['step']), 'close work leaves an edge, and nothing else behind it');
$fresh();
$fight = $bout($soft + ['feint' => 2], $kit());
check(ability_feint_claim(2, $fight) === 2 && ability_feint_claim(2, $fight) === 0 && ability_feint_claim(2, $bout($soft, $kit())) === 0, 'and it is claimed once a day');

// ---- a level
$level = function (int $from, int $to, array $rows) use ($give, $ir): string {
    $give(2, $rows);
    $_SESSION['levelled'] = [$from, 999999];
    return levelup_show(['userid' => 2, 'level' => $to, 'maxbrave' => 999999] + $ir);
};
$skills = array_combine(array_keys(MCC_SKILLS), array_column(MCC_SKILLS, 'ranks'));
check(str_contains($level(4, 5, []), 'Spend the points') && str_contains($level(18, 19, ['ghost' => 1]), 'Choose what you are known for') && !str_contains($level(18, 19, ['ghost' => 1, 'do_side' => 1]), 'Choose what you are known for'), 'a level says what there is to spend it on');
check(str_contains($level(58, 59, $skills), 'and you have 2.') && str_contains($level(61, 62, $skills), 'enough for another way'), 'after the last skill it says what the points are for');
$say = $level(118, 119, $all);
check(!str_contains($say, 'Spend') && !str_contains($say, 'skill point') && str_contains($say, 'no skill left'), 'and when there is nothing left to buy it does not say to spend');

// ---- an heir
$give(2, $was = ['ghost' => 1, 'do_talk' => 2, 'way_talk2' => 1]);
$keep = $db->all('SELECT `skill`, `ranks` FROM `v4_skills` WHERE `userid` = 2');
check(ability_in(array_map('intval', array_column($keep, 'ranks', 'skill'))) === ['key' => 'talk', 'way' => 2], 'what an undone retirement gives back is all of it');

// ---- what the gym says
$who = ['level' => 20, 'strength' => 400.0, 'agility' => 900.0, 'guard' => 5000.0, 'labour' => 30000.0, 'IQ' => 1000.0];
$books = ['walks in the streets' => streets_book(), 'police chases' => chase_turns(), 'the port' => port_scenes()];
$has = function (array $book, string $stat): bool {
    foreach ($book as $e) {
        foreach ($e['ways'] as $w) {
            if ($w['stat'] === $stat) {
                return true;
            }
        }
    }
    return false;
};
foreach (MCC_GYM_BY_STREET as $stat => $where) {
    foreach ($books as $name => $book) {
        $wrong[] = $has($book, $stat) === in_array($name, $where, true) ? null : "{$stat}: {$name}";
    }
    $wrong[] = in_array($stat, array_column(array_column(MCC_WEATHER_DEEDS, 'b'), 1), true) === in_array('rare weather', $where, true) ? null : "{$stat}: weather";
    $wrong[] = str_contains((string)file_get_contents('engine/cabs/road.php'), " {$stat} ") || $stat === 'agility' ? (in_array('cab fares', $where, true) ? null : "{$stat}: cabs") : (in_array('cab fares', $where, true) ? "{$stat}: cabs" : null);
    foreach (stat_does($stat, $who)['next'] as [$for, $need]) {
        $rule = $for === 'street work' ? fn (float $n): int => streets_skill($n, 20) : function (float $n) use ($for, $stat, $who): int {
            foreach (MCC_CAPER_TRADES as $k => $t) {
                if (lcfirst($t['name']) === $for) {
                    return caper_stats($k, [$stat => $n] + $who);
                }
            }
            return -99;
        };
        $wrong[] = $rule($need) > $rule($who[$stat]) && $rule($need * 0.99) === $rule($who[$stat]) ? null : "{$stat}: next for {$for} at {$need}";
    }
}
check(array_filter($wrong) === [], 'the gym lists what the books really ask, and the next point is where it says', array_values(array_filter($wrong)));
check(stat_stands('strength', caper_usual('strength', 20), 20)['at'] === 50 && stat_stands('strength', 0.0, 20)['word'] === 'Far behind' && stat_stands('strength', 1e12, 20)['word'] === 'Far ahead', 'usual is the middle of the line');
$monday = 1798416000 - (int)date('Z', 1798416000);        // 28 December 2026, a Monday, at midnight here
check(gym_week($monday) === gym_week($monday - 1) + 1 && gym_week($monday + 7 * 86400 - 1) === gym_week($monday) && gym_week_text(gym_week($monday)) === '28 December', 'a week runs from Monday to Sunday', gym_week_text(gym_week($monday)));
$db->exec('DELETE FROM `v4_gym_weeks` WHERE `userid` = 2');
$w = gym_week($now);
foreach ([[-40, 90.0], [-3, 20.0], [0, 5.0], [0, 5.0]] as [$ago, $gain]) {
    $db->transaction(fn () => gym_week_add(2, 10, $gain, $now + $ago * 7 * 86400));
}
$r = $db->row('SELECT ' . MCC_GYM_DIARY_SQL, [2, $w - MCC_GYM_DIARY, 2]);
$d = gym_diary((string)$r['weeks'], (string)$r['best']);
check(array_map('intval', array_keys($d['weeks'])) === [$w - 3, $w] && $d['weeks'][$w][1] === 20.0 && $d['weeks'][$w][2] === 10.0 && (int)$d['best'][0] === $w - 40, 'a row a week, twelve weeks on the page, and the best one for ever', $d);
echo $bad ? "{$bad} FAILED\n" : "build done\n";
exit($bad ? 1 : 0);
