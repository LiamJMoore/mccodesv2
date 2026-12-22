<?php
/**
 * LMCodes: what the big scores come to, played a great many times:  php tools/dev/score_odds.php [--n=300]
 *
 * Every place, with the crew's own suggested plan and every question answered by the best odds on the table (a careful
 * player, not a perfect one). Three crews: one player with three specialists, one player alone, and four players. It
 * needs no database. The money is worked out in engine/mods/Score.php, from the same functions.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$root = dirname(__DIR__, 2);
foreach (['helpers', 'Bonus', 'mods/ScorePlaces', 'mods/ScoreNight', 'mods/Score'] as $f) {
    require_once "{$root}/engine/{$f}.php";
}
$times = max(20, (int)(getopt('', ['n::'])['n'] ?? 300));
$who = score_people();
$man = fn (string $k): array => ['u' => 0, 'w' => $k, 'name' => $who[$k]['name'], 'skill' => $who[$k]['points'], 'quirk' => $who[$k]['quirk']];
$me = fn (int $s): array => ['u' => 1, 'w' => '', 'name' => 'You', 'skill' => [$s, $s, $s, $s], 'quirk' => ''];
$crews = ['one and three hired' => [[1 => $me(4), $man('ada'), $man('boxer'), $man('swann')], ['uniform', 'key', 'insider', 'van']], 'the same, unprepared' => [[1 => $me(4), $man('ada'), $man('boxer'), $man('swann')], []],
    'alone, prepared' => [[1 => $me(6)], ['uniform', 'key', 'insider', 'van', 'drill']], 'four players' => [[1 => $me(4), $me(4), $me(4), $me(4)], ['uniform', 'key', 'drill', 'van']]];
foreach ($crews as $name => [$men, $preps]) {
    echo "\n{$name}: " . (implode(', ', $preps) ?: 'nothing') . "\n" . sprintf("%-12s %6s %6s %6s %6s %6s %6s %6s %8s %8s\n", 'place', 'haul%', 'crown', 'bells', 'caught', 'beats', 'asks', 'quiet', 'a player', 'of a day');
    foreach (MCC_SCORE_JOBS as $job) {
        $sum = array_fill_keys(['haul', 'crown', 'bells', 'caught', 'beats', 'asks', 'quiet', 'pay'], 0.0);
        for ($t = 0; $t < $times; $t++) {
            $plan = score_suggest($job, array_map(fn ($m) => $m['skill'], $men), $preps, in_array('van', $preps, true), null, [1]);
            $go = [];
            foreach ($men as $i => $m) {
                $go[$i] = $m + $plan[$i];
            }
            $n = score_night($job, $go, $preps, '', 0, in_array('van', $preps, true) ? 'van' : '');
            for ($guard = 0; !$n['done'] && $guard < 400; $guard++) {
                if (!$n['asks']) {
                    score_step($n);
                    continue;
                }
                $c = score_choices($n, $n['asks'][0]);
                unset($c['give'], $c['pay'], $c['leave'], $c['round']);
                $bad = fn (array $do): float => max(0, $do['a'] ?? 0) + 7 * ($do['t'] ?? 0) + 7 * ($do['back'] ?? 0) + 22 * ($do['x'] ?? 0) + 8 * ($do['d'] ?? 0) + 90 * ($do['caught'] ?? 0) + (($do['away'] ?? 0) === 1 ? 35 : 0) + (isset($do['c']) ? -8 : 0);
                $cost = fn (array $o): float => ($o['chance'] * $bad($o['win']) + (100 - $o['chance']) * $bad($o['lose'])) / 100;
                uasort($c, fn ($a, $b) => $cost($a) <=> $cost($b));
                score_answer($n, (string)array_key_first($c));
                $sum['asks']++;
            }
            $h = score_haul($n);
            $players = count(array_filter($men, fn ($m) => $m['u'] > 0));
            $sum['haul'] += $h['worth'];
            $sum['crown'] += $h['crown'] ? 100 : 0;
            $sum['bells'] += $n['bells'] ? 100 : 0;
            $sum['caught'] += count($h['caught']);
            $sum['beats'] += $n['beat'];
            $sum['quiet'] += $n['peak'] < 30 ? 100 : 0;
            $cut = array_sum(array_map(fn ($m) => $m['w'] === '' ? 0 : $who[$m['w']]['cut'], $men)) + (in_array('insider', $preps, true) ? MCC_SCORE_INSIDE_CUT : 0);
            $sum['pay'] += score_stake($job, $players) * max(0, $h['worth']) / 100 * (100 - $cut) / 100 / $players;
        }
        $a = array_map(fn ($v) => $v / $times, $sum);
        printf("%-12s %6.0f %5.0f%% %5.0f%% %6.2f %6.1f %6.1f %5.0f%% %8s %7.0f%%\n", $job, $a['haul'], $a['crown'], $a['bells'], $a['caught'], $a['beats'], $a['asks'], $a['quiet'], number_format($a['pay']), 100 * $a['pay'] / score_day(score_place($job)['level']));
    }
}
