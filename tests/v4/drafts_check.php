<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
// for tests/v4/drafts.py: what a design is worth on paper and a way through it, as JSON. With no argument, all the city's own; or a plan as JSON and "solve" to print the moves.
foreach (['DraftsNight', 'Drafts'] as $f) {
    require dirname(__DIR__, 2) . "/engine/mods/{$f}.php";
}
require __DIR__ . '/drafts_solver.php';
ini_set('memory_limit', '1500M');
if (isset($argv[1])) {
    $plan = draft_read($argv[1]);
    echo is_string($plan) ? $plan : json_encode(['faults' => draft_faults($plan), 'points' => draft_points($plan), 'run' => ($argv[2] ?? '') === 'solve' ? drafts_solve($plan) : null]);
    exit;
}
$out = [];
foreach (draft_city() as $key => $d) {
    $run = drafts_solve($d['plan']);
    $s = $run === null ? null : draft_replay($d['plan'], $run);
    $out[$key] = ['grade' => $d['grade'], 'points' => draft_points($d['plan']), 'faults' => array_filter(draft_faults($d['plan']), fn (array $f): bool => $f[0]), 'solved' => $run !== null && draft_beats($d['plan'], $run) && $s['nerve'] === 1,
        'turns' => strlen((string)$run), 'proof' => draft_beats($d['plan'], $d['run']), 'by' => $d['by'], 'traps' => strlen(preg_replace('/[^tb]/', '', $d['plan']['map']))];
}
echo json_encode($out);
