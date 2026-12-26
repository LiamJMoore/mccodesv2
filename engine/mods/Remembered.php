<?php
declare(strict_types=1);

/**
 * LMCodes: what the city remembers of the player. The two stories (Story.php, StoryPlay.php, Saga.php) keep what was done in them;
 * this is where every other page asks. The words are in engine/story/echoes.php.
 *
 *     echo echoes('court', $userid);           a face and a sentence, or nothing at all
 *     echoes_marks($userid)['bout'] ?? ''      'won', 'thrown' or 'own', or '' for somebody who has not come to it
 *
 * It follows the latest telling: somebody who plays the long story again and does otherwise is remembered for that. It is only
 * words. Nothing here changes a price, a chance or a rule, and nothing is said about a chapter that has not been played.
 */
const MCC_ECHOES_REST = ['bank' => 2, 'ring' => 2];      // one day in so many: a page that is opened all day must not tell the same story all day

/**
 * Everything both stories remember of a player, as [mark => value], with 'ch' for the chapters of the first that are done. One query, kept.
 * @return array<string,string|int>
 */
function echoes_marks(int $userid): array
{
    global $db;
    if (isset($GLOBALS['mcc_echoes'][$userid])) {
        return $GLOBALS['mcc_echoes'][$userid];
    }
    $long = $first = $own = $rows = [];
    foreach ($db->all("SELECT 1 AS `k`, `mark`, `value`, 0 AS `n` FROM `v4_saga_marks` WHERE `userid` = ?
        UNION ALL SELECT 2, '', `marks`, `chapter` FROM `v4_story_moments` WHERE `userid` = ?
        UNION ALL SELECT 3, '', `choices`, IF(`finished` > 0, `chapter`, `chapter` - 1) FROM `v4_story` WHERE `userid` = ?", [$userid, $userid, $userid]) as $r) {
        if ((int)$r['k'] === 1) {
            $long[$r['mark']] = $r['value'];
        } elseif ((int)$r['k'] === 2) {
            $rows[(int)$r['n']] = json_decode((string)$r['value'], true) ?: [];
        } else {
            $own = (json_decode((string)$r['value'], true) ?: []) + ['ch' => max(0, (int)$r['n'])];
        }
    }
    krsort($rows);                                             // where two chapters settle the same thing, the later one did
    foreach ($rows as $marks) {
        $first += $marks;
    }
    return $GLOBALS['mcc_echoes'][$userid] = $own + $first + $long;
}

/** Two columns for a query of the page's own, for a page with no room for another: what the boxing hall goes by. Takes the player's id twice. */
const MCC_ECHOES_RING = "(SELECT GROUP_CONCAT(`mark`, '=', `value` SEPARATOR ';') FROM `v4_saga_marks` WHERE `userid` = ? AND `mark` IN ('bout', 'wren', 'grieve')) AS `long_story`,
    (SELECT GROUP_CONCAT(`marks` SEPARATOR '|') FROM `v4_story_moments` WHERE `userid` = ? AND `chapter` IN (2, 4)) AS `first_story`";

/** Those two columns as marks. */
function echoes_ring(array $row): array
{
    $out = [];
    foreach (array_filter(explode('|', (string)$row['first_story'])) as $m) {
        $out += json_decode($m, true) ?: [];
    }
    foreach (saga_condition((string)$row['long_story']) as [$mark, , $value]) {
        $out[$mark] = $value;
    }
    return $out;
}

/** After something has been said in a story. */
function echoes_forget(int $userid): void
{
    unset($GLOBALS['mcc_echoes'][$userid]);
}

/** @return array<string,list<array{0:array,1:string,2:string}>> what can be said, by place: [conditions, who, words] */
function echoes_book(): array
{
    return once('echoes_book', function (): array {
        $out = [];
        foreach (array_slice(preg_split('/^@ /m', str_replace("\r", '', (string)require dirname(__DIR__) . '/story/echoes.php')), 1) as $part) {
            $lines = explode("\n", trim($part));
            $place = trim(array_shift($lines));
            foreach (array_filter($lines) as $l) {
                if (!preg_match('/^\[([^\]]+)\] (\w+|-) \| (.+)$/', $l, $m)) {
                    throw new LogicException("Not a line of echoes.php: {$l}");
                }
                $out[$place][] = [saga_condition($m[1]), $m[2], $m[3]];
            }
        }
        return $out;
    });
}

/** Whether somebody has anything to say in a place on a day. It is asked before anything is read, so that most pages cost nothing. */
function echoes_due(string $place, int $userid, int $day): bool
{
    return (crc32("echo|{$place}|{$userid}") + $day) % (MCC_ECHOES_REST[$place] ?? 1) === 0;
}

/** What is said to a player in a place today: [who, words], or null. The same all day, and something else another day if there is anything else. */
function echoes_line(string $place, int $userid, ?int $day = null, ?array $marks = null): ?array
{
    $day ??= intdiv(time(), 86400);
    if (!isset(echoes_book()[$place]) || !echoes_due($place, $userid, $day)) {
        return null;
    }
    $marks ??= echoes_marks($userid);
    $can = array_values(array_filter(echoes_book()[$place], fn (array $l): bool => saga_holds($l[0], $marks)));
    if (!$can) {
        return null;
    }
    [, $who, $words] = $can[(crc32("line|{$place}|{$userid}") + intdiv($day, MCC_ECHOES_REST[$place] ?? 1)) % count($can)];
    return [$who, $words];
}

/** The portrait of somebody from either story, or of somebody who can be met. */
function echoes_face(string $who, int $size): string
{
    require_once dirname(__DIR__) . '/saga/pictures.php';
    $face = saga_people()[$who]['face'] ?? '';
    return $face !== '' ? saga_face($face, $size) : ($who === '-' ? '' : souls_face($who, $size));
}

/** The same on a page: a small portrait and a sentence, on the page's own ground. $marks where the page has read them already. */
function echoes(string $place, int $userid, ?array $marks = null): string
{
    $l = echoes_line($place, $userid, null, $marks);
    if ($l === null) {
        return '';
    }
    $face = echoes_face($l[0], 56);
    return "<div class='echo' style='display:flex;gap:14px;align-items:center;max-width:680px;margin:0 0 20px'>" . ($face !== '' ? "<span style='flex:none;width:56px;height:56px;border-radius:50%;overflow:hidden'>{$face}</span>" : '')
        . "<p style='margin:0;color:var(--mute);line-height:1.5'>" . saga_words($l[1]) . '</p></div>';
}

/** On the streets of Harrow Cross, in one district a day, so that it is come across and not looked up. */
function echoes_street(int $userid, int $city, string $district): string
{
    $all = array_keys(MCC_STREETS_DISTRICTS);
    return $city === 1 && $all[(crc32("where|{$userid}") + intdiv(time(), 86400)) % count($all)] === $district ? echoes('street', $userid) : '';
}

/** Whether a player knows one of the people of Souls.php from a story, though they have never sat down together. */
function echoes_known(int $userid, string $who): bool
{
    $s = souls_books()['people'][$who]['scenes']['known'] ?? null;               // as it is written: how they are today is of no matter here
    return $s !== null && saga_holds(saga_condition($s['tags']['did']), echoes_marks($userid));
}

/** Everything wrong with the lines, in words: faces nobody has, and marks that no story sets. $sets is [mark => [value...]]. */
function echoes_faults(array $sets): array
{
    $bad = [];
    foreach (echoes_book() as $place => $lines) {
        foreach ($lines as [$if, $who, $words]) {
            $sure = 0;
            if ($who !== '-' && !isset(saga_people()[$who]) && !isset(souls_people()[$who])) {
                $bad[] = "{$place}: nobody is called {$who}";
            }
            foreach ($if as [$k, $test, $v]) {
                $sure += $test === '=' ? 1 : 0;
                foreach (explode(',', $v) as $one) {
                    if (!in_array($one, $sets[$k] ?? [], true)) {
                        $bad[] = "{$place}: nothing ever sets {$k}={$one}";
                    }
                }
            }
            if ($sure === 0) {
                $bad[] = "{$place}: anybody would be told this: " . substr($words, 0, 60);
            }
        }
    }
    return $bad;
}
