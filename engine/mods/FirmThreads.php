<?php
declare(strict_types=1);

/**
 * LMCodes: what happens between the people of a company, over days. A thread is one matter that runs until it is settled: something is
 * stolen, somebody is hurt, a delegation is on the stairs. A company has one at a time, in st['thread'], and while it runs nothing else
 * comes up, so these take the place of some of the questions in FirmEvents.php and do not come on top of them. They only come to a company
 * that has hired somebody by name and whose owner has looked in lately.
 *
 *   theft       three nights. One way of finding out a day. Everybody tells the truth, except about themselves and about a friend.
 *   union       a delegation wants a rise. An offer a day until you agree, or until they walk out.
 *   accident    whose fault was it? You can find out, and you can say something else. If you do, somebody writes to the ministry.
 *   inspector   three days, and what is written at the end. An inspector is a person: the same one comes back, and remembers.
 *   party       the end of the year, or a day out: what it costs, who you sit beside, and how it went.
 *   poach       another company wants one of yours. It can be a real one (firm_poach() in FirmCrew.php).
 *   quarrel     two people who cannot bear each other, and one of them started it.
 *   word        somebody wants a word. Some twenty of these, in engine/firms/threads.php.
 *
 * Pure, like FirmDay.php: firm_thread_picks() says what can be answered today, firm_thread_do() carries an answer out, firm_thread_night()
 * is what the night brings. What it does to the world outside the company's row is left in st['tell'] for FirmCrew.php to pass on.
 * If nobody answers, a matter closes itself in the dull way, and never by the worst road: a strike needs an owner who says no.
 *
 * Players who work there see the same matter from where they stand (firm_witness(), firm_say_can()) and what they say about it counts.
 */
const MCC_THREAD_SHARE = 58;               // of a hundred things that come up where people have names, this many are these
/** How often each may come, in days since the last, and how likely it is against the others when it can. */
const MCC_THREADS = ['theft' => [40, 10], 'union' => [80, 11], 'accident' => [30, 9], 'inspector' => [45, 10], 'party' => [75, 14], 'poach' => [22, 10], 'quarrel' => [12, 14], 'word' => [2, 30]];
const MCC_THREAD_WAITS = 2;                // days a step waits for an answer
const MCC_STRIKE_DAYS = 6;                 // after this they meet in the middle whatever anybody says
const MCC_UNION_RISE = [3, 8];             // percent they come for, at least and at most

/** Fill in a line: a thread's own names, and anything else given. */
function thread_text(array $f, array $t, string|array $line, array $more = []): string
{
    $line = is_array($line) ? firm_one_of($line, (int)$t['n']) : $line;
    $of = fn (int $id): string => firm_hand($f, $id)['n'] ?? 'somebody who has left';
    $with = $more + ['{a}' => isset($t['who']) && $t['who'] > 0 ? $of($t['who']) : 'Somebody', '{b}' => $t['house'] ?? (isset($t['other']) ? $of($t['other']) : 'somebody'), '{what}' => $t['what'] ?? '', '{i}' => ($f['st']['insp']['n'] ?? 'Somebody')];
    $line = (string)preg_replace_callback('/(^|[.?!] )(\{\w+\})/', fn (array $m): string => $m[1] . ucfirst($with[$m[2]] ?? $m[2]), $line);          // "the Northern Combine" at the start of a sentence
    return strtr($line, $with);
}

/** Give a matter its first page. */
function firm_thread_open(array &$f, string $key, int $day, array $more = []): void
{
    $f['st']['thread'] = $more + ['key' => $key, 'step' => 1, 'day' => $day, 'until' => $day + 1 + MCC_THREAD_WAITS, 'n' => random_int(1, 999999), 'log' => []];
    $f['st']['past'][$key] = $day;
    if (in_array($key, ['theft', 'accident', 'union', 'party'], true)) {
        $f['st']['tell'][] = ['staff', $key];                   // the players who work there hear of it, and can have their say
    }
}

/** Something was found out or done: it stays on the page until the matter closes. */
function thread_log(array &$f, int $day, string $text): string
{
    $f['st']['thread']['log'][] = [$day, $text];
    return $text;
}

/** Close it. */
function firm_thread_shut(array &$f, int $day): void
{
    $f['st']['thread'] = null;
    $f['st']['strike'] = 0;
    $f['st']['event_day'] = $day;
}

/** Everybody here who could be part of something: in today, and not in trouble already. */
function thread_people(array $f, bool $all = false): array
{
    return array_values(array_filter(firm_hands($f), fn (array $h): bool => $all || $h['o'] === 0));
}

/** @param array<string|int, int> $weights */
function thread_draw(array $weights): string|int|null
{
    $weights = array_filter($weights, fn (int $n): bool => $n > 0);
    $n = $weights ? random_int(1, array_sum($weights)) : 0;
    foreach ($weights as $key => $w) {
        if (($n -= $w) <= 0) {
            return $key;
        }
    }
    return null;
}

/** Whether somebody wants a word about this now. */
function thread_word_fits(array $f, array $h, string $key, array $w, int $day): bool
{
    if ($day - (int)($h['q'][$key] ?? -999) < (empty($w['once']) ? 90 : 99999) || $day - (int)($f['st']['words'][$key] ?? -999) < 45) {
        return false;
    }
    $here = $day - $h['d'];
    return match ($w['when']) {
        'pay' => $h['w'] < hand_fair($h, $f['kind'], (int)($f['st']['fore'] ?? 0) === $h['id']) * 0.965, 'more' => $h['g'] - $h['k'] > 15 && $here > 12, 'glad' => $h['m'] >= 66 && $here > 45, 'old' => hand_age($h, $day) >= MCC_HAND_OLD, 'long' => $here > 80 && $h['m'] < 72, 'good' => $h['k'] >= 50 && $here > 20,
        'any' => $here > 6, default => $h['h'] === $w['when'] && $here > 8,
    };
}

/** Something comes up between people, if there is anything to come up. Returns whether it did. */
function firm_thread_start(array &$f, int $day): bool
{
    $in = thread_people($f);
    if (!$in || (int)$f['tended'] < $day - 3 || ($f['kind'] === 'rig' && empty($f['st']['oil']))) {
        return false;
    }
    $words = firm_words('threads');
    $many = count(firm_hands($f)) > 1;
    $mood = firm_hands_mood($f);
    $pairs = $fits = [];
    foreach ($in as $a) {
        foreach ($in as $b) {
            if ($a['id'] < $b['id'] && hands_clash($a, $b) && min($day - $a['d'], $day - $b['d']) > 4) {
                $pairs[] = [$a['id'], $b['id']];
            }
        }
        foreach ($words['word'] as $key => $w) {
            if (thread_word_fits($f, $a, $key, $w, $day)) {
                $fits[] = [$a['id'], $key, $key === 'retire' ? 6 : ($key === 'raise' ? 3 : 1)];
            }
        }
    }
    $fair = array_sum(array_map(fn (array $h): float => $h['w'] / max(1, hand_fair($h, $f['kind'], (int)($f['st']['fore'] ?? 0) === $h['id'])), $in)) / count($in);
    $may = ['theft' => $many && $f['till'] > firm_gross($f) * 0.3, 'union' => $many && $fair < 1.06 && ($mood < 62 || $fair < 1), 'accident' => count($in) > 0, 'inspector' => true, 'party' => $many, 'poach' => (bool)array_filter($in, fn (array $h): bool => $h['k'] >= 52 && $day - $h['d'] > 25), 'quarrel' => (bool)$pairs, 'word' => (bool)$fits];
    $odds = [];
    $december = (int)firm_date($day, 'md') >= 1212 && (int)firm_date($day, 'md') <= 1222;
    foreach (MCC_THREADS as $key => [$rest, $weight]) {
        $since = $day - (int)($f['st']['past'][$key] ?? $day - $rest);
        $odds[$key] = $may[$key] && $since >= ($key === 'party' && $december ? 25 : $rest) ? $weight * ($key === 'party' && $december ? 40 : 1) * ($key === 'union' && $mood < 45 ? 3 : 1) : 0;
    }
    $key = isset($f['st']['next']) ? $f['st']['next'] : thread_draw($odds);
    unset($f['st']['next']);
    if ($key === null || !$may[$key]) {
        return false;
    }
    $one = fn (array $list): mixed => $list[random_int(0, count($list) - 1)];
    switch ($key) {
        case 'theft':
            $w = [0 => 28];
            foreach ($in as $h) {
                $w[$h['id']] = array_filter($h['mem'], fn (array $m): bool => $m[1] === 'forgave') ? 0 : 8 + ($h['h'] === 'cards' ? 26 : 0) + ($h['h'] === 'drink' ? 12 : 0) + ($h['m'] < 35 ? 26 : 0) - ($h['m'] > 75 ? 6 : 0);
            }
            $f['st']['thread'] = null;
            firm_thread_open($f, $key, $day, ['thief' => (int)thread_draw($w), 'what' => $words['lost'][$f['kind']], 'got' => []]);
            firm_event_apply($f, [['till', -7]]);
            break;
        case 'union':
            $speak = $in;
            usort($speak, fn (array $a, array $b): int => $b['l'] + ($b['t'] === 'proud' ? 20 : 0) <=> $a['l'] + ($a['t'] === 'proud' ? 20 : 0));
            $ask = max(MCC_UNION_RISE[0], min(MCC_UNION_RISE[1], (int)round(5 + (55 - $mood) / 9 + (1 - $fair) * 30 + random_int(-1, 1))));
            firm_thread_open($f, $key, $day, ['who' => $speak[0]['id'], 'ask' => $ask, 'floor' => max(1, (int)round($ask * random_int(35, 72) / 100)), 'left' => random_int(3, 4), 'last' => -1, 'used' => []]);
            break;
        case 'accident':
            $h = $one($in);
            $w = ['worn' => max(0, 800 - (int)$f['cond']) + 60, 'tired' => $h['e'] * 6, 'drink' => $h['h'] === 'drink' ? 260 : 0, 'push' => 0];
            $foe = array_values(array_filter($in, fn (array $o): bool => $o['id'] !== $h['id'] && hands_clash($o, $h)));
            $w['push'] = $foe ? 200 : 0;
            $why = thread_draw($w);
            firm_thread_open($f, $key, $day, ['who' => $h['id'], 'why' => $why, 'other' => $why === 'push' ? $one($foe)['id'] : 0, 'got' => []]);
            hand_off($f, $h['id'], random_int(6, 9), 'hurt', $day);
            break;
        case 'inspector':
            $f['st']['insp'] ??= ['n' => $one($words['insp']), 'like' => 0, 'met' => 0];
            $f['st']['insp']['met']++;
            firm_thread_open($f, $key, $day, ['score' => (int)round((int)$f['cond'] / 13) + $f['st']['insp']['like'], 'trouble' => random_int(0, count($words['trouble']) - 1)]);
            break;
        case 'party':
            firm_thread_open($f, $key, $day, ['who' => $one($in)['id'], 'yule' => $december ? 1 : 0]);
            break;
        case 'poach':
            $h = $one(array_values(array_filter($in, fn (array $h): bool => $h['k'] >= 52 && $day - $h['d'] > 25)));
            firm_thread_open($f, $key, $day, ['who' => $h['id'], 'house' => $one($words['house']), 'wage' => (int)round(max($h['w'], hand_fair($h, $f['kind'])) * random_int(108, 122) / 100, -1), 'to' => 0]);
            break;
        case 'quarrel':
            [$a, $b] = $one($pairs);
            [$a, $b] = random_int(0, 1) ? [$a, $b] : [$b, $a];
            [$ha, $hb] = [firm_hand($f, $a), firm_hand($f, $b)];
            firm_thread_open($f, $key, $day, ['who' => $a, 'other' => $b, 'right' => random_int(1, 100) <= 50 + ($ha['t'] === 'hot' ? -20 : 0) + ($hb['t'] === 'hot' ? 20 : 0) ? $a : $b, 'what' => $one($words['about']), 'heard' => 0]);
            break;
        case 'word':
            $pick = $fits[thread_draw(array_map(fn (array $x): int => $x[2], $fits))];
            firm_thread_open($f, $key, $day, ['who' => $pick[0], 'word' => $pick[1]]);
            $f['st']['hands'][hand_at($f, $pick[0])]['q'][$pick[1]] = $day;
            $f['st']['words'][$pick[1]] = $day;
            break;
    }
    return true;
}

/** Everybody's names, for a list to choose from: id => name. */
function thread_names(array $f, array $but = [], bool $all = false): array
{
    $out = [];
    foreach (thread_people($f, $all) as $h) {
        if (!in_array($h['id'], $but, true)) {
            $out[$h['id']] = $h['n'] . ', ' . strtolower(MCC_FIRMS[$f['kind']]['posts'][$h['p']][0]);
        }
    }
    return $out;
}

/** A day more on everybody's wages for each percent. */
function thread_rise(array $f, int $percent): int
{
    return (int)round(array_sum(array_column(firm_hands($f), 'w')) * $percent / 100);
}

/**
 * The matter as the page shows it: ['title', 'text', 'log' => [[day, text]], 'note', 'quiet' => what silence does, 'picks' => key => ['say', 'does' => effects, 'hint' => more in words,
 * 'who' => a list to choose from, 'danger', 'boss' => the owner's to say and not a manager's: the door, a strike, and crime]]. Null when there is none, or when it is about somebody who has gone.
 */
function firm_thread_view(array $f): ?array
{
    $t = $f['st']['thread'] ?? null;
    if ($t === null || !isset((MCC_THREADS + ['caught' => 1, 'strike' => 1])[$t['key']])) {
        return null;
    }
    $w = firm_words('threads');
    $say = fn (string|array $line, array $more = []): string => thread_text($f, $t, $line, $more);
    $o = ['title' => '', 'text' => '', 'log' => $t['log'], 'note' => '', 'quiet' => '', 'picks' => []];
    $done = ($t['done'] ?? 0) > 0;                               // answered today: the rest is for tomorrow
    switch ($t['key']) {
        case 'theft':
            $o['title'] = 'Something is missing';
            $o['text'] = $say($w['theft']);
            $o['note'] = 'Everybody tells the truth, except about themselves and about a friend. You can look into it once a day.';
            $o['quiet'] = 'nothing will come of it, and it will be gone';
            if (!$done && count($t['got']) < 3) {
                $o['picks'] += isset($t['got']['count']) ? [] : ['count' => ['say' => 'Count everything yourself', 'hint' => 'shows which way it went out']];
                $o['picks'] += isset($t['got']['sit']) ? [] : ['sit' => ['say' => 'Sit up in the dark', 'hint' => 'shows a habit of whoever it is']];
                $o['picks'] += ['ask' => ['say' => 'Ask one of them', 'hint' => 'they will tell you about somebody', 'who' => thread_names($f, array_map('intval', array_column($t['got'], 'by')))]];
            }
            $o['picks'] += ['accuse' => ['say' => 'Say who it was', 'hint' => 'if you are right you decide what happens to them. If you are wrong, they and everybody else will remember it', 'who' => thread_names($f, [], true), 'danger' => true],
                'notice' => ['say' => 'Put up a notice: no questions asked', 'does' => [['odds', 45, [['till', 14]], []]], 'hint' => 'the matter is closed either way'], 'police' => ['say' => 'Send for the police', 'does' => [['rep', -20], ['heat', -60], ['all', -4]], 'hint' => 'one time in two they take whoever it was', 'boss' => true]];
            break;
        case 'caught':
            $o['title'] = $say('It was {a}');
            $o['text'] = $say($w['caught']);
            $o['quiet'] = 'they will be gone in the morning';
            $o['picks'] = ['keep' => ['say' => 'Take it out of their wages, and keep them', 'does' => [['till', 8], ['mood', 10, 'forgave'], ['all', 2]]], 'sack' => ['say' => 'Out', 'does' => [['till', 5]], 'hint' => 'they leave today', 'boss' => true], 'law' => ['say' => 'Give them to the police', 'does' => [['till', 5], ['heat', -90], ['all', -5]], 'hint' => 'they leave with a sergeant', 'boss' => true]];
            break;
        case 'union':
            $o['title'] = 'A delegation';
            $o['text'] = $say($w['union']);
            $each = thread_rise($f, 1);
            $o['note'] = "They want {$t['ask']}% more for everybody with a name here, which is " . money_formatter(thread_rise($f, $t['ask'])) . ' a day. Each 1% is ' . money_formatter($each) . '. They will take less, and will not say how much less. ' . ($t['last'] >= 0 ? "Your last offer was {$t['last']}%. " : '') . ($t['left'] <= 1 ? 'You do not think there will be another meeting after this one.' : 'They do not look like people who will sit through many of these.');
            $o['quiet'] = 'the foreman, or somebody, will settle it for you at half';
            if (!$done) {
                $nums = [];
                for ($i = 1; $i <= $t['ask']; $i++) {
                    $nums[$i] = "{$i}%, " . money_formatter(thread_rise($f, $i)) . ' a day';
                }
                $o['picks']['offer'] = ['say' => 'Offer this', 'hint' => 'if it is enough they shake on it now', 'who' => $nums];
                $o['picks'] += in_array('tea', $t['used'], true) ? [] : ['tea' => ['say' => 'A proper room to eat in', 'does' => [['till', -9], ['all', 4]], 'hint' => 'they will settle for a little less']];
                $o['picks'] += in_array('books', $t['used'], true) ? [] : ['books' => ['say' => 'Open the books to them', 'hint' => 'helps if last night was a poor one, and does the opposite if it was not']];
                $o['picks']['no'] = ['say' => 'Nothing. Not a penny', 'hint' => 'they will walk out', 'danger' => true, 'boss' => true];
            }
            break;
        case 'strike':
            $o['title'] = 'They are out';
            $o['text'] = $say($w['out']);
            $o['note'] = 'The posts they work are empty and nobody will stand in for them, so the place runs at a fraction of itself. They are not paid. They will come in for ' . $t['floor'] . '%, ' . money_formatter(thread_rise($f, $t['floor'])) . ' a day, and ' . (MCC_STRIKE_DAYS - $t['nights'] > 1 ? 'in ' . (MCC_STRIKE_DAYS - $t['nights']) . ' days' : 'tomorrow') . ' both sides will meet in the middle whatever anybody says. ' . ($t['will'] > 45 ? 'They look as if they could do this all winter.' : ($t['will'] > 22 ? 'It is colder than they thought.' : 'Two of them were looking at the door this morning.'));
            $o['quiet'] = 'it goes on';
            $o['picks'] = ['settle' => ['say' => "Give them {$t['floor']}%", 'does' => [['all', 6]], 'hint' => 'they come in tomorrow']];
            if (!$done) {
                $o['picks'] += ['wait' => ['say' => 'Wait', 'hint' => 'each night it is a little harder for them']];
                $o['picks'] += (int)$f['st']['strike'] === 2 ? [] : ['scab' => ['say' => 'Bring strangers in', 'does' => [['rep', -35]], 'hint' => 'half as dear again as hired hands, and not as good. Everybody outside will remember it', 'danger' => true, 'boss' => true]];
                $o['picks'] += empty($t['heavy']) ? ['heavy' => ['say' => 'Send men to the gate', 'does' => [['till', -12], ['odds', 50, [['all', -6]], [['rep', -60]]], ['heat', 140]], 'hint' => 'it may end tonight, badly. The law will have a word with you yourself', 'danger' => true, 'boss' => true]] : [];
            }
            break;
        case 'accident':
            $o['title'] = $say('{a} is hurt');
            $o['text'] = $say($w['accident']);
            $o['note'] = 'You can look into it once a day, and twice in all. Then somebody has to say whose fault it was, and it is you.';
            $o['quiet'] = 'it will be put down to the place, and you will pay half the doctor';
            if (!$done && count($t['got']) < 2) {
                $o['picks'] += isset($t['got']['see']) ? [] : ['see' => ['say' => 'Go and look at the spot', 'hint' => 'shows whether the place was to blame']];
                $o['picks'] += isset($t['got']['doc']) ? [] : ['doc' => ['say' => 'Speak to the doctor', 'hint' => 'shows what state they were in']];
                $o['picks'] += ['ask' => ['say' => 'Ask one of them', 'hint' => 'whoever did it will not say so', 'who' => thread_names($f, [$t['who'], ...array_map('intval', array_column($t['got'], 'by'))])]];
            }
            $o['picks'] += ['own' => ['say' => 'It was the place. Pay for everything', 'does' => [['till', -13], ['mood', 4, 'paid'], ['all', 3], ['cond', 40]]], 'half' => ['say' => 'Call it bad luck and pay half', 'does' => [['till', -6]]],
                'self' => ['say' => 'Say it was their own fault', 'hint' => 'costs nothing. If it is not true they will know, and so will the others', 'danger' => true]];
            $o['picks'] += ($others = thread_names($f, [$t['who']])) ? ['blame' => ['say' => 'Say somebody else did it', 'hint' => 'they lose a day\'s pay. If it is not true they will not forget it', 'who' => $others, 'danger' => true]] : [];
            break;
        case 'inspector':
            $i = $f['st']['insp'];
            $o['title'] = 'An inspector, day ' . min(3, $t['step']);
            $o['text'] = $t['step'] === 2 ? $say('{i} is back at eight, and has hung a coat on your peg.') : $say($w['inspector']) . ' ' . ($i['met'] > 1 ? $w['again'][$i['like'] >= 0 ? 'liked' : 'sore'] : '');
            $o['note'] = $t['score'] >= 78 ? 'So far it is going well.' : ($t['score'] >= 58 ? 'So far it could go either way.' : 'So far it is going badly.');
            $o['quiet'] = 'they will look round without you';
            if (!$done && $t['step'] === 1) {
                $o['picks'] = ['show' => ['say' => 'Show them everything', 'hint' => 'they like that, up to a point'], 'tidy' => ['say' => 'Tidy up in the night', 'does' => [['till', -8], ['cond', 60]], 'hint' => 'looks a good deal better'],
                    'help' => ['say' => 'Ask what the matter is', 'hint' => 'something is. You could send somebody to see to it. It would be remembered for years', 'who' => thread_names($f)],
                    'pay' => ['say' => 'Leave an envelope on the case', 'does' => [['till', -18], ['odds', 70, [['heat', 30]], [['heat', 230], ['rep', -35]]]], 'hint' => 'either way, they do not stay', 'danger' => true, 'boss' => true]];
            } elseif (!$done && $t['step'] === 2) {
                $o['note'] .= ' Today they want to talk to somebody who works here, alone.';
                $o['picks'] = ['send' => ['say' => 'Send this one in', 'hint' => 'they will say how it is to work for you', 'who' => thread_names($f) ?: thread_names($f, [], true)], 'none' => ['say' => 'Say that nobody is free', 'hint' => 'they will write that down']];
            } elseif (!$done) {
                $o['text'] = $say('{i} has shut the case, and opened it, and shut it again. There is a list. It is not a long list.');
                $o['note'] = 'It could be put right this week, or it could be argued about.';
                $o['picks'] = ['mend' => ['say' => 'Put it all right', 'does' => [['till', -13], ['cond', 70], ['rep', 8]]], 'argue' => ['say' => 'Argue', 'does' => [['odds', 40, [['rep', 10]], [['till', -14], ['heat', 60], ['rep', -15]]]], 'hint' => 'they will not think better of you']];
                $o['quiet'] = 'there will be a fine';
            }
            break;
        case 'party':
            $o['title'] = !empty($t['yule']) ? 'The end of the year' : 'A day out';
            $o['text'] = $say(!empty($t['yule']) ? $w['party'] : $w['outing']);
            $o['quiet'] = 'nobody will mention it again';
            if (!$done && $t['step'] === 1) {
                $o['picks'] = ['big' => ['say' => 'Hire the hall. Everybody\'s mother can come', 'does' => [['till', -15], ['all', 8]], 'hint' => 'tomorrow night'], 'mid' => ['say' => 'Something decent', 'does' => [['till', -7], ['all', 5]], 'hint' => 'tomorrow night'], 'low' => ['say' => 'Sandwiches', 'does' => [['till', -2], ['all', 1]], 'hint' => 'tomorrow, at noon'], 'none' => ['say' => 'There is work to do', 'does' => [['all', -4]]]];
            } elseif (!$done) {
                $o['text'] = 'It is tonight. The tables are out, and there are little cards with names on, and one of the names is yours.';
                $o['note'] = 'Whoever you sit beside will remember it. People who cannot bear each other are best at different ends, and that uses up your evening.';
                $o['quiet'] = 'you will be stuck at the end, by the coats';
                $o['picks'] = ['beside' => ['say' => 'Sit beside this one', 'hint' => 'they will remember it', 'who' => thread_names($f)], 'speech' => ['say' => 'Make a speech', 'does' => [['odds', 55, [['all', 6]], [['all', -2]]]]], 'apart' => ['say' => 'Keep the peace', 'hint' => 'nobody will fall out tonight', 'does' => [['all', 2]]]];
            }
            break;
        case 'poach':
            $h = firm_hand($f, $t['who']);
            $o['title'] = $say('{b} wants {a}');
            $o['text'] = $say($w['poach']);
            $chance = $h === null ? 0 : thread_stays($h, (int)$t['wage']);
            $o['note'] = $h === null ? '' : 'They are paid ' . money_formatter($h['w']) . ' a day here. The letter says ' . money_formatter($t['wage']) . '.';
            $o['quiet'] = 'they will decide for themselves, and it is ' . $chance . ' in 100 that they stay';
            $o['picks'] = ['match' => ['say' => 'Pay them ' . money_formatter($t['wage']), 'does' => [['mood', 4, 'kept']], 'hint' => 'they stay'], 'talk' => ['say' => 'Talk to them', 'does' => [['odds', $chance, [['mood', 5, 'word']], []]], 'hint' => 'if it does not come off, they go'], 'go' => ['say' => 'Shake hands, and wish them well', 'does' => [['mood', 8, 'sold']], 'hint' => 'they go, and will speak well of you']];
            break;
        case 'quarrel':
            $o['title'] = $say('{a} and {b}');
            $o['text'] = $say($w['quarrel']);
            $o['note'] = 'One of them is in the right. There is time to hear one of them properly, not both.';
            $o['quiet'] = 'it will go on';
            [$a, $b] = [$say('{a}'), $say('{b}')];
            $o['picks'] = $t['heard'] ? [] : ['hear' => ['say' => 'Hear one of them out', 'hint' => 'listen to how it is told', 'who' => [$t['who'] => $a, $t['other'] => $b]]];
            $o['picks'] += ['for' => ['say' => 'Say who is right', 'hint' => 'they will remember it, and so will the other', 'who' => [$t['who'] => $a, $t['other'] => $b]], 'both' => ['say' => 'Tell them both to stop it', 'does' => [['both', -4]], 'hint' => 'it will come round again']];
            $posts = array_keys(MCC_FIRMS[$f['kind']]['posts']);
            $o['picks'] += count($posts) > 1 && (firm_hand($f, $t['who'])['p'] ?? '') === (firm_hand($f, $t['other'])['p'] ?? '') ? ['move' => ['say' => 'Move one of them to another post', 'hint' => 'they will have less to do with each other, and somebody has a post to learn', 'who' => [$t['who'] => $a, $t['other'] => $b]]] : [];
            break;
        case 'word':
            $x = $w['word'][$t['word']];
            $o['title'] = $say($x['title']);
            $o['text'] = $say($x['text']);
            $o['quiet'] = 'it will be the last of these';
            foreach ($x['picks'] as $i => [$label, $does]) {
                $o['picks']["w{$i}"] = ['say' => $label, 'does' => $does];
            }
            break;
    }
    $o['picks'] = array_filter($o['picks'], fn (array $p): bool => !isset($p['who']) || $p['who']);          // nobody to ask is nothing to offer
    return $o;
}

/** How likely somebody with a letter in their pocket is to stay if they are asked, in percent. */
function thread_stays(array $h, int $wage): int
{
    return (int)max(10, min(92, 12 + $h['m'] * 0.85 + ($h['f'] > 0 ? 8 : 0) - max(0, $wage / max(1, $h['w']) - 1.12) * 90));
}

/** Answer. $who is what was chosen from the list, if there was one. Returns what is said about it, or null if that was not one of the answers. */
function firm_thread_do(array &$f, string $key, int $who, int $day): ?string
{
    $view = firm_thread_view($f);
    $pick = $view['picks'][$key] ?? null;
    if ($pick === null || (isset($pick['who']) && !isset($pick['who'][$who]))) {
        return null;
    }
    $t = &$f['st']['thread'];
    $w = firm_words('threads');
    $say = function (string|array $line, array $more = []) use (&$f): string {
        return thread_text($f, $f['st']['thread'], $line, $more);
    };
    $name = fn (int $id): string => firm_hand($f, $id)['n'] ?? 'Somebody';
    $does = isset($pick['does']) && $t['key'] !== 'poach' ? str_replace('Nothing came of it.', '', firm_event_apply($f, $pick['does'])) : '';
    $wait = function () use (&$f, $day): void {                 // the rest is for the night, and there are two days more after it
        $f['st']['thread']['done'] = $day;
        $f['st']['thread']['until'] = $day + 1 + MCC_THREAD_WAITS;
    };
    $end = function (string $text) use (&$f, $day): string {
        firm_thread_shut($f, $day);
        return trim($text);
    };
    $both = fn (string $a, string $b): string => trim($a . ' ' . $b);
    switch ($t['key']) {
        case 'theft':
            $thief = firm_hand($f, $t['thief']);
            if (in_array($key, ['count', 'sit', 'ask'], true)) {
                $wait();
                $text = '';
                if ($key === 'count') {
                    $text = $thief === null ? $say($w['count']['lock']) : $say($w['count']['door'], ['{p}' => strtolower(MCC_FIRMS[$f['kind']]['posts'][$thief['p']][0]) . '&#39;s end']);
                    $text = str_replace('&#39;', "'", $text);
                    $t['got']['count'] = 1;
                } elseif ($key === 'sit') {
                    $text = $w['sit'][$thief['h'] ?? ''];
                    $t['got']['sit'] = 1;
                } else {
                    $h = firm_hand($f, $who);
                    $rest = array_values(array_filter(thread_people($f, true), fn (array $o): bool => $o['id'] !== $who && $o['id'] !== $t['thief']));
                    $line = [$w['ask']['with'], $rest ? $rest[random_int(0, count($rest) - 1)] : null];
                    if ($thief !== null && $who === $thief['id']) {
                        $line = [$w['ask']['self'], null];
                    } elseif ($thief !== null && $h['f'] === $thief['id']) {
                        $line = [$w['ask']['with'], $thief];                        // friends
                    } elseif ($thief !== null && ($h['h'] === 'talk' || $line[1] === null)) {
                        $line = [$w['ask']['tell'], $thief];
                    } elseif ($thief === null && ($h['h'] === 'talk' || $line[1] === null || random_int(1, 100) <= 45)) {
                        $line = [$w['ask']['out'], null];
                    }
                    $text = $say(firm_one_of($line[0], $t['n'] + $who), ['{a}' => $h['n'], '{b}' => $line[1]['n'] ?? 'somebody']);
                    $t['got']["ask{$who}"] = ['by' => $who];
                }
                return thread_log($f, $day, $text);
            }
            if ($key === 'accuse') {
                if ($thief !== null && $thief['id'] === $who) {
                    $f['st']['thread'] = ['key' => 'caught', 'who' => $who, 'step' => 1, 'day' => $t['day'], 'until' => $day + 1 + MCC_THREAD_WAITS, 'n' => $t['n'], 'log' => $t['log'], 'says' => $t['says'] ?? []];
                    thread_words_kept($f, $who);
                    return $say($w['caught']) . ' Now you have to decide what to do about it.';
                }
                hand_feel($f, $who, -14, 'accused', $day);
                hands_feel($f, -4, '', [$who]);
                $text = strtr(firm_one_of($w['wrong'], $t['n']), ['{a}' => $name($who)]);
                if ($thief !== null) {
                    $gone = $thief['n'];
                    firm_hand_goes($f, $thief['id'], 'left', $day);
                    return $end("{$text} {$gone} hands in their notice an hour later, and is paid, and is out of the street before you have finished thinking about it.");
                }
                return $end("{$text} In the morning you find the ladder.");
            }
            if ($key === 'police') {
                if ($thief !== null && firm_chance(50)) {
                    firm_hand_goes($f, $thief['id'], 'police', $day);
                    hands_feel($f, 0, 'law');
                    return $end("Two of them, with one notebook. They leave with {$thief['n']}, in the back of a very small car. {$does}");
                }
                return $end("Two of them, with one notebook. They ask everybody how to spell their names. {$does}");
            }
            return $end("You put it up by the coats. {$does} Nobody says anything about it, very carefully.");
        case 'caught':
            $id = $t['who'];
            if ($key === 'keep') {
                return $end($both("They do not thank you. They come in at six the next morning, and every morning after that.", $does));
            }
            $gone = $name($id);
            firm_hand_goes($f, $id, $key === 'law' ? 'police' : 'sacked', $day);
            if ($key === 'law') {
                hands_feel($f, 0, 'law');
            }
            return $end($both($key === 'law' ? "The sergeant is quite kind about it. {$gone} looks back once, at the hook with their coat on." : "{$gone} takes their mug. The place where it stood stays empty for a week, and then somebody else's mug is there.", $does));
        case 'union':
            if ($key === 'offer') {
                if ($who >= $t['floor']) {
                    return $end(thread_agree($f, $who, $w, $day));
                }
                $gap = $t['floor'] - $who;
                $t['left'] -= $who < $t['last'] || $who * 3 < $t['ask'] ? 2 : 1;
                $t['last'] = max($t['last'], $who);
                $text = "You offer {$who}%. " . $say(firm_one_of($w[$gap <= 1 ? 'near' : ($gap <= 3 ? 'some' : 'far')], $t['n'] + $t['left']));
                if ($t['left'] <= 0) {
                    return $text . ' ' . thread_walk($f, $day);
                }
                $wait();
                return thread_log($f, $day, $text);
            }
            if ($key === 'no') {
                return thread_walk($f, $day);
            }
            $t['used'][] = $key;
            $wait();
            if ($key === 'tea') {
                $t['floor'] = max(1, $t['floor'] - 2);
                return thread_log($f, $day, $both('There is a table, and a window, and a rule about who washes up.', $does));
            }
            $poor = (int)($f['st']['last']['net'] ?? 0) < firm_gross($f) * 0.18;
            $t['floor'] = $poor ? max(1, $t['floor'] - 3) : min($t['ask'], $t['floor'] + 1);
            return thread_log($f, $day, $poor ? $say('{a} runs a finger down the page, and stops, and goes back up. "I did not know it was like that," they say. You believe them, and they believe you.') : $say('{a} runs a finger down the page, and stops at the bottom, and whistles. That was not the page to show them.'));
        case 'strike':
            if ($key === 'settle') {
                return $end(thread_agree($f, $t['floor'], $w, $day, true));
            }
            $wait();
            if ($key === 'wait') {
                return 'You watch them from the window. One of them waves.';
            }
            if ($key === 'scab') {
                $f['st']['strike'] = 2;
                hands_feel($f, -6, 'scab');
                return thread_log($f, $day, $both('They come in a van with no name on it, and go in under their collars. Nobody outside shouts. They read out names, one after the other, and the names are right.', $does));
            }
            $t['heavy'] = 1;
            hands_feel($f, -8, 'heavy');
            $f['st']['tell'][] = ['heat', 12, 'sent men to break a strike'];
            $f['st']['tell'][] = ['wire', 'crime', 'sent men with sticks to the gate of ' . $f['name']];
            if (!str_contains($does, 'went wrong')) {
                return $end($both('It is over by midnight. Nobody is hurt badly. In the morning they are all at their places, and for the first time you can hear the clock.', $does));
            }
            $t['will'] += 25;
            return thread_log($f, $day, $both('Your men find that the whole street has come out to stand with them, with saucepans. There is a photograph.', $does));
        case 'accident':
            if (in_array($key, ['see', 'doc', 'ask'], true)) {
                $wait();
                if ($key === 'see') {
                    $t['got']['see'] = 1;
                    return thread_log($f, $day, $say($w['spot'][$t['why'] === 'worn' ? 'worn' : '']));
                }
                if ($key === 'doc') {
                    $t['got']['doc'] = 1;
                    return thread_log($f, $day, $say($w['doctor'][in_array($t['why'], ['tired', 'drink'], true) ? $t['why'] : '']));
                }
                $t['got']["ask{$who}"] = ['by' => $who];
                $line = $who === $t['other'] ? 'self' : $t['why'];
                return thread_log($f, $day, $say(firm_one_of($w['hurtask'][$line], $t['n'] + $who), ['{a}' => $name($who), '{b}' => $name($t['other'])]));
            }
            $hurt = $t['who'];
            thread_words_kept($f, 0);
            if ($key === 'own') {
                return $end($both('You go to the hospital with it, in an envelope, and stay for the soup.', $does));
            }
            if ($key === 'half') {
                return $end($both('"Bad luck," you both say, several times. It is a word that costs about half.', $does));
            }
            $true = $key === 'self' ? $t['why'] === 'drink' : ($t['why'] === 'push' && $who === $t['other']);
            if ($key === 'self') {
                if ($true) {
                    hand_feel($f, $hurt, -4, 'sold', $day);
                    return $end('You say it to them, by the bed, with the door shut. They look at the window. "Yes," they say. The others knew already, and see that you do.');
                }
                hand_feel($f, $hurt, -10, 'blamed', $day);
                hands_feel($f, -6, '', [$hurt]);
                $f['st']['next'] = 'inspector';
                thread_grudge($f);
                return $end('You put it in the book: carelessness. It stays there. Everybody finds a reason to walk past the book. Somebody has written to the ministry.');
            }
            if ($true) {
                hand_feel($f, $who, -6, 'docked', $day);
                hand_feel($f, $hurt, 8, 'side', $day);
                return $end($name($who) . ' says that it was only a shove. Then they ask which ward it is, and whether you can take grapes.');
            }
            $on = $name($who);
            hand_feel($f, $who, -12, 'blamed', $day);
            hands_feel($f, -5, '', [$who]);
            $f['st']['next'] = 'inspector';
            thread_grudge($f);
            return $end("{$on} looks at you as if you had spoken in another language. They were nowhere near it, and everybody was there to see that they were not. Somebody has written to the ministry.");
        case 'inspector':
            $i = &$f['st']['insp'];
            if ($key === 'pay') {
                $bad = str_contains($does, 'went wrong');
                $i['like'] = max(-30, min(25, $i['like'] + ($bad ? -20 : 3)));
                if ($bad) {
                    $f['st']['tell'][] = ['heat', 5, 'left an envelope on an inspector\'s case'];
                }
                return $end($both($bad ? "{$i['n']} opens it, counts it out loud, and asks how you spell your name." : "{$i['n']} shuts the case with the envelope in it, and finds that everything is in order, and has a train.", $does));
            }
            if ($key === 'help') {
                $t['score'] += 14;
                $i['like'] = min(25, $i['like'] + 14);
                $wait();
                hand_feel($f, $who, 2, '', $day);
                return thread_log($f, $day, $w['trouble'][$t['trouble']] . ' ' . strtr(firm_one_of($w['helped'], $t['n']), ['{a}' => $name($who), '{i}' => $i['n']]));
            }
            if ($key === 'show' || $key === 'tidy') {
                $t['score'] += $key === 'show' ? ((int)$f['cond'] >= 700 ? 9 : 3) : 13;
                $wait();
                return thread_log($f, $day, $both($key === 'show' ? 'You open every door, and then the ones behind them. They write for a long time with their back to you.' : 'All of you with brooms, until four. In the morning it smells of soap and of having been awake.', $does));
            }
            if ($key === 'send' || $key === 'none') {
                $wait();
                if ($key === 'none') {
                    $t['score'] -= 8;
                    return thread_log($f, $day, '"Nobody," they say, and write it down, and underline it.');
                }
                $h = firm_hand($f, $who);
                $grudge = (bool)array_filter($h['mem'], fn (array $m): bool => in_array($m[1], ['blamed', 'accused', 'heavy', 'scab'], true));
                $how = $grudge || $h['m'] < 36 ? 'bad' : ($h['h'] === 'talk' ? 'chat' : ($h['m'] >= 62 ? 'good' : 'plain'));
                $t['score'] += ['bad' => -16, 'chat' => -7, 'good' => 13, 'plain' => 2][$how] + ((int)($f['st']['fore'] ?? 0) === $who ? 4 : 0);
                if ($how === 'good') {
                    $f['st']['thread']['stood'] = $who;
                }
                return thread_log($f, $day, strtr(firm_one_of($w['talked'][$how], $t['n']), ['{a}' => $h['n'], '{i}' => $i['n']]));
            }
            $i['like'] = max(-30, min(25, $i['like'] + ($key === 'mend' ? 4 : -9)));
            return $end($both($key === 'mend' ? 'It takes four days, and they come back to look at it, and touch it, and nod.' : 'You go through it line by line. It is a good argument, on both sides, and the fire bucket is still in the wrong place.', $does));
        case 'party':
            if ($t['step'] === 1) {
                if ($key === 'none') {
                    return $end($both('The paper chain comes down by itself, in the night.', $does));
                }
                $t['size'] = $key;
                $wait();
                return thread_log($f, $day, $both(['big' => 'The hall is taken, and the piano is tuned, and somebody\'s mother has already started on the pies.', 'mid' => 'There is to be a ham.', 'low' => 'You cut them yourself. They come out as different shapes, but all of them are sandwiches.'][$key], $does));
            }
            return $end(thread_night_out($f, $key, $who, $w, $does));
        case 'poach':
            $h = firm_hand($f, $t['who']);
            if ($h === null) {
                return $end('They have gone already.');
            }
            if ($key === 'match') {
                $f['st']['hands'][hand_at($f, $h['id'])]['w'] = max($h['w'], (int)$t['wage']);
                hand_feel($f, $h['id'], 4, 'kept', $day);
                return $end("{$h['n']} lights the stove with the letter.");
            }
            if ($key === 'talk' && firm_chance(thread_stays($h, (int)$t['wage']))) {
                hand_feel($f, $h['id'], 5, 'word', $day);
                return $end("You talk until the lamp needs filling. {$h['n']} says they would have to learn where everything was all over again. They put the letter in a drawer, where they can be asked about it.");
            }
            hand_feel($f, $h['id'], $key === 'go' ? 8 : 0, $key === 'go' ? 'sold' : '', $day);
            firm_hand_goes($f, $h['id'], 'poached', $day, (int)$t['to'], (int)$t['wage']);
            return $end($key === 'go' ? "{$h['n']} shakes hands with everybody, and then with you again. \"If it is no good there,\" they say, and do not finish it." : "{$h['n']} hears you out. It is a good speech. They start there on Monday.");
        case 'quarrel':
            [$a, $b] = [$t['who'], $t['other']];
            $not = $who === $a ? $b : $a;
            if ($key === 'hear') {
                $t['heard'] = $who;
                $t['until'] = max($t['until'], $day + 1);
                return thread_log($f, $day, strtr(firm_one_of($w['side'][$who === $t['right'] ? 'right' : 'wrong'], $t['n'] + $who), ['{a}' => $name($who)]));
            }
            if ($key === 'for') {
                $right = $who === $t['right'];
                hand_feel($f, $who, $right ? 6 : 3, $right ? 'side' : '', $day);
                hand_feel($f, $not, $right ? -4 : -8, $right ? '' : 'wrong', $day);
                if (!$right) {
                    hands_feel($f, -2, '', [$a, $b]);
                }
                return $end($right ? $name($not) . ' says that they had not looked at it like that, and has, you can see, looked at it like that all along.' : $name($who) . ' looks surprised, and then pleased, and the others look at each other. It was not so.');
            }
            if ($key === 'move') {
                $i = hand_at($f, $who);
                $posts = array_values(array_diff(array_keys(MCC_FIRMS[$f['kind']]['posts']), [$f['st']['hands'][$i]['p']]));
                $f['st']['hands'][$i]['p'] = $posts[random_int(0, count($posts) - 1)];
                $f['st']['hands'][$i]['k'] = round($f['st']['hands'][$i]['k'] * 0.85, 2);
                hand_feel($f, $who, -3, '', $day);
                return $end($name($who) . ' is ' . strtolower(MCC_FIRMS[$f['kind']]['posts'][$f['st']['hands'][$i]['p']][0]) . ' from tomorrow. It is quiet. It is not peace, but you can work in it.');
            }
            hand_feel($f, $a, -3, '', $day);
            hand_feel($f, $b, -3, '', $day);
            $f['st']['past']['quarrel'] = $day - 4;
            return $end('They stop. They stop in such a way that everybody can hear them doing it.');
        case 'word':
            $said = strtr($w['word'][$t['word']]['picks'][(int)substr($key, 1)][2], ['{a}' => $name($t['who'])]);
            return $end($both($said, $does));
    }
    return null;
}

/** They shake on it. */
function thread_agree(array &$f, int $percent, array $w, int $day, bool $after = false): string
{
    $text = "{$percent}% it is. " . thread_text($f, $f['st']['thread'], $w['agreed']);
    foreach ($f['st']['hands'] as &$h) {
        $h['w'] = (int)round($h['w'] * (100 + $percent) / 100, $h['w'] < 5000 ? -1 : -2);
    }
    unset($h);
    hands_feel($f, $after ? 3 : 6, 'deal');
    $f['st']['tell'][] = ['deed', 'payroll'];
    return $text;
}

/** They go out by the front. */
function thread_walk(array &$f, int $day): string
{
    $t = $f['st']['thread'];
    $f['st']['thread'] = ['key' => 'strike', 'step' => 1, 'nights' => 0, 'day' => $t['day'], 'who' => $t['who'], 'ask' => $t['ask'], 'floor' => min($t['ask'], max($t['floor'], $t['last'] + 1)), 'will' => 34 + (int)max(0, (60 - firm_hands_mood($f)) * 0.8) + random_int(0, 14), 'until' => $day + 99, 'done' => 0, 'n' => $t['n'], 'log' => $t['log'], 'says' => []];
    $f['st']['strike'] = 1;
    $f['st']['tell'][] = ['wire', 'money', 'has a strike at ' . $f['name']];
    $f['st']['tell'][] = ['staff', 'strike'];
    return thread_text($f, $t, firm_words('threads')['out']);
}

/** The inspector who comes next comes because of a letter. */
function thread_grudge(array &$f): void
{
    $f['st']['insp'] ??= ['n' => firm_one_of(firm_words('threads')['insp'], random_int(1, 99999)), 'like' => 0, 'met' => 0];
    $f['st']['insp']['like'] = max(-30, $f['st']['insp']['like'] - 10);
    $f['st']['past']['inspector'] = 0;
}

/** What went on at the party. */
function thread_night_out(array &$f, string $key, int $who, array $w, string $does): string
{
    $t = $f['st']['thread'];
    $in = thread_people($f);
    $fill = fn (string $k, array $a, ?array $b = null): string => strtr(firm_one_of($w['night'][$k], random_int(1, 999)), ['{a}' => $a['n'], '{b}' => $b['n'] ?? '']);
    $out = [];
    if ($t['size'] === 'low') {
        $out[] = firm_one_of($w['night']['low'], $t['n']);
    } elseif ($t['size'] === 'big') {
        $out[] = firm_one_of($w['night']['big'], $t['n']);
    }
    if ($key === 'beside' && ($h = firm_hand($f, $who)) !== null) {
        hand_feel($f, $who, 8, 'party');
        $out[] = $fill('you', $h);
    } elseif ($key === 'speech') {
        $out[] = str_contains($does, 'went wrong') ? 'Your speech has a middle, and then another middle.' : 'You say eleven words, and one of them is thanks, and you sit down to a noise like a train.';
    }
    shuffle($in);
    $paired = false;
    foreach ($in as $a) {
        foreach ($in as $b) {
            if ($a['id'] >= $b['id'] || $paired) {
                continue;
            }
            if (hands_clash($a, $b) && $key !== 'apart' && firm_chance(32)) {
                hand_feel($f, $a['id'], -5);
                hand_feel($f, $b['id'], -5);
                $out[] = $fill('clash', $a, $b);
                $paired = true;
            } elseif (!hands_clash($a, $b) && $a['f'] === 0 && $b['f'] === 0 && firm_chance(30)) {
                hands_befriend($f, $a['id'], $b['id']);
                $out[] = $fill('pair', $a, $b);
                $paired = true;
            }
        }
    }
    foreach ($in as $a) {
        if (count($out) < 4 && in_array($a['h'], ['sing', 'drink'], true)) {
            $out[] = $fill($a['h'] === 'sing' ? 'song' : 'drink', $a);
            break;
        }
    }
    return trim(implode(' ', $out) . ' ' . $does);
}

/** One night of a matter. */
function firm_thread_night(array &$f, int $day, array &$notes): void
{
    $t = &$f['st']['thread'];
    $w = firm_words('threads');
    $view = firm_thread_view($f);
    $gone = isset($t['who']) && $t['who'] > 0 && firm_hand($f, $t['who']) === null;
    if ($view === null || ($gone && $t['key'] !== 'strike') || (isset($t['other']) && $t['other'] > 0 && firm_hand($f, $t['other']) === null) || !firm_hands($f)) {
        firm_thread_shut($f, $day);                             // it was about somebody who is not here any more
        return;
    }
    thread_heed($f, $day);
    if ($t['key'] === 'strike') {
        $t['nights']++;
        $t['done'] = 0;
        $t['will'] -= random_int(6, 13) - 2 * count(array_filter($t['says'] ?? [], fn (array $s): bool => $s[0] === 'picket'));
        if ($t['nights'] >= MCC_STRIKE_DAYS || $t['will'] <= 0) {
            $broke = $t['will'] <= 0;
            $half = max(1, intdiv($t['floor'], 2));
            $notes[] = thread_text($f, $t, $w['back']) . ($broke ? '' : " It ends at {$half}%, and nobody is pleased, which is how you know it is fair.");
            if ($broke) {
                hands_feel($f, -3, 'broke');
            } else {
                thread_agree($f, $half, $w, $day, true);
            }
            firm_thread_shut($f, $day);
            return;
        }
        $f['st']['boost'][] = [$f['st']['strike'] === 2 ? -12 : -25, 1];
        $notes[] = "Day {$t['nights']} of the strike. " . thread_text($f, $t, firm_one_of($w['day'], $t['n'] + $t['nights']));
        return;
    }
    if (($t['done'] ?? 0) > 0) {                                 // answered: on to the next day of it
        $t['done'] = 0;
        $t['step']++;
        if ($t['key'] === 'theft') {
            firm_event_apply($f, [['till', -3]]);
        }
        if ($t['key'] === 'inspector' && $t['step'] === 3) {
            $s = $t['score'];
            $i = $f['st']['insp']['n'];
            if ($s >= 78) {
                $f['st']['insp']['like'] = min(25, $f['st']['insp']['like'] + 3);
                $notes[] = "{$i} has written one line, and signed it, and left you a copy for the wall. " . firm_event_apply($f, [['rep', 32], ['all', 2]]);
                if (isset($t['stood'])) {
                    hand_feel($f, $t['stood'], 3, 'stood', $day);
                }
                firm_thread_shut($f, $day);
            } elseif ($s < 52) {
                $notes[] = "{$i} has filled the notebook and started on the envelope of another letter. " . firm_event_apply($f, [['till', -18], ['trade', -12, 2], ['rep', -20]]);
                $f['st']['insp']['like'] = max(-30, $f['st']['insp']['like'] - 5);
                firm_thread_shut($f, $day);
            }
        }
        return;
    }
    if ($day < $t['until']) {
        return;
    }
    // nobody answered: the dull end
    $text = '';
    switch ($t['key']) {
        case 'theft':
            firm_event_apply($f, [['till', -4]]);
            $text = "Nobody ever found out about {$t['what']}. It has stopped. Nobody found out about that either.";
            break;
        case 'caught':
            $name = firm_hand($f, $t['who'])['n'];
            firm_hand_goes($f, $t['who'], 'left', $day);
            $text = "{$name} did not wait to hear what you had decided.";
            break;
        case 'union':
            $text = 'Nobody came to the meeting from your side, so they held it without you. ' . thread_agree($f, max(1, intdiv($t['ask'], 2)), $w, $day, true);
            break;
        case 'accident':
            $text = 'Nobody said whose fault it was. ' . firm_event_apply($f, [['till', -6]]);
            break;
        case 'inspector':
            $text = $f['st']['insp']['n'] . ' went round without you. ' . firm_event_apply($f, $t['score'] >= 70 ? [['rep', 5]] : [['till', -14], ['rep', -8]]);
            break;
        case 'party':
            $text = $t['step'] === 1 ? 'Nobody has mentioned the party. They mention that nobody has.' : thread_night_out($f, 'coats', 0, $w, '');
            break;
        case 'poach':
            $h = firm_hand($f, $t['who']);
            if (firm_chance(thread_stays($h, (int)$t['wage']))) {
                $text = "{$h['n']} has written back to say no. They did not tell you. Somebody else did.";
            } else {
                firm_hand_goes($f, $h['id'], 'poached', $day, (int)$t['to'], (int)$t['wage']);
                $text = "{$h['n']} has gone to work for {$t['house']}.";
            }
            break;
        case 'quarrel':
            hand_feel($f, $t['who'], -4);
            hand_feel($f, $t['other'], -4);
            $text = thread_text($f, $t, '{a} and {b} have not made it up. They have made it part of the day.');
            break;
        case 'word':
            $last = array_values($view['picks']);
            $last = end($last);
            $text = $view['title'] . ', and nobody had time. ' . firm_event_apply($f, $last['does']);
            break;
    }
    firm_thread_shut($f, $day);
    $notes[] = $text;
}

// ---------------------------------------------------------------- the players who work there

/** What a player who works there happens to have seen of it: the text, and what they can say. Settled by who they are, so asking again tells them nothing new. */
function firm_witness(array $f, int $userid): ?array
{
    $t = $f['st']['thread'] ?? null;
    if ($t === null || !in_array($t['key'], ['theft', 'accident'], true)) {
        return null;
    }
    $saw = firm_words('threads')['saw'];
    $n = crc32("{$t['n']}|{$userid}") % 100;
    if ($t['key'] === 'accident') {
        return $n >= 70 ? null : ['key' => $t['why'], 'who' => (int)$t['other'], 'text' => thread_text($f, ['who' => (int)$t['other']] + $t, $saw[$t['why']])];
    }
    if ($t['thief'] === 0 || firm_hand($f, $t['thief']) === null) {
        return $n < 45 ? ['key' => 'window', 'who' => 0, 'text' => $saw['window']] : null;
    }
    if ($n < 30) {
        return ['key' => 'thief', 'who' => $t['thief'], 'text' => thread_text($f, ['who' => $t['thief']] + $t, $saw['thief'])];
    }
    $clean = array_values(array_filter(firm_hands($f), fn (array $h): bool => $h['id'] !== $t['thief']));
    if (!$clean) {
        return null;
    }
    $who = $clean[$n % count($clean)]['id'];
    return ['key' => 'with', 'who' => $who, 'text' => thread_text($f, ['who' => $who] + $t, $saw['with'])];
}

/** What a player who works there can say or do about it: key => [button, what it means, a list to choose from]. */
function firm_say_can(array $f, int $userid): array
{
    $t = $f['st']['thread'] ?? null;
    if ($t === null) {
        return [];
    }
    $names = array_map(fn (string $n): string => explode(',', $n)[0], thread_names($f, [], true));
    switch ($t['key']) {
        case 'theft':
            return ['tell' => ['Say that you saw this one with something', 'The owner reads it with your name on it. You can say it of anybody', $names], 'vouch' => ['Vouch for this one', 'Say that they were with you. You can say that of anybody, too', $names], 'window' => ['Say that somebody came in from outside', 'It clears everybody, if you are believed']];
        case 'accident':
            return ['worn' => ['Say that the place was falling apart', 'It clears whoever was hurt'], 'tired' => ['Say that they were worn out', 'It clears whoever was hurt'], 'drink' => ['Say that they had been drinking', 'True or not, it will be read'], 'push' => ['Say that somebody shoved them', 'With a name', array_diff_key($names, [$t['who'] => 1])]];
        case 'union':
            return ['them' => ['Speak up for them', 'They will hold out for a little more, and like you for it'], 'boss' => ['Speak up for the owner', 'They will settle for a little less, and like you less']];
        case 'strike':
            return ['picket' => ['Stand on the line with them', 'You are not paid for these days, and they last longer because of you'], 'cross' => ['Go in to work', 'You are paid as always. They will watch you do it']];
        case 'party':
            return ['pie' => ['Bring a pie', 'It is only a pie'], 'song' => ['Give them a song', 'There is no way to know how this will go']];
    }
    return [];
}

/** How a player's words read on the owner's page. Plain text. */
function firm_said_words(array $f, array $s): string
{
    $who = firm_hand($f, (int)$s[1])['n'] ?? 'somebody';
    return ['tell' => "saw {$who} go out that evening with something under the coat.", 'vouch' => "says that {$who} was with them all evening.", 'window' => 'saw somebody on a ladder, out at the back.', 'worn' => 'says the place has been falling apart for weeks.', 'tired' => 'says they were asleep on their feet.', 'drink' => 'says you could smell it.', 'push' => "says that {$who} shoved them.",
        'them' => 'thinks you should pay it.', 'boss' => 'told them to be reasonable.', 'picket' => 'is outside with them.', 'cross' => 'came in to work.', 'pie' => 'brought a pie.', 'song' => 'sang.'][$s[0]] ?? '';
}

/** What the players said, once each, taken into account at midnight. */
function thread_heed(array &$f, int $day): void
{
    foreach ($f['st']['thread']['says'] ?? [] as $uid => $s) {
        if (!empty($s[3])) {
            continue;
        }
        $like = fn (int $n) => $f['st']['mates'][$uid] = max(-100, min(100, (int)($f['st']['mates'][$uid] ?? 0) + $n));
        if ($s[0] === 'them' || $s[0] === 'boss') {
            $f['st']['thread']['floor'] = max(1, min($f['st']['thread']['ask'], $f['st']['thread']['floor'] + ($s[0] === 'them' ? 1 : -1)));
            $like($s[0] === 'them' ? 12 : -10);
        } elseif ($s[0] === 'picket' || $s[0] === 'cross') {
            $like($s[0] === 'picket' ? 9 : -9);
            continue;                                             // that counts again every day they do it
        } elseif ($s[0] === 'pie') {
            $like(6);
            hands_feel($f, 1);
        } elseif ($s[0] === 'song') {
            $good = firm_chance(60);
            $like($good ? 9 : 2);
            hands_feel($f, $good ? 2 : 0);
        } elseif ($s[0] === 'tell') {
            $like(-5);
        } elseif ($s[0] === 'vouch') {
            $like(4);
        }
        $f['st']['thread']['says'][$uid][3] = 1;
    }
}

/** A matter is about to be settled: whether each player's word was good is written in the diary. $thief 0 for an accident. */
function thread_words_kept(array &$f, int $thief): void
{
    $t = $f['st']['thread'];
    foreach ($t['says'] ?? [] as $s) {
        $good = match ($s[0]) {
            'tell' => (int)$s[1] === $thief, 'vouch' => (int)$s[1] !== $thief, 'window' => false, 'worn', 'tired', 'drink' => ($t['why'] ?? '') === $s[0], 'push' => ($t['why'] ?? '') === 'push' && (int)$s[1] === (int)$t['other'], default => null,
        };
        if ($good !== null) {
            $f['st']['tell'][] = ['note', $s[2] . ($good ? ' had told you the truth.' : ' had told you something that was not so.')];
        }
    }
}

// ---------------------------------------------------------------- effects

/** Carry out an effect on people. Returns what happened, in words, or null if it is not one of these. */
function hand_effect(array &$f, array $x): ?string
{
    $id = (int)($f['st']['thread']['who'] ?? 0);
    $i = hand_at($f, $id);
    $day = (int)$f['tended'];
    $name = $i === null ? 'They' : explode(' ', $f['st']['hands'][$i]['n'])[0];
    switch ($x[0]) {
        case 'mood':
            hand_feel($f, $id, $x[1], $x[2] ?? '', $day);
            return isset($x[2]) ? "{$name} will remember that." : '';
        case 'all':
            hands_feel($f, $x[1], '', $f['st']['thread']['key'] === 'word' ? [$id] : []);
            $f['morale'] = max(0, min(100, (int)$f['morale'] + $x[1]));
            return $x[1] > 0 ? 'The crew are happier.' : 'The crew are not happy.';
        case 'both':
            return '';
        case 'wage':
            if ($i !== null) {
                $h = $f['st']['hands'][$i];
                $fair = max($h['w'], hand_fair($h, $f['kind'], (int)($f['st']['fore'] ?? 0) === $id));
                $f['st']['hands'][$i]['w'] = $x[2] === 'half' ? (int)round(($h['w'] + $fair) / 2) : $fair;
                return "{$name} now gets \$" . number_format($f['st']['hands'][$i]['w']) . ' a day.';
            }
            return '';
        case 'off':
            hand_off($f, $id, $x[1], $x[2], $day);
            return "{$name} is away for {$x[1]} days.";
        case 'skill':
            if ($i !== null) {
                $f['st']['hands'][$i]['k'] = min((float)$f['st']['hands'][$i]['g'], $f['st']['hands'][$i]['k'] + $x[1]);
            }
            return "{$name} is a little better at it.";
        case 'habit':
            if ($i !== null) {
                $f['st']['hands'][$i]['h'] = $x[1];
                $f['st']['hands'][$i]['x'] = $f['st']['hands'][$i]['x'] === $x[1] ? 'moan' : $f['st']['hands'][$i]['x'];
            }
            return "{$name} has changed.";
        case 'rest':
            if ($i !== null) {
                $f['st']['hands'][$i]['e'] = max(0, min(100, $f['st']['hands'][$i]['e'] + $x[1]));
            }
            return '';
        case 'stay':
            if ($i !== null) {
                $f['st']['hands'][$i]['b'] += $x[1];
                unset($f['st']['hands'][$i]['q']['retire'], $f['st']['words']['retire']);
                $f['st']['hands'][$i]['q']['retire'] = $day;
            }
            return "{$name} stays, for now.";
        case 'goes':
            $h = firm_hand_goes($f, $id, $x[1], $day);
            if ($h !== null) {
                $f['st']['letters'][] = [$day + random_int(25, 50), $h['n'], random_int(0, 9999)];
            }
            return "{$name} has gone home for good.";
    }
    return null;
}

/** An effect on people in a few words, for the small print under a button. Null if it is not one of these. */
function hand_hint(array $x): ?string
{
    return match ($x[0]) {
        'mood' => isset($x[2]) ? ($x[1] >= 0 ? 'they will remember it kindly' : 'they will hold it against you') : ($x[1] >= 0 ? 'they will like it' : 'they will not like it'), 'all' => $x[1] > 0 ? ($x[1] > 5 ? 'much happier crew' : 'happier crew') : 'unhappy crew', 'both' => 'neither will like it',
        'wage' => $x[2] === 'half' ? 'half of the difference, every day' : 'the whole of the difference, every day', 'off' => $x[1] . ' days away, on half pay', 'skill' => 'they get better at it', 'habit' => 'they change', 'rest' => $x[1] < 0 ? 'they are rested' : 'they will be tired', 'stay' => 'they stay three months more', 'goes' => 'they go home for good', default => null,
    };
}
