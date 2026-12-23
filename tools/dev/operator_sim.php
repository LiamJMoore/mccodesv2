<?php
/**
 * LMCodes: Margin, who runs the grid (engine/mods/Operator.php):  php tools/dev/operator_sim.php [how many commissions]
 *
 * What the sheets pay beside what else there is, and how the story goes: many commissions, with cities of one player to two hundred who
 * vote as people do, in lumps. It needs no database. What to look for: nothing here is worth playing for the money; all six endings
 * happen; and one player, however sure of it, does not get their way in every question. Exits 1 when one of those is not so.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$root = dirname(__DIR__, 2);
foreach (['helpers', 'Art', 'Bonus', 'mods/Payday', 'mods/Operator', 'mods/OperatorSheet'] as $f) {
    require_once "{$root}/engine/{$f}.php";
}
$bad = [];
echo "A sheet a day, and what an ordinary day's work brings (days_work())\n";
foreach ([5, 20, 50] as $l) {
    $all = days_share(MCC_OP_PAY, $l);
    printf("  level %-3d  always right \$%s   right two times in three \$%s   an ordinary day \$%s\n", $l, number_format($all), number_format($all * 2 / 3), number_format(days_work($l)));
    if ($all > 0.02 * days_work($l)) {
        $bad[] = "it pays more than two percent of a day at level {$l}";
    }
}
echo '  and ' . MCC_OP_GOLD . ' gold for a commission, which is ' . round(array_sum(MCC_OP_LEAST) + MCC_OP_REST) . ' days or more from one to the next' . "\n\n";

$many = max(100, (int)($argv[1] ?? 3000));
$go = function (int $id, int $players, ?string $always, string $before) : array {
    $r = art_random($id * 5 + $players);
    $r(0, 9);
    $story = ['steps', 'governor', 'lake'][$id % 3];
    [$reach, $candour] = MCC_OP_BEGINS[$before] ?? [45, 50];
    $c = ['id' => $id, 'story' => $story, 'chapter' => 1, 'reach' => $reach, 'candour' => $candour, 'cuts' => ['n' => [], 'last' => []]];
    $got = 0;
    $right = $r(30, 85);                                  // how good this city is at sheets, percent
    $warm = $r(25, 75);                                   // and how it feels about machines
    for ($ch = 1; $ch <= 6; $ch++) {
        $c['chapter'] = $ch;
        $picks = array_keys(operator_chapter($story, $ch)[3]);
        $all = array_fill_keys($picks, 0);
        for ($i = 0; $i < $players; $i++) {
            $all[$always !== null ? $always : ($ch === 6 && $r(1, 100) < 30 ? 'c' : ($r(1, 100) <= $warm ? 'a' : 'b'))]++;
        }
        $sides = $all;
        foreach (operator_blocks_say($c, $players) as $b) {
            $sides[$b['pick']] += $b['voices'];
        }
        $d = operator_decide($ch, $sides);
        if ($d['pick'] === $always) {
            $got++;
        }
        for ($i = 0; $i < MCC_OP_LEAST[$ch]; $i++) {
            $n = $players < 4 && $r(1, 4) === 1 ? 0 : max(1, intdiv($players * $r(50, 90), 100));      // they do not all come every day, and some days nobody does
            $c['reach'] = operator_between($c['reach'] + ($n === 0 ? 1 : 0));
            $c['candour'] = operator_between($c['candour'] + operator_swing($n, $n < 4 ? count(array_filter(range(1, max(1, $n)), fn (): bool => $r(1, 100) <= $right)) : (int)round($n * min(100, max(0, $right + $r(-20, 20))) / 100), $c['reach']));
        }
        if ($ch === 5) {
            $how = $d['pick'] === 'b' ? 'pulled' : ($c['candour'] >= 50 ? 'kept' : 'used');
            [$x, $y] = MCC_OP_TRIAL[$how];
        } else {
            [$x, $y] = [operator_chapter($story, $ch)[3][$d['pick']][2], operator_chapter($story, $ch)[3][$d['pick']][3]];
        }
        $c['reach'] = operator_between($c['reach'] + $x);
        $c['candour'] = operator_between($c['candour'] + $y);
        if ($ch > 1) {
            $k = array_keys(MCC_OP_BLOCKS)[$r(0, 7)];
            $c['cuts']['n'][$k] = ($c['cuts']['n'][$k] ?? 0) + 1;
        }
    }
    return [operator_ending($d['pick'], $c['candour']), $got, $c['reach'], $c['candour']];
};
echo "How {$many} commissions end\n";
foreach (['one player' => [1, 1], 'two to eight' => [2, 8], 'nine to two hundred' => [9, 200]] as $who => [$lo, $hi]) {
    $n = array_fill_keys(array_keys(operator_book('story')['ends']), 0);
    $reach = $candour = 0;
    $end = '';
    for ($i = 1; $i <= $many; $i++) {
        [$end, , $a, $b] = $go($i, $lo + $i * 7 % ($hi - $lo + 1), null, $end);
        $n[$end]++;
        $reach += $a;
        $candour += $b;
    }
    echo '  ' . str_pad($who, 22);
    foreach ($n as $k => $x) {
        printf('%s %d%%  ', $k, round(100 * $x / $many));
        if ($x === 0) {
            $bad[] = "{$who}: it never ends as {$k}";
        }
    }
    printf(" reach %d, candour %d at the end\n", $reach / $many, $candour / $many);
}
foreach (['a' => 'the machine', 'b' => 'the streets'] as $side => $words) {
    $got = 0;
    for ($i = 1; $i <= $many; $i++) {
        $got += $go($i, 1, $side, '')[1];
    }
    $p = 100 * $got / (6 * $many);
    printf("One player who is always for %s has it their way in %d%% of the questions\n", $words, $p);
    if ($p > 85) {
        $bad[] = "one player decides for everybody, if they are for {$words}";
    }
}
echo $bad ? 'NOT RIGHT: ' . implode('; ', $bad) . "\n" : "It is as it should be.\n";
exit($bad ? 1 : 0);
