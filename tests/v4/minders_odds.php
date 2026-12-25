<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
/**
 * Thousands of fights against somebody with a guard (engine/mods/Minders.php), and the same fights without. No database: the rules are
 * the game's own, fight_round() and minder_worth().
 *
 *     php tests/v4/minders_odds.php          exits 1 if a wage buys more safety than it may
 *     php tests/v4/minders_odds.php 8000     more fights for each line
 */
function bonus_provide(callable $f): void {}
function beside(string $name, string $columns, string $joins, callable $keep): void {}
function fight_listen(callable $f): void {}
$dir = dirname(__DIR__, 2) . '/engine/';
foreach (['Fight', 'Minders'] as $mod) {
    require $dir . "mods/{$mod}.php";
}
$n = max(500, (int)($argv[1] ?? 4000));
$bad = 0;
$check = function (bool $ok, string $what) use (&$bad): void {
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . "\n";
    $bad += $ok ? 0 : 1;
};
/** Somebody of a level, $power times as strong as is usual there. */
function kit(int $level, float $power): array
{
    $s = 60 * $level * $power;
    return ['level' => $level, 'strength' => $s, 'agility' => $s, 'guard' => $s, 'max' => 50 + 50 * $level, 'weapons' => ['primary' => [1, 20 + 4 * $level]], 'armour_id' => 0, 'armour' => 6 * $level, 'damage_bonus' => 0, 'guard_bonus' => 0];
}
/** Share of $n fights the attacker wins, with this guard or none: [won, got away, blows taken a fight, of them hurt]. */
function odds(int $n, array $a, array $d, ?array $man): array
{
    $won = $away = $took = $hurt = 0;
    for ($i = 0; $i < $n; $i++) {
        $k = ['a' => $a, 'd' => $man === null ? $d : $d + ['man' => $man]];
        $f = ['state' => 'on', 'turn' => 0, 'a_hp' => $a['max'], 'd_hp' => $d['max'], 'a_max' => $a['max'], 'd_max' => $d['max'], 'a_edge' => 0, 'd_edge' => 0, 'tell' => '', 'pace' => fight_pace($a, $d), 'kit' => $k, 'log' => []];
        $f['tell'] = fight_policy($f);
        while ($f['state'] === 'on' && $f['turn'] < 60) {                   // somebody who reads the tells, as a player does
            $f = fight_round($f, ['heavy' => 'guard', 'aim' => 'strike', 'guard' => 'aim', 'strike' => 'strike'][$f['tell']], 'primary');
        }
        [$b, $h] = minder_did($f);
        $won += $f['state'] === 'won' ? 1 : 0;
        $away += $f['state'] === 'away' ? 1 : 0;
        $took += $b;
        $hurt += $h ? 1 : 0;
    }
    return [100 * $won / $n, 100 * $away / $n, $took / $n, 100 * $hurt / $n];
}
$man = fn (int $grade, array $more = []): array => minder_worth($more + ['grade' => $grade, 'loyal' => 100, 'trade' => 'copper', 'temper' => 'calm', 'flaw' => 'late']);
$noise = 100 * 2.6 * sqrt(.5 / $n);
$most = 0;
$lv = 20;
// how much stronger the attacker is, and how much of a difference the best guard may make to them, in points
foreach ([['weaker', .96, 12], ['even', 1.0, 12], ['stronger', 1.05, 12], ['much stronger', 1.2, 11], ['far stronger', 1.6, 11]] as [$words, $p, $may]) {
    [$bare] = odds($n, kit($lv, $p), kit($lv, 1), null);
    $line = sprintf('%-13s alone %5.1f%%', $words, $bare);
    $last = $bare;
    foreach ([1, 2, 3, 4, 5] as $g) {
        $r = odds($n, kit($lv, $p), kit($lv, 1), $man($g));
        $line .= sprintf(' | grade %d %5.1f%% (away %.1f)', $g, $r[0], $r[1]);
        $last = $r[0];
    }
    $best = odds($n, kit($lv, $p), kit($lv, 1), $man(5, ['trade' => 'boxer', 'temper' => 'hot']));
    $drive = odds($n, kit($lv, $p), kit($lv, 1), $man(5, ['trade' => 'driver']));
    $fall = $bare - min($last, $best[0], $drive[0]);
    $check($fall <= $may + $noise, sprintf('%s | best boxer %.1f%%, driver %.1f%%, blows %.2f, hurt %.0f%% | %.1f points at most (%d allowed)', $line, $best[0], $drive[0], $best[2], $best[3], $fall, $may));
    if ($p === 1.6) {
        $check(min($last, $best[0], $drive[0]) >= 85, sprintf('somebody far stronger still wins %.1f%% against the best there is', min($last, $best[0], $drive[0])));
    }
}
$top = 0;
foreach (['boxer', 'door', 'driver', 'soldier'] as $t) {
    foreach (['hot', 'calm'] as $te) {
        $w = $man(5, ['trade' => $t, 'temper' => $te]);
        $check($w['block'] <= MCC_MINDER_CAPS['block'] && $w['away'] <= MCC_MINDER_CAPS['away'] && $w['stare'] <= MCC_MINDER_CAPS['stare'], "a {$te} {$t} is under every cap: {$w['block']} {$w['away']} {$w['stare']}");
    }
}
$check($man(5, ['loyal' => 0])['block'] < $man(5)['block'] * .7, 'one who does not care is worth less than two thirds of one who does');
exit($bad ? 1 : 0);
