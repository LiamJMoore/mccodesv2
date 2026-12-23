<?php
declare(strict_types=1);

/**
 * LMCodes: a switching job (control.php). Something has to be made dead so that people can put their hands on it, and made live again afterwards.
 *
 * WHAT IS PLAYED. First a plan: which switches will stand between the work and everything live. Then the work itself, one act at a time and in any order that
 * the player likes: tell the desk, open, lock, prove the tester, prove dead, earth, hand over the permit, take it back, and undo it all.
 *
 * WHAT IS TRUE IN IT. There is no list of right answers in the code. The drawing (engine/control/jobs.php) is a small network, and after each act it is
 * worked out what is live and what current goes where (switch_live(), switch_carries()). A breaker opens anything. A disconnector opened, or closed, while it
 * would carry load draws an arc. A second way round makes it safe, which is how a circuit is moved from bar to bar. An earth closed on
 * something live is a fault. Work begins when the permit is handed over, and what it begins on is what is there.
 *
 * It is about keeping people alive and there is nothing in it that would help anybody to do anything else.
 */
const MCC_SWITCH_SMALL = 7;                // points for a slip
const MCC_SWITCH_LARGE = 34;               // and for one that somebody will write a report about
const MCC_SWITCH_MOST = 90;                // acts, before everybody goes home whatever has happened

function switch_jobs(): array
{
    static $all = null;
    return $all ??= require dirname(__DIR__) . '/control/jobs.php';
}

/** The job as this shift has it: the same drawing with its own numbers on the switches. */
function switch_job(array $s): array
{
    $j = switch_jobs()[$s['job']];
    $num = fn (string $t): string => (string)preg_replace_callback('/\{(\d+)\}/', fn (array $m): string => (string)((int)$m[1] + $s['add'] * (strlen($m[1]) > 2 ? 10 : 1)), $t);
    foreach (['brief', 'tip'] as $k) {
        $j[$k] = $num($j[$k]);
    }
    $j['nodes'] = array_map($num, $j['nodes']);
    foreach ($j['dev'] as $k => $d) {
        $j['dev'][$k][0] = $num($d[0]);
    }
    return $j;
}

function switch_new(string $job, callable $rnd): array
{
    $j = switch_jobs()[$job];
    return ['is' => 'switch', 'job' => $job, 'add' => $rnd(0, 8), 'stage' => 'plan', 'plans' => 0, 'plan' => [], 'on' => array_map(fn (array $d): bool => $d[4], $j['dev']), 'lock' => [], 'earth' => [], 'dead' => [], 'tester' => 0, 'proved' => [], 'asked' => false,
        'permit' => false, 'worked' => false, 'n' => 0, 'min' => 0, 'off' => 0, 'small' => 0, 'large' => 0, 'did' => [], 'hurt' => 0, 'over' => false];
}

/** Which nodes can be reached from $from through what is closed, leaving out one device. */
function switch_reach(array $j, array $on, string $from, string $without = ''): array
{
    $seen = [$from => true];
    $next = [$from];
    while ($next) {
        $at = array_pop($next);
        foreach ($j['dev'] as $k => $d) {
            if ($k === $without || !$on[$k]) {
                continue;
            }
            $to = $d[2] === $at ? $d[3] : ($d[3] === $at ? $d[2] : '');
            if ($to !== '' && !isset($seen[$to])) {
                $seen[$to] = true;
                $next[] = $to;
            }
        }
    }
    return $seen;
}

/** The nodes that are live: node => where from. */
function switch_live(array $j, array $on): array
{
    $out = [];
    foreach ($j['src'] as $n => $name) {
        foreach (switch_reach($j, $on, $n) as $to => $_) {
            $out[$to] ??= $name;
        }
    }
    return $out;
}

/** Whether a device would have current through it if it were closed: only when there is no other way round it, something live on one side, and load or another source on the other. */
function switch_carries(array $j, array $on, string $key): bool
{
    $on[$key] = false;
    [, , $a, $b] = $j['dev'][$key];
    $left = switch_reach($j, $on, $a);
    if (isset($left[$b])) {
        return false;
    }
    $right = switch_reach($j, $on, $b);
    $src = fn (array $side): bool => array_intersect_key($j['src'], $side) !== [];
    $load = fn (array $side): bool => array_intersect_key($j['load'], $side) !== [];
    return ($src($left) && ($load($right) || $src($right))) || ($src($right) && $load($left));
}

/** Homes with no light. */
function switch_dark(array $j, array $on): int
{
    $live = switch_live($j, $on);
    return array_sum(array_map(fn (string $n): int => isset($live[$n]) ? 0 : $j['load'][$n][0], array_keys($j['load'])));
}

/** What can be done: groups for the page. keys are what the buttons send. */
function switch_ways(array $s): array
{
    if ($s['over'] || $s['stage'] === 'plan') {
        return [];
    }
    $j = switch_job($s);
    $out = ['call' => !$s['asked'], 'tester' => true];
    foreach ($j['dev'] as $k => $d) {
        $out["op:{$k}"] = !isset($s['lock'][$k]);
        $out["lock:{$k}"] = !$s['on'][$k];
    }
    foreach ($j['nodes'] as $n => $name) {
        $out["dead:{$n}"] = true;
        if (in_array($n, $j['work'], true)) {
            $out["earth:{$n}"] = true;
        }
    }
    $out['permit'] = !$s['permit'] && !$s['worked'];
    $out['back'] = $s['permit'];
    $out['done'] = !$s['permit'];
    return array_filter($out);
}

/** The plan: what is to be open and locked. [state, say] */
function switch_plan(array $s, array $points): array
{
    if ($s['over'] || $s['stage'] !== 'plan') {
        return [$s, null];
    }
    $j = switch_job($s);
    $points = array_values(array_intersect(array_keys($j['dev']), $points));
    if (!$points) {
        return [$s, ['tone' => 'info', 'key' => 'plan_none']];
    }
    $s['plan'] = $points;
    $miss = array_diff($j['points'], $points);
    $more = array_diff($points, $j['points'], $j['also'] ?? []);
    if (!$miss && !$more) {
        $s['stage'] = 'field';
        return [$s, ['tone' => 'win', 'key' => $s['plans'] === 0 ? 'plan_good' : 'plan_then']];
    }
    $s['plans']++;
    if ($s['plans'] >= 3) {
        $s['stage'] = 'field';
        $s['plan'] = $j['points'];
        return [$s, ['tone' => 'info', 'key' => 'plan_hers']];
    }
    $k = $miss ? array_values($miss)[0] : '';
    return [$s, ['tone' => 'lose', 'key' => $miss ? 'plan_short' : 'plan_long', 'about' => $k !== '' ? $j['nodes'][array_key_exists($j['dev'][$k][2], $j['src']) || !in_array($j['dev'][$k][2], $j['work'], true) ? $j['dev'][$k][2] : $j['dev'][$k][3]] : $j['dev'][array_values($more)[0]][0]]];
}

/** One act: [state, ['tone', 'key', 'about', 'small' => slips, 'large']] or [state, null]. */
function switch_do(array $s, string $act): array
{
    if (!isset(switch_ways($s)[$act])) {
        return [$s, null];
    }
    $j = switch_job($s);
    [$do, $k] = array_pad(explode(':', $act, 2), 2, '');
    $say = ['tone' => 'info', 'key' => $do, 'about' => ''];
    $slip = function (string $why) use (&$s, &$say): void {            // the same slip is only counted twice
        $n = count(array_keys(array_column($s['did'], 0), $why, true));
        if ($n < 2) {
            $s['small']++;
        }
        $s['did'][] = [$why, $say['about']];
        $say['slip'][] = $why;
    };
    $bang = function (string $why, bool $end) use (&$s, &$say): void {
        $s['large']++;
        $s['did'][] = [$why, $say['about']];
        $say = ['tone' => 'lose', 'key' => $why] + $say;
        if ($end || $s['large'] >= 2) {
            $s['over'] = true;
            $s['end'] = $why;
        }
    };
    $s['n']++;
    $s['min'] += ['call' => 1, 'op' => 3, 'lock' => 1, 'tester' => 1, 'dead' => 2, 'earth' => 3, 'permit' => 50, 'back' => 3, 'done' => 1][$do];
    $live = switch_live($j, $s['on']);
    $dark = switch_dark($j, $s['on']);
    if ($do === 'call') {
        $s['asked'] = true;
        $say['tone'] = 'win';
    } elseif ($do === 'op') {
        $d = $j['dev'][$k];
        $say['about'] = $d[0];
        $say['what'] = $d[1];
        $close = !$s['on'][$k];
        $say['key'] = $close ? 'close' : 'open';
        if (!$s['asked']) {
            $slip('unasked');
            $s['asked'] = true;
        }
        $on = [$k => $close] + $s['on'];
        $carry = switch_carries($j, $on, $k);
        $now = switch_live($j, $on);
        $hot = array_intersect_key($s['earth'], $now);
        $s['on'] = array_replace($s['on'], [$k => $close]);
        $s['dead'] = [];                                               // whatever was proved was proved before this
        if ($s['permit'] && $close && array_intersect_key(array_flip($j['work']), $now)) {
            $s['hurt'] = 2;
            $bang('onmen', true);
        } elseif ($hot) {
            $s['on'][$k] = false;
            $bang('onearth', true);
        } elseif ($carry && $d[1] === 'dis') {
            $s['hurt'] = 1;
            $bang('arc', false);
        } elseif ($s['worked'] && $close && !$s['permit'] && isset($live[$d[2]]) !== isset($live[$d[3]])) {
            $say['key'] = 'alive';
        }
        if (switch_dark($j, $s['on']) > $dark && $say['key'] === 'open') {
            $say['key'] = 'darker';
        } elseif (switch_dark($j, $s['on']) < $dark && !isset($s['end'])) {
            $say['key'] = $say['tone'] === 'lose' ? $say['key'] : 'lights';
        }
        if (!$close && !in_array($k, [...$j['points'], ...($j['also'] ?? []), ...($j['keep'] ?? [])], true)) {
            $slip('wrong');
        }
    } elseif ($do === 'lock') {
        $say['about'] = $j['dev'][$k][0];
        if (isset($s['lock'][$k])) {
            unset($s['lock'][$k]);
            $say['key'] = 'unlock';
            if ($s['permit']) {
                $slip('unlocked');
            }
        } else {
            $s['lock'][$k] = 1;
        }
    } elseif ($do === 'tester') {
        $s['tester'] = 1;
        $s['proved'] = array_replace($s['proved'], $s['dead']);        // proved before and after: now it counts
        $say['key'] = $s['dead'] ? 'tester_after' : 'tester';
    } elseif ($do === 'dead') {
        $say['about'] = $j['nodes'][$k];
        if (!$s['tester']) {
            $slip('untried');
        }
        $s['tester'] = 0;
        if (isset($live[$k])) {
            $say['key'] = 'live';
            $say['tone'] = 'lose';
            $s['dead'] = [];
        } else {
            $s['dead'][$k] = 1;
            $s['proved'][$k] = 0;
            $say['tone'] = 'win';
        }
    } elseif ($do === 'earth') {
        $say['about'] = $j['nodes'][$k];
        if (isset($s['earth'][$k])) {
            unset($s['earth'][$k]);
            $say['key'] = 'unearth';
            if ($s['permit']) {
                $s['earth'][$k] = 1;
                $bang('bare', false);
            }
        } elseif (isset($live[$k])) {
            $s['hurt'] = 2;
            $bang('earthlive', true);
        } else {
            $s['earth'][$k] = 1;
            $say['tone'] = 'win';
            if (!isset($s['dead'][$k])) {
                $slip('unproved');
            } elseif (!($s['proved'][$k] ?? 0)) {
                $slip('halfproved');
            }
        }
    } elseif ($do === 'permit') {
        $hot = array_intersect_key(array_flip($j['work']), $live);
        $bare = array_diff($j['work'], array_keys($s['earth']));
        $gate = array_filter($j['points'], fn (string $p): bool => $s['on'][$p]);
        if ($hot) {
            $s['hurt'] = 2;
            $s['permit'] = true;
            $bang('worklive', true);
        } elseif ($bare || $gate) {                                    // dead, and nothing but luck keeps it so
            $s['permit'] = $s['worked'] = true;
            $bang($bare ? 'noearth' : 'nogate', false);
        } else {
            $s['permit'] = $s['worked'] = true;
            $say['tone'] = 'win';
            if (array_diff($j['points'], array_keys($s['lock']))) {
                $say['about'] = $j['dev'][array_values(array_diff($j['points'], array_keys($s['lock'])))[0]][0];
                $slip('nolock');
            }
        }
        if (!$s['over']) {
            $s['off'] += 50 * switch_dark($j, $s['on']);
        }
    } elseif ($do === 'back') {
        $s['permit'] = false;
        $say['tone'] = 'win';
    } elseif ($do === 'done') {
        $usual = array_map(fn (array $d): bool => $d[4], $j['dev']);
        if (!$s['worked']) {
            $say['key'] = 'early';
            if (++$s['plans'] > 4) {
                $s['over'] = true;
                $s['end'] = 'gaveup';
            }
        } elseif ($s['earth'] || $s['on'] !== $usual) {
            $say['key'] = $s['earth'] ? 'stillearth' : 'notback';
            $odd = array_keys(array_diff_assoc(array_map('intval', $s['on']), array_map('intval', $usual)));
            $say['about'] = $odd ? $j['dev'][$odd[0]][0] : '';
            $slip('hurry');
        } else {
            $s['over'] = true;
            $s['end'] = 'done';
            $say['tone'] = 'win';
        }
    }
    if ($do !== 'permit') {
        $s['off'] += 3 * switch_dark($j, $s['on']);
    }
    if ($s['n'] >= MCC_SWITCH_MOST && !$s['over']) {
        $s['over'] = true;
        $s['end'] = 'late';
    }
    return [$s, $say];
}

/** The way somebody who knows the job does it: a list of acts. The tests walk it, and so does tools/dev/control_sim.php. */
function switch_known(string $job): array
{
    $j = switch_jobs()[$job];
    $prove = [];
    foreach ($j['work'] as $n) {
        array_push($prove, 'tester', "dead:{$n}", 'tester', "earth:{$n}");
    }
    $unearth = array_map(fn (string $n): string => "earth:{$n}", $j['work']);
    $lock = array_map(fn (string $p): string => "lock:{$p}", $j['points']);
    [$out, $in] = [
        'oil' => [['op:w2', 'op:w1', 'op:s3'], ['op:s3', 'op:w1', 'op:w2']],
        'breaker' => [['op:cb', 'op:d3', 'op:d7'], ['op:d7', 'op:d3', 'op:cb']],
        'line' => [['op:c1', 'op:d1', 'op:c2', 'op:d2'], ['op:d1', 'op:c1', 'op:d2', 'op:c2']],
        'bars' => [['op:k', 'op:i2', 'op:i1', 'op:f2', 'op:f1', 'op:h2', 'op:h1', 'op:k', 'op:k1'], ['op:k1', 'op:k', 'op:i1', 'op:i2', 'op:f1', 'op:f2', 'op:h1', 'op:h2', 'op:k']],
    ][$job];
    return ['call', ...$out, ...$lock, ...$prove, 'permit', 'back', ...$unearth, ...$lock, ...$in, 'done'];
}

/** What a job came to. */
function switch_score(array $s): array
{
    $j = switch_job($s);
    $done = ($s['end'] ?? '') === 'done';
    $needed = $s['job'] === 'line' ? 3 * 60 * 3 : 0;                   // three cottages that nobody can help
    $all = max(1, array_sum(array_map(fn (array $l): int => $l[0], $j['load'])) * 60);
    $lost = max(0, $s['off'] - $needed) / $all;
    $parts = ['order' => max(0, 60 - MCC_SWITCH_SMALL * $s['small'] - MCC_SWITCH_LARGE * $s['large']), 'plan' => max(0, 20 - 8 * $s['plans']), 'homes' => $s['worked'] ? (int)round(20 * max(0, 1 - 1.4 * $lost)) : 0];
    $score = array_sum($parts);
    if (!$done) {
        $score = min($s['large'] > 0 ? 6 : 25, $score);
    }
    return ['score' => (int)$score, 'parts' => array_map('intval', $parts), 'homes' => (int)$s['off'], 'min' => $s['min'], 'black' => in_array($s['end'] ?? '', ['onmen', 'onearth', 'earthlive', 'worklive'], true)];
}
