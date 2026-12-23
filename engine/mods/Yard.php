<?php
declare(strict_types=1);

/**
 * LMCodes: Blackmoor, the place. Inside.php is what a prisoner does with nerve; this is who is there, and what they remember.
 *
 * THE PEOPLE. Eight prisoners who are never going home and four guards (engine/yard/folk.php). Each has an opinion of a player from
 * -100 to 100, one thing they last remember them doing, and something they want, told in steps over many sentences: at most one step
 * with a person in a sentence, and MCC_YARD_TALKS in all. Finishing one leaves a keepsake in the cell.
 *
 * THREE TABLES that do not get on: the Window Table, the Steam and the Choir. Dinner comes once a sentence, and again every
 * MCC_YARD_DINNER of a long one. Where a player sits is noticed by the other two. Four of the last six dinners at one table is a place
 * there, and each gives something small. A table that thinks badly enough of somebody leans on them, until it is stood up to.
 *
 * THE BELL goes every MCC_YARD_BELL, worked out from the clock, so there is something to do in a stay of ten minutes and nothing to
 * wait for in one of two hours. At each bell a player goes to one of four places and one of the scenes in engine/yard/scenes.php
 * happens there. Which are on offer depends on who the player is and which bell it is, not on luck at the moment of pressing.
 *
 * THE GUARDS' ROUNDS are the same every hour for a week, Monday to Monday: six bells, five posts, four guards, so one post is always
 * empty. A player learns a post by being at it. That is what the trade in YardTrade.php turns on, and the jobs in YardTogether.php.
 *
 * WHAT IT IS WORTH. Nothing outside. Scenes, trade, games and jobs move smokes, all of it under the 40 a day of inside_smokes(), and
 * smokes buy small things and never money. No experience, no shorter sentence: only the laundry (Inside.php) and a breakout do that.
 * Nothing here makes a sentence longer. tools/dev/yard_sim.php plays it and prints what a day comes to.
 *
 * Everything a prisoner does goes through yard_do(): their rows in v4_inside, users and v4_yard are held in that order, and the page
 * sends the turn it was drawn with, which inside_do() shares, so that a press that arrives twice does nothing the second time.
 */
const MCC_YARD_BELL = 600;                 // seconds between bells
const MCC_YARD_DINNER = 7200;              // between dinners in one sentence
const MCC_YARD_TALKS = 2;                  // steps with people, a sentence
const MCC_YARD_SEEN = 38;                  // scenes remembered, so that none comes round soon
const MCC_YARD_TIERS = [[-15, 8, 18, 30, 42], [-15, 10, 25]];      // what a prisoner, and a guard, must think of you before each step
const MCC_YARD_CROWDS = [                  // name, where they are found, what a place at the table is worth, who they are
    'window' => ['The Window Table', 'library', 'Guards search you less: 10 points off.', 'The old hands. Quiet, clean, and very hard to surprise.'],
    'steam' => ['The Steam', 'laundry', 'You pay a smoke less for each thing at the hatch, and hear what it will cost next.', 'The laundry. Loud, warm, and in charge of the trade.'],
    'choir' => ['The Choir', 'pen', 'You are told who will be on at the next bell.', 'They sing. While they sing, things move.'],
];
const MCC_YARD_FEUD = ['window' => ['steam' => -2, 'choir' => -2], 'steam' => ['choir' => -4, 'window' => -1], 'choir' => ['steam' => -4, 'window' => -1]];    // what sitting with one costs you with the others
const MCC_YARD_LEAN = [-25, 35, 4];        // a table that thinks this of you leans on you; how often it does, when you come in; smokes to be let alone
const MCC_YARD_PLACES = ['yard' => 'The yard', 'laundry' => 'The laundry', 'library' => 'The library', 'pen' => 'The exercise pen'];
const MCC_YARD_POSTS = ['yard', 'laundry', 'library', 'pen', 'gate'];
/** What can be bought for a cell: smokes, name, what it is, what it does. Keepsakes are added as 'k_' and the name of whoever they are from. */
const MCC_YARD_THINGS = [
    'poster' => [6, 'A poster', 'To look at. Also to look behind.', 'A search of your cell almost never finds the brick.'],
    'brick' => [8, 'A loose brick', 'It took nine nights and a spoon that nobody has missed.', 'Four things keep behind it when you go home. Pockets are emptied at the gate.'],
    'mirror' => [7, 'A bit of mirror', 'On a stick, round the edge of the door.', 'Shows who has the gate, at every bell of the hour.'],
    'kettle' => [10, 'A kettle', 'It is a tin, two razor blades and a great deal of trust.', 'One more nerve at the start of a sentence of half an hour or longer.'],
    'shelf' => [5, 'A shelf', 'Level, if you stand where you are standing.', 'Keepsakes go on it instead of the floor.'],
    'lamp' => [8, 'A lamp with a shade', 'The shade is a hat. It was a good hat.', 'Light to read by. That is all, and it is a good deal.'],
];
const MCC_YARD_POSTERS = ['sea' => 'The sea', 'horse' => 'A racehorse', 'train' => 'The Night Mail'];
const MCC_YARD_FOUND = ['bare' => 30, 'poster' => 6];      // how often the brick is found when you come in, in 100

function yard_words(string $of): array
{
    return once("yard_{$of}", fn (): array => require dirname(__DIR__) . "/yard/{$of}.php");
}

function yard_person(string $who): ?array
{
    return yard_words('folk')[$who] ?? null;
}

// ---- the clock

function yard_bell(?int $now = null): int
{
    return intdiv($now ?? time(), MCC_YARD_BELL);
}

/** The Monday-to-Monday week a bell belongs to, as a number. */
function yard_week(int $bell): int
{
    return intdiv($bell * MCC_YARD_BELL - 4 * 86400, 7 * 86400);
}

/** The rounds for a week: for each of the hour's six bells, post => guard, and one post that has nobody. */
function yard_rounds(int $week): array
{
    return once("yard_rounds_{$week}", function () use ($week): array {
        $r = art_random($week * 97 + 5);
        $out = [];
        for ($slot = 0; $slot < 6; $slot++) {
            $on = ['ferrule', 'oddy', 'prewett', 'colley', ''];
            for ($i = 4; $i > 0; $i--) {
                $j = $r(0, $i);
                [$on[$i], $on[$j]] = [$on[$j], $on[$i]];
            }
            $out[] = array_combine(MCC_YARD_POSTS, $on);
        }
        return $out;
    });
}

/** Who is on at a post at a bell, or '' for nobody. */
function yard_guard(int $bell, string $post): string
{
    return yard_rounds(yard_week($bell))[$bell % 6][$post];
}

/** The bit in v4_yard.known that stands for a post at one of the hour's bells. */
function yard_bit(int $bell, string $post): int
{
    return 1 << ($bell % 6 * 5 + (int)array_search($post, MCC_YARD_POSTS, true));
}

function yard_knows(array $y, int $bell, string $post): bool
{
    return (int)$y['week'] === yard_week($bell) && ((int)$y['known'] & yard_bit($bell, $post)) > 0;
}

/** Learn a post at a bell. Last week's notes are no use this week. */
function yard_learn(array &$y, int $bell, string $post): void
{
    if ((int)$y['week'] !== yard_week($bell)) {
        [$y['week'], $y['known']] = [yard_week($bell), 0];
    }
    $y['known'] = (int)$y['known'] | yard_bit($bell, $post);
}

// ---- the row

const MCC_YARD_JSON = ['folk', 'cell', 'goods', 'note'];

function yard_blank(int $userid): array
{
    return ['userid' => $userid, 'scene' => '', 'seen' => '', 'sat' => '', 'trouble' => '', 'mouse' => '', 'folk' => [], 'cell' => [], 'goods' => [], 'note' => []]
        + array_fill_keys(['sentence', 'bell', 'at_bell', 'week', 'known', 'c_window', 'c_steam', 'c_choir', 'dined', 'dined_in', 'talks', 'minder', 'crumbs', 'bought_bell', 'sold_bell', 'scenes', 'sold', 'stood', 'springing', 'rest_until', 'sprung'], 0);
}

/** A row out of the database, with lists as lists; or somebody who has never been in. */
function yard_row(int $userid, bool $lock = false): array
{
    global $db;
    if ($lock) {
        $db->run('INSERT INTO `v4_yard` (`userid`) VALUES (?) ON DUPLICATE KEY UPDATE `userid` = VALUES(`userid`)', [$userid]);
    }
    $r = $db->row('SELECT * FROM `v4_yard` WHERE `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$userid]);
    if ($r === null) {
        return yard_blank($userid);
    }
    foreach ($r as $k => $v) {
        $r[$k] = in_array($k, MCC_YARD_JSON, true) ? (json_decode((string)$v, true) ?: []) : (in_array($k, ['scene', 'seen', 'sat', 'trouble', 'mouse'], true) ? (string)$v : (int)$v);
    }
    return $r;
}

function yard_save(array $y, array $was): void
{
    global $db;
    $set = [];
    foreach ($was as $k => $v) {
        if ($y[$k] !== $v) {
            $set[$k] = in_array($k, MCC_YARD_JSON, true) ? json_encode($y[$k]) : $y[$k];
        }
    }
    if ($set) {
        $db->run('UPDATE `v4_yard` SET `' . implode('` = ?, `', array_keys($set)) . '` = ? WHERE `userid` = ?', [...array_values($set), (int)$y['userid']]);
    }
}

/** Both of a player's rows, held and brought up to date with the sentence that they are serving: [inside, yard]. */
function yard_open(int $userid): array
{
    $p = $pw = inside_open($userid);
    $y = $yw = yard_row($userid, true);
    if ((int)$p['jail'] > 0 && $y['sentence'] !== (int)$p['sentences']) {
        yard_arrive($p, $y);
        inside_save($p, $pw);
        yard_save($y, $yw);
    }
    return [$p, $y];
}

function yard_look(int $userid): array
{
    global $db;
    return $db->transaction(fn (): array => yard_open($userid));
}

/** A new sentence: pockets turned out, the cell gone over, and whoever has a reason to look up when the door opens. */
function yard_arrive(array &$p, array &$y): void
{
    $first = $y['sentence'] === 0;
    $words = yard_words('words');
    $y['sentence'] = (int)$p['sentences'];
    $y['talks'] = $y['minder'] = $y['dined'] = 0;
    $y['scene'] = '';
    $y['trouble'] = '';
    $note = [$first ? $words['arrive']['first'] : $words['arrive']['again'][(int)$p['sentences'] % count($words['arrive']['again'])]];
    foreach ($y['folk'] as $who => $f) {
        if (($f['o'] ?? 0) > 0 && $f['o'] <= time()) {
            unset($y['folk'][$who]['o']);
            $note[] = yard_person($who)['back'];
        }
    }
    if ($y['goods']) {                                              // what was in a pocket went into an envelope, and the envelope went home with somebody
        if (!isset($y['cell']['brick'])) {
            $y['goods'] = [];
        } elseif (random_int(1, 100) <= MCC_YARD_FOUND[isset($y['cell']['poster']) ? 'poster' : 'bare']) {
            $y['goods'] = [];
            $note[] = 'They have been over your cell. The brick is back in its place, and there is nothing behind it but a receipt from Mr Colley.';
        }
    }
    if ($y['mouse'] !== '' && $y['mouse'] !== '?') {
        $note[] = $y['mouse'] . ' ' . $words['mouse'][random_int(0, count($words['mouse']) - 1)];
    } elseif ($y['crumbs'] >= 3) {
        $y['mouse'] = '?';
    }
    if (isset($y['cell']['kettle']) && (int)$p['jail'] >= 30 && (int)$p['filled_at'] >= time() - 5) {
        $p['nerve']++;
    }
    foreach (array_keys(MCC_YARD_CROWDS) as $c) {
        if ($y["c_{$c}"] <= MCC_YARD_LEAN[0] && $y['trouble'] === '' && random_int(1, 100) <= MCC_YARD_LEAN[1]) {
            $y['trouble'] = $c;
        }
    }
    $talk = array_filter($y['folk'], fn (array $f, string $who): bool => ($f['m'] ?? '') !== '' && !isset($f['o']) && yard_person($who) !== null, ARRAY_FILTER_USE_BOTH);
    if ($talk) {                                                    // the one who feels most about it says something
        uasort($talk, fn (array $a, array $b): int => abs($b['s'] ?? 0) + 40 * ($b['n'] ?? 0) <=> abs($a['s'] ?? 0) + 40 * ($a['n'] ?? 0));
        $who = array_key_first($talk);
        $note[] = [$who, yard_remembers($who, $talk[$who])];
    }
    $y['note'] = $note;
    yard_learn($y, yard_bell(), 'gate');                            // whoever took your laces
}

// ---- what people think

/** What somebody last remembers a player doing, as "you ...", or ''. */
function yard_memory(array $f): string
{
    $m = explode('.', (string)($f['m'] ?? ''));
    return match ($m[0]) {
        's' => (string)(yard_words('scenes')[$m[1] ?? ''][3][(int)($m[2] ?? 0)][7] ?? ''),
        'f' => (string)(yard_words('first')['who'][$m[1] ?? '']['ways'][(int)($m[2] ?? 0)][2] ?? ''),
        'a' => (string)(yard_person($m[1] ?? '')['arc'][(int)($m[2] ?? 0)][1 + (int)($m[3] ?? 0)][4] ?? ''),
        'b' => ['clean' => 'got them out over the wall', 'loud' => 'got them out with every bell ringing', 'door' => 'were in it when somebody held the door', 'left' => 'left them sitting on a bucket', 'stayed' => 'had the gate open for them', 'wrong' => 'came for them and took somebody else', 'caught' => 'came for them, and were caught'][$m[1] ?? ''] ?? '',
        default => '',
    };
}

/** The same in the first person of whoever it is, with how they feel about it. */
function yard_remembers(string $who, array $f): string
{
    $p = yard_person($who);
    $did = yard_memory($f);
    $s = (int)($f['s'] ?? 0);
    if ($did === '') {
        return '';
    }
    if (str_starts_with((string)$f['m'], 'b.')) {
        $did = str_replace(' them', ' ' . $p['he'][1], $did);
    }
    return ($s >= 30 ? "{$p['name']} makes room on the bench. " : ($s >= 8 ? "{$p['name']} nods to you. " : ($s <= -12 ? "{$p['name']} looks at you, and goes on looking. " : "{$p['name']} looks up. "))) . ucfirst($p['he'][0]) . ' ' . ($p['he'][0] === 'they' ? 'remember' : 'remembers') . " that you {$did}.";
}

function yard_likes(int $s): string
{
    return match (true) { $s >= 50 => 'would do time for you', $s >= 28 => 'is a friend', $s >= 10 => 'is glad to see you', $s >= -9 => 'has no opinion of you', $s >= -25 => 'has cooled towards you', default => 'would like you to trip' };
}

function yard_likes_crowd(int $s): string
{
    return match (true) { $s >= 40 => 'You are one of theirs.', $s >= 15 => 'They move up for you.', $s >= -9 => 'They let you by.', $s > MCC_YARD_LEAN[0] => 'They stop talking when you pass.', default => 'They are waiting for you to be by yourself.' };
}

/** The table a player has a place at: four of their last six dinners. '' for none. */
function yard_seat(array $y): string
{
    foreach (['window' => 'w', 'steam' => 's', 'choir' => 'c'] as $c => $letter) {
        if (substr_count(substr($y['sat'], -6), $letter) >= 4) {
            return $c;
        }
    }
    return '';
}

function yard_out(array $y, string $who): bool
{
    return ($y['folk'][$who]['o'] ?? 0) > time();
}

function yard_feel(array &$y, string $who, int $by, string $memory = ''): void
{
    $f = $y['folk'][$who] ?? [];
    $f['s'] = max(-100, min(100, (int)($f['s'] ?? 0) + $by));
    if ($memory !== '') {
        $f['m'] = $memory;
        $f['n'] = $y['sentence'];
    }
    $y['folk'][$who] = $f;
}

// ---- what things do

/** The small writing of engine/yard/, read: [['sm', '', 2], ['p', 'tick', 8], ...]. */
function yard_fx(string $fx): array
{
    preg_match_all('/\b(sm|nv|ht|hp|wl|cr|kn|g|p|c|tb)(?::([a-z]+))?([+-]\d+)?/', $fx, $m, PREG_SET_ORDER);
    return array_map(fn (array $x): array => [$x[1], $x[2] ?? '', (int)($x[3] ?? 0)], $m);
}

/** Why a cost cannot be met, or null. Only what is taken by a choice that is certain is asked about here. */
function yard_short(array $p, array $y, string $fx): ?string
{
    foreach (yard_fx($fx) as [$k, $of, $n]) {
        if ($k === 'sm' && $n < 0 && (int)$p['smokes'] < -$n) {
            return 'That takes ' . -$n . (-$n === 1 ? ' smoke' : ' smokes') . ". You have {$p['smokes']}.";
        }
        if ($k === 'nv' && $n < 0 && (int)$p['nerve'] < -$n) {
            return 'That takes ' . -$n . " nerve. You have {$p['nerve']}.";
        }
        if ($k === 'g' && $n < 0 && ($y['goods'][$of] ?? 0) < -$n) {
            return "You have no {$of} on you. The hatch in the yard sells it.";
        }
    }
    return null;
}

/** Do what the small writing says. Returns ['gains' => for the outcome's list, 'say' => words for what the list has no place for]. */
function yard_apply(array &$p, array &$y, string $fx, string $memory = '', array $about = []): array
{
    global $db;
    $gains = [];
    $say = [];
    $smokes = 0;
    foreach (yard_fx($fx) as [$k, $of, $n]) {
        if ($n === 0 && $k !== 'tb') {
            continue;
        }
        switch ($k) {
            case 'sm':
                if ($n > 0) {
                    $got = inside_smokes($p, $n);
                    $smokes += $got;
                    $got < $n ? $say[] = 'You have had all the smokes that a day allows.' : null;
                } else {
                    $lost = min((int)$p['smokes'], -$n);
                    $p['smokes'] -= $lost;
                    $smokes -= $lost;
                }
                break;
            case 'nv': $p['nerve'] = max(0, min(250, (int)$p['nerve'] + $n)); break;
            case 'ht':
                $was = (int)$p['heat'];
                $p['heat'] = max(0, min(MCC_INSIDE_HEAT_MAX, $was + $n));
                $p['heat'] !== $was ? $say[] = $n > 0 ? 'The heat goes up.' : 'The heat goes down.' : null;
                break;
            case 'hp': case 'wl':
                $bar = $k === 'hp' ? 'hp' : 'will';
                $u = $db->row("SELECT `{$bar}` AS `now`, `max{$bar}` AS `max` FROM `users` WHERE `userid` = ?", [(int)$y['userid']]);
                $to = max(min(1, (int)$u['now']), min(max((int)$u['now'], (int)$u['max']), (int)$u['now'] + (int)round((int)$u['max'] * $n / 100)));        // never the last of it, and never more than full
                if ($to !== (int)$u['now']) {
                    $db->exec("UPDATE `users` SET `{$bar}` = ? WHERE `userid` = ?", [$to, (int)$y['userid']]);
                    $gains[$bar] = ($gains[$bar] ?? 0) + $to - (int)$u['now'];
                }
                break;
            case 'cr': $y['crumbs'] = min(9, $y['crumbs'] + $n); $say[] = 'You put a few crumbs by.'; break;
            case 'kn':
                $bell = yard_bell();
                for ($i = 0, $new = 0; $i < 30 && $new < $n; $i++) {           // the next posts you did not know, soonest first
                    [$b, $post] = [$bell + intdiv($i, 5), MCC_YARD_POSTS[$i % 5]];
                    if (yard_week($b) === yard_week($bell) && !yard_knows($y, $b, $post)) {
                        yard_learn($y, $b, $post);
                        $new++;
                    }
                }
                $new > 0 ? $say[] = $new === 1 ? 'You know one more of the guards\' posts.' : "You know {$new} more of the guards' posts." : null;
                break;
            case 'g':
                if ($n > 0) {
                    $n = min($n, yard_room($y));
                    $say[] = $n > 0 ? 'In your pocket: ' . $of . ($n > 1 ? ", {$n} of them" : '') . '.' : 'You had no pocket left to put it in.';
                }
                $y['goods'][$of] = max(0, ($y['goods'][$of] ?? 0) + $n);
                $y['goods'] = array_filter($y['goods']);
                break;
            case 'p': yard_feel($y, $of, $n, $about === [] || in_array($of, $about, true) ? $memory : ''); break;
            case 'c': $y["c_{$of}"] = max(-100, min(100, $y["c_{$of}"] + $n)); break;
            case 'tb': $y['trouble'] = $of; break;
        }
    }
    if ($smokes !== 0) {
        array_unshift($say, $smokes > 0 ? "<b class='sm'>+{$smokes} " . ($smokes === 1 ? 'smoke' : 'smokes') . '</b>' : "<b class='sm down'>&minus;" . -$smokes . ' ' . ($smokes === -1 ? 'smoke' : 'smokes') . '</b>');
    }
    return ['gains' => $gains, 'say' => $say];
}

/** The card for something that happened, from yard_apply()'s answer. $title and $text are plain words. */
function yard_card(string $tone, string $title, string $text, array $did): string
{
    return play_outcome($tone, e($title), e($text) . ($did['say'] ? "</p><p class='did'>" . implode(' ', $did['say']) : ''), $did['gains']);
}

// ---- doing things

/**
 * Do one thing inside. $work gets both rows by reference and returns an outcome card, or a plain sentence when it cannot be done, in
 * which case nothing is kept. Whoever is out already is told so.
 */
function yard_do(int $userid, int $turn, callable $work): string
{
    global $db;
    $no = '';
    $out = '';
    $db->attempt(function () use ($userid, $turn, $work, &$no, &$out): bool {
        $no = $out = '';
        [$p, $y] = yard_open($userid);
        $pw = $p;
        $yw = $y;
        if ((int)$p['jail'] <= 0) {
            $out = play_outcome('info', 'You are already out', 'There is nothing here for you now.');
            return true;
        }
        if ((int)$p['turn'] !== $turn) {
            $out = play_outcome('info', 'Already done', 'That had already happened. This is how things stand now.');
            return true;
        }
        $said = $work($p, $y);
        if ($said !== '' && !str_starts_with($said, '<section')) {
            $no = $said;
            return false;
        }
        $p['turn']++;
        inside_save($p, $pw);
        yard_save($y, $yw);
        $out = $said;
        return true;
    });
    return $no !== '' ? play_outcome('info', 'Not now', e($no)) : $out;
}

/** The scene on offer at each place at a bell: place => scene key. Always the same for the same player and bell. */
function yard_deal(array $y, int $bell): array
{
    $r = art_random((int)crc32("{$y['userid']}.{$bell}") % 1000003);
    $seen = $y['seen'] === '' ? [] : explode(' ', $y['seen']);
    $busy = [];
    $out = [];
    $places = array_keys(MCC_YARD_PLACES);
    for ($i = 0, $from = $bell % 4; $i < 4; $i++) {                 // whoever is wanted in two places is in the first; so the first is a different one each time
        $place = $places[($from + $i) % 4];
        $guard = yard_guard($bell, $place);
        $may = $spare = [];
        foreach (yard_words('scenes') as $key => $s) {
            if ($s[0] !== $place || array_filter($s[1], fn (string $w): bool => yard_person($w)['crowd'] === '' ? $w !== $guard : yard_out($y, $w))) {
                continue;
            }
            $clash = (bool)array_intersect($s[1], $busy);
            $old = array_search($key, $seen, true);
            $clash || $old !== false ? $spare[$key] = ($clash ? 100 : 0) + (int)$old : $may[] = $key;
        }
        if (!$may) {
            asort($spare);                                          // everything has been seen lately: the one that was seen longest ago
            $may = [array_key_first($spare)];
        }
        $out[$place] = $may[$r(0, count($may) - 1)];
        $busy = [...$busy, ...yard_words('scenes')[$out[$place]][1]];
    }
    return $out;
}

/** Who else is standing about at each place, for the pictures: the ones no scene wants go where they like to be. */
function yard_about(array $y, int $bell, array $deal): array
{
    $r = art_random($bell * 31 + 7);
    $like = ['halfpenny' => 'library', 'vetch' => 'yard', 'marlow' => 'yard', 'gussie' => 'laundry', 'tick' => 'laundry', 'deacon' => 'library', 'fisk' => 'pen', 'pellet' => 'pen'];
    $out = array_map(fn (string $key): array => array_values(array_filter(yard_words('scenes')[$key][1], fn (string $w): bool => yard_person($w)['crowd'] !== '')), $deal);
    foreach ($like as $who => $place) {
        $go = $r(0, 9) < 6 ? $place : array_keys(MCC_YARD_PLACES)[$r(0, 3)];
        if (!yard_out($y, $who) && !in_array($who, array_merge(...array_values($out)), true) && count($out[$go]) < 4) {
            $out[$go][] = $who;
        }
    }
    return $out;
}

/** The odds of a way of taking a scene: [in 100, what moved it, in words]. */
function yard_odds(array $y, array $way): array
{
    $by = $way[2] !== '' ? max(-12, min(12, intdiv((int)($y['folk'][$way[2]]['s'] ?? 0), 4))) : 0;
    return [max(5, min(95, $way[1] + $by)), $by === 0 ? '' : ($by > 0 ? "+{$by}" : "&minus;" . -$by) . ': ' . e(yard_person($way[2])['name']) . ($by > 0 ? ' is on your side' : ' is not on your side')];
}

/** Go to one of the four places for this bell. */
function yard_go(array &$p, array &$y, string $place): string
{
    $bell = yard_bell();
    if (!isset(MCC_YARD_PLACES[$place])) {
        return 'There is no such place on this side of the wall.';
    }
    if ($y['bell'] >= $bell || $y['at_bell'] === $bell) {
        return 'You have been somewhere this bell. Wait for the next one.';
    }
    $y['scene'] = yard_deal($y, $bell)[$place];
    $y['at_bell'] = $bell;
    yard_learn($y, $bell, $place);
    if ($y['trouble'] !== '' && (int)$p['smokes'] > 0) {
        $p['smokes']--;
        $y['note'] = ['Two of ' . lcfirst(MCC_YARD_CROWDS[$y['trouble']][0]) . ' stopped you on the stairs and took a smoke.'];
    } else {
        $y['note'] = [];
    }
    return '';
}

/** Take the scene that you are in one of its ways. */
function yard_take(array &$p, array &$y, string $key, int $n): string
{
    $s = yard_words('scenes')[$key] ?? null;
    $way = $s[3][$n] ?? null;
    if ($key === '' || $y['scene'] !== $key || $way === null) {
        return 'That moment has gone by.';
    }
    if ($way[1] === 0 && ($no = yard_short($p, $y, $way[4])) !== null) {
        return $no;
    }
    $won = $way[1] === 0 || random_int(1, 100) <= yard_odds($y, $way)[0];
    $did = yard_apply($p, $y, $won ? $way[4] : $way[6], "s.{$key}.{$n}", $s[1]);
    $y['bell'] = $y['at_bell'];
    $y['scene'] = '';
    $y['seen'] = implode(' ', array_slice([...array_filter(explode(' ', $y['seen']), fn (string $k): bool => $k !== '' && $k !== $key), $key], -MCC_YARD_SEEN));
    $y['scenes']++;
    return yard_card($won ? 'win' : 'lose', $won ? $way[0] : 'It did not go like that', $won ? $way[3] : $way[5], $did);
}

// ---- dinner

/** What each table has going this evening: crowd => [words, small writing]. It turns over every two hours, and is the same for everybody. */
function yard_tonight(int $bell): array
{
    $r = art_random(intdiv($bell, 12) * 53 + 11);
    $all = yard_words('words')['tonight'];
    $out = [];
    foreach (array_keys(MCC_YARD_CROWDS) as $c) {
        $i = $r(0, count($all) - 1);
        $out[$c] = $all[$i];
        array_splice($all, $i, 1);
    }
    return $out;
}

function yard_hungry(array $y, ?int $now = null): bool
{
    return $y['dined_in'] !== $y['sentence'] || $y['dined'] <= ($now ?? time()) - MCC_YARD_DINNER;
}

/** Sit down to eat at one of the three tables, or by yourself. */
function yard_dine(array &$p, array &$y, string $table): string
{
    if ($table !== 'alone' && !isset(MCC_YARD_CROWDS[$table])) {
        return 'There is no such table.';
    }
    if (!yard_hungry($y)) {
        return 'You have eaten. They will ring when there is more.';
    }
    if ($y['trouble'] === $table) {
        return 'There is a boot on every chair at that table. Settle it with them first.';
    }
    $last = substr($y['sat'], -1);
    $had = yard_seat($y);
    $y['dined'] = time();
    $y['dined_in'] = $y['sentence'];
    $lines = yard_words('words')['dinner'][$table];
    $line = $lines[(int)((crc32((string)$y['userid']) + $y['sentence'] * 5 + intdiv(time(), MCC_YARD_DINNER)) % count($lines))];
    if ($table === 'alone') {
        $y['sat'] = substr($y['sat'] . 'a', -8);
        return yard_card('info', 'A table to yourself', $line, yard_apply($p, $y, 'cr+1'));
    }
    [$what, $fx] = yard_tonight(yard_bell())[$table];
    $did = yard_apply($p, $y, trim("{$fx} c:{$table}+5"));
    foreach (MCC_YARD_FEUD[$table] as $c => $by) {
        $y["c_{$c}"] = max(-100, $y["c_{$c}"] + $by);
    }
    foreach (yard_words('folk') as $who => $f) {
        if ($f['crowd'] === $table && !yard_out($y, $who)) {
            yard_feel($y, $who, 2);
        }
    }
    $y['sat'] = substr($y['sat'] . $table[0], -8);
    $back = $last === $table[0] ? ' Your place from last time had been kept.' : ($last !== '' && $last !== 'a' ? ' They saw where you sat last time, and one of them mentions it.' : '');
    $seat = yard_seat($y) === $table && $had !== $table ? ' When you get up, somebody says "See you tomorrow", as if it were settled. You have a place at this table.' : '';
    return yard_card('win', 'Dinner with ' . lcfirst(MCC_YARD_CROWDS[$table][0]), $line . $back . $seat, $did);
}

/** Get a table that is leaning on you to stop: with smokes, or by standing up to them. */
function yard_answer(array &$p, array &$y, string $how): string
{
    $c = $y['trouble'];
    if ($c === '') {
        return 'Nobody is leaning on you.';
    }
    $name = MCC_YARD_CROWDS[$c][0];
    if ($how === 'pay') {
        if ((int)$p['smokes'] < MCC_YARD_LEAN[2]) {
            return 'They want ' . MCC_YARD_LEAN[2] . " smokes. You have {$p['smokes']}.";
        }
        $p['smokes'] -= MCC_YARD_LEAN[2];
        $y['trouble'] = '';
        $y["c_{$c}"] = max($y["c_{$c}"], MCC_YARD_LEAN[0] + 6);
        return yard_card('info', 'That is all it was about', 'They count them, and one of them brushes down your shoulders. You are an old friend, it turns out. ' . $name . ' will let you be for now.', yard_apply($p, $y, ''));
    }
    if ($how !== 'stand') {
        return 'Say how you mean to answer them.';
    }
    if ((int)$p['nerve'] < 2) {
        return "That takes 2 nerve. You have {$p['nerve']}.";
    }
    $p['nerve'] -= 2;
    if (random_int(1, 100) <= yard_stand_odds($y)) {
        $y['trouble'] = '';
        return yard_card('win', 'You do not move', 'It goes on for about as long as it takes to boil an egg. Then the biggest of them says that he has left something on the stove. Everybody saw it.', yard_apply($p, $y, "c:{$c}+14 c:window+2"));
    }
    return yard_card('lose', 'You do not move, and then you do', 'You were moved. But it took three of them, and you can hear them discussing it.', yard_apply($p, $y, "hp-12 c:{$c}+5"));
}

/** Better for everybody at the other two tables who would come and stand behind you. */
function yard_stand_odds(array $y): int
{
    $n = 0;
    foreach (yard_words('folk') as $who => $f) {
        $n += $f['crowd'] !== '' && $f['crowd'] !== $y['trouble'] && ($y['folk'][$who]['s'] ?? 0) >= 10 && !yard_out($y, $who) ? 1 : 0;
    }
    return min(85, 40 + 9 * $n);
}

// ---- what people want

/** How things stand with somebody's story: ['step' => next, 'of' => how many, 'need' => what they must think of you, 'why' => why it is not today, or '']. */
function yard_arc(array $y, string $who): array
{
    $p = yard_person($who);
    $f = $y['folk'][$who] ?? [];
    $step = (int)($f['k'] ?? 0);
    $of = count($p['arc']);
    $need = MCC_YARD_TIERS[$p['crowd'] === '' ? 1 : 0][$step] ?? 101;
    $has = $p['he'][0] === 'they' ? 'have' : 'has';
    $why = match (true) {
        yard_out($y, $who) => ucfirst($p['he'][0]) . ' ' . ($p['he'][0] === 'they' ? 'are' : 'is') . ' not here. Nobody is sure where.',
        $step >= $of => ucfirst($p['he'][0]) . " {$has} told you all of it.",
        ($f['s'] ?? 0) < $need => ucfirst($p['he'][0]) . " {$has} something to say, and not to you yet. Be seen doing right by {$p['he'][1]}.",
        $step > 0 && ($f['ks'] ?? 0) === $y['sentence'] => ucfirst($p['he'][0]) . " {$has} said enough for one sentence.",
        $y['talks'] >= MCC_YARD_TALKS => 'You have done enough listening for one sentence.',
        default => '',
    };
    return ['step' => $step, 'of' => $of, 'need' => $need, 'why' => $why];
}

function yard_talk(array &$p, array &$y, string $who, int $step, int $way): string
{
    $him = yard_person($who);
    if ($him === null) {
        return 'There is nobody of that name on the wing.';
    }
    $arc = yard_arc($y, $who);
    if ($arc['why'] !== '') {
        return $arc['why'];
    }
    $w = $him['arc'][$arc['step']][1 + $way] ?? null;
    if ($step !== $arc['step'] || $w === null) {
        return 'That conversation has moved on.';
    }
    if (($no = yard_short($p, $y, $w[1])) !== null) {
        return $no;
    }
    yard_apply($p, $y, $w[1]);
    $did = yard_apply($p, $y, $w[3], "a.{$who}.{$step}.{$way}", [$who]);
    $y['folk'][$who]['k'] = $step + 1;
    $y['folk'][$who]['ks'] = $y['sentence'];
    $y['talks']++;
    if ($step + 1 === $arc['of']) {
        $y['cell']["k_{$who}"] = $y['sentence'];
        $did['say'][] = 'For your cell: ' . lcfirst($him['keep'][0]) . '.';
    }
    return yard_card($step + 1 === $arc['of'] ? 'jackpot' : 'win', $him['name'], $w[2], $did);
}

// ---- the cell

function yard_kept(array $y): int
{
    return count($y['cell']) + ($y['mouse'] !== '' && $y['mouse'] !== '?' ? 1 : 0);
}

function yard_cell_name(int $n): string
{
    return match (true) { $n === 0 => 'A bunk and a bucket', $n < 3 => 'Slept in', $n < 6 => 'Lived in', $n < 10 => 'Known to be yours', $n < 15 => 'The best cell on the landing', default => 'Home, and do not tell anybody' };
}

function yard_fit(array &$p, array &$y, string $what, string $which): string
{
    $t = MCC_YARD_THINGS[$what] ?? null;
    if ($t === null || ($what === 'poster' && !isset(MCC_YARD_POSTERS[$which]))) {
        return 'Nobody in here can get you one of those.';
    }
    if (isset($y['cell'][$what]) && ($what !== 'poster' || $y['cell'][$what] === $which)) {
        return 'You have one.';
    }
    if ((int)$p['smokes'] < $t[0]) {
        return "That takes {$t[0]} smokes. You have {$p['smokes']}.";
    }
    $p['smokes'] -= $t[0];
    $y['cell'][$what] = $what === 'poster' ? $which : $y['sentence'];
    return yard_card('win', $what === 'poster' ? MCC_YARD_POSTERS[$which] : $t[1], $t[2] . ' ' . $t[3], yard_apply($p, $y, ''));
}

/** Give the mouse a name. It is shown to nobody but the player. */
function yard_christen(array &$y, string $name): string
{
    $name = trim((string)preg_replace('/\s+/', ' ', $name));
    if ($y['mouse'] !== '?') {
        return $y['mouse'] === '' ? 'There is no mouse. Leave some crumbs.' : 'It has a name, and answers to it.';
    }
    if (!preg_match("/^[A-Za-z][A-Za-z .'-]{1,13}$/", $name)) {
        return 'Two to fourteen letters. It has to be able to say it.';
    }
    $y['mouse'] = $name;
    return play_outcome('win', e($name) . ' it is', 'The mouse washes one ear, and thinks about it, and gets into your boot.');
}
