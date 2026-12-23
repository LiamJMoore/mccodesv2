<?php
/**
 * LMCodes: what housebreaking comes to, by playing it:  php tools/dev/prowl_sim.php [nights]
 *
 * Plays engine/mods/ProwlNight.php as it is, without a database, on the real streets of every city, for three sorts of burglar:
 *   cased    has the week, the locks, the easy way in, the stair and the best things in the notebook, picks an hour when the house is empty or asleep, and brings the right tools
 *   half     has watched, so knows who is in, but has asked nobody anything
 *   blind    sees a door, goes home for a crowbar and comes back at ten in the evening
 * Prints how it ends and what it pays, then dollars and experience a day at levels 5, 20 and 50 beside crime and missions.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$root = dirname(__DIR__, 2);
foreach (['helpers', 'mods/Payday', 'mods/ProwlHomes', 'mods/ProwlNight', 'mods/Prowl'] as $f) {
    require_once "{$root}/engine/{$f}.php";
}
$_CONFIG = ['code' => 'sim'];
$nights = max(100, (int)($argv[1] ?? 1500));

/** Play one night. $know as prowl_begin() has it. Returns [how it ended, thousandths of a day in the bag at the fence's ordinary price, cash the same, minutes]. */
function sim_night(array $h, int $at, array $tools, array $know, bool $greedy): array
{
    $sleepers = in_array('sleep', $know, true);
    $x = prowl_begin($h, $at, ['tools' => $tools, 'locks' => $h['locks'], 'gone' => [], 'know' => $know, 'nosy' => prowl_in_view($h['city'], $h['door']) && prowl_watched($h['city'], $at), 'beside' => prowl_noticed($h, $at), 'beat' => prowl_beat($h['city'], $at), 'sky' => 'clear', 'wary' => 0, 'dog' => $h['dog']]);
    $do = function (string $a, string $b = '') use (&$x): bool {
        $ok = prowl_act($x, $a, $b) === null;
        $x['step']++;
        return $ok;
    };
    $rooms = prowl_plan($x)['rooms'];
    if (in_array('weak', $know, true)) {
        $ways = ['weak', 'back', 'front'];
    } else {
        $ways = $sleepers ? ['back', 'front'] : ['front', 'back'];
    }
    foreach ($ways as $w) {
        if ($do('enter', $w)) {
            break;
        }
    }
    if ($x['stage'] === 'step') {
        $do('home');
    }
    $todo = array_keys($rooms);
    if (in_array('loot', $know, true)) {                                     // the rooms with the best things in them first
        $best = [];
        foreach (prowl_best($x, 3) as [$room]) {
            $best[$room] = 1;
        }
        $todo = array_unique([...array_keys($best), ...$todo]);
    }
    for ($guard = 0; !isset($x['end']) && $guard < 200; $guard++) {
        if ($x['stage'] === 'met') {
            in_array('bluff', $know, true) && $do('bluff') || (prowl_weight($x) <= MCC_PROWL_RUN[$x['people'][$x['by']]['legs']] || (!$x['people'][$x['by']]['grip'] || !$sleepers) ? $do('run') : $do('drop'));
            continue;
        }
        if ($x['stage'] === 'law') {
            $do('over');
            continue;
        }
        $look = array_filter($x['people'], fn (array $p): bool => $p['mv'] !== null && $p['mv']['why'] === 'look');
        $soon = $x['police'] !== null && $x['police'] - $x['m'] < 7;
        $go = $soon || $x['woken'] >= 2 || prowl_weight($x) >= $x['cap'] - 1 || (!$todo && true);
        $from = $x['room'];
        if ($look && !$go) {
            $to = end(array_values($look)[0]['mv']['path']);
            if ($to === $from) {
                foreach ($rooms[$from][3] as $n) {
                    if (!in_array($n, array_values($look)[0]['mv']['path'], true) && $do('go', $n)) {
                        continue 2;
                    }
                }
                $go = true;
            } else {
                $do('still');
                continue;
            }
        }
        if (!$go) {
            $next = reset($todo);
            if ($next === $from) {
                array_shift($todo);
                if (prowl_loud($x, 1) === 2 && $x['noise'] + 10 > 24 && $sleepers) {
                    continue;
                }
                $do($greedy ? 'quick' : 'slow');
                for ($g = 0; $g < 6 && $x['stage'] === 'in' && !isset($x['end']); $g++) {
                    $n = $v = -1;
                    foreach ($x['loot'][$x['room']] ?? [] as $k => [$id, , $s]) {
                        $t = prowl_thing($id, $x['kind']);
                        [, $noise] = prowl_cost_take($x, $k);
                        $wake = min([99, ...array_map(fn (array $p): int => $p['s'] === 'z' ? $p['wake'] : 99, $x['people'])]);
                        if ($s === 1 && $t['v'] / max(1, $t['w']) > $v && $t['w'] + prowl_weight($x) <= $x['cap'] && ($greedy || $x['noise'] + prowl_loud($x, $noise) < $wake)) {
                            [$n, $v] = [$k, $t['v'] / max(1, $t['w'])];
                        }
                    }
                    if ($n < 0 || !$do('take', (string)$n)) {
                        break;
                    }
                }
                continue;
            }
            $path = prowl_path($x, $from, (string)$next);
            if (!$do('go', $path[1])) {
                array_shift($todo);
            } elseif (!$greedy && $x['stage'] === 'in' && $x['noise'] > 14) {
                $do('still');
            }
            continue;
        }
        $front = prowl_front($x);
        $back = prowl_plan($x)['exit'];
        $out = $rooms[$from][1] === 0 && $from === $front && prowl_copper($x) > 0 ? $front : $back;
        if ($from === $out || prowl_out($x) === 'side') {
            $do('leave');
        } else {
            $path = prowl_path($x, $from, $out);
            if (!$do('go', $path[1])) {
                $do('still');
                if ($guard > 60) {
                    prowl_out($x) !== '' ? $do('leave') : null;
                }
            }
        }
    }
    $v = $cash = 0;
    foreach ($x['bag'] as [, , $id]) {
        $t = prowl_thing($id, $x['kind']);
        $t['kind'] === 'cash' ? $cash += $t['v'] : ($v += $t['v']);
    }
    if (getenv('SIM_SHOW') && in_array($x['end'] ?? 'stuck', explode(',', (string)getenv('SIM_SHOW')), true)) {
        fprintf(STDERR, "%s %s way=%s room=%s why=%s m=%d woken=%d\n%s\n\n", $x['end'] ?? 'stuck', $x['kind'], $x['way'], $x['room'], $x['why'], $x['m'], $x['woken'], implode("\n", array_map(fn (array $l): string => "   {$l[1]}", $x['log'])));
    }
    return [$x['end'] ?? 'stuck', in_array($x['end'] ?? '', ['clear', 'seen', 'law'], true) ? $v : 0, in_array($x['end'] ?? '', ['clear', 'seen', 'law'], true) ? $cash : 0, $x['m']];
}

$start = strtotime('2026-03-02 00:00:00 UTC');
$all = ['sleep', 'weak', 'locks', 'in', 'loot', 'stair', 'bluff', 'dog'];
$pay = [];
printf("%-8s%8s%8s%8s%8s%8s%8s%10s%9s%8s\n", '', 'clear', 'empty', 'away', 'seen', 'law', 'jail', 'at Orle', 'cash', 'min');
foreach (['cased', 'half', 'blind'] as $who) {
    $r = [];
    for ($i = 0; $i < $nights; $i++) {
        mt_srand($i);
        $city = mt_rand(1, 14);
        $day = $start + mt_rand(0, 300) * 86400;
        $door = mt_rand(0, 11);
        $h = prowl_home($city, $door, $day);
        if ($h['event'] === 'let') {
            continue;
        }
        $hours = [];
        for ($t = 18; $t < 30; $t++) {
            $s = prowl_house($h, $day + $t * 3600);
            $long = 0;
            while ($long < 90 && prowl_house($h, $day + $t * 3600 + $long * 60) === $s) {
                $long += 10;
            }
            $hours[$t] = ($s === 'e' ? 200 : ($s === 'a' ? 100 : 0)) + $long - (prowl_noticed($h, $day + $t * 3600) ? 150 : 0);      // not while next door is in the yard
        }
        arsort($hours);
        $h = prowl_home($city, $door, $day + ($who === 'blind' ? 22 : array_key_first($hours)) * 3600);
        $r[] = match ($who) {
            'cased' => sim_night($h, $day + array_key_first($hours) * 3600, [$h['dog'] ? 'sausage' : 'sack', 'picks'], $all, false),
            'half' => sim_night($h, $day + array_key_first($hours) * 3600, ['sack', 'picks'], ['in', 'sleep'], false),
            default => sim_night($h, $day + 22 * 3600, ['jemmy', 'sack'], [], true),
        };
    }
    $n = count($r);
    $share = fn (string $e): string => sprintf('%7.0f%%', count(array_filter($r, fn (array $a): bool => $a[0] === $e)) * 100 / $n);
    [$v, $c, $m] = [array_sum(array_column($r, 1)) / $n, array_sum(array_column($r, 2)) / $n, array_sum(array_column($r, 3)) / $n];
    printf("%-8s%s%s%s%s%s%s%9.1f%%%8.1f%%%8d%s\n", $who, $share('clear'), $share('empty'), $share('away'), $share('seen'), $share('law'), $share('jail'), $v * MCC_PROWL_RATE / 1000, $c / 10, $m, count(array_filter($r, fn (array $a): bool => $a[0] === 'stuck')) ? ' STUCK' : '');
    $pay[$who] = ($v * MCC_PROWL_RATE / 100 + $c) / 1000;
}
echo "\nA day of it, one house, against an ordinary day (crime, missions, the daily reward):\n";
printf("%-8s%12s%12s%12s%14s%14s%12s\n", 'Level', 'a day', 'cased', 'blind', 'brave used', 'cased, net', 'EXP, % of level');
foreach ([5, 20, 50] as $l) {
    $brave = days_work($l) / 8 * MCC_PROWL_BRAVE / 100;                      // what the same brave would have brought in crimes: a day is eight bars of it
    printf("%-8d%12s%12s%12s%14s%14s%12s\n", $l, number_format(ordinary_day($l)), number_format(ordinary_day($l) * $pay['cased']), number_format(ordinary_day($l) * $pay['blind']), number_format($brave), number_format(ordinary_day($l) * $pay['cased'] - $brave), MCC_PROWL_EXP);
}
