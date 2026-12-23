<?php
declare(strict_types=1);

/**
 * LMCodes: The Fourth Column, the long story. Fourteen chapters in three acts, one for each city on the line, from about
 * level 5 to level 97. It begins where the ten short chapters of engine/mods/Story.php end, and remembers how they ended.
 *
 * This file holds the rules and the figures. Every word is in engine/saga/, in plain text that can be edited:
 * ch01.php to ch14.php (the chapters), letters.php (the post), people.php (who is who), things.php (keepsakes).
 *
 * HOW A CHAPTER IS WRITTEN. A chapter is a set of scenes. Each scene ends in lines the player can press, and each of
 * those leads to another scene, or to 'end', which closes the chapter.
 *
 *     @ 1 | Title | Town | city=1 level=5 act=1 thing=card          the first line. thing: the keepsake, from things.php
 *     is: One line, shown before the chapter can be opened.
 *     # start | pic=lantern who=mags                                 a scene: its name, its picture, whose face is beside it
 *     A paragraph. A blank line starts another. *Stars* lean.
 *     [grieve=fed] A paragraph for those who did that.               also [a=b,c] either, [a!=b] not, [mercy>4], [a=b c=d] both
 *     | A line typed on a card                                       lines together make one card
 *     > What the button says -> scene ; key=value ; heat=6 :: What the journal will say, in full sentences.
 *     ? talk 2 > What the button says -> scene :: note // other scene ; key=value :: note        a test: passed // failed
 *
 * After the arrow come the scene and what follows from it, with ; between:
 *     anything=value   remembered, for conditions and for saga_did()      mercy+1   counts a kindness
 *     heat=N cool=N    the law is more, or less, interested               jail=N hosp=N   minutes
 *     cash=N           N dollars for each of the player's levels          thing=key  a keepsake
 *     need=a+b|c       what it takes: a and b, or c. See saga_measure()
 *     give=car:2       handed over: car, barrel, relic or cash. give=barrel:50|cash:60 gives whichever they have
 *     lend=car:2       the best car they have comes back scratched and hot; {car} in the note is its name
 *
 * Tests (MCC_SAGA_TESTS) are force, quick, nerve, graft, wits and talk, from 1 (fair) to 3 (hard). Failing one changes the
 * story and never stops it: both ways must lead somewhere. saga_faults() checks all of this, and tests/v4/saga.py runs it.
 *
 * FOR OTHER PAGES
 *     saga_did($userid, 'pell')        'covered', 'friend' or 'burned': the last way they went at that turning; '' if not reached
 *     saga_did($userid, 'pell', 'burned')     true or false
 * Turnings worth knowing: grieve (fed beat let friend dead), pell (covered friend burned), wren (safe used crossed), amsel (safe
 * robbed), ida (told lied silent late freed), press (took lost), answer (yes no silence), box (opened shut left), lisle (kept held
 * opened released), ship (people box both late), keeper (stays gone), bout (won thrown own), quire (forgiven public broken), pit
 * (men books both), mags (forgiven cool left), edith (asked taken left), cal (free broken), witness (spoke vague forced), pardon
 * (signed left torn), fleet (sails chose stays), folio (forged stolen given), ending (ashes morning coats ferry register chair).
 *
 * MONEY. Each chapter pays once, ever: MCC_SAGA_PAY percent of an ordinary day (phone_day). All fourteen together come to under
 * a third of one such day at level 97, and 46 gold. Telling an act again pays in endings.
 */
const MCC_SAGA_LAST = 14;
const MCC_SAGA_ACTS = [1 => [1, 4, 'The Price of Everybody'], 2 => [5, 9, 'The Reading Room'], 3 => [10, 14, 'The Fourth Column']];
const MCC_SAGA_PAY = 5;                    // percent of an ordinary day at the player's level, for a chapter
const MCC_SAGA_EXP = 5;                    // percent of the EXP for the next level
const MCC_SAGA_CRYSTALS = [2, 8];          // for a chapter, and for the last of an act
const MCC_SAGA_AGAIN = 3;                  // told again, a count asked for is this many times smaller, and nobody has to take the train twice
const MCC_SAGA_LEND = [12, 12];            // a lent car: points of condition lost, and hours it stays hot
const MCC_SAGA_CROWD = 5;                  // players who must have passed a turning before anybody is told how many went which way
/** A test: what it is called, the stat, skills that help (engine/mods/Skills.php), what else helps. */
const MCC_SAGA_TESTS = [
    'force' => ['Force', 'strength', ['hands', 'dirty'], 'weapon'], 'quick' => ['Quickness', 'agility', ['fingers', 'shoes'], 'vehicle'], 'nerve' => ['Nerve', 'guard', ['skin', 'mend'], 'armour'],
    'graft' => ['Graft', 'labour', ['road', 'wind'], 'job'], 'wits' => ['Wits', 'IQ', ['eye', 'blueprints'], 'courses'], 'talk' => ['Talk', '', ['study', 'lawyer'], 'mercy'],
];
/** What a stat ordinarily is at a level, taken from the challenge bots of the ready-made city; and the same for IQ (a guess, from what the courses teach). */
const MCC_SAGA_USUAL = [1 => 7, 5 => 60, 10 => 280, 15 => 800, 20 => 1800, 28 => 8700, 36 => 31000, 46 => 103000, 54 => 207000, 62 => 373000, 70 => 607000, 79 => 1000000, 88 => 1600000, 100 => 2900000];
const MCC_SAGA_USUAL_IQ = [1 => 10, 5 => 20, 10 => 45, 20 => 150, 30 => 320, 50 => 800, 70 => 1500, 100 => 2700];
const MCC_SAGA_ODDS = [54, 6, 12, 92];     // an even match at difficulty nought, points off for each step of it, the least and the most
const MCC_SAGA_ENDINGS = ['ashes' => 'Ashes', 'morning' => 'The Grey Morning', 'coats' => 'A Coat in Highmere', 'ferry' => 'The Tide', 'register' => 'How Can We Help?', 'chair' => 'The Reader'];

// ---------------------------------------------------------------- reading the text files

function saga_file(string $name): string
{
    return str_replace("\r", '', (string)require dirname(__DIR__) . "/saga/{$name}.php");
}

/** 'a=b c=d mercy>3' as [[key, test, value]...]. */
function saga_condition(string $text): array
{
    preg_match_all('/(\w+)(!=|>=|=|>|<)([\w,]+)/', $text, $m, PREG_SET_ORDER);
    return array_map(fn (array $x): array => [$x[1], $x[2], $x[3]], $m);
}

function saga_holds(array $conditions, array $marks): bool
{
    foreach ($conditions as [$key, $test, $value]) {
        $has = (string)($marks[$key] ?? '');
        $ok = match ($test) {
            '=' => in_array($has, explode(',', $value), true),
            '!=' => !in_array($has, explode(',', $value), true),
            '>=' => (int)$has >= (int)$value,
            '>' => (int)$has > (int)$value,
            '<' => (int)$has < (int)$value,
        };
        if (!$ok) {
            return false;
        }
    }
    return true;
}

/** 'scene ; a=b ; heat=6 :: note' as ['to', 'does' => [[key, sign, value]...], 'note']. need, give and lend are taken out into $take. */
function saga_way(string $text, array &$take): array
{
    [$do, $note] = explode('::', $text, 2) + [1 => ''];
    $bits = array_map('trim', explode(';', $do));
    $way = ['to' => array_shift($bits), 'does' => [], 'note' => trim($note)];
    foreach ($bits as $b) {
        if (preg_match('/^(need|give|lend)=(.+)$/', $b, $m)) {
            $take[$m[1]] = $m[2];
        } elseif (preg_match('/^(\w+)([=+])(\w+)$/', $b, $m)) {
            $way['does'][] = [$m[1], $m[2], $m[3]];
        } elseif ($b !== '') {
            throw new RuntimeException("The story has a line it cannot read: {$b}");
        }
    }
    return $way;
}

/** A line that can be pressed, or null: ['if', 'test' => [name, difficulty] or null, 'say', 'ways' => [passed, failed?], 'need', 'give', 'lend']. */
function saga_option(string $line): ?array
{
    if (!preg_match('/^(?:\[([^\]]+)\] *)?(?:\? *(\w+) (\d) *)?> *(.+?)(?: -> (.+))?$/', $line, $m)) {
        return null;
    }
    $take = ['need' => '', 'give' => '', 'lend' => ''];
    $ways = [];
    if (isset($m[5])) {
        foreach (explode(' // ', $m[5]) as $w) {
            $ways[] = saga_way($w, $take);
        }
        $say = $m[4];
    } else {                                                   // a reply to a letter leads nowhere
        $w = saga_way(preg_replace('/^[^;:]*/', '', $m[4]), $take);
        $ways[] = $w;
        $say = trim((string)preg_replace('/ [;:].*$/', '', $m[4]));
    }
    return ['if' => saga_condition($m[1] ?? ''), 'test' => ($m[2] ?? '') !== '' ? [$m[2], (int)$m[3]] : null, 'say' => $say, 'ways' => $ways] + $take;
}

/** The first line of a chapter, and what is said about it beforehand. */
function saga_head(int $n): array
{
    return once("saga_head_{$n}", function () use ($n): array {
        $text = saga_file(sprintf('ch%02d', $n));
        preg_match('/^@ (\d+) \| (.+?) \| (.+?) \| (.+)\nis: (.+)$/m', $text, $m);
        preg_match_all('/(\w+)=(\w+)/', $m[4], $k);
        $k = array_combine($k[1], $k[2]);
        return ['n' => $n, 'title' => $m[2], 'town' => $m[3], 'city' => (int)$k['city'], 'level' => (int)$k['level'], 'act' => (int)$k['act'], 'thing' => $k['thing'], 'is' => $m[5]];
    });
}

/** The scenes of a chapter: [name => ['pic', 'who', 'text' => [[conditions, 'p' or 'card', words]...], 'options' => [...]]]. */
function saga_scenes(int $n): array
{
    return once("saga_scenes_{$n}", function () use ($n): array {
        $out = [];
        foreach (array_slice(preg_split('/^# /m', saga_file(sprintf('ch%02d', $n))), 1) as $part) {
            [$head, $body] = explode("\n", $part, 2);
            preg_match('/^(\w+) \| pic=(\w+) who=(\w+)/', $head, $m);
            $s = ['pic' => $m[2], 'who' => $m[3], 'text' => [], 'options' => []];
            foreach (preg_split('/\n+/', trim($body)) as $line) {
                $o = saga_option($line);
                if ($o !== null) {
                    $s['options'][] = $o;
                } else {
                    $s['text'][] = saga_line($line);
                }
            }
            $out[$m[1]] = $s;
        }
        return $out;
    });
}

function saga_line(string $line): array
{
    preg_match('/^(?:\[([^\]]+)\] *)?(\| )?(.*)$/', $line, $m);
    return [saga_condition($m[1]), $m[2] !== '' ? 'card' : 'p', $m[3]];
}

/** @return array<string,array{who:string,after:int,days:int,if:array,text:array,options:array}> the letters, by name */
function saga_letters(): array
{
    return once('saga_letters', function (): array {
        $out = [];
        foreach (array_slice(preg_split('/^& /m', saga_file('letters')), 1) as $part) {
            [$head, $body] = explode("\n", $part, 2);
            preg_match('/^(\w+) \| (\w+) \| after=(\d+) days=(\d+) \| ?(.*)$/', $head, $m);
            $l = ['who' => $m[2], 'after' => (int)$m[3], 'days' => (int)$m[4], 'if' => saga_condition($m[5]), 'text' => [], 'options' => []];
            foreach (preg_split('/\n+/', trim($body)) as $line) {
                $o = saga_option($line);
                if ($o !== null) {
                    $l['options'][] = $o;
                } else {
                    $l['text'][] = saga_line($line);
                }
            }
            $out[$m[1]] = $l;
        }
        return $out;
    });
}

/** Everybody: [key => ['name', 'trade', 'face', 'lines' => [[conditions, words]...]]]. */
function saga_people(): array
{
    return once('saga_people', function (): array {
        $out = [];
        foreach (array_slice(preg_split('/^@ /m', saga_file('people')), 1) as $part) {
            $lines = explode("\n", trim($part));
            [$key, $name, $trade, $face] = array_map('trim', explode('|', array_shift($lines)));
            $out[$key] = ['name' => $name, 'trade' => $trade, 'face' => $face, 'lines' => []];
            foreach (array_filter($lines) as $l) {
                [$if, , $words] = saga_line($l);
                $out[$key]['lines'][] = [$if, $words];
            }
        }
        return $out;
    });
}

/** Words for the page: escaped, quotes curled, *stars* leaning. */
function saga_words(string $text): string
{
    $text = (string)preg_replace('/\*([^*]+)\*/', '<i>$1</i>', htmlspecialchars($text, ENT_NOQUOTES, 'ISO-8859-1'));
    return str_replace(['"', "'"], ['&rdquo;', '&rsquo;'], (string)preg_replace(['/(^|[\s(>])"/', "/(^|[\s(>]|&ldquo;)'(?=\w)/"], ['$1&ldquo;', '$1&lsquo;'], $text));
}

/** The paragraphs and cards of a scene or a letter that are meant for this player. */
function saga_html(array $text, array $marks): string
{
    $out = '';
    $card = false;
    foreach ($text as [$if, $kind, $words]) {
        if (!saga_holds($if, $marks)) {
            continue;
        }
        if ($card !== ($kind === 'card')) {
            $card = !$card;
            $out .= $card ? "<div class='sg-card'>" : '</div>';
        }
        $out .= '<p>' . saga_words($words) . '</p>';
    }
    return $out . ($card ? '</div>' : '');
}

/** Everything wrong with the text files, in words, so an edit can be checked: scenes that lead nowhere, tests with one way out, names that are not there. */
function saga_faults(): array
{
    $bad = [];
    $people = saga_people();
    $things = saga_file_things();
    for ($n = 1; $n <= MCC_SAGA_LAST; $n++) {
        $scenes = saga_scenes($n);
        $seen = ['start' => 1];
        $todo = ['start'];
        while ($todo) {
            $s = $scenes[$at = array_pop($todo)] ?? null;
            if ($s === null) {
                $bad[] = "chapter {$n}: there is no scene {$at}";
                continue;
            }
            if (!isset($people[$s['who']])) {
                $bad[] = "chapter {$n}, {$at}: nobody is called {$s['who']}";
            }
            if (!$s['options']) {
                $bad[] = "chapter {$n}, {$at}: nothing to press";
            }
            foreach ($s['options'] as $o) {
                if ($o['test'] !== null && (!isset(MCC_SAGA_TESTS[$o['test'][0]]) || count($o['ways']) !== 2)) {
                    $bad[] = "chapter {$n}, {$at}: a test needs a name that exists and two ways out: {$o['say']}";
                }
                foreach ($o['ways'] as $w) {
                    foreach ($w['does'] as [$k, , $v]) {
                        if ($k === 'thing' && !isset($things[$v])) {
                            $bad[] = "chapter {$n}, {$at}: there is no keepsake {$v}";
                        }
                    }
                    if ($w['to'] !== 'end' && !isset($seen[$w['to']])) {
                        $seen[$w['to']] = 1;
                        $todo[] = $w['to'];
                    }
                    if (strlen($w['note']) > 480) {
                        $bad[] = "chapter {$n}, {$at}: a note is too long for the journal: {$o['say']}";
                    }
                }
                foreach (array_filter(preg_split('/[|+]/', $o['need'])) as $code) {
                    if (!saga_knows($code)) {
                        $bad[] = "chapter {$n}, {$at}: cannot measure {$code}";
                    }
                }
            }
        }
        foreach (array_diff(array_keys($scenes), array_keys($seen)) as $lost) {
            $bad[] = "chapter {$n}: nothing leads to {$lost}";
        }
        if (!isset($things[saga_head($n)['thing']])) {
            $bad[] = "chapter {$n}: there is no keepsake " . saga_head($n)['thing'];
        }
    }
    foreach (saga_letters() as $key => $l) {
        if (!isset($people[$l['who']])) {
            $bad[] = "letter {$key}: nobody is called {$l['who']}";
        }
    }
    return $bad;
}

function saga_file_things(): array
{
    return once('saga_things', fn (): array => require dirname(__DIR__) . '/saga/things.php');
}

// ---------------------------------------------------------------- where a player is

/** The player's row, with the lists read. Begun on first asking when $begin; null if they have not begun. */
function saga_row(int $userid, bool $begin = false, bool $lock = false): ?array
{
    global $db;
    $sql = 'SELECT * FROM `v4_saga` WHERE `userid` = ?' . ($lock ? ' FOR UPDATE' : '');
    $r = $db->row($sql, [$userid]);
    if ($r === null && $begin) {
        $old = json_decode((string)$db->value('SELECT `choices` FROM `v4_story` WHERE `userid` = ? AND `finished` > 0', [$userid], ''), true);
        if (!is_array($old)) {
            return null;                                       // the harbour books come first
        }
        $marks = json_encode(array_intersect_key($old, ['finch' => 1, 'crane' => 1, 'end' => 1]));
        $db->run("INSERT IGNORE INTO `v4_saga` (`userid`, `since`, `base`, `marks`, `snaps`, `trail`) VALUES (?, ?, ?, ?, ?, '[]')",
            [$userid, time(), saga_base($userid), $marks, json_encode([1 => json_decode($marks, true)])]);
        $r = $db->row($sql, [$userid]);
    }
    if ($r === null) {
        return null;
    }
    foreach (['userid', 'run', 'chapter', 'since', 'paid', 'finished'] as $k) {
        $r[$k] = (int)$r[$k];
    }
    foreach (['base', 'marks', 'snaps', 'trail'] as $k) {
        $r[$k] = json_decode((string)$r[$k], true) ?: [];
    }
    $r['marks']['ch'] = $r['finished'] > 0 ? MCC_SAGA_LAST : $r['chapter'] - 1;             // chapters closed: [ch>=5]
    return $r;
}

/** What the counters read now, so that what a scene asks for is measured from its beginning. */
function saga_base(int $userid): string
{
    global $db;
    return json_encode(array_filter(progress_all($userid)) + ['under' => (int)$db->value('SELECT `out` FROM `v4_under` WHERE `userid` = ?', [$userid], 0)]);
}

/**
 * What a player did at a turning of the story: the word for it ('' if they never came to it), or, with $value, whether it
 * was that one. One query for each player asked about, whoever is asking. The turnings are listed at the top of this file.
 */
function saga_did(int $userid, string $mark, ?string $value = null): string|bool
{
    global $db;
    $GLOBALS['mcc_saga_did'][$userid] ??= array_column($db->all('SELECT `mark`, `value` FROM `v4_saga_marks` WHERE `userid` = ?', [$userid]), 'value', 'mark');
    $did = (string)($GLOBALS['mcc_saga_did'][$userid][$mark] ?? '');
    return $value === null ? $did : $did === $value;
}

/** Things about a player that a scene may ask for, each looked up when first wanted and forgotten when something changes. */
function saga_have(array $ir, string $what): mixed
{
    global $db;
    $id = (int)$ir['userid'];
    $kept = &$GLOBALS['mcc_saga_have'][$id];
    if (isset($kept[$what])) {
        return $kept[$what];
    }
    return $kept[$what] = match ($what) {
        'progress' => progress_all($id),
        'under' => (int)$db->value('SELECT `out` FROM `v4_under` WHERE `userid` = ?', [$id], 0),
        'cars' => array_values(array_filter(array_map(fn (array $c): array => $c + ['class' => MCC_MOTORS_MODELS[$c['model']][1] ?? 0, 'name' => MCC_MOTORS_MODELS[$c['model']][0] ?? 'car'],
            $db->all('SELECT `id`, `model`, `cond` FROM `v4_motor_cars` WHERE `userid` = ? AND `duel` = 0 ORDER BY `cond` DESC, `id`', [$id])), fn (array $c): bool => $c['class'] > 0)),
        'barrels' => array_map(fn (array $b): array => ['id' => (int)$b['id'], 'grade' => still_grade($b, time()), 'label' => still_label($b)], still_barrels($id)),
        'relics' => array_filter(array_map(fn (array $r): int => (int)$r['qty'], relics_of($id))),
        'crew' => (int)$db->value('SELECT COUNT(*) FROM `v4_outfit` WHERE `userid` = ?', [$id], 0),
        'courses' => (int)$db->value('SELECT COUNT(*) FROM `coursesdone` WHERE `userid` = ?', [$id], 0),
        'skills' => skill_ranks($id),
        'stats' => $db->row('SELECT * FROM `userstats` WHERE `userid` = ?', [$id]) ?? [],
        'gear' => array_column($db->all('SELECT `itmid`, `itmname` FROM `items` WHERE `itmid` IN (?, ?, ?)', [(int)$ir['equip_primary'], (int)$ir['equip_secondary'], (int)$ir['equip_armor']]), 'itmname', 'itmid'),
        'vehicle' => (string)vehicle_of($id),
        'cities' => array_column($db->all('SELECT `cityid`, `cityname`, `cityminlevel` FROM `cities`'), null, 'cityid'),
    };
}

function saga_forget(int $userid): void
{
    unset($GLOBALS['mcc_heat'][$userid], $GLOBALS['mcc_saga_have'][$userid], $GLOBALS['mcc_saga_did'][$userid]);
}

// ---------------------------------------------------------------- what a scene asks for

/** Counters a scene may ask for, in words (one, many), and where they are to be had. */
const MCC_SAGA_COUNTS = [
    'crimes' => ['Pull off a crime', 'Pull off %d crimes', 'criminal.php'], 'gym' => ['Train once', 'Train %d times', 'gym.php'], 'fights_won' => ['Win a fight', 'Win %d fights', 'userlist.php'],
    'encounters' => ['Meet somebody on the streets', 'Meet %d people on the streets', 'streets.php'], 'chases' => ['Get clean away from a chase', 'Get clean away from %d chases', 'heat.php'],
    'races_won' => ['Win a street race', 'Win %d street races', 'motors.php'], 'cases' => ['Crack a case', 'Crack %d cases', 'cases.php'], 'heists' => ['Pull off a heist', 'Pull off %d heists', 'heist.php'],
    'under' => ['Spend a night in the tunnels, and walk out', 'Go down the tunnels %d times, and walk out', 'under.php'],
];

function saga_knows(string $code): bool
{
    [$what] = explode(':', $code);
    return isset(MCC_SAGA_COUNTS[$what]) || in_array($what, ['city', 'car', 'barrel', 'relic', 'cash', 'heat', 'cool', 'gang', 'crew', 'course'], true);
}

/** Dollars, for a figure that is written as so many for each of the player's levels. */
function saga_cash(int $each, int $level): int
{
    return $each * max(1, min(100, $level));
}

/**
 * How a player stands on one demand: ['text', 'href', 'have', 'need', 'done'], or null where this game cannot ask it (a
 * city that is not on the map), in which case it is let go.
 *   city:4  car:3 (of that class, or better)  barrel:60 (that good)  relic:2 (of that grade)  cash:60 (for each level)
 *   heat:3 (wanted that much, or more)  cool:1 (that much, or less)  gang  crew (an outfit)  course (one finished)
 *   and any counter in MCC_SAGA_COUNTS, from the moment the scene began.
 */
function saga_measure(string $code, array $ir, array $row): ?array
{
    [$what, $n] = explode(':', $code) + [1 => '1'];
    $n = (int)$n;
    $fact = fn (string $text, string $href, bool $done): array => ['text' => $text, 'href' => $href, 'have' => $done ? 1 : 0, 'need' => 1, 'done' => $done];
    switch ($what) {
        case 'city':
            $c = saga_have($ir, 'cities')[$n] ?? null;
            if ($c === null || $row['run'] > 1 || (int)$c['cityminlevel'] > (int)$ir['level']) {
                return null;
            }
            return $fact('Be in ' . e($c['cityname']), 'monorail.php', (int)$ir['location'] === $n);
        case 'car':
            return $fact($n > 1 ? "Have a class {$n} car or better in the lock-up" : 'Have a car in the lock-up', 'motors.php', (bool)array_filter(saga_have($ir, 'cars'), fn (array $c): bool => $c['class'] >= $n));
        case 'barrel':
            return $fact($n > 1 ? "Have a barrel that has come to {$n} percent or better" : 'Have a barrel of anything', 'still.php', (bool)array_filter(saga_have($ir, 'barrels'), fn (array $b): bool => $b['grade'] >= $n));
        case 'relic':
            return $fact($n > 1 ? 'Have a relic that is not common' : 'Have a relic', 'under.php', (bool)array_filter(array_keys(saga_have($ir, 'relics')), fn (string $k): bool => (MCC_RELICS[$k][1] ?? 0) >= $n));
        case 'cash':
            return $fact('Have ' . money_formatter(saga_cash($n, (int)$ir['level'])) . ' on you', 'bank.php', (int)$ir['money'] >= saga_cash($n, (int)$ir['level']));
        case 'heat':
            return $fact('Be wanted: heat of ' . $n . ' or more', 'heat.php', heat_facts((int)$ir['userid'])['level'] >= $n);
        case 'cool':
            return $fact($n > 0 ? "Let things cool: heat of {$n} or less" : 'Be wanted by nobody: no heat at all', 'heat.php', heat_facts((int)$ir['userid'])['level'] <= $n);
        case 'gang':
            return $fact('Have a gang behind you', 'gangcentral.php', (int)$ir['gang'] > 0);
        case 'crew':
            return $fact('Have somebody in your outfit', 'outfit.php', saga_have($ir, 'crew') > 0);
        case 'course':
            return $fact('Have finished a course', 'education.php', saga_have($ir, 'courses') > 0);
    }
    if (in_array($what, ['crimes', 'fights_won'], true) && !story_possible($code, $ir)) {
        $what = 'gym';                                         // no crimes written, or nobody to fight
    }
    $n = $row['run'] > 1 ? (int)ceil($n / MCC_SAGA_AGAIN) : $n;
    $now = $what === 'under' ? saga_have($ir, 'under') : (saga_have($ir, 'progress')[$what] ?? 0);
    $have = max(0, min($n, $now - (int)($row['base'][$what] ?? 0)));
    [$one, $many, $href] = MCC_SAGA_COUNTS[$what];
    return ['text' => $n === 1 ? $one : sprintf($many, $n), 'href' => $href, 'have' => $have, 'need' => $n, 'done' => $have >= $n];
}

/** What a line takes: [[measured, measured]...], a list of ways, any one of which will do; and whether one of them is met. */
function saga_needs(string $need, array $ir, array $row): array
{
    $ways = [];
    foreach (array_filter(explode('|', $need)) as $way) {
        $ways[] = array_values(array_filter(array_map(fn (string $c): ?array => saga_measure($c, $ir, $row), explode('+', $way))));
    }
    $ok = $ways === [];
    foreach ($ways as $w) {
        $ok = $ok || !array_filter($w, fn (array $m): bool => !$m['done']);
    }
    return [$ways, $ok];
}

/** A figure between the marks of a table, by the level: they rise by proportion, so the space between is taken that way too. */
function saga_usual(array $table, int $level): float
{
    $lo = $hi = array_key_first($table);
    foreach ($table as $at => $v) {
        $hi = $at;
        if ($at >= $level) {
            break;
        }
        $lo = $at;
    }
    return $hi === $lo ? (float)$table[$hi] : $table[$lo] * ($table[$hi] / $table[$lo]) ** (($level - $lo) / ($hi - $lo));
}

/** The chance of passing a test, and what went into it: ['chance' => 62, 'parts' => [['Strength', 8]...]]. The same sum is shown and rolled. The first story's moments give the level they are measured against. */
function saga_odds(array $test, array $ir, array $row, ?int $level = null): array
{
    [$name, $hard] = $test;
    [, $stat, $skills, $aid] = MCC_SAGA_TESTS[$name];
    $level ??= saga_head($row['chapter'])['level'];
    $parts = [];
    if ($stat !== '') {
        $usual = saga_usual($stat === 'IQ' ? MCC_SAGA_USUAL_IQ : MCC_SAGA_USUAL, $level);
        $parts[] = [['strength' => 'Strength', 'agility' => 'Agility', 'guard' => 'Guard', 'labour' => 'Labour', 'IQ' => 'IQ'][$stat], (int)max(-24, min(26, round(9 * log(((float)(saga_have($ir, 'stats')[$stat] ?? 0) + 1) / ($usual + 1), 2))))];
    } else {
        $parts[] = ['Your name', max(0, min(18, (int)$ir['level'] - $level))];
    }
    $ranks = array_sum(array_intersect_key(saga_have($ir, 'skills'), array_flip($skills)));
    $parts[] = [implode(' and ', array_map(fn (string $s): string => MCC_SKILLS[$s]['name'], $skills)), min(18, 3 * $ranks)];
    $gear = saga_have($ir, 'gear');
    $weapon = $gear[(int)$ir['equip_primary']] ?? $gear[(int)$ir['equip_secondary']] ?? '';
    $armour = $gear[(int)$ir['equip_armor']] ?? '';
    $parts[] = match ($aid) {
        'weapon' => [$weapon !== '' ? e($weapon) : 'Something in your hand', $weapon !== '' ? 8 : 0],
        'armour' => [$armour !== '' ? e($armour) : 'Something under your coat', $armour !== '' ? 8 : 0],
        'vehicle' => ['Your own wheels', saga_have($ir, 'vehicle') !== '' ? 8 : 0],
        'job' => ['Steady work', (int)$ir['job'] > 0 ? 8 : 0],
        'courses' => ['Courses finished', min(10, 2 * saga_have($ir, 'courses'))],
        'mercy' => ['What people say of you', min(10, (int)($row['marks']['mercy'] ?? 0))],
    };
    $chance = MCC_SAGA_ODDS[0] - $hard * MCC_SAGA_ODDS[1] + array_sum(array_column($parts, 1));
    return ['chance' => max(MCC_SAGA_ODDS[2], min(MCC_SAGA_ODDS[3], $chance)), 'parts' => $parts];
}

// ---------------------------------------------------------------- playing it

/** Hand over what a line costs. Returns the name of the car, if one was in it, or false if it is not there to give. */
function saga_take(string $give, string $lend, array $ir): string|false
{
    global $db;
    $id = (int)$ir['userid'];
    $car = '';
    if ($lend !== '') {
        $want = (int)explode(':', $lend)[1];
        $cars = array_values(array_filter(saga_have($ir, 'cars'), fn (array $c): bool => $c['class'] >= $want));
        usort($cars, fn (array $a, array $b): int => [$b['class'], $b['cond']] <=> [$a['class'], $a['cond']]);
        if (!$cars || $db->exec('UPDATE `v4_motor_cars` SET `cond` = GREATEST(10, CAST(`cond` AS SIGNED) - ?), `hot_until` = GREATEST(`hot_until`, ?) WHERE `id` = ? AND `userid` = ? AND `duel` = 0',
            [MCC_SAGA_LEND[0], time() + MCC_SAGA_LEND[1] * 3600, $cars[0]['id'], $id]) !== 1) {
            return false;
        }
        $car = $cars[0]['name'];
    }
    foreach (array_filter(explode('|', $give)) as $code) {
        [$what, $n] = explode(':', $code);
        $n = (int)$n;
        if ($what === 'cash') {
            $ok = wallet_take($id, 'money', saga_cash($n, (int)$ir['level']));
        } elseif ($what === 'barrel') {                        // the poorest that will do
            $all = array_filter(saga_have($ir, 'barrels'), fn (array $b): bool => $b['grade'] >= $n);
            usort($all, fn (array $a, array $b): int => $a['grade'] <=> $b['grade']);
            $ok = $all && $db->exec("DELETE FROM `v4_barrels` WHERE `id` = ? AND `userid` = ? AND `state` IN ('ageing', 'bottled')", [$all[0]['id'], $id]) === 1;
        } elseif ($what === 'relic') {                         // the commonest that will do, of the one there is most of
            $all = array_filter(saga_have($ir, 'relics'), fn (string $k): bool => (MCC_RELICS[$k][1] ?? 0) >= $n, ARRAY_FILTER_USE_KEY);
            uksort($all, fn (string $a, string $b): int => [MCC_RELICS[$a][1], -$all[$a]] <=> [MCC_RELICS[$b][1], -$all[$b]]);
            $ok = $all && relic_take($id, (string)array_key_first($all));
        } else {
            $cars = array_reverse(array_filter(saga_have($ir, 'cars'), fn (array $c): bool => $c['class'] >= $n));
            $ok = $cars && $db->exec('DELETE FROM `v4_motor_cars` WHERE `id` = ? AND `userid` = ? AND `duel` = 0', [reset($cars)['id'], $id]) === 1;
        }
        if ($ok) {
            return $car;
        }
    }
    return $give === '' ? $car : false;
}

/** What follows from a way: the marks are changed in $marks; what must wait until the change is safe is returned as [[what, how much]...]. */
function saga_follow(array $does, array $ir, array &$marks, bool $paying): array
{
    global $db;
    $id = (int)$ir['userid'];
    $later = [];
    foreach ($does as [$key, $sign, $value]) {
        if ($sign === '+') {
            $marks[$key] = (string)((int)($marks[$key] ?? 0) + (int)$value);
        } elseif ($key === 'heat' || $key === 'cool') {
            $later[] = [$key, (int)$value];
        } elseif ($key === 'jail' || $key === 'hosp') {
            $column = $key === 'jail' ? 'jail' : 'hospital';
            $why = $key === 'jail' ? 'jail_reason' : 'hospreason';
            $minutes = $key === 'jail' ? arrest_minutes((int)$value, $id) : max(1, (int)round(bonus_apply((int)$value, $id, 'hospital_time')));
            $db->exec("UPDATE `users` SET `{$column}` = GREATEST(`{$column}`, ?), `{$why}` = ? WHERE `userid` = ?", [$minutes, $key === 'jail' ? 'Was where they should not have been' : 'Found out how the story went', $id]);
            $later[] = [$key, $minutes];
        } elseif ($key === 'cash') {
            if ($paying) {
                $much = saga_cash((int)$value, (int)$ir['level']);
                wallet_give($id, 'money', $much);
                $later[] = ['cash', $much];
            }
        } elseif ($key === 'thing') {
            $db->exec('INSERT IGNORE INTO `v4_saga_things` (`userid`, `thing`, `at`) VALUES (?, ?, ?)', [$id, $value, time()]);
        } else {
            $marks[$key] = $value;
        }
    }
    foreach ($does as [$key, $sign, $value]) {
        if ($sign === '=' && isset($marks[$key]) && !in_array($key, ['heat', 'cool', 'jail', 'hosp', 'cash', 'thing'], true)) {
            $db->run('REPLACE INTO `v4_saga_marks` (`userid`, `mark`, `value`, `at`) VALUES (?, ?, ?, ?)', [$id, $key, $value, time()]);
        }
    }
    return $later;
}

/** What has to be done once the change is safe: heat may start a chase, which has a transaction of its own. */
function saga_after(int $userid, array $later, string $why): void
{
    foreach ($later as [$what, $n]) {
        if ($what === 'heat') {
            heat_add($userid, $n, $why);
        } elseif ($what === 'cool') {
            heat_cool($userid, $n);
        }
    }
    saga_forget($userid);
}

/**
 * Press a line. Returns a sentence saying why not, or ['won' => null, true or false, 'chance', 'note', 'later', 'to', 'closed'
 * => null or ['n', 'pay', 'thing', 'act' => bool]]. The player's place is locked and checked, so of several at once one counts.
 */
function saga_choose(int $userid, int $chapter, string $node, int $pick): array|string
{
    global $db;
    $said = 'You have turned that page already.';
    $db->attempt(function () use ($db, $userid, $chapter, $node, $pick, &$said): bool {
        $ir = $db->row('SELECT * FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $row = saga_row($userid, false, true);
        if ($ir === null || $row === null || $row['finished'] > 0 || $row['chapter'] !== $chapter || $row['node'] !== $node) {
            return false;
        }
        $o = saga_scenes($chapter)[$node]['options'][$pick] ?? null;
        if ($o === null || !saga_holds($o['if'], $row['marks'])) {
            $said = 'That is not one of the ways this can go.';
            return false;
        }
        if ((int)$ir['level'] < saga_head($chapter)['level']) {
            $said = 'The story has not come to that yet.';
            return false;
        }
        if ((int)$ir['hospital'] > 0 || (int)$ir['jail'] > 0) {
            $said = (int)$ir['hospital'] > 0 ? 'You are in hospital. The story will keep until they let you up.' : 'You are in jail. The story will keep until they let you out.';
            return false;
        }
        saga_forget($userid);
        if (!saga_needs($o['need'], $ir, $row)[1]) {
            $said = 'There is something you need for that first.';
            return false;
        }
        $odds = $o['test'] !== null ? saga_odds($o['test'], $ir, $row) : null;
        $car = saga_take($o['give'], $o['lend'], $ir);
        if ($car === false) {
            $said = 'You have not got it on you any more.';
            return false;
        }
        $won = $odds === null ? null : random_int(1, 100) <= $odds['chance'];
        $way = $o['ways'][$won === false ? 1 : 0];
        $note = str_replace('{car}', 'your ' . $car, $way['note']);
        $marks = $row['marks'];
        unset($marks['ch']);
        $later = saga_follow($way['does'], $ir, $marks, $chapter > $row['paid']);
        if ($note !== '') {
            $db->insert('v4_saga_log', ['userid' => $userid, 'run' => $row['run'], 'chapter' => $chapter, 'at' => time(), 'text' => $note]);
        }
        $set = ['node' => $way['to'], 'trail' => json_encode([...$row['trail'], [$node, $pick, $won]])];
        $closed = null;
        if ($way['to'] === 'end') {
            $closed = saga_close($ir, $row, $marks);
            $last = $chapter === MCC_SAGA_LAST;
            $set = ['node' => 'start', 'trail' => '[]', 'chapter' => $last ? $chapter : $chapter + 1, 'finished' => $last ? time() : 0, 'paid' => max($row['paid'], $chapter)];
            foreach (MCC_SAGA_ACTS as $act => [$first]) {
                if ($first === $chapter + 1) {
                    $row['snaps'][$act] = $marks;
                    $set['snaps'] = json_encode($row['snaps']);
                }
            }
        }
        $set += ['marks' => json_encode($marks), 'base' => saga_base($userid), 'since' => time()];
        $db->exec('UPDATE `v4_saga` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", array_keys($set))) . ' WHERE `userid` = ?', [...array_values($set), $userid]);
        $said = ['won' => $won, 'chance' => $odds['chance'] ?? 0, 'note' => $note, 'later' => $later, 'to' => $way['to'], 'closed' => $closed, 'marks' => $marks, 'does' => $way['does'], 'car' => $car];
        return true;
    });
    if (is_array($said)) {
        saga_after($userid, $said['later'], ['heat' => 'were seen somewhere you had no business to be'][$said['later'][0][0] ?? ''] ?? 'got mixed up in something');
        if ($said['closed'] !== null && $said['closed']['pay'] !== []) {
            progress_add($userid, 'story');
            if ($said['closed']['act']) {
                wire_post('event', $userid, saga_rumour($chapter, $said['marks']));
            }
        }
    }
    return $said;
}

/** Close a chapter: pay for it if it never was, give the keepsake, and send for the letters it brings. For use inside saga_choose(). */
function saga_close(array $ir, array $row, array $marks): array
{
    global $db;
    $id = (int)$ir['userid'];
    $n = $row['chapter'];
    $level = (int)$ir['level'];
    $act = in_array($n, array_column(MCC_SAGA_ACTS, 1), true);
    $pay = [];
    if ($n > $row['paid']) {
        $pay = ['money' => (int)round(phone_day($level) * MCC_SAGA_PAY / 100 / 5) * 5, 'crystals' => MCC_SAGA_CRYSTALS[$act ? 1 : 0],
            'exp' => (int)bonus_apply((int)round(($level + 1) ** 3 * 2.2 * MCC_SAGA_EXP / 100), $id, 'exp_gain')];
        wallet_give($id, 'money', $pay['money']);
        wallet_give($id, 'crystals', $pay['crystals']);
        $db->exec('UPDATE `users` SET `exp` = `exp` + ? WHERE `userid` = ?', [$pay['exp'], $id]);
    }
    $things = [saga_head($n)['thing']];
    if ($n === MCC_SAGA_LAST) {
        $things[] = 'end_' . $marks['ending'];
    }
    $new = '';
    foreach ($things as $t) {
        if ($db->exec('INSERT IGNORE INTO `v4_saga_things` (`userid`, `thing`, `at`) VALUES (?, ?, ?)', [$id, $t, time()]) === 1) {
            $new = $t;
        }
    }
    $post = [];
    foreach (saga_letters() as $key => $l) {
        if ($l['after'] === $n && saga_holds($l['if'], $marks)) {
            array_push($post, $id, $row['run'], $key, time() + $l['days'] * 86400 - random_int(0, 14400));
        }
    }
    if ($post) {
        $db->run('INSERT IGNORE INTO `v4_saga_post` (`userid`, `run`, `letter`, `at`) VALUES ' . implode(', ', array_fill(0, intdiv(count($post), 4), '(?, ?, ?, ?)')), $post);
    }
    return ['n' => $n, 'pay' => $pay, 'thing' => $new, 'act' => $act];
}

/** What the Wire hears at the end of an act. It says nothing that would spoil it. */
function saga_rumour(int $chapter, array $marks): string
{
    if ($chapter === MCC_SAGA_LAST) {
        return ['ashes' => 'came home on the milk train, smelling of smoke', 'morning' => 'is said to know why the post was so heavy', 'coats' => 'has been asking strangers what they need, and writing it down',
            'ferry' => 'came in on the tide, with company', 'register' => 'was seen shaking hands with the government', 'chair' => 'has taken a post at the end of the line'][$marks['ending'] ?? ''] ?? 'has been to the end of the line and back';
    }
    return $chapter === 4 ? 'has been asking who prints the grey cards' : 'came up out of Slagworth with a good many people behind them';
}

/** Whether an act can be told again now: its last chapter has been closed in this telling, and nothing is half read. */
function saga_can_again(array $row, int $act): bool
{
    return isset(MCC_SAGA_ACTS[$act], $row['snaps'][$act]) && $row['marks']['ch'] >= MCC_SAGA_ACTS[$act][1] && ($row['finished'] > 0 || $row['node'] === 'start');
}

/** Go back to the beginning of an act and take another road. What was done before it stands; what came after it is still to do. */
function saga_again(int $userid, int $act): ?string
{
    global $db;
    $why = 'That act cannot be told again yet.';
    $db->attempt(function () use ($db, $userid, $act, &$why): bool {
        $db->value('SELECT 1 FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $row = saga_row($userid, false, true);
        if ($row === null || !saga_can_again($row, $act)) {
            return false;
        }
        $snaps = array_intersect_key($row['snaps'], array_flip(range(1, $act)));
        $db->exec("UPDATE `v4_saga` SET `run` = `run` + 1, `chapter` = ?, `node` = 'start', `since` = ?, `base` = ?, `marks` = ?, `snaps` = ?, `trail` = '[]', `finished` = 0 WHERE `userid` = ?",
            [MCC_SAGA_ACTS[$act][0], time(), saga_base($userid), json_encode($row['snaps'][$act]), json_encode($snaps), $userid]);
        $db->exec('DELETE FROM `v4_saga_post` WHERE `userid` = ? AND `at` > ?', [$userid, time()]);       // letters on their way from a road not taken
        // the new telling opens with what still stands from the old one
        $db->exec('INSERT INTO `v4_saga_log` (`userid`, `run`, `chapter`, `at`, `text`) SELECT `userid`, ?, `chapter`, `at`, `text` FROM `v4_saga_log` WHERE `userid` = ? AND `run` = ? AND `chapter` < ? ORDER BY `id`',
            [$row['run'] + 1, $userid, $row['run'], MCC_SAGA_ACTS[$act][0]]);
        $why = null;
        return true;
    });
    saga_forget($userid);
    return $why;
}

// ---------------------------------------------------------------- the post, the journal and the shelf

/** Letters that have come, newest first. */
function saga_post(int $userid): array
{
    global $db;
    return $db->all('SELECT * FROM `v4_saga_post` WHERE `userid` = ? AND `at` <= ? ORDER BY `at` DESC, `id` DESC LIMIT 60', [$userid, time()]);
}

/** Answer a letter, once. Returns why not, or ['note', 'does']. */
function saga_answer(int $userid, int $id, int $pick): array|string
{
    global $db;
    $said = 'You have answered that already.';
    $db->attempt(function () use ($db, $userid, $id, $pick, &$said): bool {
        $ir = $db->row('SELECT * FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $row = saga_row($userid, false, true);
        $l = $db->row('SELECT * FROM `v4_saga_post` WHERE `id` = ? AND `userid` = ? AND `at` <= ? FOR UPDATE', [$id, $userid, time()]);
        $letter = saga_letters()[$l['letter'] ?? ''] ?? null;
        $o = $letter['options'][$pick] ?? null;
        if ($row === null || $l === null || $o === null) {
            $said = 'There is no such letter to answer.';
            return false;
        }
        if ((int)$l['answer'] > 0) {
            return false;
        }
        if ((int)$l['run'] !== $row['run']) {
            $said = 'That was another life. It is too late to answer it.';
            return false;
        }
        $marks = $row['marks'];
        unset($marks['ch']);
        saga_follow($o['ways'][0]['does'], $ir, $marks, false);
        $db->exec('UPDATE `v4_saga_post` SET `answer` = ?, `seen` = 1 WHERE `id` = ?', [$pick + 1, $id]);
        $db->exec('UPDATE `v4_saga` SET `marks` = ? WHERE `userid` = ?', [json_encode($marks), $userid]);
        $db->insert('v4_saga_log', ['userid' => $userid, 'run' => $row['run'], 'chapter' => $letter['after'], 'at' => time(), 'text' => $o['ways'][0]['note']]);
        $said = ['note' => $o['ways'][0]['note'], 'does' => $o['ways'][0]['does']];
        return true;
    });
    saga_forget($userid);
    return $said;
}

/** Tell the player about letters that have come since anyone looked. */
function saga_ring(int $userid): void
{
    global $db;
    $n = $db->exec('UPDATE `v4_saga_post` SET `told` = 1 WHERE `userid` = ? AND `told` = 0 AND `at` <= ?', [$userid, time()]);
    if ($n > 0) {
        event_add($userid, "<a href='saga.php?v=post'>" . ($n === 1 ? 'A letter has' : "{$n} letters have") . ' come for you</a>, under the door.');
    }
}

/** Keepsakes a player has: [key => when]. */
function saga_things(int $userid): array
{
    global $db;
    return array_map('intval', array_column($db->all('SELECT `thing`, `at` FROM `v4_saga_things` WHERE `userid` = ? ORDER BY `at`, `thing`', [$userid]), 'at', 'thing'));
}

/** What has been written down of a telling, by chapter: [n => [sentence...]]. Letters answered late still go with their chapter. */
function saga_journal(int $userid, int $run): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `chapter`, `text` FROM `v4_saga_log` WHERE `userid` = ? AND `run` = ? ORDER BY `chapter`, `id` LIMIT 400', [$userid, $run]) as $r) {
        $out[(int)$r['chapter']][] = $r['text'];
    }
    return $out;
}

/** Of the players who have come to a turning, how many went which way: "Of 23 people who have stood here, 4 did as you did." Or ''. */
function saga_crowd(array $does): string
{
    global $db;
    foreach ($does as [$key, $sign, $value]) {
        if ($sign !== '=' || in_array($key, ['heat', 'cool', 'jail', 'hosp', 'cash', 'thing'], true)) {
            continue;
        }
        $by = array_map('intval', array_column($db->all('SELECT `value`, COUNT(*) AS `n` FROM `v4_saga_marks` WHERE `mark` = ? GROUP BY `value`', [$key]), 'n', 'value'));
        $others = ($by[$value] ?? 1) - 1;
        $all = array_sum($by) - 1;
        return $all < MCC_SAGA_CROWD ? '' : 'Of ' . number_format($all) . ' others who have stood here, ' . ($others === 0 ? 'nobody' : number_format($others)) . ' did the same.';
    }
    return '';
}

/** The line on a profile: how far they have been and how it ended, with the things they have brought back. One query. */
function saga_profile(int $userid): string
{
    $things = array_keys(saga_things($userid));
    if (!$things) {
        return '';
    }
    $all = saga_file_things();
    $out = '';
    foreach ($things as $t) {
        if (isset($all[$t])) {
            $out .= "<span role='img' title='" . e($all[$t][0]) . "' aria-label='" . e($all[$t][0]) . "'>" . saga_thing_svg($t, 34) . '</span>';
        }
    }
    return "<div class='profile-saga' style='display:flex;flex-wrap:wrap;gap:6px;margin:12px 0'>{$out}</div>";
}

/** The long story on the home page: where it stands and what is next. One query, and none for somebody still on the first ten chapters. */
function saga_home(array $ir): string
{
    global $db;
    $id = (int)$ir['userid'];
    $r = $db->row('SELECT `s`.`finished` AS `ready`, `g`.`chapter`, `g`.`node`, `g`.`finished`,
        (SELECT COUNT(*) FROM `v4_saga_post` WHERE `userid` = ? AND `told` = 0 AND `at` <= ?) AS `ring`, (SELECT COUNT(*) FROM `v4_saga_post` WHERE `userid` = ? AND `seen` = 0 AND `at` <= ?) AS `unread`
        FROM `v4_story` AS `s` LEFT JOIN `v4_saga` AS `g` ON `g`.`userid` = `s`.`userid` WHERE `s`.`userid` = ?', [$id, time(), $id, time(), $id]);
    if ($r === null || (int)$r['ready'] === 0) {
        return '';
    }
    $_SESSION['saga'] = 1;                                     // from now on it has a place in the menu
    if ((int)$r['ring'] > 0) {
        saga_ring($id);
    }
    $mail = (int)$r['unread'] > 0 ? "<a class='btn ghost' style='margin-top:14px' href='saga.php?v=post'>" . ((int)$r['unread'] === 1 ? 'A letter has come' : (int)$r['unread'] . ' letters have come') . '</a> ' : '';
    if ((int)$r['finished'] > 0) {
        return $mail === '' ? '' : "<section class='box'><h4>Something under the door</h4>{$mail}</section>";
    }
    $head = saga_head(max(1, (int)$r['chapter']));
    $open = (int)$ir['level'] >= $head['level'];
    if (!$open && $mail === '') {
        return '';                                             // nothing to do about it today, so nothing is said
    }
    return "<section class='box'><small>The Fourth Column, chapter {$head['n']} of " . MCC_SAGA_LAST . "</small><h4 style='margin:2px 0 6px'>" . saga_words($head['title']) . '</h4><p>' . ($open ? saga_words($head['is']) : "It goes on at level {$head['level']}.") . "</p>{$mail}"
        . ($open ? "<a class='btn' style='margin-top:14px' href='saga.php'>" . ((string)$r['node'] === 'start' || $r['node'] === null ? 'Open it' : 'Go on') . '</a>' : '') . '</section>';
}

require_once dirname(__DIR__) . '/saga/pictures.php';
