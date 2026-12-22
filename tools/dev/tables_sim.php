<?php
/**
 * What the regulars of the card rooms win and lose:  php tools/dev/tables_sim.php [hands]
 *
 * It plays cash hands (100 big blinds each, six chairs) between a stand-in for a careful player and five regulars, with no
 * database, and prints what each takes per 100 hands in big blinds, after the house's share. It also checks on every hand
 * that no chip is made or lost. The careful player plays few hands, bets good ones hard and never bluffs: a person who pays
 * attention does better, most people do worse. The daily limit in engine/mods/Tables.php is set beside these numbers.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$root = dirname(__DIR__, 2);
require $root . '/engine/helpers.php';
require $root . '/engine/mods/Backroom.php';
require $root . '/engine/mods/TablesHand.php';
require $root . '/engine/mods/TablesRegulars.php';
const MCC_TABLE_ROOMS = [];
$hands = max(100, (int)($argv[1] ?? 6000));
$careful = ['loose' => 24, 'aggr' => 70, 'bluff' => 5, 'sticky' => 35, 'name' => 'A careful player'];
$won = $played = $flops = $shows = [];
$rake = $pots = 0;
$ids = array_keys(regulars());
$t = microtime(true);
$thought = $asked = 0;
for ($h = 0; $h < $hands; $h++) {
    if ($h % 60 === 0) {
        shuffle($ids);
        $s = tables_blank(5, 10);
        $x = [];
        $s['seats'][0] = tables_chair('u', 0, 'You', 1000);
        for ($i = 1; $i < 6; $i++) {
            $s['seats'][$i] = tables_chair('r', $ids[$i], '', 1000);
        }
    }
    foreach ($s['seats'] as &$p) {
        $p['chips'] = 1000;
    }
    unset($p);
    tables_deal($s, $x, range(0, 5), backroom_shuffle(1, 52));
    while ($s['next'] !== 'deal') {
        if ($s['next'] === 'act') {
            $n = $s['turn'];
            $a = microtime(true);
            $m = tables_think($s, $n, $x['hole'][$n], $n === 0 ? $careful : regular($s['seats'][$n]['id']));
            $thought += microtime(true) - $a;
            $asked++;
            $why = tables_act($s, $n, $m['do'], $m['to']);
            if ($why !== null) {
                exit("A move was refused: {$m['do']} {$m['to']}: {$why}\n");
            }
        } elseif ($s['next'] === 'street') {
            tables_street($s, $x);
        } else {
            tables_award($s, $x, [2, 20]);
        }
    }
    if (array_sum(array_column($s['seats'], 'chips')) + $s['rake'] !== 6000) {
        exit("Chips do not add up in hand {$h}\n");
    }
    $rake += $s['rake'];
    $pots += array_sum(array_column($s['end']['pots'], 'sum'));
    foreach ($s['seats'] as $n => $p) {
        $id = $n === 0 ? 0 : $p['id'];
        $won[$id] = ($won[$id] ?? 0) + $p['chips'] - 1000;
        $played[$id] = ($played[$id] ?? 0) + 1;
        $shows[$id] = ($shows[$id] ?? 0) + (array_filter($s['log'], fn ($e) => $e[1] === $n && $e[0] === 0 && in_array($e[2], ['call', 'raise', 'allin'], true)) ? 1 : 0);
    }
}
arsort($won);
printf("%d hands, average pot %.1f big blinds, house share %.2f a hand, %.2f ms to think, %.1f s\n", $hands, $pots / $hands / 10, $rake / $hands / 10, $thought / $asked * 1000, microtime(true) - $t);
foreach ($won as $id => $w) {
    printf("%-24s %6d hands  plays %3d%%  %+7.1f big blinds per 100\n", $id === 0 ? $careful['name'] : regular($id)['name'], $played[$id], $shows[$id] / $played[$id] * 100, $w / 10 / $played[$id] * 100);
}
