<?php
/**
 * LMCodes: nights, played by the thousand:  php tools/dev/siege_sim.php [nights]
 *
 * Two tables. The first asks whether the rules are fair: how often one kind of side beats another, by numbers and by how well each
 * prepared. The second asks what a night pays beside an ordinary day of crime and missions. No database.
 * Exits 1 if numbers win by themselves, if preparing is worth nothing, or if a night pays more than it should.
 *
 *   ready    chose ground that suits them, two preparations, posts and orders by the leader, and somebody looking in between rounds
 *   wise     the same, and everybody told to fight in the way that beats what the other side is known for
 *   asleep   the same, and nobody looks in: the orders do all of it
 *   loose    turned up. Any ground, any post, any order, nothing prepared, nobody looking in
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$root = dirname(__DIR__, 2);
foreach (['Art', 'mods/Payday', 'mods/SiegeRules'] as $f) {
    require_once "{$root}/engine/{$f}.php";
}
mt_srand(20261);
$rand = fn (int $a, int $b): int => mt_rand($a, $b);

/** One side's people and plan. */
function side_up(array $s, array $ground, string $side, string $how, string $temper, callable $rand): array
{
    if ($how !== 'loose') {
        $s = siege_plan($s, $ground, $side, $temper, $rand);
        if ($how === 'wise') {
            $s = counter($s, $side, $GLOBALS['foe']);
        }
        if ($side === $s['home'] && ($GLOBALS['third'] ?? false)) {
            $s[$side]['prep'][] = ['block', $s[$side]['ground'][1]];
        }
        return $s;
    }
    $all = array_keys($ground['places']);
    shuffle($all);
    $s[$side]['ground'] = array_slice($all, 0, MCC_SIEGE_NAMED);
    foreach ($s['men'] as $id => $m) {
        if ($m['side'] === $side) {
            $s['men'][$id]['post'] = $all[$rand(0, count($all) - 1)];
            $s['men'][$id]['stance'] = array_keys(MCC_SIEGE_STANCES)[$rand(0, 2)];
            $s['men'][$id]['quiet'] = $rand(0, 1) ? 'help' : 'stay';
        }
    }
    return $s;
}

/** Everybody on a side fights in the way that beats what the others are known for. */
function counter(array $s, string $side, string $foe): array
{
    $odds = MCC_SIEGE_TEMPERS[$foe][0];
    $main = ['push', 'hold', 'wait'][array_search(max($odds), $odds, true)];
    foreach ($s['men'] as $id => $m) {
        if ($m['side'] === $side) {
            $s['men'][$id]['stance'] = array_flip(array_map(fn (array $x): string => $x[2], MCC_SIEGE_STANCES))[$main];
        }
    }
    return $s;
}

/** Play one: [who won, how many of a and of b were carried off, places held]. $a and $b: [people, how, level, temper]. */
function a_night(array $a, array $b, callable $rand, string $home = 'b'): array
{
    $ground = siege_ground($rand(1, 14) * 10 + $rand(0, 1));
    $men = [];
    foreach (['a' => $a, 'b' => $b] as $side => [$n, , $level]) {
        for ($i = 0; $i < $n; $i++) {
            $men[] = siege_man($side, "{$side}{$i}", max(1, $level + $rand(-3, 3)), $rand(0, 2));
        }
    }
    $GLOBALS['foe'] = $b[3];
    $s = siege_new($men, $home);
    $s = side_up($s, $ground, 'a', $a[1], $a[3], $rand);
    $s = side_up($s, $ground, 'b', $b[1], $b[3], $rand);
    while (siege_going($s)) {
        $was = $s;
        [$s, $ev] = siege_round($s, $ground, $rand);
        foreach (['a' => $a, 'b' => $b] as $side => $x) {
            if ($x[1] === 'ready' || $x[1] === 'wise') {
                $s = siege_think($s, $ground, $side, $x[3], siege_shown($was, $ev, siege_other($side)), $rand, $x[1] === 'wise' ? 0 : ($x[4] ?? 45));
                $s = $x[1] === 'wise' ? counter($s, $side, ($side === 'a' ? $b : $a)[3]) : $s;
            }
        }
    }
    $s = siege_rest($s);
    $out = array_count_values(array_column(array_filter($s['men'], fn (array $m): bool => $m['out'] !== ''), 'side'));
    return [siege_winner($s), $out['a'] ?? 0, $out['b'] ?? 0, $s['score']];
}

$nights = max(200, (int)($argv[1] ?? 2000));
$kinds = array_keys(MCC_SIEGE_TEMPERS);
$rate = function (array $a, array $b, bool $third = false) use ($nights, $rand, $kinds): array {
    $GLOBALS['third'] = $third;
    [$won, $oa, $ob] = [0, 0, 0];
    for ($i = 0; $i < $nights; $i++) {
        [$w, $x, $y] = a_night([$a[0], $a[1], $a[2] ?? 20, $a[3] ?? $kinds[$rand(0, 4)]], [$b[0], $b[1], $b[2] ?? 20, $b[3] ?? $kinds[$rand(0, 4)], $b[4] ?? 45], $rand);
        $won += $w === 'a' ? 1 : 0;
        $oa += $x;
        $ob += $y;
    }
    return [100 * $won / $nights, 100 * $oa / $nights / $a[0], 100 * $ob / $nights / $b[0]];
};
$bad = [];
$row = function (string $what, array $a, array $b, float $least, float $most, bool $third = false) use ($rate, &$bad): float {
    [$p, $oa, $ob] = $rate($a, $b, $third);
    $ok = $p >= $least && $p <= $most;
    printf("%-56s %5.1f%%   carried off %4.1f%% and %4.1f%%%s\n", $what, $p, $oa, $ob, $ok ? '' : "   OUTSIDE {$least} to {$most}");
    if (!$ok) {
        $bad[] = $what;
    }
    return $p;
};
echo "How often the side that called it wins ({$nights} nights each)\n";
$row('5 ready against 5 ready', [5, 'ready'], [5, 'ready'], 35, 55);
$row('15 ready against 15 ready', [15, 'ready'], [15, 'ready'], 35, 60);
$row('5 ready against 5 loose', [5, 'ready'], [5, 'loose'], 65, 97);
$row('5 loose against 5 ready', [5, 'loose'], [5, 'ready'], 2, 25);
$row('15 loose against 5 ready, on their own ground', [15, 'loose'], [5, 'ready'], 30, 65, true);
$row('5 ready against 15 loose', [5, 'ready'], [15, 'loose'], 25, 60);
$row('15 loose against 5 loose', [15, 'loose'], [5, 'loose'], 80, 100);
$row('15 ready against 5 ready, on their own ground', [15, 'ready'], [5, 'ready'], 75, 98, true);
$row('5 asleep against 5 ready', [5, 'asleep'], [5, 'ready'], 15, 50);
$row('3 ready against 5 ready', [3, 'ready'], [5, 'ready'], 2, 45);
$row('5 ready against 3 ready, on their own ground', [5, 'ready'], [3, 'ready'], 50, 88, true);
$row('5 of level 5 against 5 of level 50, ready', [5, 'ready', 5], [5, 'ready', 50], 5, 40);
echo "Each way of fighting against each, 5 ready a side\n";
foreach ($kinds as $x) {
    echo str_pad("  {$x}", 10);
    foreach ($kinds as $y) {
        printf('%8.1f', $rate([5, 'ready', 20, $x], [5, 'ready', 20, $y])[0]);
    }
    echo "\n";
}
echo "Against a mob, by how many come (they bring as many, and one or two more when you are many)\n";
foreach ([2, 3, 5, 8, 15] as $n) {
    foreach (['wise' => [33, 95], 'ready' => [28, 74], 'loose' => [0, 35]] as $how => [$least, $most]) {
        foreach ($how === 'wise' ? ['hot', 'sly', 'rich'] : [['hot', 'sly', 'rich'][$n % 3]] as $foe) {
            $row("  {$n} {$how}, and " . siege_mob_size($n) . " of theirs, {$foe}", [$n, $how, 20, 'loyal'], [siege_mob_size($n), 'ready', 20, $foe, MCC_SIEGE_WITS], $least, $most);
        }
    }
}
if (true) {
    echo "What a night against the city's own pays one person, and what it costs, every " . MCC_SIEGE_EVERY_DAYS . " days, winning 55 in a hundred\n";
    printf("%-8s%14s%14s%14s%14s%14s%14s\n", 'level', 'won', 'lost', 'dollars a day', 'crime+missions', 'percent', 'EXP % a day');
    foreach ([5, 20, 50] as $l) {
        [$win, $lose] = [siege_purse($l, true), siege_purse($l, false)];
        $day = (0.55 * $win['money'] + 0.45 * $lose['money'] - siege_prep_price($l) * 2 / 3) / MCC_SIEGE_EVERY_DAYS;
        $exp = (0.55 * $win['exp'] + 0.45 * $lose['exp']) / MCC_SIEGE_EVERY_DAYS;
        $share = 100 * $day / ordinary_day($l);
        printf("%-8d%14s%14s%14s%14s%13.1f%%%13.2f%%\n", $l, number_format($win['money']), number_format($lose['money']), number_format($day), number_format(ordinary_day($l)), $share, 100 * $exp / (($l + 1) ** 3 * 2.2));
        if ($share > 4) {
            $bad[] = "pay at level {$l}";
        }
    }
}
echo $bad ? 'NOT RIGHT: ' . implode('; ', $bad) . "\n" : "All within what they should be.\n";
exit($bad ? 1 : 0);
