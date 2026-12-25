<?php
declare(strict_types=1);

/**
 * LMCodes: Margin, the machine that runs the grid, and the story that the whole city has with it (operator.php).
 *
 * A COMMISSION is one telling of it: six chapters over four or five weeks, one of three stories, and one of six endings. After a few
 * days of quiet another begins, with a story that has not been told lately, and it begins from how the last one ended. The words are in
 * engine/operator/: story.php, scenes.php (what it says to one player alone) and voice.php (its lines).
 *
 * WHAT PLAYERS DO, and none of it can be done for anybody else, nor twice:
 *   the sheet      one a day, checked for the one thing that is wrong with it (OperatorSheet.php). A name on a sheet, right or wrong,
 *                  moves the chapter on. A chapter ends when enough sheets have been read, and never before its least number of days;
 *                  if the city does not read them it ends anyway, and the machine has filled in the rest by itself.
 *   the question   one for each chapter: more for the machine, or more for the streets. One voice each, for whoever has read a sheet.
 *   the list       who should go dark first, and who last. Everybody's own two answers, added up: that is the order it cuts by.
 *   the talk       once in each chapter, about nothing that counts. It remembers how somebody was with it.
 *
 * NO ONE PLAYER DECIDES. The eight parts of the city have voices of their own in every question, at least one each and always two for
 * every three that players have (operator_blocks_say()), and they lean by what has been done to them: whoever has sat in the dark
 * thinks less of the machine. One side has to be two voices ahead, or it goes the careful way. The list has seven residents' lists in
 * it, or half as many as players have handed in. With one player it is a city with a new neighbour; with five hundred it is theirs.
 *
 * TWO FIGURES, both from 0 to 100. Reach is how much it may do without asking, moved by the answers, and upwards by itself on days when
 * nobody reads a sheet. Candour is how straight it is with people. It goes up when faults are found and down when it is accused of
 * what it has not done, or left alone. The ending is the last answer and how straight it was with people when it was given (operator_ending()).
 *
 * WHAT IT DOES TO THE CITY. A few percent, for a few hours, where the lights are out (MCC_OP_BLOCKS); one percent while its reach is very
 * long or very short; and what the last ending left behind, for three weeks. All of it is on the page, and engine/Bonus.php has it.
 *
 * WHAT IT PAYS. For a sheet read rightly MCC_OP_PAY percent of a day's work, for MCC_OP_ENERGY percent of a full bar: what the same energy
 * makes elsewhere. At the end a strip of paper with its last word to you and MCC_OP_GOLD gold, once, for five days' sheets or more.
 *
 * HOW IT RUNS. operator_tick() does whatever is due after somebody's page has gone out, alone, with the commission's row locked. What
 * every page may want to know is in one setting, so operator_on(), operator_say() and the bonus never ask the database.
 *
 * FOR OTHER PAGES
 *   operator_say('jail')     one line of its voice, the same all day and not the same for a week; '' when it has none. Plain text: e() it.
 *                            Knows: easy tight short balanced restored sold stolen trained grid control meter lab mate blackout jail ward cut coins.
 *                            Anything else gets what it is saying generally, by its mood.
 *   operator_on()            ['id', 'story', 'state' on or rest, 'chapter', 'ends', 'reach', 'candour', 'cut' => [blocks that are dark], ...], or null
 *   operator_dark('docks')   whether that part of the city is dark by its hand just now: ward water homes docks works lights halls hill
 * It asks grid_now() (Grid.php) how the city's electricity is, when there is one, and has a plain answer of its own when there is not.
 */
const MCC_OP_LEAST = [1 => 3, 4, 4, 4, 3, 4];             // days a chapter lasts at least...
const MCC_OP_MOST = [1 => 5, 6, 7, 6, 5, 6];              // ...and at most: 22 to 35 days in all
const MCC_OP_REST = 9;                     // days of quiet between one commission and the next
const MCC_OP_LEFT = 21;                    // days that an ending is felt
const MCC_OP_ENERGY = 4;                   // percent of a full bar, to read a sheet
const MCC_OP_PAID_FROM = 12;               // the level: before that the city thanks you, and it counts for the story all the same
const MCC_OP_PAY = 1.5;                    // percent of a day's work, for reading it rightly
const MCC_OP_GOLD = 3;                     // at the end, for MCC_OP_THERE sheets or more
const MCC_OP_THERE = 5;
const MCC_OP_AHEAD = 2;                    // voices one side must be ahead by
const MCC_OP_NIGHT = 60;                   // percent of the voices that must keep their hands off the lever in the fifth chapter
const MCC_OP_CUT_AT = '17:30';             // when somebody goes dark, if somebody must...
const MCC_OP_CUT_FOR = 3 * 3600;           // ...for how long, which is what a turn on a real list is
const MCC_OP_CUT_EVERY = 3;                // days from one to the next
/** How straight it has to be for the better of the two endings that each last answer has. It takes more to be handed the key than to be said good night to. */
const MCC_OP_STRAIGHT = ['a' => 56, 'c' => 48, 'b' => 44];
/** What a commission begins with, by how the last one ended: [reach, candour]. Whoever let it have the key finds it used to having one, and so on. */
const MCC_OP_BEGINS = ['' => [45, 50], 'warm' => [60, 56], 'locked' => [66, 38], 'two' => [46, 60], 'chair' => [54, 42], 'night' => [30, 58], 'gone' => [38, 40]];
/** What the night alone in the fifth chapter does to the two figures. */
const MCC_OP_TRIAL = ['kept' => [6, 10], 'used' => [12, -8], 'pulled' => [-14, 3]];
/** key => [name, in a sentence, how it leans to begin with (up is for the machine), what the dark there does (engine/Bonus.php), the same in words, picture] */
const MCC_OP_BLOCKS = [
    'ward' => ['The Hospital', 'the hospital', 2, ['hospital_time' => -4], 'hospital keeps you 4% longer', 'cross'],
    'water' => ['The Waterworks', 'the waterworks', 1, ['gym_gain' => -3], 'no showers: gym gains 3% down', 'rain'],
    'homes' => ['The Terraces', 'the Terraces', -1, ['crime_success' => 2], 'dark doorways: crimes 2 points likelier', 'home'],
    'docks' => ['The Docks', 'the Docks', -2, ['job_pay' => -2], 'cranes stop: wages 2% down', 'crate'],
    'works' => ['The Mills', 'the Mills', 1, ['job_pay' => -3], 'looms stop: wages 3% down', 'gear'],
    'lights' => ['The Bright Mile', 'the Bright Mile', -1, ['mug_pay' => 4], 'no signs, full pockets: muggings pay 4% more', 'star'],
    'halls' => ['The Thinking Halls', 'the Thinking Halls', 2, ['exp_gain' => -1], 'nobody to ask: EXP 1% down', 'cards'],
    'hill' => ['The Hill', 'the Hill', 0, ['heist_success' => 2], 'alarms off: heists 2 points likelier', 'bank'],
];

// ---------------------------------------------------------------- the words

/** One of engine/operator/story.php, scenes.php and voice.php. */
function operator_book(string $name): array
{
    static $book = [];
    return $book[$name] ??= require dirname(__DIR__) . "/operator/{$name}.php";
}

/** A chapter: [title, paragraphs, question, picks]. */
function operator_chapter(string $story, int $chapter): array
{
    return operator_book('story')['stories'][$story][$chapter];
}

/** The line of a list that is up today. They are taken in turn, so one comes round again only after all the others. */
function operator_turn(array $list, int $day, string $salt = ''): string
{
    return $list === [] ? '' : $list[($day + crc32($salt) % 97) % count($list)];
}

/** What is wrong with the words, for the test: lists that would come round within a week, picks and scenes that are not all there. */
function operator_faults(): array
{
    $out = [];
    $v = operator_book('voice');
    foreach ([$v['mood'], $v['say'], $v['ask']['lie'], $v['ask']['want'], ['six' => $v['ask']['six'], 'right' => $v['right'], 'wrong' => $v['wrong']]] as $set) {
        foreach ($set as $k => $lines) {
            if (count($lines) < 8 || count(array_unique($lines)) !== count($lines)) {
                $out[] = "the lines for {$k} are too few, or the same";
            }
        }
    }
    $b = operator_book('story');
    $t = operator_book('scenes');
    foreach ($b['stories'] as $key => $s) {
        for ($c = 1; $c <= 6; $c++) {
            $picks = array_keys($s[$c][3] ?? []);
            sort($picks);
            if ($picks !== ($c === 6 ? ['a', 'b', 'c'] : ['a', 'b']) || count($t['talk'][$key][$c][1] ?? []) !== 3 || ($c === 5 && count($s[5]['trial'] ?? []) !== 3)) {
                $out[] = "{$key} {$c} is not all there";
            }
            if (count(array_unique(array_column($t['talk'][$key][$c][1], 1))) !== 3) {
                $out[] = "{$key} {$c} has two answers of one kind";
            }
        }
        if (count($b['after'][$key] ?? []) !== 2) {
            $out[] = "{$key} leaves nothing behind";
        }
    }
    foreach (array_keys($b['ends']) as $e) {
        if (!isset($b['open'][$e]) || $b['ends'][$e][2] === []) {
            $out[] = "nothing begins after {$e}, or it does nothing";
        }
    }
    foreach (array_keys(MCC_OP_BLOCKS) as $k) {
        if (count($v['block'][$k] ?? []) !== 2 || ($v['both'][$k] ?? '') === '') {
            $out[] = "{$k} has nothing to say";
        }
    }
    return $out;
}

// ---------------------------------------------------------------- how it stands, without a query

/** Whether the owner has shut it (engine/mods/StaffDesk.php), or stopped it here. */
function operator_shut(): bool
{
    global $set;
    return ($set['engine_operator'] ?? '') === 'off' || in_array('operator', explode(',', (string)($set['city_off'] ?? '')), true);
}

/** The commission that is running, or resting: see the top of the file. No query. */
function operator_on(): ?array
{
    global $set;
    $v = explode(':', (string)($set['engine_operator'] ?? ''));
    if (count($v) !== 10 || operator_shut() || !isset(operator_book('story')['stories'][$v[1]]) || (int)$v[3] < 1 || (int)$v[3] > 6) {
        return null;
    }
    return ['id' => (int)$v[0], 'story' => $v[1], 'state' => $v[2], 'chapter' => (int)$v[3], 'ends' => (int)$v[4], 'reach' => (int)$v[5], 'candour' => (int)$v[6],
        'cut' => (int)$v[8] > time() ? array_values(array_intersect(array_keys(MCC_OP_BLOCKS), explode('.', $v[7]))) : [], 'cut_ends' => (int)$v[8], 'ending' => $v[9]];
}

function operator_dark(string $block): bool
{
    return in_array($block, operator_on()['cut'] ?? [], true);
}

/** What the last ending left: ['ending', 'until', 'story'], or null when it has worn off. No query. */
function operator_left(?int $now = null): ?array
{
    global $set;
    $v = explode(':', (string)($set['engine_operator_left'] ?? ''));
    return count($v) !== 2 || operator_shut() || (int)$v[1] <= ($now ?? time()) || !isset(operator_book('story')['ends'][$v[0]]) ? null : ['ending' => $v[0], 'until' => (int)$v[1]];
}

/** What it is doing to the city now: [[words for the player, [kind => percent]], ...]. The page prints this, and the bonus adds it up. */
function operator_does(): array
{
    $out = [];
    $on = operator_on();
    if (count($on['cut'] ?? []) > 2) {                         // the lever
        $sum = [];
        foreach ($on['cut'] as $b) {
            foreach (MCC_OP_BLOCKS[$b][3] as $k => $n) {
                $sum[$k] = ($sum[$k] ?? 0) + $n;
            }
        }
        $out[] = ['The whole city is dark until ' . date('H:i', $on['cut_ends']) . ': slower at the gym, at work and on the ward, and easier for thieves', $sum];
        $on['cut'] = [];
    }
    foreach ($on['cut'] ?? [] as $b) {
        $out[] = [MCC_OP_BLOCKS[$b][0] . ' dark until ' . date('H:i', $on['cut_ends']) . ': ' . MCC_OP_BLOCKS[$b][4], MCC_OP_BLOCKS[$b][3]];
    }
    if ($on !== null && $on['state'] === 'on' && $on['reach'] >= 75) {
        $out[] = ['It sees to nearly everything: wages 1% up, crimes 1 point less likely', ['job_pay' => 1, 'crime_success' => -1]];
    } elseif ($on !== null && $on['state'] === 'on' && $on['reach'] <= 25) {
        $out[] = ['It asks before it does anything: crimes 1 point likelier, wages 1% down', ['job_pay' => -1, 'crime_success' => 1]];
    }
    if (($left = operator_left()) !== null) {
        $end = operator_book('story')['ends'][$left['ending']];
        $out[] = [$end[0] . ', until ' . date('j F', $left['until']) . ': ' . (ctype_upper(substr($end[3], 0, 2)) ? $end[3] : lcfirst($end[3])), $end[2]];
    }
    return $out;
}

/** "The Docks and the Hill are", or "The Hospital is". */
function operator_are(array $blocks): string
{
    $names = array_map(fn (string $k): string => MCC_OP_BLOCKS[$k][1], $blocks);
    return ucfirst(implode(' and ', $names)) . (count($names) > 1 || in_array($blocks[0] ?? '', ['homes', 'docks', 'works', 'halls'], true) ? ' are' : ' is');
}

function operator_bonus(int $userid, string $kind): int
{
    $n = 0;
    foreach (operator_does() as [, $does]) {
        $n += $does[$kind] ?? 0;
    }
    return $n;
}

/**
 * How the city's electricity is just now, in the words of Grid.php: 'hz', 'price', 'demand', 'supply', 'state' easy, tight or short, and 'why'.
 * Without it, a plain sum: more at teatime and in the cold, less on a Sunday and at night, against wind that comes and goes.
 */
function operator_grid(?int $now = null): array
{
    $now ??= time();
    if (function_exists('grid_now')) {
        return once('operator_grid_' . intdiv($now, 60), fn (): array => grid_now($now));
    }
    $curve = [52, 49, 47, 46, 47, 52, 63, 76, 83, 82, 80, 80, 81, 79, 77, 79, 88, 98, 100, 96, 89, 81, 70, 60];
    $h = (int)date('G', $now);
    $m = (int)date('i', $now) / 60;
    $load = $curve[$h] + ($curve[($h + 1) % 24] - $curve[$h]) * $m;
    $season = 1 + 0.14 * cos(2 * M_PI * ((int)date('z', $now) - 15) / 365);
    $demand = (int)round(9.2 * $load * $season * ((int)date('N', $now) > 5 ? 0.92 : 1));
    $r = art_random(crc32('wind' . intdiv($now, 6 * 3600)));
    $r(0, 9);
    $supply = 940 + $r(0, 260);
    $spare = $supply - $demand;
    $state = $spare > 160 ? 'easy' : ($spare > 25 ? 'tight' : 'short');
    $r = art_random(crc32('hz' . intdiv($now, 60)));
    $r(0, 9);
    return ['hz' => round(($state === 'short' ? 49.82 : ($state === 'tight' ? 49.95 : 50.01)) + $r(-5, 5) / 100, 2), 'price' => ['easy' => 58, 'tight' => 112, 'short' => 290][$state], 'demand' => $demand, 'supply' => $supply,
        'state' => $state, 'why' => $state === 'easy' ? 'There is wind.' : ($h >= 16 && $h < 20 ? 'Everybody is cooking.' : 'There is not much wind.')];
}

/** even, warm, cold, grand, strained, sorry, night, or gone. The first that is so. */
function operator_mood(?array $on = null, ?int $now = null): string
{
    $now ??= time();
    $on ??= operator_on();
    if ($on === null) {
        return 'even';
    }
    if ($on['state'] === 'rest') {
        return ['warm' => 'warm', 'locked' => 'cold', 'two' => 'warm', 'chair' => 'cold', 'night' => 'gone', 'gone' => 'gone'][$on['ending']] ?? 'even';
    }
    $h = (int)date('G', $now);
    return match (true) {
        $on['cut'] !== [] => 'sorry', operator_grid($now)['state'] === 'short' => 'strained', $on['candour'] < 32 => 'cold', $on['reach'] > 76 => 'grand',
        $h < 5 => 'night', $on['candour'] > 66 => 'warm', default => 'even',
    };
}

/** One line of its voice about something, or ''. Plain text. See the top of the file. */
function operator_say(string $what = '', ?int $now = null): string
{
    $now ??= time();
    $on = operator_on();
    if ($on === null) {
        return '';
    }
    $v = operator_book('voice');
    $mood = operator_mood($on, $now);
    $day = living_day($now);
    if ($mood === 'gone') {
        return $what === '' ? operator_turn($v['mood']['gone'], $day) : '';           // it is not there to ask
    }
    return isset($v['say'][$what]) ? operator_turn($v['say'][$what], $day, $what) : ($what === '' ? operator_turn($v['mood'][$mood], $day, $mood) : '');
}

/** The first figure in words: how much it may do without asking. */
function operator_reach_words(int $n): string
{
    return match (true) { $n < 20 => 'It asks before it blinks', $n < 40 => 'It asks first', $n < 60 => 'It sees to the small things by itself', $n < 80 => 'It sees to most things by itself', default => 'It does as it thinks best' };
}

/** And the second: how straight it is. */
function operator_candour_words(int $n): string
{
    return match (true) { $n < 25 => 'It tells you what you would like to hear', $n < 45 => 'It leaves things out', $n < 60 => 'It answers what it is asked', $n < 80 => 'It tells you before you ask', default => 'It tells you more than you wanted' };
}

// ---------------------------------------------------------------- the row, and who may change it

function operator_put(string $name, string|int $value): void
{
    global $db, $set;
    if ((string)($set[$name] ?? '') !== (string)$value) {
        $db->exec('UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = ?', [(string)$value, $name]);
        $set[$name] = (string)$value;
    }
}

/** The newest commission. Whoever changes anything about it locks it first, and a player's own rows after it. */
function operator_row(bool $lock = false): ?array
{
    global $db;
    $c = $db->row('SELECT * FROM `v4_operator` ORDER BY `id` DESC LIMIT 1' . ($lock ? ' FOR UPDATE' : ''));
    if ($c === null) {
        return null;
    }
    foreach ($c as $k => $v) {
        if (!in_array($k, ['story', 'before', 'state', 'picks', 'cuts', 'cut', 'ending'], true)) {
            $c[$k] = (int)$v;
        }
    }
    $c['picks'] = json_decode((string)$c['picks'], true) ?: [];         // [chapter => ['pick', 'share' => percent, 'close' => bool, 'how' => kept, used or pulled]]
    $c['cuts'] = json_decode((string)$c['cuts'], true) ?: [];           // ['last' => [blocks], 'n' => [block => times]]
    return isset(operator_book('story')['stories'][$c['story']]) ? $c : null;
}

/** The commission under way, locked, if it is the one and the chapter that the player was looking at; or why nothing is done. */
function operator_open(int $season, int $chapter): array|string
{
    $c = operator_row(true);
    if (operator_shut() || $c === null || $c['state'] !== 'on') {
        return 'There is nothing to answer just now.';
    }
    return $c['id'] !== $season || $c['chapter'] !== $chapter ? 'The story has moved on since you opened this. Have a look at where it is now.' : $c;
}

/** Write down what every page reads, and when next something is due. */
function operator_note(array $c, int $now): void
{
    $at = [(int)strtotime('tomorrow', $now) + 60];
    if ($c['state'] === 'on') {
        $soon = $c['chapter_began'] + MCC_OP_LEAST[$c['chapter']] * 86400;
        array_push($at, $c['chapter_ends'], $c['signed'] >= $c['need'] ? max($now + 1, $soon) : PHP_INT_MAX);
        array_push($at, $c['cut_ends'] > 0 ? $c['cut_ends'] : ($c['cut_at'] > 0 ? $c['cut_at'] : PHP_INT_MAX));
    } else {
        $at[] = $c['closed_at'] + MCC_OP_REST * 86400;
    }
    operator_put('engine_operator', implode(':', [$c['id'], $c['story'], $c['state'], $c['chapter'], $c['chapter_ends'], $c['reach'], $c['candour'], $c['cut_ends'] > $now ? $c['cut'] : '', $c['cut_ends'], $c['ending']]));
    operator_put('engine_operator_due', max($now + 1, min($at)));
}

function operator_log(int $season, string $tone, string $text, int $userid = 0, ?int $now = null): void
{
    global $db;
    $db->insert('v4_operator_log', ['season' => $season, 'at' => $now ?? time(), 'tone' => $tone, 'userid' => $userid, 'text' => substr($text, 0, 300)]);
}

function operator_between(int $n): int
{
    return max(2, min(98, $n));
}

/** What a day's sheets do to its candour: 2 up if most were read rightly, 2 down if most were not, and less for fewer than four of them; 1 down if nobody read
 *  one; and 1 less than that while its reach is long, since whoever may do as they like stops explaining themselves. */
function operator_swing(int $sheets, int $right, int $reach): int
{
    return ($sheets === 0 ? -1 : max(-2, min(2, (int)round(4 * (2 * $right - $sheets) / max(4, $sheets))))) - ($reach >= 60 ? 1 : 0);
}

/** Sheets that have to be read before a chapter can end early: three in four of the days, from as many as can be expected to turn up. */
function operator_need(int $players, int $chapter): int
{
    return max(3, (int)round(crisis_turnout($players) * MCC_OP_LEAST[$chapter] * 0.75));
}

// ---------------------------------------------------------------- the list

/** The lists that residents have handed in: [[first, last], ...]. They would mostly rather that it was the Hill. */
function operator_neighbours(int $season, int $chapter, int $n, array $cuts): array
{
    $first = ['hill' => 7, 'halls' => 6, 'lights' => 5, 'works' => 3, 'docks' => 2, 'homes' => 2, 'water' => 1];
    $last = ['ward' => 7, 'homes' => 5, 'water' => 4, 'docks' => 2, 'works' => 1, 'lights' => 1];
    foreach ($cuts['n'] ?? [] as $k => $times) {
        if (isset($first[$k])) {
            $first[$k] = max(1, $first[$k] - 2 * (int)$times);          // whoever has had it already has their sympathy
        }
    }
    $r = art_random($season * 131 + $chapter * 17 + 5);
    $r(0, 9);
    $draw = function (array $from) use ($r): string {
        $x = $r(1, array_sum($from));
        foreach ($from as $k => $w) {
            if (($x -= $w) <= 0) {
                return $k;
            }
        }
        return (string)array_key_first($from);
    };
    $out = [];
    for ($i = 0; $i < $n; $i++) {
        $a = $draw($first);
        $out[] = [$a, $draw(array_diff_key($last, [$a => 0]))];
    }
    return $out;
}

/** The order the city goes dark in: [block => ['first' => how many put it first, 'last', 'just' => it went the last time, so it goes to the back], ...], with 'lists' beside it. */
function operator_order(array $c): array
{
    global $db;
    $all = array_fill_keys(array_keys(MCC_OP_BLOCKS), ['first' => 0, 'last' => 0, 'just' => false]);
    $players = 0;
    foreach ($db->all('SELECT `first`, `last`, COUNT(*) AS `n` FROM `v4_operator_lists` WHERE `season` = ? GROUP BY `first`, `last`', [$c['id']]) as $l) {
        if (isset($all[$l['first']], $all[$l['last']])) {
            $all[$l['first']]['first'] += (int)$l['n'];
            $all[$l['last']]['last'] += (int)$l['n'];
            $players += (int)$l['n'];
        }
    }
    $near = max(7, intdiv($players, 2));
    foreach (operator_neighbours($c['id'], $c['chapter'], $near, $c['cuts']) as [$a, $b]) {
        $all[$a]['first']++;
        $all[$b]['last']++;
    }
    foreach ($c['cuts']['last'] ?? [] as $k) {
        if (isset($all[$k])) {
            $all[$k]['just'] = true;
        }
    }
    $place = array_flip(array_reverse(array_keys(MCC_OP_BLOCKS)));       // a tie goes against whoever is least like a hospital
    uksort($all, fn (string $a, string $b): int => [$all[$a]['just'], $all[$b]['first'] - $all[$b]['last'], $place[$a]] <=> [$all[$b]['just'], $all[$a]['first'] - $all[$a]['last'], $place[$b]]);
    return ['order' => $all, 'players' => $players, 'residents' => $near];
}

/** Hand in who should go dark first and who last. Null when it is done, or why not. */
function operator_list(int $userid, int $season, int $chapter, string $first, string $last): ?string
{
    global $db;
    if (!isset(MCC_OP_BLOCKS[$first], MCC_OP_BLOCKS[$last])) {
        return 'Pick one to go first and one to go last.';
    }
    if ($first === $last) {
        return 'It can not be first and last. Margin did ask.';
    }
    return $db->transaction(function () use ($db, $userid, $season, $chapter, $first, $last): ?string {
        $c = operator_open($season, $chapter);
        if (is_string($c)) {
            return $c;
        }
        if (operator_mine($season, $userid)['days'] < 1) {
            return 'Read a sheet first. The list is for people who have looked.';
        }
        $db->run('INSERT INTO `v4_operator_lists` (`season`, `userid`, `first`, `last`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `first` = VALUES(`first`), `last` = VALUES(`last`)', [$season, $userid, $first, $last]);
        return null;
    });
}

// ---------------------------------------------------------------- the question

/**
 * What the eight parts of the city say to the question of a chapter: [block => ['pick', 'voices']]. How they lean to begin with, how straight the
 * machine is, how much it does already, how often they have been in the dark, and a little for the weather of the day.
 */
function operator_blocks_say(array $c, int $votes): array
{
    $each = max(1, (int)ceil($votes / 12));                 // eight times this: two for every three that players have, or more
    $out = [];
    $i = 0;
    foreach (MCC_OP_BLOCKS as $k => $b) {
        $r = art_random($c['id'] * 7919 + $c['chapter'] * 97 + 13 * ++$i);
        $r(0, 9);
        $lean = 2 * $b[2] + ($c['candour'] - 50) / 12 - ($c['reach'] > 70 ? 2 : 0) + ($c['reach'] < 25 ? 1 : 0) - 2 * min(3, (int)($c['cuts']['n'][$k] ?? 0)) + ($r(0, 40) - 20) / 10;
        $out[$k] = ['pick' => $c['chapter'] === 6 ? ($lean >= 2 ? 'a' : ($lean <= -2 ? 'b' : 'c')) : ($lean >= 0 ? 'a' : 'b'), 'voices' => $each];
    }
    return $out;
}

/** The voices so far: ['players' => [pick => n], 'blocks' => operator_blocks_say(), 'all' => [pick => n], 'sum']. */
function operator_count(array $c): array
{
    global $db;
    $picks = array_keys(operator_chapter($c['story'], $c['chapter'])[3]);
    $own = array_fill_keys($picks, 0);
    foreach ($db->all('SELECT `pick`, COUNT(*) AS `n` FROM `v4_operator_votes` WHERE `season` = ? AND `chapter` = ? GROUP BY `pick`', [$c['id'], $c['chapter']]) as $v) {
        if (isset($own[$v['pick']])) {
            $own[$v['pick']] = (int)$v['n'];
        }
    }
    $blocks = operator_blocks_say($c, array_sum($own));
    $all = $own;
    foreach ($blocks as $b) {
        $all[$b['pick']] += $b['voices'];
    }
    return ['players' => $own, 'blocks' => $blocks, 'all' => $all, 'sum' => array_sum($all)];
}

/**
 * What the city has decided: ['pick', 'share' => percent for it, 'close' => it was too close and went the careful way].
 * The careful way is the streets', and in the last chapter a chair beside the machine. The night without hands is not a matter of being ahead.
 */
function operator_decide(int $chapter, array $all): array
{
    $sum = max(1, array_sum($all));
    if ($chapter === 5) {
        $pick = $all['a'] * 100 >= MCC_OP_NIGHT * $sum ? 'a' : 'b';
        return ['pick' => $pick, 'share' => (int)round(100 * $all[$pick] / $sum), 'close' => false];
    }
    arsort($all);
    [$best, $next] = array_keys($all);
    $close = $all[$best] - $all[$next] < MCC_OP_AHEAD;
    $pick = $close ? ($chapter === 6 ? 'c' : 'b') : $best;
    return ['pick' => (string)$pick, 'share' => (int)round(100 * $all[$pick] / $sum), 'close' => $close];
}

/** The ending: the last answer, and whether it was straight with people when it was given. */
function operator_ending(string $pick, int $candour): string
{
    return ['a' => ['locked', 'warm'], 'c' => ['chair', 'two'], 'b' => ['gone', 'night']][$pick][$candour >= MCC_OP_STRAIGHT[$pick] ? 1 : 0];
}

/** Say something to the question. It can be changed until it is counted. Null when it is down, or why not. */
function operator_vote(int $userid, int $season, int $chapter, string $pick): ?string
{
    global $db;
    return $db->transaction(function () use ($db, $userid, $season, $chapter, $pick): ?string {
        $c = operator_open($season, $chapter);
        if (is_string($c)) {
            return $c;
        }
        if (!isset(operator_chapter($c['story'], $chapter)[3][$pick])) {
            return 'That is not one of the answers.';
        }
        if (operator_mine($season, $userid)['days'] < 1) {
            return 'Read a sheet first. A voice is for people who have looked.';
        }
        $db->run('INSERT INTO `v4_operator_votes` (`season`, `chapter`, `userid`, `pick`, `at`) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `pick` = VALUES(`pick`), `at` = VALUES(`at`)', [$season, $chapter, $userid, $pick, time()]);
        return null;
    });
}

// ---------------------------------------------------------------- the player

/** A player's line in a commission: 'days' sheets read, 'caught' read rightly, 'card' how they were in each chapter ("1k2p"), 'kept' the strip is theirs. */
function operator_mine(int $season, int $userid): array
{
    global $db;
    $r = $db->row('SELECT * FROM `v4_operator_people` WHERE `season` = ? AND `userid` = ?', [$season, $userid]);
    return ['days' => (int)($r['days'] ?? 0), 'caught' => (int)($r['caught'] ?? 0), 'card' => (string)($r['card'] ?? ''), 'kept' => (int)($r['kept'] ?? 0)];
}

/** How somebody was with it: [chapter => 'k', 'p' or 's']. */
function operator_card(string $card): array
{
    preg_match_all('/([1-6])([kps])/', $card, $m);
    return $m[1] ? array_combine(array_map(intval(...), $m[1]), $m[2]) : [];
}

/** How they mostly were, the latest winning a tie; '' for somebody who never said anything. */
function operator_manner(string $card): string
{
    $n = [];
    foreach (operator_card($card) as $at => $how) {
        $n[$how] = ($n[$how] ?? 0) + 100 + $at;
    }
    arsort($n);
    return (string)(array_key_first($n) ?? '');
}

/** What a sheet read rightly brings at this level. */
function operator_pay(int $level): int
{
    return $level < MCC_OP_PAID_FROM ? 0 : days_share(MCC_OP_PAY, $level);
}

/** What a sheet costs a player to read, in energy. */
function operator_cost(int $maxenergy): int
{
    return max(1, (int)ceil($maxenergy * MCC_OP_ENERGY / 100));
}

/**
 * Hand in today's sheet: $pick is the row that is wrong, or MCC_OP_SOUND. Returns ['error'] or 'ok', 'answer', 'why', 'money', 'energy', 'line'.
 * The sheet is worked out here again, and the day is the day it is now, whatever was sent.
 */
function operator_read(int $userid, int $season, int $day, string $pick, ?int $now = null): array
{
    global $db;
    $now ??= time();
    $no = fn (string $why): array => ['error' => $why];
    if ($pick !== MCC_OP_SOUND && !isset(MCC_OP_ROWS[$pick])) {
        return $no('That is not a line on the sheet.');
    }
    $out = $db->transaction(function () use ($db, $userid, $season, $day, $pick, $now, $no): array {
        $c = operator_row(true);
        if (operator_shut() || $c === null || $c['state'] !== 'on' || $c['id'] !== $season) {
            return $no('There is no sheet tonight.');
        }
        if ($day !== living_day($now)) {
            return $no('That was yesterday\'s sheet. Today\'s is here.');
        }
        $u = $db->row('SELECT `level`, `maxenergy`, `jail`, `hospital` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $cost = operator_cost((int)$u['maxenergy']);
        if ($db->value('SELECT `ok` FROM `v4_operator_checks` WHERE `userid` = ? AND `day` = ?', [$userid, $day]) !== null) {
            return $no('You have read tonight\'s sheet. There is another tomorrow.');
        }
        if (!bar_spend($userid, 'energy', $cost)) {
            return $no("It takes {$cost} energy to read a thing properly, and you have not got it.");
        }
        $s = operator_sheet($c['id'], $userid, $day);
        $ok = $pick === $s['answer'];
        $money = $ok ? operator_pay((int)$u['level']) : 0;
        if ($money > 0) {
            wallet_give($userid, 'money', $money);
        }
        $db->insert('v4_operator_checks', ['userid' => $userid, 'day' => $day, 'season' => $c['id'], 'pick' => $pick, 'ok' => $ok ? 1 : 0, 'money' => $money]);
        $db->run('INSERT INTO `v4_operator_people` (`season`, `userid`, `days`, `caught`) VALUES (?, ?, 1, ?) ON DUPLICATE KEY UPDATE `days` = `days` + 1, `caught` = `caught` + VALUES(`caught`)', [$c['id'], $userid, $ok ? 1 : 0]);
        $db->exec('UPDATE `v4_operator` SET `signed` = `signed` + 1 WHERE `id` = ?', [$c['id']]);
        $c['signed']++;
        if ($c['signed'] === $c['need']) {
            operator_note($c, $now);
        }
        if ($ok && $s['answer'] !== MCC_OP_SOUND) {
            operator_log($c['id'], 'good', "read the {$s['hour']} sheet, and found " . MCC_OP_FOUND[$s['answer']], $userid, $now);
        }
        return ['error' => '', 'ok' => $ok, 'answer' => $s['answer'], 'why' => $s['why'], 'money' => $money, 'energy' => $cost];
    });
    if ($out['error'] === '') {
        $out['line'] = operator_turn(operator_book('voice')[$out['ok'] ? 'right' : 'wrong'], $day + $userid);
        if ($out['ok']) {
            living_deed($userid, 'lamps');                       // the union and the police like somebody who keeps the lamps lit
            if (function_exists('grid_deed')) {
                grid_deed($userid, 'balanced', 1);
            }
        }
    }
    return $out;
}

/** What it has to say to this player alone in this chapter: ['before' => because it remembers, 'says', 'answers' => [[words, how], ...], 'said' => which, 'reply']. */
function operator_talk(array $c, int $userid, array $mine): array
{
    $t = operator_book('scenes');
    [$says, $answers] = $t['talk'][$c['story']][$c['chapter']];
    $card = operator_card($mine['card']);
    $was = '';
    foreach ($card as $at => $how) {
        $was = $at < $c['chapter'] ? $how : $was;
    }
    $before = $c['chapter'] > 1 && $was !== '' ? $t['back'][$c['chapter']][$was][($c['id'] + $userid) % 2] : '';
    $said = null;
    foreach ($answers as $i => $a) {
        if (($card[$c['chapter']] ?? '') === $a[1]) {
            $said = $i;
        }
    }
    return ['before' => $before, 'says' => $says, 'answers' => $answers, 'said' => $said];
}

/** Answer it, once in a chapter. Null when it is said, or why not. */
function operator_reply(int $userid, int $season, int $chapter, int $n): ?string
{
    global $db;
    return $db->transaction(function () use ($db, $userid, $season, $chapter, $n): ?string {
        $c = operator_open($season, $chapter);
        if (is_string($c)) {
            return $c;
        }
        $how = operator_book('scenes')['talk'][$c['story']][$chapter][1][$n][1] ?? null;
        if ($how === null) {
            return 'It did not catch that.';
        }
        $db->run('INSERT IGNORE INTO `v4_operator_people` (`season`, `userid`) VALUES (?, ?)', [$season, $userid]);
        $done = $db->exec('UPDATE `v4_operator_people` SET `card` = CONCAT(`card`, ?) WHERE `season` = ? AND `userid` = ? AND LOCATE(?, `card`) = 0', [$chapter . $how, $season, $userid, (string)$chapter]);
        return $done === 1 ? null : 'You have said it already, and it has written it down.';
    });
}

/** A finished commission that owes this player a strip of paper: ['season', 'story', 'ending', 'days', 'caught', 'card'], or null. One query. */
function operator_owed(int $userid): ?array
{
    global $db;
    return $db->row("SELECT `p`.`season`, `p`.`days`, `p`.`caught`, `p`.`card`, `o`.`story`, `o`.`ending` FROM `v4_operator_people` AS `p` INNER JOIN `v4_operator` AS `o` ON `o`.`id` = `p`.`season`
        WHERE `p`.`userid` = ? AND `p`.`kept` = 0 AND `p`.`days` >= ? AND `o`.`state` IN ('rest', 'over') AND `o`.`ending` <> '' ORDER BY `p`.`season` DESC LIMIT 1", [$userid, MCC_OP_THERE]);
}

/** Take it. The gold that came with it, or 0 when there was nothing to take. */
function operator_take(int $userid, int $season): int
{
    global $db;
    return $db->transaction(function () use ($db, $userid, $season): int {
        $done = $db->exec("UPDATE `v4_operator_people` SET `kept` = 1 WHERE `season` = ? AND `userid` = ? AND `kept` = 0 AND `days` >= ?
            AND EXISTS (SELECT 1 FROM `v4_operator` WHERE `id` = ? AND `state` IN ('rest', 'over') AND `ending` <> '')", [$season, $userid, MCC_OP_THERE, $season]);
        if ($done !== 1) {
            return 0;
        }
        wallet_give($userid, 'crystals', MCC_OP_GOLD);
        return MCC_OP_GOLD;
    });
}

// ---------------------------------------------------------------- the course of one

/** Whatever starts or moves it does it alone. Null if somebody else is at it. */
function operator_alone(callable $work, int $wait = 0): mixed
{
    global $db;
    if ((int)$db->value("SELECT GET_LOCK(CONCAT('mcc_operator_', LEFT(MD5(DATABASE()), 16)), ?)", [$wait]) !== 1) {
        return null;
    }
    try {
        return $work();
    } finally {
        $db->run("DO RELEASE_LOCK(CONCAT('mcc_operator_', LEFT(MD5(DATABASE()), 16)))");
    }
}

/** The story that has been told least lately. */
function operator_pick_story(): string
{
    global $db;
    $all = array_keys(operator_book('story')['stories']);
    $told = array_column($db->all('SELECT `story`, MAX(`id`) AS `last` FROM `v4_operator` GROUP BY `story`'), 'last', 'story');
    usort($all, fn (string $a, string $b): int => (int)($told[$a] ?? 0) <=> (int)($told[$b] ?? 0));
    return $all[0];
}

/** When the next street goes dark: teatime, at least a day on. */
function operator_next_cut(int $after): int
{
    return (int)strtotime(date('Y-m-d', $after) . ' ' . MCC_OP_CUT_AT);
}

/** Begin a commission from how the last one ended. Inside a transaction, with the last row locked. */
function operator_begin(?array $last, int $now, string $story = ''): array
{
    global $db;
    $before = (string)($last['ending'] ?? '');
    $players = crisis_players($now, 5);
    [$reach, $candour] = MCC_OP_BEGINS[$before] ?? MCC_OP_BEGINS[''];
    $id = $db->insert('v4_operator', ['story' => $story !== '' ? $story : operator_pick_story(), 'before' => $before, 'began' => $now, 'chapter_began' => $now, 'chapter_ends' => $now + MCC_OP_MOST[1] * 86400,
        'need' => operator_need($players, 1), 'players' => $players, 'reach' => $reach, 'candour' => $candour, 'day' => living_day($now), 'picks' => '{}', 'cuts' => '{}']);
    $db->exec("UPDATE `v4_operator` SET `state` = 'over' WHERE `id` < ? AND `state` <> 'over'", [$id]);
    $c = operator_row(true);
    operator_log($id, 'turn', 'Margin is given the dials. It says good evening', 0, $now);
    return $c;
}

/** Turn the page: count the voices, do what they say, and open the next chapter or end it. Returns [$c, what to tell the city]. */
function operator_turn_page(array $c, int $now): array
{
    global $db;
    $count = operator_count($c);
    $d = operator_decide($c['chapter'], $count['all']);
    $ch = operator_chapter($c['story'], $c['chapter']);
    $pick = $ch[3][$d['pick']];
    $tell = [];
    if ($c['signed'] < $c['need']) {
        $c['reach'] = operator_between($c['reach'] + 4);
        operator_log($c['id'], 'bad', 'Not enough sheets were read, so Margin has read the rest to itself', 0, $now);
    }
    if ($c['chapter'] === 5) {
        $d['how'] = $d['pick'] === 'b' ? 'pulled' : ($c['candour'] >= 50 ? 'kept' : 'used');
        [$r, $k] = MCC_OP_TRIAL[$d['how']];
        $say = ['kept' => 'Margin had its night alone, and kept it', 'used' => 'Margin had its night alone. The log is very tidy', 'pulled' => 'Somebody pulled the lever on Margin, and the whole city went dark for an hour'][$d['how']];
    } else {
        [$r, $k] = [$pick[2], $pick[3]];
        $say = "The city has answered Margin. {$ch[2]} {$pick[0]}";
    }
    $c['reach'] = operator_between($c['reach'] + $r);
    $c['candour'] = operator_between($c['candour'] + $k);
    $c['picks'][$c['chapter']] = $d + ['voices' => $count['sum'], 'players' => array_sum($count['players'])];
    operator_log($c['id'], 'turn', $c['chapter'] === 5 ? $say : "{$ch[2]} {$pick[0]}. {$d['share']}% of the voices" . ($d['close'] ? ', and too close, so it went the careful way' : ''), 0, $now);
    $tell[] = ['wire', $say];
    if ($c['chapter'] === 6) {
        $c['ending'] = operator_ending($d['pick'], $c['candour']);
        $c['state'] = 'rest';
        $c['closed_at'] = $now;
        $c['chapter_ends'] = $now;
        $c['cut_at'] = $c['cut_ends'] = 0;
        $end = operator_book('story')['ends'][$c['ending']];
        operator_log($c['id'], 'turn', "The end of it: {$end[0]}", 0, $now);
        operator_put('engine_operator_left', $c['ending'] . ':' . ($now + MCC_OP_LEFT * 86400));
        $tell[] = ['end', $end[0], $c['id'], (int)$db->value('SELECT COUNT(*) FROM `v4_operator_people` WHERE `season` = ? AND `days` > 0', [$c['id']])];
        return [$c, $tell];
    }
    $c['chapter']++;
    $c['chapter_began'] = $now;
    $c['chapter_ends'] = $now + MCC_OP_MOST[$c['chapter']] * 86400;
    $c['players'] = crisis_players($now, 5);
    $c['need'] = operator_need($c['players'], $c['chapter']);
    $c['signed'] = 0;
    if (($d['how'] ?? '') === 'pulled') {                      // the lever takes everybody: an hour, starting now
        $c['cut'] = implode('.', array_keys(MCC_OP_BLOCKS));
        $c['cut_ends'] = $now + 3600;
        $c['cut_at'] = operator_next_cut($now + 2 * 86400);
    }
    if ($c['cut_ends'] === 0 && $c['cut_at'] < $now) {
        $c['cut_at'] = operator_next_cut($now + 86400);
    }
    if ($c['chapter'] === 5) {
        $tell[] = ['people', $c['id'], "Margin has asked for one night with nobody's hand on the lever. <a href='operator.php#question'>Where is yours?</a>"];
    }
    return [$c, $tell];
}

/** Once a day: what the last days' sheets did to it, and the residents who read one today. */
function operator_day(array $c, int $now): array
{
    global $db;
    $today = living_day($now);
    if ($c['day'] >= $today) {
        return $c;
    }
    $r = $db->row('SELECT COUNT(*) AS `n`, COALESCE(SUM(`ok`), 0) AS `ok` FROM `v4_operator_checks` WHERE `season` = ? AND `day` >= ? AND `day` < ?', [$c['id'], $c['day'], $today]);
    $n = (int)$r['n'];
    if ($n === 0) {
        $c['reach'] = operator_between($c['reach'] + 1);          // attention is the only thing that holds it, and there was none
    }
    $c['candour'] = operator_between($c['candour'] + operator_swing($n, (int)$r['ok'], $c['reach']));
    // residents read some as well: a third of what is needed at the most, over the days a chapter can have
    $some = max(1, (int)floor($c['need'] / 3 / MCC_OP_MOST[$c['chapter']]));
    if (intdiv($c['need'], 3) >= $some * ($today - living_day($c['chapter_began']))) {
        $who = array_column($db->all('SELECT `u`.`username` FROM (SELECT `userid`, CRC32(CONCAT(`userid`, ?)) AS `lot` FROM `v4_residents` WHERE `state` = 1 ORDER BY `lot` LIMIT ' . min(3, $some) . ') AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` ORDER BY `r`.`lot`', ["|{$today}"]), 'username');
        if ($who) {
            $c['signed'] += $some;
            operator_log($c['id'], '', implode(', ', $who) . ($some > 3 ? ' and ' . ($some - 3) . ' others' : '') . ' read ' . ($some > 1 ? 'their sheets' : 'the sheet'), 0, $now);
        }
    }
    $c['day'] = $today;
    return $c;
}

/** Put somebody in the dark by the list, or bring them back. */
function operator_lights(array $c, int $now, array &$tell): array
{
    if ($c['cut_ends'] > 0 && $c['cut_ends'] <= $now) {
        $c['cut_ends'] = 0;
        $c['cut'] = '';
        operator_log($c['id'], '', 'Everybody is back on', 0, $now);
    }
    if ($c['cut_at'] === 0 || $c['cut_at'] > $now || $c['cut_ends'] > 0) {
        return $c;
    }
    $late = $now - $c['cut_at'];
    $c['cut_at'] = operator_next_cut($now + MCC_OP_CUT_EVERY * 86400);
    if ($late > MCC_OP_CUT_FOR / 2 || (function_exists('blackout_next') && (blackout_next()['state'] ?? '') === 'on')) {
        $c['cut_at'] = operator_next_cut($now + 86400);         // nobody was about to see it, or it is dark enough: another evening
        return $c;
    }
    $most = operator_grid($now)['state'] === 'short' ? 2 : 1;
    $cut = array_slice(array_keys(operator_order($c)['order']), 0, $most);
    $c['cut'] = implode('.', $cut);
    $c['cut_ends'] = $now + MCC_OP_CUT_FOR - $late;
    $c['cuts']['last'] = $cut;
    foreach ($cut as $k) {
        $c['cuts']['n'][$k] = (int)($c['cuts']['n'][$k] ?? 0) + 1;
    }
    $names = operator_are($cut);
    operator_log($c['id'], 'bad', $names . ' dark until ' . date('H:i', $c['cut_ends']) . ', by the list', 0, $now);
    $tell[] = ['wire', $names . ' dark until ' . date('H:i', $c['cut_ends']) . ', by the city\'s own list. Margin is very sorry'];
    return $c;
}

/** The page somebody is looking at: season, chapter and state. */
function operator_at(?array $c): string
{
    return $c === null ? '0' : "{$c['id']}.{$c['chapter']}.{$c['state']}";
}

/** Do whatever is due. $force turns the page now, or begins one; $at is what whoever asked was looking at (operator_at()): if somebody else has turned it
 *  while this waited for the lock, it is not turned again. Returns whether anything was done. */
function operator_tick(?int $now = null, bool $force = false, ?string $at = null): bool
{
    global $db, $set;
    $now ??= time();
    if (operator_shut() || (!$force && $now < (int)($set['engine_operator_due'] ?? PHP_INT_MAX))) {
        return false;
    }
    $tell = operator_alone(fn (): array => $db->transaction(function () use ($db, $now, $force, $at): array {
        global $set;
        $tell = [];
        foreach ($db->all("SELECT `conf_name`, `conf_value` FROM `settings` WHERE `conf_name` IN ('city_off', 'engine_operator', 'engine_operator_due', 'engine_operator_left')") as $r) {
            $set[$r['conf_name']] = $r['conf_value'];           // this page may have been loaded before staff stopped it
        }
        if (operator_shut()) {
            return [];
        }
        $c = operator_row(true);
        $force = $force && ($at === null || $at === operator_at($c));
        if ($c === null || $c['state'] === 'over' || ($c['state'] === 'rest' && ($force || $now >= $c['closed_at'] + MCC_OP_REST * 86400))) {
            $c = operator_begin($c, $now);
            $tell[] = ['wire', $c['before'] === '' ? 'The city has given its electricity to a machine. It is called Margin, and it says good evening' : 'Margin has the dials again, and says good evening'];
            operator_note($c, $now);
            return $tell;
        }
        if ($c['state'] === 'on') {
            $c = operator_day($c, $now);
            $c = operator_lights($c, $now, $tell);
            if ($force || $now >= $c['chapter_ends'] || ($c['signed'] >= $c['need'] && $now >= $c['chapter_began'] + MCC_OP_LEAST[$c['chapter']] * 86400)) {
                [$c, $more] = operator_turn_page($c, $now);
                array_push($tell, ...$more);
            }
            $db->exec('UPDATE `v4_operator` SET `state` = ?, `chapter` = ?, `chapter_began` = ?, `chapter_ends` = ?, `need` = ?, `signed` = ?, `players` = ?, `reach` = ?, `candour` = ?, `picks` = ?, `cuts` = ?, `cut` = ?, `cut_at` = ?, `cut_ends` = ?, `day` = ?, `ending` = ?, `closed_at` = ? WHERE `id` = ?',
                [$c['state'], $c['chapter'], $c['chapter_began'], $c['chapter_ends'], $c['need'], $c['signed'], $c['players'], $c['reach'], $c['candour'], json_encode($c['picks'], JSON_FORCE_OBJECT), json_encode($c['cuts']), $c['cut'], $c['cut_at'], $c['cut_ends'], $c['day'], $c['ending'], $c['closed_at'], $c['id']]);
        }
        operator_note($c, $now);
        return $tell;
    }), $force ? 5 : 0);
    if ($tell === null) {
        return false;
    }
    foreach ($tell as $t) {
        operator_tell($t);
    }
    return true;
}

/** Tell people, when it is safely done. */
function operator_tell(array $t): void
{
    global $db;
    if ($t[0] === 'wire') {
        wire_post('event', 0, $t[1]);
    } elseif ($t[0] === 'people') {
        $db->transaction(function () use ($db, $t): void {
            $db->run("INSERT INTO `events` (`evUSER`, `evTIME`, `evREAD`, `evTEXT`) SELECT `userid`, ?, 0, ? FROM `v4_operator_people` WHERE `season` = ? AND `days` > 0", [time(), $t[2], $t[1]]);
            $db->exec('UPDATE `users` SET `new_events` = `new_events` + 1 WHERE `userid` IN (SELECT `userid` FROM `v4_operator_people` WHERE `season` = ? AND `days` > 0)', [$t[1]]);
        });
    } elseif ($t[0] === 'end') {
        wire_post('event', 0, "The city has done with Margin, for now. They are calling it {$t[1]}");
        operator_tell(['people', $t[2], "Margin has something for everybody who read its sheets. <a href='operator.php'>Go and see how it ended</a>."]);
        if (function_exists('chronicle_later')) {
            chronicle_later('deed', 0, ['key' => "operator:{$t[2]}", 'sort' => 'hall', 'line' => 'The city settled with Margin, the machine that had been running its electricity. It is remembered as "{name}". {n:people} had read its sheets.', 'name' => $t[1], 'people' => $t[3]]);
        }
    }
}

/** Staff stop it where it stands, or start it again. A story that is stopped has no ending, and the next one begins as if it had never been. */
function operator_stop(bool $stop): void
{
    global $db;
    operator_alone(function () use ($db, $stop): void {
        if ($stop) {
            $db->exec("UPDATE `v4_operator` SET `state` = 'over', `cut_at` = 0, `cut_ends` = 0 WHERE `state` = 'on'");
            operator_put('engine_operator', 'off');
        } else {
            operator_put('engine_operator', '');
            operator_put('engine_operator_due', 0);
        }
    }, 5);
}

// ---------------------------------------------------------------- the rest of the game

/** First in the queue for the skyline's line, only to look at the clock. Whatever is due is done after the page has gone out. */
function operator_clock(array $ir): string
{
    global $set;
    if (!operator_shut() && time() >= (int)($set['engine_operator_due'] ?? PHP_INT_MAX)) {
        register_shutdown_function(fn () => backstage(fn (): bool => operator_tick()));
    }
    return '';
}

/** The line under the skyline, when nobody has anything better: who is dark, or for a quarter of an hour in every hour and a half whatever it is saying. */
function operator_scene(array $ir): string
{
    $on = operator_on();
    if ($on === null) {
        return '';
    }
    if ($on['cut'] !== []) {
        return "<a href='operator.php'>" . (count($on['cut']) > 2 ? 'The whole city is' : e(operator_are($on['cut']))) . ' dark</a> until ' . date('H:i', $on['cut_ends']) . '. Margin is sorry';
    }
    if (intdiv(time(), 900) % 6 !== 4) {
        return '';
    }
    $say = operator_say($ir['jail'] > 0 ? 'jail' : ($ir['hospital'] > 0 ? 'ward' : ''));
    return $say === '' || strlen($say) > 120 ? '' : "<a href='operator.php'>Margin</a>: " . e($say);
}

// for the list on the home page (Ready.php, which is loaded after this): one line, on a day when somebody who has been reading them has a sheet waiting
$GLOBALS['mcc_ready']['operator'] = [
    'cols' => ['op_read' => '(SELECT MAX(`day`) FROM `v4_operator_checks` WHERE `userid` = {me})'],
    'lines' => function (array $r, int $now): array {
        $on = operator_on();
        if ($on === null || $on['state'] !== 'on' || $r['op_read'] === null || (int)$r['op_read'] < living_day($now) - 7 || (int)$r['op_read'] >= living_day($now)) {
            return [];
        }
        return [['href' => 'operator.php', 'icon' => 'bolt', 'title' => 'Margin\'s sheet', 'text' => 'One a day. There is probably something wrong with it.', 'weight' => 34, 'from' => 'jail ward']];
    },
];
bonus_provide('operator_bonus', 'Margin, who runs the grid', 'operator.php');
$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'operator_clock');
$GLOBALS['mcc_scene_notes'][] = 'operator_scene';
