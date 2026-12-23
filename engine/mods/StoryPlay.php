<?php
declare(strict_types=1);

/**
 * LMCodes: the moments of the first story, where a chapter is played and not only read. The words are in engine/story/moments.php,
 * written as the long story is (engine/mods/Saga.php): scenes, lines to press, and tests with the odds shown.
 *
 * WHAT A MOMENT MAY NOT DO. It never stands between a player and the next chapter: a chapter is finished by its work, as it always
 * was, whether its moment has been played or not. It pays nothing and costs nothing, and every way through it ends somewhere good
 * enough. What it does is stay: story_did() for a player's own pages, and the lines in engine/story/echoes.php.
 *
 * Each is played once. One that was passed by can be gone back to at any time (story.php?c=3), so that somebody who was past
 * the third chapter before there were moments has lost nothing by it.
 */
const MCC_STORY_TEST_LEVEL = [1 => 1, 2 => 1, 3 => 2, 4 => 3, 5 => 5, 6 => 5, 7 => 5, 8 => 6, 9 => 7, 10 => 8];      // what each chapter's tests are measured against

/** The moments: [chapter => ['when' => early or late, 'title', 'scenes' => as saga_scenes(), without the pictures]]. */
function story_moments(): array
{
    return once('story_moments', function (): array {
        $out = [];
        foreach (array_slice(preg_split('/^@ /m', str_replace("\r", '', (string)require dirname(__DIR__) . '/story/moments.php')), 1) as $part) {
            $scenes = preg_split('/^# /m', $part);
            [$n, $when, $title] = array_map('trim', explode('|', array_shift($scenes)));
            $out[(int)$n] = ['when' => $when, 'title' => $title, 'scenes' => []];
            foreach ($scenes as $s) {
                [$name, $body] = explode("\n", $s, 2);
                $scene = ['text' => [], 'options' => []];
                foreach (preg_split('/\n+/', trim($body)) as $line) {
                    $o = saga_option($line);
                    if ($o !== null) {
                        $scene['options'][] = $o;
                    } else {
                        $scene['text'][] = saga_line($line);
                    }
                }
                $out[(int)$n]['scenes'][trim($name)] = $scene;
            }
        }
        return $out;
    });
}

/** The moments a player has begun, by chapter, each with 'node', 'trail', 'marks' and 'over'. One query, kept. */
function story_played(int $userid): array
{
    global $db;
    if (!isset($GLOBALS['mcc_story_played'][$userid])) {
        $all = [];
        foreach ($db->all('SELECT * FROM `v4_story_moments` WHERE `userid` = ? ORDER BY `chapter`', [$userid]) as $r) {
            $all[(int)$r['chapter']] = story_played_row($r);
        }
        $GLOBALS['mcc_story_played'][$userid] = $all;
    }
    return $GLOBALS['mcc_story_played'][$userid];
}

/** A row as the page wants it. Somebody left waiting in a scene that has since been taken out of the words is asked from the start. */
function story_played_row(?array $r): array
{
    $node = (string)($r['node'] ?? 'start');
    return ['node' => $r === null || isset(story_moments()[(int)$r['chapter']]['scenes'][$node]) ? $node : 'start', 'trail' => json_decode((string)($r['trail'] ?? ''), true) ?: [], 'marks' => json_decode((string)($r['marks'] ?? ''), true) ?: [], 'over' => (int)($r['over'] ?? 0) === 1];
}

/** Everything the first story remembers of a player before chapter $n: the three choices that end chapters, and what was done in the moments. */
function story_marks(array $choices, array $played, int $n = 99): array
{
    foreach (MCC_STORY as $i => $c) {
        if ($i >= $n && isset($c['pick'])) {
            unset($choices[$c['pick']]);
        }
    }
    foreach ($played as $i => $p) {
        $choices = $i <= $n ? $p['marks'] + $choices : $choices;
    }
    return $choices;
}

/** Whether the moment of a chapter is there to be played by somebody at $at (null when they have finished): early ones at once, late ones when its work is done. */
function story_moment_open(int $n, ?array $at): bool
{
    $m = story_moments()[$n] ?? null;
    return $m !== null && ($at === null || $n < $at['n'] || ($n === $at['n'] && ($m['when'] === 'early' || $at['done'])));
}

/** The chance of passing a test in a chapter, and what went into it. The sum is the long story's. */
function story_odds(array $test, array $ir, int $n): array
{
    return saga_odds($test, $ir, ['marks' => []], MCC_STORY_TEST_LEVEL[$n]);
}

/** Press a line of a moment. A sentence saying why not, or ['won' => null, true or false, 'chance', 'over', 'at' => story_now() if it had to be asked]. Of several requests at once, one counts. */
function story_say(array $ir, int $n, string $node, int $pick): array|string
{
    global $db;
    $id = (int)$ir['userid'];
    $said = 'You have said that already.';
    $db->attempt(function () use ($db, $ir, $id, $n, $node, $pick, &$said): bool {
        $said = 'You have said that already.';
        $at = null;
        $row = $db->row('SELECT `chapter`, `choices`, `finished` FROM `v4_story` WHERE `userid` = ? FOR UPDATE', [$id]);     // the same lock as story_finish()
        $open = fn (bool $done): bool => story_moment_open($n, (int)$row['finished'] > 0 ? null : ['n' => (int)$row['chapter'], 'done' => $done]);
        if ($row === null || (!$open(false) && (!$open(true) || !(($at = story_now($ir))['done'] ?? false)))) {       // its work is only looked up where the answer hangs on it
            $said = 'The story has not come to that yet.';
            return false;
        }
        unset($GLOBALS['mcc_story_played'][$id]);
        $played = story_played($id);
        $me = $played[$n] ?? story_played_row(null);
        if ($me['over'] || $me['node'] !== $node) {
            return false;
        }
        $scenes = story_moments()[$n]['scenes'];
        $o = $scenes[$node]['options'][$pick] ?? null;
        if ($o === null || !saga_holds($o['if'], story_marks(json_decode((string)$row['choices'], true) ?: [], $played, $n))) {
            $said = 'That is not one of the things you could say.';
            return false;
        }
        saga_forget($id);
        $chance = $o['test'] !== null ? story_odds($o['test'], $ir, $n)['chance'] : 0;
        $won = $o['test'] === null ? null : random_int(1, 100) <= $chance;
        $way = $o['ways'][$won === false ? 1 : 0];
        foreach ($way['does'] as [$key, , $value]) {
            $me['marks'][$key] = $value;
        }
        $me['trail'][] = [$node, $pick, $won];
        $over = !$scenes[$way['to']]['options'];
        $db->run('REPLACE INTO `v4_story_moments` (`userid`, `chapter`, `node`, `trail`, `marks`, `at`, `over`) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$id, $n, $way['to'], json_encode($me['trail']), json_encode($me['marks']), time(), $over ? 1 : 0]);
        $said = ['won' => $won, 'chance' => $chance, 'over' => $over, 'at' => $at];
        return true;
    });
    unset($GLOBALS['mcc_story_played'][$id]);
    echoes_forget($id);
    return $said;
}

/** What is said afterwards about a moment that was played: a sentence for each line that has one. */
function story_notes(int $n, array $me): array
{
    $out = [];
    foreach ($me['trail'] as [$node, $pick, $won]) {
        $out[] = story_moments()[$n]['scenes'][$node]['options'][$pick]['ways'][$won === false ? 1 : 0]['note'] ?? '';
    }
    return array_values(array_filter($out));
}

/**
 * A moment on the page: what has been said so far, the scene that is waiting, and what can be said to it. $token is null where it is
 * only being read again. $fresh is the result of the line just pressed, shown where it happened.
 */
function story_moment_html(int $n, array $me, array $marks, array $ir, ?string $token, string $fresh = ''): string
{
    $scenes = story_moments()[$n]['scenes'];
    $o = '';
    $last = count($me['trail']) - 1;
    foreach ($me['trail'] as $i => [$node, $pick, $won]) {
        $line = $scenes[$node]['options'][$pick] ?? null;
        if ($line === null) {
            continue;                                          // the words have been rewritten since
        }
        $o .= saga_html($scenes[$node]['text'], $marks) . "<p class='st-said'><span>" . saga_words($line['say']) . '</span>' . ($won === null || ($i === $last && $fresh !== '') ? '' : '<small>' . ($won ? 'It came off' : 'It did not come off') . '</small>') . '</p>'
            . ($i === $last ? $fresh : '');
    }
    $now = $scenes[$me['node']];
    $o .= saga_html($now['text'], $marks);
    if ($token === null || $me['over']) {
        return "<section class='st-moment'>{$o}</section>";
    }
    $ways = '';
    foreach ($now['options'] as $i => $w) {
        if (!saga_holds($w['if'], $marks)) {
            continue;
        }
        $small = $odds = '';
        if ($w['test'] !== null) {
            $sum = story_odds($w['test'], $ir, $n);
            $parts = array_map(fn (array $p): string => $p[0] . ' ' . ($p[1] > 0 ? '+' : '&minus;') . abs($p[1]), array_filter($sum['parts'], fn (array $p): bool => $p[1] !== 0));
            $small = '<small>' . MCC_SAGA_TESTS[$w['test'][0]][0] . ($parts ? ': ' . implode(', ', $parts) : '') . '</small>';
            $odds = "<span class='st-odds'><b>{$sum['chance']}</b><small>in 100</small></span>";
        }
        $ways .= play_form("story.php?c={$n}", 'story', '<button><span>' . saga_words($w['say']) . "{$small}</span>{$odds}</button>", ['do' => 'say', 'chapter' => $n, 'node' => $me['node'], 'way' => $i], 'st-way', $token);
    }
    return "<section class='st-moment'>{$o}</section><div class='st-ways' role='group' aria-label='What do you do?'>{$ways}</div>";
}

/** Everything wrong with the moments, in words: scenes that lead nowhere or are never come to, tests without two ways out, and anything that costs or pays. */
function story_faults(): array
{
    $bad = [];
    foreach (array_diff_key(MCC_STORY, story_moments()) as $n => $_) {
        $bad[] = "chapter {$n} has no moment";
    }
    foreach (story_moments() as $n => $m) {
        $seen = ['start' => 1];
        for ($todo = ['start']; $todo;) {
            $at = array_pop($todo);
            $s = $m['scenes'][$at] ?? null;
            if ($s === null || !$s['text']) {
                $bad[] = "chapter {$n}: there is no scene {$at}";
                continue;
            }
            $free = $s['options'] ? 0 : 1;
            foreach ($s['options'] as $o) {
                $free += $o['if'] ? 0 : 1;
                if ($o['test'] !== null && (!isset(MCC_SAGA_TESTS[$o['test'][0]]) || count($o['ways']) !== 2)) {
                    $bad[] = "chapter {$n}, {$at}: a test needs a name that exists and two ways out: {$o['say']}";
                }
                if ($o['need'] . $o['give'] . $o['lend'] !== '') {
                    $bad[] = "chapter {$n}, {$at}: a moment asks for nothing: {$o['say']}";
                }
                foreach ($o['ways'] as $w) {
                    foreach ($w['does'] as [$k, $sign]) {
                        if ($sign !== '=' || in_array($k, ['heat', 'cool', 'jail', 'hosp', 'cash', 'thing', 'finch', 'crane', 'end'], true)) {
                            $bad[] = "chapter {$n}, {$at}: a moment only leaves words behind: {$k}";
                        }
                    }
                    if (!isset($seen[$w['to']])) {
                        $seen[$w['to']] = 1;
                        $todo[] = $w['to'];
                    }
                }
            }
            if ($free === 0) {
                $bad[] = "chapter {$n}, {$at}: somebody could come here and have nothing to say";
            }
        }
        foreach (array_diff(array_keys($m['scenes']), array_keys($seen)) as $lost) {
            $bad[] = "chapter {$n}: nothing leads to {$lost}";
        }
    }
    return $bad;
}
