<?php
declare(strict_types=1);
/**
 * What the abilities at the end of the skill lines are worth (engine/mods/Ability.php):  php tools/dev/ability_sim.php [fights]
 *
 * THE TWO FOR FIGHTS are played, with the game's own rules, against the same fight without them. Each is once a day, so what counts is how
 * many points it moves the one fight it is used in, and that the two are worth about the same.
 * THE TWO FOR MONEY are worked out for somebody who empties their brave eight times a day on the crime that suits their level, and uses
 * theirs on it every single day: the most there is to have.
 * No database. Exits 1 if any of it is more than MAY says.
 */
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
function outfit_beside(int $u): array
{
    return [];
}
$root = dirname(__DIR__, 2);
foreach (['helpers', 'Bonus', 'Progress', 'Combat', 'mods/Payday', 'mods/Skills', 'mods/Fight', 'mods/Minders', 'mods/Ability'] as $f) {
    require_once "{$root}/engine/{$f}.php";
}
/** The most an ability may change an even fight, in points; how far apart the ways may be; and the most money may come to, in percent of what crime, missions and the daily reward pay. */
const MAY = ['fight' => 17, 'apart' => 9, 'money' => 1.6];
$n = max(1000, (int)($argv[1] ?? 6000));
$bad = 0;
$check = function (bool $ok, string $what) use (&$bad): void {
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . "\n";
    $bad += $ok ? 0 : 1;
};
$kit = function (int $level, float $power): array {
    $s = 60 * $level * $power;
    return ['level' => $level, 'strength' => $s, 'agility' => $s, 'guard' => $s, 'max' => 50 + 50 * $level, 'weapons' => ['primary' => [1, 20 + 4 * $level]], 'armour_id' => 0, 'armour' => 6 * $level, 'damage_bonus' => 0, 'guard_bonus' => 0];
};
/** Percent of fights the attacker wins, by somebody who answers what they see, and who feints at the first straight blow from the second turn on, or puts everything into a heavy one of their own. */
$won = function (float $power, array $a = [], array $d = []) use ($n, $kit): float {
    [$ka, $kd] = [$kit(30, $power), $kit(30, 1.0)];
    $w = 0;
    for ($i = 0; $i < $n; $i++) {
        $f = ['state' => 'on', 'turn' => 0, 'a_hp' => $ka['max'], 'd_hp' => $kd['max'], 'a_max' => $ka['max'], 'd_max' => $kd['max'], 'a_edge' => 0, 'd_edge' => 0, 'tell' => '', 'pace' => fight_pace($ka, $kd), 'kit' => ['a' => $ka + $a, 'd' => $kd + $d], 'log' => []];
        $f['tell'] = fight_policy($f);
        while ($f['state'] === 'on' && $f['turn'] < 60) {
            $way = $f['kit']['a']['feint'] ?? 0;
            $use = $way > 0 && $f['turn'] > 0 && ($way === 3 ? $f['a_edge'] === 2 || $f['turn'] > 5 : in_array($f['tell'], ['strike', 'aim'], true));
            $f = fight_round($f, $use ? ($way === 3 ? 'heavy' : 'strike') : ['heavy' => 'guard', 'aim' => 'strike', 'guard' => 'aim', 'strike' => 'strike'][$f['tell']], 'primary', $use ? $way : 0);
        }
        $w += $f['state'] === 'won' ? 1 : 0;
    }
    return 100 * $w / $n;
};
$noise = 100 * 2.6 * sqrt(.5 / $n);
$even = [];
foreach (['weaker' => .9, 'even' => 1.0, 'stronger' => 1.1, 'far stronger' => 1.6] as $words => $power) {
    $bare = $won($power);
    printf("%-13s wins %5.1f%%", $words, $bare);
    foreach ([1, 2, 3] as $w) {
        $up = $w === 3 ? null : $won($power, ['rise' => $w]);
        $feint = $won($power, ['feint' => $w]);
        printf(" | way %d: up again %s, feint %+5.1f", $w, $up === null ? '  -  ' : sprintf('%+5.1f', $up - $bare), $feint - $bare);
        if ($power === 1.0) {
            $even["feint {$w}"] = $feint - $bare;
            $up === null || $even["rise {$w}"] = $up - $bare;
        }
    }
    foreach ([1, 2, 3] as $w) {
        $home = $won($power, [], ['rise' => $w]) - $bare;
        printf(" | against %d %+5.1f", $w, $home);
        if ($power === 1.0) {
            $even["against {$w}"] = -$home;
        } elseif ($power === 1.6 && $bare + $home < 85) {
            $check(false, 'somebody far stronger still wins');
        }
    }
    echo "\n";
}
$check(max($even) <= MAY['fight'] + $noise && min($even) > 0, sprintf('in the one fight of the day it is used in, between equals, it is worth %.1f to %.1f points', min($even), max($even)));
$check(max($even['feint 1'], $even['feint 2'], $even['feint 3']) - min($even['feint 1'], $even['feint 2'], $even['feint 3']) <= MAY['apart'] + $noise && abs($even['rise 1'] - $even['rise 2']) <= MAY['apart'] + $noise, 'the ways of one are about as good as each other');

echo "\nlevel  a day      best job   the bill      %   better buyer: tomorrow      %   the boat, a day      %\n";
$most = 0.0;
foreach ([19, 30, 40, 50, 75, 100] as $l) {
    $bar = days_work($l) / 8 / .73;                              // a full bar on one job, when it comes off
    $day = days_work($l) * 1.63;
    $bill = ability_sum((int)$bar, MCC_ABILITY_BILL, $l);
    $one = ability_sum((int)$bar, MCC_ABILITY_WAIT[1][1], $l);
    $boat = ability_sum((int)$bar, MCC_ABILITY_WAIT[2][1], $l) / 3;
    printf("%5d %9s %11s %10s  %4.2f  %22s  %4.2f  %16s  %4.2f\n", $l, number_format($day), number_format($bar), number_format($bill), 100 * $bill / $day, number_format($one), 100 * $one / $day, number_format($boat), 100 * $boat / $day);
    $most = max($most, 100 * max($bill, $one, $boat) / $day);
}
$check($most <= MAY['money'], sprintf('used every day on the best job of the day, the money comes to %.2f%% of a day at most', $most));
echo $bad ? "{$bad} FAILED\n" : "Steady.\n";
exit($bad ? 1 : 0);
