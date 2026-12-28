<?php
/**
 * LMCodes: how a day of the economy is worked out (engine/mods/EconomyDay.php): the sum, a year of it, and the step that does the work. tests/v4/economy.py runs it against a fresh game:  php tests/v4/economy_engine.php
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
/** The game's database, which can write down what it is asked to change. */
class Watched extends database
{
    public ?array $seen = null;

    public function run(string $sql, array $params = []): mysqli_result|bool
    {
        if ($this->seen !== null && !preg_match('/^\s*(SELECT|START|BEGIN|COMMIT|ROLLBACK|SET)\b/i', $sql)) {
            $this->seen[] = $sql;
        }
        return parent::run($sql, $params);
    }
}
$db = new Watched();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
schema_upgrade();
$set = array_column($db->all('SELECT `conf_name`, `conf_value` FROM `settings`'), 'conf_value', 'conf_name');
$GLOBALS['mcc_db_throw'] = true;                         // as in resident_quietly()
$failed = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $failed;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : "\n      " . substr((string)json_encode($detail, JSON_PARTIAL_OUTPUT_ON_ERROR), 0, 600)) . "\n";
    $failed += $ok ? 0 : 1;
}
$one = fn (string $sql, array $p = []): int => (int)$db->value($sql, $p, 0);
const PRICES = ['bread', 'rent', 'fuel', 'medicine'];

/* ---- the sum, without a database ---- */

$firms = ['cart' => 12, 'brewery' => 8, 'trucks' => 6, 'ships' => 4, 'mine' => 2, 'rig' => 2, 'laundry' => 10, 'airline' => 2, 'garage' => 10];
$town = fn (int $folk, float $part = 0.29): array => ['folk' => $folk, 'jobs' => (int)($part * $folk), 'money' => 400000 * $folk, 'ill' => intdiv($folk, 30), 'firms' => array_map(fn (int $n): float => $n * $folk / 5000, $firms), 'struck' => [], 'crates' => [], 'market' => []];
$towns = [1 => $town(5000), 2 => $town(2000), 3 => $town(400)];
$miles = [1 => [1 => 0, 2 => 100, 3 => 400], 2 => [1 => 100, 2 => 0, 3 => 300], 3 => [1 => 400, 2 => 300, 3 => 0]];
/** So many days of it. $change(day, in): in, for what is different. */
$play = function (int $days, ?callable $change = null) use ($towns, $miles): array {
    $out = [];
    for ($d = 0; $d < $days; $d++) {
        $was = $out[$d - 1] ?? [];
        $in = ['day' => 20500 + $d, 'was' => $was, 'now' => $towns, 'miles' => $miles, 'anchor' => $was[0]['st']['anchor'] ?? 0, 'rate' => 50, 'calm' => 70, 'fx' => []];
        $out[$d] = econ_model($change === null ? $in : $change($d, $in));
    }
    return $out;
};
$calm = $play(90);
check($calm === $play(90), 'the same days come out the same');
check(array_keys($calm[0]) === [1, 2, 3, 0], 'a line for every city, and all of them last');
$first = array_merge(...array_map(fn (array $r): array => [$r['bread'], $r['rent'], $r['fuel'], $r['medicine'], $r['cost'], $r['wage'], $r['trade']], $calm[0]));
check(min($first) > 940 && max($first) < 1060, 'the first day is as usual, or nearly', $first);
$whole = econ_model(['day' => 1, 'was' => [], 'now' => [1 => $town(3000)], 'anchor' => 0]);
check(array_keys($whole) === [1, 0] && $whole[0]['folk'] === 3000 && $whole[0]['cost'] === $whole[1]['cost'], 'one city is enough, and nothing has to be said that is as usual');
check(econ_idle($calm[40][0]) > 5 && econ_idle($calm[40][0]) < 15 && econ_idle(['able' => 0]) === 0.0 && econ_idle(['able' => 200, 'jobs' => 150]) === 25.0, 'about one in ten of those who want work has none', econ_idle($calm[40][0]));
foreach ([[0.05, 1], [1, 0.3]] as [$from, $to]) {               // a game that fills, and one that is made smaller
    $x = $play(60, function (int $d, array $in) use ($from, $to, $town): array {
        $in['now'] = array_map(fn (array $c): array => $town((int)($c['folk'] * ($d < 20 ? $from : $to))), $in['now']);
        return $in;
    });
    $rents = array_map(fn (array $r): int => $r[0]['rent'], $x);
    check(min($rents) > 900 && max($rents) < 1120, 'when many come to the game at once, or go, their homes come and go with them', [min($rents), max($rents)]);
}
$none = $play(20, function (int $d, array $in): array {
    foreach ($in['now'] as $city => $_) {
        $in['now'][$city] = ['folk' => 60, 'jobs' => 0, 'money' => 0];
    }
    return $in;
});
check(econ_idle($none[19][0]) === 0.0 && $none[19][0]['able'] === 0 && abs($none[19][0]['trade'] - 1000) < 15, 'where there are no companies nobody is out of work', $none[19][0]);

// whatever is thrown at it
mt_srand(5);
$wild = $was = [];
$worst = 0.0;
$loose = false;
for ($d = 0; $d < 400; $d++) {
    $now = [];
    foreach ([1, 2, 3] as $city) {
        $folk = [0, 1, 7, 300, 5000, 90000][mt_rand(0, 5)];
        $now[$city] = ['folk' => $folk, 'jobs' => mt_rand(0, 2 * $folk + 1), 'money' => [0, -5000, 1000000, 9 * 10 ** 15][mt_rand(0, 3)], 'ill' => mt_rand(0, $folk), 'firms' => ['cart' => mt_rand(0, 500), 'mine' => mt_rand(0, 90)], 'struck' => mt_rand(0, 1) ? ['cart' => 1] : [],
            'crates' => ['sardines' => mt_rand(0, 100000), 'gone' => 5], 'market' => ['food' => [[mt_rand(-60, 60) / 100, 'odd | words']], 'work' => [[0.5, 'x']]]];
    }
    $fx = ['caps' => mt_rand(0, 1) ? [mt_rand(0, 3) => ['bread' => mt_rand(1, 3000), 'rent' => 700]] : [], 'fees' => [mt_rand(0, 3) => mt_rand(0, 5000)], 'credit' => mt_rand(-5, 15) / 10, 'after' => [['city' => mt_rand(0, 9), 'good' => 'bread', 'by' => mt_rand(0, 900)]]];
    $was = econ_model(['day' => 20000 + $d, 'was' => $was, 'now' => $now, 'miles' => $miles, 'anchor' => mt_rand(0, 1) ? mt_rand(0, 10 ** 9) : 0, 'rate' => mt_rand(0, 60000), 'calm' => mt_rand(0, 100), 'fx' => $fx]);
    foreach ($was as $city => $r) {
        foreach (['bread', 'rent', 'fuel', 'medicine', 'cost'] as $col) {
            $loose = $loose || !is_int($r[$col]) || $r[$col] < MCC_ECON_LOW || $r[$col] > MCC_ECON_HIGH;
        }
        $loose = $loose || $r['wage'] < MCC_ECON_WAGE[0] || $r['wage'] > MCC_ECON_WAGE[1] || $r['trade'] < MCC_ECON_TRADE[0] || $r['trade'] > MCC_ECON_TRADE[1] || $r['jobs'] > $r['able'] || $r['able'] > $r['folk'] || $r['homes'] < 1 || $r['building'] < 0 || json_encode($r) === false;
        foreach ($city > 0 && $wild ? PRICES : [] as $col) {
            $worst = max($worst, abs(log($r[$col] / $wild[$city][$col])));
        }
    }
    $wild = $was;
}
check(!$loose, 'whatever is thrown at it, every figure keeps between its two ends');
check($worst <= MCC_ECON_LOOSE + 0.003, 'and no price takes more than a day can give', $worst);

// what each thing does, one at a time
$most = fn (array $a): float => max(array_map(fn (int $d): float => max(array_map(fn (string $g): float => abs(log($a[$d][1][$g] / $a[$d - 1][1][$g])), PRICES)), range(1, count($a) - 1)));
check($most($calm) < 0.03, 'an ordinary day moves nothing by three in the hundred', $most($calm));
$less = $play(60, function (int $d, array $in): array {
    if ($d >= 30) {
        $in['now'][1]['firms']['cart'] = $in['now'][1]['firms']['brewery'] = 0;
    }
    return $in;
});
check($less[29] === $calm[29] && $less[30][1]['bread'] - $calm[30][1]['bread'] < 40 && $less[42][1]['bread'] - $calm[42][1]['bread'] > 60, 'with the bakers gone bread is dear, in a week and not in a night', [$less[30][1]['bread'] - $calm[30][1]['bread'], $less[42][1]['bread'] - $calm[42][1]['bread']]);
$near = fn (int $c): int => $less[45][$c]['bread'] - $calm[45][$c]['bread'];
check($near(2) > 0 && $near(2) < $near(1), 'and a little dearer next door', [$near(1), $near(2), $near(3)]);
check(array_filter($less[42][1]['st']['why'], fn (array $w): bool => $w[0] === MCC_ECON_LOCAL[0] && $w[1] > 0 && $w[2] === 'bread') !== [] && $less[42][1]['st']['short'] === ['bread', MCC_ECON_LOCAL[0]], 'and it says why', [$less[42][1]['st']['short'], $less[42][1]['st']['why']]);
$strike = $play(60, function (int $d, array $in): array {
    $in['now'][1]['struck'] = $d >= 30 && $d < 36 ? ['mine' => 1, 'rig' => 1, 'ships' => 1] : [];
    return $in;
});
$by = fn (array $a, int $d, string $col, int $city = 0): int => $a[$d][$city][$col] - $calm[$d][$city][$col];
check($strike[33][1]['strikes'] === 3 && $by($strike, 36, 'fuel', 1) > 50 && $by($strike, 56, 'fuel', 1) < $by($strike, 36, 'fuel', 1) / 3, 'a strike makes a thing dear while it lasts, and a while after', [$by($strike, 36, 'fuel', 1), $by($strike, 56, 'fuel', 1)]);
$load = $play(60, function (int $d, array $in): array {
    $in['now'][3]['crates'] = $d >= 30 && $d < 45 ? ['sardines' => 200] : [];
    return $in;
});
check($by($load, 44, 'bread', 3) < -30 && $by($load, 44, 'bread', 3) < $by($load, 44, 'medicine', 3) && $by($load, 44, 'bread', 1) > -10, 'what players carry in makes that city cheaper, most of all in what they carried', [$by($load, 44, 'bread', 3), $by($load, 44, 'medicine', 3), $by($load, 44, 'bread', 1)]);
$rich = $play(90, function (int $d, array $in): array {
    foreach ($in['now'] as $city => $_) {
        $in['now'][$city]['money'] = (int)($in['now'][$city]['money'] * (1 + 0.012 * max(0, min(10, $d - 30))));
    }
    return $in;
});
check($by($rich, 33, 'cost') < 6 && $by($rich, 50, 'cost') > 25 && $by($rich, 50, 'wage') < $by($rich, 50, 'cost') + 5, 'more money for the same bread is dearer bread, a week or two later, and wages come after', [$by($rich, 33, 'cost'), $by($rich, 50, 'cost'), $by($rich, 50, 'wage')]);
check($by($rich, 38, 'trade') > 1 && $by($rich, 89, 'cost') < $by($rich, 50, 'cost'), 'trade likes it to begin with, and in the end people are used to it', [$by($rich, 38, 'trade'), $by($rich, 89, 'cost')]);
$dear = $play(90, fn (int $d, array $in): array => ['rate' => $d < 30 ? 50 : 200] + $in);
$cheap = $play(90, fn (int $d, array $in): array => ['rate' => $d < 30 ? 50 : 0] + $in);
check($dear[40][0]['st']['save'] < 1000 && $cheap[40][0]['st']['save'] > 1000 && $calm[40][0]['st']['save'] === 1000, 'dear money is kept and cheap money is spent');
check($by($dear, 60, 'cost') < -40 && $by($dear, 60, 'trade') < -20 && $by($dear, 60, 'building') < -20 && $by($cheap, 60, 'cost') > 15 && $by($cheap, 60, 'trade') > 5 && abs($by($dear, 31, 'cost')) < 12, 'a dear rate: cheaper living, worse trade and fewer new homes, and none of it by the morning', [$by($dear, 60, 'cost'), $by($dear, 60, 'trade'), $by($dear, 60, 'building'), $by($dear, 31, 'cost')]);
$cap = $play(90, fn (int $d, array $in): array => ['fx' => $d >= 30 && $d < 50 ? ['caps' => [1 => ['bread' => 900]]] : []] + $in);
check($cap[40][1]['bread'] === 900 && $cap[40][2]['bread'] > 940 && $cap[49][1]['st']['x']['bread'] > 0.1, 'a price is held where it was told to be, and the shelves empty', [$cap[40][1]['bread'], $cap[49][1]['st']['x']]);
check($by($cap, 56, 'bread', 1) > 80 && $by($cap, 80, 'bread', 1) < $by($cap, 56, 'bread', 1) / 3, 'let go, it jumps over what it would have been, and comes back', [$by($cap, 56, 'bread', 1), $by($cap, 80, 'bread', 1)]);
check($cap[45][1]['cost'] > (int)(array_sum(array_map(fn (string $g, int $p): float => $cap[45][1][$g] * $p / 100, array_keys(MCC_ECON_GOODS), MCC_ECON_GOODS))), 'and living costs more than the label says while it lasts: some is bought round the back');
$pent = $play(60, fn (int $d, array $in): array => ['fx' => $d >= 30 && $d < 34 ? ['after' => [['city' => 1, 'good' => 'bread', 'by' => 200]]] : []] + $in);
check($by($pent, 36, 'bread', 1) > 60, 'what the Reserve says a cap has held back comes out', $by($pent, 36, 'bread', 1));
$off = $play(60, fn (int $d, array $in): array => ['fx' => ['fees' => $d < 30 ? [] : [2 => 500]]] + $in);
check($off[31][2]['st']['fees'] === 500 && $off[31][1]['st']['fees'] === 1000 && $by($off, 45, 'trade', 2) > 10, 'a holiday is for the city that has it');
$full = $play(90, function (int $d, array $in): array {
    if ($d >= 20) {
        $in['now'][2] = ['folk' => 2400, 'jobs' => 580] + $in['now'][2];
    }
    return $in;
});
check($by($full, 45, 'rent', 2) > 50 && $by($full, 26, 'homes', 2) < 40 && $by($full, 75, 'homes', 2) > 80 && econ_idle($full[21][2]) > econ_idle($calm[21][2]) + 5, 'four hundred more people: rents rise, work is short, and the homes come later', [$by($full, 45, 'rent', 2), $by($full, 26, 'homes', 2), $by($full, 75, 'homes', 2)]);

// what comes over a city: an act, water, a war (econ_troubles())
$over = fn (array $what): array => $play(70, function (int $d, array $in) use ($what): array {
    $d >= 30 && $d < 40 && $in['now'][1] = $what + $in['now'][1];
    return $in;
});
$frost = $over(['hit' => ['fuel' => ['A hard winter' => 0.3]]]);
check($by($frost, 36, 'fuel', 1) > 30 && $by($frost, 36, 'bread', 1) < $by($frost, 36, 'fuel', 1) / 3 && $by($frost, 69, 'fuel', 1) < 15 && $frost[35][1]['st']['hit'] === 1 && $frost[45][1]['st']['hit'] === 0, 'a hard winter is on the coal while it lasts', [$by($frost, 36, 'fuel', 1), $by($frost, 69, 'fuel', 1)]);
$quake = $over(['lost' => 0.25, 'folk' => 4700]);
check($by($quake, 36, 'rent', 1) > 20 && $by($quake, 36, 'homes', 1) < -300 && abs($by($quake, 60, 'homes', 1)) < 120 && $by($quake, 36, 'bread', 1) > -10, 'homes that cannot be slept in are missed, though people have left, and count again when they are mended', [$by($quake, 36, 'rent', 1), $by($quake, 36, 'homes', 1), $by($quake, 60, 'homes', 1), $by($quake, 36, 'bread', 1)]);
$tie = min(1, 2) . '/' . max(1, 2);
check(econ_road(300, 1, 2, ['near' => [], 'roads' => []]) === 300 && econ_road(300, 2, 1, ['near' => [], 'roads' => [$tie => 400]]) === 700 && econ_road(300, 1, 2, ['near' => [$tie => 0.6], 'roads' => []]) === 180, 'an embargo makes the road between two cities longer, and a deal makes it shorter');

exec('php tools/dev/economy_year.php --quick 2>&1', $year, $code);
check($code === 0, 'a year of it, quiet and otherwise (tools/dev/economy_year.php)', array_values(array_filter($year, fn (string $l): bool => !str_starts_with($l, 'ok'))));

/* ---- the work ---- */

$db->exec('DELETE FROM `v4_econ_days`');
$db->exec("DELETE FROM `settings` WHERE `conf_name` = 'engine_econ'");
unset($set['engine_econ']);
$GLOBALS['mcc_econ_rows'] = [];
resident_set('resident_target', '600');
$set['resident_target'] = '600';
check(econ_rows() === [] && econ_rows(7) === [] && econ_inflation() === null && econ_why(1) === [] && econ_line('cost', 0) === [] && !econ_on() && econ_cost(1) === 1.0 && econ_wage(1) === 1.0 && econ_trade(1) === 1.0 && econ_fees(1) === 1.0 && econ_thrift() === 1.0,
    'before the first day there is nothing to read, and everything is as usual');
$now = time();
$cities = array_map('intval', array_column($db->all('SELECT `cityid` FROM `cities` ORDER BY `cityid`'), 'cityid'));
$ten = '(SELECT ' . implode(' AS `n` UNION ALL SELECT ', range(0, 9)) . ')';
$db->exec("INSERT INTO `users` (`username`, `login_name`, `userpass`, `level`, `user_level`, `money`, `energy`, `maxenergy`, `will`, `maxwill`, `brave`, `maxbrave`, `hp`, `maxhp`, `location`, `gender`, `signedup`, `bankmoney`, `display_pic`, `staffnotes`, `voted`, `user_notepad`)
    SELECT CONCAT('Number ', `seq`, ' " . MCC_RESIDENT_MARK . "'), CONCAT('npc_e', `seq`), 'x', 1 + MOD(`seq`, 60), 0, 100, 50, 50, 100, 100, 50, 50, 1000, 1000, ELT(1 + MOD(`seq`, " . count($cities) . '), ' . implode(', ', $cities) . "), 'Male', {$now}, -1, '', '', '', '' FROM (SELECT `a`.`n` + 10 * `b`.`n` + 100 * `c`.`n` AS `seq` FROM {$ten} AS `a` CROSS JOIN {$ten} AS `b` CROSS JOIN {$ten} AS `c`) AS `s` WHERE `seq` < 600");
$db->exec("INSERT INTO `v4_residents` (`userid`, `state`, `due`, `trade`, `temper`, `ambition`, `goal`, `starts`, `home`, `rival`, `came`, `doing`, `did_at`) SELECT `userid`, 1, ?, 'boxer', 'patient', 'rich', 100, MOD(`userid`, 24), `location`, 0, ?, 'work', ? FROM `users` WHERE `login_name` LIKE 'npc\\_e%'", [$now + 5000, $now, $now]);
$db->exec('INSERT INTO `v4_resident_hands` (`userid`, `firm`, `wage`, `since`) SELECT `userid`, 999999, 500, ? FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid` LIMIT 150', [$now]);
$folk = $one('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1');
$today = econ_day();
for ($m = [], $part = 0; $part <= MCC_ECO_PARTS + 2; $part++) {
    string_eco_part(intdiv($now, 3600), $part);
}
$money = string_eco_at()[1][0];
/** A day of it from beginning to end. How many steps it took. */
$work = function (array &$m, int $at): int {
    for ($n = 1; $n < 200; $n++) {
        if (econ_step($m, $at)) {
            return $n;
        }
    }
    return 0;
};
// the count and the sum, watched
$e = ['done' => 0, 'day' => $today, 'at' => 0, 'part' => 0, 'n' => [], 'p' => [], 'bad' => 0];
living_on() && market_parts('food', array_key_first(city_names()));       // the day of the market is worked out by whoever asks first; that is not what is looked at here
$db->seen = [];
for ($i = 0; $i < 60 && $e['at'] < 2; $i++) {
    econ_piece($e, $today, $now);
}
$touched = [];
foreach ($db->seen as $q) {
    preg_match('/`([a-z0-9_]+)`/', $q, $t) && $touched[$t[1]] = true;
}
$db->seen = null;
ksort($touched);
check($e['at'] === 2 && array_keys($touched) === ['settings', 'v4_econ', 'v4_econ_days'], 'the count and the sum write nothing but their own tables and one setting', array_keys($touched));
$rows = econ_rows();
check(array_keys($rows) === [0, ...$cities] && $rows[0]['folk'] === $folk && $rows[0]['jobs'] === 150 && $rows[0]['money'] === $money['res_money'] + $money['saved'] + $money['tills'] + $money['vaults'], 'a line for every city there is; everybody is counted once, and so is their money', [$rows[0]['folk'], $folk, $rows[0]['jobs'], $rows[0]['money']]);
check(econ_on() && econ_now()['day'] === $today && array_keys(econ_now()['c']) === $cities && count(econ_now()['c'][$cities[0]]) === 7 && isset(econ_now()['save'], econ_now()['s']) && abs(econ_cost($cities[0]) - 1) < 0.06, 'and what is so today is kept where asking costs nothing', econ_now());
check($one('SELECT `anchor` FROM `v4_econ` WHERE `id` = 1') === intdiv($rows[0]['money'], $folk) || abs($one('SELECT `anchor` FROM `v4_econ` WHERE `id` = 1') - $rows[0]['money'] / $folk) <= 1, 'the Reserve knows what people are used to');

// the whole day, and the same day again
$m = ['step' => ['other' => 5]];
$steps = $work($m, $now);
check($steps > 0 && $m === ['step' => ['other' => 5], 'econ' => ['done' => $today]] && econ_step($m, $now) && !($GLOBALS['mcc_resident_steps']['econ']['due'])($m), 'the step ends the day, leaves one number behind, touches nobody else\'s marks, and gives its place up', [$steps, $m]);
$db->exec('UPDATE `v4_econ_days` SET `came` = 7 WHERE `day` = ? AND `city` = ?', [$today, $cities[0]]);
$again = $e = ['done' => 0, 'day' => $today, 'at' => 0, 'part' => 0, 'n' => [], 'p' => [], 'bad' => 0];
$GLOBALS['mcc_econ_rows'] = [];
while ($e['at'] < 2) {                                 // once more first: the day ended with people moving, and whoever moved is counted where they live now
    econ_piece($e, $today, $now);
}
$was = econ_rows();
$e = $again;
$GLOBALS['mcc_econ_rows'] = [];
while ($e['at'] < 2) {
    econ_piece($e, $today, $now);
}
check(array_diff_key(econ_rows()[$cities[0]], ['st' => 1]) === array_diff_key($was[$cities[0]], ['st' => 1]) && econ_rows()[$cities[0]]['came'] === 7, 'a day done twice is the same day, and who came to live there is still written down', [$was[$cities[0]], econ_rows()[$cities[0]]]);

// tomorrow, with somebody holding the row it needs last
$other = new database();
$other->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$other->connect();
$db->run('SET SESSION innodb_lock_wait_timeout = 0');
$other->query('START TRANSACTION');
$other->value('SELECT `rate` FROM `v4_econ` WHERE `id` = 1 FOR UPDATE');
for ($i = 0; $i < 60; $i++) {
    econ_step($m, $now + 86400);
}
check($m['econ']['at'] === 1 && $m['econ']['bad'] === 0 && $one('SELECT COUNT(*) FROM `v4_econ_days` WHERE `day` = ?', [$today + 1]) === 0, 'a held row is waited for: nothing is half written, and nothing is counted again', $m['econ']);
$other->query('ROLLBACK');
check($work($m, $now + 86400) > 0 && $one('SELECT COUNT(*) FROM `v4_econ_days` WHERE `day` = ?', [$today + 1]) === count($cities) + 1, 'and when it is let go the day is finished');
$GLOBALS['mcc_econ_rows'] = [];
$two = econ_rows();
check($two[0]['day'] === $today + 1 && econ_rows(1)[0]['day'] === $today && econ_rows(30) === [], 'the last day, the one before it, and none before the first', [$two[0]['day'], $today]);
$db->run('SET SESSION innodb_lock_wait_timeout = ' . MCC_DB_WAIT);

// a city that stood still, and a day that was not finished
$count = $one('SELECT COUNT(DISTINCT `day`) FROM `v4_econ_days`');
econ_step($m, $now + 9 * 86400, 0.0);
check($m['econ']['day'] === $today + 9 && $work($m, $now + 12 * 86400) > 0 && $m['econ'] === ['done' => $today + 12] && $one('SELECT COUNT(DISTINCT `day`) FROM `v4_econ_days`') === $count + 1, 'eleven days missed are one day\'s work');
$jump = max(array_map(fn (string $g): float => abs(log($one("SELECT `{$g}` FROM `v4_econ_days` WHERE `day` = ? AND `city` = 0", [$today + 12]) / $two[0][$g])), PRICES));
check($jump <= MCC_ECON_MOVE + 0.002, 'and one day\'s change', $jump);

// a piece that breaks does not stop the rest for ever
$log = ini_set('error_log', '/dev/null');
$db->exec('ALTER TABLE `v4_econ_strikes` RENAME TO `v4_econ_strikes_gone`');
$m = [];
$n = $work($m, $now + 13 * 86400);
$db->exec('ALTER TABLE `v4_econ_strikes_gone` RENAME TO `v4_econ_strikes`');
ini_set('error_log', (string)$log);
check($n > 0 && $m === ['econ' => ['done' => $today + 13]] && $one('SELECT COUNT(*) FROM `v4_econ_days` WHERE `day` = ?', [$today + 13]) === 0, 'a day that cannot be worked out is let go after a few tries', $m);

// what is read
$db->exec('DELETE FROM `v4_econ_days`');
foreach (range(0, 20) as $back) {
    $db->run("INSERT INTO `v4_econ_days` (`city`, `day`, `cost`, `able`, `jobs`, `st`) VALUES (0, ?, ?, 200, 170, '{}'), (?, ?, 1100, 100, 90, ?)", [$today - $back, 1100 - 10 * $back, $cities[0], $today - $back, json_encode(['why' => [['Rain', 5, 'bread'], ['Rats', -20, 'bread'], ['Rain', 30, 'fuel']]])]);
}
$GLOBALS['mcc_econ_rows'] = [];
check(econ_inflation() === round(100 * (1100 / 1030 - 1), 1) && econ_inflation(0, 10) === round(100 * (1000 / 930 - 1), 1) && econ_inflation($cities[0]) === 0.0 && econ_inflation(0, 16) === null, 'inflation is a week\'s change', [econ_inflation(), econ_inflation(0, 10), econ_inflation(0, 16)]);
check(econ_why($cities[0]) === [['Rain', 35], ['Rats', -20]], 'reasons are added up, biggest first', econ_why($cities[0]));
$line = econ_line('cost', 0, 10);
check(count($line) === 10 && $line[9][1] === 1100 && $line[0][1] === 1010 && econ_day($line[9][0]) === $today && econ_line('idle', 0, 1)[0][1] === 15 && econ_line('st', 0) === [] && econ_line('cost`; --', 0) === [], 'a line of them, oldest first, and only of what there is', $line);
$db->run("INSERT INTO `v4_econ_days` (`city`, `day`, `st`) VALUES (0, ?, '{}')", [$today - MCC_ECON_KEEP - 1]);
$m = [];
$work($m, $now + 86400);
check($one('SELECT COUNT(*) FROM `v4_econ_days` WHERE `day` < ?', [$today - MCC_ECON_KEEP]) === 0, 'what is older than a line on a page goes');

// nobody at home
$db->exec('UPDATE `v4_residents` SET `state` = 2');
$db->exec('DELETE FROM `v4_econ_days`');
$m = [];
check($work($m, $now) > 0 && $m === ['econ' => ['done' => $today]] && $one('SELECT COUNT(*) FROM `v4_econ_days`') === 0, 'a city with no residents in it has no economy', $m);

echo $failed ? "\n{$failed} failed\n" : "\neconomy done\n";
exit($failed ? 1 : 0);
