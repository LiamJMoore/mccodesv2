<?php
declare(strict_types=1);

/**
 * LMCodes: housebreaking. A street in every city with twelve doors, people behind them who keep to a week, and one night's work a day.
 *
 *   ProwlHomes.php   who lives there, worked out from the clock and never stored
 *   ProwlNight.php   the night, as a sum without a database and without any luck in it
 *   ProwlArt.php     the street, a house, the plan and the notebook, drawn        ProwlView.php   the pieces of the page
 *   engine/prowl/    the words: households, things, what is said
 *
 * It is not EstateBreak.php (vaults in players' houses, by odds) and not Score.php (a crew, for days). These are the city's own households. No player's house is on
 * the street, and nobody loses anything by it.
 *
 * A DAY. MCC_PROWL_LEGS pieces of legwork, each for some energy: watch four doors for a quarter of a day, knock at one, or buy somebody a drink. What is learned goes in the
 * notebook and is true: it is the same function that the night asks. Then one house, for energy and brave, which are taken from the crimes and the gym they would have paid for.
 *
 * WHAT COMES OF IT. A household that has been robbed puts on a better lock, may buy a dog, and sits up for MCC_PROWL_AGAIN. The street is jumpy for a week: the constable
 * comes round more often and everybody sleeps lighter. Whoever has seen a face knows it until they move away. The best thing in the bag is in the paper, and cannot be sold for what it
 * is worth until it is forgotten. Things that matter to somebody can be given back, sold back or kept.
 *
 * WHAT IS SHARED. The street, its people and its week are the same for everybody, and so are the last break-ins, without a name. The notebook, the locks somebody's own visits have led
 * to, and what is left in a house are each player's own, so that a street with a thousand burglars has something for each of them. Players cannot send or sell each other any of it.
 *
 * MONEY. What a thing is worth is a share of an ordinary day at the level it was taken at (engine/prowl/things.php). Mr. Orle pays MCC_PROWL_RATE percent of it, more or less, by his mood, by what
 * he has too much of and by what he has been asked for. `php tools/dev/prowl_sim.php` plays it: see the figures there. It has its line in tools/dev/income.php.
 */
const MCC_PROWL_LEVEL = 4;
const MCC_PROWL_LEGS = 5;                  // pieces of legwork a day
const MCC_PROWL_TIRED = 3;                 // percent of the energy bar, for each
const MCC_PROWL_ENERGY = 15;               // and for a night
const MCC_PROWL_BRAVE = 20;                // percent of the brave bar, for a night
const MCC_PROWL_DRINK = 0.15;              // what a drink for somebody costs, in percent of an ordinary day
const MCC_PROWL_REST = 20 * 3600;          // between two nights
const MCC_PROWL_AGAIN = 7 * 86400;         // before the same house
const MCC_PROWL_BACK = 21 * 86400;         // before they have bought another of what was taken
const MCC_PROWL_IDLE = 2700;               // somebody who does nothing for this long has gone home
const MCC_PROWL_RATE = 60;                 // percent of what a thing is worth, from Mr. Orle on an ordinary day
const MCC_PROWL_HOT = 4 * 86400;           // how long the paper remembers
const MCC_PROWL_NAMED = 20;                // worth this much, in thousandths of a day, and it is in the paper
const MCC_PROWL_WANT = 35;                 // percent more for what he has been asked for, twice a week
const MCC_PROWL_ASK = 4;                   // times what it would fetch: what people pay to have back what matters to them
const MCC_PROWL_POST = 12 * 3600;          // how long their money takes
const MCC_PROWL_SHELF = 12;                // things kept
const MCC_PROWL_EXP = 1.2;                 // percent of the EXP for the next level, for a night that nobody noticed
const MCC_PROWL_FACTS = ['who' => 1, 'locks' => 2, 'weak' => 4, 'dog' => 8, 'bluff' => 16, 'loot' => 32, 'stair' => 64, 'dear' => 128];
/** Where to stand, and what it sees: four doors from each. */
const MCC_PROWL_SPOTS = ['The tea room window', 'The tram shelter', 'The chapel wall'];
const MCC_PROWL_QUARTERS = ['The small hours', 'The morning', 'The afternoon', 'The evening'];      // from midnight, six, noon and six
const MCC_PROWL_ASKERS = ['milk' => ['The milkman', 'How people really get into their own houses.', ['weak', 'who']], 'char' => ['Mrs. Tibbs, who does the steps', 'What is in there, where it is kept, and which stair creaks.', ['loot', 'stair']], 'pub' => ['The Drowned Rat', 'What they are ashamed of, and what they would miss.', ['bluff', 'dear', 'who']]];

function prowl_words(): array
{
    static $w = null;
    return $w ??= require dirname(__DIR__) . '/prowl/words.php';
}

/** One of a list, the same one for the same label. */
function prowl_pick(array $of, string $label): string
{
    return $of[prowl_dice($label, 0, count($of) - 1)];
}

// ---------------------------------------------------------------- the burglar

/** Their row, as it stands today: used, last, jobs, clean, given, and memo with 'beat' [city => week], 'nosy' [city => stay], and the fence's 'mood', 'mat', 'sold', 'said', 'want'. */
function prowl_me(int $userid, bool $lock = false): array
{
    global $db;
    if ($lock) {
        $db->run("INSERT IGNORE INTO `v4_prowl` (`userid`, `day`, `memo`) VALUES (?, ?, '{}')", [$userid, date('Y-m-d')]);
    }
    $r = $db->row('SELECT * FROM `v4_prowl` WHERE `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$userid]) ?? ['userid' => $userid, 'day' => '', 'used' => 0, 'last' => 0, 'jobs' => 0, 'clean' => 0, 'given' => 0, 'memo' => '{}'];
    foreach (['userid', 'used', 'last', 'jobs', 'clean', 'given'] as $k) {
        $r[$k] = (int)$r[$k];
    }
    $r['used'] = $r['day'] === date('Y-m-d') ? $r['used'] : 0;
    $r['memo'] = (json_decode((string)$r['memo'], true) ?: []) + ['beat' => [], 'nosy' => [], 'mood' => 0, 'mat' => time(), 'sold' => [], 'said' => null, 'want' => ['', 0]];
    $r['memo']['mood'] = (int)round($r['memo']['mood'] * max(0, 1 - (time() - $r['memo']['mat']) / (45 * 86400)));      // he comes round, in time, both ways
    return $r;
}

function prowl_keep(array $r): void
{
    global $db;
    $r['memo']['mat'] = time();
    $r['memo']['mood'] = max(-60, min(60, $r['memo']['mood']));
    $r['memo']['sold'] = array_values(array_filter($r['memo']['sold'], fn (array $s): bool => $s[0] > time() - 10 * 86400));
    $db->exec('UPDATE `v4_prowl` SET `day` = ?, `used` = ?, `last` = ?, `jobs` = ?, `clean` = ?, `given` = ?, `memo` = ? WHERE `userid` = ?', [date('Y-m-d'), $r['used'], $r['last'], $r['jobs'], $r['clean'], $r['given'], json_encode($r['memo']), $r['userid']]);
}

/** What the notebook has about a street: [door => ['squares', 'facts', 'visits', 'last', 'face', 'soft', 'taken']], a clean page for a household that is new. */
function prowl_notes(int $userid, int $city, int $now): array
{
    global $db;
    $out = [];
    $week = prowl_week($now);
    for ($d = 0; $d < MCC_PROWL_DOORS; $d++) {
        $out[$d] = ['stay' => prowl_stay($city, $d, $week)[0], 'squares' => 0, 'facts' => 0, 'visits' => 0, 'last' => 0, 'face' => 0, 'soft' => 0, 'taken' => []];
    }
    foreach ($db->all('SELECT * FROM `v4_prowl_doors` WHERE `userid` = ? AND `city` = ?', [$userid, $city]) as $r) {
        $d = (int)$r['door'];
        if (isset($out[$d]) && (int)$r['stay'] === $out[$d]['stay']) {
            foreach (['squares', 'facts', 'visits', 'last', 'face', 'soft'] as $k) {
                $out[$d][$k] = (int)$r[$k];
            }
            $out[$d]['taken'] = json_decode((string)$r['taken'], true) ?: [];
        }
    }
    return $out;
}

/** Write one door's page. */
function prowl_note(int $userid, int $city, int $door, array $n): void
{
    global $db;
    $v = [$n['stay'], $n['squares'], $n['facts'], $n['visits'], $n['last'], $n['face'], $n['soft'], json_encode((object)$n['taken'])];
    $db->run('INSERT INTO `v4_prowl_doors` (`userid`, `city`, `door`, `stay`, `squares`, `facts`, `visits`, `last`, `face`, `soft`, `taken`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
              ON DUPLICATE KEY UPDATE `stay` = ?, `squares` = ?, `facts` = ?, `visits` = ?, `last` = ?, `face` = ?, `soft` = ?, `taken` = ?', [$userid, $city, $door, ...$v, ...$v]);
}

function prowl_knows(array $note, string $fact): bool
{
    return ($note['facts'] & MCC_PROWL_FACTS[$fact]) !== 0;
}

/** Whether a moment is in the notebook: 2 that very part of the week was watched, 1 the same part of another day like it was (weekdays are like weekdays), 0 no. */
function prowl_sure(array $note, int $at): int
{
    $q = prowl_square($at);
    if (($note['squares'] >> $q) & 1) {
        return 2;
    }
    $day = intdiv($q, 4);
    foreach ($day < 5 ? range(0, 4) : [] as $d) {
        if (($note['squares'] >> ($d * 4 + $q % 4)) & 1) {
            return 1;
        }
    }
    return 0;
}

/** The day whose notes prowl_sure() went by, as a moment in this week, for a moment that is only sure to 1. */
function prowl_like(array $note, int $at): int
{
    $q = prowl_square($at);
    foreach (range(0, 4) as $d) {
        if (($note['squares'] >> ($d * 4 + $q % 4)) & 1) {
            return $at + ($d - intdiv($q, 4)) * 86400;
        }
    }
    return $at;
}

// ---------------------------------------------------------------- the street, as it stands

/** What a rival does: the Magpie has one house in every city, once a week. [door, when], whether or not it has happened yet. */
function prowl_magpie(int $city, int $week): array
{
    $door = prowl_dice("magpie|{$city}|{$week}", 0, MCC_PROWL_DOORS - 1);
    return [$door, ($week * 7 - 3 + prowl_dice("magpie day|{$city}|{$week}", 0, 5)) * 86400 + 3 * 3600];
}

/** The last week's break-ins, newest first: [['door', 'at', 'thing', 'kind', 'by' => 'you', 'somebody' or 'magpie'], ...]. One query. */
function prowl_recent(int $city, int $userid, int $now): array
{
    global $db;
    $out = [];
    foreach ($db->all("SELECT `userid`, `door`, `stay`, `ended`, `named` FROM `v4_prowl_jobs` WHERE `city` = ? AND `ended` > ? AND `state` IN ('clear', 'seen', 'law', 'jail') ORDER BY `ended` DESC LIMIT 60", [$city, $now - 7 * 86400]) as $r) {
        $h = prowl_home($city, (int)$r['door'], $now);
        if ($h['stay'] === (int)$r['stay']) {
            $out[] = ['door' => (int)$r['door'], 'at' => (int)$r['ended'], 'thing' => (string)$r['named'], 'kind' => $h['kind'], 'by' => (int)$r['userid'] === $userid ? 'you' : 'somebody'];
        }
    }
    foreach ([prowl_week($now), prowl_week($now) - 1] as $w) {
        [$door, $at] = prowl_magpie($city, $w);
        $h = prowl_home($city, $door, $now);
        if ($at <= $now && $at > $now - 7 * 86400 && $h['event'] !== 'let' && $h['event'] !== 'new') {
            $best = '';
            foreach ($h['loot'] as $things) {
                foreach ($things as $t) {
                    $x = prowl_thing($t['id'], $h['kind']);
                    if ($t['how'] === '' && $x['kind'] !== 'cash' && ($best === '' || $x['v'] > prowl_thing($best)['v'])) {
                        $best = $t['id'];
                    }
                }
            }
            $out[] = ['door' => $door, 'at' => $at, 'thing' => $best, 'kind' => $h['kind'], 'by' => 'magpie'];
        }
    }
    usort($out, fn (array $a, array $b): int => $b['at'] <=> $a['at']);
    return $out;
}

/** How jumpy the street is, 0 to 3: their own nights this week, and one more if anybody else has been. What was given back is taken off. */
function prowl_wary(array $recent, array $notes): int
{
    $mine = count(array_filter($recent, fn (array $r): bool => $r['by'] === 'you'));
    return max(0, min(3, intdiv($mine + 1, 2) + ($mine < count($recent) ? 1 : 0) - count(array_filter($notes, fn (array $n): bool => $n['soft'] > 0))));
}

/** The locks on a door now, front and back, 1 to 3: what they came with, and what they have bought since. */
function prowl_locks(array $h, array $note, array $recent): array
{
    $other = array_filter($recent, fn (array $r): bool => $r['door'] === $h['door'] && $r['by'] !== 'you') !== [];
    return array_map(fn (int $g): int => max(1, min(3, $g + ($note['visits'] > 0 ? 1 : 0) + ($other ? 1 : 0) - $note['soft'])), $h['locks']);
}

/** The dog, if there is one: theirs, or one they bought because of you. */
function prowl_dog(array $h, array $note): ?array
{
    if ($h['dog'] !== null || $note['visits'] < 1 || $h['event'] === 'let' || prowl_dice("dog|{$h['city']}|{$h['door']}|{$h['stay']}", 0, 2) !== 0) {
        return $h['dog'];
    }
    return ['name' => prowl_pick(['Justice', 'Sergeant', 'Never Again', 'Biscuit', 'Duchess'], "dog name|{$h['city']}|{$h['door']}|{$h['stay']}"), 'wake' => 24, 'room' => MCC_PROWL_PLANS[$h['plan']]['exit'], 'new' => true];
}

/** What is not in the house any more, as "room|n": what they took and has not been bought again, what is never bought again, and what the paper says somebody else had. */
function prowl_gone(array $h, array $note, array $recent, int $now): array
{
    $out = [];
    foreach ($note['taken'] as $slot => $at) {
        if ($at === 0 || $at > $now - MCC_PROWL_BACK) {
            $out[] = $slot;
        }
    }
    $named = array_slice(array_column(array_filter($recent, fn (array $r): bool => $r['door'] === $h['door'] && $r['by'] !== 'you' && $r['thing'] !== ''), 'thing'), 0, 2);
    foreach ($h['loot'] as $room => $things) {
        foreach ($things as $n => $t) {
            if (in_array($t['id'], $named, true)) {
                $out[] = "{$room}|{$n}";
            }
        }
    }
    return array_values(array_unique($out));
}

/** By daylight, the numbers of the doors on either side where somebody is up to see a yard wall being climbed. */
function prowl_noticed(array $h, int $at): array
{
    if (!prowl_daylight($at)) {
        return [];
    }
    return array_map(fn (int $d): int => $d + 1, array_values(array_filter(prowl_beside($h['door']), fn (int $d): bool => prowl_house(prowl_home($h['city'], $d, $at), $at) === 'u')));
}

// ---------------------------------------------------------------- legwork

/** Take the energy for something, inside a transaction. */
function prowl_spend(array $me, string $bar, int $percent): bool
{
    global $db;
    $cost = max(1, (int)ceil((int)$me["max{$bar}"] * $percent / 100));
    return $db->exec("UPDATE `users` SET `{$bar}` = `{$bar}` - ? WHERE `userid` = ? AND `{$bar}` >= ?", [$cost, (int)$me['userid'], $cost]) === 1;
}

/** One piece of legwork: the day's count and the energy, with the player's row held, and then $work(&$r, &$notes, $me), which returns lines to show, or why not. */
function prowl_legs(int $userid, int $seen, callable $work, ?int $now = null): array|string
{
    global $db;
    $now ??= time();
    $out = 'Something else is going on. Try again.';
    $db->attempt(function () use ($db, $userid, $seen, $work, $now, &$out): bool {
        $me = $db->row('SELECT `userid`, `level`, `location`, `energy`, `maxenergy`, `money`, `jail`, `hospital` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ((int)$me['level'] < MCC_PROWL_LEVEL || (int)$me['jail'] > 0 || (int)$me['hospital'] > 0) {
            $out = 'Not now.';
            return false;
        }
        $r = prowl_me($userid, true);
        if ($r['used'] !== $seen) {
            $out = 'You have done that already.';
            return false;
        }
        if ($r['used'] >= MCC_PROWL_LEGS) {
            $out = 'You have stood about enough for one day. People are starting to say good evening.';
            return false;
        }
        $notes = prowl_notes($userid, (int)$me['location'], $now);
        $out = $work($r, $notes, $me);
        if (!is_array($out)) {
            return false;
        }
        if (!prowl_spend($me, 'energy', MCC_PROWL_TIRED)) {
            $out = 'You are too tired to stand about. It takes ' . MCC_PROWL_TIRED . '% of your energy.';
            return false;
        }
        $r['used']++;
        prowl_keep($r);
        return true;
    });
    return $out;
}

/** When a quarter of a day (0 the small hours, to 3 the evening) comes round next, or began, if it is going on now. */
function prowl_quarter(int $q, int $now): int
{
    $at = (int)strtotime(date('Y-m-d', $now) . sprintf(' %02d:00:00', $q * 6));
    return $at + 6 * 3600 <= $now ? (int)strtotime('+1 day', $at) : $at;
}

/** Watch the four doors that can be seen from a spot for a quarter of a day. Returns [[door number or 0, line], ...], or why not. */
function prowl_watch(int $userid, int $seen, int $spot, int $q, ?int $now = null): array|string
{
    $now ??= time();
    if (!isset(MCC_PROWL_SPOTS[$spot]) || $q < 0 || $q > 3) {
        return 'There is nowhere to stand there.';
    }
    return prowl_legs($userid, $seen, function (array &$r, array $notes, array $me) use ($userid, $spot, $q, $now): array {
        $city = (int)$me['location'];
        $from = prowl_quarter($q, $now);
        $words = prowl_words();
        $lines = [];
        for ($d = $spot * 4; $d < $spot * 4 + 4; $d++) {
            $h = prowl_home($city, $d, $from);
            if ($h['event'] === 'let') {
                $lines[] = [$d + 1, 'Empty. A man came and measured it.'];
                continue;
            }
            if (prowl_home($city, $d, $now)['stay'] === $h['stay']) {
                $n = $notes[$d];
                $n['squares'] |= 1 << prowl_square($from);
                $n['facts'] |= MCC_PROWL_FACTS['who'] | ($h['dog'] !== null || $n['visits'] > 0 ? MCC_PROWL_FACTS['dog'] : 0);
                prowl_note($userid, $city, $d, $n);
            }
            $text = $words['state'][prowl_house($h, $from)] . ' at ' . date('H:i', $from) . '. ';
            $all = prowl_changes($h, $from, $from + 6 * 3600);
            foreach (array_slice($all, 0, 6) as [$t, $i, $was, $is]) {
                $kind = $is === '.' ? ((int)date('G', $t) >= 17 || (int)date('G', $t) < 4 ? 'eve' : 'out') : ($was === '.' ? 'in' : ($is === 'z' ? 'bed' : 'up'));
                $text .= date('H:i', $t) . ': ' . ucfirst(strtr(prowl_pick($words[$kind], "watch|{$city}|{$d}|{$t}|{$i}"), ['{p}' => $h['people'][$i]['name']])) . ' ';
            }
            $lines[] = [$d + 1, ucfirst_after(trim($text . ($all ? '' : prowl_pick($words['same'], "same|{$city}|{$d}|{$from}"))))];
        }
        $week = prowl_week($from);
        if ($q === 0 || $q === 3) {
            $r['memo']['beat'][$city] = $week;
            $lines[] = [0, 'The constable goes by at ' . prowl_list(array_map(fn (int $m): string => sprintf('%02d', $m), prowl_beat($city, $from))) . ' minutes past, and is in sight for three. He changes it on Mondays.'];
        }
        $nosy = prowl_nosy($city);
        if (intdiv($nosy, 4) === $spot && prowl_home($city, $nosy, $from)['event'] !== 'let') {
            $r['memo']['nosy'][$city] = prowl_home($city, $nosy, $from)['stay'];
            $lines[] = [0, 'And somebody at No. ' . ($nosy + 1) . ' was watching the street a good deal harder than you were. Front doors, mostly.'];
        }
        return $lines;
    }, $now);
}

/** Knock at a door, now, with something to say. */
function prowl_knock(int $userid, int $seen, int $door, ?int $now = null): array|string
{
    $now ??= time();
    return prowl_legs($userid, $seen, function (array &$r, array $notes, array $me) use ($userid, $door, $now): array|string {
        $city = (int)$me['location'];
        if ($door < 0 || $door >= MCC_PROWL_DOORS || ($h = prowl_home($city, $door, $now))['event'] === 'let') {
            return 'There is nobody living there to knock for.';
        }
        $n = $notes[$door];
        if ($n['face'] > 0) {
            return prowl_words()['slam'];
        }
        $state = prowl_house($h, $now);
        $w = prowl_words();
        $n['facts'] |= MCC_PROWL_FACTS['locks'] | MCC_PROWL_FACTS['dog'];
        $lines = [[$door + 1, prowl_pick($w['knock'], "knock|{$userid}|{$door}|" . date('Ymd', $now))]];
        $dog = prowl_dog($h, $n);
        if ($state === 'u') {
            $n['facts'] |= MCC_PROWL_FACTS['who'] | MCC_PROWL_FACTS['bluff'];
            $who = array_values(array_filter(array_keys($h['people']), fn (int $i): bool => prowl_where($h, $i, $now)[0] === 'h'))[0];
            $lines[] = [0, ucfirst_after("It is {$h['people'][$who]['name']}: {$h['people'][$who]['look']}. You talk about nothing for four minutes, and look past them at the lock.")];
            $lines[] = [0, 'One thing you will remember. ' . $h['bluff'][0]];
        } else {
            $n['facts'] |= MCC_PROWL_FACTS['weak'];
            $lines[] = [0, $state === 'a' ? 'Nobody comes. They are in there, though; there is a snore on the other side of the wall. You have a long look round.' : prowl_pick($w['nobody'], "nobody|{$userid}|{$door}|" . date('Ymd', $now))];
            $lines[] = [0, $h['weak']['say']];
        }
        $lines[] = [0, 'Locks: ' . prowl_lock_words(prowl_locks($h, $n, prowl_recent($city, $userid, $now))) . '. ' . ($dog !== null ? "And a dog called {$dog['name']}." : 'No dog.')];
        prowl_note($userid, $city, $door, $n);
        return $lines;
    }, $now);
}

function prowl_lock_words(array $locks): string
{
    $w = [1 => 'a poor thing', 2 => 'a decent lock', 3 => 'a proper lock and a bolt'];
    return "{$w[$locks[0]]} at the front, {$w[$locks[1]]} at the back";
}

function prowl_drink(int $level): int
{
    return max(10, (int)round(ordinary_day($level) * MCC_PROWL_DRINK / 100 / 5) * 5);
}

/** Buy somebody a drink and ask about a door. */
function prowl_ask(int $userid, int $seen, int $door, string $who, ?int $now = null): array|string
{
    $now ??= time();
    if (!isset(MCC_PROWL_ASKERS[$who])) {
        return 'They have nothing to say to you.';
    }
    return prowl_legs($userid, $seen, function (array &$r, array $notes, array $me) use ($userid, $door, $who, $now): array|string {
        $city = (int)$me['location'];
        if ($door < 0 || $door >= MCC_PROWL_DOORS || ($h = prowl_home($city, $door, $now))['event'] === 'let') {
            return 'There is nobody living there to talk about.';
        }
        if (!wallet_take($userid, 'money', prowl_drink((int)$me['level']))) {
            return 'People do not talk for nothing. A drink is ' . money_formatter(prowl_drink((int)$me['level'])) . '.';
        }
        $n = $notes[$door];
        $lines = [[$door + 1, strtr(prowl_pick(prowl_words()[$who], "ask|{$userid}|{$door}|" . date('Ymd', $now)), ['{n}' => 'number ' . ($door + 1)])]];
        foreach (MCC_PROWL_ASKERS[$who][2] as $fact) {
            $n['facts'] |= MCC_PROWL_FACTS[$fact];
        }
        $lines[] = [0, '"' . $h['talk'][['milk' => 0, 'char' => 1, 'pub' => 2][$who]] . '"'];
        $lines[] = [0, '"' . match ($who) {
            'milk' => $h['weak']['say'], 'pub' => $h['bluff'][0] . ' And they would miss ' . lcfirst($h['dear']['name']) . ' more than the silver.',
            default => ucfirst(prowl_loot_say($h, $n, prowl_recent($city, $userid, $now), $now)) . '. And mind the stairs. There is one that shouts. I will tell you which.'
        } . '"'];
        prowl_note($userid, $city, $door, $n);
        return $lines;
    }, $now);
}

/** The three best things in a house and the rooms they are in, in words. */
function prowl_loot_say(array $h, array $note, array $recent, int $now): string
{
    $x = ['kind' => $h['kind'], 'loot' => []];
    $gone = prowl_gone($h, $note, $recent, $now);
    foreach ($h['loot'] as $room => $things) {
        foreach ($things as $n => $t) {
            $x['loot'][$room][$n] = [$t['id'], $t['how'], in_array("{$room}|{$n}", $gone, true) ? 3 : 0];
        }
    }
    $rooms = MCC_PROWL_PLANS[$h['plan']]['rooms'];
    $all = array_map(fn (array $b): string => lcfirst(prowl_thing($x['loot'][$b[0]][$b[1]][0], $h['kind'])['name']) . ' in ' . lcfirst($rooms[$b[0]][0]) . ($x['loot'][$b[0]][$b[1]][1] === '^' ? ', locked up' : ''), prowl_best($x, 3));
    return $all ? prowl_list($all) : 'nothing left worth the dusting';
}

// ---------------------------------------------------------------- a night

function prowl_read(?array $j): ?array
{
    if ($j === null) {
        return null;
    }
    foreach (['id', 'userid', 'city', 'door', 'stay', 'at', 'ended'] as $k) {
        $j[$k] = (int)$j[$k];
    }
    $j['scene'] = json_decode((string)$j['scene'], true) ?: [];
    return $j;
}

/** The night they are in the middle of, or null. One that has been left alone too long is over. */
function prowl_open(int $userid, ?int $now = null): ?array
{
    global $db;
    $now ??= time();
    $j = prowl_read($db->row("SELECT * FROM `v4_prowl_jobs` WHERE `userid` = ? AND `state` = 'on' ORDER BY `id` DESC LIMIT 1", [$userid]));
    if ($j !== null && ($j['scene']['last'] ?? 0) < $now - MCC_PROWL_IDLE) {
        prowl_do($userid, $j['id'], $j['scene']['step'] ?? 0, function (array &$x): ?string {
            $x['bag'] = [];
            $x['end'] = in_array($x['stage'], ['met', 'law'], true) ? 'seen' : 'away';      // whoever was looking at them has still seen them
            prowl_say($x, 'info', 'Your nerve went. You were home before you noticed that you had left the bag.');
            return null;
        }, $now);
        return null;
    }
    return $j;
}

/** Seconds until they can go out again. */
function prowl_rest(array $r, int $now): int
{
    return max(0, $r['last'] + MCC_PROWL_REST - $now);
}

/** The moment an hour on the plan stands for: 0 is now, 1 the next full hour, and so on to 23. */
function prowl_hour(int $n, int $now): int
{
    return $n <= 0 ? $now : (int)(floor($now / 3600) + min(23, $n)) * 3600;
}

/** Set out for a door at an hour with two tools. $hour is the moment as the page had it, or 0 for now. The number of the night, or why not. */
function prowl_start(int $userid, int $door, int $hour, array $tools, ?int $now = null): int|string
{
    global $db;
    $now ??= time();
    $tools = array_values(array_unique(array_filter($tools, fn ($t): bool => is_string($t) && isset(MCC_PROWL_TOOLS[$t]))));
    if (count($tools) > 2) {
        return 'Two tools. You have two coat pockets.';
    }
    $sky = weather_at((int)$db->value('SELECT `location` FROM `users` WHERE `userid` = ?', [$userid]), $now)['key'] ?? '';
    $out = 'Something else is going on. Try again.';
    $db->attempt(function () use ($db, $userid, $door, $hour, $tools, $now, $sky, &$out): bool {
        $me = $db->row('SELECT `userid`, `level`, `location`, `energy`, `maxenergy`, `brave`, `maxbrave`, `jail`, `hospital` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $city = (int)$me['location'];
        if ((int)$me['level'] < MCC_PROWL_LEVEL || (int)$me['jail'] > 0 || (int)$me['hospital'] > 0) {
            $out = (int)$me['level'] < MCC_PROWL_LEVEL ? 'Come back at level ' . MCC_PROWL_LEVEL . '. You still walk like somebody with nothing to hide.' : 'Not now.';
            return false;
        }
        $r = prowl_me($userid, true);
        if ($db->value("SELECT 1 FROM `v4_prowl_jobs` WHERE `userid` = ? AND `state` = 'on' LIMIT 1", [$userid]) !== null) {
            $out = 'One house at a time.';
            return false;
        }
        if (prowl_rest($r, $now) > 0) {
            $out = 'One night in a day is plenty. ' . time_left(prowl_rest($r, $now)) . ' yet.';
            return false;
        }
        $at = $hour <= 0 ? $now : $hour;
        if ($hour > 0 && ($hour % 3600 !== 0 || $hour < prowl_hour(1, $now) - 3600 || $hour > prowl_hour(23, $now))) {      // the hour that has just struck will do
            $out = 'That hour has gone by. Choose another.';
            return false;
        }
        if ($door < 0 || $door >= MCC_PROWL_DOORS || ($h = prowl_home($city, $door, $at))['event'] === 'let' || prowl_home($city, $door, $now)['event'] === 'let') {      // nor for people who only come on Monday
            $out = 'There is nothing in there but nails.';
            return false;
        }
        $n = prowl_notes($userid, $city, $at)[$door];
        if ($n['last'] > $now - MCC_PROWL_AGAIN) {
            $out = 'They are sitting up with a poker, every night this week. Leave it.';
            return false;
        }
        if (!prowl_spend($me, 'energy', MCC_PROWL_ENERGY) || !prowl_spend($me, 'brave', MCC_PROWL_BRAVE)) {
            $out = 'It takes ' . MCC_PROWL_ENERGY . '% of your energy and ' . MCC_PROWL_BRAVE . '% of your brave, and you have not got it tonight.';
            return false;
        }
        $recent = prowl_recent($city, $userid, $now);
        $wary = prowl_wary($recent, prowl_notes($userid, $city, $now));
        $know = array_keys(array_filter(MCC_PROWL_FACTS, fn (int $bit): bool => ($n['facts'] & $bit) !== 0));
        $know = [...array_map(fn (string $f): string => $f === 'who' ? 'sleep' : $f, $know), ...(prowl_sure($n, $at) === 2 ? ['in'] : []), ...(($r['memo']['beat'][$city] ?? 0) === prowl_week($at) ? ['beat'] : []), ...(school_knows($userid, 'quiet') ? ['stair'] : [])];
        $know = array_values(array_unique($know));
        $x = prowl_begin($h, $at, ['tools' => $tools, 'locks' => prowl_locks($h, $n, $recent), 'gone' => prowl_gone($h, $n, $recent, $now), 'know' => $know, 'nosy' => prowl_in_view($city, $door) && prowl_watched($city, $at), 'beside' => prowl_noticed($h, $at),
            'beat' => prowl_beat($city, $at, $wary), 'sky' => $sky, 'wary' => $wary, 'dog' => prowl_dog($h, $n)]);
        $x['last'] = $now;
        $r['last'] = $now;
        prowl_keep($r);
        $out = $db->insert('v4_prowl_jobs', ['userid' => $userid, 'city' => $city, 'door' => $door, 'stay' => $h['stay'], 'at' => $now, 'scene' => prowl_pack($x)]);
        return true;
    });
    return $out;
}

/** A scene as it is kept. The words are plain ASCII, but a neighbour's name could one day not be. */
function prowl_pack(array $x): string
{
    return json_encode($x, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
}

/** One press of a button, with the player and the night held. $work changes the scene and returns null, or why not. */
function prowl_do(int $userid, int $id, int $step, callable $work, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    $why = 'That moment has passed.';
    $after = [];
    $db->attempt(function () use ($db, $userid, $id, $step, $work, $now, &$why, &$after): bool {
        [$why, $after] = ['That moment has passed.', []];
        $me = $db->row('SELECT `userid`, `username`, `level`, `hp`, `maxhp` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $j = prowl_read($db->row("SELECT * FROM `v4_prowl_jobs` WHERE `id` = ? AND `userid` = ? AND `state` = 'on' FOR UPDATE", [$id, $userid]));
        if ($me === null || $j === null || ($j['scene']['step'] ?? -1) !== $step) {
            return false;
        }
        $x = $j['scene'];
        $why = $work($x);
        if ($why !== null) {
            return false;
        }
        $x['step']++;
        $x['last'] = $now;
        $named = '';
        if (isset($x['end'])) {
            $after = prowl_settle($j, $x, $me, $now, $named);
        }
        $db->exec('UPDATE `v4_prowl_jobs` SET `scene` = ?, `state` = ?, `ended` = ?, `named` = ? WHERE `id` = ?', [prowl_pack($x), $x['end'] ?? 'on', isset($x['end']) ? $now : 0, $named, $id]);
        return true;
    });
    if ($why === null) {
        foreach ($after as $do) {                                            // what other parts of the game do about it, once the rows are free
            $do();
        }
    }
    return $why;
}

function prowl_press(int $userid, int $id, int $step, string $do, string $what): ?string
{
    return prowl_do($userid, $id, $step, fn (array &$x): ?string => prowl_act($x, $do, $what));
}

/** Put away what came home, write it in the notebook, and work out what else comes of it. Inside the night's transaction; returns what is to be done after it. */
function prowl_settle(array $j, array &$x, array $me, int $now, string &$named): array
{
    global $db;
    [$userid, $how, $city, $door] = [$j['userid'], $x['end'], $j['city'], $j['door']];
    $level = (int)$me['level'];
    $was_in = $x['way'] !== '';
    $r = prowl_me($userid, true);
    $n = prowl_notes($userid, $city, $now)[$door];
    $h = prowl_home($city, $door, $now);
    $same = $n['stay'] === $j['stay'];                                       // they did not move away while the burglar was on the stairs
    $bag = $how === 'jail' ? [] : $x['bag'];
    $day = ordinary_day($level);
    $cash = 0;
    $top = 0;
    $sore = false;
    $dearest = '';                                                          // what they will miss
    foreach ($bag as [, , $id]) {
        $t = prowl_thing($id, $x['kind']);
        $dearest = $t['kind'] !== 'cash' && ($t['dear'] || $dearest === '' || (!$sore && $t['v'] > $top)) ? $t['name'] : $dearest;
        $sore = $sore || $t['dear'];
        if ($t['kind'] !== 'cash' && $t['v'] > $top) {
            [$top, $named] = [$t['v'], $t['v'] >= MCC_PROWL_NAMED ? $id : ''];
        }
    }
    $hot_done = false;
    $x['got'] = [];
    foreach ($bag as [$room, $k, $id]) {
        $t = prowl_thing($id, $x['kind']);
        $worth = (int)round($day * $t['v'] / 1000);
        if ($t['kind'] === 'cash') {
            $cash += $worth;
        } else {
            $hot = !$hot_done && $id === $named;
            $hot_done = $hot_done || $hot;
            $db->insert('v4_prowl_things', ['userid' => $userid, 'job' => $j['id'], 'thing' => $id, 'kind' => $x['kind'], 'city' => $city, 'door' => $door, 'stay' => $j['stay'], 'worth' => $worth, 'hot' => $hot ? $now + MCC_PROWL_HOT : 0, 'at' => $now]);
        }
        $x['got'][] = $id;
        if ($room !== '') {
            $n['taken']["{$room}|{$k}"] = $t['dear'] ? 0 : $now;
        }
    }
    $x['cash'] = $cash;
    wallet_give($userid, 'money', $cash);
    if ($was_in && $same) {
        $n['last'] = $now;
        $n['visits'] = min(100, $n['visits'] + ($bag || $how !== 'empty' ? 1 : 0));
        $n['face'] = $n['face'] || in_array($how, ['seen', 'jail'], true) ? 1 : 0;
        foreach (['locks', 'stair', 'dog'] as $f) {
            $n['facts'] |= $f === 'dog' || in_array($f, $x['know'], true) ? MCC_PROWL_FACTS[$f] : 0;
        }
        prowl_note($userid, $city, $door, $n);
    }
    $exp = 0;
    if ($was_in) {
        $r['jobs']++;
        $r['clean'] += $how === 'clear' ? 1 : 0;
        $part = $how === 'clear' ? 1 : ($how === 'jail' ? 0 : 0.35);
        $exp = $bag || $how === 'seen' ? (int)bonus_apply(max(1, (int)round(($level + 1) ** 3 * 2.2 * MCC_PROWL_EXP * $part / 100)), $userid, 'exp_gain') : 0;
        $db->exec('UPDATE `users` SET `exp` = `exp` + ? WHERE `userid` = ?', [$exp, $userid]);
        prowl_keep($r);
    }
    $x['exp'] = $exp;
    if ($x['hurt'] > 0) {
        $x['skin'] = max(0, min((int)$me['hp'] - 1, (int)round((int)$me['maxhp'] * $x['hurt'] / 100)));
        $db->exec('UPDATE `users` SET `hp` = GREATEST(1, `hp` - ?) WHERE `userid` = ?', [$x['skin'], $userid]);
    }
    $after = [];
    if ($how === 'jail') {
        $x['minutes'] = arrest_first($userid, 12 + intdiv($level, 4));
        $db->exec("UPDATE `users` SET `jail` = GREATEST(`jail`, ?), `jail_reason` = 'Found on somebody else\\'s stairs' WHERE `userid` = ?", [$x['minutes'], $userid]);
        $after[] = function () use ($userid): void {
            law_arrest($userid, heat_facts($userid)['level'], 'were found on somebody else\'s stairs');
            heat_cool($userid, MCC_HEAT_JAIL);
        };
        return $after;
    }
    if (!$was_in) {
        return [];
    }
    $points = ['clear' => 5, 'empty' => 2, 'seen' => 9, 'law' => 14, 'away' => 2][$how] + ($x['sky'] === 'snow' ? 3 : 0);
    $after[] = function () use ($userid, $points, $how, $h): void {
        $heat = heat_add($userid, $points, $how === 'law' ? 'went over a wall with somebody\'s silver' : 'were in a house in ' . prowl_street($h['city']) . ' that was not yours');
        if ($how === 'law' && heat_facts($userid)['chase'] === null) {
            chase_start($userid, max(MCC_CHASE_FROM, $heat), 'going over a wall with somebody\'s silver');
        }
    };
    if ($how === 'clear') {
        $after[] = fn () => progress_add($userid, 'prowls');
    }
    if ($bag) {
        $best = lcfirst((string)strtok($dearest, ','));
        $after[] = fn () => living_deed($userid, 'prowl', 1, $same ? $best : '', $same && $best !== '' ? "home:{$h['kind']}:{$h['s']}" : '');
        $after[] = fn () => best_try($userid, 'prowl', $cash);
    }
    if ($named !== '' && $same && $db->value("SELECT 1 FROM `v4_prowl_jobs` WHERE `city` = ? AND `ended` > ? AND `named` <> '' LIMIT 1", [$city, $now - 6 * 3600]) === null) {
        $say = 'Taken in the night from No. ' . ($door + 1) . ', ' . prowl_street($city) . ', ' . city_name($city) . ': ' . lcfirst(prowl_thing($named, $x['kind'])['name']) . '. Nobody saw anything, and three people described it';
        $after[] = fn () => wire_post('crime', 0, $say, $city);
    }
    return $after;
}

/** How their last night ended, for the page. */
function prowl_last(int $userid, int $id): ?array
{
    global $db;
    return prowl_read($db->row("SELECT * FROM `v4_prowl_jobs` WHERE `id` = ? AND `userid` = ? AND `state` <> 'on'", [$id, $userid]));
}

// ---------------------------------------------------------------- what came home, and Mr. Orle

/** Under the floorboards: rows with 'what' (from prowl_thing), newest first, and what is on the shelf. One query. */
function prowl_hoard(int $userid): array
{
    global $db;
    $out = [];
    foreach ($db->all("SELECT * FROM `v4_prowl_things` WHERE `userid` = ? AND `state` IN ('held', 'asked', 'kept') ORDER BY `id` DESC LIMIT 60", [$userid]) as $t) {
        foreach (['id', 'city', 'door', 'stay', 'worth', 'hot', 'at'] as $k) {
            $t[$k] = (int)$t[$k];
        }
        $t['what'] = prowl_thing((string)$t['thing'], (string)$t['kind']);
        if ($t['what'] !== null) {
            if ($t['what']['dear']) {
                $t['home'] = prowl_whose($t);
                $fill = fn (string $s): string => strtr($s, ['{s}' => $t['home']['s'] ?? 'they']);
                $t['what']['text'] = $fill($t['what']['text']);
            }
            $out[] = $t;
        }
    }
    return $out;
}

/** The household something came from, if it is still at that door, or null. */
function prowl_whose(array $t, ?int $now = null): ?array
{
    $h = prowl_home((int)$t['city'], (int)$t['door'], $now ?? time());
    return $h['stay'] === (int)$t['stay'] && $h['event'] !== 'let' ? $h : null;
}

/** What Mr. Orle has been asked for this week: [kind, for whom, how many more he will pay extra for]. */
function prowl_want(array $r, int $now): array
{
    $week = prowl_week($now);
    $all = prowl_words()['fence']['want'];
    $kind = prowl_pick(array_keys($all), "want|{$r['userid']}|{$week}");
    $said = $r['memo']['want'];
    return [$kind, prowl_pick($all[$kind], "want who|{$r['userid']}|{$week}"), max(0, 2 - ((string)$said[0] === (string)$week ? (int)$said[1] : 0))];
}

/** What he pays for a thing today: [dollars, percent, [why, ...]]. */
function prowl_offer(array $t, array $r, int $now): array
{
    $kind = $t['what']['kind'];
    $p = MCC_PROWL_RATE + intdiv($r['memo']['mood'], 6);
    $why = [];
    if (abs($r['memo']['mood']) >= 6) {
        $why[] = $r['memo']['mood'] > 0 ? 'he likes you' : 'he is cross with you';
    }
    $same = count(array_filter($r['memo']['sold'], fn (array $s): bool => $s[1] === $kind && $s[0] > $now - 10 * 86400));
    if ($same > 2 && $kind !== 'dear') {
        $p -= 8 * min(3, $same - 2);
        $why[] = 'he has a shelf of them';
    }
    [$want, , $left] = prowl_want($r, $now);
    if ($want === $kind && $left > 0) {
        $p += MCC_PROWL_WANT;
        $why[] = 'he has been asked for one';
    }
    if ($t['hot'] > $now) {
        $p = intdiv($p, 2);
        $why[] = 'it is in the paper';
    }
    $p = max(15, $p);
    return [intdiv($t['worth'] * $p, 100), $p, $why];
}

/**
 * Do something with one of the things: sell it to Mr. Orle, give it back, ask money for it, keep it, or pick up the money that was asked. Things that matter to somebody can have all of
 * those; anything else can only be sold. Returns ['tone', 'title', 'text', 'money'], or why not.
 */
function prowl_part(int $userid, int $id, string $do, ?int $now = null): array|string
{
    global $db;
    $now ??= time();
    $out = 'It is not there any more.';
    $after = [];
    $db->attempt(function () use ($db, $userid, $id, $do, $now, &$out, &$after): bool {
        [$out, $after] = ['It is not there any more.', []];
        $me = $db->row('SELECT `userid`, `level`, `location` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $t = $db->row("SELECT * FROM `v4_prowl_things` WHERE `id` = ? AND `userid` = ? AND `state` IN ('held', 'asked', 'kept') FOR UPDATE", [$id, $userid]);
        $what = $t === null ? null : prowl_thing((string)$t['thing'], (string)$t['kind']);
        if ($me === null || $what === null) {
            return false;
        }
        foreach (['city', 'door', 'stay', 'worth', 'hot', 'at'] as $k) {
            $t[$k] = (int)$t[$k];
        }
        $t['what'] = $what;
        $r = prowl_me($userid, true);
        $name = lcfirst((string)preg_replace('/^(A|An|The) /', '', $what['name']));
        $set = fn (string $state, int $paid = 0): bool => $db->exec('UPDATE `v4_prowl_things` SET `state` = ?, `paid` = ?, `at` = ? WHERE `id` = ?', [$state, $paid, $now, $id]) === 1;
        $home = prowl_whose($t, $now);
        $f = prowl_words()['fence'];
        if ($do === 'sell' && $t['state'] !== 'asked') {
            [$pay] = prowl_offer($t, $r, $now);
            [$want, , $left] = prowl_want($r, $now);
            $hot = $t['hot'] > $now;
            $text = $hot ? $f['hot'] : prowl_pick($f['buy'][$what['kind']], "buy|{$id}");
            $r['memo']['sold'][] = [$now, $what['kind']];
            $r['memo']['mood'] += $hot ? -14 : 2;
            if ($want === $what['kind'] && $left > 0) {
                $r['memo']['want'] = [(string)prowl_week($now), 3 - $left];
                $r['memo']['mood'] += 5;
            }
            $key = $hot ? 'hot' : ($what['dear'] ? 'dear' : ($want === $what['kind'] && $left > 0 ? 'want' : ''));
            $r['memo']['said'] = $key !== '' ? [$key, $name, $now] : $r['memo']['said'];
            prowl_keep($r);
            $out = ['tone' => 'win', 'title' => 'Sold: ' . lcfirst($what['name']), 'text' => $text, 'money' => $pay];
            return $set('sold', $pay) && wallet_give($userid, 'money', $pay);
        }
        if ($do === 'collect' && $t['state'] === 'asked') {
            if ($t['at'] + MCC_PROWL_POST > $now) {
                $out = 'There is nothing behind the brick yet.';
                return false;
            }
            $pay = $t['worth'] * MCC_PROWL_ASK;
            $out = ['tone' => 'win', 'title' => 'Behind the loose brick', 'text' => 'An envelope. The notes have been ironed. There is no letter with them, and you look twice.', 'money' => $pay];
            return $set('paid', $pay) && wallet_give($userid, 'money', $pay);
        }
        if (!$what['dear'] || $t['state'] === 'asked') {
            return false;
        }
        if ($do === 'keep' && $t['state'] === 'held') {
            if ((int)$db->value("SELECT COUNT(*) FROM `v4_prowl_things` WHERE `userid` = ? AND `state` = 'kept'", [$userid]) >= MCC_PROWL_SHELF) {
                $out = 'The shelf is full. You would have to part with something first.';
                return false;
            }
            $out = ['tone' => 'info', 'title' => 'On the shelf', 'text' => ucfirst($what['name']) . ', where you can see it from the bed. You will tell people that it was your aunt\'s.', 'money' => 0];
            return $set('kept');
        }
        if ($home === null) {
            $out = 'They have moved away, and nobody left an address. It is yours now, whether you want it or not.';
            return false;
        }
        if ($do !== 'back' && $do !== 'ask') {
            return false;
        }
        if ((int)$me['location'] !== $t['city']) {
            $out = 'It has to be done in ' . prowl_street($t['city']) . ', and that is in ' . city_name($t['city']) . '.';
            return false;
        }
        $notes = prowl_notes($userid, $t['city'], $now);
        $n = $notes[$t['door']];
        if ($do === 'ask') {
            $n['soft'] = -1;                                                 // they pay, and spend as much again on the locks
            prowl_note($userid, $t['city'], $t['door'], $n);
            $r['memo']['mood'] -= 5;
            $r['memo']['said'] = ['paid', $name, $now];
            prowl_keep($r);
            $out = ['tone' => 'info', 'title' => 'A note under the door', 'text' => 'You name a price and a loose brick in the chapel wall. They will pay it. That is what is wrong with it. The money will be there in ' . intdiv(MCC_PROWL_POST, 3600) . ' hours.', 'money' => 0];
            return $set('asked');
        }
        $n['soft'] = 1;
        $n['face'] = 0;
        prowl_note($userid, $t['city'], $t['door'], $n);
        $best = -1;
        foreach ($notes as $d => $o) {                                       // whoever puts a thing back on a step is told something
            if ($d !== $t['door'] && prowl_home($t['city'], $d, $now)['event'] !== 'let' && $o['last'] < $now - MCC_PROWL_AGAIN && ($best < 0 || substr_count(decbin($o['facts']), '1') < substr_count(decbin($notes[$best]['facts']), '1'))) {
                $best = $d;
            }
        }
        $told = '';
        if ($best >= 0) {
            $notes[$best]['facts'] = 255;
            prowl_note($userid, $t['city'], $best, $notes[$best]);
            $told = ' And there is a page for your notebook under the mat, in a hand you do not know: everything there is to be known about No. ' . ($best + 1) . '. Somebody in this street does not care for No. ' . ($best + 1) . '.';
        }
        $r['given']++;
        $r['memo']['mood'] += 3;
        $r['memo']['said'] = ['back', $name, $now];
        prowl_keep($r);
        $after[] = fn () => living_deed($userid, 'returned', 1, lcfirst((string)strtok($what['name'], ',')), "home:{$home['kind']}:{$home['s']}");
        $out = ['tone' => 'win', 'title' => 'Back on the step', 'text' => $home['dear']['thanks'] . $told, 'money' => 0];
        return $set('back');
    });
    if (is_array($out)) {
        foreach ($after as $do) {
            $do();
        }
    }
    return $out;
}
