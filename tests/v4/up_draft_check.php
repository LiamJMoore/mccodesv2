<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
// for tests/v4/up_draft.py: along the way through every job the city drew, whether what stops a walk, and what is said aloud, depends on anything the player cannot know
foreach (['DraftsNight', 'Drafts', 'DraftsEar'] as $f) {
    require dirname(__DIR__, 2) . "/engine/mods/{$f}.php";
}
$out = ['asked' => 0, 'leaks' => [], 'traps' => [], 'stops' => 0, 'sentences' => 0];
foreach (draft_city() as $key => $d) {
    $plan = $d['plan'];
    $floor = draft_floor($plan);
    $s = draft_begin($plan);
    foreach (str_split($d['run']) as $t => $m) {
        // the same moment, with everything the player has not been shown changed: rounds go elsewhere from here on, and the floor is plain
        $other = $s;
        foreach ($s['watch'] as $k => [$sort, $round]) {
            for ($i = $s['idx'][$k] + 1; $i < count($round); $i++) {
                $other['watch'][$k][1][$i] = $round[0];
            }
        }
        $bare = ['map' => $floor] + $plan;
        foreach (['N', 'E', 'S', 'W', '.'] as $try) {
            $out['asked']++;
            $is = draft_wary($plan, $s, 0, $try);
            $out['stops'] += $is >= 0 ? 1 : 0;
            if ($is !== draft_wary($bare, $other, 0, $try)) {
                $out['leaks'][] = "{$key} {$t} {$try}";
            }
        }
        $ear = draft_ear($floor, draft_view($plan, $s));
        $all = implode(' ', [$ear['at'], $ear['sides'], ...$ear['who'], ...$ear['lies']]);
        $out['sentences'] += count($ear['who']) + count($ear['lies']);
        if (preg_match_all('/(?:plate that rings|loose board) at ([A-L]\d+)/', $all, $is)) {
            foreach ($is[1] as $square) {
                if (!in_array($square, array_map('draft_square', array_keys($s['found'])), true)) {
                    $out['traps'][] = "{$key} {$t} {$square}";
                }
            }
        }
        if ($all !== implode(' ', array_merge(...array_map(fn ($x): array => (array)$x, array_values(draft_ear($floor, draft_view($plan, $other))))))) {
            $out['leaks'][] = "{$key} {$t} aloud";
        }
        draft_move($plan, $s, $m);
    }
}
echo json_encode($out);
