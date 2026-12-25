<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
/**
 * Prints one case a line, as JSON, for a run of days, so tests/v4/under.py can check them by its own reckoning.
 *     php tests/v4/under_cases.php 2026-01-01 400
 */
$root = dirname(__DIR__, 2);
require $root . '/engine/mods/CaseText.php';
require $root . '/engine/mods/Cases.php';
[, $from, $days] = $argv + [1 => '2026-01-01', 2 => '400'];
for ($i = 0; $i < (int)$days; $i++) {
    $day = date('Y-m-d', strtotime("{$from} +{$i} days"));
    $started = hrtime(true);
    $case = case_make($day, 'a key for the tests');
    $case['ms'] = (hrtime(true) - $started) / 1e6;
    $case['again'] = $i % 40 === 0 ? json_encode(case_make($day, 'a key for the tests')) === json_encode(array_diff_key($case, ['ms' => 1])) : true;
    $case['solution'] = case_solution($case);
    echo json_encode($case, JSON_THROW_ON_ERROR), "\n";
}
