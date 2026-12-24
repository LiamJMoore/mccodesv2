<?php
declare(strict_types=1);

/**
 * LMCodes: the kind of person a player's character is. The page is nature.php, its look is in NatureView.php, the words are in
 * engine/nature/.
 *
 * NOBODY IS ASKED. What somebody is follows from what they have done, on seven scales (MCC_NATURE_AXES): whom they let go, what they
 * risk, what they give away, when they are up, whether they pay, who they are with, and how they work. The two strongest make their nature.
 * What is done counts for less as it gets older, so somebody who changes is seen to change, in weeks and not in an evening. Habits are
 * picked up and dropped in the same way, only quicker. Sometimes the city starts to call them something, and they may wear it or not.
 *
 * IT DOES NOTHING. No figure, price, chance or rule anywhere may ask what somebody's nature is. It is words, and pays nothing.
 *
 * WHAT IT COSTS. Nothing is written down as it happens: everything is read out of books that the game keeps anyway (the counters of
 * Progress.php, the ledger, the fights), at most once in MCC_NATURE_REST, by nature_settle(). That is done when somebody opens the
 * page, or when a line of theirs is due on a result (nature_hint()), and one result in MCC_NATURE_ONE is asked about at all.
 *
 * For other parts of the game:
 *     nature_of($userid)              ['title', 'lead', 'beside', 'alias', 'catch', 'walk'] or null. One small read. Text of 'catch' is HTML, safe to print
 *     nature_card($userid, $mine, $row)  the card on a profile; its columns come from nature_card_sql()
 *     nature_hint($userid, 'work', 12)   after a result of theirs: now and then it gets a line that only somebody like them would get
 *
 * What a player writes themselves goes through text_clean() and text_show(), like everything else that players write. Whoever may not write
 * in the chat may not write here, readers can report it, and staff can take it out (nature_strike()).
 */
/** axis => [the pole above nought, the pole below it]. The order is that of the pairs in engine/nature/kinds.php. */
const MCC_NATURE_AXES = ['heart' => ['soft', 'hard'], 'nerve' => ['bold', 'wary'], 'purse' => ['open', 'tight'], 'hours' => ['night', 'early'], 'word' => ['square', 'owing'], 'crowd' => ['crowd', 'alone'], 'hands' => ['graft', 'wits']];
/**
 * What the city goes by: source => [axis => what one of them weighs, the most of them that count in a day, one of them in words, several].
 * A source is a counter of Progress.php or one of MCC_NATURE_BOOKS. The counters nobody else is shown (MCC_QUIET_COUNTERS) must not be here.
 */
const MCC_NATURE_SIGNS = [
    'leave' => [['heart' => 2], 8, 'person let walk home', 'people let walk home'],
    'hospital' => [['heart' => -2.5], 8, 'person put in hospital', 'people put in hospital'],
    'mug' => [['heart' => -1], 12, 'set of pockets gone through', 'sets of pockets gone through'],
    'sprung' => [['heart' => 3, 'crowd' => 2], 3, 'friend got out of Blackmoor', 'friends got out of Blackmoor'],
    'bounties' => [['heart' => -1.5], 5, 'price on a head collected', 'prices on heads collected'],
    'chases' => [['nerve' => 2], 6, 'chase got away from', 'chases got away from'],
    'gamble' => [['nerve' => .4], 25, 'stake put down', 'stakes put down'],
    'encounters' => [['nerve' => .3, 'crowd' => .5], 15, 'stranger stopped for', 'strangers stopped for'],
    'cars_stolen' => [['nerve' => 1], 8, 'car that was somebody\'s', 'cars that were somebody\'s'],
    'races_won' => [['nerve' => 1], 8, 'race won', 'races won'],
    'heists' => [['nerve' => 1, 'crowd' => 2], 4, 'big job with a crew', 'big jobs with a crew'],
    'bosses' => [['nerve' => 1], 4, 'Most Wanted brought down', 'Most Wanted brought down'],
    'forecasts' => [['nerve' => -2], 2, 'day of weather called right', 'days of weather called right'],
    'capers' => [['nerve' => -1, 'hands' => -.7], 8, 'job done properly', 'jobs done properly'],
    'bank' => [['nerve' => -.7, 'purse' => -.8], 8, 'trip to the bank', 'trips to the bank'],
    'give' => [['purse' => 3, 'heart' => .5], 5, 'time money was sent to somebody', 'times money was sent to somebody'],
    'raise' => [['purse' => 2, 'crowd' => .5], 5, 'gift to the great works', 'gifts to the great works'],
    'cab' => [['purse' => .5], 6, 'cab', 'cabs'],
    'shop_buy' => [['purse' => .15], 40, 'thing bought over a counter', 'things bought over a counter'],
    'sell' => [['purse' => -.4], 20, 'thing sold for what it would fetch', 'things sold for what they would fetch'],
    'runs' => [['purse' => -.6, 'hands' => .4], 10, 'load taken where it was dearer', 'loads taken where they were dearer'],
    'night' => [['hours' => 1], 40, 'thing done after midnight', 'things done after midnight'],
    'early' => [['hours' => -1], 40, 'thing done before breakfast', 'things done before breakfast'],
    'repay' => [['word' => 3], 3, 'payment to the shark', 'payments to the shark'],
    'missions' => [['word' => .5], 12, 'job finished for somebody', 'jobs finished for somebody'],
    'contracts' => [['word' => 1], 6, 'contract kept', 'contracts kept'],
    'nights' => [['word' => 2, 'crowd' => 2], 2, 'night stood for a gang', 'nights stood for a gang'],
    'votes_cast' => [['word' => 1], 2, 'vote', 'votes'],
    'daily' => [['word' => .4], 1, 'day turned up', 'days turned up'],
    'borrow' => [['word' => -4], 2, 'loan from the shark', 'loans from the shark'],
    'late' => [['word' => -5], 1, 'time caught late with a payment', 'times caught late with a payment'],
    'chat' => [['crowd' => .3], 40, 'thing said out loud', 'things said out loud'],
    'club_nights' => [['crowd' => 2], 2, 'night at your own club', 'nights at your own club'],
    'tourneys' => [['crowd' => 1], 3, 'card tournament', 'card tournaments'],
    'phone_jobs' => [['crowd' => .5], 6, 'favour for a voice on the phone', 'favours for a voice on the phone'],
    'crimes' => [['crowd' => -.08], 120, 'crime by yourself', 'crimes by yourself'],
    'relics' => [['crowd' => -1, 'hands' => 1], 6, 'thing dug up alone', 'things dug up alone'],
    'cases' => [['crowd' => -1, 'hands' => -3], 3, 'case worked out', 'cases worked out'],
    'barrels' => [['crowd' => -.4, 'hands' => .5], 12, 'barrel filled', 'barrels filled'],
    'crafted' => [['crowd' => -.4, 'hands' => 1], 10, 'thing made by hand', 'things made by hand'],
    'gym' => [['hands' => .1], 80, 'session at the gym', 'sessions at the gym'],
    'work' => [['hands' => 1.5, 'word' => .4], 6, 'shift worked', 'shifts worked'],
    'shifts' => [['hands' => 1], 6, 'day done for a company', 'days done for a company'],
    'fights_won' => [['hands' => .25], 20, 'fight won', 'fights won'],
    'courses' => [['hands' => -3, 'nerve' => -1], 2, 'course finished', 'courses finished'],
    'lessons' => [['hands' => -1], 6, 'lesson sat through', 'lessons sat through'],
    'hunts' => [['hands' => -1.5], 3, 'fugitive found by thinking', 'fugitives found by thinking'],
    'cons' => [['hands' => -4], 2, 'long con', 'long cons'],
    'pots' => [['hands' => -.6], 12, 'pot won at cards', 'pots won at cards'],
    'jobs_drawn' => [['hands' => -2], 2, 'job drawn for others to try', 'jobs drawn for others to try'],
    'errands' => [['hands' => -.4], 12, 'errand somebody else was sent on', 'errands somebody else was sent on'],
    // for habits and names only
    'travel' => [[], 1, '', ''],
];
/** Sources that are no counter: they are read out of the fights and the ledger, and added up in the player's own row. */
const MCC_NATURE_BOOKS = ['leave', 'hospital', 'mug', 'gamble', 'bank', 'give', 'raise', 'cab', 'sell', 'night', 'early', 'repay', 'borrow', 'late', 'work'];
/** What a line of the ledger is a sign of: page => [when money goes out, when it comes in]. */
const MCC_NATURE_LEDGER = [
    'roulette.php' => ['gamble', ''], 'slotsmachine.php' => ['gamble', ''], 'lucky.php' => ['gamble', ''], 'backroom.php' => ['gamble', ''], 'cardroom.php' => ['gamble', ''], 'crosstown.php' => ['gamble', ''], 'track.php' => ['gamble', ''], 'lottery.php' => ['gamble', ''],
    'sendcash.php' => ['give', ''], 'sendcrys.php' => ['give', ''], 'sendbank.php' => ['give', ''], 'sendcyber.php' => ['give', ''], 'works.php' => ['raise', ''], 'taxi.php' => ['cab', ''], 'bank.php' => ['bank', ''], 'cyberbank.php' => ['bank', ''],
    'itemsell.php' => ['', 'sell'], 'pawn.php' => ['', 'sell'], 'loanshark.php' => ['repay', 'borrow'], 'job.php' => ['', 'work'],
];
/** Pages where money moves only because the player pressed something: what the hours are told by, together with the ones above. */
const MCC_NATURE_OWN = ['criminal.php', 'docrime.php', 'itembuy.php', 'gym.php', 'streets.php', 'crystaltemple.php', 'hospital.php', 'store.php', 'education.php', 'motors.php', 'pet.php', 'corner.php', 'still.php', 'under.php', 'looks.php', 'monorail.php', 'train.php'];
const MCC_NATURE_NIGHT = [0, 4];           // the hours, by the city's clock, that are the middle of the night
const MCC_NATURE_EARLY = [5, 8];           // and before breakfast
const MCC_NATURE_FADE = 21;                // days after which what was done counts half
const MCC_NATURE_DOUBT = 25;               // how much has to be seen before anybody is sure
const MCC_NATURE_STEP = 9.0;               // the most a scale moves in a day, of a hundred each way
const MCC_NATURE_FROM = 15.0;              // from here on a scale says something about somebody
const MCC_NATURE_HOLD = 5.0;               // and one has to be this much stronger to take the place of another
const MCC_NATURE_REST = 3600;              // seconds between two looks at the books
const MCC_NATURE_PAST = 30;                // days of the ledger read the first time
const MCC_HABIT_FADE = 7;                  // days after which a habit's count is half
const MCC_HABIT_OFF = .3;                  // under this much of what it took to pick it up, it is dropped
const MCC_HABIT_FULL = 2.5;                // and it never counts for more than this many times that, so that any can be dropped in three weeks
const MCC_HABITS_MOST = 7;
const MCC_NATURE_NAME_REST = 3 * 86400;    // between two names
const MCC_NATURE_SAY = [3, 70];            // characters in a saying of their own
const MCC_NATURE_WRITES = 10;              // times a day the words may be changed
const MCC_NATURE_ONE = 8;                  // one result in this many is asked about
const MCC_NATURE_GAP = 5 * 3600;           // and this long between two lines
const MCC_NATURE_WEEK = 8 * 86400;         // before a line is said to the same person again
const MCC_NATURE_SAYS = ['catch' => 'What you are always saying', 'win' => 'Over somebody you have beaten', 'lose' => 'From the floor'];

// ---------------------------------------------------------------- the words

/** 'kinds', 'habits', 'said' or 'lines', from engine/nature/. */
function nature_words(string $file): array
{
    static $all = [];
    return $all[$file] ??= require dirname(__DIR__) . "/nature/{$file}.php";
}

/** Which axis a pole is on. */
function nature_axis(string $pole): string
{
    foreach (MCC_NATURE_AXES as $axis => $poles) {
        if (in_array($pole, $poles, true)) {
            return $axis;
        }
    }
    return '';
}

/** "Careful Night Bird". */
function nature_title(string $lead, string $beside = ''): string
{
    $k = nature_words('kinds');
    return isset($k['poles'][$lead]) ? (isset($k['poles'][$beside]) ? $k['poles'][$beside][1] . ' ' : '') . $k['poles'][$lead][0] : $k['blank'][0];
}

/** "a Careful Night Bird", "an Overdue Regular". */
function nature_a(string $lead, string $beside = ''): string
{
    $t = nature_title($lead, $beside);
    return (str_contains('AEIOU', $t[0]) ? 'an ' : 'a ') . $t;
}

/** What the two make together, in a sentence or two. HTML. */
function nature_says(string $lead, string $beside = ''): string
{
    $k = nature_words('kinds');
    $order = array_merge(...array_values(MCC_NATURE_AXES));
    $two = array_values(array_intersect($order, [$lead, $beside]));
    return $k['pairs'][implode('.', $two)] ?? $k['poles'][$lead][4] ?? $k['blank'][2];
}

/** A saying as it is stored: '=key' is one of ours, anything else is their own. As HTML, with '' for none. */
function nature_said(string $what, string $kept): string
{
    return str_starts_with($kept, '=') ? (nature_words('said')[$what][substr($kept, 1)][1] ?? '') : text_show($kept);
}

// ---------------------------------------------------------------- what somebody is, worked out. Plain functions of what they are given

/** Somebody nobody has seen yet. 'v' is where the scales stand, 'a' what lies on both sides of them and in the middle. */
function nature_blank(): array
{
    return ['v' => array_fill_keys(array_keys(MCC_NATURE_AXES), 0.0), 'a' => array_fill_keys(array_keys(MCC_NATURE_AXES), [0.0, 0.0, 0.0]), 'h' => [], 'n' => [], 'seen' => [], 'fight' => 0, 'line' => 0, 'was' => [], 'past' => [], 'off' => []];
}

/**
 * Some days in somebody's life. $s is nature_blank() or what this gave back before, $did is source => how many since, $day how many things
 * were done at an ordinary hour, $days how long it has been. $first: the city is looking at them for the first time, and makes up its mind at once.
 */
function nature_step(array $s, array $did, int $day, float $days, bool $first = false): array
{
    $keep = .5 ** ($days / MCC_NATURE_FADE);
    $room = $first ? 14.0 : max(1.0, min(14.0, $days));
    foreach ($s['a'] as $axis => $sides) {
        $s['a'][$axis] = array_map(fn (float|int $x): float => $x * $keep, $sides);
    }
    foreach ($did as $what => $n) {
        [$weights, $most] = MCC_NATURE_SIGNS[$what] ?? [[], 0];
        foreach ($weights as $axis => $w) {
            $s['a'][$axis][$w > 0 ? 0 : 1] += abs($w) * min($n, $most * $room);
        }
    }
    $s['a']['hours'][2] += .4 * min($day, 40 * $room);
    foreach ($s['a'] as $axis => [$for, $against, $between]) {
        $to = 100 * ($for - $against) / ($for + $against + $between + MCC_NATURE_DOUBT);
        $s['v'][$axis] = $first ? $to : $s['v'][$axis] + max(-MCC_NATURE_STEP * $days, min(MCC_NATURE_STEP * $days, $to - $s['v'][$axis]));
    }
    return $s;
}

/** The two poles that make somebody's nature: [lead, beside], either of them '' . Whichever stood there before stays until another is clearly stronger. */
function nature_kind(array $v, string $lead = '', string $beside = ''): array
{
    $left = [];
    foreach ($v as $axis => $x) {
        $pole = MCC_NATURE_AXES[$axis][$x >= 0 ? 0 : 1];
        if (abs($x) >= MCC_NATURE_FROM - ($pole === $lead || $pole === $beside ? MCC_NATURE_HOLD : 0)) {
            $left[$pole] = abs($x) + ($pole === $lead ? 2 * MCC_NATURE_HOLD : ($pole === $beside ? MCC_NATURE_HOLD : 0));
        }
    }
    arsort($left);
    return array_pad(array_slice(array_map(strval(...), array_keys($left)), 0, 2), 2, '');
}

/** The habits after some days: [the counts, [habit => since], picked up, dropped]. $did as for nature_step(). */
function nature_habits(array $counts, array $have, array $did, float $days, int $now): array
{
    $keep = .5 ** ($days / MCC_HABIT_FADE);
    $new = $off = $ready = [];
    foreach (nature_words('habits') as $k => [, , $from, $on]) {
        $n = min($on * MCC_HABIT_FULL, ($counts[$k] ?? 0) * $keep + ($did[$from] ?? 0));
        unset($counts[$k]);
        if ($n >= $on * .02) {
            $counts[$k] = round($n, 2);
        }
        if (isset($have[$k]) && $n < $on * MCC_HABIT_OFF) {
            unset($have[$k]);
            $off[] = $k;
        } elseif (!isset($have[$k]) && $n >= $on) {
            $ready[$k] = $n / $on;
        }
    }
    arsort($ready);
    foreach (array_slice(array_keys($ready), 0, max(0, min(3, MCC_HABITS_MOST - count($have)))) as $k) {
        $have[$k] = $now;
        $new[] = $k;
    }
    return [$counts, $have, $new, $off];
}

/** What the city might start to call somebody: the name that is most true of them and that they have not been offered, or null. $n is source => how many in all. */
function nature_name_due(array $n, array $named, string $lead, string $beside): ?string
{
    $best = [null, 0.0];
    foreach (nature_words('said')['names'] as $k => [, $from, $many, , $kind]) {
        if (!isset($named[$k]) && ($n[$from] ?? 0) >= $many && ($kind === '' || $kind === $lead || $kind === $beside)) {
            $sure = $many * ($n[$from] / $many) ** .25;          // rather the rarer of two that are both true
            $best = $sure > $best[1] ? [$k, $sure] : $best;
        }
    }
    return $best[0];
}

// ---------------------------------------------------------------- reading the books

/** A row as it is worked with: 'state', 'habits', 'named' and 'said' are lists. $r may be a row from any time, with nothing in it. */
function nature_open(array $r): array
{
    $list = function (mixed $x): array {
        $x = json_decode((string)$x, true);
        return is_array($x) ? $x : [];
    };
    $blank = nature_blank();
    $s = array_intersect_key($list($r['state'] ?? ''), $blank);
    foreach ($s as $k => $x) {
        if (gettype($x) !== gettype($blank[$k])) {
            unset($s[$k]);
        }
    }
    $s += $blank;
    $s['v'] = array_filter(array_intersect_key($s['v'], $blank['v']), is_numeric(...)) + $blank['v'];
    $s['a'] = array_filter(array_intersect_key($s['a'], $blank['a']), fn (mixed $x): bool => is_array($x) && count(array_filter($x, is_numeric(...))) === 3) + $blank['a'];
    $words = nature_words('habits');
    return ['state' => $s, 'habits' => array_intersect_key($list($r['habits'] ?? ''), $words), 'named' => array_intersect_key($list($r['named'] ?? ''), nature_words('said')['names']), 'said' => $list($r['said'] ?? '')] + $r;
}

/** Their row under a lock, made if there is none. Only inside a transaction. */
function nature_lock(int $userid, int $now): array
{
    global $db;
    $get = fn (): ?array => $db->row('SELECT * FROM `v4_nature` WHERE `userid` = ? FOR UPDATE', [$userid]);
    $r = $get();
    if ($r === null) {
        $db->exec('INSERT IGNORE INTO `v4_nature` (`userid`, `made`) VALUES (?, ?)', [$userid, $now]);
        $r = $get();
    }
    return nature_open($r);
}

/** What the books have on somebody since they were last read: [source => how many, at an ordinary hour, counters as they stand, last fight, last line of the ledger]. */
function nature_read(int $userid, array $s, int $now): array
{
    global $db;
    $did = $all = [];
    foreach ($db->all('SELECT `stat`, `amount` FROM `v3_progress` WHERE `userid` = ?', [$userid]) as $r) {
        if (isset(MCC_NATURE_SIGNS[$r['stat']]) && !in_array($r['stat'], MCC_NATURE_BOOKS, true)) {
            $all[$r['stat']] = (int)$r['amount'];
            $did[$r['stat']] = max(0, (int)$r['amount'] - (int)($s['seen'][$r['stat']] ?? 0));          // an heir's counters may begin again
        }
    }
    $f = $db->row("SELECT COALESCE(SUM(`stole` = -2), 0) AS `leave`, COALESCE(SUM(`stole` = -1), 0) AS `hospital`, COALESCE(SUM(`stole` >= 0), 0) AS `mug`, COALESCE(MAX(`log_id`), 0) AS `top`
        FROM `attacklogs` WHERE `attacker` = ? AND `log_id` > ? AND `result` = 'won'", [$userid, $s['fight']]);
    foreach (['leave', 'hospital', 'mug'] as $k) {
        $did[$k] = (int)$f[$k];
    }
    $day = 0;
    $top = $s['line'];
    foreach ($db->all('SELECT `page`, IF(`delta` < 0, 0, 1) AS `in`, FLOOR(MOD(`at` + ?, 86400) / 3600) AS `hour`, COUNT(*) AS `n`, MAX(`id`) AS `top` FROM `v3_ledger` WHERE `userid` = ? AND `id` > ? AND `at` > ? GROUP BY `page`, `in`, `hour`',
        [(int)date('Z', $now), $userid, $s['line'], $now - MCC_NATURE_PAST * 86400]) as $r) {
        $what = MCC_NATURE_LEDGER[$r['page']][(int)$r['in']] ?? '';
        $n = (int)$r['n'];
        $top = max($top, (int)$r['top']);
        if ($what !== '') {
            $did[$what] = ($did[$what] ?? 0) + $n;
        }
        if ($what !== '' || in_array($r['page'], MCC_NATURE_OWN, true)) {
            $hour = (int)$r['hour'];
            if ($hour >= MCC_NATURE_NIGHT[0] && $hour <= MCC_NATURE_NIGHT[1]) {
                $did['night'] = ($did['night'] ?? 0) + $n;
            } elseif ($hour >= MCC_NATURE_EARLY[0] && $hour <= MCC_NATURE_EARLY[1]) {
                $did['early'] = ($did['early'] ?? 0) + $n;
            } else {
                $day += $n;
            }
        }
    }
    return [array_filter($did), $day, $all, max($s['fight'], (int)$f['top']), $top];
}

/** Everything the books have on somebody in all: source => how many. */
function nature_all(array $state): array
{
    return array_diff_key($state['seen'], array_flip(MCC_NATURE_BOOKS)) + $state['n'];
}

/**
 * Bring somebody's nature up to date, if it is long enough since it last was. Several at once do it once. Returns their row, opened.
 * Seven queries at most, and two when there is nothing to do.
 */
function nature_settle(int $userid, ?int $now = null, int $rest = MCC_NATURE_REST): array
{
    global $db;
    $now ??= time();
    $tell = [];
    $r = $db->transaction(function () use ($db, $userid, $now, $rest, &$tell): array {
        $tell = [];
        $r = nature_lock($userid, $now);
        $was = (int)$r['settled'];
        if ($was > $now - $rest) {
            return $r;
        }
        $first = $was === 0;
        $days = $first ? 0.0 : ($now - $was) / 86400;
        $s = $r['state'];
        [$did, $day, $s['seen'], $s['fight'], $s['line']] = nature_read($userid, $s, $now);
        if ((int)$db->value('SELECT COUNT(*) FROM `v3_loans` WHERE `userid` = ? AND `due` < ?', [$userid, $now], 0) > 0 && ($first || date('Ymd', $was) !== date('Ymd', $now))) {
            $did['late'] = 1;                                   // once a day while it lasts
        }
        foreach (array_intersect_key($did, array_flip(MCC_NATURE_BOOKS)) as $k => $n) {
            $s['n'][$k] = (int)($s['n'][$k] ?? 0) + $n;
        }
        $s = nature_step($s, $did, $day, $days, $first);
        [$s['h'], $r['habits'], $new, $off] = nature_habits($s['h'], $r['habits'], $did, $days, $now);
        $s['off'] = array_filter(array_diff_key(array_fill_keys($off, $now) + $s['off'], $r['habits']), fn ($at): bool => (int)$at > $now - 14 * 86400);
        if (!isset($s['was'][1]) || $now - (int)$s['was'][0] > 28 * 86400) {      // where the scales stood about a month ago, for the page
            $s['was'] = [$now, array_map(fn (float $x): float => round($x, 1), $s['v']), $s['was'][1] ?? null];
        }
        [$lead, $beside] = nature_kind($s['v'], $r['lead'], $r['beside']);
        $met = (int)$r['met'] > 0;
        if ([$lead, $beside] !== [$r['lead'], $r['beside']]) {
            if ($lead !== '' && $lead !== $r['lead'] && $r['lead'] !== '' && $met) {
                $tell[] = 'People have noticed that you are changing. They have begun to speak of ' . nature_a($lead, $beside) . ", and they seem to mean you. <a href='nature.php'>See what gave it away</a>.";
            }
            $r['turned'] = $now;
            $s['past'] = array_slice([...$s['past'], [$now, $lead, $beside]], -12);
        }
        if ($r['offer'] === '' && (int)$r['offered'] <= $now - MCC_NATURE_NAME_REST && ($name = nature_name_due(nature_all($s), $r['named'], $lead, $beside)) !== null) {
            $r['offer'] = $name;
            $r['offered'] = $now;
            if ($met) {
                $tell[] = 'They have started to call you ' . nature_words('said')['names'][$name][0] . ". <a href='nature.php'>Wear it, or do not</a>.";
            }
        }
        $r = ['state' => $s, 'lead' => $lead, 'beside' => $beside, 'settled' => $now] + $r;
        nature_keep($userid, $r, ['state', 'habits', 'lead', 'beside', 'turned', 'settled', 'offer', 'offered']);
        return $r;
    });
    foreach ($tell as $line) {
        event_add($userid, $line);
    }
    return $r;
}

/** Write some of a row back. Only under nature_lock(). */
function nature_keep(int $userid, array $r, array $what): void
{
    global $db;
    $to = [];
    foreach ($what as $k) {
        $v = $r[$k];
        if ($k === 'state') {
            $v['v'] = array_map(fn (float|int $x): float => round($x, 2), $v['v']);
            $v['a'] = array_map(fn (array $a): array => array_map(fn (float|int $x): float => round($x, 2), $a), $v['a']);
        }
        $to[] = is_array($v) ? json_encode($v, JSON_FORCE_OBJECT) : $v;
    }
    $db->run('UPDATE `v4_nature` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", $what)) . ' WHERE `userid` = ?', [...$to, $userid]);
}

/** For other pages: what somebody is and goes by, or null while nobody has made anything of them, or they keep it to themselves. */
function nature_of(int $userid): ?array
{
    global $db;
    $r = $db->row('SELECT `lead`, `beside`, `alias`, `catch`, `walk` FROM `v4_nature` WHERE `userid` = ? AND `met` > 0 AND `hidden` = 0', [$userid]);
    return $r === null || $r['lead'] === '' ? null : ['title' => nature_title($r['lead'], $r['beside']), 'lead' => $r['lead'], 'beside' => $r['beside'], 'alias' => nature_words('said')['names'][$r['alias']][0] ?? '',
        'catch' => nature_said('catch', $r['catch']), 'walk' => nature_words('said')['walk'][$r['walk']][1] ?? ''];
}

// ---------------------------------------------------------------- what they choose

/** May somebody of this kind have this one? What they have taken already stays theirs. $of is a list of engine/nature/said.php. */
function nature_open_to(array $of, string $key, array $r, string $has = ''): bool
{
    return isset($of[$key]) && ($of[$key][0] === '' || $of[$key][0] === $r['lead'] || $of[$key][0] === $r['beside'] || $key === $has);
}

/** Why this player's own words are not taken now, or null. The same people are kept out as from the chat. */
function nature_barred(int $userid): ?string
{
    global $db;
    return (int)$db->value('SELECT `forumban` FROM `users` WHERE `userid` = ?', [$userid], 0) > 0 || chat_barred(chat_player($userid) ?? ['fedjail' => 1, 'mailban' => 0]) !== null
        ? 'You are banned from writing to other players, so this has to be one of ours for now.' : null;
}

/**
 * Keep how they come in, what they say and their motto. $keys is what => a key or '' or 'own', $own is what => their own words as typed.
 * Null when it is kept, or why not. All of it or nothing.
 */
function nature_choose(int $userid, array $keys, array $own): ?string
{
    global $db;
    $said = nature_words('said');
    $words = [];
    foreach (array_keys(MCC_NATURE_SAYS) as $what) {
        if (($keys[$what] ?? '') !== 'own') {
            continue;
        }
        $t = text_clean((string)($own[$what] ?? ''));
        $n = text_length($t);
        if ($n < MCC_NATURE_SAY[0] || $n > MCC_NATURE_SAY[1] || strlen($t) > 650) {
            return $n < MCC_NATURE_SAY[0] ? 'You chose to write your own, and did not write it. Say something.' : "That is {$n} characters. Nobody lets you finish more than " . MCC_NATURE_SAY[1] . '.';
        }
        if (preg_match('~https?://|www\.|\w\.(?:com|net|org|info|ru|co\.uk)\b~i', $t) === 1) {
            return 'Nobody says a web address out loud. Not twice.';
        }
        $words[$what] = ltrim($t, '=');                         // '=' is how one of ours is kept
        if (text_length($words[$what]) < MCC_NATURE_SAY[0]) {
            return 'You chose to write your own, and did not write it. Say something.';
        }
    }
    $barred = $words ? nature_barred($userid) : null;
    $now = time();
    return $db->transaction(function () use ($userid, $keys, $said, $words, $barred, $now): ?string {
        $r = nature_lock($userid, $now);
        $to = [];
        foreach (['walk', 'motto'] as $what) {
            $k = (string)($keys[$what] ?? '');
            if ($k !== '' && !nature_open_to($said[$what], $k, $r, $r[$what])) {
                return 'That one is for somebody else. Be them for a few weeks, and ask again.';
            }
            $to[$what] = $k;
        }
        $wrote = false;
        foreach (array_keys(MCC_NATURE_SAYS) as $what) {
            $k = (string)($keys[$what] ?? '');
            if (isset($words[$what])) {
                $to[$what] = $words[$what];
                $wrote = $wrote || $to[$what] !== $r[$what];
            } elseif ($k !== '' && !nature_open_to($said[$what], $k, $r, ltrim($r[$what], '='))) {
                return 'That one is for somebody else. Be them for a few weeks, and ask again.';
            } else {
                $to[$what] = $k === '' ? '' : "={$k}";
            }
        }
        $today = intdiv($now, 86400);
        $n = (int)$r['wrote_day'] === $today ? (int)$r['wrote'] : 0;
        if ($wrote && $barred !== null) {
            return $barred;
        }
        if ($wrote && $n >= MCC_NATURE_WRITES) {
            return 'You have changed your mind ' . MCC_NATURE_WRITES . ' times today, and people have begun to write it down in pencil. Tomorrow.';
        }
        $to += ['wrote_day' => $today, 'wrote' => $n + ($wrote ? 1 : 0)];
        nature_keep($userid, $to, array_keys($to));
        return null;
    });
}

/** Answer what they are being called: 'wear' or 'no'. Null when it is done, or why not. */
function nature_answer(int $userid, string $name, bool $wear): ?string
{
    global $db;
    return $db->transaction(function () use ($userid, $name, $wear): ?string {
        $now = time();
        $r = nature_lock($userid, $now);
        if ($name === '' || $r['offer'] !== $name) {
            return 'That is settled already, or nobody is calling you that.';
        }
        $from = nature_words('said')['names'][$name][1] ?? '';
        $r['named'][$name] = [(int)(nature_all($r['state'])[$from] ?? 0), $now, $wear ? 1 : 0];
        $r = ['offer' => '', 'offered' => $now, 'alias' => $wear ? $name : $r['alias']] + $r;
        nature_keep($userid, $r, ['named', 'offer', 'offered', 'alias']);
        return null;
    });
}

/** Wear one of the names they have been given, or none with ''. */
function nature_wear(int $userid, string $name): ?string
{
    global $db;
    return $db->transaction(function () use ($userid, $name): ?string {
        $r = nature_lock($userid, time());
        if ($name !== '' && !isset($r['named'][$name])) {
            return 'Nobody has ever called you that. It cannot be you who starts.';
        }
        $r['alias'] = $name;
        nature_keep($userid, $r, ['alias']);
        return null;
    });
}

/** Whether it stands on their profile. */
function nature_hide(int $userid, bool $hidden): void
{
    global $db;
    $db->transaction(function () use ($userid, $hidden): void {
        nature_lock($userid, time());
        nature_keep($userid, ['hidden' => $hidden ? 1 : 0], ['hidden']);
    });
}

/** The words somebody wrote themselves: what => as stored. */
function nature_own(array $r): array
{
    return array_filter(array_intersect_key($r, MCC_NATURE_SAYS), fn (string $t): bool => $t !== '' && $t[0] !== '=');
}

/** What others can have heard of that: without what stands on the profile alone, while it is taken off there. The other two are said to people all the same. */
function nature_heard(array $r): array
{
    return array_diff_key(nature_own($r), (int)$r['hidden'] === 1 ? ['catch' => 1] : []);
}

/** The number under which a report of these words is kept, so that one reader sends them once. */
function nature_ref(int $about, array $own): int
{
    return crc32($about . '|' . implode('|', $own));
}

/** Pass what somebody wrote to staff. False when there is nothing of theirs, it is the player's own, or they have reported the same words before. */
function nature_report(int $userid, int $about): bool
{
    global $db;
    $r = $db->row('SELECT `userid`, `catch`, `win`, `lose`, `hidden` FROM `v4_nature` WHERE `userid` = ?', [$about]);
    $own = $r === null ? [] : nature_heard($r);
    return $own && $about !== $userid && talk_report('nature', nature_ref($about, $own), $userid, $about, 'Sayings (nature.php?u=' . $about . '): ' . implode(' / ', $own));
}

/** Staff take out what somebody wrote. The choices from our own lists stay. Ask check_access() first. */
function nature_strike(int $about): bool
{
    global $db;
    $gone = $db->transaction(function () use ($db, $about): array {
        $r = nature_lock($about, time());
        $own = nature_own($r);
        if ($own) {
            nature_keep($about, array_fill_keys(array_keys($own), ''), array_keys($own));
            $db->exec("DELETE FROM `v4_talk_reports` WHERE `kind` = 'nature' AND `ref` IN (?, ?)", [nature_ref($about, $own), nature_ref($about, array_diff_key($own, ['catch' => 1]))]);       // if they write the same again, it can be reported again
        }
        return $own;
    });
    if ($gone) {
        event_add($about, 'Staff have taken out something you wrote for yourself to say: ' . text_show(implode(' / ', $gone)));
        staff_log("Took out the sayings of [{$about}]: " . implode(' / ', $gone));
    }
    return (bool)$gone;
}

// ---------------------------------------------------------------- a line on a result

/** A line by its key: 'soft.crime.2', or 'habit.kettle'. HTML, or ''. */
function nature_line(string $key): string
{
    $k = explode('.', $key);
    return (string)(($k[0] === 'habit' ? nature_words('habits')[$k[1] ?? ''][8] ?? '' : nature_words('lines')[$k[0]][$k[1] ?? ''][(int)($k[2] ?? 0)] ?? ''));
}

/** All that could be said after a 'crime', a 'fight' or some 'work' to somebody with this nature and these habits. */
function nature_lines(string $where, string $lead, string $beside, array $habits): array
{
    $all = [];
    foreach (array_filter([$lead, $beside]) as $pole) {
        foreach (array_keys(nature_words('lines')[$pole][$where] ?? []) as $i) {
            $all[] = "{$pole}.{$where}.{$i}";
        }
    }
    foreach (array_keys($habits) as $k) {
        if ((['hatback' => 'fight', 'boot' => 'fight', 'coat' => 'work'][$k] ?? 'crime') === $where) {
            $all[] = "habit.{$k}";
        }
    }
    return $all;
}

/**
 * Something of theirs has just come off: a 'crime', a 'fight' or some 'work', the $n-th. Now and then it gets a line of its own.
 * Which ones do follows from the number, so most of them cost nothing at all, and pressing again brings nothing.
 */
function nature_hint(int $userid, string $where, int $n): void
{
    if ($userid < 1 || $userid !== (int)($GLOBALS['userid'] ?? 0) || crc32("{$userid}|{$where}|{$n}") % MCC_NATURE_ONE !== 0 || (int)($_SESSION['nature_at'] ?? 0) > time() - MCC_NATURE_GAP) {
        return;
    }
    $GLOBALS['mcc_nature_due'] = [$userid, $where, $n];          // said when the page is done with its own work (nature_say(), from moment_page())
}

/** Find the line that is due and put it with the other news of this result. */
function nature_say(): void
{
    if (!isset($GLOBALS['mcc_nature_due'])) {
        return;
    }
    [$userid, $where, $n] = $GLOBALS['mcc_nature_due'];
    unset($GLOBALS['mcc_nature_due']);
    $key = backstage(function () use ($userid, $where, $n): ?string {
        global $db;
        $now = time();
        nature_settle($userid, $now, 20 * 3600);
        return $db->transaction(function () use ($userid, $where, $n, $now): ?string {
            $r = nature_lock($userid, $now);
            if ((int)$r['said_at'] > $now - MCC_NATURE_GAP) {
                $_SESSION['nature_at'] = (int)$r['said_at'];
                return null;
            }
            $r['said'] = array_filter($r['said'], fn ($at): bool => (int)$at > $now - MCC_NATURE_WEEK);
            $all = array_values(array_diff(nature_lines($where, $r['lead'], $r['beside'], $r['habits']), array_keys($r['said'])));
            if (!$all) {
                return null;
            }
            $key = $all[crc32("{$n}|{$userid}") % count($all)];
            $r['said'][$key] = $r['said_at'] = $now;
            nature_keep($userid, $r, ['said', 'said_at']);
            return $key;
        });
    });
    if (is_string($key)) {
        $_SESSION['nature_at'] = time();
        moment_note($userid, 'nature', $key);
    }
}

progress_listen(function (int $userid, string $stat, int $added, int $total): void {
    if ($stat === 'crimes' || $stat === 'fights_won') {
        nature_hint($userid, $stat === 'crimes' ? 'crime' : 'fight', $total);
    }
});

/** What the winner of a fight says as they go, for the end of the message to the loser, with a space before it. '' for nothing. One small read. */
function nature_parting(array $winner, int $loser): string
{
    global $db;
    $r = $db->row('SELECT `n`.`win` FROM `v4_nature` AS `n` WHERE `n`.`userid` = ? AND `n`.`win` <> \'\' AND NOT EXISTS (SELECT 1 FROM `blacklist` WHERE `bl_ADDER` = ? AND `bl_ADDED` = `n`.`userid`)', [(int)$winner['userid'], $loser]);
    $t = $r === null ? '' : nature_said('win', $r['win']);
    return $t === '' ? '' : " &ldquo;{$t}&rdquo;";
}

fight_listen(function (array $winner, array $loser): ?string {
    global $db;
    if ((int)$loser['user_level'] === 0) {
        return null;                                            // house fighters and residents have words of their own
    }
    $r = $db->row('SELECT `n`.`lose` FROM `v4_nature` AS `n` WHERE `n`.`userid` = ? AND `n`.`lose` <> \'\' AND NOT EXISTS (SELECT 1 FROM `blacklist` WHERE `bl_ADDER` = ? AND `bl_ADDED` = `n`.`userid`)', [(int)$loser['userid'], (int)$winner['userid']]);
    $t = $r === null ? '' : nature_said('lose', $r['lose']);
    return $t === '' ? null : '&ldquo;' . $t . '&rdquo; says ' . e((string)$loser['username']) . ', from the floor.';
});
