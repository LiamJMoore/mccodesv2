<?php
declare(strict_types=1);

/**
 * LMCodes: housebreaking, the people. Every city has a street of twelve doors, and behind each a household with a week of its own.
 *
 * NOTHING HERE IS STORED. Who lives at a door, when they go out, whether they are on holiday and when they move away are all worked
 * out from the city, the door and the clock, so the street is the same for everybody who looks at it, and goes on when nobody does.
 *
 *     prowl_home($city, $door, $at)        the household at that door in the week of $at: see the list at the function
 *     prowl_where($home, $i, $at)          one of them at that moment: 'z' asleep, 'h' up and about at home, '.' out, and in which room
 *     prowl_house($home, $at)              all of them together: 'u' somebody is up, 'a' all asleep, 'e' nobody home
 *     prowl_changes($home, $from, $to)     who comes, goes, gets up and goes to bed between two moments
 *     prowl_beat($city, $at, $wary)        the minutes past the hour at which the constable goes by
 *
 * The words are in engine/prowl/homes.php, which says how they are written. A street has one household of each of twelve kinds of plot, so no
 * street has two doctors. A household stays nine to fourteen weeks, and the last of them is an empty house with a board up.
 */
const MCC_PROWL_DOORS = 12;
const MCC_PROWL_STREETS = ['Tallboy Street', 'Ropemaker Row', 'Saint Agnes Street', 'Cooper Lane', 'Larkspur Road', 'Consulate Street', 'Net Loft Lane', 'Abbey Rise', 'Furnace Street', 'Orchard Walk', 'Ferryman Street', 'Belvedere Road', 'Quarry Hill', 'Last Street'];
const MCC_PROWL_NAMES = ['Aldous', 'Pinnock', 'Vane', 'Mossop', 'Tredgold', 'Quill-Hartley', 'Sprake', 'Lovibond', 'Gathercole', 'Ormerod', 'Pym', 'Hallam', 'Twelvetrees', 'Cruikshank', 'Boddy', 'Fennimore', 'Slee', 'Garlick', 'Onions', 'Wetherby',
    'Tarrant', 'Dace', 'Purefoy', 'Mundy', 'Stanger', 'Whitlock', 'Bellweather', 'Coggins', 'Drinkwater', 'Eames', 'Farthing', 'Golightly', 'Hush', 'Ibbotson', 'Jessop', 'Kettle', 'Lamb', 'Makepeace', 'Nightingale', 'Oakes', 'Partridge', 'Quennell', 'Rudge',
    'Sallow', 'Threadgold', 'Underhill', 'Vickery', 'Wragg', 'Yarrow', 'Zeal', 'Appleyard', 'Birdsall', 'Cheeseman', 'Duckworth', 'Everard', 'Fairweather', 'Gotobed', 'Honeychurch', 'Inskip', 'Jolly'];
const MCC_PROWL_WAKES = ['light' => 27, 'mid' => 42, 'deep' => 62];      // how loud it has to be
/** The rooms of each sort of house: name, floor, where it stands on the plan [x, y, w, h], and the rooms it opens on. The first is by the front door, and 'exit' is the one with the way out at the back. */
const MCC_PROWL_PLANS = [
    'T' => ['exit' => 'kitchen', 'sit' => 'parlour', 'rooms' => ['hall' => ['The hall', 0, [0, 118, 62, 82], ['parlour', 'kitchen', 'landing']], 'parlour' => ['The front parlour', 0, [62, 100, 98, 100], ['hall']], 'kitchen' => ['The kitchen', 0, [0, 0, 160, 100], ['hall']],
        'landing' => ['The landing', 1, [190, 80, 62, 60], ['hall', 'bed', 'back']], 'bed' => ['The front bedroom', 1, [190, 140, 160, 60], ['landing']], 'back' => ['The back bedroom', 1, [190, 0, 160, 80], ['landing']]]],
    'F' => ['exit' => 'store', 'sit' => 'sitting', 'rooms' => ['shop' => ['The shop', 0, [0, 90, 160, 110], ['store']], 'store' => ['The back room', 0, [0, 0, 160, 90], ['shop', 'landing']],
        'landing' => ['The stair head', 1, [190, 70, 52, 56], ['store', 'sitting', 'kitchen', 'bed']], 'sitting' => ['The sitting room', 1, [190, 126, 160, 74], ['landing']], 'kitchen' => ['The kitchen', 1, [190, 0, 74, 70], ['landing']], 'bed' => ['The bedroom', 1, [264, 0, 86, 126], ['landing']]]],
    'V' => ['exit' => 'kitchen', 'sit' => 'dining', 'rooms' => ['hall' => ['The hall', 0, [52, 90, 56, 110], ['study', 'dining', 'kitchen', 'landing']], 'study' => ['The study', 0, [0, 90, 52, 110], ['hall']], 'dining' => ['The dining room', 0, [108, 60, 52, 140], ['hall', 'kitchen']],
        'kitchen' => ['The kitchen', 0, [0, 0, 108, 90], ['hall', 'dining']], 'landing' => ['The landing', 1, [234, 62, 58, 60], ['hall', 'bed', 'back', 'attic']], 'bed' => ['The big bedroom', 1, [190, 122, 160, 78], ['landing']],
        'back' => ['The second bedroom', 1, [190, 0, 90, 62], ['landing']], 'attic' => ['The attic', 2, [280, 0, 70, 62], ['landing']]]],
];
const MCC_PROWL_GUESTS = [['an aunt', 'Here for a few days. She has said so since Monday.'], ['a cousin from the coast', 'Nobody asked for how long, and now it is too late to.'], ['a nephew', 'He is between things.'], ['a mother-in-law', 'With a trunk.']];
/** What can be seen from the road when a week is not like the others. {p} is whoever it is about. */
const MCC_PROWL_EVENTS = [
    'let' => ['Empty', 'There is a board up, TO LET, and a square on the wallpaper where something hung.'],
    'new' => ['New people', 'A handcart at the kerb, and strangers arguing with a wardrobe. Whatever you knew about that door is out of date.'],
    'away' => ['Away', 'Bottles on the step, a paper stuck in the letter box, and every blind at the same height.'],
    'ill' => ['Somebody ill', 'A basin on the window sill upstairs, and soup going in. {p} is in bed, day and night.'],
    'guest' => ['Somebody staying', 'A strange hat in the hall window. There is {p} on the couch downstairs.'],
    'cross' => ['Words', 'It could be heard from the tram stop. {p} has gone to sleep somewhere else this week.'],
    'baby' => ['A baby', 'A pram in the front garden. There is a lamp lit upstairs at two in the morning now, for an hour.'],
    'ashore' => ['Home from sea', 'A kit bag on the step, and somebody singing. {p} is home this week.'],
];
/** Households where somebody never leaves, so that the house is never shut up for a week. */
const MCC_PROWL_ALWAYS = ['invalid', 'recluse', 'lodgers', 'heiress', 'brood'];

/** The households as they are written: [id => [...]]. */
function prowl_book(): array
{
    static $book = null;
    if ($book !== null) {
        return $book;
    }
    $book = [];
    $id = '';
    $bits = fn (string $s): array => array_map('trim', explode('|', $s));
    foreach (preg_split('/\R/', (string)require dirname(__DIR__) . '/prowl/homes.php') as $line) {
        if ($line === '') {
            continue;
        }
        $v = $bits(substr($line, 2));
        switch ($line[0]) {
            case '#':
                $id = $v[0];
                $book[$id] = ['id' => $id, 'plan' => $v[1], 'plot' => (int)$v[2], 'signs' => explode(',', $v[3]), 'locks' => array_map('intval', explode(',', $v[4])), 'title' => $v[5], 'line' => $v[6], 'people' => [], 'dog' => null, 'loot' => [], 'talk' => []];
                break;
            case 'p':
                preg_match('/^(\w+) (\d)(g?)$/', $v[2], $m);
                preg_match('/^(.*?)(?: @(\d))?$/', $v[0], $n);
                [$bed, $sit] = explode('/', $v[3]);
                $book[$id]['people'][] = ['name' => $n[1], 'every' => (int)($n[2] ?? 1), 'look' => $v[1], 'wake' => MCC_PROWL_WAKES[$m[1]], 'legs' => (int)$m[2], 'grip' => $m[3] === 'g', 'bed' => $bed, 'sit' => $sit, 'week' => [$v[4], $v[5], $v[6]], 'odd' => $v[7] ?? ''];
                break;
            case 'd':
                $book[$id]['dog'] = ['name' => $v[0], 'wake' => (int)$v[1], 'room' => $v[2]];
                break;
            case 'k':
                [$kind, $room] = explode('@', $v[0]) + [1 => ''];
                $book[$id]['weak'] = ['kind' => $kind, 'say' => $v[1], 'room' => $room !== '' ? $room : ($kind === 'key' ? array_key_first(MCC_PROWL_PLANS[$book[$id]['plan']]['rooms']) : MCC_PROWL_PLANS[$book[$id]['plan']]['exit'])];
                break;
            case 'b':
                $book[$id]['bluff'] = $v;
                break;
            case 'r':
                [$room, $things] = explode(': ', substr($line, 2));
                $book[$id]['loot'][$room] = array_map(fn (string $t): array => ['id' => ltrim($t, '~^*'), 'how' => strspn($t, '~^*') ? $t[0] : ''], explode(' ', $things));
                break;
            case 'm':
                $book[$id]['dear'] = ['id' => $v[0], 'v' => (int)$v[1], 'name' => $v[2], 'text' => $v[3], 'card' => $v[4], 'thanks' => $v[5]];
                break;
            case 't':
                $book[$id]['talk'][] = $v[0];
                break;
            case 's':
                [$room, $when] = explode(' ', $v[0]);
                $ways = array_map(function (string $w): array {
                    [$label, $text, $does] = array_map('trim', explode(' > ', $w)) + [2 => ''];
                    return ['label' => $label, 'text' => $text, 'does' => array_values(array_filter(explode(' ', rtrim($does, ' >'))))];
                }, array_slice($v, 2));
                $book[$id]['scene'] = ['room' => $room, 'when' => $when, 'text' => $v[1], 'ways' => $ways];
                break;
        }
    }
    return $book;
}

/** Everything there is to take: [id => ['kind', 'v' thousandths of a day, 'w' weight, 'n' noise, 'name', 'text']]. */
function prowl_things(): array
{
    static $all = null;
    if ($all === null) {
        $all = [];
        foreach (preg_split('/\R/', (string)require dirname(__DIR__) . '/prowl/things.php') as $line) {
            [$id, $kind, $v, $w, $n, $name, $text] = array_map('trim', explode('|', $line));
            $all[$id] = ['kind' => $kind, 'v' => (int)$v, 'w' => (int)$w, 'n' => (int)$n, 'name' => $name, 'text' => $text];
        }
    }
    return $all;
}

/** One thing, from the list or something that matters to the household $kind it came from. */
function prowl_thing(string $id, string $kind = ''): ?array
{
    if (isset(prowl_things()[$id])) {
        return prowl_things()[$id] + ['dear' => false];
    }
    $d = prowl_book()[$kind]['dear'] ?? null;
    return $d !== null && $d['id'] === $id ? ['kind' => 'dear', 'v' => $d['v'], 'w' => 1, 'n' => 0, 'name' => $d['name'], 'text' => $d['text'], 'dear' => true] : null;
}

// ---------------------------------------------------------------- the clock

/** The number of a week, Monday to Sunday, by the city's clock. */
function prowl_week(int $at): int
{
    return intdiv((int)strtotime(date('Y-m-d', $at) . ' 00:00:00 UTC') + 3 * 86400, 7 * 86400);
}

/** Minutes since Monday began. */
function prowl_minute(int $at): int
{
    return ((int)date('N', $at) - 1) * 1440 + (int)date('G', $at) * 60 + (int)date('i', $at);
}

/** Which of the 28 squares of a notebook a moment is in: a day, and morning (from six), afternoon, evening, or the small hours, which belong to the night before. */
function prowl_square(int $at): int
{
    $m = (prowl_minute($at) - 360 + 10080) % 10080;
    return intdiv($m, 360);
}

/** A number between two others that is always the same for the same label. */
function prowl_dice(string $label, int $lo, int $hi): int
{
    global $_CONFIG;
    return $lo + (int)hexdec(substr(hash_hmac('sha256', "prowl|{$label}", (string)($_CONFIG['code'] ?? '')), 0, 7)) % ($hi - $lo + 1);
}

/** Where the constable is in the hour: he goes by at each of these minutes, and is in sight for three. A jumpy street gets him more often. */
function prowl_beat(int $city, int $at, int $wary = 0): array
{
    $gap = $wary >= 2 ? 15 : ($wary === 1 ? 20 : 30);
    $first = prowl_dice("beat|{$city}|" . prowl_week($at), 0, $gap - 1);
    return range($first, 59, $gap);
}

/** Minutes until he goes by next: 0 while he can see the door. */
function prowl_beat_in(int $city, int $at, int $wary = 0): int
{
    $m = (int)date('i', $at);
    $next = 60;
    foreach (prowl_beat($city, $at, $wary) as $b) {
        foreach ([$b - 60, $b, $b + 60] as $x) {
            if ($m >= $x && $m < $x + 3) {
                return 0;
            }
            if ($x > $m) {
                $next = min($next, $x - $m);
            }
        }
    }
    return $next;
}

// ---------------------------------------------------------------- a household

function prowl_street(int $city): string
{
    return MCC_PROWL_STREETS[($city - 1 + 14) % 14];
}

/** Which plot is behind which door of a street: the doors in an order of the city's own. */
function prowl_plots(int $city): array
{
    static $kept = [];
    if (!isset($kept[$city])) {
        $order = [];
        for ($p = 0; $p < MCC_PROWL_DOORS; $p++) {
            $order[$p] = prowl_dice("plot|{$city}|{$p}", 0, 99999) * 12 + $p;
        }
        asort($order);
        $kept[$city] = array_keys($order);
    }
    return $kept[$city];
}

/** A stay at a door: its number, the week of it (from 0) and how many there are. */
function prowl_stay(int $city, int $door, int $week): array
{
    $long = 9 + prowl_dice("long|{$city}|{$door}", 0, 5);
    $n = $week + prowl_dice("since|{$city}|{$door}", 0, $long - 1);
    return [intdiv($n, $long), $n % $long, $long];
}

/** "18.5h 23z" as [[minute, state], ...], a few minutes either way of it, the same for everybody in the house who goes at that hour. */
function prowl_read_day(string $day, string $seed): array
{
    $out = [];
    foreach (explode(' ', $day) as $t) {
        $h = (float)substr($t, 0, -1);
        $out[] = [(int)round($h * 60) + ($h <= 0 || $h >= 24 ? 0 : 5 * prowl_dice("{$seed}|{$h}", -3, 3)), substr($t, -1)];
    }
    return $out;
}

/** Somebody's week as changes in order: [[minute of the week, state], ...]. */
function prowl_read_week(array $p, string $seed): array
{
    $odd = $p['odd'] !== '' ? explode(' ', $p['odd'], 2) : ['0', ''];
    $all = [];
    for ($d = 1; $d <= 7; $d++) {
        $day = prowl_read_day($p['week'][$d < 6 ? 0 : $d - 5], $seed);
        if ((int)$odd[0] === $d) {
            $x = prowl_read_day($odd[1], $seed . '|odd');
            $day = [...array_filter($day, fn (array $c): bool => $c[0] < $x[0][0]), ...$x];
        }
        foreach ($day as [$m, $s]) {
            if ($m < 1440) {
                $all[] = [($d - 1) * 1440 + $m, $s];
            }
        }
    }
    $out = [];
    $last = end($all)[1];
    foreach ($all as $c) {
        if ($c[1] !== $last) {
            $out[] = $c;
            $last = $c[1];
        }
    }
    return $out ?: [[0, $last]];
}

/**
 * The household at a door in the week of $at:
 *   city, door (0 to 11), no (what is painted on it), week, stay (which household this is, in order), kind (its id in the book), and all of the book's own facts
 *   s: its name    people: as in the book with 'name' filled in and 'days', their week    event: a key of MCC_PROWL_EVENTS or ''    who: the person the event is about, or -1    left: weeks until they go
 */
function prowl_home(int $city, int $door, int $at): array
{
    static $kept = [];
    $week = prowl_week($at);
    $key = "{$city}|{$door}|{$week}";
    if (isset($kept[$key])) {
        return $kept[$key];
    }
    [$stay, $pos, $long] = prowl_stay($city, $door, $week);
    $plot = prowl_plots($city)[$door];
    $kinds = array_keys(array_filter(prowl_book(), fn (array $b): bool => $b['plot'] === $plot));
    $h = prowl_book()[$kinds[($stay + prowl_dice("kind|{$city}|{$door}", 0, 99)) % count($kinds)]];
    $seed = "{$city}|{$door}|{$stay}";
    $h += ['city' => $city, 'door' => $door, 'no' => $door + 1, 'week' => $week, 'stay' => $stay, 'kind' => $h['id'], 'left' => $long - $pos - 1, 'who' => -1, 'event' => '', 's' => MCC_PROWL_NAMES[(($door + 12 * (($stay + prowl_dice("name|{$city}|{$door}", 0, 4)) % 5)) * 7 + $city * 11) % 60]];
    $fill = fn (string $t): string => strtr($t, ['{s}' => $h['s'], '{S}' => strtoupper($h['s']), '{n}' => (string)$h['no']]);
    foreach (['line', 'title'] as $k) {
        $h[$k] = $fill($h[$k]);
    }
    foreach (['name', 'text', 'card', 'thanks'] as $k) {
        $h['dear'][$k] = $fill($h['dear'][$k]);
    }
    $h['bluff'] = array_map($fill, $h['bluff']);
    $h['talk'] = array_map($fill, $h['talk']);
    $h['weak']['say'] = $fill($h['weak']['say']);
    foreach ($h['scene']['ways'] as $i => $w) {
        $h['scene']['ways'][$i]['text'] = $fill($w['text']);
    }
    $here = [];
    foreach ($h['people'] as $i => $p) {
        $p['name'] = $fill($p['name']);
        $p['days'] = prowl_read_week($p, $seed);
        $here[$i] = $p;
        if ($p['every'] > 1 && ($week + $door) % $p['every'] !== 0) {
            $here[$i]['days'] = [[0, '.']];                                  // away at sea
            $here[$i]['gone'] = true;
        } elseif ($p['every'] > 1) {
            [$h['event'], $h['who']] = ['ashore', $i];
        }
    }
    $h['people'] = $here;
    $roll = prowl_dice("event|{$seed}|{$week}", 1, 100);
    $n = prowl_dice("event who|{$seed}|{$week}", 0, count($here) - 1);
    if ($pos === $long - 1) {
        $h['event'] = 'let';
    } elseif ($h['event'] !== '') {
        $roll = 100;
    } elseif ($pos === 0) {
        $h['event'] = 'new';
    } elseif ($h['kind'] === 'newlyweds' && $pos >= intdiv($long, 2)) {
        [$h['event'], $h['who']] = ['baby', 1];
    } elseif ($roll <= 10 && !in_array($h['kind'], MCC_PROWL_ALWAYS, true)) {
        $h['event'] = 'away';
    } elseif ($roll > 10 && $roll <= 17) {
        [$h['event'], $h['who']] = ['ill', $n];
    } elseif ($roll > 17 && $roll <= 24 && $h['plan'] !== 'V') {
        $g = MCC_PROWL_GUESTS[prowl_dice("guest|{$seed}|{$week}", 0, count(MCC_PROWL_GUESTS) - 1)];
        $sit = MCC_PROWL_PLANS[$h['plan']]['sit'];
        [$h['event'], $h['who']] = ['guest', count($here)];
        $h['people'][] = ['name' => $g[0], 'every' => 1, 'look' => lcfirst(rtrim($g[1], '.')), 'wake' => MCC_PROWL_WAKES['mid'], 'legs' => 1, 'grip' => false, 'bed' => $sit, 'sit' => $sit, 'week' => [], 'odd' => '', 'days' => prowl_read_week(['week' => ['0z 9h 11. 16h 22z', '0z 9h 11. 16h 22z', '0z 9h 22z'], 'odd' => ''], $seed . '|guest')];
    } elseif ($roll > 24 && $roll <= 30 && count($here) > 1) {
        [$h['event'], $h['who']] = ['cross', $n];
    }
    if (count($kept) > 400) {
        $kept = [];
    }
    return $kept[$key] = $h;
}

/** What the street can see is different about a door this week: [a word, a line], or []. */
function prowl_sign(array $h): array
{
    if ($h['event'] === '') {
        return [];
    }
    [$word, $line] = MCC_PROWL_EVENTS[$h['event']];
    return [$word, ucfirst_after(strtr($line, ['{p}' => $h['who'] >= 0 ? $h['people'][$h['who']]['name'] : '']))];
}

/** A name such as "the maid" can come at the start of a sentence. */
function ucfirst_after(string $t): string
{
    return (string)preg_replace_callback('/(^|[.?!] )([a-z])/', fn (array $m): string => $m[1] . strtoupper($m[2]), $t);
}

/** One of a household at a moment: [state, room]. */
function prowl_where(array $h, int $i, int $at): array
{
    $p = $h['people'][$i];
    $m = prowl_minute($at);
    $s = end($p['days'])[1];
    foreach ($p['days'] as [$from, $state]) {
        if ($from > $m) {
            break;
        }
        $s = $state;
    }
    $hour = intdiv($m % 1440, 60);
    if ($h['event'] === 'let' || $h['event'] === 'away') {
        $s = '.';
    } elseif ($h['who'] === $i && $h['event'] === 'ill') {
        return [$s === '.' ? 'h' : $s, $p['bed']];
    } elseif ($h['who'] === $i && $h['event'] === 'cross' && ($hour >= 20 || $hour < 8)) {
        $s = '.';
    } elseif ($h['who'] === $i && $h['event'] === 'baby' && $m % 1440 >= 120 && $m % 1440 < 190) {
        return ['h', 'back'];
    }
    return [$s, $s === '.' ? '' : ($s === 'z' ? $p['bed'] : $p['sit'])];
}

/** The whole house at a moment: 'u' somebody is up, 'a' whoever is in is asleep, 'e' there is nobody in it. */
function prowl_house(array $h, int $at): string
{
    $all = '';
    foreach ($h['people'] as $i => $p) {
        $all .= prowl_where($h, $i, $at)[0];
    }
    return str_contains($all, 'h') ? 'u' : (str_contains($all, 'z') ? 'a' : 'e');
}

/** Comings and goings: [[when, person, state before, state after], ...]. Everything changes on a five-minute mark. */
function prowl_changes(array $h, int $from, int $to): array
{
    $out = [];
    foreach ($h['people'] as $i => $p) {
        $was = prowl_where($h, $i, $from)[0];
        for ($t = $from + 300 - $from % 300; $t < $to; $t += 300) {
            $then = prowl_week($t) === $h['week'] ? $h : prowl_home($h['city'], $h['door'], $t);
            if (!isset($then['people'][$i]) || $then['stay'] !== $h['stay']) {
                break;                                                       // Monday came, and they were gone with their trunk
            }
            $is = prowl_where($then, $i, $t)[0];
            if ($is !== $was) {
                $out[] = [$t, $i, $was, $is];
                $was = $is;
            }
        }
    }
    usort($out, fn (array $a, array $b): int => $a[0] <=> $b[0] ?: $a[1] <=> $b[1]);
    return $out;
}

/** The door on a street with somebody always at the window. */
function prowl_nosy(int $city): int
{
    return (int)array_search(0, prowl_plots($city), true);
}

/** Whether the front of $door can be seen from the window of the nosy one: four doors either way. */
function prowl_in_view(int $city, int $door): bool
{
    $n = prowl_nosy($city);
    return $n !== $door && abs($n - $door) <= 4;
}

/** Whether whoever is at that window is up and at it. */
function prowl_watched(int $city, int $at): bool
{
    $h = prowl_home($city, prowl_nosy($city), $at);
    return prowl_where($h, 0, $at)[0] === 'h';
}

/** The doors on either side of one, which share its yard wall. */
function prowl_beside(int $door): array
{
    return array_values(array_filter([$door - 2, $door + 2], fn (int $d): bool => $d >= 0 && $d < MCC_PROWL_DOORS));
}

function prowl_daylight(int $at): bool
{
    $h = (int)date('G', $at);
    return $h >= 7 && $h < 20;
}
