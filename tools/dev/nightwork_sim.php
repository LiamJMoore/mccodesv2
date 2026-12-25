<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
/**
 * LMCodes: what night work pays (engine/mods/Nightwork.php), played out many times by the game's own rules against nothing but luck.
 * Run: php tools/dev/nightwork_sim.php [nights]
 * It writes nothing. The figure to watch is the last one: percent of an ordinary day that the city's work pays in a day.
 */
$MCC_BOOT = 'public';
$_SERVER['SCRIPT_NAME'] = '/nightwork_sim.php';
require dirname(__DIR__, 2) . '/engine/boot.php';
$n = max(100, (int)($argv[1] ?? 1500));
mt_srand(1);
$play = function (int $level, int $known, bool $best, int $grade): array {
    $s = 10 + 40 * $level;
    $kit = ['level' => $level, 'strength' => $s, 'agility' => $s, 'guard' => $s, 'max' => 50 + 50 * $level, 'weapons' => ['primary' => [1, 10 + 4 * $level, []]], 'armour_id' => 0, 'armour' => 5 + 2 * $level, 'damage_bonus' => 0, 'guard_bonus' => 0];
    $truth = nw_truth_city($grade);
    $ways = array_map(fn (string $w): int => nw_suits($w, $truth), array_keys(MCC_NW_WAYS));
    $f = nw_bout($kit, null, $truth, $known, $best ? max($ways) : $ways[random_int(0, 3)], false);
    while ($f['state'] === 'on' && $f['turn'] < MCC_NW_ROUNDS) {
        $f = fight_round($f, $best ? ['heavy' => 'guard', 'guard' => 'aim'][$f['tell']] ?? 'strike' : 'strike', 'primary');
    }
    return [$f['state'] === 'won', $f['turn']];
};
foreach ([10, 20, 50] as $level) {
    foreach (['plans it, reads them' => [2, true], 'half plans it' => [1, false], 'walks in off the street' => [0, false]] as $who => [$known, $best]) {
        $won = $turns = $pay = 0;
        for ($i = 0; $i < $n; $i++) {
            $g = $i % 3;
            [$w, $t] = $play($level, $known, $best, $g);
            $won += $w ? 1 : 0;
            $turns += $t;
            $pay += $w ? MCC_NW_PAY[$g] : 0;
        }
        printf("level %-3d %-25s %3d%% done, %.1f turns, %.2f%% of a day a night, $%s\n", $level, $who, 100 * $won / $n, $turns / $n, $pay / $n, number_format($pay / $n / 100 * phone_day($level)));
    }
}
