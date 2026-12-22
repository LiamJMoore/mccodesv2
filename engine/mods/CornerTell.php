<?php
declare(strict_types=1);

/**
 * LMCodes: the telling of a bout. engine/mods/CornerRing.php says what happened; this finds the words, from
 * engine/corner/telling.php, and does not use the same ones twice: a manager's last MCC_CORNER_SEEN lines are remembered from
 * one bout to the next, and when a drawer is empty the line that was read longest ago comes out first.
 */
const MCC_CORNER_SEEN = 260;
const MCC_CORNER_ROUNDS = [1 => 'first', 'second', 'third', 'fourth', 'fifth', 'sixth', 'seventh', 'eighth', 'ninth', 'tenth', 'eleventh', 'twelfth'];

function corner_words(): array
{
    static $w = null;
    return $w ??= require dirname(__DIR__) . '/corner/telling.php';
}

/** A line from a drawer that has not been read lately. $used is a list of "drawer:number", the oldest first. */
function corner_line(string $drawer, array &$used): string
{
    $all = corner_words()[$drawer];
    $left = array_diff(array_keys($all), array_map(fn (string $u): int => (int)substr($u, strlen($drawer) + 1), array_filter($used, fn (string $u): bool => str_starts_with($u, $drawer . ':'))));
    if ($left) {
        $n = $left[array_rand($left)];
    } else {
        $old = array_values(array_filter($used, fn (string $u): bool => str_starts_with($u, $drawer . ':')));
        $n = (int)substr($old[random_int(0, max(0, intdiv(count($old), 4)))], strlen($drawer) + 1);
        $used = array_values(array_diff($used, ["{$drawer}:{$n}"]));
    }
    $used[] = "{$drawer}:{$n}";
    $used = array_slice($used, -MCC_CORNER_SEEN);
    return $all[$n];
}

/** Somebody's words: [name, name's, he, his, him]. A player who is boxing is "you". */
function corner_calls(array $f): array
{
    if (($f['state'] ?? '') === 'self') {
        return ['you', 'your', 'you', 'your', 'you'];
    }
    $n = $f['last'];
    return array_merge([$n, $n . (str_ends_with($n, 's') ? '\'' : '\'s')], match ($f['sex']) { 'f' => ['she', 'her', 'her'], 'm' => ['he', 'his', 'him'], default => ['they', 'their', 'them'] });
}

/** Put names and choices into a line. $a did it and $b had it done to them. */
function corner_fill(string $line, array $a, array $b, array $more = []): string
{
    $line = preg_replace_callback('/\[([^\]]*\|[^\]]*)\]/', function (array $m): string {
        $any = explode('|', $m[1]);
        return $any[random_int(0, count($any) - 1)];
    }, $line);
    $line = preg_replace_callback('/\{someone\}/', function (): string {
        $all = corner_words()['someone'];
        return $all[random_int(0, count($all) - 1)];
    }, $line);
    $x = corner_calls($a);
    $y = corner_calls($b);
    $line = strtr($line, $more + ['{A\'s}' => $x[1], '{A}' => $x[0], '{a\'s}' => $x[3], '{aa}' => $x[4], '{a}' => $x[2], '{B\'s}' => $y[1], '{B}' => $y[0], '{b\'s}' => $y[3], '{bb}' => $y[4], '{b}' => $y[2]]);
    return preg_replace_callback('/(^"?|[.?!]"? "?)([a-z])/', fn (array $m): string => $m[1] . strtoupper($m[2]), $line);
}

/**
 * A round, told. $s is the bout as ring_round() left it, $people the two rows. Returns the lines:
 * [['t' => what, 'by' => side, 'n' => how hard, 'a' => [legs, head, cut], 'b' => ..., 'say' => text], ...].
 */
function corner_tell(array $s, array $people, string $hall, array &$used, string $deaf = ''): array
{
    $say = function (string $drawer, string $by) use (&$used, $people, $hall): string {
        return corner_fill(corner_line($drawer, $used), $people[$by], $people[$by === 'a' ? 'b' : 'a'], ['{hall}' => preg_replace('/^the /', '', $hall)]);
    };
    $as = $s['beats'][0];
    $quiet = ['by' => '', 'n' => 0, 'a' => null, 'b' => null];
    $out = [];
    if ($s['round'] === $s['rounds']) {
        $out[] = ['t' => 'talk', 'say' => $say('last', 'a')] + $quiet;
    }
    if ($deaf !== '') {
        $out[] = ['t' => 'deaf', 'say' => $say('deaf', $deaf)] + $quiet;
    }
    // one of the two sets the round up: usually whoever the round belongs to first
    $lead = $as['by'];
    $out[] = ['t' => 'open', 'say' => $say('open.' . $s[$lead]['plan'], $lead)] + $quiet;
    if ($s['round'] % 2 === 1 && $s['over'] === null) {
        $other = $lead === 'a' ? 'b' : 'a';
        $out[] = ['t' => 'open', 'say' => $say('open.' . $s[$other]['plan'], $other)] + $quiet;
    }
    $shout = random_int(1, 5);
    foreach ($s['beats'] as $i => $b) {
        $what = match ($b['t']) { 'hold' => 'clinch', 'dive' => !empty($s['over']['clean']) ? 'dive.good' : 'dive.bad', default => $b['t'] };
        $out[] = ['t' => $b['t'], 'by' => $b['by'], 'n' => $b['n'], 'a' => $b['a'], 'b' => $b['b'], 'say' => $say($what, $b['by'])];
        if ($i === $shout && $s['over'] === null) {
            $out[] = ['t' => 'crowd', 'say' => $say('crowd', $b['by'])] + $quiet;
        }
    }
    if ($s['over'] === null || in_array($s['over']['how'], ['points', 'split', 'draw'], true)) {
        $out[] = ['t' => 'bell', 'say' => $say('bell', $as['by'])] + $quiet;
    }
    return $out;
}

/** How it ended, in a line. */
function corner_ending(array $over, array $people, string $hall, array &$used): string
{
    $w = $over['winner'] === '' ? $people['a'] : $people[$over['winner']];
    $name = ($w['state'] ?? '') === 'self' ? 'you' : corner_name($w);
    return corner_fill(corner_line('end.' . $over['how'], $used), $w, $w, ['{W}' => $name, '{R}' => MCC_CORNER_ROUNDS[$over['round']], '{r}' => (string)$over['round'], '{hall}' => preg_replace('/^the /', '', $hall)]);
}

/** What the trainer thinks the other corner is about to do. */
function corner_sign(string $plan, array $them, array $me, array &$used): string
{
    return corner_fill(corner_line('sign.before', $used) . ' ' . corner_line('sign.' . $plan, $used), $me, $them);
}
