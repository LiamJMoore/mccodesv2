<?php
declare(strict_types=1);

/**
 * LMCodes: a job on paper, played out. This file is the referee and knows nothing of players, money or the database.
 *
 * A plan is what draft_read() returns: a floor of 12 by 14 squares, the cameras and the guards. A night is that plan and a
 * string of moves, one letter each, and draft_replay() says where it leads. Nothing is left to chance: the same moves on
 * the same plan always end the same way. The browser only ever gets what draft_view() lets it have.
 *
 * On the floor:  . floor   # wall   = glass (stops you, not a pair of eyes)   d door   l locked door   s steel door
 *                E the way in   X a way out   V the vault   K the key to steel   P the switch for the cameras
 *                t a plate that rings   b a loose board
 * A move:        N E S W a step (or whatever a hand can do there)   . wait   n e s w throw the coin that way
 *
 * One turn: you act; every guard and camera goes on to the next thing it does; then they look.
 */
const MCC_DRAFT_W = 12;
const MCC_DRAFT_H = 14;
const MCC_DRAFT_TILES = '.#=dlsEXVKPtb';
const MCC_DRAFT_STEP = [-MCC_DRAFT_W, 1, MCC_DRAFT_W, -1];          // north, east, south, west
const MCC_DRAFT_SIDES = ['north', 'east', 'south', 'west'];
const MCC_DRAFT_REACH = ['g' => 4, 'c' => 5];                         // how many squares ahead a guard and a camera see
const MCC_DRAFT_PICK = 3;                 // turns to pick a lock
const MCC_DRAFT_CRACK = 4;                // turns to open the vault
const MCC_DRAFT_DARK = 10;                // turns the cameras stay off
const MCC_DRAFT_COIN = 6;                 // squares a coin flies
const MCC_DRAFT_EAR = 5;                  // steps away a guard hears a coin or a board...
const MCC_DRAFT_HARK = 3;                 // ...and the turns they stand and look that way
const MCC_DRAFT_DAWN = 150;               // turns in a night
const MCC_DRAFT_MOST = ['guards' => 4, 'cams' => 5, 'round' => 44, 'l' => 4, 's' => 2, 'K' => 1, 'P' => 1, 'E' => 1, 'X' => 1, 'V' => 1, 't' => 6, 'b' => 6];

/** The square one step that way, or -1 off the edge. */
function draft_next(int $at, int $dir): int
{
    $x = $at % MCC_DRAFT_W;
    if (($dir === 1 && $x === MCC_DRAFT_W - 1) || ($dir === 3 && $x === 0)) {
        return -1;
    }
    $to = $at + MCC_DRAFT_STEP[$dir];
    return $to < 0 || $to >= MCC_DRAFT_W * MCC_DRAFT_H ? -1 : $to;
}

/** Which way it is from one square to one beside it, or -1 when they are not side by side. */
function draft_way(int $from, int $to): int
{
    for ($d = 0; $d < 4; $d++) {
        if (draft_next($from, $d) === $to) {
            return $d;
        }
    }
    return -1;
}

/** A square as people say it: column A to L, row 1 to 14. */
function draft_square(int $at): string
{
    return chr(65 + $at % MCC_DRAFT_W) . (intdiv($at, MCC_DRAFT_W) + 1);
}

/**
 * A plan as it was sent or stored, made sure of: ['map' => 168 letters, 'cams' => [[at, dir, mode]], 'guards' => [[path, dir, mode]]].
 * A string instead when it cannot be a plan at all. Whether it is a good one is draft_faults().
 * Camera modes: 0 still, 1 swings a quarter and back, 2 all the way round. Guards who stand: 0 still, 1 turn about.
 * Guards who walk: 0 there and back, 1 round and round.
 */
function draft_read(string $json): array|string
{
    $no = 'That is not a plan.';
    $in = strlen($json) > 6000 ? null : json_decode($json, true, 6);
    $size = MCC_DRAFT_W * MCC_DRAFT_H;
    if (!is_array($in) || !is_string($map = $in['map'] ?? null) || strlen($map) !== $size || strspn($map, MCC_DRAFT_TILES) !== $size || !is_array($in['cams'] ?? null) || !is_array($in['guards'] ?? null)) {
        return $no;
    }
    $n = count_chars($map, 1);
    foreach (MCC_DRAFT_MOST as $tile => $most) {
        if (strlen((string)$tile) === 1 && ($n[ord($tile)] ?? 0) > $most) {
            return $no;
        }
    }
    foreach (['E', 'X'] as $door) {
        $at = strpos($map, $door);
        if ($at !== false && !in_array(-1, array_map(fn (int $d): int => draft_next($at, $d), range(0, 3)), true)) {
            return $no;
        }
    }
    if (count($in['cams']) > MCC_DRAFT_MOST['cams'] || count($in['guards']) > MCC_DRAFT_MOST['guards']) {
        return $no;
    }
    $int = fn (mixed $v, int $most): bool => is_int($v) && $v >= 0 && $v <= $most;
    $out = ['map' => $map, 'cams' => [], 'guards' => []];
    $taken = [];
    foreach ($in['cams'] as $c) {
        if (!is_array($c) || !$int($c[0] ?? null, $size - 1) || !$int($c[1] ?? null, 3) || !$int($c[2] ?? null, 2) || $map[$c[0]] !== '#' || isset($taken[$c[0]])) {
            return $no;                    // a camera hangs on a wall
        }
        $taken[$c[0]] = true;
        $out['cams'][] = [$c[0], $c[1], $c[2]];
    }
    foreach ($in['guards'] as $g) {
        $path = is_array($g) ? $g[0] ?? null : null;
        if (!is_array($path) || !array_is_list($path) || !$path || count($path) > MCC_DRAFT_MOST['round'] || !$int($g[1] ?? null, 3) || !$int($g[2] ?? null, 1)) {
            return $no;
        }
        foreach ($path as $i => $at) {
            if (!$int($at, $size - 1) || !str_contains('.dlsKtb', $map[$at]) || ($i > 0 && draft_way($path[$i - 1], $at) < 0)) {
                return $no;
            }
        }
        if (count($path) > 1 && $g[2] === 1 && (count($path) < 4 || draft_way($path[count($path) - 1], $path[0]) < 0)) {
            return $no;                    // round and round has to come round
        }
        $out['guards'][] = [$path, $g[1], $g[2]];
    }
    return $out;
}

/** What somebody does all night, as a list of [square, looking]: it starts again at the end. */
function draft_round(string $sort, array $w): array
{
    if ($sort === 'c') {
        [$at, $dir, $mode] = $w;
        return match ($mode) {
            0 => [[$at, $dir]],
            1 => [[$at, $dir], [$at, $dir], [$at, $dir], [$at, ($dir + 1) % 4], [$at, ($dir + 1) % 4], [$at, ($dir + 1) % 4]],
            2 => array_map(fn (int $i): array => [$at, ($dir + intdiv($i, 2)) % 4], range(0, 7)),
        };
    }
    [$path, $dir, $mode] = $w;
    $n = count($path);
    if ($n === 1) {
        return $mode === 0 ? [[$path[0], $dir]] : array_map(fn (int $i): array => [$path[0], ($dir + intdiv($i, 2)) % 4], range(0, 7));
    }
    $out = [];
    if ($mode === 1) {
        foreach ($path as $i => $at) {
            $out[] = [$at, draft_way($path[($i + $n - 1) % $n], $at)];
        }
        return $out;
    }
    $out[] = [$path[0], draft_way($path[0], $path[1])];
    for ($i = 1; $i < $n; $i++) {
        $out[] = [$path[$i], draft_way($path[$i - 1], $path[$i])];
    }
    $out[] = [$path[$n - 1], draft_way($path[$n - 1], $path[$n - 2])];
    for ($i = $n - 2; $i >= 0; $i--) {
        $out[] = [$path[$i], draft_way($path[$i + 1], $path[$i])];
    }
    return $out;
}

/**
 * The squares somebody at $at sees, looking $dir: one square wide at first, then three, and each file ends at whatever is
 * in its way. $open: doors that stand open, as [square => true].
 */
function draft_sees(string $map, int $at, int $dir, int $reach, array $open = []): array
{
    [$fx, $fy] = [[0, -1], [1, 0], [0, 1], [-1, 0]][$dir];
    $x = $at % MCC_DRAFT_W;
    $y = intdiv($at, MCC_DRAFT_W);
    $was = [-1 => false, 0 => true, 1 => false];
    $out = [];
    for ($d = 1; $d <= $reach; $d++) {
        $now = [-1 => false, 0 => false, 1 => false];
        foreach ($d === 1 ? [0] : [0, -1, 1] as $s) {
            $cx = $x + $d * $fx - $s * $fy;
            $cy = $y + $d * $fy + $s * $fx;
            if ((!$was[$s] && !$was[0]) || $cx < 0 || $cy < 0 || $cx >= MCC_DRAFT_W || $cy >= MCC_DRAFT_H) {
                continue;
            }
            $c = $cy * MCC_DRAFT_W + $cx;
            if (str_contains('.=EXKtb', $map[$c]) || isset($open[$c])) {
                $now[$s] = true;
                if ($map[$c] !== '=') {
                    $out[] = $c;
                }
            }
        }
        $was = $now;
    }
    return $out;
}

/** Everybody on the plan who looks: [sort, their round, reach], guards first. */
function draft_watch(array $plan): array
{
    return [...array_map(fn (array $g): array => ['g', draft_round('g', $g), MCC_DRAFT_REACH['g']], $plan['guards']), ...array_map(fn (array $c): array => ['c', draft_round('c', $c), MCC_DRAFT_REACH['c']], $plan['cams'])];
}

/** The start of a night: you stand in the way in, and everybody is where their round begins. */
function draft_begin(array $plan): array
{
    $w = draft_watch($plan);
    $s = ['t' => 0, 'at' => (int)strpos($plan['map'], 'E'), 'dir' => 0, 'loot' => false, 'key' => false, 'coin' => true, 'work' => [], 'dark' => 0, 'pulled' => false, 'nerve' => 1, 'st' => 'on', 'by' => -1,
        'found' => [], 'gone' => [], 'say' => [], 'watch' => $w, 'idx' => array_fill(0, count($w), 0), 'hark' => array_fill(0, count($w), 0), 'turn' => array_fill(0, count($w), 0), 'sees' => []];
    for ($d = 0; $d < 4; $d++) {
        $s['dir'] = draft_next($s['at'], $d) === -1 ? ($d + 2) % 4 : $s['dir'];
    }
    draft_look($plan, $s);
    draft_feel($plan, $s);
    return $s;
}

/** Where watcher $k is and which way they look. */
function draft_at(array $s, int $k): array
{
    $round = $s['watch'][$k][1];
    [$at, $dir] = $round[$s['idx'][$k] % count($round)];
    return [$at, $s['hark'][$k] > 0 ? $s['turn'][$k] : $dir];
}

/** Doors that stand open because somebody is in them. */
function draft_open(array $plan, array $s): array
{
    $open = [$s['at'] => true];
    foreach ($s['watch'] as $k => $w) {
        if ($w[0] === 'g') {
            $open[draft_at($s, $k)[0]] = true;
        }
    }
    return $open;
}

function draft_look(array $plan, array &$s): void
{
    $open = draft_open($plan, $s);
    $s['sees'] = [];
    foreach ($s['watch'] as $k => [$sort, , $reach]) {
        [$at, $dir] = draft_at($s, $k);
        $s['sees'][$k] = $sort === 'c' && $s['dark'] > 0 ? [] : draft_sees($plan['map'], $at, $dir, $reach, $open);
    }
}

/** Plates and loose boards show themselves when you stand beside them. */
function draft_feel(array $plan, array &$s): void
{
    $map = $plan['map'];
    $walk = fn (int $c): bool => $c >= 0 && !str_contains('#=VP', $map[$c]);
    for ($d = 0; $d < 4; $d++) {
        $a = draft_next($s['at'], $d);
        $b = draft_next($s['at'], ($d + 1) % 4);
        $c = $a < 0 ? -1 : draft_next($a, ($d + 1) % 4);
        foreach ([$a, $c >= 0 && ($walk($a) || $walk($b)) ? $c : -1] as $at) {
            if ($at >= 0 && ($map[$at] === 't' || $map[$at] === 'b')) {
                $s['found'][$at] = $map[$at];
            }
        }
    }
}

/** A noise: guards near enough stop and look that way. */
function draft_noise(array &$s, int $at): void
{
    foreach ($s['watch'] as $k => $w) {
        if ($w[0] !== 'g') {
            continue;
        }
        [$g, $dir] = draft_at($s, $k);
        $dx = $at % MCC_DRAFT_W - $g % MCC_DRAFT_W;
        $dy = intdiv($at, MCC_DRAFT_W) - intdiv($g, MCC_DRAFT_W);
        if (abs($dx) + abs($dy) <= MCC_DRAFT_EAR) {
            $s['hark'][$k] = MCC_DRAFT_HARK + 1;            // one is taken off again before the turn is out
            $s['turn'][$k] = $dx === 0 && $dy === 0 ? $dir : (abs($dx) >= abs($dy) ? ($dx > 0 ? 1 : 3) : ($dy > 0 ? 2 : 0));
        }
    }
}

/**
 * One move. False, and nothing has changed, when it is not one you can make there. $s['say'] is what happened, as
 * [word, square or watcher]: pick, open, crack, loot, key, dark, coin, board, plate, seen, caught, out, dawn, steel.
 */
function draft_move(array $plan, array &$s, string $move): bool
{
    if ($s['st'] !== 'on') {
        return false;
    }
    $map = $plan['map'];
    $say = [];
    $from = $s['at'];
    $to = $from;
    $dir = strpos('NESW', $move);
    $throw = strpos('nesw', $move);
    if ($throw !== false) {
        $land = $from;
        for ($i = 0; $i < MCC_DRAFT_COIN && ($c = draft_next($land, $throw)) >= 0 && str_contains('.EXKtb', $map[$c]); $i++) {
            $land = $c;
        }
        if (!$s['coin'] || $land === $from) {
            return false;
        }
        $s['coin'] = false;
        $s['dir'] = $throw;
        $say[] = ['coin', $land];
        draft_noise($s, $land);
    } elseif ($dir !== false) {
        $c = draft_next($from, $dir);
        $tile = $c < 0 ? '#' : $map[$c];
        if ($tile === '#' || $tile === '=' || ($tile === 'V' && $s['loot']) || ($tile === 'P' && $s['pulled'])) {
            return false;
        }
        if ($tile === 's' && !$s['key']) {
            return false;
        }
        $s['dir'] = $dir;
        if ($tile === 'V') {
            $s['work'][$c] = ($s['work'][$c] ?? 0) + 1;
            $s['loot'] = $s['work'][$c] >= MCC_DRAFT_CRACK;
            $say[] = [$s['loot'] ? 'loot' : 'crack', $c];
        } elseif ($tile === 'P') {
            $s['pulled'] = true;
            $s['dark'] = MCC_DRAFT_DARK + 1;
            $say[] = ['dark', $c];
        } elseif ($tile === 'l' && ($s['work'][$c] ?? 0) < MCC_DRAFT_PICK) {
            $s['work'][$c] = ($s['work'][$c] ?? 0) + 1;
            $say[] = [$s['work'][$c] >= MCC_DRAFT_PICK ? 'open' : 'pick', $c];
        } else {
            $to = $s['at'] = $c;
            if ($tile === 'K' && !$s['key']) {
                $s['key'] = true;
                $say[] = ['key', $c];
            } elseif ($tile === 'b') {
                $say[] = ['board', $c];
                draft_noise($s, $c);
            }
        }
    } elseif ($move !== '.') {
        return false;
    }
    // everybody goes on
    $caught = -1;
    foreach ($s['watch'] as $k => $w) {
        [$was] = draft_at($s, $k);
        if ($s['hark'][$k] > 0) {
            $s['hark'][$k]--;
        }
        $s['idx'][$k] += $s['hark'][$k] > 0 ? 0 : 1;
        [$now] = draft_at($s, $k);
        if ($w[0] === 'g' && ($now === $to || ($now === $from && $was === $to))) {
            $caught = $k;                  // walked into each other
        }
    }
    $s['dark'] = max(0, $s['dark'] - 1);
    $s['t']++;
    draft_look($plan, $s);
    draft_feel($plan, $s);
    $door = $map[$to] === 'E' || $map[$to] === 'X';
    if ($door && $s['loot']) {
        $s['st'] = 'out';
        $say[] = ['out', $to];
    } elseif ($caught >= 0 && !$door) {
        $s['st'] = 'caught';
        $s['by'] = $caught;
        $say[] = ['caught', $caught];
    } else {
        $rung = $to !== $from && $map[$to] === 't';
        $eye = -1;
        foreach ($door ? [] : $s['sees'] as $k => $sees) {
            if ($eye < 0 && in_array($to, $sees, true)) {
                $eye = $k;
            }
        }
        if ($rung) {
            $say[] = ['plate', $to];
        }
        if ($rung || $eye >= 0) {
            if ($s['nerve'] > 0) {
                $s['nerve'] = 0;
                $say[] = $eye >= 0 ? ['seen', $eye] : ['rung', $to];
            } else {
                $s['st'] = 'caught';
                $s['by'] = $eye;
                $say[] = ['caught', $eye];
            }
        }
        if ($s['st'] === 'on' && $s['t'] >= MCC_DRAFT_DAWN) {
            $s['st'] = 'caught';
            $say[] = ['dawn', $to];
        }
    }
    $s['say'] = $say;
    return true;
}

/** A whole string of moves. Null when one of them cannot be made. */
function draft_replay(array $plan, string $moves): ?array
{
    $s = draft_begin($plan);
    foreach ($moves === '' ? [] : str_split($moves) as $m) {
        if (!draft_move($plan, $s, $m)) {
            return null;
        }
    }
    return $s;
}

/** Whether these moves get you out with the goods. */
function draft_beats(array $plan, string $moves): bool
{
    return $moves !== '' && strlen($moves) <= MCC_DRAFT_DAWN && ($s = draft_replay($plan, $moves)) !== null && $s['st'] === 'out';
}

/** How much of everybody's round this night has shown: the turns that anybody watching could have written down. */
function draft_learned(array $s): int
{
    return $s['idx'] ? min($s['idx']) : 0;
}

/**
 * What the player may know now, and nothing else: where everybody is and what they see at this moment, the plates and boards found on this
 * night or an earlier one ($found, as square => letter), and the next step of each round as far as it has been watched before ($known turns).
 */
function draft_view(array $plan, array $s, int $known = 0, array $found = []): array
{
    $watch = [];
    foreach ($s['watch'] as $k => [$sort, $round]) {
        [$at, $dir] = draft_at($s, $k);
        $w = ['k' => $sort, 'at' => $at, 'dir' => $dir, 'sees' => $s['sees'][$k], 'hark' => $s['hark'][$k]];
        $i = $s['idx'][$k];
        $n = count($round);
        $upto = max($known, $i);
        if ($s['hark'][$k] > 1) {
            $w['next'] = [$at, $dir];
        } elseif ($i + 1 <= $upto || $upto >= $n) {
            $w['next'] = $round[($i + 1) % $n];
        }
        $w['trail'] = $sort === 'g' ? array_values(array_unique(array_column(array_slice($round, 0, $upto + 1), 0))) : [];
        $watch[] = $w;
    }
    $work = [];
    foreach ($s['work'] as $c => $n) {
        $work[] = [$c, $n];
    }
    $traps = [];
    foreach ($s['found'] + $found as $c => $tile) {
        $traps[] = [$c, $tile];
    }
    return ['t' => $s['t'], 'at' => $s['at'], 'dir' => $s['dir'], 'loot' => $s['loot'], 'key' => $s['key'], 'coin' => $s['coin'], 'nerve' => $s['nerve'], 'dark' => $s['dark'], 'pulled' => $s['pulled'], 'st' => $s['st'], 'by' => $s['by'],
        'work' => $work, 'traps' => $traps, 'watch' => $watch, 'say' => $s['say']];
}

/**
 * Whether somebody would probably have you if you made this move: who, or -1. It goes by what draft_view() has told the player and no more: the next
 * step of a round where that has been watched, and otherwise what they see now, and one step on in the direction they are walking.
 */
function draft_wary(array $plan, array $s, int $known, string $move): int
{
    $map = $plan['map'];
    $dir = strpos('NESW', $move);
    $to = $dir === false ? $s['at'] : draft_next($s['at'], $dir);
    if ($to < 0 || str_contains('#=VP', $map[$to]) || ($map[$to] === 'l' && ($s['work'][$to] ?? 0) < MCC_DRAFT_PICK)) {
        $to = $s['at'];
    }
    if ($map[$to] === 'E' || $map[$to] === 'X') {
        return -1;
    }
    foreach (draft_view($plan, $s, $known)['watch'] as $k => $w) {
        if ($w['k'] === 'c' && $s['dark'] > 1) {
            continue;
        }
        $looks = [$w['next'] ?? [$w['at'], $w['dir']]];
        if (!isset($w['next']) && $w['k'] === 'g' && ($on = draft_next($w['at'], $w['dir'])) >= 0 && str_contains('.dlsKtb', $map[$on])) {
            $looks[] = [$on, $w['dir']];
        }
        foreach ($looks as [$at, $way]) {
            if (($w['k'] === 'g' && ($at === $to || ($at === $s['at'] && $w['at'] === $to))) || in_array($to, draft_sees($map, $at, $way, MCC_DRAFT_REACH[$w['k']], [$at => true, $to => true]), true)) {
                return $k;
            }
        }
    }
    return -1;
}

/** The floor as anybody may see it before going in: plates and boards are left out. */
function draft_floor(array $plan): string
{
    return strtr($plan['map'], 'tb', '..');
}

/**
 * The jobs the city itself has drawn, from engine/drafts/city.php: a line "@ key | who drew it | grade | name | a note", fourteen rows of floor,
 * then "cam B3 e swing" (or still, round) and "guard C4 C9 H9 back" (or round; or one square and "e still", "e turn"),
 * and "run NNE.." the way whoever drew it got out unseen. [key => [...]].
 */
function draft_city(): array
{
    $out = [];
    foreach (explode("\n@ ", "\n" . trim((string)require dirname(__DIR__) . '/drafts/city.php')) as $one) {
        if ($one === '') {
            continue;
        }
        $lines = explode("\n", $one);
        [$key, $by, $grade, $name, $note] = array_map('trim', explode('|', $lines[0]));
        $at = fn (string $c): int => (ord($c[0]) - 65) + MCC_DRAFT_W * ((int)substr($c, 1) - 1);
        $plan = ['map' => implode('', array_slice($lines, 1, MCC_DRAFT_H)), 'cams' => [], 'guards' => []];
        $run = '';
        foreach (array_slice($lines, 1 + MCC_DRAFT_H) as $line) {
            $w = explode(' ', trim($line));
            if ($w[0] === 'run') {
                $run = $w[1];
            } elseif ($w[0] === 'cam') {
                $plan['cams'][] = [$at($w[1]), strpos('nesw', $w[2]), array_search($w[3], ['still', 'swing', 'round'], true)];
            } elseif ($w[0] === 'guard' && in_array($w[2], ['n', 'e', 's', 'w'], true)) {
                $plan['guards'][] = [[$at($w[1])], strpos('nesw', $w[2]), $w[3] === 'turn' ? 1 : 0];
            } elseif ($w[0] === 'guard') {
                $corners = array_map($at, array_slice($w, 1, -1));
                $path = [$corners[0]];
                if (end($w) === 'round') {
                    $corners[] = $corners[0];
                }
                foreach (array_slice($corners, 1) as $c) {
                    while (($p = $path[count($path) - 1]) !== $c) {
                        $step = $p % MCC_DRAFT_W !== $c % MCC_DRAFT_W ? ($p % MCC_DRAFT_W < $c % MCC_DRAFT_W ? 1 : -1) : ($p < $c ? MCC_DRAFT_W : -MCC_DRAFT_W);
                        $path[] = $p + $step;
                    }
                }
                if (end($w) === 'round') {
                    array_pop($path);
                }
                $plan['guards'][] = [$path, 0, end($w) === 'round' ? 1 : 0];
            }
        }
        $out[$key] = ['by' => $by, 'grade' => (int)$grade, 'name' => $name, 'note' => $note, 'plan' => $plan, 'run' => $run];
    }
    return $out;
}

/** How far every square is from any of $goals for somebody on foot: locks count as the turns they take. $shut: squares not to use. */
function draft_far(string $map, array $goals, bool $key, array $work = [], array $shut = []): array
{
    $far = [];
    $at = [];
    foreach ($goals as $g) {
        $at[0][] = $g;
        $far[$g] = 0;
    }
    for ($d = 0; $d < 400 && $at; $d++) {
        foreach ($at[$d] ?? [] as $c) {
            if ($far[$c] < $d) {
                continue;
            }
            for ($way = 0; $way < 4; $way++) {
                $n = draft_next($c, $way);
                if ($n < 0 || isset($shut[$n]) || str_contains('#=VP', $map[$n]) || ($map[$n] === 's' && !$key)) {
                    continue;
                }
                $to = $d + 1 + ($map[$n] === 'l' ? max(0, MCC_DRAFT_PICK - ($work[$n] ?? 0)) : 0);
                if ($to < ($far[$n] ?? 999)) {
                    $far[$n] = $to;
                    $at[$to][] = $n;
                }
            }
        }
        unset($at[$d]);
    }
    return $far;
}

/**
 * Somebody who plays the way people do: they know the way, they look a few steps ahead, and they suppose that a guard walks straight on until
 * they have seen the whole of a round. $slips: how often in a hundred they are not looking. $known: turns watched on earlier nights.
 * Returns the night as it ended, with the moves in 'moves'. This is how residents play: through the same referee, with nothing told to them.
 */
function draft_walker(array $plan, int $slips = 0, int $known = 0): array
{
    $s = draft_begin($plan);
    $map = $plan['map'];
    $moves = '';
    $ahead = 7;
    $doors = array_filter(range(0, strlen($map) - 1), fn (int $c): bool => $map[$c] === 'E' || $map[$c] === 'X');
    while ($s['st'] === 'on') {
        $shut = array_filter($s['found'], fn (string $t): bool => $t === 't');
        $goals = $s['loot'] ? $doors : [(int)strpos($map, 'V')];
        $far = draft_far($map, $goals, $s['key'], $s['work'], $shut);
        if (!isset($far[$s['at']]) && !$s['key'] && str_contains($map, 'K')) {
            $far = draft_far($map, $goals = [(int)strpos($map, 'K')], false, $s['work'], $shut);
        }
        if (!isset($far[$s['at']])) {
            $far = draft_far($map, $goals, $s['key'], $s['work']);
        }
        // what they think will be seen, turn by turn
        $eyes = [];
        $blind = random_int(1, 100) <= $slips;
        foreach ($blind ? [] : $s['watch'] as $k => [$sort, $round, $reach]) {
            [$at, $dir] = draft_at($s, $k);
            $n = count($round);
            $sure = max($known, $s['idx'][$k]) >= $n;
            $dark = $sort === 'c' ? $s['dark'] : 0;
            for ($t = 1; $t <= $ahead; $t++) {
                if ($sure) {
                    [$at, $dir] = $round[($s['idx'][$k] + max(0, $t - max(0, $s['hark'][$k] - 1))) % $n];
                } elseif ($sort === 'g' && $n > 1 && $t >= $s['hark'][$k]) {
                    $on = draft_next($at, $dir);
                    if ($on >= 0 && str_contains('.dlsKtb', $map[$on])) {
                        $at = $on;
                    } else {                                            // the end of the corridor: they will turn, and it is anybody's guess which way
                        foreach ([1, 3, 2] as $turn) {
                            $on = draft_next($at, ($dir + $turn) % 4);
                            if ($on >= 0 && str_contains('.dlsKtb', $map[$on])) {
                                $dir = ($dir + $turn) % 4;
                                $at = $on;
                                break;
                            }
                        }
                    }
                }
                if ($t < $dark) {
                    continue;
                }
                foreach (draft_sees($map, $at, $dir, $reach, [$at => true]) as $c) {
                    $eyes[$t][$c] = true;
                }
                if ($sort === 'g') {
                    $eyes[$t][$at] = $eyes[$t - 1][$at] = true;
                }
            }
        }
        // the best place to be a few turns from now, and the first step towards it
        $here = [$s['at'] => ['', 0]];
        $later = [];
        $best = ['.', 9999.0];
        for ($t = 1; $t <= $ahead; $t++) {
            $new = $later[$t] ?? [];
            $put = function (array &$in, int $c, string $first, int $seen): void {
                if (!isset($in[$c]) || $in[$c][1] > $seen) {
                    $in[$c] = [$first, $seen];
                }
            };
            foreach ($here as $c => [$first, $seen]) {
                $safe = $map[$c] === 'E' || $map[$c] === 'X';
                $put($new, $c, $first === '' ? '.' : $first, $seen + (isset($eyes[$t][$c]) && !$safe ? 1 : 0));
                for ($d = 0; $d < 4; $d++) {
                    $n = draft_next($c, $d);
                    if ($n < 0 || str_contains('#=P', $map[$n]) || isset($shut[$n]) || ($map[$n] === 's' && !$s['key']) || ($map[$n] === 'V' && $s['loot'])) {
                        continue;
                    }
                    $m = $first === '' ? 'NESW'[$d] : $first;
                    $takes = $map[$n] === 'V' ? MCC_DRAFT_CRACK - ($s['work'][$n] ?? 0) : ($map[$n] === 'l' ? max(0, MCC_DRAFT_PICK - ($s['work'][$n] ?? 0)) : 0);
                    $see = $seen;
                    for ($i = 0; $i < $takes && $t + $i <= $ahead; $i++) {
                        $see += isset($eyes[$t + $i][$c]) && !$safe ? 1 : 0;
                    }
                    if ($map[$n] === 'V') {
                        $is = $see * 50 + $takes * 0.1;
                        $best = $is < $best[1] ? [$m, $is] : $best;
                    } elseif ($takes === 0) {
                        $put($new, $n, $m, $see + (isset($eyes[$t][$n]) && !str_contains('EX', $map[$n]) ? 1 : 0));
                    } elseif ($t + $takes <= $ahead) {
                        $later[$t + $takes] ??= [];
                        $put($later[$t + $takes], $n, $m, $see + (isset($eyes[$t + $takes][$n]) ? 1 : 0));
                    } else {
                        $is = $see * 50 + ($far[$n] ?? 200) + 1;
                        $best = $is < $best[1] ? [$m, $is] : $best;
                    }
                }
            }
            $here = $new;
            foreach ($here as $c => [$first, $seen]) {
                $is = $seen * 50 + ($far[$c] ?? 200) + $t * 0.1 + ($t < $ahead && ($far[$c] ?? 1) > 0 ? 40 : 0);
                if ($is < $best[1]) {
                    $best = [$first, $is];
                }
            }
        }
        $m = draft_move($plan, $s, $best[0]) ? $best[0] : '.';
        if ($m === '.' && $best[0] !== '.') {
            draft_move($plan, $s, '.');
        }
        $moves .= $m;
    }
    $s['moves'] = $moves;
    return $s;
}
