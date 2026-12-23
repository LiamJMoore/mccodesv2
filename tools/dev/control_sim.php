<?php
/**
 * LMCodes: the control room played by three sorts of people:  php tools/dev/control_sim.php [rounds]
 *
 * the machine in the corner, somebody careful who only looks at the next five minutes, and somebody who presses anything. No database.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$root = dirname(__DIR__, 2);
foreach (glob("{$root}/engine/mods/Control*.php") as $f) {
    require_once $f;
}
require_once "{$root}/engine/mods/Phone.php";
$rounds = max(1, (int)($argv[1] ?? 20));
mt_srand(7);
$rnd = fn (int $a, int $b): int => mt_rand($a, $b);
$near = function (array $s) use ($rnd): array {                        // adds up the next five minutes with gas, water and the battery, and looks no further
    $o = desk_stand($s);
    $see = desk_forecast($s, min($s['steps'], $s['t'] + 1));
    $best = 1e9;
    $out = $o;
    foreach (desk_ways($s)['gas'] as $g => $_) {
        foreach (desk_ways($s)['water'] as $w => $__) {
            $try = ['gas' => $g, 'water' => $w] + $o;
            $off = abs($see['dem'] - $see['wind'] - desk_made($s, $try)) + ($w === $o['water'] ? 0 : 5);
            if ($off < $best) {
                [$best, $out] = [$off, $try];
            }
        }
    }
    if (isset($out['back'])) {
        $out['back'] = 2;
    }
    return $out;
};
$any = function (array $s) use ($rnd): array {
    $o = desk_stand($s);
    foreach (desk_ways($s) as $k => $w) {
        if ($w) {
            $o[$k] = array_keys($w)[$rnd(0, count($w) - 1)];
        }
    }
    return $o;
};
$who = ['machine' => 'desk_machine', 'careful' => $near, 'nothing' => 'desk_stand', 'anything' => $any];
printf("%-10s", 'the desk');
foreach ($who as $n => $_) {
    printf("%22s", $n);
}
echo "\n";
foreach (desk_hours() as $key => $h) {
    printf('%-10s', $key);
    foreach ($who as $n => $do) {
        $sum = [];
        $low = 50.0;
        $black = 0;
        for ($i = 0; $i < $rounds; $i++) {
            mt_srand($i * 31 + crc32($key) % 999);
            $s = desk_new($key, 12, $rnd);
            $par = desk_par($s)['cost'];
            while (!$s['over']) {
                [$s] = desk_run($s, $do($s));
            }
            $r = desk_score($s, $par);
            $sum[] = $r['score'];
            $black += $r['black'] ? 1 : 0;
            $low = min($low, $s['low']);
        }
        sort($sum);
        printf('%8d (%2d-%2d) %4.1f %s', array_sum($sum) / $rounds, $sum[0], end($sum), $low, $black ? "x{$black}" : '  ');
    }
    echo "\n";
}
// in the van: a job done in its order
$score = [];
for ($i = 0; $i < $rounds; $i++) {
    mt_srand($i * 17 + 5);
    foreach (array_keys(switch_jobs()) as $job) {
        $s = switch_new($job, $rnd);
        [$s] = switch_plan($s, switch_job($s)['points']);
        foreach (switch_known($job) as $act) {
            [$s] = switch_do($s, $act);
        }
        $score[] = switch_score($s)['score'];
    }
}
printf("\nswitching, done in its order: %d\n", array_sum($score) / count($score));

// money: one shift of each kind a day
echo "\nDollars a day, a shift of each kind, no storms (they come at most one in several and pay a quarter more)\n";
printf("%-34s%12s%12s%12s\n", 'Level', 5, 20, 50);
foreach ([['a trainee who presses anything', 0, 25], ['a trainee, steady', 0, 75], ['a Desk Engineer, steady', 3, 80], ['a Shift Lead, clean', 6, 95]] as [$name, $rank, $got]) {
    printf('%-34s', $name);
    foreach ([5, 20, 50] as $l) {
        printf('%12s', number_format(2 * control_pay($got, $rank, false, $l)));
    }
    printf("   %.1f%% of a day\n", 200 * control_pay($got, $rank, false, 50) / phone_day(50));
}
