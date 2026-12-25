<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
/**
 * Finds the shortest way through a job on paper without being seen once, or null. It walks every night there could be, a turn
 * at a time, through the game's own referee, so what it finds is something a player could do. No coin: that is kept for players.
 */
function drafts_solve(array $plan, int $most = 150): ?string
{
    // round the loose boards first: every noise makes a different night, and there are too many of those to walk unless there is no other way
    return drafts_search($plan, $most, false) ?? (str_contains($plan['map'], 'b') ? drafts_search($plan, $most, true) : null);
}

function drafts_search(array $plan, int $most, bool $boards): ?string
{
    $start = draft_begin($plan);
    $layer = [['', $start]];
    $before = [];
    // where everybody is comes round again after this many turns
    $turns = 1;
    foreach ($start['watch'] as $w) {
        $a = $turns;
        $b = count($w[1]);
        while ($b) {
            [$a, $b] = [$b, $a % $b];
        }
        $turns = intdiv($turns * count($w[1]), $a);
    }
    for ($t = 0; $t < $most && $layer && count($before) < 400000; $t++) {
        $next = [];
        foreach ($layer as [$path, $s]) {
            foreach (['N', 'E', 'S', 'W', '.'] as $m) {
                $n = $s;
                if (!draft_move($plan, $n, $m) || $n['nerve'] < 1 || $n['st'] === 'caught' || (!$boards && $plan['map'][$n['at']] === 'b')) {
                    continue;
                }
                if ($n['st'] === 'out') {
                    return $path . $m;
                }
                $lag = implode(',', array_map(fn (int $i, int $h): string => ($n['t'] - $i) . ($h ? "h{$h}" : ''), $n['idx'], $n['hark']));
                ksort($n['work']);
                $key = $n['at'] . '|' . (int)$n['loot'] . (int)$n['key'] . (int)$n['pulled'] . '|' . $n['dark'] . '|' . http_build_query($n['work']) . '|' . $lag . '|' . ($n['t'] % $turns);
                if (isset($before[$key])) {
                    continue;
                }
                $before[$key] = true;
                $n['sees'] = $n['found'] = $n['say'] = [];             // worked out again on the next move
                $next[] = [$path . $m, $n];
            }
        }
        $layer = $next;
    }
    return null;
}
