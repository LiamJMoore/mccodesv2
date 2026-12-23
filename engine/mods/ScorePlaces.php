<?php
declare(strict_types=1);

/**
 * LMCodes: the big scores, the places. Each is one file in engine/scores/, written as a drawing and a list:
 *
 *     name, level, seat (one line about it), text, night (beats until morning), trophy (Name | about it), at (the room it is in)
 *     map: rows of 24 letters, 14 of them, up to "end". Each letter is a room, a full stop is outside.
 *     room K b Kitchens        its letter, who can see it from the street, its name. p: the public, by day. s: staff, at dusk.
 *                              b: the back of the house, at dawn. v: the vault, which everyone has heard of
 *     doors: KC- OCl VCs       between two rooms: - open, l locked, s steel
 *     way front L s The door   a way in, the room, the side of it (n e s w, or . for a hatch), what it is.
 *                              front is easy in uniform, back is a lock, roof wants a rope, low wants cutters
 *     guard Name | DDLCLD | about them        the round, one room for each beat, again and again
 *     cams: C L                rooms with a camera;  desk: D  the room where they can be switched off
 *     vault: V 4 The door      the room, how much work it is, what it is called
 *     loot V cash 3 46 Name    where, what sort (cash, or a piece: stone, picture, paper, metal, curio), bags, percent of the haul
 *     # id | Title | room=C    something that can happen: when somebody is in that room, or beat=6 or later. Then the scene, and
 *     > Label | nerve 72 | a-4 | a14        what to do: a skill and the odds (or - 100) | if it works | if not
 *     + what happens if it works            - and if not
 *
 * What a choice does: a the alarm; t beats lost; x somebody is hurt; d drops a bag; g finds money, in percent of the haul;
 * f costs that; c cameras off; o:AB opens a door; z the nearest guard is out of it for the night; v work done on the vault;
 * h heat; l:key something that comes back days later (engine/scores/later.php).
 */
const MCC_SCORE_JOBS = ['meridew', 'corvane', 'ashmoor', 'aurelia', 'mint', 'halcyon', 'greywater', 'hardcastle', 'evangeline'];
const MCC_SCORE_W = 24;                              // the drawing: columns and rows...
const MCC_SCORE_H = 14;
const MCC_SCORE_PX = 20;                             // ...and how big a square is drawn
const MCC_SCORE_SKILLS = ['locks' => ['labour', 'Locks'], 'nerve' => ['IQ', 'Nerve'], 'hands' => ['strength', 'Hands'], 'feet' => ['agility', 'Feet']];       // skill => the player's stat it comes from

/** What can go wrong, from a place's file or anywhere.php: [id => ['title', 'room' or 'beat', 'text', 'ways' => [...]]]. */
function score_events(array $lines): array
{
    $out = [];
    $id = '';
    foreach ($lines as $line) {
        if ($line === '') {
            continue;
        }
        $rest = trim(substr($line, 1));
        if ($line[0] === '#') {
            [$id, $title, $when] = array_map('trim', explode('|', $rest));
            [$k, $v] = explode('=', $when);
            $out[$id] = ['title' => $title, 'room' => $k === 'room' ? $v : '', 'beat' => $k === 'beat' ? (int)$v : 0, 'text' => '', 'ways' => []];
        } elseif ($line[0] === '>') {
            [$label, $ask, $win, $lose] = array_map('trim', explode('|', $rest));
            [$skill, $odds] = explode(' ', $ask);
            $out[$id]['ways'][chr(97 + count($out[$id]['ways']))] = ['label' => $label, 'skill' => $skill === '-' ? '' : $skill, 'odds' => (int)$odds, 'do' => [score_effects($win), score_effects($lose)], 'say' => ['', '']];
        } elseif ($line[0] === '+' || $line[0] === '-') {
            $k = array_key_last($out[$id]['ways']);
            $out[$id]['ways'][$k]['say'][$line[0] === '+' ? 0 : 1] = $rest;
            if ($out[$id]['ways'][$k]['odds'] >= 100) {
                $out[$id]['ways'][$k]['say'][1] = $rest;
            }
        } else {
            $out[$id]['text'] = trim($out[$id]['text'] . ' ' . $line);
        }
    }
    return $out;
}

/** 'a-4 t1 l:boy' => ['a' => -4, 't' => 1, 'l' => 'boy'] */
function score_effects(string $short): array
{
    $out = [];
    foreach (array_filter(explode(' ', $short), 'strlen') as $t) {
        if (preg_match('/^([lo]):(\w+)$/', $t, $m)) {
            $out[$m[1]] = $m[2];
        } elseif (preg_match('/^([atxdgfczvh])(-?\d*)$/', $t, $m)) {
            $out[$m[1]] = $m[2] === '' ? 1 : (int)$m[2];
        } else {
            throw new InvalidArgumentException("Not something that can happen on a score: {$t}");
        }
    }
    return $out;
}

/** One place, read from its file once for each page that wants it. */
function score_place(string $job): array
{
    if ($job === 'rail') {                                  // hot goods off the Night Mail (engine/mods/Rail.php) go to the same fence
        return ['key' => 'rail', 'name' => 'The Night Mail', 'level' => 5];
    }
    return once('score_place_' . $job, function () use ($job): array {
        [$head, $tail] = explode("\n#", (string)require dirname(__DIR__) . "/scores/{$job}.php", 2);
        $p = ['key' => $job, 'map' => [], 'rooms' => [], 'doors' => [], 'ways' => [], 'guards' => [], 'loot' => []];
        $map = false;
        foreach (explode("\n", $head) as $line) {
            if ($map) {
                $map = $line !== 'end';
                if ($map) {
                    $p['map'][] = $line;
                }
                continue;
            }
            if ($line === 'map:') {
                $map = true;
                continue;
            }
            if (preg_match('/^(name|seat|text|level|night|at|desk): (.+)$/', $line, $m)) {
                $p[$m[1]] = in_array($m[1], ['level', 'night'], true) ? (int)$m[2] : $m[2];
            } elseif (preg_match('/^trophy: (.+?) \| (.+)$/', $line, $m)) {
                $p['trophy'] = [$m[1], $m[2]];
            } elseif (preg_match('/^room (\w) (\w) (.+)$/', $line, $m)) {
                $p['rooms'][$m[1]] = ['name' => $m[3], 'seen' => $m[2]];
            } elseif (preg_match('/^doors: (.+)$/', $line, $m)) {
                foreach (explode(' ', $m[1]) as $d) {
                    $p['doors'][score_pair($d[0], $d[1])] = $d[2];
                }
            } elseif (preg_match('/^way (\w+) (\w) (.) (.+)$/', $line, $m)) {
                $p['ways'][$m[1]] = ['room' => $m[2], 'side' => $m[3], 'name' => $m[4]];
            } elseif (preg_match('/^guard (.+?) \| (\w+) \| (.+)$/', $line, $m)) {
                $p['guards'][] = ['name' => $m[1], 'round' => str_split($m[2]), 'is' => $m[3]];
            } elseif (preg_match('/^cams: (.+)$/', $line, $m)) {
                $p['cams'] = explode(' ', $m[1]);
            } elseif (preg_match('/^vault: (\w) (\d+) (.+)$/', $line, $m)) {
                $p['vault'] = ['room' => $m[1], 'work' => (int)$m[2], 'name' => $m[3]];
            } elseif (preg_match('/^loot (\w) (\w+) (\d+) (\d+) (.+)$/', $line, $m)) {
                $p['loot'][] = ['room' => $m[1], 'sort' => $m[2], 'bags' => (int)$m[3], 'worth' => (int)$m[4], 'name' => $m[5]];
            } elseif ($line !== '') {
                throw new InvalidArgumentException("engine/scores/{$job}.php does not make sense here: {$line}");
            }
        }
        $p['events'] = score_events(explode("\n", '#' . $tail));
        $p['next'] = [];
        foreach ($p['doors'] as $pair => $_) {
            $p['next'][$pair[0]][] = $pair[1];
            $p['next'][$pair[1]][] = $pair[0];
        }
        return $p;
    });
}

function score_anywhere(): array
{
    return once('score_anywhere', fn (): array => score_events(explode("\n", (string)require dirname(__DIR__) . '/scores/anywhere.php')));
}

function score_people(): array
{
    return once('score_people', fn (): array => require dirname(__DIR__) . '/scores/people.php');
}

/** The key of the door between two rooms, whichever way round. */
function score_pair(string $a, string $b): string
{
    return $a < $b ? $a . $b : $b . $a;
}

/** The rooms on the way from one to another, the first step first. [] when they are the same or there is no way. $shut: doors that cannot be used. */
function score_path(array $place, string $from, string $to, array $shut = []): array
{
    $came = [$from => ''];
    $todo = [$from];
    while ($todo && !isset($came[$to])) {
        $at = array_shift($todo);
        foreach ($place['next'][$at] ?? [] as $n) {
            if (!isset($came[$n]) && !in_array(score_pair($at, $n), $shut, true)) {
                $came[$n] = $at;
                $todo[] = $n;
            }
        }
    }
    if ($from === $to || !isset($came[$to])) {
        return [];
    }
    $out = [$to];
    while ($came[$out[0]] !== $from) {
        array_unshift($out, $came[$out[0]]);
    }
    return $out;
}

/** What is wrong with a place as it is written, for the tests: [] when it is sound. */
function score_check(string $job): array
{
    $p = score_place($job);
    $bad = [];
    if (count($p['map']) !== MCC_SCORE_H || array_filter($p['map'], fn ($r) => strlen($r) !== MCC_SCORE_W)) {
        return ["{$job}: the map is not " . MCC_SCORE_W . ' by ' . MCC_SCORE_H];
    }
    $drawn = array_unique(str_split(str_replace('.', '', implode('', $p['map']))));
    if (array_diff($drawn, array_keys($p['rooms'])) || array_diff(array_keys($p['rooms']), $drawn)) {
        $bad[] = 'rooms and map differ';
    }
    foreach ($p['doors'] as $pair => $kind) {
        if (score_wall($p, $pair[0], $pair[1]) === null || !str_contains('-ls', $kind)) {
            $bad[] = "no wall for door {$pair}";
        }
    }
    foreach ($p['guards'] as $g) {
        foreach ($g['round'] as $i => $r) {
            $n = $g['round'][($i + 1) % count($g['round'])];
            if ($n !== $r && !isset($p['doors'][score_pair($r, $n)])) {
                $bad[] = "{$g['name']} walks through a wall from {$r} to {$n}";
            }
        }
    }
    foreach ($p['ways'] as $k => $w) {
        if ($w['side'] !== '.' && score_wall($p, $w['room'], '.', $w['side']) === null) {
            $bad[] = "way {$k} is not on an outside wall";
        }
        foreach (array_keys($p['rooms']) as $r) {
            if ($r !== $w['room'] && !score_path($p, $w['room'], $r)) {
                $bad[] = "cannot reach {$r} from {$k}";
            }
        }
    }
    if (array_keys($p['ways']) !== ['front', 'back', 'roof', 'low'] || array_sum(array_column($p['loot'], 'worth')) !== 100 || !isset($p['rooms'][$p['desk']], $p['rooms'][$p['at']], $p['rooms'][$p['vault']['room']]) || array_diff($p['cams'], $drawn)) {
        $bad[] = 'ways, loot, desk, trophy, vault or cameras';
    }
    $later = require dirname(__DIR__) . '/scores/later.php';
    foreach ($p['events'] + score_anywhere() as $id => $e) {
        if (count($e['ways']) !== 3 && $id !== 'painting') {
            $bad[] = "{$id}: ways";
        }
        if (($e['room'] !== '' && !isset($p['rooms'][$e['room']]) && isset($p['events'][$id])) || $e['text'] === '') {
            $bad[] = "{$id}: where";
        }
        foreach ($e['ways'] as $w) {
            if ($w['say'][0] === '' || $w['say'][1] === '' || ($w['skill'] !== '' && !isset(MCC_SCORE_SKILLS[$w['skill']]))) {
                $bad[] = "{$id}: words for {$w['label']}";
            }
            foreach ($w['do'] as $do) {
                if ((isset($do['l']) && !isset($later[$do['l']])) || (isset($do['o']) && isset($p['events'][$id]) && !isset($p['doors'][score_pair($do['o'][0], $do['o'][1])]))) {
                    $bad[] = "{$id}: {$w['label']} leads nowhere";
                }
            }
        }
    }
    return array_map(fn (string $b): string => "{$job}: {$b}", $bad);
}

/** Where two rooms meet, as [x, y, 'h' or 'v'] in squares: the middle of the longest piece of wall they share. $side: only the outside wall on that side. */
function score_wall(array $place, string $a, string $b, string $side = ''): ?array
{
    $at = fn (int $x, int $y): string => $place['map'][$y][$x] ?? '.';
    $runs = [];
    for ($y = 0; $y < MCC_SCORE_H; $y++) {
        for ($x = 0; $x < MCC_SCORE_W; $x++) {
            if ($at($x, $y) !== $a) {
                continue;
            }
            foreach (['n' => [0, -1], 'e' => [1, 0], 's' => [0, 1], 'w' => [-1, 0]] as $s => [$dx, $dy]) {
                $over = $x + $dx < 0 || $y + $dy < 0 ? '.' : $at($x + $dx, $y + $dy);
                if ($over === $b && ($side === '' || $side === $s)) {
                    $runs[$s . ($dx === 0 ? $y : $x)][] = $dx === 0 ? $x : $y;
                }
            }
        }
    }
    if (!$runs) {
        return null;
    }
    uasort($runs, fn (array $p, array $q): int => count($q) <=> count($p));
    $k = (string)array_key_first($runs);
    $mid = (min($runs[$k]) + max($runs[$k]) + 1) / 2;
    $line = (int)substr($k, 1) + (in_array($k[0], ['s', 'e'], true) ? 1 : 0);
    return in_array($k[0], ['n', 's'], true) ? [$mid, $line, 'h'] : [$line, $mid, 'v'];
}
