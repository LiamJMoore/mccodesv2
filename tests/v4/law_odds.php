<?php
/**
 * How trials come out, by who hires whom, who prepares and who watches the jury:  php tests/v4/law_odds.php [trials]
 * It plays the real rounds (law_says, law_move) on made-up cases, and does the errands by their real odds. It changes nothing.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
chdir(dirname(__DIR__, 2));
$MCC_BOOT = 'public';
require 'engine/boot.php';
while (ob_get_level()) {
    ob_end_flush();
}
$n = max(50, (int)($argv[1] ?? 1500));

/** Six errands, done with ordinary sense and no good lawyer: the witness is read right two times in three. */
function odds_prepare(array &$c, array $me): void
{
    for ($left = 6; $left > 0; $left--) {
        $i = law_worst($c, fn (array $e): bool => count($e['tries']) < 2 && ($e['kind'] !== 'thing' || !in_array('clerk', $e['tries'], true)) && ($e['kind'] !== 'paper' || !in_array('motion', $e['tries'], true)));
        if ($i === null) {
            return;
        }
        $e = &$c['evidence'][$i];
        if ($e['kind'] === 'seen' && !$e['found']) {
            $e['found'] = 1;
            continue;
        }
        if ($e['kind'] === 'seen') {
            $ways = array_diff_key(MCC_LAW_ASK[$e['nature']], array_flip($e['tries']));
            arsort($ways);
            $do = random_int(1, 3) < 3 ? array_key_first($ways) : array_rand($ways);
            $e['tries'][] = $do;
            $ok = random_int(1, 100) <= $ways[$do];
            $e['st'] = $ok ? ($do === 'talk' && $e['st'] === 'stands' ? 'shaken' : 'gone') : $e['st'];
        } else {
            $do = $e['kind'] === 'thing' ? 'clerk' : 'motion';
            $e['tries'][] = $do;
            $ok = random_int(1, 100) <= MCC_LAW_LOSE[$do];
            $e['st'] = $ok ? 'gone' : $e['st'];
        }
        $e['s'] += $ok ? 0 : 12;
        unset($e);
    }
}

function odds_trial(string $lawyer, bool $prepare, string $how, int $heat = 4, int $record = 0, int $habit = 0): array
{
    $me = ['IQ' => 40.0, 'level' => 20, 'strength' => 900.0, 'agility' => 900.0];
    $p = ['pike' => 0, 'rap' => array_fill(0, $record, [time(), 'guilty', 1, 1]), 'habits' => $habit ? array_fill_keys(['heart', 'logic', 'doubt', 'show'], $habit) : [], 'skipped' => 0];
    $file = [[1, 9, 'a'], [2, 12, 'b'], [3, 24, 'c'], [4, 6, 'd']];
    $c = ['id' => random_int(1, 99), 'judge' => law_pick(array_keys(law_words('judges'))), 'prosecutor' => law_pick(array_keys(law_words('prosecutors'))), 'lawyer' => $lawyer, 'evidence' => law_evidence($file, 'ran', $heat), 'prep' => [], 'court' => ['jury' => law_draw_jury()]];
    if ($prepare) {
        odds_prepare($c, $me);
    }
    if (law_weights($c) <= MCC_COURT_NOTHING) {
        return ['dismissed', 0];
    }
    for ($i = law_thin($c); $i > 0; $i--) {
        $c['court']['jury'][random_int(0, 5)]['mood']++;
    }
    $order = array_keys(array_filter($c['evidence'], fn (array $e): bool => $e['st'] !== 'gone'));
    usort($order, fn (int $a, int $b): int => law_weight($c['evidence'][$b]) <=> law_weight($c['evidence'][$a]));
    $c['court'] += ['round' => 0, 'plan' => array_slice($order, 0, MCC_COURT_COUNTS), 'used' => [], 'law' => 2, 'proved' => 0, 'truth' => 0, 'carry' => 0, 'late' => 0, 'log' => []];
    while ($c['court']['round'] < law_stage($c)['of']) {
        $says = law_says($me, $p, $c);
        if ($how === 'random') {
            $way = law_pick(array_keys($says));
        } else {
            $best = -INF;
            foreach ($says as $k => $s) {
                $worth = $s['chance'];
                if ($how === 'reads') {          // what it does to the row, if you have read them all
                    $up = $down = 0;
                    foreach ($c['court']['jury'] as $j) {
                        [, $likes, $hates] = law_words('jurors')[$j['j']];
                        $up += $k === 'law' ? 0.05 : ($k === 'quiet' ? -0.18 : ($k === 'truth' ? ($c['court']['truth'] > 0 ? -1 : 0) + ($likes === 'truth' ? 2 : ($hates === 'truth' ? -1 : 0.35)) : ($likes === $k ? 2 : ($hates === $k ? -1 : 0.5))));
                        $down += $k === 'law' ? 0.45 : ($hates === $k ? 2 : ($likes === $k ? 0.35 : 0.55));
                    }
                    $worth = $s['chance'] * $up - (100 - $s['chance']) * $down;
                } elseif ($k === 'truth' || $k === 'quiet') {
                    $worth = $k === 'truth' && $c['court']['truth'] > 0 ? 20 : 40;
                }
                if ($worth > $best) {
                    [$best, $way] = [$worth, $k];
                }
            }
        }
        $s = $says[$way];
        $e = law_stage($c)['e'];
        $ok = random_int(1, 100) <= $s['chance'];
        law_move($c['court']['jury'], $way, $ok);
        if ($e !== null && (!$ok || $way === 'truth' || $way === 'quiet')) {
            $c['court']['proved'] += law_weight($c['evidence'][$e]) * ($way === 'quiet' ? 0.7 : 1);
        }
        $c['court']['truth'] += $way === 'truth' ? 1 : 0;
        $c['court']['law'] -= $way === 'law' ? 1 : 0;
        $c['court']['carry'] = $way === 'quiet' ? MCC_COURT_QUIET : 0;
        $c['court']['used'][$way] = ($c['court']['used'][$way] ?? 0) + 1;
        $c['court']['round']++;
    }
    $free = array_sum(law_votes($c['court'], 50));
    return [$free > 3 ? 'walked' : ($free === 3 ? 'hung' : 'guilty'), $free < 3 ? law_severity((float)max(1, $c['court']['proved']), $p, $c) : 0];
}

printf("%-52s %9s %7s %6s %7s   %s\n", "{$n} trials each, level 20", 'dismissed', 'walked', 'hung', 'guilty', 'a sentence, on average');
foreach ([['pike', false, 'random', 'free lawyer, no errands, says anything'], ['pike', false, 'odds', 'free lawyer, no errands, says the likeliest'], ['pike', false, 'reads', 'free lawyer, no errands, watches the jury'], ['pike', true, 'odds', 'free lawyer, errands, the likeliest'],
    ['pike', true, 'reads', 'free lawyer, errands, watches the jury'], ['crane', false, 'odds', 'Crane, no errands, the likeliest'], ['lisle', false, 'odds', 'Lisle, no errands, the likeliest'], ['halloran', false, 'reads', 'Halloran, no errands, watches the jury'], ['lisle', true, 'reads', 'Lisle, errands, watches the jury'], ['tolliver', true, 'reads', 'Tolliver, errands, watches the jury'],
    ['lisle', true, 'reads', '  the same, with three convictions and a full card', 3, 5]] as $row) {
    $n_of = ['dismissed' => 0, 'walked' => 0, 'hung' => 0, 'guilty' => 0];
    $sum = 0;
    for ($i = 0; $i < $n; $i++) {
        [$end, $s] = odds_trial($row[0], $row[1], $row[2], 4, $row[4] ?? 0, $row[5] ?? 0);
        $n_of[$end]++;
        $sum += $s;
    }
    $s = $n_of['guilty'] ? $sum / $n_of['guilty'] : 0;
    printf("%-52s %8d%% %6d%% %5d%% %6d%%   severity %.1f: %d min, or %.1f%% of a day's work and a week\n", $row[3], ...array_map(fn (int $k): int => (int)round($k * 100 / $n), array_values($n_of)), ...[$s, min(MCC_LAW_CELL, 10 + 5 * $s), law_fine_percent((int)round($s)) / 2]);
}
