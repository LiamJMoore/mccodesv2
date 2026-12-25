<?php
/** The control room without a browser or a database: the physics, black start, faults and switching, from seeds that never change. With `make <what> <rank> <seed>` it prints a shift for up_control.py. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$root = dirname(__DIR__, 2);
foreach ([...glob("{$root}/engine/mods/Control*.php"), "{$root}/engine/mods/Payday.php", "{$root}/engine/mods/Phone.php"] as $f) {
    require_once $f;
}
$rnd = fn (int $a, int $b): int => mt_rand($a, $b);
if (($argv[1] ?? '') === 'make') {
    [, , $what, $rank, $seed] = $argv;
    mt_srand((int)$seed);
    $s = control_make($what, (int)$rank, $rnd);
    $who = in_array($s['is'], ['desk', 'black'], true) ? 'maureen' : 'noor';
    $s += ['with' => $who, 'big' => false, 'practice' => false, 'level' => 20, 'rank' => (int)$rank, 'first' => false, 'log' => [], 'help' => null];
    echo json_encode(['shift' => $s, 'known' => $s['is'] === 'switch' ? switch_known($what) : [], 'points' => $s['is'] === 'switch' ? switch_job($s)['points'] : []], JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);
    exit;
}
if (($argv[1] ?? '') === 'pay') {
    echo control_pay((int)$argv[2], (int)$argv[3], (bool)$argv[4], (int)$argv[5]);
    exit;
}
$bad = 0;
$is = function (bool $ok, string $what, mixed $seen = '') use (&$bad): void {
    echo $ok ? 'ok    ' : 'FAIL  ', $what, $ok || $seen === '' ? '' : "\n      " . json_encode($seen), "\n";
    $bad += $ok ? 0 : 1;
};
$desk = function (string $hour, int $seed, callable $do) use ($rnd): array {
    mt_srand($seed);
    $s = desk_new($hour, 12, $rnd);
    $par = desk_par($s)['cost'];
    while (!$s['over']) {
        [$s] = desk_run($s, $do($s));
    }
    return [$s, desk_score($s, $par)];
};

// ---- the desk
$play = $idle = [];
foreach (array_keys(desk_hours()) as $h) {
    foreach ([1, 2, 3] as $seed) {
        $play[$h][] = $desk($h, $seed * 31, 'desk_machine')[1]['score'];
        $idle[$h][] = $desk($h, $seed * 31, 'desk_stand')[1]['score'];
    }
}
$mean = fn (array $a): float => array_sum($a) / count($a);
$is(min(array_map($mean, $play)) >= 60, 'every kind of hour can be held by somebody who looks ahead', array_map($mean, $play));
$is(array_filter(array_keys($play), fn (string $h): bool => $mean($play[$h]) < $mean($idle[$h]) + 15) === [], 'and touching nothing is a good deal worse in every one of them', array_map($mean, $idle));
mt_srand(5);
$s = desk_new('tea', 12, $rnd);
$s['events'] = [];
$low = $s;
$low['u']['gas'] = MCC_DESK_SET[0] * $low['u']['sets'];
[$a] = desk_run($low, desk_stand($low));
[$b] = desk_run($s, ['water' => 300] + desk_stand($s));
$is($a['f'] < 49.9 && $b['f'] > 50.02, 'too little made and it slows, too much and it runs away', [$a['f'], $b['f']]);
$fall = $s;
$fall['off'] = array_map(fn (): array => [900, 0], $fall['off']);
$fall['dem'] = array_map(fn ($v) => $v + 700, $fall['dem']);
for ($i = 0; $i < 3 && !$fall['over']; $i++) {
    [$fall] = desk_run($fall, desk_stand($fall));
}
$is($fall['shed'] > 0 && $fall['low'] < 48.81 || $fall['dark'], 'far too little, and the relays put streets off at 48.8', [$fall['shed'], $fall['low']]);
$o = desk_orders($s, ['gas' => '99', 'water' => 'xx', 'cells' => ['a'], 'cable' => '9999', 'old' => '7', 'down' => '-1', 'trim' => '1e3', 'back' => '2', 'f' => '50', 'score' => '100']);
$is(array_diff_key($o, desk_stand($s)) === [] && $o == desk_stand($s), 'orders that are not on the desk are not orders: everything stays as it was', $o);
$mt = fn (string $h, int $n): array => (function () use ($h, $n, $rnd) { mt_srand($n); return desk_new($h, 12, $rnd); })();
$is($mt('match', 4) == $mt('match', 4) && $mt('match', 4) != $mt('match', 5), 'the same evening twice is the same evening, and another is another');
$bare = $rich = $s;
$rich['u']['water'] = 100;
$is(desk_cover($rich)[1] > desk_cover($bare)[1], 'water that is running holds the needle up when something large goes', [desk_cover($bare), desk_cover($rich)]);

// ---- black start
$got = $wild = [];
foreach (range(1, 6) as $seed) {
    mt_srand($seed * 77);
    $s = black_new($rnd);
    $par = black_par($s)['lit'];
    $t = $s;
    while (!$s['over']) {
        [$s] = black_move($s, black_machine($s), $rnd);
    }
    $got[] = black_score($s, $par)['score'];
    while (!$t['over']) {
        $k = array_keys(black_ways($t));
        [$t] = black_move($t, $k[$rnd(0, count($k) - 1)], $rnd);
    }
    $wild[] = black_score($t, $par)['score'];
}
$is(min($got) >= 80 && $mean($wild) < 30, 'black start can be done well, and not by pressing anything', [$got, $wild]);
mt_srand(3);
$s = black_new($rnd);
[, $say] = black_move($s, $s['down'], $rnd);
[, $say2] = black_move($s, 'dial1', $rnd);
[, $say3] = black_move($s, 'nowhere', $rnd);
$is($say === null && $say2 === null && $say3 === null, 'a line that is down, a dial that is not there and a place that does not exist cannot be pressed');
[$t] = black_move($s, 'qh', $rnd);
$big = null;
foreach (black_ways($t) as $k => $_) {
    if (isset(MCC_BLACK_BLOCKS[$k]) && $t['size'][$k][1] > black_bite($t)[0] + 10) {
        [$big] = black_move($t, $k, $rnd);
        break;
    }
}
$is($big !== null && $big['falls'] === 1 && $big['on'] === [], 'more at once than it can bear, and it all falls over', $big['falls'] ?? null);

// ---- a fault
$bad_ends = $luck = [];
foreach (range(1, 8) as $seed) {
    mt_srand($seed * 13);
    $s = fault_new($seed % 4, MCC_CONTROL_STREETS, $rnd);
    $par = fault_par($s)['lost'];
    $w = $s;
    while (!$w['over']) {
        $k = array_keys(fault_ways($w));
        [$w] = fault_do($w, $k[$rnd(0, count($k) - 1)]);
    }
    $luck[] = fault_score($w, $par)['score'];
    $bad_ends[] = $s['bad'] >= 0 && $s['bad'] < $s['open'];
}
$is(!in_array(false, $bad_ends, true) && $mean($luck) < 45, 'the fault is always on the dark part, and pressing anything does not find it for you', $luck);
mt_srand(2);
$s = fault_new(0, MCC_CONTROL_STREETS, $rnd);
[$t, $say] = fault_do($s, 'a');
$is($t['bangs'] === 1 && !$t['a'] && $say['tone'] === 'lose', 'closing the breaker on to the fault trips it again, and is counted');
[, $say] = fault_do($s, 'dig' . $s['bad']);
$is($say === null, 'nobody digs until it is open at both ends, though they know where');

// ---- switching
foreach (switch_jobs() as $job => $_) {
    mt_srand(9);
    $s = switch_new($job, $rnd);
    [$s] = switch_plan($s, switch_job($s)['points']);
    foreach (switch_known($job) as $act) {
        [$s] = switch_do($s, $act);
    }
    $r = switch_score($s);
    $is($s['over'] && $r['score'] === 100 && $s['small'] === 0 && $s['large'] === 0, "{$job}: done in its order there is not one slip", [$r, $s['small'], $s['large']]);
}
$go = function (string $job, array $acts, bool $plan = true) use ($rnd): array {
    mt_srand(9);
    $s = switch_new($job, $rnd);
    if ($plan) {
        [$s] = switch_plan($s, switch_job($s)['points']);
    }
    $say = null;
    foreach ($acts as $a) {
        if (!$s['over']) {
            [$s, $say] = switch_do($s, $a);
        }
    }
    return [$s, $say];
};
$known = switch_known('oil');
[$s] = $go('oil', ['call', 'permit']);
$is($s['large'] > 0, 'a permit for something that is live is the worst there is', $s['large']);
[$s] = $go('oil', array_values(array_filter($known, fn (string $a): bool => !str_starts_with($a, 'lock'))));
$is(switch_score($s)['score'] < 100 && $s['small'] > 0, 'no locks: it gets done, and it is counted', switch_score($s));
[$s] = $go('oil', array_values(array_filter($known, fn (string $a): bool => $a !== 'tester')));
$is(switch_score($s)['score'] < 100 && $s['small'] > 0, 'a tester that nobody has tried: the same', switch_score($s));
[, $say] = $go('oil', ['op:zz']);
[, $say2] = $go('oil', ['call'], false);
$is($say === null && $say2 === null, 'a switch that does not exist is not a switch, and nobody starts before the plan is signed');
mt_srand(9);
$s = switch_new('oil', $rnd);
[$s] = switch_plan($s, ['zz', '<b>', 'nothing']);
$is($s['stage'] === 'plan' && $s['plans'] === 0, 'a plan with nothing real in it is not sent');

// ---- what it pays, and the words
$pay = [control_pay(0, 0, false, 20), control_pay(100, 0, false, 20), control_pay(100, 6, false, 20), control_pay(100, 6, true, 20)];
$is($pay[0] < $pay[1] && $pay[1] < $pay[2] && $pay[2] < $pay[3] && control_pay(9999, 99, true, 20) <= phone_day(20) * MCC_CONTROL_MOST / 100 + 5, 'it pays by how it went, by rank and by how large the night was, and never more than so much', $pay);
$is(control_grade(85, false) === 'clean' && control_grade(84, false) === 'steady' && control_grade(100, true) === 'dark' && control_grade(0, false) === 'rough', 'the grades change where they are said to');
$holes = [];
$words = require "{$root}/engine/control/words.php";
foreach ($words as $k => $lines) {
    foreach ((array)$lines as $l) {
        if (is_string($l) && (preg_match('/[^\x20-\x7e]/', $l) || preg_match('/\{(?!mw|n|homes|about|who|side|next)\w*\}/', $l))) {
            $holes[] = $k;
        }
    }
}
foreach (control_crew() as $k => $p) {
    count($p['parts']) === 5 && $p['after'] ? null : $holes[] = $k;
}
$is($holes === [], 'the words are plain letters, with nothing left to fill in that nobody fills', $holes);
$first = ['desks' => 0, 'vans' => 0, 'grade' => 0, 'memo' => []];
$is(control_sheet(7, $first)['desk']['hour'] === 'tea' && control_sheet(7, $first) === control_sheet(7, $first), 'the first sheet is a teatime, and it does not change by being looked at');
$is(control_sheet(7, ['desks' => 20, 'grade' => 5] + $first)['desk']['is'] === 'black' && control_sheet(7, ['desks' => 6, 'grade' => 3] + $first)['desk']['hour'] === 'storm' && !control_sheet(7, ['desks' => 90] + $first)['desk']['big'], 'large nights come round for those who may sit through them, and for nobody else');
echo $bad ? "{$bad} FAIL\n" : "control done\n";
exit($bad ? 1 : 0);
